<?php

namespace Tests\Feature;

use App\Exports\AbsensiExport;
use App\Exports\KegiatanExport;
use App\Exports\KinerjaExport;
use App\Mail\AccountUpdated;
use App\Models\HariLibur;
use App\Models\LaporanKegiatan;
use App\Models\Pegawai;
use App\Models\PengajuanIzin;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Models\SkorKinerja;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Fase53VerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private Pegawai $pegawai;
    private User $pegawaiUser;

    protected function setUp(): void
    {
        parent::setUp();

        PengaturanKantor::create([
            'id'                       => 1,
            'nama_skpd'                => 'Dinas Perdagangan & Perindustrian',
            'nama_instansi'            => 'Pemerintah Kota Gorontalo',
            'titik_koordinat'          => '0.5573330,123.0562500',
            'radius_absensi_meter'     => 50,
            'jam_masuk'                => '07:30:00',
            'batas_terlambat'          => '08:30:00',
            'batas_akhir_masuk'        => '09:00:00',
            'jam_pulang'               => '16:00:00',
            'batas_akhir_pulang'       => '18:00:00',
            'jam_pulang_jumat'         => '16:00:00',
            'jam_masuk_pagi'           => '08:00:00',
            'jam_pulang_pagi'          => '12:00:00',
            'batas_terlambat_pagi'     => '08:15:00',
            'batas_akhir_pulang_pagi'  => '15:00:00',
            'jam_masuk_siang'          => '12:00:00',
            'jam_pulang_siang'         => '16:00:00',
            'batas_terlambat_siang'    => '12:15:00',
            'batas_akhir_pulang_siang' => '18:00:00',
            'bobot_kehadiran'          => 60.00,
            'bobot_produktivitas'      => 25.00,
            'bobot_kualitas'           => 15.00,
            'ambang_sp1'               => 3,
            'ambang_sp2'               => 6,
            'ambang_sp3'               => 9,
            'is_wfh_jumat'             => true,
        ]);

        $this->superAdmin = User::create([
            'nama'     => 'Administrator Utama',
            'username' => 'admin',
            'email'    => 'admin@disperindag.local',
            'password' => Hash::make('AdminKuat123!'),
            'peran'    => 'admin',
            'status'   => 'aktif',
        ]);

        $this->pegawai = Pegawai::create([
            'nip'        => '199301012026011001',
            'nama'       => 'Pegawai Verifikasi',
            'no_hp'      => '081234567890',
            'alamat'     => 'Jl. Ahmad Yani No. 10',
            'jabatan'    => 'Analis Industri',
            'bidang'     => 'Perindustrian',
            'status'     => 'Aktif',
            'shift'      => 'Full Day',
            'hari_kerja' => [1, 2, 3, 4, 5],
        ]);

        $this->pegawaiUser = User::create([
            'pegawai_id' => $this->pegawai->id,
            'nama'       => $this->pegawai->nama,
            'username'   => 'pegawai.verif',
            'email'      => 'verif@disperindag.local',
            'no_hp'      => '081234567890',
            'password'   => Hash::make('SandiLama123!'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
        ]);
    }

    public function test_admin_edit_pegawai_preserves_no_hp_and_alamat_when_omitted_from_modal(): void
    {
        $res = $this->actingAs($this->superAdmin)
            ->put(route('admin.pegawai.update', $this->pegawai->id), [
                'nip'     => $this->pegawai->nip,
                'nama'    => 'Pegawai Verifikasi Diubah',
                'bidang'  => 'Perindustrian',
                'jabatan' => 'Analis Industri Muda',
                'email'   => $this->pegawaiUser->email,
                'status'  => 'Aktif',
            ]);

        $res->assertRedirect();
        $res->assertSessionHasNoErrors();

        $this->pegawai->refresh();
        $this->assertEquals('Pegawai Verifikasi Diubah', $this->pegawai->nama);
        $this->assertEquals('081234567890', $this->pegawai->no_hp);
        $this->assertEquals('Jl. Ahmad Yani No. 10', $this->pegawai->alamat);
    }

    public function test_exports_handle_tahunan_kinerja_live_fallback_multi_year_absensi_and_malformed_dates(): void
    {
        Presensi::create([
            'pegawai_id'   => $this->pegawai->id,
            'tanggal'      => '2025-11-10',
            'jam_masuk'    => '07:20:00',
            'jam_pulang'   => '16:05:00',
            'status_masuk' => 'Tepat Waktu',
            'status_pulang'=> 'Tepat Waktu',
            'status'       => 'Hadir',
            'shift'        => 'Full Day',
        ]);
        Presensi::create([
            'pegawai_id'   => $this->pegawai->id,
            'tanggal'      => '2026-11-10',
            'jam_masuk'    => '07:20:00',
            'jam_pulang'   => '16:05:00',
            'status_masuk' => 'Tepat Waktu',
            'status_pulang'=> 'Tepat Waktu',
            'status'       => 'Alpha',
            'shift'        => 'Full Day',
        ]);
        LaporanKegiatan::create([
            'pegawai_id'          => $this->pegawai->id,
            'tanggal'             => '2025-11-10',
            'nama_kegiatan'       => 'Pendataan IKM',
            'deskripsi'           => 'Pendataan pelaku IKM daerah.',
            'nilai_produktivitas' => 90,
            'status_verifikasi'   => 'Disetujui',
            'nilai_kualitas'      => 90,
            'kategori_kualitas'   => 'A',
        ]);

        // KinerjaExport tahunan tanpa snapshot SkorKinerja tersimpan tetap menghitung skor > 0
        $kinerjaTahunan = (new KinerjaExport(Request::create('/export', 'GET', [
            'periode_kinerja' => 'tahunan',
            'year_kinerja'    => '2025',
            'search_kinerja'  => $this->pegawai->nip,
        ])))->collection();
        $this->assertCount(1, $kinerjaTahunan);
        $this->assertGreaterThan(0, (float) $kinerjaTahunan->first()->ikp_score);

        // AbsensiExport rentang lintas tahun (> 365 hari) tidak menimpa key tanggal
        $absensiCrossYear = new AbsensiExport(Request::create('/export', 'GET', [
            'periode_absensi'    => 'rentang',
            'start_date_absensi' => '2025-11-01',
            'end_date_absensi'   => '2026-11-15',
            'search_absensi'     => $this->pegawai->nip,
        ]));
        $row = $absensiCrossYear->viewData['reports']->first();
        $this->assertSame('H-FD', $row->daily['2025-11-10']);
        $this->assertSame('TK', $row->daily['2026-11-10']);

        // Parameter tanggal rusak tidak melempar HTTP 500 pada seluruh Export
        $this->assertNotNull((new AbsensiExport(Request::create('/export', 'GET', ['periode_absensi' => 'bulanan', 'month_absensi' => 'rusak'])))->viewData);
        $this->assertNotNull((new KinerjaExport(Request::create('/export', 'GET', ['periode_kinerja' => 'rentang', 'start_date_kinerja' => 'invalid'])))->collection());
        $this->assertNotNull((new KegiatanExport(Request::create('/export', 'GET', ['periode_kegiatan' => 'bulanan', 'month_kegiatan' => 'invalid'])))->collection());
    }

    public function test_holiday_crud_pegawai_profil_account_updated_mail_and_alpha_priority(): void
    {
        Mail::fake();
        Storage::fake('local');

        // 1. CRUD Hari Libur oleh Super Admin
        $this->actingAs($this->superAdmin)
            ->post(route('admin.pengaturan.hari-libur.store'), [
                'tanggal'    => '2026-12-25',
                'nama_libur' => 'Hari Raya Natal',
            ])->assertSessionHas('success');
        $holiday = HariLibur::whereDate('tanggal', '2026-12-25')->firstOrFail();

        $this->actingAs($this->superAdmin)
            ->delete(route('admin.pengaturan.hari-libur.destroy', $holiday->id))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('hari_libur', ['id' => $holiday->id]);

        // 2. Pegawai update profil + avatar + password memicu email AccountUpdated
        $this->flushSession();
        $avatar = UploadedFile::fake()->image('avatar.png', 120, 120);
        $this->actingAs($this->pegawaiUser)
            ->post(route('pegawai.profil.update'), [
                'no_hp'                 => '089999888777',
                'alamat'                => 'Alamat Baru Pegawai',
                'foto'                  => $avatar,
                'password'              => 'SandiBaru99!',
                'password_confirmation' => 'SandiBaru99!',
            ])->assertSessionHas('success');

        $this->pegawaiUser->refresh();
        $this->assertTrue(Hash::check('SandiBaru99!', $this->pegawaiUser->password));
        Storage::disk('local')->assertExists($this->pegawaiUser->foto);
        Mail::assertSent(AccountUpdated::class);

        // 3. TandaiAlphaOtomatis memprioritaskan PengajuanIzin Disetujui dibanding Menunggu Review pada tanggal sama
        Carbon::setTestNow(Carbon::create(2026, 11, 18, 12, 0, 0, 'Asia/Makassar'));
        PengajuanIzin::create([
            'pegawai_id'      => $this->pegawai->id,
            'jenis'           => 'Izin',
            'tanggal_mulai'   => '2026-11-18',
            'tanggal_selesai' => '2026-11-18',
            'alasan'          => 'Izin belum diproses',
            'status'          => 'Menunggu Review',
        ]);
        PengajuanIzin::create([
            'pegawai_id'      => $this->pegawai->id,
            'jenis'           => 'Sakit',
            'tanggal_mulai'   => '2026-11-18',
            'tanggal_selesai' => '2026-11-18',
            'alasan'          => 'Surat keterangan dokter',
            'status'          => 'Disetujui',
        ]);

        $this->artisan('absensi:alpha')->assertExitCode(0);
        $presensiAlphaSync = Presensi::where('pegawai_id', $this->pegawai->id)
            ->whereDate('tanggal', '2026-11-18')
            ->firstOrFail();
        $this->assertSame('Sakit', $presensiAlphaSync->status);
        Carbon::setTestNow();
    }
}
