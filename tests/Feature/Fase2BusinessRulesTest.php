<?php

namespace Tests\Feature;

use App\Exports\AbsensiExport;
use App\Exports\SpExport;
use App\Models\HariLibur;
use App\Models\LaporanKegiatan;
use App\Models\Pegawai;
use App\Models\PengajuanIzin;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Models\RiwayatResetSp;
use App\Models\SkorKinerja;
use App\Models\SuratPeringatan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Fase2BusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    private function validPngBase64(): string
    {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    }

    private function createSettings(): PengaturanKantor
    {
        return PengaturanKantor::create([
            'nama_skpd'               => 'Dinas Perdagangan & Perindustrian',
            'nama_instansi'           => 'Pemerintah Kota Gorontalo',
            'titik_koordinat'         => '0.5573330,123.0562500',
            'radius_absensi_meter'    => 50,
            'jam_masuk'               => '08:00:00',
            'batas_terlambat'         => '08:30:00',
            'batas_akhir_masuk'       => '12:00:00',
            'jam_pulang'              => '16:00:00',
            'batas_akhir_pulang'      => '18:00:00',
            'jam_pulang_jumat'        => '16:00:00',
            'jam_masuk_pagi'          => '08:00:00',
            'jam_pulang_pagi'         => '12:00:00',
            'batas_terlambat_pagi'    => '08:15:00',
            'batas_akhir_pulang_pagi' => '15:00:00',
            'jam_masuk_siang'         => '12:00:00',
            'jam_pulang_siang'        => '16:00:00',
            'batas_terlambat_siang'   => '12:15:00',
            'batas_akhir_pulang_siang'=> '18:00:00',
            'jam_mengaji_mulai'       => '08:00:00',
            'jam_mengaji_selesai'     => '10:00:00',
            'bobot_kehadiran'         => 60,
            'bobot_produktivitas'     => 25,
            'bobot_kualitas'          => 15,
            'ambang_sp1'              => 3,
            'ambang_sp2'              => 6,
            'ambang_sp3'              => 9,
        ]);
    }

    public function test_employee_schedule_history_and_pegawai_cannot_override_shift(): void
    {
        Storage::fake('local');
        $this->createSettings();

        $admin = User::create([
            'nama'     => 'Admin Jadwal',
            'username' => 'admin.jadwal',
            'email'    => 'admin.jadwal@disperindag.local',
            'password' => Hash::make('password123'),
            'peran'    => 'admin',
            'status'   => 'aktif',
        ]);

        $pegawai = Pegawai::create([
            'nip'        => '19940101',
            'nama'       => 'Siti Jadwal',
            'jabatan'    => 'Staf Layanan',
            'bidang'     => 'Perdagangan',
            'status'     => 'Aktif',
            'shift'      => 'Siang',
            'hari_kerja' => [1, 2, 3, 4, 5],
        ]);
        $user = User::create([
            'pegawai_id' => $pegawai->id,
            'nama'       => 'Siti Jadwal',
            'username'   => 'siti.jadwal',
            'email'      => 'siti.jadwal@disperindag.local',
            'password'   => Hash::make('password123'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
        ]);

        // Rekam absensi historis pada Kamis 2026-11-19 (Shift Siang)
        Carbon::setTestNow(Carbon::parse('2026-11-19 12:05:00', 'Asia/Makassar'));
        // Pegawai mencoba mengirim shift=Pagi dari client -> harus diabaikan sistem dan memakai Siang
        $res = $this->actingAs($user)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'masuk',
            'shift'     => 'Pagi',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $this->validPngBase64(),
        ]);
        $res->assertStatus(200);

        $presensiLama = Presensi::where('pegawai_id', $pegawai->id)->whereDate('tanggal', '2026-11-19')->firstOrFail();
        $this->assertEquals('Siang', $presensiLama->shift);

        // Admin mengubah jadwal pegawai berlaku mulai 2026-12-01 menjadi Pagi (Senin-Sabtu)
        $this->flushSession();
        $this->actingAs($admin)->put(route('admin.pegawai.jadwal.update', $pegawai->id), [
            'shift'            => 'Pagi',
            'hari_kerja'       => [1, 2, 3, 4, 5, 6],
            'tanggal_mulai'    => '2026-12-01',
            'alasan_perubahan' => 'Rotasi layanan pagi bulan Desember',
        ])->assertRedirect(route('admin.pegawai'));

        $this->assertDatabaseHas('riwayat_jadwal_pegawai', [
            'pegawai_id'       => $pegawai->id,
            'shift'            => 'Pagi',
            'diubah_oleh'      => $admin->id,
            'alasan_perubahan' => 'Rotasi layanan pagi bulan Desember',
        ]);

        // Absensi historis sebelum 2026-12-01 TIDAK boleh berubah
        $presensiLama->refresh();
        $this->assertEquals('Siang', $presensiLama->shift);
        $this->assertEquals('Pagi', $pegawai->resolveScheduleForDate('2026-12-01')['shift']);

        Carbon::setTestNow();
    }

    public function test_friday_enforces_regular_attendance_and_preserves_historical_wfh_records(): void
    {
        Storage::fake('local');
        $settings = $this->createSettings();
        $settings->update([
            'is_wfh_jumat'            => false,
            'jam_masuk_jumat'         => '07:30:00',
            'batas_terlambat_jumat'   => '08:00:00',
            'jam_pulang_jumat'        => '11:30:00',
            'batas_akhir_pulang_jumat'=> '13:00:00',
        ]);

        $pegJumat = Pegawai::create([
            'nip'        => '19950101',
            'nama'       => 'Pegawai Shift Jumat',
            'jabatan'    => 'Staf',
            'bidang'     => 'Perdagangan',
            'status'     => 'Aktif',
            'shift'      => 'Full Day',
            'hari_kerja' => [1, 2, 3, 4, 5],
            'jadwal_harian' => ['1' => 'Full Day', '2' => 'Full Day', '3' => 'Full Day', '4' => 'Full Day', '5' => 'Jumat', '6' => null, '7' => null],
        ]);
        $userJumat = User::create([
            'pegawai_id' => $pegJumat->id,
            'nama'       => 'Pegawai Shift Jumat',
            'username'   => 'peg.jumat',
            'email'      => 'jumat@disperindag.local',
            'password'   => Hash::make('password123'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
        ]);

        $pegHist = Pegawai::create([
            'nip'        => '19950102',
            'nama'       => 'Pegawai Historis WFH',
            'jabatan'    => 'Staf',
            'bidang'     => 'Perdagangan',
            'status'     => 'Aktif',
            'shift'      => 'Siang',
            'hari_kerja' => [1, 2, 3, 4, 5],
            'jadwal_harian' => ['1' => 'Siang', '2' => 'Siang', '3' => 'Siang', '4' => 'Siang', '5' => 'Jumat', '6' => null, '7' => null],
        ]);

        // Data historis lama WFH / Mengaji Jumat pada minggu sebelumnya tetap terbaca utuh
        Presensi::create([
            'pegawai_id'      => $pegHist->id,
            'tanggal'         => '2026-11-20',
            'jam_masuk'       => '08:15:00',
            'status_masuk'    => 'Tepat Waktu',
            'status'          => 'WFH',
            'shift'           => 'Siang',
            'jenis_kehadiran' => 'WFH',
        ]);

        // Hari Jumat 2026-11-27 pukul 07:50 WITA
        Carbon::setTestNow(Carbon::parse('2026-11-27 07:50:00', 'Asia/Makassar'));

        // Upaya kirim jenis_kehadiran='wfh' di luar radius tetap DITOLAK (tidak ada lagi bypass radius Jumat)
        $this->actingAs($userJumat)->postJson(route('pegawai.absensi.record'), [
            'type'            => 'masuk',
            'jenis_kehadiran' => 'wfh',
            'latitude'        => 0.5700000,
            'longitude'       => 123.0700000,
            'photo'           => $this->validPngBase64(),
        ])->assertStatus(422);

        // Di dalam radius tercatat Hadir + Reguler + shift Jumat
        $this->actingAs($userJumat)->postJson(route('pegawai.absensi.record'), [
            'type'            => 'masuk',
            'jenis_kehadiran' => 'wfh',
            'latitude'        => 0.5573330,
            'longitude'       => 123.0562500,
            'photo'           => $this->validPngBase64(),
        ])->assertStatus(200);

        $this->assertDatabaseHas('presensi', [
            'pegawai_id'      => $pegJumat->id,
            'status'          => 'Hadir',
            'shift'           => 'Jumat',
            'jenis_kehadiran' => 'Reguler',
        ]);

        // Setelah jam pulang Jumat (11:30) terlewati, pegawai terjadwal yg belum absen ditandai Alpha oleh absensi:alpha
        Carbon::setTestNow(Carbon::parse('2026-11-27 12:00:00', 'Asia/Makassar'));
        $this->artisan('absensi:alpha')->assertSuccessful();
        $alphaFriday = Presensi::findByPegawaiAndDate($pegHist->id, '2026-11-27');
        $this->assertNotNull($alphaFriday);
        $this->assertEquals('Alpha', $alphaFriday->status);
        $this->assertEquals('Jumat', $alphaFriday->shift);

        // Export mengenali H-SJ untuk Shift Jumat dan tetap mengenali WFH-SS historis; skor historis tetap 100
        $export = new AbsensiExport(new Request([
            'periode_absensi' => 'bulanan',
            'month_absensi'   => '2026-11',
        ]));
        $repJumat = $export->viewData['reports']->firstWhere('employee_name', 'Pegawai Shift Jumat');
        $repHist = $export->viewData['reports']->firstWhere('employee_name', 'Pegawai Historis WFH');
        $this->assertEquals('H-SJ', $repJumat->daily[27]);
        $this->assertEquals(1, $repJumat->sj);
        $this->assertEquals('WFH-SS', $repHist->daily[20]);
        $this->assertEquals(100.0, SkorKinerja::calculateLiveScore($pegJumat->id, '2026-11-27')->nilai_kehadiran);
        $this->assertEquals(100.0, SkorKinerja::calculateLiveScore($pegHist->id, '2026-11-20')->nilai_kehadiran);

        Carbon::setTestNow();
    }

    public function test_kegiatan_reject_preserves_record_allows_resubmit_and_permanent_delete_removes_own_files(): void
    {
        Storage::fake('local');
        $this->createSettings();

        $admin = User::create([
            'nama'     => 'Admin Kegiatan',
            'username' => 'admin.keg',
            'email'    => 'admin.keg@disperindag.local',
            'password' => Hash::make('password123'),
            'peran'    => 'admin',
            'status'   => 'aktif',
        ]);
        $pegawai = Pegawai::create([
            'nip'     => '19960101',
            'nama'    => 'Pegawai Kegiatan',
            'jabatan' => 'Staf',
            'bidang'  => 'Perdagangan',
            'status'  => 'Aktif',
        ]);
        $user = User::create([
            'pegawai_id' => $pegawai->id,
            'nama'       => 'Pegawai Kegiatan',
            'username'   => 'peg.keg',
            'email'      => 'peg.keg@disperindag.local',
            'password'   => Hash::make('password123'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-26 10:00:00', 'Asia/Makassar'));
        Presensi::create([
            'pegawai_id' => $pegawai->id,
            'tanggal'    => '2026-11-26',
            'jam_masuk'  => '07:55:00',
            'status'     => 'Hadir',
            'shift'      => 'Full Day',
        ]);

        $this->actingAs($user)->post(route('pegawai.kegiatan.store'), [
            'nama_kegiatan' => 'Survey Harga Beras',
            'deskripsi'     => 'Pemantauan harga beras medium di pasar sentral',
            'tanggal'       => '2026-11-26',
            'foto'          => UploadedFile::fake()->image('keg1.jpg'),
        ])->assertRedirect();

        $this->actingAs($user)->post(route('pegawai.kegiatan.store'), [
            'nama_kegiatan' => 'Laporan Kedua Untuk Hapus',
            'deskripsi'     => 'Laporan kedua yang akan diuji hapus permanen secara terpisah',
            'tanggal'       => '2026-11-26',
            'foto'          => UploadedFile::fake()->image('keg2.jpg'),
        ])->assertRedirect();

        $lap1 = LaporanKegiatan::where('nama_kegiatan', 'Survey Harga Beras')->firstOrFail();
        $lap2 = LaporanKegiatan::where('nama_kegiatan', 'Laporan Kedua Untuk Hapus')->firstOrFail();

        // Penolakan tanpa alasan gagal
        $this->flushSession();
        $this->actingAs($admin)->post(route('admin.laporan-kegiatan.verifikasi', $lap1->id), [
            'status_verifikasi' => 'Ditolak',
            'catatan_kualitas'  => '',
        ])->assertSessionHas('error');

        // Penolakan dengan alasan mempertahankan record sebagai 'Ditolak' (bukan dihapus!)
        $this->actingAs($admin)->post(route('admin.laporan-kegiatan.verifikasi', $lap1->id), [
            'status_verifikasi' => 'Ditolak',
            'catatan_kualitas'  => 'Lampirkan rincian harga per kios pasar.',
        ])->assertRedirect();

        $lap1->refresh();
        $this->assertEquals('Ditolak', $lap1->status_verifikasi);
        $this->assertEquals('Lampirkan rincian harga per kios pasar.', $lap1->catatan_kualitas);

        // Pegawai memperbaiki & mengajukan ulang laporan ditolak
        $this->flushSession();
        $this->actingAs($user)->put(route('pegawai.kegiatan.update', $lap1->id), [
            'nama_kegiatan' => 'Survey Harga Beras (Revisi)',
            'deskripsi'     => 'Rincian harga beras medium 12.500/kg di 5 kios Pasar Sentral.',
        ])->assertRedirect();

        $lap1->refresh();
        $this->assertEquals('Menunggu Review', $lap1->status_verifikasi);
        $this->assertEquals(1, $lap1->jumlah_revisi);

        // Hapus permanen lap2 hanya menghapus record & file lap2 tanpa mengganggu file lap1
        $foto1 = $lap1->foto;
        $foto2 = $lap2->foto;
        $this->flushSession();
        $this->actingAs($admin)->delete(route('admin.laporan-kegiatan.destroy', $lap2->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('laporan_kegiatan', ['id' => $lap2->id]);
        Storage::disk('local')->assertMissing($foto2);
        Storage::disk('local')->assertExists($foto1);

        Carbon::setTestNow();
    }

    public function test_ikp_tap_no_penalty_sp_manual_reset_and_holidays_and_reports(): void
    {
        $this->createSettings();

        $admin = User::create([
            'nama'     => 'Admin IKP SP',
            'username' => 'admin.ikpsp',
            'email'    => 'admin.ikpsp@disperindag.local',
            'password' => Hash::make('password123'),
            'peran'    => 'admin',
            'status'   => 'aktif',
        ]);
        $pegawai = Pegawai::create([
            'nip'        => '19970101',
            'nama'       => 'Pegawai Evaluasi',
            'jabatan'    => 'Staf',
            'bidang'     => 'Perdagangan',
            'status'     => 'Aktif',
            'shift'      => 'Full Day',
            'hari_kerja' => [1, 2, 3, 4, 5],
        ]);

        // 1. TAP tidak memotong poin IKP (-2 dihapus), hanya jadi indikator disiplin
        Presensi::create([
            'pegawai_id' => $pegawai->id,
            'tanggal'    => '2026-09-01',
            'jam_masuk'  => '07:50:00',
            'jam_pulang' => null,
            'status'     => 'Hadir',
        ]);
        $this->assertEquals(100.0, SkorKinerja::calculateLiveScore($pegawai->id, '2026-09')->nilai_kehadiran);

        // 2. Hari libur & Penolakan izin masa depan tidak menandai Alpha
        HariLibur::create(['tanggal' => '2026-11-17', 'nama_libur' => 'Libur Khusus Uji', 'sumber' => 'manual', 'is_aktif' => true]);
        Carbon::setTestNow(Carbon::parse('2026-11-17 15:00:00', 'Asia/Makassar'));
        $this->artisan('absensi:alpha')->assertSuccessful();
        $this->assertEquals(0, Presensi::where('pegawai_id', $pegawai->id)->whereDate('tanggal', '2026-11-17')->where('status', 'Alpha')->count());

        $izinFuture = PengajuanIzin::create([
            'pegawai_id'      => $pegawai->id,
            'jenis'           => 'Izin',
            'tanggal_mulai'   => '2026-11-25',
            'tanggal_selesai' => '2026-11-26',
            'alasan'          => 'Keperluan keluarga',
            'status'          => 'Menunggu Review',
        ]);
        $this->actingAs($admin)->post(route('admin.pengajuan.status', $izinFuture->id), [
            'status'        => 'Ditolak',
            'catatan_admin' => 'Ditolak karena jadwal padat.',
        ])->assertRedirect();
        $this->assertDatabaseMissing('presensi', ['pegawai_id' => $pegawai->id, 'status' => 'Alpha']);

        // 3. Reset SP oleh Admin mencatat alasan di audit log & melestarikan SP/catatan lama
        for ($d = 1; $d <= 3; $d++) {
            Presensi::create([
                'pegawai_id' => $pegawai->id,
                'tanggal'    => sprintf('2026-10-%02d', $d),
                'status'     => 'Alpha',
            ]);
        }
        $spOld = SuratPeringatan::syncDraftSpForPegawai($pegawai);
        $this->assertNotNull($spOld);

        // Reset tanpa alasan gagal validasi
        $this->actingAs($admin)
            ->post(route('admin.surat-peringatan.reset', $pegawai->id), ['alasan' => ''])
            ->assertSessionHasErrors('alasan');

        // Reset dengan alasan berhasil dan mempertahankan data historis
        $this->actingAs($admin)
            ->post(route('admin.surat-peringatan.reset', $pegawai->id), ['alasan' => 'Pembinaan semester selesai dilaksanakan'])
            ->assertRedirect();

        $pegawai->refresh();
        $this->assertEquals(2, $pegawai->siklus_sp_aktif);
        $this->assertDatabaseHas('surat_peringatan', ['id' => $spOld->id]);
        $this->assertDatabaseHas('catatan_alpha', ['pegawai_id' => $pegawai->id, 'status' => 'Direset']);
        $this->assertDatabaseHas('riwayat_reset_sp', [
            'pegawai_id' => $pegawai->id,
            'siklus_baru'=> 2,
            'alasan'     => 'Pembinaan semester selesai dilaksanakan',
        ]);
        $this->assertEquals('Aman', SuratPeringatan::getCycleSummary($pegawai)['tahap_peringatan']);

        // 4. Filter Pusat Laporan dinas_luar & SpExport rentang/bulanan berjalan akurat
        Presensi::create(['pegawai_id' => $pegawai->id, 'tanggal' => '2026-10-12', 'status' => 'Dinas Luar']);
        $laporanRes = $this->actingAs($admin)->get(route('admin.pusat-laporan', [
            'tab'             => 'absensi',
            'periode_absensi' => 'bulanan',
            'month_absensi'   => '2026-10',
            'status_absensi'  => 'dinas_luar',
        ]));
        $laporanRes->assertStatus(200);
        $this->assertCount(1, $laporanRes->viewData('attendanceReports'));

        $spExport = new SpExport(new Request([
            'periode_sp' => 'bulanan',
            'month_sp'   => $spOld->tanggal_terbit->format('Y-m'),
        ]));
        $this->assertCount(1, $spExport->collection());

        // 5. Validasi pengaturan sistem menolak bobot total != 100
        $this->actingAs($admin)->post(route('admin.pengaturan.update'), [
            'bobot_kehadiran'     => 50,
            'bobot_produktivitas' => 20,
            'bobot_kualitas'      => 10,
        ])->assertSessionHas('error');

        Carbon::setTestNow();
    }
}
