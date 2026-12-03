<?php

namespace Tests\Feature;

use App\Exports\AbsensiExport;
use App\Models\HariLibur;
use App\Models\Pegawai;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Models\SkorKinerja;
use App\Models\SuratPeringatan;
use App\Models\User;
use App\Services\JadwalKerjaService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShiftJumatAndPengaturanTabsTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $kabid;
    protected Pegawai $pegawai;
    protected User $pegawaiUser;
    protected PengaturanKantor $pengaturan;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->pengaturan = PengaturanKantor::getPengaturan();
        $this->pengaturan->update([
            'titik_koordinat'      => '0.5573330,123.0562500',
            'radius_absensi_meter' => 50,
            'jam_masuk'            => '07:30:00',
            'batas_terlambat'      => '08:30:00',
            'batas_akhir_masuk'    => '11:00:00',
            'jam_pulang'           => '16:00:00',
            'batas_akhir_pulang'   => '18:00:00',
        ]);

        $this->superAdmin = User::create([
            'nama'     => 'Super Admin Sistem',
            'username' => 'superadmin.shift',
            'email'    => 'superadmin.shift@disperindag.local',
            'password' => Hash::make('password123'),
            'peran'    => 'admin',
            'status'   => 'aktif',
        ]);

        $this->kabid = User::create([
            'nama'     => 'Kabid Perdagangan',
            'username' => 'kabid.dagang',
            'email'    => 'kabid.dagang@disperindag.local',
            'password' => Hash::make('password123'),
            'peran'    => 'admin',
            'bidang'   => 'Perdagangan',
            'status'   => 'aktif',
        ]);

        $this->pegawai = Pegawai::create([
            'nip'           => '199105052026011009',
            'nama'          => 'Siti Shift Jumat',
            'jabatan'       => 'Analis Perdagangan',
            'bidang'        => 'Perdagangan',
            'status'        => 'Aktif',
            'shift'         => 'Full Day',
            'hari_kerja'    => [1, 2, 3, 4, 5],
            'jadwal_harian' => [
                '1' => 'Full Day',
                '2' => 'Full Day',
                '3' => 'Full Day',
                '4' => 'Full Day',
                '5' => 'Jumat',
                '6' => null,
                '7' => null,
            ],
        ]);

        $this->pegawaiUser = User::create([
            'pegawai_id' => $this->pegawai->id,
            'nama'       => 'Siti Shift Jumat',
            'username'   => 'siti.jumat',
            'email'      => 'siti.jumat@disperindag.local',
            'password'   => Hash::make('password123'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
        ]);
    }

    private function validPngBase64(): string
    {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    }

    public function test_pengaturan_sistem_tabs_and_shift_jumat_validation_without_assumed_defaults(): void
    {
        // Default instalasi baru: Shift Jumat belum dikonfigurasi (semua NULL, bukan jam asumsi)
        $this->assertFalse($this->pengaturan->fresh()->hasShiftJumatConfigured());
        $this->assertNull($this->pengaturan->jam_masuk_jumat);
        $this->assertNull($this->pengaturan->batas_terlambat_jumat);
        $this->assertNull($this->pengaturan->jam_pulang_jumat);
        $this->assertNull($this->pengaturan->batas_akhir_pulang_jumat);

        // Halaman pengaturan menampilkan semua tab yang terorganisasi tanpa bagian WFH/Mengaji Jumat lama
        $res = $this->actingAs($this->superAdmin)->get(route('admin.pengaturan-sistem', ['tab' => 'shift']));
        $res->assertOk()
            ->assertSee('Identitas &amp; Pimpinan', false)
            ->assertSee('Pengaturan Shift (4)')
            ->assertSee('Lokasi &amp; Radius', false)
            ->assertSee('IKP &amp; Surat Peringatan', false)
            ->assertSee('Manajemen Admin')
            ->assertSee('Kalender Hari Libur')
            ->assertSee('1. Jam Kerja Full Day')
            ->assertSee('2. Jam Kerja Shift Pagi')
            ->assertSee('3. Jam Kerja Shift Siang')
            ->assertSee('4. Jam Kerja Shift Jumat')
            ->assertSee('Belum Diisi')
            ->assertDontSee('Kebijakan Hari Jumat WFH')
            ->assertDontSee('Jam Mulai Mengaji Jumat')
            ->assertDontSee('name="batas_akhir_masuk_jumat"', false);

        // Pengisian sebagian kolom Shift Jumat ditolak validasi
        $partial = $this->actingAs($this->superAdmin)->post(route('admin.pengaturan.update'), [
            'active_tab'       => 'shift',
            'shift_jumat_form' => '1',
            'jam_masuk_jumat'  => '06:30',
        ]);
        $partial->assertSessionHas('error');
        $this->assertFalse($this->pengaturan->fresh()->hasShiftJumatConfigured());

        // Pengisian urutan waktu terbalik (jam pulang lebih awal dari jam masuk) ditolak
        $invalidOrder = $this->actingAs($this->superAdmin)->post(route('admin.pengaturan.update'), [
            'active_tab'               => 'shift',
            'shift_jumat_form'         => '1',
            'jam_masuk_jumat'          => '07:00',
            'batas_terlambat_jumat'    => '07:30',
            'jam_pulang_jumat'         => '06:30',
            'batas_akhir_pulang_jumat' => '11:30',
        ]);
        $invalidOrder->assertSessionHas('error');

        // Pengisian lengkap Shift Jumat tersimpan bersih dan redirect menjaga ?tab=shift
        $saved = $this->actingAs($this->superAdmin)->post(route('admin.pengaturan.update'), [
            'active_tab'               => 'shift',
            'shift_jumat_form'         => '1',
            'jam_masuk'                => '07:30',
            'jam_pulang'               => '16:00',
            'batas_terlambat'          => '08:30',
            'batas_akhir_masuk'        => '11:00',
            'batas_akhir_pulang'       => '18:00',
            'jam_masuk_pagi'           => '08:00',
            'jam_pulang_pagi'          => '12:00',
            'batas_terlambat_pagi'     => '08:15',
            'batas_akhir_pulang_pagi'  => '15:00',
            'jam_masuk_siang'          => '12:00',
            'jam_pulang_siang'         => '16:00',
            'batas_terlambat_siang'    => '12:15',
            'batas_akhir_pulang_siang' => '18:00',
            'jam_masuk_jumat'          => '06:30',
            'batas_terlambat_jumat'    => '07:00',
            'jam_pulang_jumat'         => '11:00',
            'batas_akhir_pulang_jumat' => '13:00',
        ]);
        $saved->assertRedirect(route('admin.pengaturan-sistem', ['tab' => 'shift']));

        $fresh = $this->pengaturan->fresh();
        $this->assertTrue($fresh->hasShiftJumatConfigured());
        $this->assertEquals('06:30', substr((string) $fresh->jam_masuk_jumat, 0, 5));
        $this->assertEquals('11:00', substr((string) $fresh->jam_pulang_jumat, 0, 5));
        $this->assertFalse((bool) $fresh->is_wfh_jumat);

        // Semua tab pengaturan tetap dapat dibuka dan Kabid tetap diblokir 403
        foreach (['identitas', 'shift', 'lokasi', 'ikp-sp', 'admin', 'libur'] as $tab) {
            $this->actingAs($this->superAdmin)->get(route('admin.pengaturan-sistem', ['tab' => $tab]))->assertOk();
        }
        $this->flushSession();
        $this->actingAs($this->kabid)->get(route('admin.pengaturan-sistem'))->assertStatus(403);
    }

    public function test_shift_jumat_attendance_blocks_when_unconfigured_and_follows_regular_rules_when_configured(): void
    {
        // Jumat 2026-11-27
        Carbon::setTestNow(Carbon::parse('2026-11-27 07:10:00', 'Asia/Makassar'));

        // 1. Jika admin belum mengisi jam Shift Jumat, dashboard & endpoint presensi tidak memakai jam asumsi dan memblokir bersih
        $this->actingAs($this->pegawaiUser)
            ->get(route('pegawai.dashboard'))
            ->assertOk()
            ->assertSee('Shift Jumat')
            ->assertSee('Jam Belum Diatur');

        $this->actingAs($this->pegawaiUser)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'masuk',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $this->validPngBase64(),
        ])->assertStatus(422)
          ->assertJsonPath('success', false);

        // 2. Admin mengisi konfigurasi Shift Jumat sendiri
        $this->pengaturan->update([
            'jam_masuk_jumat'          => '07:00:00',
            'batas_terlambat_jumat'    => '07:30:00',
            'jam_pulang_jumat'         => '11:30:00',
            'batas_akhir_pulang_jumat' => '13:30:00',
        ]);

        // 3. Terlalu awal (06:15 WITA, window buka 06:30) ditolak
        Carbon::setTestNow(Carbon::parse('2026-11-27 06:15:00', 'Asia/Makassar'));
        $this->actingAs($this->pegawaiUser)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'masuk',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $this->validPngBase64(),
        ])->assertStatus(422);

        // 4. Di luar radius kantor pada hari Jumat tetap ditolak
        Carbon::setTestNow(Carbon::parse('2026-11-27 07:10:00', 'Asia/Makassar'));
        $this->actingAs($this->pegawaiUser)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'masuk',
            'latitude'  => 0.5900000,
            'longitude' => 123.0900000,
            'photo'     => $this->validPngBase64(),
        ])->assertStatus(422);

        // 5. Absen masuk tepat waktu (07:10 WITA) & upaya memaksa shift lain dari client diabaikan
        $this->actingAs($this->pegawaiUser)->postJson(route('pegawai.absensi.record'), [
            'type'            => 'masuk',
            'shift'           => 'Full Day',
            'jenis_kehadiran' => 'wfh',
            'latitude'        => 0.5573330,
            'longitude'       => 123.0562500,
            'photo'           => $this->validPngBase64(),
        ])->assertOk();

        $this->assertDatabaseHas('presensi', [
            'pegawai_id'      => $this->pegawai->id,
            'shift'           => 'Jumat',
            'status'          => 'Hadir',
            'status_masuk'    => 'Tepat Waktu',
            'jenis_kehadiran' => 'Reguler',
        ]);

        // 6. Absen ganda ditolak
        $this->actingAs($this->pegawaiUser)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'masuk',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $this->validPngBase64(),
        ])->assertStatus(422);

        // 7. Pulang sebelum jam_pulang_jumat (11:00) ditolak; pulang dalam window (11:45) berhasil
        Carbon::setTestNow(Carbon::parse('2026-11-27 11:00:00', 'Asia/Makassar'));
        $this->actingAs($this->pegawaiUser)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'pulang',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $this->validPngBase64(),
        ])->assertStatus(422);

        Carbon::setTestNow(Carbon::parse('2026-11-27 11:45:00', 'Asia/Makassar'));
        $this->actingAs($this->pegawaiUser)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'pulang',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $this->validPngBase64(),
        ])->assertOk();

        $this->assertDatabaseHas('presensi', [
            'pegawai_id'    => $this->pegawai->id,
            'status_pulang' => 'Tepat Waktu',
        ]);

        // 8. Export matrix & PDF mengenali Shift Jumat (H-SJ, kolom SJ)
        $export = new AbsensiExport(new Request([
            'periode_absensi' => 'bulanan',
            'month_absensi'   => '2026-11',
        ]));
        $rep = $export->viewData['reports']->firstWhere('employee_name', 'Siti Shift Jumat');
        $this->assertNotNull($rep);
        $this->assertEquals('H-SJ', $rep->daily[27]);
        $this->assertEquals(1, $rep->sj);
        $this->assertEquals(1, $rep->total_h);

        // 9. Skor IKP mengakui kehadiran Shift Jumat (nilai_kehadiran = 100)
        $score = SkorKinerja::calculateLiveScore($this->pegawai->id, '2026-11-27');
        $this->assertEquals(100.0, $score->nilai_kehadiran);

        Carbon::setTestNow();
    }

    public function test_shift_jumat_late_cutoff_alpha_legacy_schedule_runtime_mapping_and_admin_koreksi(): void
    {
        $this->pengaturan->update([
            'jam_masuk_jumat'          => '07:00:00',
            'batas_terlambat_jumat'    => '07:30:00',
            'jam_pulang_jumat'         => '11:30:00',
            'batas_akhir_pulang_jumat' => '13:30:00',
        ]);

        // Pegawai lama dengan nilai DB jadwal_harian['5'] = 'WFH' (tanpa mutasi DB massal)
        $pegLegacy = Pegawai::create([
            'nip'           => '199202022026011002',
            'nama'          => 'Budi Jadwal Lama',
            'jabatan'       => 'Staf',
            'bidang'        => 'Perdagangan',
            'status'        => 'Aktif',
            'shift'         => 'Full Day',
            'hari_kerja'    => [1, 2, 3, 4, 5],
            'jadwal_harian' => ['1' => 'Full Day', '2' => 'Full Day', '3' => 'Full Day', '4' => 'Full Day', '5' => 'WFH', '6' => null, '7' => null],
        ]);
        $userLegacy = User::create([
            'pegawai_id' => $pegLegacy->id,
            'nama'       => 'Budi Jadwal Lama',
            'username'   => 'budi.lama',
            'email'      => 'budi.lama@disperindag.local',
            'password'   => Hash::make('password123'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
        ]);

        // Runtime resolveForDate hari Jumat memetakan 'WFH' lama -> 'Jumat' tanpa mengubah nilai JSON di DB
        $resolved = JadwalKerjaService::resolveForDate($pegLegacy, '2026-11-27');
        $this->assertEquals('Jumat', $resolved['shift']);
        $this->assertFalse($resolved['is_friday_wfh']);
        $this->assertEquals('WFH', $pegLegacy->fresh()->jadwal_harian['5']);

        // Presensi terlambat di Shift Jumat tetap diizinkan sepanjang shift tanpa batas akhir masuk (mis. 09:45 WITA > batas_terlambat 07:30 WITA)
        Carbon::setTestNow(Carbon::parse('2026-11-27 09:45:00', 'Asia/Makassar'));
        $this->actingAs($userLegacy)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'masuk',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $this->validPngBase64(),
        ])->assertOk();

        $presLegacy = Presensi::findByPegawaiAndDate($pegLegacy->id, '2026-11-27');
        $this->assertNotNull($presLegacy);
        $this->assertEquals('Jumat', $presLegacy->shift);
        $this->assertEquals('Terlambat', $presLegacy->status);
        $this->assertEquals(85.0, SkorKinerja::calculateLiveScore($pegLegacy->id, '2026-11-27')->nilai_kehadiran);

        // Siti tidak hadir pada Jumat hingga lewat jam pulang Shift Jumat (11:30) -> dicatat Alpha + nilai_kehadiran = 0
        Carbon::setTestNow(Carbon::parse('2026-11-27 11:45:00', 'Asia/Makassar'));
        $this->artisan('absensi:alpha')->assertSuccessful();
        $this->assertDatabaseHas('presensi', [
            'pegawai_id' => $this->pegawai->id,
            'status'     => 'Alpha',
            'shift'      => 'Jumat',
        ]);
        $this->assertEquals(0.0, SkorKinerja::calculateLiveScore($this->pegawai->id, '2026-11-27')->nilai_kehadiran);

        // Admin menetapkan Shift Jumat lewat form Atur Jadwal (efektif hari ini) dan melakukan Koreksi Shift ke 'Jumat'
        $this->flushSession();
        $this->actingAs($this->superAdmin)->put(route('admin.pegawai.jadwal.update', $pegLegacy->id), [
            'jadwal_harian' => ['1' => 'Full Day', '2' => 'Pagi', '3' => 'Siang', '4' => 'Full Day', '5' => 'Jumat', '6' => '', '7' => ''],
            'tanggal_mulai' => '2026-11-27',
        ])->assertRedirect(route('admin.pegawai'));
        $this->assertEquals('Jumat', $pegLegacy->fresh()->jadwal_harian['5']);

        $this->actingAs($this->superAdmin)->patch(
            route('admin.monitoring-absensi.koreksi-shift', $presLegacy->id),
            ['shift' => 'Jumat']
        )->assertRedirect();

        Carbon::setTestNow();
    }
}
