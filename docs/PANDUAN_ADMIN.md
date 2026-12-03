# Panduan Pengguna Administrator — SIP-PERFORMA

Panduan operasional untuk **Super Administrator** dan **Administrator Kepegawaian (Admin Global)**.

---

## 1. Perbedaan Kewenangan
- **Super Administrator (`admin`):** Hak akses penuh termasuk pengelolaan seluruh admin/Kabid, penghapusan akun admin lain, serta **Koreksi Keputusan Izin/Cuti Pasca-Final** (`/admin/pengajuan/{id}/koreksi`).
- **Administrator Kepegawaian (`bidang = null`):** Mengelola pegawai, jadwal kerja, monitoring absensi, verifikasi kegiatan, persetujuan dispensasi, IKP, penerbitan & reset siklus SP, Pusat Laporan, dan Pengaturan Sistem, namun tidak dapat mempromosikan/menghapus Admin Global atau mengoreksi status pengajuan final.

## 2. Alur Operasional Utama Admin
1. **Data Pegawai & Jadwal Kerja (`/admin/data-pegawai`):**
   - Tambah pegawai PPPK baru (kata sandi awal default `pegawai.123` bila dikosongkan, tanpa perlu email).
   - Atur jadwal kerja per hari (`Full Day`, `Pagi`, `Siang`, `Jumat`, atau `Tidak Dijadwalkan`) beserta tanggal mulai berlaku dan alasan perubahan pada modal **Atur Jadwal**. Perubahan tercatat permanen di `riwayat_jadwal_pegawai`.
   - Reset kata sandi pegawai melalui tombol **Reset Sandi** langsung ke default **`pegawai.123`** (dan reset Admin/Kabid di **Pengaturan Sistem → Manajemen Admin** langsung ke default **`admin.123`**).
2. **Monitoring Absensi (`/admin/monitoring-absensi`):**
   - Pantau kehadiran harian berbasis WITA (`Hadir`, `Terlambat`, `Dinas Luar`, `Izin`, `Cuti`, `Sakit`, `Alpha`, serta indikator `TAP`).
   - Koreksi shift presensi bila terjadi kesalahan jadwal pada hari bersangkutan.
3. **Persetujuan Izin, Sakit, Cuti & Dinas Luar (`/admin/persetujuan-izin-cuti`):**
   - Putuskan pengajuan berstatus `Menunggu Review` menjadi **`Disetujui`** atau **`Ditolak`** (alasan penolakan wajib diisi).
   - Sistem otomatis menolak persetujuan apabila ada presensi `Hadir`/`Terlambat` pada rentang tanggal atau bila kuota `Cuti` melebihi `12 hari kerja/tahun`.
   - Keputusan bersifat final. Jika diperlukan pembetulan pasca-final, hanya **Super Admin** yang dapat menggunakan aksi **Koreksi Keputusan** dengan alasan audit wajib.
4. **Verifikasi Laporan Kegiatan (`/admin/laporan-kegiatan`):**
   - Beri status **`Disetujui`** dengan nilai kualitas (`0–100`), atau **`Ditolak`** disertai catatan perbaikan agar pegawai dapat merevisi dan mengajukan ulang.
5. **Indeks Kinerja Pegawai (`/admin/indeks-kinerja`):**
   - Pantau skor bulanan (`60% Kehadiran + 25% Produktivitas + 15% Kualitas`). Periode dengan laporan `Menunggu Review` atau tanpa nilai kualitas ditandai `Belum Lengkap`.
6. **Surat Peringatan (`/admin/surat-peringatan`):**
   - Sistem memantau siklus pelanggaran aktif (`Peringatan 1` → `Peringatan 2` → Draf `SP-1`).
   - Admin mengisi nomor surat resmi untuk menerbitkan draf `SP-1` menjadi `Aktif` dan mengunduh PDF.
   - Setelah SP diterbitkan atau selesai pembinaan, Admin dapat melakukan **Reset Siklus** dengan alasan audit wajib (`riwayat_reset_sp`) tanpa menghapus histori SP/pelanggaran lama.
7. **Pusat Laporan & Pengaturan Sistem (`/admin/pusat-laporan`, `/admin/pengaturan-sistem`):**
   - Ekspor laporan Absensi, Kinerja, Kegiatan, dan SP dalam format **Excel** dan **PDF**. *(Untuk rentang absensi > 93 hari, gunakan Excel).*
   - Kelola jam kerja shift, koordinat GPS, radius (`10–5000 m`), Hari Libur Nasional/Cuti Bersama, dan data Kepala Dinas penandatangan SP.
