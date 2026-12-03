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
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class ExportIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected $adminUser;
    protected $pegawaiUser;
    protected $pegawai;
    protected $otherPegawai;
    protected $otherPegawaiUser;

    protected function setUp(): void
    {
        parent::setUp();

        PengaturanKantor::create([
            'nama_skpd'           => 'Dinas Perdagangan dan Perindustrian Kota Gorontalo',
            'nama_instansi'       => 'Pemerintah Kota Gorontalo',
            'titik_koordinat'     => '0.5573330,123.0562500',
            'radius_absensi_meter'=> 50,
            'jam_masuk'           => '07:30:00',
            'batas_terlambat'     => '08:30:00',
            'batas_akhir_masuk'   => '09:00:00',
            'jam_pulang'          => '16:00:00',
            'batas_akhir_pulang'  => '18:00:00',
            'jam_pulang_jumat'    => '16:00:00',
            'bobot_kehadiran'     => 60.00,
            'bobot_produktivitas' => 25.00,
            'bobot_kualitas'      => 15.00,
        ]);

        $this->pegawai = Pegawai::create([
            'nip'     => '199005052026011005',
            'nama'    => 'Rahmat Export',
            'jabatan' => 'Analis Data',
            'bidang'  => 'Perdagangan',
            'status'  => 'Aktif',
        ]);

        $this->pegawaiUser = User::create([
            'nama'       => 'Rahmat Export',
            'username'   => 'rahmat.export',
            'email'      => 'rahmat@disperindag.local',
            'password'   => bcrypt('password'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
            'pegawai_id' => $this->pegawai->id,
        ]);

        $this->otherPegawai = Pegawai::create([
            'nip'     => '199201012026011009',
            'nama'    => 'Siti Lain',
            'jabatan' => 'Staf Perindustrian',
            'bidang'  => 'Perindustrian',
            'status'  => 'Aktif',
        ]);

        $this->otherPegawaiUser = User::create([
            'nama'       => 'Siti Lain',
            'username'   => 'siti.lain',
            'email'      => 'siti@disperindag.local',
            'password'   => bcrypt('password'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
            'pegawai_id' => $this->otherPegawai->id,
        ]);

        $this->adminUser = User::create([
            'nama'     => 'Admin Export Test',
            'username' => 'admin.export',
            'email'    => 'admin.export@disperindag.local',
            'password' => bcrypt('password'),
            'peran'    => 'admin',
            'status'   => 'aktif',
        ]);
    }

    protected function getSpreadsheetFromResponse($response)
    {
        if ($response->baseResponse instanceof BinaryFileResponse) {
            $filePath = $response->baseResponse->getFile()->getPathname();
            return IOFactory::load($filePath);
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'test_exp_') . '.xlsx';
        file_put_contents($tempPath, $response->getContent());
        $spreadsheet = IOFactory::load($tempPath);
        @unlink($tempPath);
        return $spreadsheet;
    }

    protected function getDecompressedPdfContent($content)
    {
        $text = $content;
        if (preg_match_all('/\/Length\s+(\d+)\s*>>\s*stream[\r\n]+/s', $content, $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[1] as $idx => $match) {
                $len = (int)$match[0];
                $streamStart = $matches[0][$idx][1] + strlen($matches[0][$idx][0]);
                $stream = substr($content, $streamStart, $len);
                $decompressed = @gzuncompress($stream);
                if ($decompressed) {
                    $text .= ' ' . $decompressed;
                }
            }
        } elseif (preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $content, $matches)) {
            foreach ($matches[1] as $stream) {
                $decompressed = @gzuncompress($stream);
                if ($decompressed) {
                    $text .= ' ' . $decompressed;
                }
            }
        }
        return $text;
    }

    public function test_admin_export_absensi_excel_can_be_parsed_and_has_valid_columns()
    {
        Presensi::create([
            'pegawai_id'    => $this->pegawai->id,
            'tanggal'       => Carbon::today()->toDateString(),
            'jam_masuk'     => '07:25:00',
            'status_masuk'  => 'Tepat Waktu',
            'jam_pulang'    => '16:05:00',
            'status_pulang' => 'Tepat Waktu',
            'status'        => 'Hadir',
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.pusat-laporan.export', ['format' => 'excel', 'tab' => 'absensi']));

        $response->assertStatus(200);
        $spreadsheet = $this->getSpreadsheetFromResponse($response);
        $sheet = $spreadsheet->getActiveSheet();
        
        // Check headers in row 5
        $headers = [];
        foreach (range('A', 'D') as $col) {
            $val = $sheet->getCell($col . '5')->getValue();
            if ($val !== null && $val !== '') {
                $headers[] = (string) $val;
            }
        }
        $this->assertContains('NO', $headers);
        $this->assertContains('NAMA PEGAWAI', $headers);
        $this->assertContains('NIP', $headers);

        // Check row 7 contains employee data
        $namaCell = (string) $sheet->getCell('B7')->getValue();
        $nipCell = (string) $sheet->getCell('C7')->getValue();
        $this->assertEquals('Rahmat Export', $namaCell);
        $this->assertEquals('199005052026011005', $nipCell);
    }

    public function test_admin_export_absensi_pdf_is_valid_binary_pdf()
    {
        Presensi::create([
            'pegawai_id'    => $this->pegawai->id,
            'tanggal'       => Carbon::today()->toDateString(),
            'jam_masuk'     => '07:25:00',
            'status'        => 'Hadir',
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.pusat-laporan.export', ['format' => 'pdf', 'tab' => 'absensi']));

        $response->assertStatus(200);
        $content = $response->getContent();

        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertStringContainsString('%%EOF', $content);
        
        $fullText = $this->getDecompressedPdfContent($content);
        $this->assertStringContainsString('LAPORAN REKAPITULASI ABSENSI', $fullText);
        $this->assertStringContainsString('Rahmat Export', $fullText);
    }

    public function test_admin_export_kinerja_excel_can_be_parsed_and_has_valid_columns()
    {
        Presensi::create([
            'pegawai_id' => $this->pegawai->id,
            'tanggal'    => Carbon::today()->toDateString(),
            'jam_masuk'  => '07:30:00',
            'status'     => 'Hadir',
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.pusat-laporan.export', ['format' => 'excel', 'tab' => 'kinerja']));

        $response->assertStatus(200);
        $spreadsheet = $this->getSpreadsheetFromResponse($response);
        $sheet = $spreadsheet->getActiveSheet();
        
        $headers = [];
        foreach (range('A', 'D') as $col) {
            $val = $sheet->getCell($col . '1')->getValue();
            if ($val !== null && $val !== '') {
                $headers[] = (string) $val;
            }
        }
        $this->assertContains('Nama Pegawai', $headers);
        $this->assertContains('Indeks Kinerja (IKP)', $headers);
        $this->assertContains('Predikat', $headers);

        // Row 2
        $namaCell = (string) $sheet->getCell('A2')->getValue();
        $this->assertEquals('Rahmat Export', $namaCell);
    }

    public function test_admin_export_kinerja_pdf_is_valid_binary_pdf()
    {
        Presensi::create([
            'pegawai_id' => $this->pegawai->id,
            'tanggal'    => Carbon::today()->toDateString(),
            'jam_masuk'  => '07:30:00',
            'status'     => 'Hadir',
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.pusat-laporan.export', ['format' => 'pdf', 'tab' => 'kinerja']));

        $response->assertStatus(200);
        $content = $response->getContent();

        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertStringContainsString('%%EOF', $content);
        
        $fullText = $this->getDecompressedPdfContent($content);
        $this->assertStringContainsString('LAPORAN REKAPITULASI KINERJA PEGAWAI', $fullText);
        $this->assertStringContainsString('Rahmat Export', $fullText);
    }

    public function test_admin_export_kegiatan_excel_can_be_parsed_and_has_valid_columns()
    {
        LaporanKegiatan::create([
            'pegawai_id'          => $this->pegawai->id,
            'tanggal'             => Carbon::today()->toDateString(),
            'nama_kegiatan'       => 'Pemeriksaan Harga Bahan Pokok',
            'deskripsi'           => 'Survei komparasi harga komoditas pasar sentral.',
            'nilai_produktivitas' => 92.50,
            'nilai_kualitas'      => 88.00,
            'status_verifikasi'   => 'Disetujui',
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.pusat-laporan.export', ['format' => 'excel', 'tab' => 'kegiatan']));

        $response->assertStatus(200);
        $spreadsheet = $this->getSpreadsheetFromResponse($response);
        $sheet = $spreadsheet->getActiveSheet();
        
        $headers = [];
        foreach (range('A', 'D') as $col) {
            $val = $sheet->getCell($col . '1')->getValue();
            if ($val !== null && $val !== '') {
                $headers[] = (string) $val;
            }
        }
        $this->assertContains('Nama Pegawai', $headers);
        $this->assertContains('Uraian Tugas', $headers);
        $this->assertContains('Status', $headers);

        $kegiatanCell = (string) $sheet->getCell('C2')->getValue();
        $this->assertEquals('Pemeriksaan Harga Bahan Pokok', $kegiatanCell);
    }

    public function test_admin_export_kegiatan_pdf_is_valid_binary_pdf()
    {
        LaporanKegiatan::create([
            'pegawai_id'          => $this->pegawai->id,
            'tanggal'             => Carbon::today()->toDateString(),
            'nama_kegiatan'       => 'Pemeriksaan Harga Bahan Pokok',
            'deskripsi'           => 'Survei pasar tradisional.',
            'nilai_produktivitas' => 88.00,
            'status_verifikasi'   => 'Disetujui',
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.pusat-laporan.export', ['format' => 'pdf', 'tab' => 'kegiatan']));

        $response->assertStatus(200);
        $content = $response->getContent();

        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertStringContainsString('%%EOF', $content);
        
        $fullText = $this->getDecompressedPdfContent($content);
        $this->assertStringContainsString('LAPORAN REKAPITULASI KEGIATAN PEGAWAI', $fullText);
        $this->assertStringContainsString('Pemeriksaan Harga Bahan Pokok', $fullText);
    }

    public function test_admin_export_sp_excel_can_be_parsed_and_has_valid_columns()
    {
        SuratPeringatan::create([
            'pegawai_id'     => $this->pegawai->id,
            'tingkat_sp'     => 'SP-1',
            'jumlah_alpha'   => 3,
            'nomor_surat'    => '800/088/DISPERINDAG/2026',
            'tanggal_terbit' => Carbon::today()->toDateString(),
            'status'         => 'Aktif',
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.pusat-laporan.export', ['format' => 'excel', 'tab' => 'sp']));

        $response->assertStatus(200);
        $spreadsheet = $this->getSpreadsheetFromResponse($response);
        $sheet = $spreadsheet->getActiveSheet();
        
        $headers = [];
        foreach (range('A', 'I') as $col) {
            $val = $sheet->getCell($col . '1')->getValue();
            if ($val !== null && $val !== '') {
                $headers[] = (string) $val;
            }
        }
        $this->assertContains('Tingkat SP', $headers);
        $this->assertContains('Nomor Surat', $headers);

        $nomorSuratCell = (string) $sheet->getCell('E2')->getValue();
        $this->assertEquals('800/088/DISPERINDAG/2026', $nomorSuratCell);
    }

    public function test_admin_export_sp_pdf_is_valid_binary_pdf()
    {
        SuratPeringatan::create([
            'pegawai_id'     => $this->pegawai->id,
            'tingkat_sp'     => 'SP-1',
            'jumlah_alpha'   => 3,
            'nomor_surat'    => '800/088/DISPERINDAG/2026',
            'tanggal_terbit' => Carbon::today()->toDateString(),
            'status'         => 'Aktif',
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.pusat-laporan.export', ['format' => 'pdf', 'tab' => 'sp']));

        $response->assertStatus(200);
        $content = $response->getContent();

        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertStringContainsString('%%EOF', $content);
        
        $fullText = $this->getDecompressedPdfContent($content);
        $this->assertStringContainsString('LAPORAN REKAPITULASI SURAT PERINGATAN', $fullText);
        $this->assertStringContainsString('800/088/DISPERINDAG/2026', $fullText);
    }

    public function test_admin_single_sp_pdf_is_valid_binary_pdf()
    {
        $sp = SuratPeringatan::create([
            'pegawai_id'     => $this->pegawai->id,
            'tingkat_sp'     => 'SP-2',
            'jumlah_alpha'   => 6,
            'nomor_surat'    => '800/099/DISPERINDAG/2026',
            'tanggal_terbit' => Carbon::today()->toDateString(),
            'status'         => 'Aktif',
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.surat-peringatan.pdf', $sp->id));

        $response->assertStatus(200);
        $content = $response->getContent();

        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertStringContainsString('%%EOF', $content);
        
        $fullText = $this->getDecompressedPdfContent($content);
        $this->assertTrue(str_contains($fullText, 'SURAT TEGURAN') || str_contains($fullText, 'SURAT PERINGATAN'));
        $this->assertStringContainsString('800/099/DISPERINDAG/2026', $fullText);
        $this->assertStringContainsString('Rahmat Export', $fullText);
    }

    public function test_pegawai_export_absensi_pdf_is_valid_binary_pdf()
    {
        Presensi::create([
            'pegawai_id' => $this->pegawai->id,
            'tanggal'    => Carbon::today()->toDateString(),
            'jam_masuk'  => '07:30:00',
            'status'     => 'Hadir',
        ]);

        $response = $this->actingAs($this->pegawaiUser)
            ->get(route('pegawai.riwayat-absensi.export', [
                'format' => 'pdf',
                'month'  => Carbon::today()->format('Y-m'),
            ]));

        $response->assertStatus(200);
        $content = $response->getContent();

        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertStringContainsString('%%EOF', $content);
        
        $fullText = $this->getDecompressedPdfContent($content);
        $this->assertStringContainsString('LAPORAN RIWAYAT ABSENSI PEGAWAI', $fullText);
        $this->assertStringContainsString('Rahmat Export', $fullText);
    }

    public function test_pegawai_export_kegiatan_pdf_is_valid_binary_pdf()
    {
        LaporanKegiatan::create([
            'pegawai_id'          => $this->pegawai->id,
            'tanggal'             => Carbon::today()->toDateString(),
            'nama_kegiatan'       => 'Penyusunan Rencana Kerja',
            'deskripsi'           => 'Drafting program kerja bulanan.',
            'nilai_produktivitas' => 85.00,
            'status_verifikasi'   => 'Disetujui',
        ]);

        $response = $this->actingAs($this->pegawaiUser)
            ->get(route('pegawai.kegiatan.export', [
                'format' => 'pdf',
                'month'  => Carbon::today()->format('Y-m'),
            ]));

        $response->assertStatus(200);
        $content = $response->getContent();

        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertStringContainsString('%%EOF', $content);
        
        $fullText = $this->getDecompressedPdfContent($content);
        $this->assertStringContainsString('LAPORAN KEGIATAN HARIAN PEGAWAI', $fullText);
        $this->assertStringContainsString('Penyusunan Rencana', $fullText);
    }

    public function test_pegawai_single_sp_pdf_is_valid_binary_pdf_and_protected()
    {
        $publishedSp = SuratPeringatan::create([
            'pegawai_id'     => $this->pegawai->id,
            'tingkat_sp'     => 'SP-1',
            'jumlah_alpha'   => 3,
            'nomor_surat'    => '800/100/DISPERINDAG/2026',
            'tanggal_terbit' => Carbon::today()->toDateString(),
            'status'         => 'Aktif',
        ]);

        $draftSp = SuratPeringatan::create([
            'pegawai_id'     => $this->pegawai->id,
            'tingkat_sp'     => 'SP-2',
            'jumlah_alpha'   => 6,
            'nomor_surat'    => '',
            'tanggal_terbit' => Carbon::today()->toDateString(),
            'status'         => 'Aktif',
        ]);

        // 1. Employee downloads own published SP: SUCCESS
        $response = $this->actingAs($this->pegawaiUser)
            ->get(route('pegawai.pelanggaran-sp.pdf', $publishedSp->id));

        $response->assertStatus(200);
        $content = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertStringContainsString('%%EOF', $content);
        
        $fullText = $this->getDecompressedPdfContent($content);
        $this->assertStringContainsString('800/100/DISPERINDAG/2026', $fullText);

        // 2. Employee cannot download draft SP (redirects to index with warning flash)
        $draftResponse = $this->actingAs($this->pegawaiUser)
            ->get(route('pegawai.pelanggaran-sp.pdf', $draftSp->id));
        $draftResponse->assertRedirect();
        $draftResponse->assertSessionHas('error');
    }

    public function test_other_pegawai_cannot_download_unauthorized_sp_returns_403()
    {
        $publishedSp = SuratPeringatan::create([
            'pegawai_id'     => $this->pegawai->id,
            'tingkat_sp'     => 'SP-1',
            'jumlah_alpha'   => 3,
            'nomor_surat'    => '800/100/DISPERINDAG/2026',
            'tanggal_terbit' => Carbon::today()->toDateString(),
            'status'         => 'Aktif',
        ]);

        $unauthorizedResponse = $this->actingAs($this->otherPegawaiUser)
            ->get(route('pegawai.pelanggaran-sp.pdf', $publishedSp->id));
        $unauthorizedResponse->assertStatus(403);
    }

    public function test_exports_with_empty_data_render_gracefully()
    {
        // No records in database (except settings & admin user)

        // 1. Absensi Excel with empty data
        $excelResponse = $this->actingAs($this->adminUser)
            ->get(route('admin.pusat-laporan.export', ['format' => 'excel', 'tab' => 'absensi']));
        $excelResponse->assertStatus(200);
        $spreadsheet = $this->getSpreadsheetFromResponse($excelResponse);
        $this->assertGreaterThanOrEqual(1, $spreadsheet->getSheetCount());
        $sheet = $spreadsheet->getActiveSheet();
        $this->assertGreaterThanOrEqual(1, $sheet->getHighestRow());

        // 2. Absensi PDF with empty data
        $pdfResponse = $this->actingAs($this->adminUser)
            ->get(route('admin.pusat-laporan.export', ['format' => 'pdf', 'tab' => 'absensi']));
        $pdfResponse->assertStatus(200);
        $pdfContent = $pdfResponse->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfContent);
        $this->assertStringContainsString('%%EOF', $pdfContent);

        // 3. Kegiatan PDF with empty data
        $kegiatanPdf = $this->actingAs($this->adminUser)
            ->get(route('admin.pusat-laporan.export', ['format' => 'pdf', 'tab' => 'kegiatan']));
        $kegiatanPdf->assertStatus(200);
        $kegiatanContent = $kegiatanPdf->getContent();
        $this->assertStringStartsWith('%PDF-', $kegiatanContent);

        // 4. SP PDF with empty data
        $spPdf = $this->actingAs($this->adminUser)
            ->get(route('admin.pusat-laporan.export', ['format' => 'pdf', 'tab' => 'sp']));
        $spPdf->assertStatus(200);
        $spContent = $spPdf->getContent();
        $this->assertStringStartsWith('%PDF-', $spContent);
    }

    public function test_admin_export_kegiatan_pdf_is_grouped_alphabetically_a_to_z_with_continuous_numbering()
    {
        $today = Carbon::today('Asia/Makassar');
        $d1 = $today->copy()->subDays(1)->toDateString();
        $d2 = $today->copy()->subDays(3)->toDateString();
        $d3 = $today->copy()->subDays(5)->toDateString();

        // Sengaja dibuat tidak urut abjad: Z -> A -> F
        $pegZ = Pegawai::create([
            'nip'     => '199101012026011099',
            'nama'    => 'Zainal Abidin',
            'jabatan' => 'Analis Perdagangan',
            'bidang'  => 'Perdagangan',
            'status'  => 'Aktif',
        ]);
        $pegA = Pegawai::create([
            'nip'     => '197508202025212016',
            'nama'    => 'Agustina Mailensun',
            'jabatan' => 'Pengawas Metrologi',
            'bidang'  => 'Perlindungan Konsumen',
            'status'  => 'Aktif',
        ]);
        $pegF = Pegawai::create([
            'nip'     => '198511272025211048',
            'nama'    => 'Fandi Kamah',
            'jabatan' => 'Staf Perdagangan',
            'bidang'  => 'Perdagangan',
            'status'  => 'Aktif',
        ]);

        // Tambah kegiatan dalam urutan acak, termasuk 2 kegiatan di tanggal sama & semua status
        LaporanKegiatan::create([
            'pegawai_id'        => $pegZ->id,
            'tanggal'           => $d2,
            'waktu_kirim'       => '14:00:00',
            'nama_kegiatan'     => 'Kegiatan Zainal Lama',
            'deskripsi'         => 'Deskripsi Zainal lama.',
            'status_verifikasi' => 'Ditolak',
        ]);
        LaporanKegiatan::create([
            'pegawai_id'        => $pegA->id,
            'tanggal'           => $d3,
            'waktu_kirim'       => '15:00:00',
            'nama_kegiatan'     => 'Kegiatan Agustina C',
            'deskripsi'         => 'Deskripsi Agustina C.',
            'status_verifikasi' => 'Menunggu Review',
        ]);
        $agustinaSameDateEarlier = LaporanKegiatan::create([
            'pegawai_id'        => $pegA->id,
            'tanggal'           => $d1,
            'waktu_kirim'       => '09:30:00',
            'nama_kegiatan'     => 'Kegiatan Agustina Pagi',
            'deskripsi'         => 'Deskripsi Agustina pagi.',
            'status_verifikasi' => 'Disetujui',
        ]);
        $agustinaSameDateLater = LaporanKegiatan::create([
            'pegawai_id'        => $pegA->id,
            'tanggal'           => $d1,
            'waktu_kirim'       => '15:45:00',
            'nama_kegiatan'     => 'Kegiatan Agustina Sore',
            'deskripsi'         => 'Deskripsi Agustina sore.',
            'status_verifikasi' => 'Disetujui',
        ]);
        LaporanKegiatan::create([
            'pegawai_id'        => $pegF->id,
            'tanggal'           => $d2,
            'waktu_kirim'       => '11:00:00',
            'nama_kegiatan'     => 'Kegiatan Fandi B',
            'deskripsi'         => 'Deskripsi Fandi B.',
            'status_verifikasi' => 'Menunggu Review',
        ]);
        LaporanKegiatan::create([
            'pegawai_id'        => $pegF->id,
            'tanggal'           => $d1,
            'waktu_kirim'       => '16:00:00',
            'nama_kegiatan'     => 'Kegiatan Fandi A',
            'deskripsi'         => 'Deskripsi Fandi A.',
            'status_verifikasi' => 'Disetujui',
        ]);

        // 1. Verifikasi struktur data pengelompokan via KegiatanExport::groupedForPdf()
        $req = \Illuminate\Http\Request::create('/admin/pusat-laporan/export', 'GET', [
            'tab'                 => 'kegiatan',
            'periode_kegiatan'    => 'rentang',
            'start_date_kegiatan' => $d3,
            'end_date_kegiatan'   => $today->toDateString(),
        ]);
        $grouped = (new \App\Exports\KegiatanExport($req))->groupedForPdf();

        $this->assertEquals(
            ['Agustina Mailensun', 'Fandi Kamah', 'Zainal Abidin'],
            $grouped->pluck('employee_name')->all()
        );
        $this->assertEquals(6, $grouped->sum(fn ($g) => $g->activities->count()));

        // Dalam kelompok Agustina: tanggal terbaru dulu, tanggal sama urut waktu/ID terbaru dulu
        $this->assertEquals(
            [
                $agustinaSameDateLater->id,
                $agustinaSameDateEarlier->id,
            ],
            $grouped[0]->activities->take(2)->pluck('id')->all()
        );
        $this->assertEquals('Kegiatan Agustina C', $grouped[0]->activities[2]->activity_name);

        // 2. Verifikasi HTML Blade terkelompok & nomor urut 1..6 berkesinambungan
        $settings = PengaturanKantor::first();
        $html = view('admin.exports.kegiatan-pdf', [
            'groupedReports'  => $grouped,
            'totalActivities' => 6,
            'settings'        => $settings,
        ])->render();

        $posA = strpos($html, 'AGUSTINA MAILENSUN');
        $posF = strpos($html, 'FANDI KAMAH');
        $posZ = strpos($html, 'ZAINAL ABIDIN');
        $this->assertNotFalse($posA);
        $this->assertNotFalse($posF);
        $this->assertNotFalse($posZ);
        $this->assertTrue($posA < $posF && $posF < $posZ);

        // Pastikan semua status dan penomoran global 1..6 ada
        $this->assertStringContainsString('Disetujui', $html);
        $this->assertStringContainsString('Menunggu Review', $html);
        $this->assertStringContainsString('Ditolak', $html);
        $this->assertStringContainsString('<td class="text-center col-no">6</td>', $html);

        // 3. Verifikasi response HTTP PDF A4 Landscape
        $pdfResponse = $this->actingAs($this->adminUser)
            ->get(route('admin.pusat-laporan.export', [
                'format'              => 'pdf',
                'tab'                 => 'kegiatan',
                'periode_kegiatan'    => 'rentang',
                'start_date_kegiatan' => $d3,
                'end_date_kegiatan'   => $today->toDateString(),
            ]));
        $pdfResponse->assertStatus(200);
        $pdfBinary = $pdfResponse->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBinary);
        $this->assertStringContainsString('%%EOF', $pdfBinary);
        // MediaBox A4 Landscape: 841.890 x 595.280 pt
        $this->assertMatchesRegularExpression('/\/MediaBox\s*\[\s*0\.0+\s+0\.0+\s+841\.890\s+595\.280\s*\]/', $pdfBinary);

        // 4. Pastikan Excel export & halaman web pusat-laporan tetap berjalan normal
        $excelResponse = $this->actingAs($this->adminUser)
            ->get(route('admin.pusat-laporan.export', [
                'format'              => 'excel',
                'tab'                 => 'kegiatan',
                'periode_kegiatan'    => 'rentang',
                'start_date_kegiatan' => $d3,
                'end_date_kegiatan'   => $today->toDateString(),
            ]));
        $excelResponse->assertStatus(200);

        $webResponse = $this->actingAs($this->adminUser)
            ->get(route('admin.pusat-laporan', ['tab' => 'kegiatan']));
        $webResponse->assertStatus(200);
    }

    public function test_admin_export_kegiatan_pdf_filters_and_repeats_group_header_across_pages()
    {
        $today = Carbon::today('Asia/Makassar');
        $start = $today->copy()->subDays(25)->toDateString();

        // Buat 22 kegiatan dengan deskripsi panjang untuk satu pegawai agar melintasi beberapa halaman A4 Landscape
        for ($i = 1; $i <= 22; $i++) {
            LaporanKegiatan::create([
                'pegawai_id'        => $this->pegawai->id,
                'tanggal'           => $today->copy()->subDays($i)->toDateString(),
                'waktu_kirim'       => '15:00:00',
                'nama_kegiatan'     => "Tugas Panjang Rahmat #{$i}",
                'deskripsi'         => str_repeat("Monitoring operasional pasar dan pelaporan harian terperinci untuk pengujian pemecahan halaman PDF. ", 2),
                'status_verifikasi' => $i % 2 === 0 ? 'Disetujui' : 'Menunggu Review',
            ]);
        }

        // Pegawai lain yang harus tersaring keluar saat filter search_kegiatan dipakai
        LaporanKegiatan::create([
            'pegawai_id'        => $this->otherPegawai->id,
            'tanggal'           => $today->toDateString(),
            'waktu_kirim'       => '10:00:00',
            'nama_kegiatan'     => 'Kegiatan Khusus Siti',
            'deskripsi'         => 'Harus tersaring.',
            'status_verifikasi' => 'Disetujui',
        ]);

        $pdfResponse = $this->actingAs($this->adminUser)
            ->get(route('admin.pusat-laporan.export', [
                'format'              => 'pdf',
                'tab'                 => 'kegiatan',
                'periode_kegiatan'    => 'rentang',
                'start_date_kegiatan' => $start,
                'end_date_kegiatan'   => $today->toDateString(),
                'search_kegiatan'     => 'Rahmat Export',
                'per_page_kegiatan'   => 'all',
            ]));

        $pdfResponse->assertStatus(200);
        $bin = $pdfResponse->getContent();
        $this->assertStringStartsWith('%PDF-', $bin);
        $this->assertMatchesRegularExpression('/\/MediaBox\s*\[\s*0\.0+\s+0\.0+\s+841\.890\s+595\.280\s*\]/', $bin);

        // Hitung halaman dari /Type /Page
        $pageMatches = preg_match_all('/\/Type\s*\/Page\b(?!s)/', $bin);
        $this->assertGreaterThan(1, $pageMatches);

        $fullText = $this->getDecompressedPdfContent($bin);
        $this->assertStringContainsString('Tugas Panjang Rahmat #1', $fullText);
        $this->assertStringContainsString('Tugas Panjang Rahmat #22', $fullText);
        $this->assertStringNotContainsString('Kegiatan Khusus Siti', $fullText);
        // Header kelompok & kolom harus berulang lebih dari 1 kali karena melintasi halaman
        $this->assertGreaterThan(1, substr_count($fullText, 'RAHMAT EXPORT'));
        $this->assertGreaterThan(1, substr_count($fullText, 'Uraian Tugas'));
    }

    public function test_admin_export_kegiatan_pdf_hybrid_dynamic_column_widths_adapt_to_content()
    {
        $today = Carbon::today('Asia/Makassar');

        // 1. Dataset kecil dengan status pendek ("Disetujui" saja) & nomor 1 digit
        for ($i = 1; $i <= 3; $i++) {
            LaporanKegiatan::create([
                'pegawai_id'        => $this->pegawai->id,
                'tanggal'           => $today->copy()->subDays($i)->toDateString(),
                'waktu_kirim'       => '10:00:00',
                'nama_kegiatan'     => "Tugas Singkat #{$i}",
                'deskripsi'         => "Baris pertama.\nBaris kedua multi-line.",
                'status_verifikasi' => 'Disetujui',
            ]);
        }

        $reqShort = \Illuminate\Http\Request::create('/admin/pusat-laporan/export', 'GET', [
            'tab'                 => 'kegiatan',
            'periode_kegiatan'    => 'rentang',
            'start_date_kegiatan' => $today->copy()->subDays(10)->toDateString(),
            'end_date_kegiatan'   => $today->toDateString(),
            'per_page_kegiatan'   => 'all',
        ]);
        $groupedShort = (new \App\Exports\KegiatanExport($reqShort))->groupedForPdf();
        $widthsShort = \App\Exports\KegiatanExport::computeHybridColumnWidths($groupedShort);

        // 2. Tambahkan 100+ kegiatan termasuk status "Menunggu Review" & "Ditolak"
        for ($i = 4; $i <= 105; $i++) {
            LaporanKegiatan::create([
                'pegawai_id'        => $this->pegawai->id,
                'tanggal'           => $today->toDateString(),
                'waktu_kirim'       => '15:00:00',
                'nama_kegiatan'     => "Tugas Skala Besar #{$i}",
                'deskripsi'         => 'Deskripsi untuk menguji lebar kolom nomor 3 digit dan status Menunggu Review.',
                'status_verifikasi' => $i % 2 === 0 ? 'Menunggu Review' : 'Ditolak',
            ]);
        }

        $groupedLarge = (new \App\Exports\KegiatanExport($reqShort))->groupedForPdf();
        $widthsLarge = \App\Exports\KegiatanExport::computeHybridColumnWidths($groupedLarge);

        // Kolom No melebar saat mencapai nomor 100+, namun tetap sempit & proporsional
        $this->assertGreaterThan($widthsShort['no_pt'], $widthsLarge['no_pt']);
        $this->assertLessThanOrEqual(38.0, $widthsLarge['no_pt']);

        // Kolom Status melebar untuk "Menunggu Review" dan lebih sempit saat hanya "Disetujui"
        $this->assertGreaterThan($widthsShort['status_pt'], $widthsLarge['status_pt']);
        $this->assertTrue($widthsLarge['status_nowrap']);
        $this->assertLessThanOrEqual(98.0, $widthsLarge['status_pt']);

        // Kolom Uraian Tugas selalu mendapat sisa ruang mayoritas (> 550pt dari 773.86pt)
        $this->assertGreaterThan(550.0, $widthsShort['uraian_estimated_pt']);
        $this->assertGreaterThan(550.0, $widthsLarge['uraian_estimated_pt']);

        // Verifikasi multi-line deskripsi ter-render & PDF valid A4 Landscape
        $htmlShort = view('admin.exports.kegiatan-pdf', [
            'groupedReports'  => $groupedShort,
            'totalActivities' => 3,
            'columnWidths'    => $widthsShort,
            'settings'        => PengaturanKantor::first(),
        ])->render();
        $this->assertStringContainsString('Baris pertama.<br />', $htmlShort);

        $pdfResponse = $this->actingAs($this->adminUser)
            ->get(route('admin.pusat-laporan.export', [
                'format'              => 'pdf',
                'tab'                 => 'kegiatan',
                'periode_kegiatan'    => 'rentang',
                'start_date_kegiatan' => $today->copy()->subDays(10)->toDateString(),
                'end_date_kegiatan'   => $today->toDateString(),
                'per_page_kegiatan'   => 'all',
            ]));
        $pdfResponse->assertStatus(200);
        $bin = $pdfResponse->getContent();
        $this->assertStringStartsWith('%PDF-', $bin);
        $this->assertMatchesRegularExpression('/\/MediaBox\s*\[\s*0\.0+\s+0\.0+\s+841\.890\s+595\.280\s*\]/', $bin);
    }
}
