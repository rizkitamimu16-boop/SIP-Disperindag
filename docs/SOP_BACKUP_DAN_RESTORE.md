# SOP Backup dan Restore — SIP-PERFORMA

Dokumen standar operasional pencadangan dan pemulihan sistem **SIP-PERFORMA** (Database MySQL + Berkas Privat `storage/app/private`).

---

## 1. Komponen yang Wajib Dicadangkan
1. **Database MySQL (`aplikasi_disperindag`):** Menyimpan akun, pegawai, presensi, jadwal historis, pengajuan izin, laporan kegiatan, IKP, SP, notifikasi, dan audit log.
2. **Direktori Media Privat (`storage/app/private/`):** Menyimpan foto selfie absensi, lampiran kegiatan, SPT, dokumen izin/cuti, dokumen SP, dan foto profil admin/pegawai. *Kehilangan folder ini menyebabkan tautan `/media/...` menjadi 404.*
3. **Konfigurasi Lingkungan (`.env`):** Disimpan terpisah secara aman (tidak di-commit ke Git).

## 2. Backup Otomatis Terjadwal (Artisan `sip:backup`)
Aplikasi menyediakan command bawaan [BackupSipPerforma.php](../app/Console/Commands/BackupSipPerforma.php):
- **Eksekusi Manual:**
  ```bash
  php artisan sip:backup --keep=14
  ```
- **Jadwal Otomatis ([routes/console.php](../routes/console.php)):** Berjalan otomatis setiap hari pukul **`01:00 WITA`** melalui cron `php artisan schedule:run`, menyimpan hasil ke `storage/app/private/backups/scheduled/<YYYYMMDD_HHMMSS>/` berupa:
  - `database_<timestamp>.sql`
  - `private_storage_<timestamp>.zip`
  - `BACKUP_MANIFEST.txt` (berisi hash `SHA-256` integritas berkas)
- Backup terjadwal menyimpan `14` snapshot terbaru secara otomatis dan disarankan disalin berkala ke penyimpanan eksternal/cloud terenkripsi kantor.

## 3. Prosedur Restore (Pemulihan)
1. **Aktifkan mode pemeliharaan:**
   ```bash
   php artisan down
   ```
2. **Verifikasi checksum SHA-256** berkas SQL & ZIP terhadap `BACKUP_MANIFEST.txt`.
3. **Cadangkan kondisi saat ini** (preventif sebelum menimpa DB/file).
4. **Restore Database MySQL:**
   ```bash
   mysql -h 127.0.0.1 -u <db_user> -p <db_name> < database_<timestamp>.sql
   ```
5. **Restore Berkas Privat (`storage/app/private/`):**
   Ekstrak `private_storage_<timestamp>.zip` ke folder `storage/app/private/` dan pastikan izin folder (`chmod -R 775 storage`).
6. **Sinkronisasi & Verifikasi:**
   ```bash
   php artisan migrate --force
   php artisan optimize:clear
   php artisan up
   ```
7. Uji login Admin & Pegawai, cek halaman Monitoring Absensi, dan pastikan minimal 1 foto presensi/dokumen izin termuat lewat `/media/...`.

## 4. Jadwal Uji Restore Berkala
Disarankan melakukan **uji restore simulasi pada database staging/lokal minimal setiap 3 bulan sekali** untuk memastikan file backup dapat dipulihkan tanpa error.
