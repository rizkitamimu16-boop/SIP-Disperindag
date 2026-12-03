# Panduan Instalasi & Konfigurasi Produksi — SIP-PERFORMA

Dokumen ini menjadi acuan instalasi dan hardening server kantor / hosting untuk **SIP-PERFORMA** (*Sekretariat Disperindag Kota Gorontalo*).

---

## 1. Persyaratan Server
- **PHP:** `>= 8.3` dengan ekstensi aktif: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `xml`, `zip`.
- **Konfigurasi `php.ini`:** `upload_max_filesize = 10M`, `post_max_size = 12M`, `memory_limit = 256M`, `date.timezone = Asia/Makassar`.
- **Database:** MySQL `8.0+` (`InnoDB`, `utf8mb4_unicode_ci`), gunakan user database non-`root` dengan hak akses hanya ke database aplikasi.
- **Web Server (Nginx / Apache / LiteSpeed):** Arahkan **Document Root** ke folder `public/` (bukan root proyek agar `.env` dan `storage/` tidak dapat diakses via HTTP).
- **HTTPS / TLS:** Wajib aktif agar API Kamera (`getUserMedia`) dan GPS browser pegawai berjalan pada perangkat mobile.

## 2. Langkah Instalasi Awal
1. Unggah kode aplikasi ke server (tanpa `vendor/`, `.env`, atau file backup lama).
2. Pasang dependensi produksi:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
3. Salin `.env.example` menjadi `.env` dan generate kunci baru:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Sesuaikan nilai produksi wajib pada `.env`:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://domain-kantor-anda.go.id`
   - `APP_TIMEZONE=Asia/Makassar`
   - `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
   - `SESSION_SECURE_COOKIE=true`
   - `LOG_STACK=daily`, `LOG_LEVEL=warning`
   - `QUEUE_CONNECTION=sync` *(gunakan `sync` pada shared hosting tanpa Supervisor, atau `database` bila menjalankan `php artisan queue:work`)*
   - `TRUSTED_PROXIES=` *(isi IP reverse proxy tepercaya bila berada di belakang Nginx/Cloudflare, atau kosongkan bila langsung)*
   - Opsional (bila ingin notifikasi email aktif): konfigurasi `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` *(reset sandi pegawai & admin bekerja langsung tanpa SMTP)*
5. Pastikan izin tulis folder:
   ```bash
   chmod -R 775 storage bootstrap/cache
   ```
6. Jalankan migrasi & cache optimasi:
   ```bash
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

## 3. Penjadwalan Cron Server (Wajib)
Tambahkan 1 entri cron sistem per menit:
```cron
* * * * * cd /path/ke/aplikasi-disperindag && php artisan schedule:run >> /dev/null 2>&1
```
Jadwal aktif di [routes/console.php](../routes/console.php):
- `absensi:alpha`: setiap jam pukul `10:00`–`20:00` WITA (penandaan Alpha shift yang melewati batas akhir masuk).
- `sip:backup --keep=14`: harian pukul `01:00` WITA (cadangan MySQL + `storage/app/private`).

## 4. Checklist Sebelum Go-Live
- [ ] Masuk sebagai Super Admin → menu **Pengaturan Sistem**: periksa **Nama SKPD**, **Telepon Kantor** (ganti placeholder bila masih `(0435) 821xxx`), **Titik Koordinat GPS**, **Radius**, **Jam Shift**, **Bobot IKP (`60/25/15`)**, dan **Penandatangan SP**.
- [ ] Verifikasi daftar **Hari Libur Resmi** tahun berjalan pada menu Pengaturan Sistem.
- [ ] Uji reset sandi pegawai (`pegawai.123`) dan reset sandi Admin/Kabid (`admin.123`) berjalan normal.
- [ ] Uji `php artisan sip:backup` berhasil menghasilkan SQL + ZIP + `BACKUP_MANIFEST.txt`.
