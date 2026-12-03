<?php

use App\Http\Controllers\Admin\AdminAbsensiController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminKegiatanController;
use App\Http\Controllers\Admin\AdminKinerjaController;
use App\Http\Controllers\Admin\AdminLaporanController;
use App\Http\Controllers\Admin\AdminPegawaiController;
use App\Http\Controllers\Admin\AdminPengajuanController;
use App\Http\Controllers\Admin\AdminPengaturanController;
use App\Http\Controllers\Admin\AdminProfilController;
use App\Http\Controllers\Admin\AdminSpController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\Pegawai\PegawaiAbsensiController;
use App\Http\Controllers\Pegawai\PegawaiDashboardController;
use App\Http\Controllers\Pegawai\PegawaiKegiatanController;
use App\Http\Controllers\Pegawai\PegawaiKinerjaController;
use App\Http\Controllers\Pegawai\PegawaiPengajuanController;
use App\Http\Controllers\Pegawai\PegawaiProfilController;
use App\Http\Controllers\Pegawai\PegawaiSpController;
use Illuminate\Support\Facades\Route;

// 1. Root Redirection
Route::get('/', function () {
    return redirect()->route('login');
});

// 2. Autentikasi & Aktivasi Kata Sandi Token
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');
Route::get('/password/setup/{token}', [AuthController::class, 'showPasswordSetupForm'])
    ->middleware('throttle:20,1')
    ->name('password.setup.form');
Route::post('/password/setup', [AuthController::class, 'completePasswordSetup'])
    ->middleware('throttle:10,1')
    ->name('password.setup.submit');

// 2b. Media & Lampiran Terproteksi (Wajib Auth + Verifikasi Otorisasi Bidang/Kepemilikan)
Route::get('/media/{path}', [MediaController::class, 'show'])
    ->where('path', '.*')
    ->name('media.show')
    ->middleware('auth');

