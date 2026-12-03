# [BACKEND] DIREKTORI DATABASE & MIGRASI

Folder ini berisi struktur pembentuk database MySQL (`InnoDB`, `utf8mb4_unicode_ci`) untuk aplikasi **SIP-PERFORMA**:
- `migrations/` (`21` berkas migrasi) :
  - Tabel domain: `pengguna`, `pegawai`, `presensi`, `riwayat_jadwal_pegawai`, `pengajuan_izin`, `laporan_kegiatan`, `approval_logs`, `skor_kinerja`, `catatan_alpha`, `surat_peringatan`, `riwayat_reset_sp`, `hari_libur`, `pengaturan_kantor`.
  - Tabel infrastruktur Laravel: `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, `notifications`.
- `seeders/` : `DatabaseSeeder.php` (data awal pengaturan instansi Disperindag Kota Gorontalo, Super Admin, Admin Global, 4 Kabid, dan sampel pegawai) serta seeder pendukung.
