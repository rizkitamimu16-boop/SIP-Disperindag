<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\PengajuanIzin;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Fase2SecurityAndAuthTest extends TestCase
{
    use RefreshDatabase;

    private function validPngBase64(): string
    {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    }

    public function test_public_setup_and_raw_storage_routes_are_removed(): void
    {
        $this->get('/jalankan-migrasi')->assertStatus(404);
        $this->get('/buat-storage-link')->assertStatus(404);
        $this->get('/storage/absensi/any.jpg')->assertStatus(404);
    }

    public function test_login_rate_limiting_and_role_neutral_errors_and_post_logout(): void
    {
        $admin = User::create([
            'nama'     => 'Admin Keamanan',
            'username' => 'admin.sec',
            'email'    => 'admin.sec@disperindag.local',
            'password' => Hash::make('RahasiaKuat123!'),
            'peran'    => 'admin',
            'status'   => 'aktif',
        ]);

        // Memilih tab role yang salah tidak membocorkan peran asli akun
        $wrongRole = $this->post('/login', [
            'username' => 'admin.sec',
            'password' => 'RahasiaKuat123!',
            'role'     => 'pegawai',
        ]);
        $wrongRole->assertSessionHasErrors(['login']);
        $errorMsg = session('errors')->first('login');
        $this->assertStringNotContainsString('ADMIN', $errorMsg);
        $this->assertStringNotContainsString('terdaftar sebagai', $errorMsg);

        // 5 kali percobaan gagal diikuti rate limit 429 pada percobaan ke-6
        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', [
                'username' => 'admin.sec',
                'password' => 'salah',
                'role'     => 'admin',
            ])->assertStatus(302);
        }

        $throttled = $this->post('/login', [
            'username' => 'admin.sec',
            'password' => 'salah',
            'role'     => 'admin',
        ]);
        $throttled->assertStatus(429);

        // GET logout ditolak (405), POST logout dengan CSRF berhasil
        $this->actingAs($admin)->get('/logout')->assertStatus(405);
        $this->actingAs($admin)->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_new_employee_and_admin_password_resets_use_direct_defaults_without_email(): void
    {
        Mail::fake();

        $superAdmin = User::create([
            'nama'     => 'Super Admin',
            'username' => 'admin',
            'email'    => 'super@disperindag.local',
            'password' => Hash::make('AdminPass123!'),
            'peran'    => 'admin',
            'bidang'   => null,
            'status'   => 'aktif',
        ]);

        $adminGlobal = User::create([
            'nama'     => 'Admin Kepegawaian',
            'username' => 'admin.global',
            'email'    => 'global@disperindag.local',
            'password' => Hash::make('GlobalPass123!'),
            'peran'    => 'admin',
            'bidang'   => null,
            'status'   => 'aktif',
        ]);

        $kabidDagang = User::create([
            'nama'     => 'Kabid Perdagangan',
            'username' => 'kabid.dagang',
            'email'    => 'kabid.dagang@disperindag.local',
            'password' => Hash::make('KabidPass123!'),
            'peran'    => 'admin',
            'bidang'   => 'Perdagangan',
            'status'   => 'aktif',
        ]);

        $kabidIndustri = User::create([
            'nama'     => 'Kabid Perindustrian',
            'username' => 'kabid.industri',
            'email'    => 'kabid.industri@disperindag.local',
            'password' => Hash::make('KabidPass123!'),
            'peran'    => 'admin',
            'bidang'   => 'Perindustrian',
            'status'   => 'aktif',
        ]);

        // 1. Tambah pegawai baru tanpa mengisi sandi -> langsung default 'pegawai.123' tanpa email
        $res = $this->actingAs($superAdmin)->post(route('admin.pegawai.store'), [
            'nip'     => '199101012026011001',
            'nama'    => 'Andi Hidayat',
            'bidang'  => 'Perdagangan',
            'jabatan' => 'Analis Pasar',
            'email'   => 'andi.hidayat@disperindag.local',
        ]);

        $res->assertRedirect(route('admin.pegawai'));
        $this->assertStringContainsString('pegawai.123', (string) session('success'));

        $pegawaiUser = User::where('email', 'andi.hidayat@disperindag.local')->firstOrFail();
        $this->assertTrue(Hash::check('pegawai.123', $pegawaiUser->password));
        Mail::assertNothingSent();

        // Ubah sandi pegawai menjadi sandi khusus, lalu uji reset
        $pegawaiUser->update(['password' => Hash::make('KataSandiBaru99!')]);

        // Kabid bidang berbeda ditolak (403)
        $this->flushSession();
        $this->actingAs($kabidIndustri)
            ->post(route('admin.pegawai.reset-password', $pegawaiUser->pegawai_id))
            ->assertStatus(403);
        $pegawaiUser->refresh();
        $this->assertTrue(Hash::check('KataSandiBaru99!', $pegawaiUser->password));

        // Admin atau Kabid sebidang mereset pegawai -> langsung menjadi 'pegawai.123' tanpa email
        $this->flushSession();
        $resetPegRes = $this->actingAs($kabidDagang)
            ->post(route('admin.pegawai.reset-password', $pegawaiUser->pegawai_id));
        $resetPegRes->assertRedirect(route('admin.pegawai'));
        $this->assertStringContainsString('pegawai.123', (string) session('success'));

        $pegawaiUser->refresh();
        $this->assertTrue(Hash::check('pegawai.123', $pegawaiUser->password));
        Mail::assertNothingSent();

        // 2. Tambah Admin/Kabid baru tanpa sandi -> default 'admin.123', dan Reset Admin/Kabid -> 'admin.123'
        $this->flushSession();
        $storeAdmRes = $this->actingAs($superAdmin)->post(route('admin.pengaturan.admin.store'), [
            'nama'     => 'Kabid Konsumen Baru',
            'username' => 'kabid.konsumen.baru',
            'email'    => 'kabid.konsumen@disperindag.local',
            'bidang'   => 'Perlindungan Konsumen',
        ]);
        $storeAdmRes->assertRedirect(route('admin.pengaturan-sistem', ['tab' => 'admin']));
        $kabidKonsumen = User::where('username', 'kabid.konsumen.baru')->firstOrFail();
        $this->assertTrue(Hash::check('admin.123', $kabidKonsumen->password));

        // Kabid dilarang mereset akun Admin/Kabid mana pun (403)
        $this->flushSession();
        $this->actingAs($kabidDagang)
            ->post(route('admin.pengaturan-sistem.admin.reset-password', $kabidIndustri->id))
            ->assertStatus(403);

        // Admin Global non-SuperAdmin dilarang mereset Super Admin (403), namun boleh mereset Kabid -> 'admin.123'
        $this->flushSession();
        $this->actingAs($adminGlobal)
            ->post(route('admin.pengaturan-sistem.admin.reset-password', $superAdmin->id))
            ->assertStatus(403);

        $this->flushSession();
        $resetKabidRes = $this->actingAs($adminGlobal)
            ->post(route('admin.pengaturan-sistem.admin.reset-password', $kabidDagang->id));
        $resetKabidRes->assertRedirect(route('admin.pengaturan-sistem', ['tab' => 'admin']));
        $this->assertStringContainsString('admin.123', (string) session('success'));
        $kabidDagang->refresh();
        $this->assertTrue(Hash::check('admin.123', $kabidDagang->password));

        // Super Admin dapat mereset Admin Global -> 'admin.123'
        $this->flushSession();
        $resetGlobalRes = $this->actingAs($superAdmin)
            ->post(route('admin.pengaturan-sistem.admin.reset-password', $adminGlobal->id));
        $resetGlobalRes->assertRedirect(route('admin.pengaturan-sistem', ['tab' => 'admin']));
        $this->assertStringContainsString('admin.123', (string) session('success'));
        $adminGlobal->refresh();
        $this->assertTrue(Hash::check('admin.123', $adminGlobal->password));
        Mail::assertNothingSent();
    }

    public function test_private_media_authorization_and_path_traversal_protection(): void
    {
        Storage::fake('local');

        $pegDagang = Pegawai::create([
            'nip'     => '19920101',
            'nama'    => 'Staf Dagang',
            'jabatan' => 'Staf',
            'bidang'  => 'Perdagangan',
            'status'  => 'Aktif',
        ]);
        $userDagang = User::create([
            'pegawai_id' => $pegDagang->id,
            'nama'       => 'Staf Dagang',
            'username'   => 'staf.dagang',
            'email'      => 'dagang@disperindag.local',
            'password'   => Hash::make('password123'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
        ]);

        $pegIndustri = Pegawai::create([
            'nip'     => '19920102',
            'nama'    => 'Staf Industri',
            'jabatan' => 'Staf',
            'bidang'  => 'Perindustrian',
            'status'  => 'Aktif',
        ]);
        $userIndustri = User::create([
            'pegawai_id' => $pegIndustri->id,
            'nama'       => 'Staf Industri',
            'username'   => 'staf.industri',
            'email'      => 'industri@disperindag.local',
            'password'   => Hash::make('password123'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
        ]);

        $kabidIndustri = User::create([
            'nama'     => 'Kabid Industri',
            'username' => 'kabid.ind.sec',
            'email'    => 'kabid.ind@disperindag.local',
            'password' => Hash::make('password123'),
            'peran'    => 'admin',
            'bidang'   => 'Perindustrian',
            'status'   => 'aktif',
        ]);

        Storage::disk('local')->put('dokumen_izin/izin_dagang_rahasia.pdf', '%PDF-1.4 secret');
        $izin = PengajuanIzin::create([
            'pegawai_id'      => $pegDagang->id,
            'jenis'           => 'Sakit',
            'tanggal_mulai'   => '2026-11-26',
            'tanggal_selesai' => '2026-11-26',
            'alasan'          => 'Demam',
            'dokumen'         => 'dokumen_izin/izin_dagang_rahasia.pdf',
            'status'          => 'Menunggu Review',
        ]);

        // Unauthenticated ditolak
        $this->get(route('media.show', ['path' => $izin->dokumen]))->assertRedirect(route('login'));

        // Pemilik sah bisa melihat
        $this->actingAs($userDagang)->get(route('media.show', ['path' => $izin->dokumen]))->assertStatus(200);

        // Pegawai lain ditolak (403)
        $this->flushSession();
        $this->actingAs($userIndustri)->get(route('media.show', ['path' => $izin->dokumen]))->assertStatus(403);

        // Kabid bidang berbeda ditolak (403)
        $this->flushSession();
        $this->actingAs($kabidIndustri)->get(route('media.show', ['path' => $izin->dokumen]))->assertStatus(403);

        // Path traversal ditolak
        $this->flushSession();
        $this->actingAs($userDagang)->get('/media/dokumen_izin/../../.env')->assertStatus(404);
    }

    public function test_malicious_base64_and_idor_shift_correction_are_blocked(): void
    {
        Storage::fake('local');
        Carbon::setTestNow(Carbon::parse('2026-11-26 07:45:00', 'Asia/Makassar'));

        PengaturanKantor::create([
            'titik_koordinat'      => '0.5573330,123.0562500',
            'radius_absensi_meter' => 50,
            'jam_masuk'            => '08:00:00',
            'batas_terlambat'      => '08:30:00',
            'batas_akhir_masuk'    => '12:00:00',
            'jam_pulang'           => '16:00:00',
            'batas_akhir_pulang'   => '18:00:00',
        ]);

        $pegDagang = Pegawai::create([
            'nip'     => '19930101',
            'nama'    => 'Pegawai Satu',
            'jabatan' => 'Staf',
            'bidang'  => 'Perdagangan',
            'status'  => 'Aktif',
        ]);
        $userDagang = User::create([
            'pegawai_id' => $pegDagang->id,
            'nama'       => 'Pegawai Satu',
            'username'   => 'peg.satu',
            'email'      => 'peg1@disperindag.local',
            'password'   => Hash::make('password123'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
        ]);

        $kabidIndustri = User::create([
            'nama'     => 'Kabid Industri',
            'username' => 'kabid.idor',
            'email'    => 'kabid.idor@disperindag.local',
            'password' => Hash::make('password123'),
            'peran'    => 'admin',
            'bidang'   => 'Perindustrian',
            'status'   => 'aktif',
        ]);

        // 1. Tolak SVG / skrip PHP berkedok gambar Base64 dan pastikan nol file ditulis
        $svgPayload = 'data:image/svg+xml;base64,' . base64_encode('<svg onload="alert(1)"></svg>');
        $this->actingAs($userDagang)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'masuk',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $svgPayload,
        ])->assertStatus(422);
        $this->assertEmpty(Storage::disk('local')->allFiles('absensi'));

        $phpPayload = 'data:image/jpeg;base64,' . base64_encode('<?php system($_GET["c"]); ?>');
        $this->actingAs($userDagang)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'masuk',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $phpPayload,
        ])->assertStatus(422);
        $this->assertEmpty(Storage::disk('local')->allFiles('absensi'));

        // 2. Presensi valid berhasil dan IDOR koreksi shift antar-bidang oleh Kabid diblokir 403
        $this->actingAs($userDagang)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'masuk',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $this->validPngBase64(),
        ])->assertStatus(200);

        $presensi = Presensi::where('pegawai_id', $pegDagang->id)->firstOrFail();
        $this->flushSession();
        $this->actingAs($kabidIndustri)
            ->patch(route('admin.monitoring-absensi.koreksi-shift', $presensi->id), ['shift' => 'Pagi'])
            ->assertStatus(403);

        Carbon::setTestNow();
    }
}