// 3. Panel Administrator & Kepala Bidang (Wajib Auth & Peran: admin)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Data Pegawai & Penjadwalan Shift/Hari Kerja
    Route::get('/data-pegawai', [AdminPegawaiController::class, 'index'])->name('data-pegawai');
    Route::get('/pegawai', [AdminPegawaiController::class, 'index'])->name('pegawai');
    Route::post('/pegawai', [AdminPegawaiController::class, 'store'])->name('pegawai.store');
    Route::post('/data-pegawai', [AdminPegawaiController::class, 'store'])->name('data-pegawai.store');
    Route::post('/pegawai/{id}/reset-password', [AdminPegawaiController::class, 'resetPassword'])->name('pegawai.reset-password');
    Route::post('/data-pegawai/{id}/reset-password', [AdminPegawaiController::class, 'resetPassword'])->name('data-pegawai.reset-password');
    Route::put('/pegawai/{id}/jadwal', [AdminPegawaiController::class, 'updateSchedule'])->name('pegawai.jadwal.update');
    Route::put('/data-pegawai/{id}/jadwal', [AdminPegawaiController::class, 'updateSchedule'])->name('data-pegawai.jadwal.update');
    Route::put('/pegawai/{id}', [AdminPegawaiController::class, 'update'])->name('pegawai.update');
    Route::put('/data-pegawai/{id}', [AdminPegawaiController::class, 'update'])->name('data-pegawai.update');
    Route::delete('/pegawai/{id}', [AdminPegawaiController::class, 'destroy'])->name('pegawai.destroy');
    Route::delete('/data-pegawai/{id}', [AdminPegawaiController::class, 'destroy'])->name('data-pegawai.destroy');

    // Monitoring Absensi
    Route::get('/monitoring-absensi', [AdminAbsensiController::class, 'index'])->name('monitoring-absensi');
    Route::get('/absensi', [AdminAbsensiController::class, 'index'])->name('absensi');
    Route::patch('/monitoring-absensi/{id}/koreksi-shift', [AdminAbsensiController::class, 'updateShift'])->name('monitoring-absensi.koreksi-shift');

    // Laporan Kegiatan & Verifikasi
    Route::get('/laporan-kegiatan', [AdminKegiatanController::class, 'index'])->name('laporan-kegiatan');
    Route::get('/kegiatan', [AdminKegiatanController::class, 'index'])->name('kegiatan');
    Route::post('/kegiatan/{id}/verifikasi', [AdminKegiatanController::class, 'verifikasi'])
        ->whereNumber('id')
        ->name('kegiatan.verifikasi');
    Route::post('/laporan-kegiatan/{id}/verifikasi', [AdminKegiatanController::class, 'verifikasi'])
        ->whereNumber('id')
        ->name('laporan-kegiatan.verifikasi');
    Route::delete('/laporan-kegiatan/{id}', [AdminKegiatanController::class, 'destroy'])
        ->whereNumber('id')
        ->name('laporan-kegiatan.destroy');

    // Persetujuan Izin & Cuti
    Route::get('/persetujuan-izin-cuti', [AdminPengajuanController::class, 'index'])->name('persetujuan-izin-cuti');
    Route::get('/persetujuan', [AdminPengajuanController::class, 'index'])->name('persetujuan');
    Route::get('/pengajuan', [AdminPengajuanController::class, 'index'])->name('pengajuan');
    Route::post('/pengajuan/{id}/status', [AdminPengajuanController::class, 'updateStatus'])
        ->whereNumber('id')
        ->name('pengajuan.status');
    Route::post('/persetujuan-izin-cuti/{id}/status', [AdminPengajuanController::class, 'updateStatus'])
        ->whereNumber('id')
        ->name('persetujuan-izin-cuti.status');
    Route::post('/pengajuan/{id}/koreksi', [AdminPengajuanController::class, 'koreksi'])
        ->whereNumber('id')
        ->name('pengajuan.koreksi');

    // Indeks Kinerja & Surat Peringatan (SP)
    Route::get('/indeks-kinerja', [AdminKinerjaController::class, 'index'])->name('indeks-kinerja');
    Route::get('/kinerja', [AdminKinerjaController::class, 'index'])->name('kinerja');
    Route::get('/surat-peringatan', [AdminSpController::class, 'index'])->name('surat-peringatan');
    Route::post('/surat-peringatan/{id}/terbitkan', [AdminSpController::class, 'terbitkan'])->name('surat-peringatan.terbitkan');
    Route::post('/surat-peringatan/pegawai/{pegawaiId}/reset', [AdminSpController::class, 'resetCycle'])->name('surat-peringatan.reset');
    Route::get('/surat-peringatan/{id}/pdf', [AdminSpController::class, 'exportPdf'])->name('surat-peringatan.pdf');
    Route::get('/sp', [AdminSpController::class, 'index'])->name('sp');

    // Pusat Laporan & Pengaturan Sistem
    Route::get('/pusat-laporan', [AdminLaporanController::class, 'index'])->name('pusat-laporan');
    Route::get('/laporan', [AdminLaporanController::class, 'index'])->name('laporan');
    Route::get('/pusat-laporan/export/{format}', [AdminLaporanController::class, 'export'])->name('pusat-laporan.export');
    Route::get('/laporan/export/{format}', [AdminLaporanController::class, 'export'])->name('laporan.export');
    Route::get('/pengaturan-sistem', [AdminPengaturanController::class, 'index'])->name('pengaturan-sistem');
    Route::get('/pengaturan', [AdminPengaturanController::class, 'index'])->name('pengaturan');
    Route::post('/pengaturan', [AdminPengaturanController::class, 'update'])->name('pengaturan.update');
    Route::post('/pengaturan-sistem', [AdminPengaturanController::class, 'update'])->name('pengaturan-sistem.update');
    Route::post('/pengaturan/admin', [AdminPengaturanController::class, 'storeAdmin'])->name('pengaturan.admin.store');
    Route::post('/pengaturan-sistem/admin', [AdminPengaturanController::class, 'storeAdmin'])->name('pengaturan-sistem.admin.store');
    Route::put('/pengaturan/admin/{id}', [AdminPengaturanController::class, 'updateAdmin'])->name('pengaturan.admin.update');
    Route::put('/pengaturan-sistem/admin/{id}', [AdminPengaturanController::class, 'updateAdmin'])->name('pengaturan-sistem.admin.update');
    Route::post('/pengaturan/admin/{id}/reset-password', [AdminPengaturanController::class, 'resetAdminPassword'])
        ->whereNumber('id')
        ->name('pengaturan.admin.reset-password');
    Route::post('/pengaturan-sistem/admin/{id}/reset-password', [AdminPengaturanController::class, 'resetAdminPassword'])
        ->whereNumber('id')
        ->name('pengaturan-sistem.admin.reset-password');
    Route::delete('/pengaturan-sistem/admin/{id}', [AdminPengaturanController::class, 'destroyAdmin'])->name('pengaturan-sistem.admin.destroy');
    Route::post('/pengaturan-sistem/hari-libur', [AdminPengaturanController::class, 'storeHoliday'])->name('pengaturan.hari-libur.store');
    Route::delete('/pengaturan-sistem/hari-libur/{id}', [AdminPengaturanController::class, 'destroyHoliday'])->name('pengaturan.hari-libur.destroy');

    // Profil Administrator & Kepala Bidang
    Route::get('/profil', [AdminProfilController::class, 'index'])->name('profil');
    Route::post('/profil', [AdminProfilController::class, 'update'])->name('profil.update');
});

