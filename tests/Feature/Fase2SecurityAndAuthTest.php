<?php

namespace Tests\Feature;

use App\Mail\AccountCreated;
use App\Mail\PasswordReset;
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

    public function test_new_employee_onboarding_and_password_reset_use_secure_tokens_never_predictable_passwords(): void
    {
        Mail::fake();

        $admin = User::create([
            'nama'     => 'Super Admin',
            'username' => 'super.sec',
            'email'    => 'super@disperindag.local',
            'password' => Hash::make('AdminPass123!'),
            'peran'    => 'admin',
            'status'   => 'aktif',
        ]);

        $res = $this->actingAs($admin)->post(route('admin.pegawai.store'), [
            'nip'     => '199101012026011001',
            'nama'    => 'Andi Hidayat',
            'bidang'  => 'Perdagangan',
            'jabatan' => 'Analis Pasar',
            'email'   => 'andi.hidayat@disperindag.local',
        ]);

        $res->assertRedirect(route('admin.pegawai'));
        $flash = session('success');
        $this->assertStringNotContainsString('andi.123', strtolower($flash));

        $user = User::where('email', 'andi.hidayat@disperindag.local')->firstOrFail();
        $this->assertFalse(Hash::check('andi.123', $user->password));

        $capturedSetupUrl = null;
        Mail::assertSent(AccountCreated::class, function (AccountCreated $mail) use (&$capturedSetupUrl) {
            $capturedSetupUrl = $mail->setupUrl;
            return true;
        });
        $this->assertNotNull($capturedSetupUrl);

        // Ekstrak token & atur kata sandi sekali pakai
        $token = basename((string) parse_url($capturedSetupUrl, PHP_URL_PATH));
        $this->get(route('password.setup.form', ['token' => $token, 'email' => $user->email]))
            ->assertStatus(200);

        $this->post(route('password.setup.submit'), [
            'token'                 => $token,
            'email'                 => $user->email,
            'password'              => 'KataSandiBaru99!',
            'password_confirmation' => 'KataSandiBaru99!',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check('KataSandiBaru99!', $user->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        // Reset password oleh Admin menonaktifkan sandi lama & mengirim token
        $this->actingAs($admin)->post(route('admin.pegawai.reset-password', $user->pegawai_id))
            ->assertRedirect(route('admin.pegawai'));

        $user->refresh();
        $this->assertFalse(Hash::check('KataSandiBaru99!', $user->password));
        $this->assertFalse(Hash::check('andi.123', $user->password));
        Mail::assertSent(PasswordReset::class);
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
