<?php

namespace Tests\Feature;

use App\Exports\AbsensiExport;
use App\Exports\KegiatanExport;
use App\Exports\KinerjaExport;
use App\Exports\SpExport;
use App\Models\LaporanKegiatan;
use App\Models\Pegawai;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Models\SkorKinerja;
use App\Models\SuratPeringatan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class GlobalExportStandardTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private User $adminGlobal;
    private User $kabidPerdagangan;
    private User $kabidSekretariat;
    private Pegawai $pegawaiUtama;
    private User $pegawaiUser;
    private Pegawai $pegawaiLain;
    private User $pegawaiLainUser;

    /** @var array<int, Pegawai> */
    private array $bulkPegawai = [];

    protected function setUp(): void
    {
        parent::setUp();

        PengaturanKantor::create([
            'nama_skpd'            => 'Dinas Perdagangan dan Perindustrian Kota Gorontalo',
            'nama_instansi'        => 'Pemerintah Kota Gorontalo',
            'titik_koordinat'      => '0.5573330,123.0562500',
            'radius_absensi_meter' => 50,
            'jam_masuk'            => '07:30:00',
            'batas_terlambat'      => '08:30:00',
            'batas_akhir_masuk'    => '09:00:00',
            'jam_pulang'           => '16:00:00',
            'batas_akhir_pulang'   => '18:00:00',
            'jam_pulang_jumat'     => '16:00:00',
            'bobot_kehadiran'      => 60.00,
            'bobot_produktivitas'  => 25.00,
            'bobot_kualitas'       => 15.00,
        ]);

        $this->superAdmin = User::create([
            'nama'     => 'Super Admin',
            'username' => 'admin',
            'email'    => 'admin@disperindag.local',
            'password' => bcrypt('password'),
            'peran'    => 'admin',
            'status'   => 'aktif',
        ]);

        $this->adminGlobal = User::create([
            'nama'     => 'Admin Kepegawaian',
            'username' => 'nita.admin',
            'email'    => 'nita@disperindag.local',
            'password' => bcrypt('password'),
            'peran'    => 'admin',
            'bidang'   => null,
            'status'   => 'aktif',
        ]);

        $this->kabidPerdagangan = User::create([
            'nama'     => 'Kabid Perdagangan',
            'username' => 'kabid.dagang',
            'email'    => 'kabid.dagang@disperindag.local',
            'password' => bcrypt('password'),
            'peran'    => 'admin',
            'bidang'   => 'Perdagangan',
            'status'   => 'aktif',
        ]);

        $this->kabidSekretariat = User::create([
            'nama'     => 'Kabid Sekretariat',
            'username' => 'kabid.sekre',
            'email'    => 'kabid.sekre@disperindag.local',
            'password' => bcrypt('password'),
            'peran'    => 'admin',
            'bidang'   => 'Sekretariat',
            'status'   => 'aktif',
        ]);

        // 55 pegawai untuk menguji per_page 10, 25, 50, all, serta halaman ke-2
        $bidangs = ['Perdagangan', 'Sekretariat', 'Perindustrian', 'Perlindungan Konsumen'];
        for ($i = 1; $i <= 55; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $bidang = $bidangs[($i - 1) % 4];
            $p = Pegawai::create([
                'nip'        => '1990010120260110' . $num,
                'nama'       => "Pegawai Uji {$num}",
                'jabatan'    => 'Staf Pelaksana',
                'bidang'     => $bidang,
                'status'     => 'Aktif',
                'shift'      => 'Full Day',
                'hari_kerja' => [1, 2, 3, 4, 5],
            ]);
            $this->bulkPegawai[$i] = $p;
        }

        $this->pegawaiUtama = $this->bulkPegawai[1]; // Perdagangan
        $this->pegawaiUser = User::create([
            'nama'       => $this->pegawaiUtama->nama,
            'username'   => 'pegawai.01',
            'email'      => 'pegawai01@disperindag.local',
            'password'   => bcrypt('password'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
            'pegawai_id' => $this->pegawaiUtama->id,
        ]);

        $this->pegawaiLain = $this->bulkPegawai[2]; // Sekretariat
        $this->pegawaiLainUser = User::create([
            'nama'       => $this->pegawaiLain->nama,
            'username'   => 'pegawai.02',
            'email'      => 'pegawai02@disperindag.local',
            'password'   => bcrypt('password'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
            'pegawai_id' => $this->pegawaiLain->id,
        ]);
    }

    private function loadSpreadsheet($response)
    {
        if ($response->baseResponse instanceof BinaryFileResponse) {
            return IOFactory::load($response->baseResponse->getFile()->getPathname());
        }
        $tmp = tempnam(sys_get_temp_dir(), 'gexp_') . '.xlsx';
        file_put_contents($tmp, $response->getContent());
        $book = IOFactory::load($tmp);
        @unlink($tmp);
        return $book;
    }

    private function extractPdfText(string $bin): string
    {
        $text = $bin;
        if (preg_match_all('/\/Length\s+(\d+)\s*>>\s*stream[\r\n]+/s', $bin, $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[1] as $idx => $match) {
                $len = (int) $match[0];
                $start = $matches[0][$idx][1] + strlen($matches[0][$idx][0]);
                $dec = @gzuncompress(substr($bin, $start, $len));
                if ($dec) {
                    $text .= ' ' . $dec;
                }
            }
        }
        return $text;
    }

    public function test_pusat_laporan_absensi_what_you_see_is_what_you_export_across_filters_sort_per_page_and_page(): void
    {
        $month = '2026-11';
        foreach ($this->bulkPegawai as $i => $p) {
            Presensi::create([
                'pegawai_id' => $p->id,
                'tanggal'    => '2026-11-16',
                'jam_masuk'  => '07:20:00',
                'jam_pulang' => '16:10:00',
                'status'     => $i % 5 === 0 ? 'Terlambat' : 'Hadir',
                'shift'      => 'Full Day',
            ]);
        }

        // 1. Test per_page = 10, 25, 50, all
        foreach ([10 => 10, 25 => 25, 50 => 50, 'all' => 55] as $pp => $expected) {
            $export = new AbsensiExport(Request::create('/export', 'GET', [
                'tab'              => 'absensi',
                'periode_absensi'  => 'bulanan',
                'month_absensi'    => $month,
                'per_page_absensi' => (string) $pp,
            ]));
            $this->assertCount($expected, $export->viewData['reports'], "Absensi per_page={$pp}");
        }

        // 2. Halaman ke-2 (per_page=10, page_absensi=2, sort DESC): layar === Excel === PDF
        $params = [
            'tab'              => 'absensi',
            'periode_absensi'  => 'bulanan',
            'month_absensi'    => $month,
            'per_page_absensi' => '10',
            'page_absensi'     => '2',
            'sort_absensi'     => 'employee_name',
            'dir_absensi'      => 'desc',
        ];
        $webRes = $this->actingAs($this->adminGlobal)->get(route('admin.pusat-laporan', $params));
        $webRes->assertOk();
        $webNames = collect($webRes->viewData('attendanceReports')->items())->pluck('employee_name')->all();
        $this->assertCount(10, $webNames);
        // 55..46 page 1, so page 2 DESC must be 45..36
        $this->assertSame('Pegawai Uji 45', $webNames[0]);
        $this->assertSame('Pegawai Uji 36', $webNames[9]);

        $excelRes = $this->actingAs($this->adminGlobal)->get(route('admin.pusat-laporan.export', array_merge($params, ['format' => 'excel'])));
        $excelRes->assertOk();
        $sheet = $this->loadSpreadsheet($excelRes)->getActiveSheet();
        $excelNames = [];
        for ($r = 7; $r <= 16; $r++) {
            $excelNames[] = (string) $sheet->getCell("B{$r}")->getValue();
        }
        $this->assertSame($webNames, $excelNames);

        $pdfRes = $this->actingAs($this->adminGlobal)->get(route('admin.pusat-laporan.export', array_merge($params, ['format' => 'pdf'])));
        $pdfRes->assertOk();
        $pdfText = $this->extractPdfText($pdfRes->getContent());
        $this->assertStringContainsString('Pegawai Uji 45', $pdfText);
        $this->assertStringContainsString('Pegawai Uji 36', $pdfText);
        $this->assertStringNotContainsString('Pegawai Uji 55', $pdfText);

        // 3. Kombinasi filter (bidang + status + search)
        $comboParams = [
            'tab'              => 'absensi',
            'periode_absensi'  => 'bulanan',
            'month_absensi'    => $month,
            'bidang_absensi'   => 'Perdagangan',
            'status_absensi'   => 'terlambat',
            'search_absensi'   => 'Pegawai Uji',
            'per_page_absensi' => 'all',
        ];
        $comboExport = new AbsensiExport(Request::create('/export', 'GET', $comboParams));
        $comboRows = $comboExport->viewData['reports'];
        $this->assertGreaterThan(0, $comboRows->count());
        foreach ($comboRows as $row) {
            $this->assertSame('Perdagangan', $row->department);
            $this->assertGreaterThan(0, $row->tl);
        }
    }

    public function test_pusat_laporan_kinerja_what_you_see_is_what_you_export_across_filters_sort_per_page_and_page(): void
    {
        $month = '2026-11';
        foreach ($this->bulkPegawai as $i => $p) {
            $score = 60 + ($i % 40);
            $kat = $score >= 90 ? 'Sangat Baik' : ($score >= 80 ? 'Baik' : ($score >= 70 ? 'Cukup' : 'Kurang'));
            SkorKinerja::create([
                'pegawai_id'          => $p->id,
                'periode'             => $month,
                'nilai_kehadiran'     => $score,
                'nilai_produktivitas' => $score,
                'nilai_kualitas'      => $score,
                'bobot_kehadiran'     => 60,
                'bobot_produktivitas' => 25,
                'bobot_kualitas'      => 15,
                'nilai_akhir'         => $score,
                'kategori'            => $kat,
                'status'              => 'Final',
            ]);
        }

        foreach ([10 => 10, 25 => 25, 50 => 50, 'all' => 55] as $pp => $expected) {
            $rows = (new KinerjaExport(Request::create('/export', 'GET', [
                'tab'              => 'kinerja',
                'periode_kinerja'  => 'bulanan',
                'month_kinerja'    => $month,
                'per_page_kinerja' => (string) $pp,
            ])))->collection();
            $this->assertCount($expected, $rows, "Kinerja per_page={$pp}");
        }

        // Page 2 sorted by ikp_score DESC -> screen === Excel === PDF
        $params = [
            'tab'              => 'kinerja',
            'periode_kinerja'  => 'bulanan',
            'month_kinerja'    => $month,
            'per_page_kinerja' => '10',
            'page_kinerja'     => '2',
            'sort_kinerja'     => 'ikp_score',
            'dir_kinerja'      => 'desc',
        ];
        $webRes = $this->actingAs($this->superAdmin)->get(route('admin.pusat-laporan', $params));
        $webRes->assertOk();
        $webNames = collect($webRes->viewData('performanceReports')->items())->pluck('employee_name')->all();
        $this->assertCount(10, $webNames);

        $excelRes = $this->actingAs($this->superAdmin)->get(route('admin.pusat-laporan.export', array_merge($params, ['format' => 'excel'])));
        $excelRes->assertOk();
        $sheet = $this->loadSpreadsheet($excelRes)->getActiveSheet();
        $excelNames = [];
        for ($r = 2; $r <= 11; $r++) {
            $excelNames[] = (string) $sheet->getCell("A{$r}")->getValue();
        }
        $this->assertSame($webNames, $excelNames);

        $pdfRes = $this->actingAs($this->superAdmin)->get(route('admin.pusat-laporan.export', array_merge($params, ['format' => 'pdf'])));
        $pdfRes->assertOk();
        $pdfText = $this->extractPdfText($pdfRes->getContent());
        foreach ($webNames as $name) {
            $this->assertStringContainsString($name, $pdfText);
        }

        // Kombinasi filter bidang + kategori + search
        $combo = (new KinerjaExport(Request::create('/export', 'GET', [
            'tab'              => 'kinerja',
            'periode_kinerja'  => 'bulanan',
            'month_kinerja'    => $month,
            'bidang_kinerja'   => 'Sekretariat',
            'kategori_kinerja' => 'sangat_baik',
            'search_kinerja'   => 'Pegawai Uji',
            'per_page_kinerja' => 'all',
        ])))->collection();
        $this->assertGreaterThan(0, $combo->count());
        foreach ($combo as $r) {
            $this->assertSame('Sekretariat', $r->department);
            $this->assertSame('Sangat Baik', $r->predikat);
        }
    }

    public function test_pusat_laporan_kegiatan_what_you_see_is_what_you_export_across_filters_sort_per_page_and_page(): void
    {
        $month = '2026-11';
        for ($i = 1; $i <= 55; $i++) {
            $p = $this->bulkPegawai[$i];
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            LaporanKegiatan::create([
                'pegawai_id'        => $p->id,
                'tanggal'           => '2026-11-' . str_pad((string) (1 + ($i % 25)), 2, '0', STR_PAD_LEFT),
                'waktu_kirim'       => '15:00:00',
                'nama_kegiatan'     => "Aktivitas Terukur {$num}",
                'deskripsi'         => "Deskripsi aktivitas terukur {$num}.",
                'status_verifikasi' => $i % 3 === 0 ? 'Ditolak' : ($i % 2 === 0 ? 'Menunggu Review' : 'Disetujui'),
            ]);
        }

        foreach ([10 => 10, 25 => 25, 50 => 50, 'all' => 55] as $pp => $expected) {
            $rows = (new KegiatanExport(Request::create('/export', 'GET', [
                'tab'               => 'kegiatan',
                'periode_kegiatan'  => 'bulanan',
                'month_kegiatan'    => $month,
                'per_page_kegiatan' => (string) $pp,
            ])))->collection();
            $this->assertCount($expected, $rows, "Kegiatan per_page={$pp}");
        }

        // Page 2 sorted by activity_name ASC -> web === Excel === PDF (grouped)
        $params = [
            'tab'               => 'kegiatan',
            'periode_kegiatan'  => 'bulanan',
            'month_kegiatan'    => $month,
            'per_page_kegiatan' => '10',
            'page_kegiatan'     => '2',
            'sort_kegiatan'     => 'activity_name',
            'dir_kegiatan'      => 'asc',
        ];
        $webRes = $this->actingAs($this->superAdmin)->get(route('admin.pusat-laporan', $params));
        $webRes->assertOk();
        $webTitles = collect($webRes->viewData('activityReports')->items())->pluck('activity_name')->all();
        $this->assertCount(10, $webTitles);
        $this->assertSame('Aktivitas Terukur 11', $webTitles[0]);
        $this->assertSame('Aktivitas Terukur 20', $webTitles[9]);

        $excelRes = $this->actingAs($this->superAdmin)->get(route('admin.pusat-laporan.export', array_merge($params, ['format' => 'excel'])));
        $excelRes->assertOk();
        $sheet = $this->loadSpreadsheet($excelRes)->getActiveSheet();
        $excelTitles = [];
        for ($r = 2; $r <= 11; $r++) {
            $excelTitles[] = (string) $sheet->getCell("C{$r}")->getValue();
        }
        $this->assertSame($webTitles, $excelTitles);

        $pdfRes = $this->actingAs($this->superAdmin)->get(route('admin.pusat-laporan.export', array_merge($params, ['format' => 'pdf'])));
        $pdfRes->assertOk();
        $pdfText = $this->extractPdfText($pdfRes->getContent());
        foreach ($webTitles as $title) {
            $this->assertStringContainsString($title, $pdfText);
        }
        $this->assertStringNotContainsString('Aktivitas Terukur 01', $pdfText);
        $this->assertStringNotContainsString('Aktivitas Terukur 21', $pdfText);
    }

    public function test_pusat_laporan_sp_what_you_see_is_what_you_export_across_filters_sort_per_page_and_page(): void
    {
        for ($i = 1; $i <= 55; $i++) {
            $p = $this->bulkPegawai[$i];
            $num = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            SuratPeringatan::create([
                'pegawai_id'     => $p->id,
                'siklus_sp'      => 1,
                'tingkat_sp'     => 'SP-1',
                'jumlah_alpha'   => 3,
                'nomor_surat'    => "800/{$num}/DISPERINDAG/2026",
                'tanggal_terbit' => '2026-11-' . str_pad((string) (1 + ($i % 25)), 2, '0', STR_PAD_LEFT),
                'status'         => 'Aktif',
            ]);
        }

        foreach ([10 => 10, 25 => 25, 50 => 50, 'all' => 55] as $pp => $expected) {
            $rows = (new SpExport(Request::create('/export', 'GET', [
                'tab'         => 'sp',
                'periode_sp'  => 'tahunan',
                'year_sp'     => '2026',
                'per_page_sp' => (string) $pp,
            ])))->collection();
            $this->assertCount($expected, $rows, "SP per_page={$pp}");
        }

        // Page 2 sorted by letter_number ASC -> web === Excel === PDF
        $params = [
            'tab'         => 'sp',
            'periode_sp'  => 'tahunan',
            'year_sp'     => '2026',
            'per_page_sp' => '10',
            'page_sp'     => '2',
            'sort_sp'     => 'letter_number',
            'dir_sp'      => 'asc',
        ];
        $webRes = $this->actingAs($this->superAdmin)->get(route('admin.pusat-laporan', $params));
        $webRes->assertOk();
        $webNums = collect($webRes->viewData('spReports')->items())->pluck('letter_number')->all();
        $this->assertCount(10, $webNums);
        $this->assertSame('800/011/DISPERINDAG/2026', $webNums[0]);
        $this->assertSame('800/020/DISPERINDAG/2026', $webNums[9]);

        $excelRes = $this->actingAs($this->superAdmin)->get(route('admin.pusat-laporan.export', array_merge($params, ['format' => 'excel'])));
        $excelRes->assertOk();
        $sheet = $this->loadSpreadsheet($excelRes)->getActiveSheet();
        $excelNums = [];
        for ($r = 2; $r <= 11; $r++) {
            $excelNums[] = (string) $sheet->getCell("E{$r}")->getValue();
        }
        $this->assertSame($webNums, $excelNums);

        $pdfRes = $this->actingAs($this->superAdmin)->get(route('admin.pusat-laporan.export', array_merge($params, ['format' => 'pdf'])));
        $pdfRes->assertOk();
        $pdfText = $this->extractPdfText($pdfRes->getContent());
        $this->assertStringContainsString('800/011/DISPERINDAG/2026', $pdfText);
        $this->assertStringContainsString('800/020/DISPERINDAG/2026', $pdfText);
        $this->assertStringNotContainsString('800/001/DISPERINDAG/2026', $pdfText);
    }

    public function test_pegawai_absensi_and_kegiatan_exports_match_filters_sort_per_page_and_active_page(): void
    {
        // Buat 28 record presensi & kegiatan di 2026-10 untuk pegawaiUtama
        for ($d = 1; $d <= 28; $d++) {
            $date = '2026-10-' . str_pad((string) $d, 2, '0', STR_PAD_LEFT);
            Presensi::create([
                'pegawai_id'    => $this->pegawaiUtama->id,
                'tanggal'       => $date,
                'jam_masuk'     => $d % 4 === 0 ? '08:40:00' : '07:20:00',
                'status_masuk'  => $d % 4 === 0 ? 'Terlambat' : 'Tepat Waktu',
                'jam_pulang'    => '16:10:00',
                'status_pulang' => 'Tepat Waktu',
                'status'        => $d % 4 === 0 ? 'Terlambat' : 'Hadir',
            ]);
            LaporanKegiatan::create([
                'pegawai_id'          => $this->pegawaiUtama->id,
                'tanggal'             => $date,
                'waktu_kirim'         => '15:00:00',
                'nama_kegiatan'       => 'Tugas Pribadi ' . str_pad((string) $d, 2, '0', STR_PAD_LEFT),
                'deskripsi'           => 'Deskripsi tugas pribadi ' . str_pad((string) $d, 2, '0', STR_PAD_LEFT),
                'nilai_produktivitas' => 85,
                'status_verifikasi'   => $d % 3 === 0 ? 'Ditolak' : 'Disetujui',
            ]);
        }

        // Data milik pegawai lain tidak boleh bocor ke export pegawaiUtama
        Presensi::create([
            'pegawai_id' => $this->pegawaiLain->id,
            'tanggal'    => '2026-10-15',
            'jam_masuk'  => '07:15:00',
            'status'     => 'Hadir',
        ]);
        LaporanKegiatan::create([
            'pegawai_id'        => $this->pegawaiLain->id,
            'tanggal'           => '2026-10-15',
            'nama_kegiatan'     => 'RAHASIA PEGAWAI LAIN',
            'deskripsi'         => 'Tidak boleh muncul.',
            'status_verifikasi' => 'Disetujui',
        ]);

        // 1. Pegawai Absensi: per_page=10, page=2, sort=tanggal, dir=asc -> hari 11..20 Oktober 2026
        $absParams = [
            'month'    => '2026-10',
            'per_page' => '10',
            'page'     => '2',
            'sort'     => 'tanggal',
            'dir'      => 'asc',
        ];
        $webAbs = $this->actingAs($this->pegawaiUser)->get(route('pegawai.riwayat-absensi', $absParams));
        $webAbs->assertOk();
        $this->assertCount(10, $webAbs->viewData('attendances')->items());

        $pdfAbs = $this->actingAs($this->pegawaiUser)->get(route('pegawai.riwayat-absensi.export', $absParams));
        $pdfAbs->assertOk();
        $absText = $this->extractPdfText($pdfAbs->getContent());
        $this->assertStringContainsString('11 Oktober 2026', $absText);
        $this->assertStringContainsString('20 Oktober 2026', $absText);
        $this->assertStringNotContainsString('01 Oktober 2026', $absText);
        $this->assertStringNotContainsString('25 Oktober 2026', $absText);

        // 2. Pegawai Kegiatan: per_page=10, page=2, sort=nama_kegiatan, dir=asc -> Tugas Pribadi 11..20
        $kegParams = [
            'month'    => '2026-10',
            'per_page' => '10',
            'page'     => '2',
            'sort'     => 'nama_kegiatan',
            'dir'      => 'asc',
        ];
        $webKeg = $this->actingAs($this->pegawaiUser)->get(route('pegawai.kegiatan', $kegParams));
        $webKeg->assertOk();
        $this->assertCount(10, $webKeg->viewData('activities')->items());
        // KPI totalLaporan tetap menghitung keseluruhan bulan (19 non-Ditolak dari 28) walaupun tabel di-paginate 10
        $this->assertSame(19, $webKeg->viewData('totalLaporan'));

        $pdfKeg = $this->actingAs($this->pegawaiUser)->get(route('pegawai.kegiatan.export', $kegParams));
        $pdfKeg->assertOk();
        $kegText = $this->extractPdfText($pdfKeg->getContent());
        $this->assertStringContainsString('Tugas Pribadi 11', $kegText);
        $this->assertStringContainsString('Tugas Pribadi 20', $kegText);
        $this->assertStringNotContainsString('Tugas Pribadi 01', $kegText);
        $this->assertStringNotContainsString('RAHASIA PEGAWAI LAIN', $kegText);
    }

    public function test_role_access_control_and_parameter_hardening_across_all_exports(): void
    {
        $spPerdagangan = SuratPeringatan::create([
            'pegawai_id'     => $this->pegawaiUtama->id, // Perdagangan
            'tingkat_sp'     => 'SP-1',
            'jumlah_alpha'   => 3,
            'nomor_surat'    => '800/777/DISPERINDAG/2026',
            'tanggal_terbit' => '2026-11-20',
            'status'         => 'Aktif',
        ]);

        // 1. Kabid (403 dari controller) & Pegawai (302 redirect ke dashboard pegawai via RoleMiddleware) dilarang akses Pusat Laporan export
        foreach (['absensi', 'kinerja', 'kegiatan', 'sp'] as $tab) {
            foreach (['excel', 'pdf'] as $fmt) {
                $this->flushSession();
                $this->actingAs($this->kabidPerdagangan)
                    ->get(route('admin.pusat-laporan.export', ['format' => $fmt, 'tab' => $tab]))
                    ->assertStatus(403);

                $this->flushSession();
                $this->actingAs($this->pegawaiUser)
                    ->get(route('admin.pusat-laporan.export', ['format' => $fmt, 'tab' => $tab]))
                    ->assertRedirect(route('pegawai.dashboard'));
            }
        }

        // 2. Super Admin & Admin Global boleh unduh SP semua bidang; Kabid hanya boleh bidang sendiri; bidang lain 403
        $this->flushSession();
        $this->actingAs($this->adminGlobal)
            ->get(route('admin.surat-peringatan.pdf', $spPerdagangan->id))
            ->assertOk();

        $this->flushSession();
        $this->actingAs($this->kabidPerdagangan)
            ->get(route('admin.surat-peringatan.pdf', $spPerdagangan->id))
            ->assertOk();

        $this->flushSession();
        $this->actingAs($this->kabidSekretariat)
            ->get(route('admin.surat-peringatan.pdf', $spPerdagangan->id))
            ->assertStatus(403);

        // 3. Pegawai hanya boleh unduh SP miliknya; milik pegawai lain 403; route admin redirect ke dashboard pegawai
        $this->flushSession();
        $this->actingAs($this->pegawaiUser)
            ->get(route('pegawai.pelanggaran-sp.pdf', $spPerdagangan->id))
            ->assertOk();

        $this->flushSession();
        $this->actingAs($this->pegawaiLainUser)
            ->get(route('pegawai.pelanggaran-sp.pdf', $spPerdagangan->id))
            ->assertStatus(403);

        $this->flushSession();
        $this->actingAs($this->pegawaiUser)
            ->get(route('admin.surat-peringatan.pdf', $spPerdagangan->id))
            ->assertRedirect(route('pegawai.dashboard'));

        // Admin tidak bisa mengakses route export pribadi pegawai (RoleMiddleware redirect ke dashboard admin)
        $this->flushSession();
        $this->actingAs($this->adminGlobal)
            ->get(route('pegawai.riwayat-absensi.export'))
            ->assertRedirect(route('admin.dashboard'));

        // 4. Parameter sort/dir/per_page tidak valid tidak menyebabkan SQL error / crash
        $this->flushSession();
        $this->actingAs($this->superAdmin)
            ->get(route('admin.pusat-laporan.export', [
                'format'            => 'excel',
                'tab'               => 'kegiatan',
                'sort_kegiatan'     => 'DROP TABLE users;--',
                'dir_kegiatan'      => 'sideways',
                'per_page_kegiatan' => '-999',
                'page_kegiatan'     => '9999',
            ]))
            ->assertOk();

        // 5. Tautan export di halaman Pusat Laporan & Laporan Kegiatan menyertakan parameter per_page / sort / page
        $this->get(route('admin.pusat-laporan', [
            'tab'               => 'kegiatan',
            'per_page_kegiatan' => '25',
            'page_kegiatan'     => '1',
            'sort_kegiatan'     => 'activity_name',
            'dir_kegiatan'      => 'asc',
        ]))
            ->assertOk()
            ->assertSee('per_page_kegiatan=25', false)
            ->assertSee('sort_kegiatan=activity_name', false)
            ->assertSee('dir_kegiatan=asc', false);

        $this->get(route('admin.laporan-kegiatan'))
            ->assertOk()
            ->assertSee('id="btnExportKegiatanFiltered"', false)
            ->assertSee('per_page_kegiatan=all', false);
    }
}
