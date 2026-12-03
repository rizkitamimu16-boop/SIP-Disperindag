<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApprovalLog;
use App\Models\LaporanKegiatan;
use App\Models\Pegawai;
use App\Models\Presensi;
use App\Models\SkorKinerja;
use App\Models\SuratPeringatan;
use App\Notifications\LaporanKegiatanDitolakNotification;
use App\Services\HolidayService;
use App\Services\JadwalKerjaService;
use App\Support\SecureFileHandler;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AdminKegiatanController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $isKabid = $user ? $user->isKabid() : false;
        $kabidBidang = $isKabid ? $user->bidang : null;

        $query = LaporanKegiatan::with('pegawai')->latest();

        if ($isKabid) {
            $query->whereHas('pegawai', fn ($q) => $q->where('bidang', $kabidBidang));
        }

        if ($request->filled('date') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->date)) {
            $query->whereDate('tanggal', $request->date);
        }

        if ($request->filled('status') && $request->status !== 'Semua Status') {
            $query->where('status_verifikasi', $request->status);
        }

        $activityReports = $query->get();

        $nowWita = Carbon::now('Asia/Makassar');
        $currentMonth = $nowWita->month;
        $currentYear = $nowWita->year;

        $statsBase = LaporanKegiatan::whereMonth('tanggal', $currentMonth)->whereYear('tanggal', $currentYear);
        if ($isKabid) {
            $statsBase->whereHas('pegawai', fn ($q) => $q->where('bidang', $kabidBidang));
        }

        $totalLaporan = (clone $statsBase)->count();
        $terverifikasi = (clone $statsBase)->where('status_verifikasi', 'Disetujui')->count();
        $menungguReview = (clone $statsBase)->where('status_verifikasi', 'Menunggu Review')->count();
        $avgProduktivitas = number_format((float) ((clone $statsBase)->where('status_verifikasi', '!=', 'Ditolak')->avg('nilai_produktivitas') ?? 0), 1);

        $bidangData = $isKabid && $kabidBidang
            ? [$kabidBidang => ['masuk' => 0, 'terverifikasi' => 0]]
            : [
                'Perindustrian'         => ['masuk' => 0, 'terverifikasi' => 0],
                'Perdagangan'           => ['masuk' => 0, 'terverifikasi' => 0],
                'Sekretariat'           => ['masuk' => 0, 'terverifikasi' => 0],
                'Perlindungan Konsumen' => ['masuk' => 0, 'terverifikasi' => 0],
            ];

        $laporanBulanIniQuery = LaporanKegiatan::with('pegawai')
            ->whereMonth('tanggal', $currentMonth)
            ->whereYear('tanggal', $currentYear);
        if ($isKabid) {
            $laporanBulanIniQuery->whereHas('pegawai', fn ($q) => $q->where('bidang', $kabidBidang));
        }
        $laporanBulanIni = $laporanBulanIniQuery->get();
        foreach ($laporanBulanIni as $lap) {
            $b = $lap->pegawai->bidang ?? 'Lainnya';
            if (isset($bidangData[$b])) {
                $bidangData[$b]['masuk']++;
                if ($lap->status_verifikasi === 'Disetujui') {
                    $bidangData[$b]['terverifikasi']++;
                }
            }
        }

        $trenLabels = [];
        $trenData = [];
        $todayWita = Carbon::today('Asia/Makassar');
        $startTren = (clone $todayWita)->subDays(6)->toDateString();
        $endTren = $todayWita->toDateString();

        $dailyCountsQuery = LaporanKegiatan::selectRaw('DATE(tanggal) as tgl, COUNT(*) as total')
            ->whereDate('tanggal', '>=', $startTren)
            ->whereDate('tanggal', '<=', $endTren);
        if ($isKabid) {
            $dailyCountsQuery->whereHas('pegawai', fn ($q) => $q->where('bidang', $kabidBidang));
        }
        $dailyCounts = $dailyCountsQuery->groupBy(DB::raw('DATE(tanggal)'))
            ->pluck('total', 'tgl');

        for ($i = 6; $i >= 0; $i--) {
            $d = (clone $todayWita)->subDays($i);
            $dKey = $d->toDateString();
            $trenLabels[] = $d->format('d M');
            $trenData[] = (int) ($dailyCounts[$dKey] ?? 0);
        }

        return view('admin.laporan-kegiatan', [
            'activityReports'  => $activityReports,
            'laporanKegiatan'  => $activityReports,
            'totalLaporan'     => $totalLaporan,
            'terverifikasi'    => $terverifikasi,
            'menungguReview'   => $menungguReview,
            'avgProduktivitas' => $avgProduktivitas,
            'chartBidang'      => $bidangData,
            'chartTrenLabels'  => $trenLabels,
            'chartTrenData'    => $trenData,
            'isKabid'          => $isKabid,
            'kabidBidang'      => $kabidBidang,
        ]);
    }

    /**
     * Verifikasi laporan kegiatan:
     * - Disetujui: wajib memiliki nilai_kualitas (0-100) & masuk hitungan IKP.
     * - Ditolak: wajib alasan penolakan (catatan_kualitas); data TIDAK dihapus permanen,
     *   status disimpan 'Ditolak' agar pegawai melihat alasan penolakan dan bisa mengajukan ulang.
     */
    public function verifikasi(Request $request, int $id, HolidayService $holidayService): RedirectResponse
    {
        $validated = $request->validate([
            'status_verifikasi' => 'required|in:Disetujui,Ditolak',
            'nilai_kualitas'    => 'nullable|numeric|min:0|max:100',
            'catatan_kualitas'  => 'nullable|string|max:1000',
        ]);

        $user = auth()->user();

        if ($validated['status_verifikasi'] === 'Ditolak') {
            $alasanTolak = trim((string) ($validated['catatan_kualitas'] ?? ''));
            if ($alasanTolak === '') {
                return back()->with('error', 'Alasan penolakan (catatan evaluasi) wajib diisi saat menolak laporan kegiatan.');
            }

            $namaKegiatan = '';
            DB::transaction(function () use ($id, $alasanTolak, $holidayService, $user, &$namaKegiatan) {
                $laporan = LaporanKegiatan::with(['pegawai.user'])->lockForUpdate()->findOrFail($id);
                if ($user && $user->isKabid() && trim((string) ($laporan->pegawai->bidang ?? '')) !== trim((string) ($user->bidang ?? ''))) {
                    abort(403, 'Anda tidak berwenang memverifikasi kegiatan pegawai di luar bidang Anda.');
                }

                $namaKegiatan = $laporan->nama_kegiatan;
                $pegawai = $laporan->pegawai;
                $pegawaiId = $laporan->pegawai_id;
                $previousStatus = $laporan->status_verifikasi;
                $previousReason = trim((string) ($laporan->catatan_kualitas ?? ''));
                $tanggalCarbon = Carbon::parse($laporan->tanggal, 'Asia/Makassar');
                $tanggalLap = $tanggalCarbon->toDateString();
                $periode = $tanggalCarbon->format('Y-m');
                $todayStr = Carbon::today('Asia/Makassar')->toDateString();
                $nowWita = Carbon::now('Asia/Makassar');

                $laporan->update([
                    'status_verifikasi'  => 'Ditolak',
                    'nilai_kualitas'     => 0,
                    'kategori_kualitas'  => null,
                    'catatan_kualitas'   => $alasanTolak,
                    'diverifikasi_oleh'  => $user?->id,
                    'tanggal_verifikasi' => $nowWita,
                ]);

                ApprovalLog::record(
                    'laporan_kegiatan',
                    $laporan->id,
                    'Ditolak',
                    $previousStatus,
                    'Ditolak',
                    $alasanTolak,
                    $user
                );

                // Buat notifikasi untuk pemilik laporan tanpa duplikasi saat penolakan diulang pada laporan yang sudah Ditolak
                $targetUser = $pegawai?->user;
                if ($targetUser) {
                    $existingUnread = $targetUser->unreadNotifications()
                        ->where('type', LaporanKegiatanDitolakNotification::class)
                        ->get()
                        ->first(fn ($n) => (int) ($n->data['laporan_id'] ?? 0) === (int) $laporan->id);

                    if ($existingUnread) {
                        if ($previousReason !== $alasanTolak) {
                            $existingUnread->update([
                                'data' => (new LaporanKegiatanDitolakNotification($laporan, $alasanTolak, $user, $nowWita))->toArray($targetUser),
                            ]);
                        }
                    } elseif ($previousStatus !== 'Ditolak') {
                        $targetUser->notify(new LaporanKegiatanDitolakNotification(
                            $laporan,
                            $alasanTolak,
                            $user,
                            $nowWita
                        ));
                    } else {
                        // Jika pernah ditolak lalu notifikasi lama sudah dibaca dan penolak mengirim ulang alasan berbeda, buat notifikasi baru
                        if ($previousReason !== $alasanTolak) {
                            $targetUser->notify(new LaporanKegiatanDitolakNotification(
                                $laporan,
                                $alasanTolak,
                                $user,
                                $nowWita
                            ));
                        }
                    }
                }

                // Jika tugas lapangan ditolak, batalkan dispensasi sementara Dinas Luar jika belum ada bukti hadir lain
                if ($laporan->is_tugas_lapangan) {
                    $hasOtherApprovedFieldTask = LaporanKegiatan::where('pegawai_id', $pegawaiId)
                        ->whereDate('tanggal', $tanggalLap)
                        ->where('is_tugas_lapangan', true)
                        ->where('status_verifikasi', 'Disetujui')
                        ->where('id', '!=', $laporan->id)
                        ->exists();

                    if (!$hasOtherApprovedFieldTask) {
                        $presensi = Presensi::where('pegawai_id', $pegawaiId)
                            ->whereDate('tanggal', $tanggalLap)
                            ->first();

                        if ($presensi && ($presensi->status === 'Dinas Luar' || str_contains((string) ($presensi->keterangan ?? ''), 'Lapangan'))) {
                            if (empty($presensi->foto_masuk)) {
                                if (JadwalKerjaService::isFridayWfh($tanggalCarbon)) {
                                    $presensi->update([
                                        'status'          => 'WFH',
                                        'jenis_kehadiran' => 'WFH',
                                        'keterangan'      => 'Laporan Tugas Lapangan Ditolak — Status kembali WFH Jumat',
                                    ]);
                                } elseif ($tanggalLap < $todayStr && !$holidayService->isHoliday($tanggalLap)) {
                                    $presensi->update([
                                        'status'       => 'Alpha',
                                        'jam_masuk'    => null,
                                        'status_masuk' => null,
                                        'jarak_masuk'  => null,
                                        'jam_pulang'   => null,
                                        'status_pulang'=> null,
                                        'keterangan'   => 'Laporan Tugas Lapangan Ditolak (Alpha)',
                                    ]);
                                } else {
                                    $presensi->delete();
                                }
                            }
                        }
                    }
                }

                SkorKinerja::simpanAtauPerbarui($pegawaiId, $periode);

                if ($pegawai) {
                    SuratPeringatan::syncDraftSpForPegawai($pegawai);
                }
            });

            return back()->with('success', "Laporan kegiatan '{$namaKegiatan}' ditolak. Pegawai dapat memperbaiki dan mengajukan ulang laporan ini.");
        }

        if (!isset($validated['nilai_kualitas']) || $validated['nilai_kualitas'] === '') {
            return back()->with('error', 'Silakan masukkan Nilai Kualitas (0 - 100) sebelum menyetujui laporan.');
        }

        $nilai = (float) $validated['nilai_kualitas'];
        if ($nilai >= 90) {
            $kategori = 'A';
        } elseif ($nilai >= 80) {
            $kategori = 'B';
        } elseif ($nilai >= 70) {
            $kategori = 'C';
        } else {
            $kategori = 'D';
        }

        DB::transaction(function () use ($id, $validated, $nilai, $kategori, $user) {
            $laporan = LaporanKegiatan::with(['pegawai.user'])->lockForUpdate()->findOrFail($id);
            if ($user && $user->isKabid() && trim((string) ($laporan->pegawai->bidang ?? '')) !== trim((string) ($user->bidang ?? ''))) {
                abort(403, 'Anda tidak berwenang memverifikasi kegiatan pegawai di luar bidang Anda.');
            }

            $previousStatus = $laporan->status_verifikasi;
            $nowWita = Carbon::now('Asia/Makassar');
            $catatanKualitas = $validated['catatan_kualitas'] ?? $laporan->catatan_kualitas;

            $laporan->update([
                'status_verifikasi'  => 'Disetujui',
                'nilai_kualitas'     => $nilai,
                'kategori_kualitas'  => $kategori,
                'catatan_kualitas'   => $catatanKualitas,
                'diverifikasi_oleh'  => $user?->id,
                'tanggal_verifikasi' => $nowWita,
            ]);

            ApprovalLog::record(
                'laporan_kegiatan',
                $laporan->id,
                'Disetujui',
                $previousStatus,
                'Disetujui',
                $catatanKualitas,
                $user,
                ['nilai_kualitas' => $nilai, 'kategori_kualitas' => $kategori]
            );

            if ($laporan->is_tugas_lapangan) {
                $pegawai = $laporan->pegawai;
                $schedule = $pegawai
                    ? JadwalKerjaService::resolveForDate($pegawai, $laporan->tanggal)
                    : ['shift' => 'Full Day'];

                Presensi::upsertForDate(
                    (int) $laporan->pegawai_id,
                    Carbon::parse($laporan->tanggal, 'Asia/Makassar')->toDateString(),
                    [
                        'jam_masuk'       => $laporan->waktu_kirim ?? '07:30:00',
                        'status_masuk'    => 'Tepat Waktu',
                        'jarak_masuk'     => 0,
                        'status'          => 'Dinas Luar',
                        'shift'           => $schedule['shift'],
                        'jenis_kehadiran' => 'Reguler',
                        'keterangan'      => 'Dinas Luar Lapangan (Disetujui)',
                    ]
                );
            }

            SkorKinerja::simpanAtauPerbarui(
                $laporan->pegawai_id,
                Carbon::parse($laporan->tanggal, 'Asia/Makassar')->format('Y-m')
            );
        });

        return back()->with('success', "Laporan kegiatan berhasil diverifikasi dengan predikat Kualitas {$kategori}.");
    }

    /**
     * Hapus laporan kegiatan secara permanen (hard delete + hapus file lampiran miliknya sendiri).
     */
    public function destroy(int $id): RedirectResponse
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Anda tidak berwenang menghapus laporan kegiatan.');
        }

        $laporan = LaporanKegiatan::with('pegawai')->findOrFail($id);
        $laporanBidang = trim((string) ($laporan->pegawai->bidang ?? ''));
        $userBidang = trim((string) ($user->bidang ?? ''));

        if ($user->isKabid() && ($laporanBidang === '' || $laporanBidang !== $userBidang)) {
            abort(403, 'Anda tidak berwenang menghapus kegiatan pegawai di luar bidang Anda.');
        }

        $fotoPath = $laporan->foto;
        $suratTugasPath = $laporan->surat_tugas;
        $pegawaiId = (int) $laporan->pegawai_id;
        $periode = Carbon::parse($laporan->tanggal, 'Asia/Makassar')->format('Y-m');
        $namaKegiatan = $laporan->nama_kegiatan;

        DB::transaction(function () use ($laporan, $pegawaiId, $periode) {
            $laporan->delete();
            SkorKinerja::simpanAtauPerbarui($pegawaiId, $periode);
        });

        // Hapus file fisik setelah transaksi DB sukses, hanya jika tidak lagi dipakai oleh laporan lain
        foreach (array_unique(array_filter([$fotoPath, $suratTugasPath])) as $attachmentPath) {
            $isStillReferenced = LaporanKegiatan::where('foto', $attachmentPath)
                ->orWhere('surat_tugas', $attachmentPath)
                ->exists();

            if (!$isStillReferenced) {
                SecureFileHandler::deleteIfExists($attachmentPath);
            }
        }

        Log::info('Laporan kegiatan dihapus permanen.', [
            'laporan_id'   => $id,
            'pegawai_id'   => $pegawaiId,
            'bidang'       => $laporanBidang,
            'dihapus_oleh' => $user->id,
            'peran_admin'  => $user->isKabid() ? 'kabid' : 'admin',
        ]);

        return back()->with('success', "Laporan kegiatan '{$namaKegiatan}' berhasil dihapus permanen dari sistem.");
    }
}
