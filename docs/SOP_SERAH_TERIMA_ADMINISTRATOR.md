# SOP Serah Terima & Pergantian Administrator — SIP-PERFORMA

Prosedur resmi saat terjadi mutasi, pensiun, atau pergantian pejabat pengelola **SIP-PERFORMA** di Sekretariat Disperindag Kota Gorontalo.

---

## 1. Pergantian Kepala Dinas (Penandatangan Surat Peringatan)
1. Login menggunakan akun **Super Admin** atau **Admin Kepegawaian (Global)**.
2. Buka menu **Pengaturan Sistem** (`/admin/pengaturan-sistem`).
3. Perbarui kolom **Nama Kepala Dinas**, **NIP Kepala Dinas**, **Jabatan Kepala Dinas**, dan **Pangkat/Golongan**.
4. Klik **Simpan Perubahan**. Seluruh cetakan PDF SP yang baru diunduh akan langsung menggunakan identitas Kepala Dinas terbaru.

## 2. Pergantian Kepala Bidang (Kabid) atau Admin Kepegawaian
1. Pejabat baru disarankan dibuatkan akun terpisah atau diperbarui melalui akun **Super Admin** di menu **Pengaturan Sistem** → **Manajemen Akun Administrator & Kepala Bidang**.
2. Jika pejabat lama tidak lagi bertugas di posisi tersebut, ubah status akun lamanya menjadi **`Nonaktif`** (hindari menghapus akun jika diperlukan referensi historis, atau hapus hanya oleh Super Admin bila aman).
3. Pastikan lingkup **`bidang`** sesuai jabatan baru (kosongkan hanya untuk Administrator Kepegawaian Global yang berwenang lintas bidang).

## 3. Serah Terima Akun Super Administrator (`admin`)
1. Pastikan minimal terdapat **1 cadangan akun Administrator aktif** dan akses SSH/Database server berada dalam penguasaan Kepala Sekretariat / pengelola TI resmi.
2. Pada menu **Profil Administrator** (`/admin/profil`), ubah `nama`, `email` kedinasan, `no_hp`, dan wajib ganti **Kata Sandi** minimal `8 karakter` unik setelah serah terima selesai.
3. Jangan pernah membagikan file `.env`, password database MySQL, maupun kunci aplikasi melalui chat/dokumen teks terbuka.

## 4. Pemulihan Darurat Jika Super Admin Utama Terkunci/Berhalangan
Apabila Super Admin utama lupa kata sandi dan tidak ada akses panel admin aktif, pengelola TI server dapat melakukan pemulihan langsung melalui server terminal:
```bash
cd /path/ke/aplikasi-disperindag
php artisan tinker --execute="\$u = App\Models\User::where('username', 'admin')->first(); \$u->status = 'aktif'; \$u->password = Illuminate\Support\Facades\Hash::make('GANTI_SANDI_KUAT_SEMENTARA'); \$u->save();"
```
Segera login dengan kata sandi sementara tersebut dan ganti kembali melalui menu **Profil** di dalam aplikasi.
