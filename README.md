# SIP-PERFORMA DISPERDAGIN Kota Gorontalo

Sistem Informasi Pemantauan dan Evaluasi Kinerja serta Kedisiplinan Pegawai PPPK pada Sekretariat Dinas Perindustrian dan Perdagangan (Disperindag) Kota Gorontalo.

## Teknologi & Standar Runtime
- **Backend:** PHP `>= 8.3`, Laravel `13`, MySQL `8.0` (`InnoDB`, `utf8mb4_unicode_ci`)
- **Frontend:** Blade + Tailwind CSS v4 (`Tailwind Standalone CLI v4.2.2`, bebas CDN) + `Chart.js` & `SweetAlert2` lokal
- **Zona Waktu:** `Asia/Makassar` (WITA)
- **Ekspor:** `barryvdh/laravel-dompdf` (PDF) & `maatwebsite/excel` (Excel)

## Fitur Utama
1. **Presensi GPS & Kamera:** Absen datang/pulang berbasis selfie + geofencing Haversine tanpa opsi *Pulang Cepat*, deteksi otomatis *Tidak Absen Pulang (TAP)* tanpa penalti IKP, serta dukungan riwayat jadwal per hari (`Full Day`, `Pagi`, `Siang`, `Jumat`).
2. **Pengajuan & Persetujuan Dispensasi (`Izin`, `Sakit`, `Cuti`, `Dinas Luar`):** Validasi tumpang tindih, konflik presensi atomik, kuota cuti `12` hari kerja/tahun, pembatalan oleh pegawai selama `Menunggu Review`, log audit `approval_logs`, serta koreksi pasca-final khusus Super Admin.
3. **Laporan Kegiatan Harian & Tugas Lapangan:** Verifikasi Admin/Kabid (`Disetujui`/`Ditolak`), notifikasi database penolakan, dan mekanisme perbaikan/ajukan ulang oleh pegawai.
4. **Indeks Kinerja Pegawai (IKP `60/25/15`):** Kehadiran `60%`, Produktivitas `25%`, Kualitas `15%`, status `'Belum Lengkap'` bila ada laporan yang belum dinilai kualitasnya.
5. **Surat Peringatan (SP):** Siklus Peringatan 1 → Peringatan 2 → draf `SP-1` (tanpa auto-eskalasi SP-2/SP-3), penerbitan resmi dengan pengisian nomor surat manual oleh Admin Global/Super Admin, serta reset siklus ber-audit.
6. **Keamanan Media Privat:** Berkas presensi, kegiatan, surat tugas, izin, SP, dan avatar disimpan pada `storage/app/private` dan diakses terotorisasi melalui `/media/{path}`.

## Dokumentasi Operasional & Panduan
- [Panduan Instalasi & Konfigurasi Produksi](docs/PANDUAN_INSTALASI_DAN_KONFIGURASI_PRODUKSI.md)
- [Panduan Pengguna Administrator](docs/PANDUAN_ADMIN.md)
- [Panduan Pengguna Kepala Bidang (Kabid)](docs/PANDUAN_KABID.md)
- [Panduan Pengguna Pegawai PPPK](docs/PANDUAN_PEGAWAI.md)
- [SOP Backup & Restore](docs/SOP_BACKUP_DAN_RESTORE.md)
- [Runbook Penanganan Error](docs/RUNBOOK_PENANGANAN_ERROR.md)
- [SOP Serah Terima Administrator](docs/SOP_SERAH_TERIMA_ADMINISTRATOR.md)

## Pengujian Otomatis
Jalankan seluruh rangkaian tes fitur & integritas:
```bash
php artisan test
```
