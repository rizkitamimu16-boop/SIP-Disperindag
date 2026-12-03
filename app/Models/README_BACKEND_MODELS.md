# [BACKEND] DIREKTORI MODEL ELOQUENT DATABASE

Folder ini berisi model Eloquent yang merepresentasikan seluruh tabel domain di database `aplikasi_disperindag`:
- `Pegawai.php` -> Tabel `pegawai` (Biodata PPPK, NIP, 4 bidang resmi, shift, `hari_kerja`, `jadwal_harian`, `siklus_sp_aktif`)
- `User.php` -> Tabel `pengguna` (Akun login Super Admin, Admin Global, Kepala Bidang, dan Pegawai PPPK)
- `Presensi.php` -> Tabel `presensi` (Log absensi datang & pulang, selfie, jarak GPS, status & shift historis)
- `RiwayatJadwalPegawai.php` -> Tabel `riwayat_jadwal_pegawai` (Histori penetapan/perubahan jadwal kerja harian per tanggal mulai)
- `PengajuanIzin.php` -> Tabel `pengajuan_izin` (Permohonan `Izin`, `Sakit`, `Cuti`, `Dinas Luar`, pemroses, waktu keputusan, kuota cuti)
- `LaporanKegiatan.php` -> Tabel `laporan_kegiatan` (Laporan tugas kerja harian, tugas lapangan, revisi, dan nilai kualitas/produktivitas)
- `ApprovalLog.php` -> Tabel `approval_logs` (Audit trail keputusan persetujuan izin, verifikasi kegiatan, & koreksi Super Admin)
- `SkorKinerja.php` -> Tabel `skor_kinerja` (Perhitungan & penyimpanan Indeks Kinerja Pegawai / IKP `60/25/15`)
- `CatatanAlpha.php` -> Tabel `catatan_alpha` (Rekap pelanggaran Alpha & Terlambat Shift Pagi/Siang per siklus SP)
- `SuratPeringatan.php` -> Tabel `surat_peringatan` (Draf & penerbitan `SP-1` berbasis siklus aktif)
- `RiwayatResetSp.php` -> Tabel `riwayat_reset_sp` (Log audit reset siklus pelanggaran & SP oleh Admin Global/Super Admin)
- `HariLibur.php` -> Tabel `hari_libur` (Daftar hari libur nasional & cuti bersama instansi)
- `PengaturanKantor.php` -> Tabel `pengaturan_kantor` (Identitas SKPD, koordinat GPS, radius, jam shift WITA, bobot IKP, & penandatangan SP)
