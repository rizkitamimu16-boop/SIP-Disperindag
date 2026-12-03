<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\LaporanKegiatan;
use App\Models\PengajuanIzin;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Models\SkorKinerja;
use App\Services\JadwalKerjaService;
use App\Support\ExportQueryHelper;
use App\Support\SecureFileHandler;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PegawaiKegiatanController extends Controller
{
    public function index(Request $request): View
    {
        $employee = Auth::user()->pegawai;
        $activities = collect();
        $allFilteredActivities = collect();

        $validMonth = null;
        if ($employee) {
            $employee->loadMissing('riwayatJadwal');
            $monthInput = (string) $request->query('month', '');
            $validMonth = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthInput) ? $monthInput : null;

            $query = $this->buildFilteredQuery($employee, $request);
            $allFilteredActivities = (clone $query)->get();

            $perPage = ExportQueryHelper::resolvePerPage((string) $request->get('per_page', '25'), '25');
            $activities = $query->paginate($perPage)->withQueryString();

            // Pastikan laporan yang sedang dibuka dari notifikasi tetap ikut termuat jika berada di halaman/filter lain
            $detailId = (int) $request->query('detail', 0);
            if ($detailId > 0 && !$activities->getCollection()->contains('id', $detailId)) {
                $focused = LaporanKegiatan::where('pegawai_id', $employee->id)->find($detailId);
                if ($focused) {
                    $activities->setCollection($activities->getCollection()->prepend($focused));
                }
            }
        }

        $pengaturan = PengaturanKantor::getPengaturan();
        $validActivities = $allFilteredActivities->where('status_verifikasi', '!=', 'Ditolak');
        $totalLaporan = $validActivities->count();

        $targetHariKerja = 22;
        if ($employee) {
            $targetPeriodDate = !empty($validMonth)
                ? Carbon::parse($validMonth . '-01', 'Asia/Makassar')
                : Carbon::now('Asia/Makassar')->startOfMonth();
            $holidayService = app(\App\Services\HolidayService::class);
            $workDays = 0;
            $cur = $targetPeriodDate->copy()->startOfMonth();
            $end = $targetPeriodDate->copy()->endOfMonth();
            while ($cur->lte($end)) {
                if (JadwalKerjaService::isWorkDayForPegawai($employee, $cur, $holidayService)) {
                    $workDays++;
                }
                $cur->addDay();
            }
            $targetHariKerja = max($workDays, 1);
        }

        $persenTargetLaporan = ($targetHariKerja > 0) ? min(100, round(($totalLaporan / $targetHariKerja) * 100)) . '%' : '0%';
        $disetujuiCount = $allFilteredActivities->where('status_verifikasi', 'Disetujui')->count();
        $menungguReviewCount = $allFilteredActivities->where('status_verifikasi', 'Menunggu Review')->count();
        $avgProduktivitas = (float) ($validActivities->avg('nilai_produktivitas') ?? 0);
        $rasioTarget = min(1.0, $totalLaporan / max($targetHariKerja, 1));
        $nilaiProduktivitas = min(100.0, round($avgProduktivitas * $rasioTarget, 1));
        $bobotProd = ((float) ($pengaturan->bobot_produktivitas ?? 25)) / 100;
        $poinProduktivitas = round($nilaiProduktivitas * $bobotProd, 1);

        return view('pegawai.kegiatan', [
            'activities'          => $activities,
            'laporanKegiatan'     => $activities,
            'employee'            => $employee,
            'pengaturan'          => $pengaturan,
            'validMonth'          => $validMonth,
            'totalLaporan'        => $totalLaporan,
            'targetHariKerja'     => $targetHariKerja,
            'persenTargetLaporan' => $persenTargetLaporan,
            'disetujuiCount'      => $disetujuiCount,
            'menungguReviewCount' => $menungguReviewCount,
            'nilaiProduktivitas'  => $nilaiProduktivitas,
            'poinProduktivitas'   => $poinProduktivitas,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kegiatan'     => 'required|string|max:255',
            'deskripsi'         => 'required|string',
            'tanggal'           => 'required|date',
            'foto'              => 'nullable|image|mimes:jpeg,jpg,png,webp|max:10240',
            'surat_tugas'       => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:10240',
            'is_tugas_lapangan' => 'nullable|boolean',
            'jam_mulai_tugas'   => 'nullable|string',
        ], [
            'nama_kegiatan.required' => 'Nama kegiatan wajib diisi.',
            'deskripsi.required'     => 'Deskripsi uraian kegiatan wajib diisi.',
            'tanggal.required'       => 'Tanggal pelaksanaan kegiatan wajib ditentukan.',
            'surat_tugas.mimes'      => 'Berkas Surat Tugas harus berupa format JPG, PNG, atau PDF.',
        ]);

        $employee = Auth::user()->pegawai;
        if (!$employee) {
            return back()->with('error', 'Data pegawai tidak ditemukan.');
        }

        $tanggalReq = Carbon::parse($validated['tanggal'], 'Asia/Makassar')->toDateString();

        $isDinasLuar = PengajuanIzin::where('pegawai_id', $employee->id)
            ->where('jenis', 'Dinas Luar')
            ->where('status', 'Disetujui')
            ->whereDate('tanggal_mulai', '<=', $tanggalReq)
            ->whereDate('tanggal_selesai', '>=', $tanggalReq)
            ->exists();

        $presensi = Presensi::where('pegawai_id', $employee->id)
            ->whereDate('tanggal', $tanggalReq)
            ->first();

        $isTugasLapangan = $request->boolean('is_tugas_lapangan');

        if ($isTugasLapangan) {
            if (!$request->hasFile('foto')) {
                return back()->with('error', 'Laporan tugas lapangan wajib menyertakan Foto Dokumentasi / Selfie di lokasi tugas.');
            }
            if (!$request->hasFile('surat_tugas')) {
                return back()->with('error', 'Laporan tugas lapangan wajib menyertakan Foto / Berkas Surat Tugas.');
            }
        } elseif (!$isDinasLuar) {
            if (!$presensi || !$presensi->jam_masuk) {
                return back()->with('error', 'Anda belum melakukan Absen Datang di kantor. Laporan kegiatan reguler hanya dapat dikirim selama jam kerja, atau centang pilihan "Tugas Lapangan / Dinas Luar" jika langsung bertugas di luar kantor.');
            }
            if ($presensi->jam_pulang) {
                return back()->with('error', 'Anda sudah melakukan Absen Pulang. Jam kerja telah selesai sehingga tidak dapat menambah laporan kegiatan.');
            }
        }

        $photoPath = $request->hasFile('foto')
            ? SecureFileHandler::storeUploadedFile($request->file('foto'), 'kegiatan', 'keg_' . $employee->id)
            : null;
        $suratTugasPath = $request->hasFile('surat_tugas')
            ? SecureFileHandler::storeUploadedFile($request->file('surat_tugas'), 'surat_tugas', 'spt_' . $employee->id)
            : null;

        try {
            DB::transaction(function () use ($validated, $employee, $tanggalReq, $photoPath, $suratTugasPath, $isTugasLapangan, $request, $presensi) {
                $hasilProduktivitas = LaporanKegiatan::hitungProduktivitas([
                    'nama_kegiatan' => $validated['nama_kegiatan'],
                    'tanggal'       => $validated['tanggal'],
                    'deskripsi'     => $validated['deskripsi'],
                    'foto'          => $photoPath,
                ], $employee->id);

                $jamMulai = Carbon::now('Asia/Makassar')->format('H:i:s');
                if ($request->filled('jam_mulai_tugas')) {
                    $inputJam = trim((string) $request->input('jam_mulai_tugas'));
                    if (preg_match('/^\d{1,2}:\d{2}$/', $inputJam)) {
                        $jamMulai = $inputJam . ':00';
                    } elseif (preg_match('/^\d{1,2}:\d{2}:\d{2}$/', $inputJam)) {
                        $jamMulai = $inputJam;
                    }
                }

                LaporanKegiatan::create([
                    'pegawai_id'             => $employee->id,
                    'tanggal'                => $validated['tanggal'],
                    'nama_kegiatan'          => $validated['nama_kegiatan'],
                    'deskripsi'              => $validated['deskripsi'],
                    'foto'                   => $photoPath,
                    'surat_tugas'            => $suratTugasPath,
                    'is_tugas_lapangan'      => $isTugasLapangan,
                    'waktu_kirim'            => $jamMulai,
                    'nilai_produktivitas'    => $hasilProduktivitas['nilai'],
                    'kategori_produktivitas' => $hasilProduktivitas['kategori'],
                    'status_verifikasi'      => 'Menunggu Review',
                ]);

                if ($isTugasLapangan) {
                    $schedule = JadwalKerjaService::resolveForDate($employee, $tanggalReq);
                    if (!$presensi) {
                        Presensi::create([
                            'pegawai_id'      => $employee->id,
                            'tanggal'         => $tanggalReq,
                            'jam_masuk'       => $jamMulai,
                            'status_masuk'    => 'Tepat Waktu',
                            'jarak_masuk'     => 0,
                            'status'          => 'Dinas Luar',
                            'shift'           => $schedule['shift'],
                            'jenis_kehadiran' => 'Reguler',
                            'keterangan'      => 'Dinas Luar Lapangan (Menunggu Review)',
                        ]);
                    } elseif ($presensi->status === 'Alpha' || empty($presensi->jam_masuk)) {
                        $presensi->update([
                            'jam_masuk'    => $jamMulai,
                            'status_masuk' => 'Tepat Waktu',
                            'jarak_masuk'  => 0,
                            'status'       => 'Dinas Luar',
                            'keterangan'   => 'Dinas Luar Lapangan (Menunggu Review)',
                        ]);
                    }
                }

                SkorKinerja::simpanAtauPerbarui(
                    $employee->id,
                    Carbon::parse($tanggalReq, 'Asia/Makassar')->format('Y-m')
                );
            });
        } catch (\Throwable $e) {
            SecureFileHandler::deleteIfExists($photoPath);
            SecureFileHandler::deleteIfExists($suratTugasPath);
            throw $e;
        }

        return back()->with('success', 'Laporan kegiatan harian berhasil dikirim untuk verifikasi admin/atasan.');
    }

    /**
     * Pegawai memperbaiki & mengajukan ulang laporan kegiatan yang berstatus 'Ditolak'.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $employee = Auth::user()->pegawai;
        $laporan = LaporanKegiatan::findOrFail($id);

        if (!$employee || (int) $laporan->pegawai_id !== (int) $employee->id) {
            abort(403, 'Anda tidak berwenang mengubah laporan kegiatan pegawai lain.');
        }

        if ($laporan->status_verifikasi !== 'Ditolak') {
            return back()->with('error', 'Hanya laporan berstatus Ditolak yang dapat direvisi dan diajukan ulang.');
        }

        $validated = $request->validate([
            'nama_kegiatan' => 'required|string|max:255',
            'deskripsi'     => 'required|string',
            'foto'          => 'nullable|image|mimes:jpeg,jpg,png,webp|max:10240',
            'surat_tugas'   => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:10240',
        ]);

        $newPhoto = $request->hasFile('foto')
            ? SecureFileHandler::storeUploadedFile($request->file('foto'), 'kegiatan', 'keg_' . $employee->id)
            : null;
        $newSurat = $request->hasFile('surat_tugas')
            ? SecureFileHandler::storeUploadedFile($request->file('surat_tugas'), 'surat_tugas', 'spt_' . $employee->id)
            : null;

        $oldPhoto = $newPhoto ? $laporan->foto : null;
        $oldSurat = $newSurat ? $laporan->surat_tugas : null;

        try {
            DB::transaction(function () use ($laporan, $employee, $validated, $newPhoto, $newSurat) {
                $finalFoto = $newPhoto ?? $laporan->foto;
                $finalSurat = $newSurat ?? $laporan->surat_tugas;

                $hasilProduktivitas = LaporanKegiatan::hitungProduktivitas([
                    'nama_kegiatan' => $validated['nama_kegiatan'],
                    'tanggal'       => Carbon::parse($laporan->tanggal, 'Asia/Makassar')->toDateString(),
                    'deskripsi'     => $validated['deskripsi'],
                    'foto'          => $finalFoto,
                ], $employee->id, $laporan->id);

                $laporan->update([
                    'nama_kegiatan'          => $validated['nama_kegiatan'],
                    'deskripsi'              => $validated['deskripsi'],
                    'foto'                   => $finalFoto,
                    'surat_tugas'            => $finalSurat,
                    'nilai_produktivitas'    => $hasilProduktivitas['nilai'],
                    'kategori_produktivitas' => $hasilProduktivitas['kategori'],
                    'nilai_kualitas'         => 0,
                    'kategori_kualitas'      => null,
                    'status_verifikasi'      => 'Menunggu Review',
                    'jumlah_revisi'          => (int) ($laporan->jumlah_revisi ?? 0) + 1,
                    'terakhir_direvisi_pada' => Carbon::now('Asia/Makassar'),
                ]);

                if ($laporan->is_tugas_lapangan) {
                    $schedule = JadwalKerjaService::resolveForDate($employee, $laporan->tanggal);
                    Presensi::upsertForDate(
                        $employee->id,
                        Carbon::parse($laporan->tanggal, 'Asia/Makassar')->toDateString(),
                        [
                            'jam_masuk'       => $laporan->waktu_kirim ?? '07:30:00',
                            'status_masuk'    => 'Tepat Waktu',
                            'jarak_masuk'     => 0,
                            'status'          => 'Dinas Luar',
                            'shift'           => $schedule['shift'],
                            'jenis_kehadiran' => 'Reguler',
                            'keterangan'      => 'Dinas Luar Lapangan (Menunggu Review Ulang)',
                        ]
                    );
                }

                SkorKinerja::simpanAtauPerbarui(
                    $employee->id,
                    Carbon::parse($laporan->tanggal, 'Asia/Makassar')->format('Y-m')
                );

                // Tandai notifikasi penolakan laporan ini sebagai sudah dibaca karena pegawai telah menindaklanjutinya
                Auth::user()->unreadNotifications()
                    ->where('type', \App\Notifications\LaporanKegiatanDitolakNotification::class)
                    ->get()
                    ->filter(fn ($n) => (int) ($n->data['laporan_id'] ?? 0) === (int) $laporan->id)
                    ->each->markAsRead();
            });
        } catch (\Throwable $e) {
            SecureFileHandler::deleteIfExists($newPhoto);
            SecureFileHandler::deleteIfExists($newSurat);
            throw $e;
        }

        SecureFileHandler::deleteIfExists($oldPhoto);
        SecureFileHandler::deleteIfExists($oldSurat);

        return back()->with('success', 'Perbaikan laporan kegiatan berhasil diajukan ulang untuk ditinjau kembali.');
    }

    /**
     * Bangun query terfilter & tersortir untuk kegiatan pegawai (dipakai layar & PDF).
     */
    private function buildFilteredQuery(\App\Models\Pegawai $employee, Request $request): \Illuminate\Database\Eloquent\Builder
    {
        $query = LaporanKegiatan::where('pegawai_id', $employee->id);

        $monthInput = (string) $request->query('month', '');
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthInput)) {
            $parsed = Carbon::parse($monthInput . '-01', 'Asia/Makassar');
            $query->whereYear('tanggal', $parsed->year)
                ->whereMonth('tanggal', $parsed->month);
        }

        if ($request->filled('status') && $request->status !== 'semua') {
            $query->where('status_verifikasi', $request->status);
        }

        if ($request->filled('search')) {
            $search = addcslashes((string) $request->search, '%_');
            $query->where(function ($q) use ($search) {
                $q->where('nama_kegiatan', 'like', '%' . $search . '%')
                    ->orWhere('deskripsi', 'like', '%' . $search . '%');
            });
        }

        [$sortCol, $sortDir] = ExportQueryHelper::resolveSort(
            $request,
            'sort',
            'dir',
            ['tanggal', 'nama_kegiatan', 'status_verifikasi', 'nilai_produktivitas'],
            'tanggal',
            'desc'
        );

        $query->orderBy($sortCol, $sortDir);
        if ($sortCol !== 'tanggal') {
            $query->orderBy('tanggal', 'desc');
        }
        $query->orderBy('waktu_kirim', 'asc')->orderBy('id', 'asc');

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
        $kegiatan = $query->paginate($perPage)->getCollection();
        $monthLabel = $validMonth
            ? Carbon::parse($validMonth . '-01', 'Asia/Makassar')->translatedFormat('F Y')
            : 'Keseluruhan';
        $settings = PengaturanKantor::getPengaturan();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pegawai.exports.kegiatan-pdf', compact('employee', 'kegiatan', 'monthLabel', 'settings'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('Laporan_Kegiatan_' . str_replace(' ', '_', $employee->nama) . '.pdf');
    }

    /**
     * Tandai notifikasi milik pegawai yang sedang login sebagai telah dibaca dan arahkan ke detail kegiatan.
     */
    public function bukaNotifikasi(string $id): RedirectResponse
    {
        $user = Auth::user();
        $notification = $user->notifications()->findOrFail($id);

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        $data = (array) $notification->data;
        if (($data['kategori'] ?? '') === 'pengajuan_izin_diputuskan') {
            $params = [];
            if (!empty($data['pengajuan_id'])) {
                $params['highlight'] = (int) $data['pengajuan_id'];
            }
            return redirect()->route('pegawai.pengajuan', $params);
        }

        $laporanId = (int) ($data['laporan_id'] ?? 0);
        $params = [];
        if ($laporanId > 0) {
            $params['detail'] = $laporanId;
        }
        if (!empty($data['tanggal_kegiatan'])) {
            $params['month'] = substr((string) $data['tanggal_kegiatan'], 0, 7);
        }

        return redirect()->route('pegawai.kegiatan', $params);
    }

    /**
     * Tandai seluruh notifikasi database milik pegawai sebagai telah dibaca.
     */
    public function bacaSemuaNotifikasi(): RedirectResponse
    {
        Auth::user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
    }
}
