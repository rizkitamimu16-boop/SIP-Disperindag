<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApprovalLog;
use App\Models\Pegawai;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\SkorKinerja;
use App\Models\SuratPeringatan;
use App\Models\User;
use App\Notifications\PengajuanIzinDiputuskanNotification;
use App\Services\HolidayService;
use App\Services\JadwalKerjaService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminPengajuanController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $isKabid = $user ? $user->isKabid() : false;
        $kabidBidang = $isKabid ? trim((string) $user->bidang) : null;

        $query = PengajuanIzin::with(['pegawai', 'pemroses', 'approvalLogs'])->latest();

        if ($isKabid) {
            $query->whereHas('pegawai', fn ($q) => $q->where('bidang', $kabidBidang));
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $leaveRequests = $query->get();

        $statsBase = PengajuanIzin::query();
        if ($isKabid) {
            $statsBase->whereHas('pegawai', fn ($q) => $q->where('bidang', $kabidBidang));
        }

        $stats = [
            'total'     => (clone $statsBase)->count(),
            'pending'   => (clone $statsBase)->where('status', PengajuanIzin::STATUS_PENDING)->count(),
            'approved'  => (clone $statsBase)->where('status', PengajuanIzin::STATUS_APPROVED)->count(),
            'rejected'  => (clone $statsBase)->where('status', PengajuanIzin::STATUS_REJECTED)->count(),
            'cancelled' => (clone $statsBase)->where('status', PengajuanIzin::STATUS_CANCELLED)->count(),
        ];

        return view('admin.persetujuan-izin-cuti', [
            'leaveRequests' => $leaveRequests,
            'pengajuanList' => $leaveRequests,
            'stats'         => $stats,
            'isKabid'       => $isKabid,
            'kabidBidang'   => $kabidBidang,
            'isSuperAdmin'  => $user ? $user->isSuperAdmin() : false,
        ]);
    }

    /**
     * Proses keputusan persetujuan/penolakan awal oleh Admin atau Kabid (hanya dari status Menunggu Review).
     */
    public function updateStatus(Request $request, int $id, HolidayService $holidayService): RedirectResponse
    {
        $validated = $request->validate([
            'status'        => 'required|in:Disetujui,Ditolak',
            'catatan_admin' => 'nullable|string|max:1000',
        ]);

        $catatan = trim((string) ($validated['catatan_admin'] ?? ''));
        if ($validated['status'] === PengajuanIzin::STATUS_REJECTED && $catatan === '') {
            return back()
                ->withErrors(['catatan_admin' => 'Alasan penolakan wajib diisi saat menolak pengajuan.'])
                ->with('error', 'Alasan penolakan wajib diisi saat menolak pengajuan.')
                ->withInput();
        }

        $user = auth()->user();
        $resultStatus = $validated['status'];

        DB::transaction(function () use ($id, $validated, $catatan, $user, $holidayService) {
            $pengajuan = PengajuanIzin::with(['pegawai.user'])->lockForUpdate()->findOrFail($id);
            $this->authorizeKabidScope($user, $pengajuan);

            if ($pengajuan->status !== PengajuanIzin::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'error' => "Pengajuan sudah berstatus {$pengajuan->status} (final) dan tidak dapat diproses ulang.",
                ]);
            }

            $this->applyDecision(
                $pengajuan,
                $validated['status'],
                $catatan !== '' ? $catatan : null,
                $user,
                $holidayService,
                false
            );
        });

        return redirect()->route('admin.persetujuan-izin-cuti')->with(
            'success',
            "Status pengajuan telah diubah menjadi {$resultStatus}."
        );
    }

    /**
     * Mekanisme koreksi khusus Super Admin atas keputusan final (Disetujui <-> Ditolak)
     * dengan alasan wajib, audit log, dan sinkronisasi penuh Presensi, IKP, serta SP.
     */
    public function koreksi(Request $request, int $id, HolidayService $holidayService): RedirectResponse
    {
        $user = auth()->user();
        if (!$user || !$user->isSuperAdmin()) {
            abort(403, 'Hanya Super Administrator yang berwenang melakukan koreksi keputusan persetujuan.');
        }

        $validated = $request->validate([
            'status'        => 'required|in:Disetujui,Ditolak',
            'catatan_admin' => 'required|string|max:1000',
        ], [
            'catatan_admin.required' => 'Alasan koreksi wajib diisi oleh Super Administrator.',
        ]);

        $catatan = trim($validated['catatan_admin']);
        if ($catatan === '') {
            return back()
                ->withErrors(['catatan_admin' => 'Alasan koreksi wajib diisi oleh Super Administrator.'])
                ->with('error', 'Alasan koreksi wajib diisi oleh Super Administrator.')
                ->withInput();
        }

        DB::transaction(function () use ($id, $validated, $catatan, $user, $holidayService) {
            $pengajuan = PengajuanIzin::with(['pegawai.user'])->lockForUpdate()->findOrFail($id);

            if (!in_array($pengajuan->status, [PengajuanIzin::STATUS_APPROVED, PengajuanIzin::STATUS_REJECTED], true)) {
                throw ValidationException::withMessages([
                    'error' => "Hanya pengajuan berstatus final (Disetujui atau Ditolak) yang dapat dikoreksi oleh Super Admin.",
                ]);
            }

            if ($pengajuan->status === $validated['status']) {
                throw ValidationException::withMessages([
                    'error' => "Status pengajuan sudah bernilai {$validated['status']}.",
                ]);
            }

            $this->applyDecision(
                $pengajuan,
                $validated['status'],
                $catatan,
                $user,
                $holidayService,
                true
            );
        });

        return redirect()->route('admin.persetujuan-izin-cuti')->with(
            'success',
            "Koreksi keputusan Super Admin berhasil disimpan ({$validated['status']})."
        );
    }

    private function authorizeKabidScope(?User $user, PengajuanIzin $pengajuan): void
    {
        if (!$user || !$user->isKabid()) {
            return;
        }

        $pegawaiBidang = trim((string) ($pengajuan->pegawai->bidang ?? ''));
        $userBidang = trim((string) ($user->bidang ?? ''));

        if ($pegawaiBidang === '' || $pegawaiBidang !== $userBidang) {
            abort(403, 'Anda tidak berwenang memproses permohonan izin pegawai di luar bidang Anda.');
        }
    }

    /**
     * Terapkan keputusan Disetujui/Ditolak secara atomik beserta validasi konflik presensi,
     * kuota cuti 12 hari, sinkronisasi Presensi/IKP/SP, ApprovalLog, dan notifikasi pegawai.
     */
    private function applyDecision(
        PengajuanIzin $pengajuan,
        string $targetStatus,
        ?string $catatan,
        ?User $actor,
        HolidayService $holidayService,
        bool $isCorrection
    ): void {
        $previousStatus = $pengajuan->status;
        $nowWita = Carbon::now('Asia/Makassar');
        $startDate = Carbon::parse($pengajuan->tanggal_mulai, 'Asia/Makassar')->startOfDay();
        $endDate = Carbon::parse($pengajuan->tanggal_selesai, 'Asia/Makassar')->startOfDay();
        $todayStr = Carbon::today('Asia/Makassar')->toDateString();
        $pegawai = $pengajuan->pegawai;
        $affectedPeriods = [];

        if ($targetStatus === PengajuanIzin::STATUS_APPROVED) {
            if ($pegawai) {
                // 1. Cek konflik kehadiran fisik (Hadir/Terlambat/WFH) tanpa persetujuan parsial
                $this->guardAttendanceConflicts($pegawai, $startDate, $endDate, $holidayService);

                // 2. Hard-block kuota cuti 12 hari kerja per tahun saat persetujuan diproses
                if ($pengajuan->jenis === 'Cuti') {
                    $this->guardAnnualCutiQuota($pegawai, $startDate, $endDate, $holidayService, $pengajuan->id);
                }
            }

            $statusPresensi = $this->mapJenisToPresensiStatus($pengajuan->jenis);

            for ($date = clone $startDate; $date->lte($endDate); $date->addDay()) {
                $dateStr = $date->toDateString();
                if ($holidayService->isHoliday($dateStr)) {
                    continue;
                }

                $schedule = $pegawai
                    ? JadwalKerjaService::resolveForDate($pegawai, $dateStr)
                    : ['shift' => 'Full Day', 'hari_kerja' => JadwalKerjaService::DEFAULT_HARI_KERJA];

                if (!in_array((int) $date->dayOfWeekIso, $schedule['hari_kerja'], true)) {
                    continue;
                }

                Presensi::upsertForDate(
                    (int) $pengajuan->pegawai_id,
                    $dateStr,
                    [
                        'status'          => $statusPresensi,
                        'status_masuk'    => null,
                        'status_pulang'   => null,
                        'jam_masuk'       => null,
                        'jam_pulang'      => null,
                        'jarak_masuk'     => null,
                        'jarak_pulang'    => null,
                        'shift'           => $schedule['shift'],
                        'jenis_kehadiran' => 'Reguler',
                        'keterangan'      => $pengajuan->alasan,
                    ]
                );

                $affectedPeriods[$date->format('Y-m')] = true;
            }

            $pengajuan->update([
                'status'            => PengajuanIzin::STATUS_APPROVED,
                'catatan_admin'     => $catatan,
                'tanggal_disetujui' => $nowWita,
                'diproses_oleh'     => $actor?->id,
                'tanggal_diproses'  => $nowWita,
            ]);

            if ($isCorrection && $pegawai) {
                SuratPeringatan::syncDraftSpForPegawai($pegawai);
            }
        } else {
            // Keputusan Ditolak: rollback dispensasi sebelumnya (jika koreksi Disetujui -> Ditolak)
            // dan catat Alpha untuk hari kerja lampau yang tidak memiliki presensi / bukan hari libur.
            $expectedPrevPresensi = $this->mapJenisToPresensiStatus($pengajuan->jenis);

            for ($date = clone $startDate; $date->lte($endDate); $date->addDay()) {
                $dateStr = $date->toDateString();
                $isEligiblePastAlpha = $dateStr < $todayStr
                    && !$holidayService->isHoliday($dateStr);

                $schedule = $pegawai
                    ? JadwalKerjaService::resolveForDate($pegawai, $dateStr)
                    : ['shift' => 'Full Day', 'hari_kerja' => JadwalKerjaService::DEFAULT_HARI_KERJA];

                $isWorkDay = in_array((int) $date->dayOfWeekIso, $schedule['hari_kerja'], true);

                $existing = Presensi::findByPegawaiAndDate((int) $pengajuan->pegawai_id, $dateStr, true);

                if ($isCorrection && $previousStatus === PengajuanIzin::STATUS_APPROVED && $existing) {
                    $isSyntheticDispensation = $existing->status === $expectedPrevPresensi
                        && empty($existing->jam_masuk)
                        && empty($existing->foto_masuk);

                    if ($isSyntheticDispensation) {
                        if ($isEligiblePastAlpha && $isWorkDay) {
                            $existing->update([
                                'status'       => 'Alpha',
                                'status_masuk' => null,
                                'keterangan'   => 'Koreksi Super Admin: Pengajuan ditolak (Alpha)',
                            ]);
                        } else {
                            $existing->delete();
                        }
                        $affectedPeriods[$date->format('Y-m')] = true;
                    }
                    continue;
                }

                if (!$isEligiblePastAlpha || !$isWorkDay) {
                    continue;
                }

                if (!$existing) {
                    Presensi::create([
                        'pegawai_id'      => $pengajuan->pegawai_id,
                        'tanggal'         => $dateStr,
                        'status'          => 'Alpha',
                        'shift'           => $schedule['shift'],
                        'jenis_kehadiran' => 'Reguler',
                        'keterangan'      => 'Pengajuan izin ditolak (Alpha)',
                    ]);
                    $affectedPeriods[$date->format('Y-m')] = true;
                }
            }

            $pengajuan->update([
                'status'            => PengajuanIzin::STATUS_REJECTED,
                'catatan_admin'     => $catatan,
                'tanggal_disetujui' => null,
                'diproses_oleh'     => $actor?->id,
                'tanggal_diproses'  => $nowWita,
            ]);

            if ($pegawai) {
                SuratPeringatan::syncDraftSpForPegawai($pegawai);
            }
        }

        foreach (array_keys($affectedPeriods) as $periode) {
            SkorKinerja::simpanAtauPerbarui((int) $pengajuan->pegawai_id, $periode);
        }

        ApprovalLog::record(
            'pengajuan_izin',
            $pengajuan->id,
            $isCorrection ? 'Koreksi Super Admin' : $targetStatus,
            $previousStatus,
            $targetStatus,
            $catatan,
            $actor,
            [
                'jenis'            => $pengajuan->jenis,
                'tanggal_mulai'    => $startDate->toDateString(),
                'tanggal_selesai'  => $endDate->toDateString(),
                'affected_periods' => array_keys($affectedPeriods),
            ]
        );

        $targetUser = $pegawai?->user;
        if ($targetUser) {
            $targetUser->notify(new PengajuanIzinDiputuskanNotification(
                $pengajuan,
                $catatan,
                $actor,
                $nowWita,
                $isCorrection
            ));
        }
    }

    private function guardAttendanceConflicts(
        Pegawai $pegawai,
        Carbon $startDate,
        Carbon $endDate,
        HolidayService $holidayService
    ): void {
        $startStr = $startDate->toDateString();
        $endStr = $endDate->toDateString();

        $existingRows = Presensi::where('pegawai_id', $pegawai->id)
            ->whereDate('tanggal', '>=', $startStr)
            ->whereDate('tanggal', '<=', $endStr)
            ->whereIn('status', ['Hadir', 'Terlambat'])
            ->lockForUpdate()
            ->orderBy('tanggal')
            ->get();

        $conflictDates = [];
        foreach ($existingRows as $row) {
            $tgl = is_object($row->tanggal)
                ? $row->tanggal->toDateString()
                : substr((string) $row->tanggal, 0, 10);

            if ($holidayService->isHoliday($tgl)) {
                continue;
            }
            $schedule = JadwalKerjaService::resolveForDate($pegawai, $tgl);
            $dayIso = (int) Carbon::parse($tgl, 'Asia/Makassar')->dayOfWeekIso;
            if (!in_array($dayIso, $schedule['hari_kerja'], true)) {
                continue;
            }

            $conflictDates[] = Carbon::parse($tgl, 'Asia/Makassar')->format('d/m/Y') . " ({$row->status})";
        }

        if ($conflictDates !== []) {
            $list = implode(', ', $conflictDates);
            throw ValidationException::withMessages([
                'error' => "Persetujuan ditolak: pegawai sudah memiliki catatan presensi fisik pada tanggal {$list}. Data kehadiran tidak boleh ditimpa.",
            ]);
        }
    }

    private function guardAnnualCutiQuota(
        Pegawai $pegawai,
        Carbon $startDate,
        Carbon $endDate,
        HolidayService $holidayService,
        int $pengajuanId
    ): void {
        $requestedByYear = PengajuanIzin::countWorkDaysByYear($pegawai, $startDate, $endDate, $holidayService);

        foreach ($requestedByYear as $year => $requestedDays) {
            $usedDays = PengajuanIzin::countApprovedCutiWorkDaysInYear($pegawai, $year, $holidayService, $pengajuanId);
            $remaining = max(0, PengajuanIzin::QUOTA_CUTI_TAHUNAN - $usedDays);

            if ($requestedDays > $remaining) {
                throw ValidationException::withMessages([
                    'error' => "Persetujuan cuti ditolak: kuota cuti tahun {$year} tersisa {$remaining} hari kerja (batas " . PengajuanIzin::QUOTA_CUTI_TAHUNAN . " hari/tahun), sedangkan pengajuan membutuhkan {$requestedDays} hari kerja.",
                ]);
            }
        }
    }

    private function mapJenisToPresensiStatus(string $jenis): string
    {
        return match ($jenis) {
            'Sakit'      => 'Sakit',
            'Cuti'       => 'Cuti',
            'Dinas Luar' => 'Dinas Luar',
            default      => 'Izin',
        };
    }
}
