<?php

namespace Tests\Feature;

use App\Models\LaporanKegiatan;
use App\Models\Pegawai;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Models\SuratPeringatan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Fase52HardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private User $adminGlobal;
    private User $kabidPerdagangan;
    private User $pegawaiUser;
    private Pegawai $pegawai;

    protected function setUp(): void
    {
        parent::setUp();

        PengaturanKantor::create([
            'id'                    => 1,
            'nama_skpd'             => 'Dinas Perdagangan & Perindustrian',
            'nama_instansi'         => 'Pemerintah Kota Gorontalo',
            'titik_koordinat'       => '0.5573330,123.0562500',
            'radius_absensi_meter'  => 50,
            'jam_masuk'             => '07:30:00',
            'batas_terlambat'       => '08:30:00',
            'batas_akhir_masuk'     => '09:00:00',
            'jam_pulang'            => '16:00:00',
            'batas_akhir_pulang'    => '18:00:00',
            'jam_pulang_jumat'      => '16:00:00',
            'jam_masuk_pagi'        => '08:00:00',
            'jam_pulang_pagi'       => '12:00:00',
            'batas_terlambat_pagi'  => '08:15:00',
            'batas_akhir_pulang_pagi'=> '15:00:00',
            'jam_masuk_siang'       => '12:00:00',
            'jam_pulang_siang'      => '16:00:00',
            'batas_terlambat_siang' => '12:15:00',
            'batas_akhir_pulang_siang'=> '18:00:00',
            'bobot_kehadiran'       => 60.00,
            'bobot_produktivitas'   => 25.00,
            'bobot_kualitas'        => 15.00,
            'ambang_sp1'            => 3,
            'ambang_sp2'            => 6,
            'ambang_sp3'            => 9,
            'is_wfh_jumat'          => true,
        ]);

        $this->superAdmin = User::create([
            'nama'     => 'Administrator Utama',
            'username' => 'admin',
            'email'    => 'admin@disperindag.local',
            'password' => Hash::make('AdminKuat123!'),
            'peran'    => 'admin',
            'bidang'   => null,
            'status'   => 'aktif',
        ]);

        $this->adminGlobal = User::create([
            'nama'     => 'Admin Kepegawaian',
            'username' => 'nita.sec',
            'email'    => 'nita.sec@disperindag.local',
            'password' => Hash::make('NitaKuat123!'),
            'peran'    => 'admin',
            'bidang'   => null,
            'status'   => 'aktif',
        ]);

        $this->kabidPerdagangan = User::create([
            'nama'     => 'Kabid Perdagangan',
            'username' => 'kabid.dagang',
            'email'    => 'kabid.dagang@disperindag.local',
            'password' => Hash::make('KabidKuat123!'),
            'peran'    => 'admin',
            'bidang'   => 'Perdagangan',
            'status'   => 'aktif',
        ]);

        $this->pegawai = Pegawai::create([
            'nip'        => '199105052026011011',
            'nama'       => 'Pegawai Uji Hardening',
            'jabatan'    => 'Analis Pasar',
            'bidang'     => 'Perdagangan',
            'status'     => 'Aktif',
            'shift'      => 'Full Day',
            'hari_kerja' => [1, 2, 3, 4, 5],
        ]);

        $this->pegawaiUser = User::create([
            'pegawai_id' => $this->pegawai->id,
            'nama'       => $this->pegawai->nama,
            'username'   => 'pegawai.sec',
            'email'      => 'pegawai.sec@disperindag.local',
            'password'   => Hash::make('PegawaiKuat123!'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
        ]);
    }

    public function test_admin_profil_enforces_min_8_chars_and_stores_photo_privately_with_media_access(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        // Kata sandi 6 karakter harus ditolak (min:8)
        $weakRes = $this->actingAs($this->kabidPerdagangan)
            ->post(route('admin.profil.update'), [
                'nama'                  => $this->kabidPerdagangan->nama,
                'email'                 => $this->kabidPerdagangan->email,
                'password'              => '123456',
                'password_confirmation' => '123456',
            ]);
        $weakRes->assertSessionHasErrors(['password']);

        // Unggah foto profil disimpan ke disk private (local/admin-photos) bukan disk public
        $photo = UploadedFile::fake()->image('kabid.png', 100, 100);
        $okRes = $this->actingAs($this->kabidPerdagangan)
            ->post(route('admin.profil.update'), [
                'nama'  => 'Kabid Perdagangan Updated',
                'email' => $this->kabidPerdagangan->email,
                'foto'  => $photo,
            ]);
        $okRes->assertSessionHasNoErrors();

        $this->kabidPerdagangan->refresh();
        $this->assertStringStartsWith('admin-photos/', (string) $this->kabidPerdagangan->foto);
        Storage::disk('local')->assertExists($this->kabidPerdagangan->foto);
        Storage::disk('public')->assertMissing($this->kabidPerdagangan->foto);

        $mediaUrl = route('media.show', ['path' => $this->kabidPerdagangan->foto]);

        // Pemilik dan Super Admin diizinkan membaca foto (200), sedangkan Pegawai ditolak (403)
        $this->actingAs($this->kabidPerdagangan)->get($mediaUrl)->assertOk();
        $this->flushSession();
        $this->actingAs($this->superAdmin)->get($mediaUrl)->assertOk();
        $this->flushSession();
        $this->actingAs($this->pegawaiUser)->get($mediaUrl)->assertStatus(403);
    }

    public function test_non_super_admin_cannot_promote_kabid_edit_peer_global_admin_or_self_deactivate(): void
    {
        // Admin Global non-SuperAdmin tidak boleh mempromosikan Kabid menjadi Admin Global (bidang=null)
        $promoteRes = $this->actingAs($this->adminGlobal)
            ->put(route('admin.pengaturan.admin.update', $this->kabidPerdagangan->id), [
                'nama'     => $this->kabidPerdagangan->nama,
                'username' => $this->kabidPerdagangan->username,
                'email'    => $this->kabidPerdagangan->email,
                'bidang'   => '',
                'status'   => 'aktif',
            ]);
        $promoteRes->assertStatus(403);
        $this->kabidPerdagangan->refresh();
        $this->assertEquals('Perdagangan', $this->kabidPerdagangan->bidang);

        // Admin Global non-SuperAdmin tidak boleh menonaktifkan dirinya sendiri
        $this->flushSession();
        $selfDeactivateRes = $this->actingAs($this->adminGlobal)
            ->put(route('admin.pengaturan.admin.update', $this->adminGlobal->id), [
                'nama'     => $this->adminGlobal->nama,
                'username' => $this->adminGlobal->username,
                'email'    => $this->adminGlobal->email,
                'bidang'   => '',
                'status'   => 'nonaktif',
            ]);
        $selfDeactivateRes->assertSessionHasErrors(['error']);
        $this->adminGlobal->refresh();
        $this->assertEquals('aktif', $this->adminGlobal->status);

        // Super Admin BERHAK mengubah bidang Kabid / Admin lain
        $this->flushSession();
        $superPromoteRes = $this->actingAs($this->superAdmin)
            ->put(route('admin.pengaturan.admin.update', $this->kabidPerdagangan->id), [
                'nama'     => $this->kabidPerdagangan->nama,
                'username' => $this->kabidPerdagangan->username,
                'email'    => $this->kabidPerdagangan->email,
                'bidang'   => 'Sekretariat',
                'status'   => 'aktif',
            ]);
        $superPromoteRes->assertSessionHasNoErrors();
        $this->kabidPerdagangan->refresh();
        $this->assertEquals('Sekretariat', $this->kabidPerdagangan->bidang);
    }

    public function test_password_setup_token_expires_after_60_minutes_and_rejects_inactive_user(): void
    {
        $rawToken = 'token-uji-60-menit';
        DB::table('password_reset_tokens')->insert([
            'email'      => $this->pegawaiUser->email,
            'token'      => hash('sha256', $rawToken),
            'created_at' => Carbon::now()->subMinutes(61),
        ]);

        $expiredRes = $this->post(route('password.setup.submit'), [
            'token'                 => $rawToken,
            'email'                 => $this->pegawaiUser->email,
            'password'              => 'SandiBaru99!',
            'password_confirmation' => 'SandiBaru99!',
        ]);
        $expiredRes->assertRedirect(route('login'));
        $expiredRes->assertSessionHasErrors(['login']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $this->pegawaiUser->email]);

        // Token segar tetapi akun berstatus nonaktif ditolak
        $freshToken = 'token-uji-nonaktif';
        $this->pegawaiUser->update(['status' => 'nonaktif']);
        DB::table('password_reset_tokens')->insert([
            'email'      => $this->pegawaiUser->email,
            'token'      => hash('sha256', $freshToken),
            'created_at' => Carbon::now()->subMinutes(5),
        ]);

        $inactiveRes = $this->post(route('password.setup.submit'), [
            'token'                 => $freshToken,
            'email'                 => $this->pegawaiUser->email,
            'password'              => 'SandiBaru99!',
            'password_confirmation' => 'SandiBaru99!',
        ]);
        $inactiveRes->assertRedirect(route('login'));
        $inactiveRes->assertSessionHasErrors(['login']);
    }

    public function test_sp_terbitkan_cannot_overwrite_already_active_issued_sp_and_batch_summary_matches_single(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            Presensi::create([
                'pegawai_id' => $this->pegawai->id,
                'tanggal'    => "2026-10-0{$i}",
                'status'     => 'Alpha',
            ]);
        }

        $single = SuratPeringatan::getCycleSummary($this->pegawai);
        $batch = SuratPeringatan::getCycleSummariesForEmployees(collect([$this->pegawai]))->first();
        $this->assertEquals($single['total_pelanggaran'], $batch->total_pelanggaran);
        $this->assertEquals($single['tahap_peringatan'], $batch->tahap_peringatan);

        $sp = SuratPeringatan::syncDraftSpForPegawai($this->pegawai);
        $this->assertNotNull($sp);

        // Terbitkan pertama berhasil
        $this->actingAs($this->superAdmin)
            ->post(route('admin.surat-peringatan.terbitkan', $sp->id), [
                'nomor_surat' => '800/001/DISPERINDAG/2026',
            ])
            ->assertSessionHas('success');

        // Percobaan menimpa nomor SP aktif yang sudah terbit ditolak
        $this->actingAs($this->superAdmin)
            ->post(route('admin.surat-peringatan.terbitkan', $sp->id), [
                'nomor_surat' => '800/999/DISPERINDAG/2026',
            ])
            ->assertSessionHas('error');

        $sp->refresh();
        $this->assertEquals('800/001/DISPERINDAG/2026', $sp->nomor_surat);
    }

    public function test_malformed_date_query_strings_and_kegiatan_productivity_ratio_work_safely(): void
    {
        LaporanKegiatan::create([
            'pegawai_id'          => $this->pegawai->id,
            'tanggal'             => '2026-11-02',
            'nama_kegiatan'       => 'Pendataan Harga Pasar',
            'deskripsi'           => 'Pencatatan komoditas pasar sentral.',
            'waktu_kirim'         => '09:00:00',
            'nilai_produktivitas' => 100.00,
            'status_verifikasi'   => 'Disetujui',
            'nilai_kualitas'      => 90,
            'kategori_kualitas'   => 'A',
        ]);

        // Query tanggal rusak tidak boleh melempar HTTP 500
        $this->actingAs($this->superAdmin)->get(route('admin.absensi', ['date' => 'bukan-tanggal']))->assertOk();
        $this->actingAs($this->superAdmin)->get(route('admin.laporan', ['month_absensi' => 'abc', 'start_date_kegiatan' => 'xyz']))->assertOk();
        $this->flushSession();

        $kegRes = $this->actingAs($this->pegawaiUser)->get(route('pegawai.kegiatan', ['month' => '2026-11']));
        $kegRes->assertOk();
        // Dengan hanya 1 laporan dalam 1 bulan (~21 hari kerja), nilai produktivitas tidak boleh 100.0 melainkan proporsional target
        $nilaiProporsional = $kegRes->viewData('nilaiProduktivitas');
        $this->assertLessThan(20.0, (float) $nilaiProporsional);
        $this->assertGreaterThan(0.0, (float) $nilaiProporsional);

        $this->actingAs($this->pegawaiUser)->get(route('pegawai.kegiatan', ['month' => 'invalid']))->assertOk();
        $this->actingAs($this->pegawaiUser)->get(route('pegawai.absensi', ['month' => 'invalid']))->assertOk();
    }

    public function test_rejected_kegiatan_resubmit_and_base64_uploads_automatically_compress_oversized_images(): void
    {
        Storage::fake('local');

        $ditolak = LaporanKegiatan::create([
            'pegawai_id'          => $this->pegawai->id,
            'tanggal'             => '2026-11-05',
            'nama_kegiatan'       => 'Kegiatan Ditolak Awal',
            'deskripsi'           => 'Uraian awal sebelum revisi.',
            'waktu_kirim'         => '09:00:00',
            'nilai_produktivitas' => 65.00,
            'status_verifikasi'   => 'Ditolak',
            'catatan_kualitas'    => 'Foto bukti kurang jelas.',
        ]);

        // Buat gambar besar 1800x1200 JPEG (> 150KB, < 10MB) untuk diuji kompresi sisi server saat resubmit
        $gd = imagecreatetruecolor(1800, 1200);
        for ($y = 0; $y < 1200; $y += 12) {
            for ($x = 0; $x < 1800; $x += 12) {
                $col = imagecolorallocate($gd, ($x * 3) % 255, ($y * 5) % 255, (($x + $y) * 7) % 255);
                imagefilledrectangle($gd, $x, $y, $x + 11, $y + 11, $col);
            }
        }
        $tmpImg = tempnam(sys_get_temp_dir(), 'sip_big_') . '.jpg';
        imagejpeg($gd, $tmpImg, 95);
        imagedestroy($gd);
        $origBytes = filesize($tmpImg);

        $uploadedFoto = new UploadedFile($tmpImg, 'foto_hd_kamera.jpg', 'image/jpeg', null, true);

        $res = $this->actingAs($this->pegawaiUser)
            ->put(route('pegawai.kegiatan.update', $ditolak->id), [
                'nama_kegiatan' => 'Kegiatan Revisi HD',
                'deskripsi'     => 'Uraian perbaikan laporan yang sudah lengkap beserta foto terkompresi.',
                'foto'          => $uploadedFoto,
            ]);
        $res->assertRedirect();
        $res->assertSessionHas('success');

        $ditolak->refresh();
        $this->assertEquals('Menunggu Review', $ditolak->status_verifikasi);
        $this->assertNotEmpty($ditolak->foto);
        Storage::disk('local')->assertExists($ditolak->foto);

        $savedBinary = Storage::disk('local')->get($ditolak->foto);
        $savedInfo = getimagesizefromstring($savedBinary);
        $this->assertNotFalse($savedInfo);
        $this->assertLessThanOrEqual(1280, $savedInfo[0]);
        $this->assertLessThanOrEqual(1280, $savedInfo[1]);
        $this->assertLessThan($origBytes, strlen($savedBinary));

        // Uji kompresi Base64 presensi untuk foto besar 1800x1200
        $base64DataUri = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($tmpImg));
        $storedB64Path = \App\Support\SecureFileHandler::storeBase64Image($base64DataUri, 'absensi', 'abs_test');
        Storage::disk('local')->assertExists($storedB64Path);
        $b64Saved = Storage::disk('local')->get($storedB64Path);
        $b64Info = getimagesizefromstring($b64Saved);
        $this->assertNotFalse($b64Info);
        $this->assertLessThanOrEqual(1024, $b64Info[0]);
        $this->assertLessThanOrEqual(1024, $b64Info[1]);
        $this->assertLessThan($origBytes, strlen($b64Saved));

        @unlink($tmpImg);
    }

    public function test_valid_login_persists_authenticated_session_after_logout_other_devices(): void
    {
        // Login Admin lalu langsung akses dashboard (harus 200 OK, bukan terlempar ke /login oleh AuthenticateSession)
        $loginAdmin = $this->post(route('login.post'), [
            'username' => $this->superAdmin->username,
            'password' => 'AdminKuat123!',
            'role'     => 'admin',
            'remember' => 'on',
        ]);
        $loginAdmin->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->superAdmin);
        $this->get(route('admin.dashboard'))->assertOk();

        $this->flushSession();

        // Login Pegawai lalu langsung akses dashboard pegawai (harus 200 OK)
        $loginPegawai = $this->post(route('login.post'), [
            'username' => $this->pegawaiUser->username,
            'password' => 'PegawaiKuat123!',
            'role'     => 'pegawai',
        ]);
        $loginPegawai->assertRedirect(route('pegawai.dashboard'));
        $this->assertAuthenticatedAs($this->pegawaiUser);
        $this->get(route('pegawai.dashboard'))->assertOk();
    }
}
