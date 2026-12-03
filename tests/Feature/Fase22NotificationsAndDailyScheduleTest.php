<?php

namespace Tests\Feature;

use App\Models\LaporanKegiatan;
use App\Models\Pegawai;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Models\RiwayatJadwalPegawai;
use App\Models\User;
use App\Notifications\LaporanKegiatanDitolakNotification;
use App\Services\JadwalKerjaService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Fase22NotificationsAndDailyScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function validPngBase64(): string
    {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    }

    private function createSettings(): PengaturanKantor
    {
        return PengaturanKantor::create([
            'nama_skpd'                => 'Dinas Perdagangan & Perindustrian',
            'nama_instansi'            => 'Pemerintah Kota Gorontalo',
            'titik_koordinat'          => '0.5573330,123.0562500',
            'radius_absensi_meter'     => 50,
            'jam_masuk'                => '07:30:00',
            'batas_terlambat'          => '08:30:00',
            'batas_akhir_masuk'        => '11:00:00',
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
            'jam_masuk_jumat'          => '07:30:00',
            'batas_terlambat_jumat'    => '08:00:00',
            'jam_pulang_jumat'         => '11:30:00',
            'batas_akhir_pulang_jumat' => '13:00:00',
            'jam_mengaji_mulai'        => '08:00:00',
            'jam_mengaji_selesai'      => '10:00:00',
            'bobot_kehadiran'          => 60,
            'bobot_produktivitas'      => 25,
            'bobot_kualitas'           => 15,
            'ambang_sp1'               => 3,
            'ambang_sp2'               => 6,
            'ambang_sp3'               => 9,
        ]);
    }

    /**
     * Uji D.1 - D.5: Notifikasi penolakan laporan kegiatan, isolasi pemilik, tampilan alasan,
     * status baca/belum dibaca, pencegahan duplikat, dan pengajuan ulang laporan.
     */
    public function test_rejection_notification_flow_isolation_unread_count_and_resubmit(): void
    {
        Storage::fake('local');
        $this->createSettings();
        Carbon::setTestNow(Carbon::parse('2026-11-26 10:15:00', 'Asia/Makassar'));

        $kabid = User::create([
            'nama'     => 'Hendra Kabid',
            'username' => 'kabid.notif',
            'email'    => 'kabid.notif@disperindag.local',
            'password' => Hash::make('password123'),
            'peran'    => 'admin',
            'bidang'   => 'Perdagangan',
            'status'   => 'aktif',
        ]);

        $peg1 = Pegawai::create([
            'nip'     => '19980101',
            'nama'    => 'Siti Pemilik',
            'jabatan' => 'Analis Perdagangan',
            'bidang'  => 'Perdagangan',
            'status'  => 'Aktif',
        ]);
        $user1 = User::create([
            'pegawai_id' => $peg1->id,
            'nama'       => 'Siti Pemilik',
            'username'   => 'siti.notif',
            'email'      => 'siti.notif@disperindag.local',
            'password'   => Hash::make('password123'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
        ]);

        $peg2 = Pegawai::create([
            'nip'     => '19980102',
            'nama'    => 'Budi Lain',
            'jabatan' => 'Staf',
            'bidang'  => 'Perdagangan',
            'status'  => 'Aktif',
        ]);
        $user2 = User::create([
            'pegawai_id' => $peg2->id,
            'nama'       => 'Budi Lain',
            'username'   => 'budi.notif',
            'email'      => 'budi.notif@disperindag.local',
            'password'   => Hash::make('password123'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
        ]);

        Presensi::create([
            'pegawai_id' => $peg1->id,
            'tanggal'    => '2026-11-26',
            'jam_masuk'  => '07:45:00',
            'status'     => 'Hadir',
        ]);

        $this->actingAs($user1)->post(route('pegawai.kegiatan.store'), [
            'nama_kegiatan' => 'Pantau Stok Minyak Goreng',
            'deskripsi'     => 'Pengecekan awal stok pasar.',
            'tanggal'       => '2026-11-26',
            'foto'          => UploadedFile::fake()->image('keg.jpg'),
        ])->assertRedirect();

        $laporan = LaporanKegiatan::where('pegawai_id', $peg1->id)->firstOrFail();

        // 1. Tolak laporan oleh Kabid -> notifikasi terbentuk hanya untuk $user1
        $alasan1 = 'Foto lokasi belum menampilkan papan nama pasar dan rincian angka stok.';
        $this->flushSession();
        $this->actingAs($kabid)->post(route('admin.laporan-kegiatan.verifikasi', $laporan->id), [
            'status_verifikasi' => 'Ditolak',
            'catatan_kualitas'  => $alasan1,
        ])->assertRedirect();

        $this->assertEquals(1, $user1->unreadNotifications()->count());
        $this->assertEquals(0, $user2->unreadNotifications()->count());

        $notif = $user1->notifications()->firstOrFail();
        $this->assertEquals(LaporanKegiatanDitolakNotification::class, $notif->type);
        $this->assertEquals('Laporan Kegiatan Ditolak', $notif->data['judul']);
        $this->assertEquals('Pantau Stok Minyak Goreng', $notif->data['nama_kegiatan']);
        $this->assertEquals($alasan1, $notif->data['alasan_penolakan']);
        $this->assertEquals('Hendra Kabid', $notif->data['penolak_nama']);
        $this->assertEquals('Kepala Bidang Perdagangan', $notif->data['penolak_jabatan']);
        $this->assertNotEmpty($notif->data['tanggal_penolakan']);

        // 1b. Penolakan ulang dengan alasan sama pada status sudah Ditolak TIDAK membuat notifikasi ganda
        $this->actingAs($kabid)->post(route('admin.laporan-kegiatan.verifikasi', $laporan->id), [
            'status_verifikasi' => 'Ditolak',
            'catatan_kualitas'  => $alasan1,
        ])->assertRedirect();
        $this->assertEquals(1, $user1->notifications()->count());

        // 2 & 3. Pemilik melihat notifikasi (unread count = 1 + alasan tampil); pegawai lain tidak melihat & ditolak saat membuka URL baca
        $this->flushSession();
        $dashOwner = $this->actingAs($user1)->get(route('pegawai.dashboard'));
        $dashOwner->assertStatus(200);
        $dashOwner->assertSee('1 Belum Dibaca');
        $dashOwner->assertSee('Laporan Kegiatan Ditolak');
        $dashOwner->assertSee('Pantau Stok Minyak Goreng');
        $dashOwner->assertSee($alasan1);
        $dashOwner->assertSee('Hendra Kabid');

        $this->flushSession();
        $dashOther = $this->actingAs($user2)->get(route('pegawai.dashboard'));
        $dashOther->assertStatus(200);
        $dashOther->assertDontSee('Pantau Stok Minyak Goreng');
        $dashOther->assertDontSee($alasan1);
        $this->actingAs($user2)->get(route('pegawai.notifikasi.baca', $notif->id))->assertStatus(404);

        // 4. Pegawai pemilik membuka notifikasi -> read_at terisi, unread count jadi 0, redirect ke detail laporan
        $this->flushSession();
        $readRedirect = $this->actingAs($user1)->get(route('pegawai.notifikasi.baca', $notif->id));
        $readRedirect->assertRedirect(route('pegawai.kegiatan', [
            'detail' => $laporan->id,
            'month'  => '2026-11',
        ]));

        $notif->refresh();
        $this->assertNotNull($notif->read_at);
        $this->assertEquals(0, $user1->unreadNotifications()->count());

        $kegPage = $this->actingAs($user1)->get(route('pegawai.kegiatan', ['detail' => $laporan->id, 'month' => '2026-11']));
        $kegPage->assertStatus(200);
        $kegPage->assertSee($alasan1);
        $kegPage->assertDontSee('1 Belum Dibaca');
        $kegPage->assertDontSee('notifUnreadBadge');
        $kegPage->assertSee('Dibaca');

        // 5. Pegawai memperbaiki & mengirim ulang laporan
        $this->actingAs($user1)->put(route('pegawai.kegiatan.update', $laporan->id), [
            'nama_kegiatan' => 'Pantau Stok Minyak Goreng (Lengkap)',
            'deskripsi'     => 'Sudah dilengkapi data 12 kios beserta foto papan nama pasar.',
        ])->assertRedirect();

        $laporan->refresh();
        $this->assertEquals('Menunggu Review', $laporan->status_verifikasi);
        $this->assertEquals(1, $laporan->jumlah_revisi);

        // Jika ditolak lagi pada putaran ke-2 setelah direvisi, notifikasi baru harus terbentuk
        $this->flushSession();
        $this->actingAs($kabid)->post(route('admin.laporan-kegiatan.verifikasi', $laporan->id), [
            'status_verifikasi' => 'Ditolak',
            'catatan_kualitas'  => 'Tambahkan tanda tangan pengelola pasar.',
        ])->assertRedirect();

        $this->assertEquals(2, $user1->notifications()->count());
        $this->assertEquals(1, $user1->unreadNotifications()->count());

        Carbon::setTestNow();
    }

    /**
     * Uji D.6 - D.9: Pengaturan jadwal mingguan berbeda per hari (Sen-Rab Pagi, Kam Siang,
     * Jum WFH/Mengaji, Sab-Min Tidak Dijadwalkan), aturan jam berbeda per hari, Jumat WFH,
     * perubahan jadwal tidak mengubah presensi historis, & antarmuka halaman admin/pegawai.
     */
    public function test_daily_schedule_per_day_presensi_windows_friday_wfh_off_days_and_history(): void
    {
        Storage::fake('local');
        $this->createSettings();

        Carbon::setTestNow(Carbon::parse('2026-11-23 07:00:00', 'Asia/Makassar')); // Senin

        $admin = User::create([
            'nama'     => 'Admin Jadwal Harian',
            'username' => 'admin.harian',
            'email'    => 'admin.harian@disperindag.local',
            'password' => Hash::make('password123'),
            'peran'    => 'admin',
            'status'   => 'aktif',
        ]);

        $pegawai = Pegawai::create([
            'nip'        => '19990101',
            'nama'       => 'Dewi Jadwal Harian',
            'jabatan'    => 'Staf Layanan',
            'bidang'     => 'Perdagangan',
            'status'     => 'Aktif',
            'shift'      => 'Full Day',
            'hari_kerja' => [1, 2, 3, 4, 5],
        ]);
        $user = User::create([
            'pegawai_id' => $pegawai->id,
            'nama'       => 'Dewi Jadwal Harian',
            'username'   => 'dewi.harian',
            'email'      => 'dewi.harian@disperindag.local',
            'password'   => Hash::make('password123'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
        ]);

        // Admin menetapkan: Sen-Rab Pagi, Kam Siang, Jum Shift Jumat, Sab-Min Tidak Dijadwalkan mulai 2026-11-23
        $this->actingAs($admin)->put(route('admin.pegawai.jadwal.update', $pegawai->id), [
            'jadwal_harian' => [
                1 => 'Pagi',
                2 => 'Pagi',
                3 => 'Pagi',
                4 => 'Siang',
                5 => 'Jumat',
                6 => '',
                7 => '',
            ],
            'tanggal_mulai'    => '2026-11-23',
            'alasan_perubahan' => 'Pola jadwal campuran loket pagi, siang, dan Shift Jumat',
        ])->assertRedirect(route('admin.pegawai'));

        $pegawai->refresh();
        $this->assertEquals([1, 2, 3, 4, 5], $pegawai->hari_kerja);
        $this->assertEquals('Pagi', $pegawai->resolveScheduleForDate('2026-11-23')['shift']);
        $this->assertEquals('Siang', $pegawai->resolveScheduleForDate('2026-11-26')['shift']);
        $this->assertEquals('Jumat', $pegawai->resolveScheduleForDate('2026-11-27')['shift']);
        $this->assertFalse($pegawai->resolveScheduleForDate('2026-11-27')['is_friday_wfh']);
        $this->assertFalse($pegawai->resolveScheduleForDate('2026-11-28')['is_scheduled']);

        // Pastikan halaman antarmuka data-pegawai menampilkan matriks & riwayat perubahan jadwal
        $indexRes = $this->actingAs($admin)->get(route('admin.data-pegawai'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Atur Jadwal Mingguan');
        $indexRes->assertSee('Sen–Rab: Pagi');
        $indexRes->assertSee('Kam: Siang');

        // 6a. Hari Senin (2026-11-23) = Shift Pagi: masuk 08:05 tepat waktu; pulang 11:45 ditolak; pulang 12:05 diterima
        $this->flushSession();
        Carbon::setTestNow(Carbon::parse('2026-11-23 08:05:00', 'Asia/Makassar'));
        $this->actingAs($user)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'masuk',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $this->validPngBase64(),
        ])->assertStatus(200);

        $presSenin = Presensi::where('pegawai_id', $pegawai->id)->whereDate('tanggal', '2026-11-23')->firstOrFail();
        $this->assertEquals('Pagi', $presSenin->shift);
        $this->assertEquals('Hadir', $presSenin->status);

        Carbon::setTestNow(Carbon::parse('2026-11-23 11:45:00', 'Asia/Makassar'));
        $this->actingAs($user)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'pulang',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $this->validPngBase64(),
        ])->assertStatus(422);

        Carbon::setTestNow(Carbon::parse('2026-11-23 12:05:00', 'Asia/Makassar'));
        $this->actingAs($user)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'pulang',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $this->validPngBase64(),
        ])->assertStatus(200);

        // 6b. Hari Kamis (2026-11-26) = Shift Siang: pukul 08:05 terlalu awal (ditolak 422), pukul 12:05 berhasil, pulang 12:30 ditolak, 16:05 berhasil
        Carbon::setTestNow(Carbon::parse('2026-11-26 08:05:00', 'Asia/Makassar'));
        $this->actingAs($user)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'masuk',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $this->validPngBase64(),
        ])->assertStatus(422);

        Carbon::setTestNow(Carbon::parse('2026-11-26 12:05:00', 'Asia/Makassar'));
        $this->actingAs($user)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'masuk',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $this->validPngBase64(),
        ])->assertStatus(200);

        $presKamis = Presensi::where('pegawai_id', $pegawai->id)->whereDate('tanggal', '2026-11-26')->firstOrFail();
        $this->assertEquals('Siang', $presKamis->shift);
        $this->assertEquals('Hadir', $presKamis->status);

        Carbon::setTestNow(Carbon::parse('2026-11-26 12:30:00', 'Asia/Makassar'));
        $this->actingAs($user)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'pulang',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $this->validPngBase64(),
        ])->assertStatus(422);

        Carbon::setTestNow(Carbon::parse('2026-11-26 16:05:00', 'Asia/Makassar'));
        $this->actingAs($user)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'pulang',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $this->validPngBase64(),
        ])->assertStatus(200);

        // 8. Hari Jumat (2026-11-27) menggunakan Shift Jumat reguler (wajib presensi dalam radius)
        Carbon::setTestNow(Carbon::parse('2026-11-27 07:45:00', 'Asia/Makassar'));
        $this->actingAs($user)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'masuk',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $this->validPngBase64(),
        ])->assertStatus(200);

        $this->assertDatabaseHas('presensi', [
            'pegawai_id'      => $pegawai->id,
            'shift'           => 'Jumat',
            'jenis_kehadiran' => 'Reguler',
            'status'          => 'Hadir',
        ]);
        $this->artisan('absensi:alpha')->assertSuccessful();
        $this->assertEquals(0, Presensi::where('pegawai_id', $pegawai->id)->whereDate('tanggal', '2026-11-27')->where('status', 'Alpha')->count());

        // 7. Hari Sabtu (2026-11-28) Tidak Dijadwalkan -> absen ditolak (libur pegawai) & absensi:alpha tidak mencatat Alpha
        Carbon::setTestNow(Carbon::parse('2026-11-28 09:00:00', 'Asia/Makassar'));
        $this->actingAs($user)->postJson(route('pegawai.absensi.record'), [
            'type'      => 'masuk',
            'latitude'  => 0.5573330,
            'longitude' => 123.0562500,
            'photo'     => $this->validPngBase64(),
        ])->assertStatus(422);

        $this->artisan('absensi:alpha')->assertSuccessful();
        $this->assertEquals(0, Presensi::where('pegawai_id', $pegawai->id)->whereDate('tanggal', '2026-11-28')->where('status', 'Alpha')->count());

        // 9. Admin mengubah jadwal mulai 2026-12-07 menjadi Sen-Kam Full Day, Jum Shift Jumat -> riwayat mencatat jadwal sebelum & baru, presensi historis tetap Pagi/Siang!
        $this->flushSession();
        $this->actingAs($admin)->put(route('admin.pegawai.jadwal.update', $pegawai->id), [
            'jadwal_harian' => [
                1 => 'Full Day',
                2 => 'Full Day',
                3 => 'Full Day',
                4 => 'Full Day',
                5 => 'Jumat',
                6 => '',
                7 => '',
            ],
            'tanggal_mulai'    => '2026-12-07',
            'alasan_perubahan' => 'Rotasi Full Day bulan Desember',
        ])->assertRedirect(route('admin.pegawai'));

        $latestHistory = RiwayatJadwalPegawai::where('pegawai_id', $pegawai->id)->latest('id')->firstOrFail();
        $this->assertEquals($admin->id, $latestHistory->diubah_oleh);
        $this->assertEquals('Pagi', $latestHistory->jadwal_sebelumnya['1']);
        $this->assertEquals('Siang', $latestHistory->jadwal_sebelumnya['4']);
        $this->assertEquals('Full Day', $latestHistory->jadwal_harian['1']);
        $this->assertEquals('Full Day', $latestHistory->jadwal_harian['4']);

        $presSenin->refresh();
        $presKamis->refresh();
        $this->assertEquals('Pagi', $presSenin->shift);
        $this->assertEquals('Siang', $presKamis->shift);

        $this->assertEquals('Pagi', $pegawai->resolveScheduleForDate('2026-11-30')['shift']);
        $this->assertEquals('Full Day', $pegawai->resolveScheduleForDate('2026-12-07')['shift']);

        Carbon::setTestNow();
    }

    /**
     * Uji D.10: Penentuan Alpha otomatis membaca jadwal harian masing-masing pegawai
     * dan batas_akhir_masuk per shift hari tersebut.
     */
    public function test_alpha_automation_respects_daily_schedule_shift_windows_and_unscheduled_days(): void
    {
        $this->createSettings();

        // Kamis 2026-11-26 pukul 13:00 WITA: batas masuk Pagi (12:00) sudah lewat, batas masuk Siang (16:00) belum lewat!
        Carbon::setTestNow(Carbon::parse('2026-11-26 13:00:00', 'Asia/Makassar'));

        $pegPagiKamis = Pegawai::create([
            'nip'           => '19991001',
            'nama'          => 'Pegawai Kamis Pagi',
            'jabatan'       => 'Staf',
            'bidang'        => 'Perdagangan',
            'status'        => 'Aktif',
            'shift'         => 'Pagi',
            'hari_kerja'    => [1, 2, 3, 4, 5],
            'jadwal_harian' => ['1' => 'Full Day', '2' => 'Full Day', '3' => 'Full Day', '4' => 'Pagi', '5' => 'WFH', '6' => null, '7' => null],
        ]);
        JadwalKerjaService::assignDailySchedule($pegPagiKamis, $pegPagiKamis->jadwal_harian, '2026-11-26');

        $pegSiangKamis = Pegawai::create([
            'nip'           => '19991002',
            'nama'          => 'Pegawai Kamis Siang',
            'jabatan'       => 'Staf',
            'bidang'        => 'Perdagangan',
            'status'        => 'Aktif',
            'shift'         => 'Pagi',
            'hari_kerja'    => [1, 2, 3, 4, 5],
            'jadwal_harian' => ['1' => 'Pagi', '2' => 'Pagi', '3' => 'Pagi', '4' => 'Siang', '5' => 'WFH', '6' => null, '7' => null],
        ]);
        JadwalKerjaService::assignDailySchedule($pegSiangKamis, $pegSiangKamis->jadwal_harian, '2026-11-26');

        $pegLiburKamis = Pegawai::create([
            'nip'           => '19991003',
            'nama'          => 'Pegawai Libur Kamis',
            'jabatan'       => 'Staf',
            'bidang'        => 'Perdagangan',
            'status'        => 'Aktif',
            'shift'         => 'Full Day',
            'hari_kerja'    => [1, 2, 3, 5],
            'jadwal_harian' => ['1' => 'Full Day', '2' => 'Full Day', '3' => 'Full Day', '4' => null, '5' => 'WFH', '6' => null, '7' => null],
        ]);
        JadwalKerjaService::assignDailySchedule($pegLiburKamis, $pegLiburKamis->jadwal_harian, '2026-11-26');

        // Jalankan pukul 13:00 WITA
        $this->artisan('absensi:alpha')->assertSuccessful();

        $alphaPagi = Presensi::findByPegawaiAndDate($pegPagiKamis->id, '2026-11-26');
        $this->assertNotNull($alphaPagi);
        $this->assertEquals('Alpha', $alphaPagi->status);
        $this->assertEquals('Pagi', $alphaPagi->shift);

        $this->assertNull(Presensi::findByPegawaiAndDate($pegSiangKamis->id, '2026-11-26'));
        $this->assertNull(Presensi::findByPegawaiAndDate($pegLiburKamis->id, '2026-11-26'));

        // Majukan ke pukul 16:30 WITA (melewati batas masuk Shift Siang 16:00 WITA)
        Carbon::setTestNow(Carbon::parse('2026-11-26 16:30:00', 'Asia/Makassar'));
        $this->artisan('absensi:alpha')->assertSuccessful();

        $alphaSiang = Presensi::findByPegawaiAndDate($pegSiangKamis->id, '2026-11-26');
        $this->assertNotNull($alphaSiang);
        $this->assertEquals('Alpha', $alphaSiang->status);
        $this->assertEquals('Siang', $alphaSiang->shift);

        // Pegawai yang tidak dijadwalkan hari Kamis TETAP tidak pernah ditandai Alpha
        $this->assertNull(Presensi::findByPegawaiAndDate($pegLiburKamis->id, '2026-11-26'));

        Carbon::setTestNow();
    }
}
