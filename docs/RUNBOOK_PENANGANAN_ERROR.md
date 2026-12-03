# Runbook Penanganan Error Operasional — SIP-PERFORMA

Panduan cepat diagnosa dan penanganan insiden operasional harian.

---

| Gejala / Kode Error | Penyebab Umum | Langkah Penanganan |
|---|---|---|
| **Kamera / GPS ditolak saat absen** | Akses situs memakai `http://` (bukan `https://`), atau izin browser diblokir pegawai. | Pastikan domain produksi memakai **HTTPS valid**. Minta pegawai mengaktifkan izin Kamera & Lokasi di pengaturan situs browser. |
| **HTTP `419 Page Expired`** | Sesi login habis (`SESSION_LIFETIME=120`), cache konfigurasi usang, atau `SESSION_SECURE_COOKIE=true` di akses `http://` lokal. | Muat ulang halaman (`/login`). Di server lokal non-HTTPS pastikan `SESSION_SECURE_COOKIE=false`; di produksi HTTPS pastikan `SESSION_SECURE_COOKIE=true`. |
| **HTTP `429 Too Many Requests`** | Percobaan login gagal `>= 5` kali dalam 60 detik atau akses `/password/setup` beruntun; atau header proxy salah bila `TRUSTED_PROXIES` tidak tepat. | Tunggu 60 detik. Pastikan `TRUSTED_PROXIES` pada `.env` hanya mencantumkan IP reverse proxy sah (bukan `*` bila server terekspos langsung ke internet). |
| **Email aktivasi/reset sandi tidak terkirim** | Kredensial SMTP `.env` belum dikonfigurasi, atau `MAIL_MAILER=log` masih aktif, atau antrean `database` tidak punya worker. | Cek `storage/logs/laravel-*.log`. Set `MAIL_MAILER=smtp` dengan akun SMTP resmi, dan pastikan `QUEUE_CONNECTION=sync` bila tidak menjalankan `php artisan queue:work`. |
| **Foto presensi/dokumen/avatar `404`** | Berkas fisik di `storage/app/private/` terhapus, path lama belum dipindahkan dari `storage/app/public/`, atau pengguna tidak berhak mengakses bidang lain. | Cek lokasi berkas pada `storage/app/private/`. Pastikan izin baca folder `storage/` benar dan restore dari backup `private_storage_*.zip` bila terhapus. |
| **Ekspor PDF absensi gagal / lambat** | Rentang tanggal terlalu panjang (`> 93` hari) atau `memory_limit` PHP `< 256M`. | Sistem membatasi ekspor PDF absensi rentang > 93 hari — arahkan pengguna memakai **Ekspor Excel** untuk rentang panjang. Naikkan `memory_limit` PHP menjadi `256M`. |
| **Alpha otomatis tidak berjalan** | Cron server `php artisan schedule:run` belum aktif atau timezone server berbeda dari `Asia/Makassar`. | Jalankan `php artisan schedule:list` dan pastikan cron `* * * * * cd /path/project && php artisan schedule:run` aktif di server. |
| **Log membengkak di disk** | Mode logging `single` tanpa rotasi atau `LOG_LEVEL=debug` di produksi. | Set `LOG_STACK=daily` dan `LOG_LEVEL=warning` di `.env`, lalu jalankan `php artisan config:cache`. |
