<?php

namespace Tests\Feature;

use App\Models\ApprovalLog;
use App\Models\HariLibur;
use App\Models\LaporanKegiatan;
use App\Models\Pegawai;
use App\Models\PengajuanIzin;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Models\SkorKinerja;
use App\Models\SuratPeringatan;
use App\Models\User;
use App\Notifications\PengajuanIzinDiputuskanNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Fase41aApprovalTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private User $adminNita;
    private User $kabidDagang;
    private User $kabidIndustri;
    private Pegawai $pegawaiDagang;
    private User $userDagang;
    private Pegawai $pegawaiIndustri;
    private User $userIndustri;

    protected function setUp(): void
    {
        parent::setUp();

        PengaturanKantor::create([
            'id'                   => 1,
            'nama_skpd'            => 'Dinas Perdagangan dan Perindustrian Kota Gorontalo',
            'nama_instansi'        => 'Pemerintah Kota Gorontalo',
            'titik_koordinat'      => '0.5573330,123.0562500',
            'radius_absensi_meter' => 100,
            'jam_masuk'            => '07:30:00',
            'batas_terlambat'      => '08:00:00',
            'batas_akhir_masuk'    => '11:00:00',
            'jam_pulang'           => '16:00:00',
            'batas_akhir_pulang'   => '18:00:00',
            'is_wfh_jumat'         => true,
            'jam_mengaji_mulai'    => '08:00:00',
            'jam_mengaji_selesai'  => '10:00:00',
            'bobot_kehadiran'      => 60,
            'bobot_produktivitas'  => 25,
            'bobot_kualitas'       => 15,
        ]);

        $this->superAdmin = User::create([
            'nama'     => 'Super Admin Utama',
            'username' => 'admin',
            'email'    => 'admin@disperindag.local',
            'password' => Hash::make('secret123'),
            'peran'    => 'admin',
            'bidang'   => null,
            'status'   => 'aktif',
        ]);

        $this->adminNita = User::create([
            'nama'     => 'Admin Kepegawaian Nita',
            'username' => 'nita',
            'email'    => 'nita@disperindag.local',
            'password' => Hash::make('secret123'),
            'peran'    => 'admin',
            'bidang'   => null,
            'status'   => 'aktif',
        ]);

        $this->kabidDagang = User::create([
            'nama'     => 'Kabid Perdagangan',
            'username' => 'kabid_dagang',
            'email'    => 'kabid.dagang@disperindag.local',
            'password' => Hash::make('secret123'),
            'peran'    => 'admin',
            'bidang'   => 'Perdagangan',
            'status'   => 'aktif',
        ]);

        $this->kabidIndustri = User::create([
            'nama'     => 'Kabid Perindustrian',
            'username' => 'kabid_industri',
            'email'    => 'kabid.industri@disperindag.local',
            'password' => Hash::make('secret123'),
            'peran'    => 'admin',
            'bidang'   => 'Perindustrian',
            'status'   => 'aktif',
        ]);

        $this->pegawaiDagang = Pegawai::create([
            'nip'        => '199101012026011001',
            'nama'       => 'Rani Dagang',
            'jabatan'    => 'Analis Perdagangan',
            'bidang'     => 'Perdagangan',
            'status'     => 'Aktif',
            'shift'      => 'Full Day',
            'hari_kerja' => [1, 2, 3, 4, 5],
        ]);
        $this->userDagang = User::create([
            'nama'       => 'Rani Dagang',
            'username'   => 'rani_dagang',
            'email'      => 'rani@disperindag.local',
            'password'   => Hash::make('secret123'),
            'peran'      => 'pegawai',
            'pegawai_id' => $this->pegawaiDagang->id,
            'status'     => 'aktif',
        ]);

        $this->pegawaiIndustri = Pegawai::create([
            'nip'        => '199202022026011002',
            'nama'       => 'Budi Industri',
            'jabatan'    => 'Penyuluh Industri',
            'bidang'     => 'Perindustrian',
            'status'     => 'Aktif',
            'shift'      => 'Full Day',
            'hari_kerja' => [1, 2, 3, 4, 5],
        ]);
        $this->userIndustri = User::create([
            'nama'       => 'Budi Industri',
            'username'   => 'budi_industri',
            'email'      => 'budi@disperindag.local',
            'password'   => Hash::make('secret123'),
            'peran'      => 'pegawai',
            'pegawai_id' => $this->pegawaiIndustri->id,
            'status'     => 'aktif',
        ]);
    }

    public function test_role_authorization_non_numeric_ids_and_document_requirements(): void
    {
        Storage::fake('local');

        // 1. Cuti & Dinas Luar wajib dokumen saat pengajuan baru; Izin & Sakit opsional
        $this->actingAs($this->userDagang)
            ->post(route('pegawai.pengajuan.store'), [
                'jenis'           => 'Cuti',
                'tanggal_mulai'   => '2026-12-01',
                'tanggal_selesai' => '2026-12-01',
                'alasan'          => 'Cuti tahunan keluarga',
            ])
            ->assertSessionHasErrors('dokumen');

        $this->actingAs($this->userDagang)
            ->post(route('pegawai.pengajuan.store'), [
                'jenis'           => 'Dinas Luar',
                'tanggal_mulai'   => '2026-12-02',
                'tanggal_selesai' => '2026-12-02',
                'alasan'          => 'SPT Jakarta',
            ])
            ->assertSessionHasErrors('dokumen');

        // Izin dan Sakit tanpa dokumen berhasil dibuat
        $this->actingAs($this->userDagang)
            ->post(route('pegawai.pengajuan.store'), [
                'jenis'           => 'Izin',
                'tanggal_mulai'   => '2026-12-03',
                'tanggal_selesai' => '2026-12-03',
                'alasan'          => 'Keperluan keluarga',
            ])
            ->assertSessionHas('success');

        // Cuti dengan dokumen pada hari kalender yang sama tetapi tanggal berbeda diperbolehkan
        $this->actingAs($this->userDagang)
            ->post(route('pegawai.pengajuan.store'), [
                'jenis'           => 'Cuti',
                'tanggal_mulai'   => '2026-12-07',
                'tanggal_selesai' => '2026-12-07',
                'alasan'          => 'Cuti dengan SK',
                'dokumen'         => UploadedFile::fake()->create('sk_cuti.pdf', 100),
            ])
            ->assertSessionHas('success');

        // Parameter {id} non-numerik mengembalikan 404 (bukan 500 TypeError)
        $this->flushSession();
        $this->actingAs($this->superAdmin)->post('/admin/pengajuan/abc/status', ['status' => 'Disetujui'])->assertStatus(404);
        $this->actingAs($this->superAdmin)->post('/admin/pengajuan/abc/koreksi', ['status' => 'Ditolak', 'catatan_admin' => 'Test'])->assertStatus(404);
        $this->actingAs($this->superAdmin)->post('/admin/kegiatan/abc/verifikasi', ['status_verifikasi' => 'Disetujui', 'nilai_kualitas' => 90])->assertStatus(404);
        $this->flushSession();
        $this->actingAs($this->userDagang)->post('/pegawai/pengajuan/abc/batal')->assertStatus(404);

        // Pegawai dilarang memanggil endpoint admin (redirect web 302 atau JSON 403)
        $izin = PengajuanIzin::firstOrFail();
        $this->actingAs($this->userDagang)
            ->postJson(route('admin.pengajuan.status', $izin->id), ['status' => 'Disetujui'])
            ->assertStatus(403);
    }

    public function test_overlapping_and_past_attendance_submission_rules_and_cancel(): void
    {
        Presensi::create([
            'pegawai_id' => $this->pegawaiDagang->id,
            'tanggal'    => '2026-11-10',
            'jam_masuk'  => '07:25:00',
            'status'     => 'Hadir',
        ]);
        Presensi::create([
            'pegawai_id' => $this->pegawaiDagang->id,
            'tanggal'    => '2026-11-11',
            'status'     => 'Alpha',
        ]);

        // 1. Tanggal berstatus Hadir/Terlambat tidak boleh diajukan
        $this->actingAs($this->userDagang)
            ->post(route('pegawai.pengajuan.store'), [
                'jenis'           => 'Izin',
                'tanggal_mulai'   => '2026-11-10',
                'tanggal_selesai' => '2026-11-10',
                'alasan'          => 'Coba timpa Hadir',
            ])
            ->assertSessionHasErrors('error');

        // 2. Tanggal Alpha boleh diajukan untuk ditinjau & disetujui
        $this->actingAs($this->userDagang)
            ->post(route('pegawai.pengajuan.store'), [
                'jenis'           => 'Sakit',
                'tanggal_mulai'   => '2026-11-11',
                'tanggal_selesai' => '2026-11-11',
                'alasan'          => 'Sakit susulan',
            ])
            ->assertSessionHas('success');

        $izinAlpha = PengajuanIzin::where('pegawai_id', $this->pegawaiDagang->id)
            ->whereDate('tanggal_mulai', '2026-11-11')
            ->firstOrFail();

        // 3. Overlap dengan Menunggu Review ditolak
        $this->actingAs($this->userDagang)
            ->post(route('pegawai.pengajuan.store'), [
                'jenis'           => 'Izin',
                'tanggal_mulai'   => '2026-11-11',
                'tanggal_selesai' => '2026-11-12',
                'alasan'          => 'Tumpang tindih',
            ])
            ->assertSessionHasErrors('error');

        // 4. Pegawai lain dilarang membatalkan
        $this->flushSession();
        $this->actingAs($this->userIndustri)
            ->post(route('pegawai.pengajuan.batal', $izinAlpha->id))
            ->assertStatus(403);

        // 5. Pemilik membatalkan pengajuan Menunggu Review -> status Dibatalkan + ApprovalLog + bebas overlap baru
        $this->flushSession();
        $this->actingAs($this->userDagang)
            ->post(route('pegawai.pengajuan.batal', $izinAlpha->id))
            ->assertSessionHas('success');

        $izinAlpha->refresh();
        $this->assertEquals('Dibatalkan', $izinAlpha->status);
        $this->assertDatabaseHas('approval_logs', [
            'modul'             => 'pengajuan_izin',
            'target_id'         => $izinAlpha->id,
            'aksi'              => 'Dibatalkan',
            'status_sesudahnya' => 'Dibatalkan',
            'aktor_id'          => $this->userDagang->id,
        ]);

        // Setelah Dibatalkan (dan Ditolak), tanggal yang sama boleh diajukan ulang
        $this->actingAs($this->userDagang)
            ->post(route('pegawai.pengajuan.store'), [
                'jenis'           => 'Sakit',
                'tanggal_mulai'   => '2026-11-11',
                'tanggal_selesai' => '2026-11-11',
                'alasan'          => 'Pengajuan ulang setelah dibatalkan',
            ])
            ->assertSessionHas('success');
    }

    public function test_rejection_requires_reason_finality_guard_and_super_admin_correction(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-28 10:00:00', 'Asia/Makassar'));

        $izin = PengajuanIzin::create([
            'pegawai_id'      => $this->pegawaiDagang->id,
            'jenis'           => 'Izin',
            'tanggal_mulai'   => '2026-11-23',
            'tanggal_selesai' => '2026-11-24',
            'alasan'          => 'Urusan keluarga',
            'status'          => 'Menunggu Review',
        ]);

        // 1. Menolak tanpa alasan wajib gagal validasi
        $this->actingAs($this->kabidDagang)
            ->post(route('admin.pengajuan.status', $izin->id), [
                'status'        => 'Ditolak',
                'catatan_admin' => '   ',
            ])
            ->assertSessionHasErrors('catatan_admin');

        $izin->refresh();
        $this->assertEquals('Menunggu Review', $izin->status);

        // 2. Kabid menyetujui pengajuan stafnya -> tercatat diproses_oleh, tanggal_diproses, ApprovalLog, & notifikasi pegawai
        $this->actingAs($this->kabidDagang)
            ->post(route('admin.pengajuan.status', $izin->id), [
                'status'        => 'Disetujui',
                'catatan_admin' => 'Disetujui kabid bidang.',
            ])
            ->assertRedirect(route('admin.persetujuan-izin-cuti'));

        $izin->refresh();
        $this->assertEquals('Disetujui', $izin->status);
        $this->assertEquals($this->kabidDagang->id, $izin->diproses_oleh);
        $this->assertNotNull($izin->tanggal_diproses);
        $this->assertEquals(2, Presensi::where('pegawai_id', $this->pegawaiDagang->id)->where('status', 'Izin')->count());

        $this->assertDatabaseHas('approval_logs', [
            'modul'             => 'pengajuan_izin',
            'target_id'         => $izin->id,
            'aksi'              => 'Disetujui',
            'status_sebelumnya' => 'Menunggu Review',
            'status_sesudahnya' => 'Disetujui',
            'aktor_id'          => $this->kabidDagang->id,
        ]);

        $this->assertEquals(1, $this->userDagang->unreadNotifications()->count());
        $notif = $this->userDagang->unreadNotifications()->firstOrFail();
        $this->assertEquals(PengajuanIzinDiputuskanNotification::class, $notif->type);

        // Pegawai lain ditolak 404 saat buka notifikasi; pemilik diarahkan ke pegawai.pengajuan
        $this->flushSession();
        $this->actingAs($this->userIndustri)->get(route('pegawai.notifikasi.baca', $notif->id))->assertStatus(404);
        $this->flushSession();
        $this->actingAs($this->userDagang)
            ->get(route('pegawai.notifikasi.baca', $notif->id))
            ->assertRedirect(route('pegawai.pengajuan', ['highlight' => $izin->id]));

        // 3. Keputusan bersifat final: endpoint biasa menolak perubahan ulang (termasuk oleh Admin Global)
        $this->flushSession();
        $this->actingAs($this->adminNita)
            ->post(route('admin.pengajuan.status', $izin->id), [
                'status'        => 'Ditolak',
                'catatan_admin' => 'Coba ubah langsung',
            ])
            ->assertSessionHasErrors('error');

        $izin->refresh();
        $this->assertEquals('Disetujui', $izin->status);

        // 4. Kabid & Admin Nita DILARANG mengakses koreksi Super Admin (403)
        $this->flushSession();
        $this->actingAs($this->kabidDagang)
            ->post(route('admin.pengajuan.koreksi', $izin->id), [
                'status'        => 'Ditolak',
                'catatan_admin' => 'Koreksi tidak sah',
            ])
            ->assertStatus(403);

        $this->flushSession();
        $this->actingAs($this->adminNita)
            ->post(route('admin.pengajuan.koreksi', $izin->id), [
                'status'        => 'Ditolak',
                'catatan_admin' => 'Koreksi non superadmin',
            ])
            ->assertStatus(403);

        // 5. Super Admin melakukan koreksi Disetujui -> Ditolak: rollback Presensi ke Alpha (tanggal kerja lampau) + log + notifikasi
        $this->flushSession();
        $this->actingAs($this->superAdmin)
            ->post(route('admin.pengajuan.koreksi', $izin->id), [
                'status'        => 'Ditolak',
                'catatan_admin' => 'Koreksi audit: berkas tidak valid.',
            ])
            ->assertRedirect(route('admin.persetujuan-izin-cuti'));

        $izin->refresh();
        $this->assertEquals('Ditolak', $izin->status);
        $this->assertNull($izin->tanggal_disetujui);
        $this->assertEquals($this->superAdmin->id, $izin->diproses_oleh);
        $this->assertEquals(0, Presensi::where('pegawai_id', $this->pegawaiDagang->id)->where('status', 'Izin')->count());
        $this->assertEquals(2, Presensi::where('pegawai_id', $this->pegawaiDagang->id)->where('status', 'Alpha')->count());

        $this->assertDatabaseHas('approval_logs', [
            'modul'             => 'pengajuan_izin',
            'target_id'         => $izin->id,
            'aksi'              => 'Koreksi Super Admin',
            'status_sebelumnya' => 'Disetujui',
            'status_sesudahnya' => 'Ditolak',
            'aktor_id'          => $this->superAdmin->id,
        ]);

        Carbon::setTestNow();
    }

    public function test_conflict_with_physical_attendance_blocks_approval_atomically_without_partial_writes(): void
    {
        // Senin 2026-11-23 belum ada presensi; Selasa 2026-11-24 sudah Hadir fisik
        Presensi::create([
            'pegawai_id' => $this->pegawaiDagang->id,
            'tanggal'    => '2026-11-24',
            'jam_masuk'  => '07:20:00',
            'jam_pulang' => '16:05:00',
            'status'     => 'Hadir',
        ]);

        $izin = PengajuanIzin::create([
            'pegawai_id'      => $this->pegawaiDagang->id,
            'jenis'           => 'Izin',
            'tanggal_mulai'   => '2026-11-23',
            'tanggal_selesai' => '2026-11-24',
            'alasan'          => 'Izin 2 hari',
            'status'          => 'Menunggu Review',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.pengajuan.status', $izin->id), [
                'status' => 'Disetujui',
            ]);

        $response->assertSessionHasErrors('error');
        $izin->refresh();
        $this->assertEquals('Menunggu Review', $izin->status);

        // Tidak boleh ada persetujuan sebagian pada 2026-11-23 dan data Hadir 2026-11-24 tidak boleh tertimpa
        $this->assertDatabaseMissing('presensi', [
            'pegawai_id' => $this->pegawaiDagang->id,
            'tanggal'    => '2026-11-23',
        ]);
        $presensi24 = Presensi::where('pegawai_id', $this->pegawaiDagang->id)
            ->whereDate('tanggal', '2026-11-24')
            ->firstOrFail();
        $this->assertEquals('Hadir', $presensi24->status);
        $this->assertEquals('07:20:00', $presensi24->jam_masuk);
    }

    public function test_cuti_12_day_quota_hard_block_on_backend_approval(): void
    {
        // Gunakan 11 hari kerja cuti Disetujui pada Nov 2026:
        // Sen-Kam 2..5 (4), Sen-Kam 9..12 (4), Sen-Rab 16..18 (3) => total 11 hari kerja (Jumat WFH tetap bukan alpha & tetap hari kerja bila terjadwal; mari pakai Senin-Rabu yang pasti 3 minggu)
        PengajuanIzin::create([
            'pegawai_id'      => $this->pegawaiDagang->id,
            'jenis'           => 'Cuti',
            'tanggal_mulai'   => '2026-11-02',
            'tanggal_selesai' => '2026-11-06', // 5 hari kerja
            'alasan'          => 'Cuti Tahap 1',
            'status'          => 'Disetujui',
        ]);
        PengajuanIzin::create([
            'pegawai_id'      => $this->pegawaiDagang->id,
            'jenis'           => 'Cuti',
            'tanggal_mulai'   => '2026-11-09',
            'tanggal_selesai' => '2026-11-16', // 6 hari kerja (9-13=5, 16=1) => total 11 hari kerja
            'alasan'          => 'Cuti Tahap 2',
            'status'          => 'Disetujui',
        ]);

        // Form menampilkan sisa kuota 1 / 12
        $this->flushSession();
        $this->actingAs($this->userDagang)
            ->get(route('pegawai.pengajuan'))
            ->assertOk()
            ->assertSee('Sisa 1 / 12 Hari Kerja');

        // Pengajuan baru 2 hari kerja (18-19 Nov) melebihi sisa 1 hari -> ditolak hard-block saat approval
        $cutiLebih = PengajuanIzin::create([
            'pegawai_id'      => $this->pegawaiDagang->id,
            'jenis'           => 'Cuti',
            'tanggal_mulai'   => '2026-11-18',
            'tanggal_selesai' => '2026-11-19',
            'alasan'          => 'Cuti melebihi kuota',
            'status'          => 'Menunggu Review',
        ]);

        $this->flushSession();
        $this->actingAs($this->superAdmin)
            ->post(route('admin.pengajuan.status', $cutiLebih->id), [
                'status' => 'Disetujui',
            ])
            ->assertSessionHasErrors('error');

        $cutiLebih->refresh();
        $this->assertEquals('Menunggu Review', $cutiLebih->status);
    }

    public function test_rejected_leave_does_not_block_sp_auto_alpha_and_kegiatan_verifikasi_blocks_pending_option(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-28 14:00:00', 'Asia/Makassar'));
        HariLibur::create(['tanggal' => '2026-11-26', 'nama_libur' => 'Libur Uji', 'sumber' => 'manual', 'is_aktif' => true]);

        // Pengajuan Ditolak pada masa lampau yang mencakup Kamis 2026-11-26 (Libur) & Jumat 2026-11-27 (WFH)
        $izin = PengajuanIzin::create([
            'pegawai_id'      => $this->pegawaiIndustri->id,
            'jenis'           => 'Izin',
            'tanggal_mulai'   => '2026-11-25',
            'tanggal_selesai' => '2026-11-27',
            'alasan'          => 'Izin 3 hari',
            'status'          => 'Menunggu Review',
        ]);

        $this->actingAs($this->kabidIndustri)
            ->post(route('admin.pengajuan.status', $izin->id), [
                'status'        => 'Ditolak',
                'catatan_admin' => 'Ditolak karena rapat.',
            ])
            ->assertRedirect();

        // Rabu 25 Nov & Jumat 27 Nov (hari kerja terjadwal, bukan libur) menjadi Alpha; Kamis 26 Nov (Libur resmi) tidak menjadi Alpha
        $this->assertTrue(Presensi::where('pegawai_id', $this->pegawaiIndustri->id)->whereDate('tanggal', '2026-11-25')->where('status', 'Alpha')->exists());
        $this->assertFalse(Presensi::where('pegawai_id', $this->pegawaiIndustri->id)->whereDate('tanggal', '2026-11-26')->where('status', 'Alpha')->exists());
        $this->assertTrue(Presensi::where('pegawai_id', $this->pegawaiIndustri->id)->whereDate('tanggal', '2026-11-27')->where('status', 'Alpha')->exists());

        // Pastikan SuratPeringatan::autoRecordMissingAlphas tidak terhalang oleh pengajuan Ditolak pada hari kerja lain
        $this->pegawaiDagang->forceFill(['created_at' => '2026-11-01 00:00:00'])->save();
        PengajuanIzin::create([
            'pegawai_id'      => $this->pegawaiDagang->id,
            'jenis'           => 'Izin',
            'tanggal_mulai'   => '2026-11-24',
            'tanggal_selesai' => '2026-11-24',
            'alasan'          => 'Izin ditolak sebelumnya',
            'status'          => 'Ditolak',
        ]);
        // Simulasikan kantor aktif pada 2026-11-24 agar autoRecordMissingAlphas meninjau hari tsb
        Presensi::create([
            'pegawai_id' => $this->pegawaiIndustri->id,
            'tanggal'    => '2026-11-24',
            'status'     => 'Hadir',
        ]);
        SuratPeringatan::autoRecordMissingAlphas();
        $this->assertTrue(Presensi::where('pegawai_id', $this->pegawaiDagang->id)->whereDate('tanggal', '2026-11-24')->where('status', 'Alpha')->exists());

        // Laporan Kegiatan: opsi Menunggu Review harus ditolak validasi; Disetujui menyimpan diverifikasi_oleh & ApprovalLog
        $laporan = LaporanKegiatan::create([
            'pegawai_id'          => $this->pegawaiIndustri->id,
            'tanggal'             => '2026-11-25',
            'nama_kegiatan'       => 'Verifikasi Industri Kecil',
            'deskripsi'           => 'Pendataan IKM wilayah Kota Timur.',
            'status_verifikasi'   => 'Menunggu Review',
            'nilai_produktivitas' => 85,
        ]);

        $this->actingAs($this->kabidIndustri)
            ->post(route('admin.kegiatan.verifikasi', $laporan->id), [
                'status_verifikasi' => 'Menunggu Review',
            ])
            ->assertSessionHasErrors('status_verifikasi');

        $this->actingAs($this->kabidIndustri)
            ->post(route('admin.kegiatan.verifikasi', $laporan->id), [
                'status_verifikasi' => 'Disetujui',
                'nilai_kualitas'    => 92,
                'catatan_kualitas'  => 'Lengkap dan rapi.',
            ])
            ->assertRedirect();

        $laporan->refresh();
        $this->assertEquals('Disetujui', $laporan->status_verifikasi);
        $this->assertEquals($this->kabidIndustri->id, $laporan->diverifikasi_oleh);
        $this->assertNotNull($laporan->tanggal_verifikasi);
        $this->assertDatabaseHas('approval_logs', [
            'modul'             => 'laporan_kegiatan',
            'target_id'         => $laporan->id,
            'aksi'              => 'Disetujui',
            'status_sesudahnya' => 'Disetujui',
            'aktor_id'          => $this->kabidIndustri->id,
        ]);

        Carbon::setTestNow();
    }

    public function test_http_dom_qa_for_persetujuan_and_pengajuan_pages_without_cdn(): void
    {
        $izin = PengajuanIzin::create([
            'pegawai_id'      => $this->pegawaiDagang->id,
            'jenis'           => 'Izin',
            'tanggal_mulai'   => '2026-11-23',
            'tanggal_selesai' => '2026-11-24',
            'alasan'          => 'Izin multi hari',
            'status'          => 'Disetujui',
            'diproses_oleh'   => $this->kabidDagang->id,
            'tanggal_diproses'=> now(),
        ]);

        // Super Admin melihat tombol Koreksi; Kabid tidak melihat tombol Koreksi; Pegawai melihat riwayat & tanpa CDN
        $superHtml = $this->actingAs($this->superAdmin)->get(route('admin.persetujuan-izin-cuti'))->assertOk()->getContent();
        $this->assertStringContainsString('bukaModalKoreksiPengajuanDariTombol', $superHtml);
        $this->assertStringNotContainsString('cdn.tailwindcss.com', $superHtml);
        $this->assertStringNotContainsString('unpkg.com', $superHtml);

        $this->flushSession();
        $kabidHtml = $this->actingAs($this->kabidDagang)->get(route('admin.persetujuan-izin-cuti'))->assertOk()->getContent();
        $this->assertStringNotContainsString('bukaModalKoreksiPengajuanDariTombol(this)', $kabidHtml);

        $this->flushSession();
        $pegawaiHtml = $this->actingAs($this->userDagang)->get(route('pegawai.pengajuan'))->assertOk()->getContent();
        $this->assertStringContainsString('Kuota Cuti Tahunan', $pegawaiHtml);
        $this->assertStringContainsString('Kabid Perdagangan', $pegawaiHtml);
        $this->assertStringNotContainsString('cdn.tailwindcss.com', $pegawaiHtml);
    }
}