// 4. Panel Pegawai PPPK (Wajib Auth & Peran: pegawai)
Route::middleware(['auth', 'role:pegawai'])->prefix('pegawai')->name('pegawai.')->group(function () {
    Route::get('/dashboard', [PegawaiDashboardController::class, 'index'])->name('dashboard');

    // Riwayat Absensi
    Route::get('/riwayat-absensi', [PegawaiAbsensiController::class, 'index'])->name('riwayat-absensi');
    Route::get('/riwayat-absensi/export/pdf', [PegawaiAbsensiController::class, 'exportPdf'])->name('riwayat-absensi.export');
    Route::get('/absensi', [PegawaiAbsensiController::class, 'index'])->name('absensi');
    Route::post('/absensi/record', [PegawaiAbsensiController::class, 'record'])->name('absensi.record');
    Route::post('/riwayat-absensi/record', [PegawaiAbsensiController::class, 'record'])->name('riwayat-absensi.record');

    // Kegiatan (termasuk revisi/ajukan ulang jika Ditolak & baca notifikasi)
    Route::get('/kegiatan', [PegawaiKegiatanController::class, 'index'])->name('kegiatan');
    Route::get('/kegiatan/export/pdf', [PegawaiKegiatanController::class, 'exportPdf'])->name('kegiatan.export');
    Route::post('/kegiatan', [PegawaiKegiatanController::class, 'store'])->name('kegiatan.store');
    Route::put('/kegiatan/{id}', [PegawaiKegiatanController::class, 'update'])->name('kegiatan.update');
    Route::post('/kegiatan/{id}/resubmit', [PegawaiKegiatanController::class, 'update'])->name('kegiatan.resubmit');
    Route::get('/notifikasi/{id}/baca', [PegawaiKegiatanController::class, 'bukaNotifikasi'])->name('notifikasi.baca');
    Route::post('/notifikasi/baca-semua', [PegawaiKegiatanController::class, 'bacaSemuaNotifikasi'])->name('notifikasi.baca-semua');

    // Pengajuan
    Route::get('/pengajuan', [PegawaiPengajuanController::class, 'index'])->name('pengajuan');
    Route::post('/pengajuan', [PegawaiPengajuanController::class, 'store'])->name('pengajuan.store');
    Route::post('/pengajuan/{id}/batal', [PegawaiPengajuanController::class, 'cancel'])
        ->whereNumber('id')
        ->name('pengajuan.batal');

    // Kinerja
    Route::get('/kinerja', [PegawaiKinerjaController::class, 'index'])->name('kinerja');

    // Pelanggaran / SP
    Route::get('/pelanggaran-sp', [PegawaiSpController::class, 'index'])->name('pelanggaran-sp');
    Route::get('/pelanggaran-sp/{id}/pdf', [PegawaiSpController::class, 'exportPdf'])->name('pelanggaran-sp.pdf');
    Route::get('/sp', [PegawaiSpController::class, 'index'])->name('sp');

    // Profil
    Route::get('/profil', [PegawaiProfilController::class, 'index'])->name('profil');
    Route::post('/profil', [PegawaiProfilController::class, 'update'])->name('profil.update');
});
