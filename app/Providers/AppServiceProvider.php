<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\PengajuanIzin;
use App\Models\LaporanKegiatan;
use App\Models\SuratPeringatan;
use App\Notifications\LaporanKegiatanDitolakNotification;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Services\HolidayService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // View Composer untuk Lonceng Notifikasi di Header (Admin & Pegawai) — memoized per request
        View::composer(['components.notification-bell', 'components.header'], function ($view) {
            if (!Auth::check()) {
                $view->with(['notifCount' => 0, 'notifItems' => []]);
                return;
            }

            $user = Auth::user();
            $request = request();
            $cacheKey = '_sip_notif_payload_' . $user->id;
            if ($request && $request->attributes->has($cacheKey)) {
                $cached = $request->attributes->get($cacheKey);
                $view->with($cached);
                return;
            }

            $notifItems = [];
            $notifCount = 0;

            try {
                $userRole = strtolower($user->peran ?? $user->role ?? '');
                if ($userRole === 'admin' || $userRole === 'administrator') {
                    $isKabid = method_exists($user, 'isKabid') && $user->isKabid();
                    $kabidBidang = $user->bidang ?? null;

                    // 1. Pengajuan Izin / Cuti / Sakit yang menunggu review (scope bidang untuk Kabid)
                    try {
                        $izinQuery = PengajuanIzin::with('pegawai')
                            ->where('status', PengajuanIzin::STATUS_PENDING);
                        if ($isKabid && $kabidBidang) {
                            $izinQuery->whereHas('pegawai', fn($q) => $q->where('bidang', $kabidBidang));
                        }
                        $izins = $izinQuery->latest()->take(8)->get();
                        foreach ($izins as $izin) {
                            $notifItems[] = [
                                'type'  => 'izin',
                                'title' => 'Pengajuan ' . ($izin->jenis ?? 'Dispensasi'),
                                'desc'  => ($izin->pegawai->nama ?? 'Pegawai') . ' mengajukan dispensasi (' . ($izin->jenis ?? 'Izin') . ')',
                                'time'  => $izin->created_at ? $izin->created_at->diffForHumans() : 'Baru saja',
                                'url'   => route('admin.pengajuan'),
                                'icon'  => 'calendar',
                                'color' => 'blue',
                            ];
                        }
                    } catch (\Exception $e) {}

                    // 2. Laporan Kegiatan yang menunggu verifikasi (scope bidang untuk Kabid)
                    try {
                        $kegiatanQuery = LaporanKegiatan::with('pegawai')
                            ->where('status_verifikasi', 'Menunggu Review');
                        if ($isKabid && $kabidBidang) {
                            $kegiatanQuery->whereHas('pegawai', fn($q) => $q->where('bidang', $kabidBidang));
                        }
                        $kegiatans = $kegiatanQuery->latest()->take(8)->get();
                        foreach ($kegiatans as $keg) {
                            $notifItems[] = [
                                'type'  => 'kegiatan',
                                'title' => 'Verifikasi Laporan',
                                'desc'  => ($keg->pegawai->nama ?? 'Pegawai') . ' mengirim laporan: ' . Str::limit($keg->nama_kegiatan ?? 'Kegiatan', 28),
                                'time'  => $keg->created_at ? $keg->created_at->diffForHumans() : 'Baru saja',
                                'url'   => route('admin.kegiatan'),
                                'icon'  => 'clipboard',
                                'color' => 'emerald',
                            ];
                        }
                    } catch (\Exception $e) {}

                    // 3. Draf SP baru yang belum bernomor (Hanya untuk Super Admin & Admin Global; Kabid tidak mengelola SP)
                    if (!$isKabid) {
                        try {
                            $sps = SuratPeringatan::with('pegawai')
                                ->where(function($q) {
                                    $q->whereNull('nomor_surat')->orWhere('nomor_surat', '');
                                })
                                ->latest()
                                ->take(5)
                                ->get();
                            foreach ($sps as $sp) {
                                $notifItems[] = [
                                    'type'  => 'sp',
                                    'title' => 'Draf ' . ($sp->tingkat_sp ?? 'SP'),
                                    'desc'  => ($sp->pegawai->nama ?? 'Pegawai') . ' terdeteksi ' . ($sp->jumlah_alpha ?? 0) . ' kali Alpha',
                                    'time'  => $sp->created_at ? $sp->created_at->diffForHumans() : 'Baru saja',
                                    'url'   => route('admin.sp'),
                                    'icon'  => 'alert',
                                    'color' => 'amber',
                                ];
                            }
                        } catch (\Exception $e) {}
                    }

                    // Hitung total seluruh tugas pending yang masih perlu ditindaklanjuti
                    $pIzinQ = PengajuanIzin::where('status', PengajuanIzin::STATUS_PENDING);
                    if ($isKabid && $kabidBidang) {
                        $pIzinQ->whereHas('pegawai', fn($q) => $q->where('bidang', $kabidBidang));
                    }
                    $pendingIzinCount = $pIzinQ->count();

                    $pKegQ = LaporanKegiatan::where('status_verifikasi', 'Menunggu Review');
                    if ($isKabid && $kabidBidang) {
                        $pKegQ->whereHas('pegawai', fn($q) => $q->where('bidang', $kabidBidang));
                    }
                    $pendingKegiatanCount = $pKegQ->count();

                    $pendingSpCount = 0;
                    if (!$isKabid) {
                        $pendingSpCount = SuratPeringatan::where(function($q) {
                            $q->whereNull('nomor_surat')->orWhere('nomor_surat', '');
                        })->count();
                    }

                    $notifCount = max(count($notifItems), $pendingIzinCount + $pendingKegiatanCount + $pendingSpCount);

                } elseif (($userRole === 'pegawai' || $userRole === 'staff') && $user->pegawai) {
                    $pegawaiId = $user->pegawai->id;
                    $unreadDbCount = 0;
                    $notifiedPengajuanIds = [];

                    // 1. Notifikasi database resmi (Penolakan Laporan Kegiatan & Keputusan Pengajuan Izin/Cuti)
                    try {
                        $dbNotifs = $user->notifications()->latest()->take(10)->get();
                        $unreadDbCount = $user->unreadNotifications()->count();

                        foreach ($dbNotifs as $notif) {
                            $data = (array) $notif->data;
                            $isUnread = $notif->read_at === null;
                            $kategori = $data['kategori'] ?? 'kegiatan_ditolak';

                            if ($kategori === 'pengajuan_izin_diputuskan') {
                                if (!empty($data['pengajuan_id'])) {
                                    $notifiedPengajuanIds[] = (int) $data['pengajuan_id'];
                                }
                                $pemrosesText = trim(($data['pemroses_nama'] ?? 'Administrator')
                                    . (!empty($data['pemroses_jabatan']) ? ' (' . $data['pemroses_jabatan'] . ')' : ''));
                                $isApprovedIzin = ($data['status'] ?? '') === 'Disetujui';
                                $catatanText = !empty($data['catatan_admin']) ? ' — Catatan: ' . $data['catatan_admin'] : '';

                                $notifItems[] = [
                                    'id'        => $notif->id,
                                    'type'      => $kategori,
                                    'is_unread' => $isUnread,
                                    'title'     => $data['judul'] ?? ('Pengajuan ' . ($data['status'] ?? '')),
                                    'desc'      => 'Permohonan ' . ($data['jenis'] ?? 'Dispensasi') . ' (' . ($data['tanggal_mulai'] ?? '-') . ')' . $catatanText,
                                    'meta'      => ($isApprovedIzin ? 'Disetujui' : 'Ditolak') . ' oleh ' . $pemrosesText . ' • ' . ($data['tanggal_keputusan_label'] ?? ''),
                                    'time'      => $data['tanggal_keputusan_label'] ?? ($notif->created_at ? $notif->created_at->diffForHumans() : 'Baru saja'),
                                    'url'       => route('pegawai.notifikasi.baca', $notif->id),
                                    'icon'      => $isApprovedIzin ? 'check' : 'x',
                                    'color'     => $isApprovedIzin ? 'emerald' : 'rose',
                                ];
                                continue;
                            }

                            $penolakText = trim(($data['penolak_nama'] ?? 'Administrator')
                                . (!empty($data['penolak_jabatan']) ? ' (' . $data['penolak_jabatan'] . ')' : ''));

                            $notifItems[] = [
                                'id'        => $notif->id,
                                'type'      => $kategori,
                                'is_unread' => $isUnread,
                                'title'     => $data['judul'] ?? 'Laporan Kegiatan Ditolak',
                                'desc'      => ($data['nama_kegiatan'] ?? 'Laporan Kegiatan') . ' — Alasan: ' . ($data['alasan_penolakan'] ?? '-'),
                                'meta'      => 'Ditolak oleh ' . $penolakText . ' • ' . ($data['tanggal_penolakan_label'] ?? ''),
                                'time'      => $data['tanggal_penolakan_label'] ?? ($notif->created_at ? $notif->created_at->diffForHumans() : 'Baru saja'),
                                'url'       => route('pegawai.notifikasi.baca', $notif->id),
                                'icon'      => 'x',
                                'color'     => 'rose',
                            ];
                        }
                    } catch (\Exception $e) {}

                    // 2. Informasi status pengajuan izin lama (riwayat informasi jika belum tercatat via tabel notifications)
                    try {
                        $izinHistQuery = PengajuanIzin::where('pegawai_id', $pegawaiId)
                            ->whereIn('status', [PengajuanIzin::STATUS_APPROVED, PengajuanIzin::STATUS_REJECTED]);
                        if ($notifiedPengajuanIds !== []) {
                            $izinHistQuery->whereNotIn('id', $notifiedPengajuanIds);
                        }
                        $izins = $izinHistQuery->latest()->take(3)->get();
                        foreach ($izins as $izin) {
                            $isApproved = $izin->status === PengajuanIzin::STATUS_APPROVED;
                            $notifItems[] = [
                                'type'      => 'izin',
                                'is_unread' => false,
                                'title'     => 'Pengajuan ' . $izin->status,
                                'desc'      => 'Permohonan ' . $izin->jenis . ' Anda telah ' . strtolower($izin->status) . ' oleh Admin',
                                'time'      => $izin->updated_at ? $izin->updated_at->diffForHumans() : 'Baru saja',
                                'url'       => route('pegawai.pengajuan'),
                                'icon'      => $isApproved ? 'check' : 'x',
                                'color'     => $isApproved ? 'emerald' : 'rose',
                            ];
                        }
                    } catch (\Exception $e) {}

                    // 3. Status verifikasi laporan kegiatan Disetujui (riwayat informasi; Ditolak sudah lewat notifications DB)
                    try {
                        $kegiatans = LaporanKegiatan::where('pegawai_id', $pegawaiId)
                            ->where('status_verifikasi', 'Disetujui')
                            ->latest()
                            ->take(3)
                            ->get();
                        foreach ($kegiatans as $keg) {
                            $notifItems[] = [
                                'type'      => 'kegiatan',
                                'is_unread' => false,
                                'title'     => 'Laporan Disetujui',
                                'desc'      => Str::limit($keg->nama_kegiatan, 28) . ' (Nilai: ' . $keg->nilai_kualitas . ')',
                                'time'      => $keg->updated_at ? $keg->updated_at->diffForHumans() : 'Baru saja',
                                'url'       => route('pegawai.kegiatan', ['detail' => $keg->id]),
                                'icon'      => 'check',
                                'color'     => 'emerald',
                            ];
                        }
                    } catch (\Exception $e) {}

                    // 4. Surat Peringatan aktif yang telah diterbitkan
                    try {
                        $sps = SuratPeringatan::where('pegawai_id', $pegawaiId)
                            ->whereNotNull('nomor_surat')
                            ->where('nomor_surat', '!=', '')
                            ->where('status', 'Aktif')
                            ->latest()
                            ->take(3)
                            ->get();
                        foreach ($sps as $sp) {
                            $notifItems[] = [
                                'type'      => 'sp',
                                'is_unread' => false,
                                'title'     => 'Surat Peringatan: ' . $sp->tingkat_sp,
                                'desc'      => 'No: ' . $sp->nomor_surat . ' telah resmi diterbitkan',
                                'time'      => $sp->tanggal_terbit ? Carbon::parse($sp->tanggal_terbit)->diffForHumans() : 'Baru saja',
                                'url'       => route('pegawai.sp'),
                                'icon'      => 'alert',
                                'color'     => 'red',
                            ];
                        }
                    } catch (\Exception $e) {}

                    // Indikator jumlah notifikasi belum dibaca dihitung akurat dari unreadNotifications DB
                    $notifCount = $unreadDbCount;
                }
            } catch (\Exception $e) {
                // Jangan sampai error notifikasi menghentikan rendering halaman utama
            }

            $payload = compact('notifCount', 'notifItems');
            if ($request) {
                $request->attributes->set($cacheKey, $payload);
            }

            $view->with($payload);
        });
    }
}
