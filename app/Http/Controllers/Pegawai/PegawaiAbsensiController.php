<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\PengajuanIzin;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Models\SuratPeringatan;
use App\Services\HolidayService;
use App\Services\JadwalKerjaService;
use App\Support\ExportQueryHelper;
use App\Support\SecureFileHandler;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PegawaiAbsensiController extends Controller
{
    private const STATUS_FILTER_MAP = [
        'izin'       => 'Izin',
        'cuti'       => 'Cuti',
        'sakit'      => 'Sakit',
        'dinas_luar' => 'Dinas Luar',
        'wfh'        => 'WFH',
        'alpha'      => 'Alpha',
        'terlambat'  => 'Terlambat',
    ];

    public function index(Request $request): View
    {
        $employee = Auth::user()->pegawai;
        $today = Carbon::today('Asia/Makassar')->toDateString();
        $todayAttendance = null;
        $attendances = collect();
        $todaySchedule = null;

        if ($employee) {
            $todayAttendance = Presensi::findByPegawaiAndDate($employee->id, $today);

            $todaySchedule = JadwalKerjaService::resolveForDate($employee, $today);

            $query = $this->buildFilteredQuery($employee, $request);
            $perPage = ExportQueryHelper::resolvePerPage((string) $request->get('per_page', '25'), '25');
            $attendances = $query->paginate($perPage)->withQueryString();
        }

        $officeSettings = PengaturanKantor::getPengaturan();

        return view('pegawai.riwayat-absensi', compact('employee', 'todayAttendance', 'attendances', 'officeSettings', 'todaySchedule'));
    }

    /**
     * Rekam presensi datang / pulang via GPS & Foto dengan penguncian transaksi,
     * validasi gambar Base64 aman ke disk private, jadwal pegawai aktif,
     * serta kebijakan resmi WFH Jumat & Mengaji Jumat (08:00-10:00 WITA).
     */
    public function record(Request $request, HolidayService $holidayService): JsonResponse
    {
        $validated = $request->validate([
            'type'            => 'required|in:masuk,pulang',
            'latitude'        => 'required|numeric|between:-90,90',
            'longitude'       => 'required|numeric|between:-180,180',
            'photo'           => 'required|string',
            'jenis_kehadiran' => 'nullable|string|in:reguler,wfh,mengaji',
        ]);

        $employee = Auth::user()->pegawai;
        if (!$employee) {
            return response()->json(['success' => false, 'message' => 'Data pegawai tidak ditemukan.'], 404);
        }

        $now = Carbon::now('Asia/Makassar');
        $today = $now->toDateString();

        if ($holidayService->isHoliday($now)) {
            $holidayName = $holidayService->getHolidayName($now) ?? 'Libur Resmi';
            return response()->json([
                'success' => false,
                'message' => "Hari ini merupakan hari libur ({$holidayName}). Presensi reguler tidak diperlukan.",
            ], 422);
        }

        // Jadwal ditentukan mutlak oleh sistem/Admin/Kabid (pegawai tidak bisa memilih/mengubah shift dari client)
        $schedule = JadwalKerjaService::resolveForDate($employee, $today);
        $assignedShift = $schedule['shift'];

        if (!in_array((int) $now->dayOfWeekIso, $schedule['hari_kerja'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Hari ini tidak termasuk jadwal hari kerja yang ditetapkan untuk Anda.',
            ], 422);
        }

        $office = PengaturanKantor::getPengaturan();
        $coords = explode(',', $office->titik_koordinat ?? '0.5573330,123.0562500');
        $officeLat = (float) trim($coords[0] ?? '0.5573330');
        $officeLng = (float) trim($coords[1] ?? '123.0562500');
        $distance = $this->calculateDistance((float) $validated['latitude'], (float) $validated['longitude'], $officeLat, $officeLng);

        $shiftWindow = JadwalKerjaService::getShiftWindow($office, $assignedShift, false);
        if (!($shiftWindow['is_configured'] ?? true)) {
            return response()->json([
                'success' => false,
                'message' => "Jam kerja Shift {$assignedShift} belum dikonfigurasi oleh Administrator.",
            ], 422);
        }

        if ($distance > $office->radius_absensi_meter) {
            $rounded = round($distance);
            return response()->json([
                'success'  => false,
                'message'  => "Anda berada di luar radius kantor! Jarak Anda: {$rounded} meter (Maksimal {$office->radius_absensi_meter} meter).",
                'distance' => round($distance, 1),
            ], 422);
        }

        // Validasi gambar terlebih dahulu? Simpan hanya setelah seluruh validasi bisnis & lock transaksi lolos!
        $photoPath = null;
        $nowTime = $now->format('H:i:s');

        try {
            $result = DB::transaction(function () use (
                $validated,
                $employee,
                $office,
                $today,
                $now,
                $nowTime,
                $distance,
                $assignedShift,
                $shiftWindow,
                &$photoPath
            ) {
                $attendance = Presensi::where('pegawai_id', $employee->id)
                    ->whereDate('tanggal', $today)
                    ->lockForUpdate()
                    ->first();

                if ($validated['type'] === 'pulang') {
                    if (!$attendance || !$attendance->jam_masuk) {
                        return [
                            'status'  => 422,
                            'payload' => ['success' => false, 'message' => 'Anda belum melakukan absen datang. Silakan absen datang terlebih dahulu.'],
                        ];
                    }

                    if ($attendance->jam_pulang) {
                        return [
                            'status'  => 422,
                            'payload' => ['success' => false, 'message' => 'Anda sudah melakukan absen pulang hari ini.'],
                        ];
                    }

                    $activeShift = $attendance->shift ?: $assignedShift;
                    $activeWindow = JadwalKerjaService::getShiftWindow($office, $activeShift, false);
                    if (!($activeWindow['is_configured'] ?? true) || empty($activeWindow['jam_pulang']) || empty($activeWindow['batas_akhir_pulang'])) {
                        return [
                            'status'  => 422,
                            'payload' => ['success' => false, 'message' => "Jam kerja Shift {$activeShift} belum dikonfigurasi oleh Administrator."],
                        ];
                    }

                    // Tidak ada status Pulang Cepat: absen pulang hanya diizinkan sejak jam pulang hingga batas akhir pulang
                    $jamPulangNormal = Carbon::createFromTimeString($activeWindow['jam_pulang'], 'Asia/Makassar')
                        ->setDate($now->year, $now->month, $now->day);

                    $batasAkhirPulang = Carbon::createFromTimeString($activeWindow['batas_akhir_pulang'], 'Asia/Makassar')
                        ->setDate($now->year, $now->month, $now->day);

                    if ($now->lt($jamPulangNormal)) {
                        $jamBukaPulang = $jamPulangNormal->format('H:i');
                        return [
                            'status'  => 422,
                            'payload' => [
                                'success' => false,
                                'message' => "Belum waktunya absen pulang untuk {$activeShift}! Jam kepulangan dibuka pukul {$jamBukaPulang} WITA.",
                            ],
                        ];
                    }

                    if ($now->gt($batasAkhirPulang)) {
                        $jamBatasPulang = $batasAkhirPulang->format('H:i');
                        return [
                            'status'  => 422,
                            'payload' => [
                                'success' => false,
                                'message' => "Batas waktu absen pulang telah lewat ({$jamBatasPulang} WITA). Anda tidak dapat absen pulang hari ini.",
                            ],
                        ];
                    }

                    $photoPath = SecureFileHandler::storeBase64Image($validated['photo'], 'absensi', 'pulang_' . $employee->id);

                    $attendance->update([
                        'jam_pulang'    => $nowTime,
                        'status_pulang' => 'Tepat Waktu',
                        'jarak_pulang'  => $distance,
                        'foto_pulang'   => $photoPath,
                    ]);

                    return [
                        'status'  => 200,
                        'payload' => [
                            'success' => true,
                            'message' => "Presensi pulang ({$activeShift}) berhasil dicatat (Tepat Waktu)",
                            'time'    => $nowTime,
                        ],
                    ];
                }

                // === TYPE MASUK ===
                if ($attendance && $attendance->jam_masuk) {
                    return [
                        'status'  => 422,
                        'payload' => ['success' => false, 'message' => 'Anda sudah melakukan absen masuk hari ini.'],
                    ];
                }

                if ($attendance && in_array($attendance->status, ['Izin', 'Cuti', 'Sakit', 'Dinas Luar'], true)) {
                    return [
                        'status'  => 422,
                        'payload' => ['success' => false, 'message' => "Anda memiliki status {$attendance->status} hari ini."],
                    ];
                }

                // Cek pengajuan izin disetujui hari ini
                $hasApprovedIzin = PengajuanIzin::where('pegawai_id', $employee->id)
                    ->where('status', 'Disetujui')
                    ->whereDate('tanggal_mulai', '<=', $today)
                    ->whereDate('tanggal_selesai', '>=', $today)
                    ->exists();
                if ($hasApprovedIzin) {
                    return [
                        'status'  => 422,
                        'payload' => ['success' => false, 'message' => 'Anda sedang dalam masa izin/cuti yang telah disetujui.'],
                    ];
                }

                // === PRESENSI HARI KERJA REGULER (TERMASUK SHIFT JUMAT) ===
                $jamMasukNormal = Carbon::createFromTimeString($shiftWindow['jam_masuk'], 'Asia/Makassar')
                    ->setDate($now->year, $now->month, $now->day);
                $jamBukaMasuk = (clone $jamMasukNormal)->subMinutes(30);
                $batasTerlambat = Carbon::createFromTimeString($shiftWindow['batas_terlambat'], 'Asia/Makassar')
                    ->setDate($now->year, $now->month, $now->day);
                $batasAkhirMasuk = $assignedShift === 'Full Day' && !empty($shiftWindow['batas_akhir_masuk'])
                    ? Carbon::createFromTimeString($shiftWindow['batas_akhir_masuk'], 'Asia/Makassar')
                        ->setDate($now->year, $now->month, $now->day)
                    : null;

                if ($now->lt($jamBukaMasuk)) {
                    $jamBukaStr = $jamBukaMasuk->format('H:i');
                    return [
                        'status'  => 422,
                        'payload' => [
                            'success' => false,
                            'message' => "Belum waktu absen datang untuk {$assignedShift}! Presensi baru dibuka pada pukul {$jamBukaStr} WITA.",
                        ],
                    ];
                }

                if ($batasAkhirMasuk && $now->gt($batasAkhirMasuk)) {
                    $batasAkhirStr = $batasAkhirMasuk->format('H:i');

                    Presensi::upsertForDate(
                        $employee->id,
                        $today,
                        [
                            'status'          => 'Alpha',
                            'status_masuk'    => null,
                            'keterangan'      => "Presensi datang ditolak karena melewati batas waktu {$batasAkhirStr} WITA (Dianggap Alpha)",
                            'shift'           => $assignedShift,
                            'jenis_kehadiran' => 'Reguler',
                        ]
                    );

                    SuratPeringatan::syncDraftSpForPegawai($employee);

                    return [
                        'status'  => 422,
                        'payload' => [
                            'success' => false,
                            'message' => "Batas waktu absen masuk {$assignedShift} telah lewat ({$batasAkhirStr} WITA). Anda tidak dapat absen masuk hari ini dan dicatat Alpha.",
                        ],
                    ];
                }

                $photoPath = SecureFileHandler::storeBase64Image($validated['photo'], 'absensi', 'masuk_' . $employee->id);
                $isLate = $now->gt($batasTerlambat);

                Presensi::upsertForDate(
                    $employee->id,
                    $today,
                    [
                        'jam_masuk'       => $nowTime,
                        'status_masuk'    => $isLate ? 'Terlambat' : 'Tepat Waktu',
                        'jarak_masuk'     => $distance,
                        'foto_masuk'      => $photoPath,
                        'status'          => $isLate ? 'Terlambat' : 'Hadir',
                        'shift'           => $assignedShift,
                        'jenis_kehadiran' => 'Reguler',
                    ]
                );

                if ($isLate && in_array($assignedShift, ['Pagi', 'Siang'], true)) {
                    SuratPeringatan::syncDraftSpForPegawai($employee);
                }

                return [
                    'status'  => 200,
                    'payload' => [
                        'success' => true,
                        'message' => "Presensi masuk ({$assignedShift}) berhasil dicatat " . ($isLate ? '(Terlambat)' : '(Tepat Waktu)'),
                        'time'    => $nowTime,
                    ],
                ];
            });

            return response()->json($result['payload'], $result['status']);
        } catch (\InvalidArgumentException $e) {
            SecureFileHandler::deleteIfExists($photoPath);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            SecureFileHandler::deleteIfExists($photoPath);
            throw $e;
        }
    }

    private function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;

        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));

        return $angle * $earthRadius;
    }

    /**
     * Bangun query terfilter & tersortir untuk riwayat absensi pegawai (dipakai layar & PDF).
     */
    private function buildFilteredQuery(\App\Models\Pegawai $employee, Request $request): \Illuminate\Database\Eloquent\Builder
    {
        $query = Presensi::where('pegawai_id', $employee->id);

        if ($request->filled('month') && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->month)) {
            $parsed = Carbon::parse($request->month . '-01', 'Asia/Makassar');
            $query->whereYear('tanggal', $parsed->year)
                ->whereMonth('tanggal', $parsed->month);
        }

        if ($request->filled('status') && $request->status !== 'semua') {
            $statusKey = strtolower((string) $request->status);
            if ($statusKey === 'hadir') {
                $query->whereIn('status', ['Hadir', 'Terlambat', 'WFH']);
            } elseif (isset(self::STATUS_FILTER_MAP[$statusKey])) {
                $query->where('status', self::STATUS_FILTER_MAP[$statusKey]);
            }
        }

        [$sortCol, $sortDir] = ExportQueryHelper::resolveSort(
            $request,
            'sort',
            'dir',
            ['tanggal', 'jam_masuk', 'jam_pulang', 'status', 'shift'],
            'tanggal',
            'desc'
        );

        $query->orderBy($sortCol, $sortDir);
        if ($sortCol !== 'tanggal') {
            $query->orderBy('tanggal', 'desc');
        }
        $query->orderBy('id', 'desc');

        return $query;
    }

    public function exportPdf(Request $request)
    {
        $employee = Auth::user()->pegawai;
        if (!$employee) {
            return back()->with('error', 'Data pegawai tidak ditemukan.');
        }

        $query = $this->buildFilteredQuery($employee, $request);
        $validMonth = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->month)
            ? (string) $request->month
            : null;

        $perPage = ExportQueryHelper::resolvePerPage((string) $request->get('per_page', '25'), '25');
        $attendances = $query->paginate($perPage)->getCollection();
        $monthLabel = $validMonth
            ? Carbon::parse($validMonth . '-01', 'Asia/Makassar')->translatedFormat('F Y')
            : 'Keseluruhan';
        $settings = PengaturanKantor::getPengaturan();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pegawai.exports.absensi-pdf', compact('employee', 'attendances', 'monthLabel', 'settings'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('Riwayat_Absensi_' . str_replace(' ', '_', $employee->nama) . '.pdf');
    }
}
