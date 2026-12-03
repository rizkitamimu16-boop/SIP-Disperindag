<?php

namespace Tests\Feature;

use App\Exports\AbsensiExport;
use App\Models\Pegawai;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Models\SuratPeringatan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PolaShiftAbsensiDanSpTest extends TestCase
{
    use RefreshDatabase;

    protected $adminUser;
    protected $pegawaiUser;
    protected $pegawai;
    protected $pengaturan;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->pengaturan = PengaturanKantor::create([
            'nama_skpd'            => 'Dinas Perdagangan dan Perindustrian Kota Gorontalo',
            'nama_instansi'        => 'Pemerintah Kota Gorontalo',
            'titik_koordinat'      => '0.5573330,123.0562500',
            'radius_absensi_meter' => 50,
            // Full Day
            'jam_masuk'            => '08:00:00',
            'jam_pulang'           => '16:00:00',
            'batas_terlambat'      => '08:30:00',
            'batas_akhir_masuk'    => '12:00:00',
            'jam_pulang_jumat'     => '09:00:00',
            'batas_akhir_pulang'   => '18:00:00',
            // Shift Pagi
            'jam_masuk_pagi'       => '08:00:00',
            'jam_pulang_pagi'      => '12:00:00',
            'batas_terlambat_pagi' => '08:15:00',
            // Shift Siang
            'jam_masuk_siang'      => '12:00:00',
            'jam_pulang_siang'     => '16:00:00',
            'batas_terlambat_siang'=> '12:15:00',
            'bobot_kehadiran'      => 60.00,
            'bobot_produktivitas'  => 25.00,
            'bobot_kualitas'       => 15.00,
        ]);

        $this->pegawai = Pegawai::create([
            'nip'     => '199001012026011001',
            'nama'    => 'Budi Pegawai Shift',
            'jabatan' => 'Analis Data',
            'bidang'  => 'Perdagangan',
            'status'  => 'Aktif',
        ]);

        $this->pegawaiUser = User::create([
            'nama'       => 'Budi Pegawai Shift',
            'username'   => 'budi.shift',
            'email'      => 'budi@disperindag.local',
            'password'   => bcrypt('password'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
            'pegawai_id' => $this->pegawai->id,
        ]);

        $this->adminUser = User::create([
            'nama'     => 'Administrator Utama',
            'username' => 'admin.shift',
            'email'    => 'admin@disperindag.local',
            'password' => bcrypt('password'),
            'peran'    => 'admin',
            'status'   => 'aktif',
        ]);
    }

    public function test_admin_can_update_three_shift_blocks_in_office_settings()
    {
        $response = $this->actingAs($this->adminUser)->post(route('admin.pengaturan.update'), [
            'nama_skpd'            => 'Dinas Perdagangan dan Perindustrian Kota Gorontalo',
            'nama_instansi'        => 'Pemerintah Kota Gorontalo',
            'titik_koordinat'      => '0.5573330,123.0562500',
            'radius_absensi_meter' => 60,
            // Full Day
            'jam_masuk'            => '08:00',
            'jam_pulang'           => '16:00',
            'batas_terlambat'      => '08:30',
            'batas_akhir_masuk'    => '12:00',
            'jam_pulang_jumat'     => '10:00',
            'batas_akhir_pulang'   => '18:00',
            // Shift Pagi
            'jam_masuk_pagi'          => '08:00',
            'jam_pulang_pagi'         => '12:00',
            'batas_terlambat_pagi'    => '08:15',
            'batas_akhir_pulang_pagi' => '15:00',
            // Shift Siang
            'jam_masuk_siang'         => '12:00',
            'jam_pulang_siang'        => '16:00',
            'batas_terlambat_siang'   => '12:15',
            'batas_akhir_pulang_siang'=> '18:00',
            'bobot_kehadiran'         => 60,
            'bobot_produktivitas'     => 25,
            'bobot_kualitas'          => 15,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('pengaturan_kantor', [
            'jam_masuk_pagi'          => '08:00',
            'jam_pulang_pagi'         => '12:00',
            'batas_terlambat_pagi'    => '08:15',
            'batas_akhir_pulang_pagi' => '15:00',
            'jam_masuk_siang'         => '12:00',
            'jam_pulang_siang'        => '16:00',
            'batas_terlambat_siang'   => '12:15',
            'batas_akhir_pulang_siang'=> '18:00',
        ]);
    }

    public function test_three_late_records_in_shift_pagi_or_siang_triggers_draft_sp()
    {
        // Simulasi 3 keterlambatan pada Shift Pagi
        Presensi::create([
            'pegawai_id'   => $this->pegawai->id,
            'tanggal'      => '2026-11-02', // Senin
            'jam_masuk'    => '08:25:00',
            'status'       => 'Terlambat',
            'status_masuk' => 'Terlambat',
            'shift'        => 'Pagi',
        ]);

        Presensi::create([
            'pegawai_id'   => $this->pegawai->id,
            'tanggal'      => '2026-11-03', // Selasa
            'jam_masuk'    => '08:30:00',
            'status'       => 'Terlambat',
            'status_masuk' => 'Terlambat',
            'shift'        => 'Pagi',
        ]);

        $p3 = Presensi::create([
            'pegawai_id'   => $this->pegawai->id,
            'tanggal'      => '2026-11-04', // Rabu
            'jam_masuk'    => '12:20:00',
            'status'       => 'Terlambat',
            'status_masuk' => 'Terlambat',
            'shift'        => 'Siang',
        ]);

        SuratPeringatan::syncDraftSpForPegawai($this->pegawai);

        $sp = SuratPeringatan::where('pegawai_id', $this->pegawai->id)->first();
        $this->assertNotNull($sp, 'SP harus otomatis dibuat setelah 3x terlambat pada shift pagi/siang');
        $this->assertEquals('SP-1', $sp->tingkat_sp);
        $this->assertEquals(3, $sp->jumlah_terlambat);
        $this->assertStringContainsString('Shift Pagi/Siang', $sp->alasan);
    }

    public function test_admin_can_koreksi_shift_in_monitoring_absensi()
    {
        $presensi = Presensi::create([
            'pegawai_id'   => $this->pegawai->id,
            'tanggal'      => '2026-11-05',
            'jam_masuk'    => '08:10:00',
            'status'       => 'Hadir',
            'status_masuk' => 'Tepat Waktu',
            'shift'        => 'Full Day',
        ]);

        $response = $this->actingAs($this->adminUser)->patch(
            route('admin.monitoring-absensi.koreksi-shift', $presensi->id),
            ['shift' => 'Pagi']
        );

        $response->assertRedirect();
        $presensi->refresh();
        $this->assertEquals('Pagi', $presensi->shift);
    }

    public function test_absensi_export_includes_shift_codes_and_summary_totals()
    {
        // 1. Presensi Full Day
        Presensi::create([
            'pegawai_id'   => $this->pegawai->id,
            'tanggal'      => '2026-11-02',
            'jam_masuk'    => '07:55:00',
            'jam_pulang'   => '16:05:00',
            'status'       => 'Hadir',
            'status_masuk' => 'Tepat Waktu',
            'shift'        => 'Full Day',
        ]);

        // 2. Presensi Shift Pagi
        Presensi::create([
            'pegawai_id'   => $this->pegawai->id,
            'tanggal'      => '2026-11-03',
            'jam_masuk'    => '08:00:00',
            'jam_pulang'   => '12:05:00',
            'status'       => 'Hadir',
            'status_masuk' => 'Tepat Waktu',
            'shift'        => 'Pagi',
        ]);

        // 3. Presensi Shift Siang (Terlambat)
        Presensi::create([
            'pegawai_id'   => $this->pegawai->id,
            'tanggal'      => '2026-11-04',
            'jam_masuk'    => '12:20:00',
            'jam_pulang'   => '16:10:00',
            'status'       => 'Terlambat',
            'status_masuk' => 'Terlambat',
            'shift'        => 'Siang',
        ]);

        $request = new Request([
            'periode_absensi' => 'bulanan',
            'month_absensi'   => '2026-11',
        ]);

        $export = new AbsensiExport($request);
        $reports = $export->viewData['reports'];
        $pegawaiReport = $reports->firstWhere('employee_name', 'Budi Pegawai Shift');

        $this->assertNotNull($pegawaiReport);
        // Cek kode harian pada tanggal 2, 3, dan 4
        $this->assertEquals('H-FD', $pegawaiReport->daily[2]);
        $this->assertEquals('H-SP', $pegawaiReport->daily[3]);
        $this->assertEquals('TL-SS', $pegawaiReport->daily[4]);

        // Cek Rekapitulasi Shift di kolom kanan
        $this->assertEquals(1, $pegawaiReport->fd);
        $this->assertEquals(1, $pegawaiReport->sp);
        $this->assertEquals(1, $pegawaiReport->ss);
        $this->assertEquals(3, $pegawaiReport->total_h);
    }

    public function test_pegawai_cannot_absen_pulang_if_past_batas_akhir_pulang_shift()
    {
        $validPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
        $this->pegawai->update(['shift' => 'Pagi']);

        Carbon::setTestNow(Carbon::parse('2026-11-26 08:05:00', 'Asia/Makassar'));

        // Absen masuk Shift Pagi sesuai jadwal yang ditetapkan Admin/Kabid
        $resMasuk = $this->actingAs($this->pegawaiUser)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'masuk',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $validPng,
        ]);
        $resMasuk->assertStatus(200);
        // Waktu berganti melewati batas akhir pulang pagi (15:00:00 WITA)
        Carbon::setTestNow(Carbon::parse('2026-11-26 15:30:00', 'Asia/Makassar'));

        $response = $this->actingAs($this->pegawaiUser)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'pulang',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $validPng,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
        $this->assertStringContainsString('Batas waktu absen pulang telah lewat', $response->json('message'));

        Carbon::setTestNow(); // reset
    }

    public function test_absent_employee_auto_records_alpha_and_generates_sp_draft_on_sync()
    {
        // Set tanggal ke hari Jumat jam 13:00 WITA (sudah lewat jam 12:00)
        Carbon::setTestNow(Carbon::parse('2026-11-20 13:00:00', 'Asia/Makassar'));

        // Pegawai dibuat pada awal bulan (2026-11-01)
        \Illuminate\Support\Facades\DB::table('pegawai')->where('id', $this->pegawai->id)->update([
            'created_at' => '2026-11-01 00:00:00',
            'updated_at' => '2026-11-01 00:00:00',
        ]);
        $this->pegawai->refresh();

        // Simulasikan pemanggilan syncAllDrafts() (seperti saat Admin membuka menu SP)
        SuratPeringatan::syncAllDrafts();

        // Verifikasi bahwa hari-hari kerja yang terlewat otomatis dicatat sebagai Alpha
        $alphaCount = Presensi::where('pegawai_id', $this->pegawai->id)
            ->where('status', 'Alpha')
            ->count();

        $this->assertGreaterThanOrEqual(3, $alphaCount, 'Pegawai yang tidak absen harus memiliki minimal 3 rekaman Alpha di DB');

        // Verifikasi draf SP otomatis terbit untuk pegawai ini
        $sp = SuratPeringatan::where('pegawai_id', $this->pegawai->id)->first();
        $this->assertNotNull($sp, 'Draf Surat Peringatan harus otomatis dibuat untuk pegawai yang terakumulasi Alpha');
        $this->assertEmpty($sp->nomor_surat, 'Status awal SP adalah draf (nomor surat kosong)');
        $this->assertStringContainsString('Alpha', $sp->alasan);

        Carbon::setTestNow(); // reset
    }

    public function test_full_day_late_clockin_past_batas_akhir_masuk_is_marked_as_alpha()
    {
        // Set waktu lewat jam 12:00 (misal 12:30:00 WITA pada hari Kamis)
        Carbon::setTestNow(Carbon::parse('2026-11-19 12:30:00', 'Asia/Makassar'));

        $response = $this->actingAs($this->pegawaiUser)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'masuk',
            'shift'     => 'Full Day',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => 'data:image/jpeg;base64,' . base64_encode('fake-image-content'),
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
        $this->assertStringContainsString('dicatat Alpha', $response->json('message'));

        // Cek bahwa rekaman di database tercatat berstatus Alpha
        $presensi = Presensi::where('pegawai_id', $this->pegawai->id)
            ->whereDate('tanggal', '2026-11-19')
            ->first();
        $this->assertNotNull($presensi, 'Rekaman presensi Alpha harus tersimpan di database');
        $this->assertEquals('Alpha', $presensi->status);
        $this->assertNull($presensi->status_masuk);

        Carbon::setTestNow(); // reset
    }
}
