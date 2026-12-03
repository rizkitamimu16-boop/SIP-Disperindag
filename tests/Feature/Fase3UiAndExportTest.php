<?php

namespace Tests\Feature;

use App\Exports\AbsensiExport;
use App\Exports\KegiatanExport;
use App\Exports\KinerjaExport;
use App\Exports\SpExport;
use App\Models\LaporanKegiatan;
use App\Models\Pegawai;
use App\Models\PengajuanIzin;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Models\SkorKinerja;
use App\Models\SuratPeringatan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Tests\TestCase;

class Fase3UiAndExportTest extends TestCase
{
    use RefreshDatabase;

    private PengaturanKantor $settings;
    private User $superAdmin;
    private User $regularAdmin;
    private Pegawai $pegawai;
    private User $pegawaiUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->settings = PengaturanKantor::create([
            'nama_skpd'            => 'Dinas Perdagangan dan Perindustrian Kota Gorontalo',
            'nama_instansi'        => 'Pemerintah Kota Gorontalo',
            'alamat_kantor'        => 'Jalan Ahmad Nadjamuddin Nomor 12',
            'kode_pos'             => '96112',
            'telepon_kantor'       => '(0435) 821xxx',
            'nama_kepala_dinas'    => 'Haryono Soeronoto, S.STP., M.Si',
            'nip_kepala_dinas'     => '19820216 200012 1 004',
            'jabatan_kepala_dinas' => 'Kepala Dinas',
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
            'nama'           => 'Super Admin Test',
            'username'       => 'admin',
            'email'          => 'super.f3@disperindag.local',
            'password'       => bcrypt('password123'),
            'peran'          => 'admin',
            'status'         => 'aktif',
        ]);

        $this->regularAdmin = User::create([
            'nama'           => 'Regular Admin Test',
            'username'       => 'admin.reg.f3',
            'email'          => 'admin.f3@disperindag.local',
            'password'       => bcrypt('password123'),
            'peran'          => 'admin',
            'status'         => 'aktif',
        ]);

        $this->pegawai = Pegawai::create([
            'nip'        => '199005052026011005',
            'nama'       => 'Siti FASE Tiga',
            'jabatan'    => 'Analis Perdagangan',
            'bidang'     => 'Perdagangan',
            'status'     => 'Aktif',
            'shift'      => 'Full Day',
            'hari_kerja' => [1, 2, 3, 4, 5],
        ]);

        $this->pegawaiUser = User::create([
            'nama'       => 'Siti FASE Tiga',
            'username'   => 'siti.f3',
            'email'      => 'siti.f3@disperindag.local',
            'password'   => bcrypt('password123'),
            'peran'      => 'pegawai',
            'status'     => 'aktif',
            'pegawai_id' => $this->pegawai->id,
        ]);
    }

    public function test_auth_admin_and_pegawai_views_use_local_assets_without_external_cdn_links(): void
    {
        $loginResponse = $this->get(route('login'));
        $loginResponse->assertOk();
        $loginHtml = $loginResponse->getContent();
        $this->assertStringNotContainsString('fonts.googleapis.com', $loginHtml);
        $this->assertStringNotContainsString('cdn.tailwindcss.com', $loginHtml);
        $this->assertStringContainsString('css/app.css', $loginHtml);

        $resetResponse = $this->get('/password/setup/invalid-token-check');
        $this->assertContains($resetResponse->getStatusCode(), [200, 302, 404]);
        if ($resetResponse->getStatusCode() === 200) {
            $this->assertStringNotContainsString('cdn.tailwindcss.com', $resetResponse->getContent());
        }

        $adminDash = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $adminDash->assertOk();
        $adminHtml = $adminDash->getContent();
        $this->assertStringNotContainsString('cdn.jsdelivr.net', $adminHtml);
        $this->assertStringNotContainsString('fonts.googleapis.com', $adminHtml);
        $this->assertStringContainsString('js/chart.min.js', $adminHtml);
        $this->assertStringContainsString('js/sweetalert2.all.min.js', $adminHtml);
        $this->assertStringContainsString('csrf-token', $adminHtml);

        $this->flushSession();

        $pegawaiDash = $this->actingAs($this->pegawaiUser)->get(route('pegawai.dashboard'));
        $pegawaiDash->assertOk();
        $pegawaiHtml = $pegawaiDash->getContent();
        $this->assertStringNotContainsString('cdn.jsdelivr.net', $pegawaiHtml);
        $this->assertStringNotContainsString('fonts.googleapis.com', $pegawaiHtml);
        $this->assertStringContainsString(route('pegawai.kinerja'), $pegawaiHtml);
    }

    public function test_non_super_admin_cannot_modify_or_delete_super_admin_account(): void
    {
        $updateResponse = $this->actingAs($this->regularAdmin)
            ->put(route('admin.pengaturan.admin.update', $this->superAdmin->id), [
                'nama'     => 'Hacked Name',
                'username' => $this->superAdmin->username,
                'email'    => $this->superAdmin->email,
                'status'   => 'nonaktif',
            ]);

        $updateResponse->assertStatus(403);
        $this->assertDatabaseHas('pengguna', [
            'id'     => $this->superAdmin->id,
            'nama'   => 'Super Admin Test',
            'status' => 'aktif',
        ]);

        $deleteResponse = $this->actingAs($this->regularAdmin)
            ->delete(route('admin.pengaturan-sistem.admin.destroy', $this->superAdmin->id));

        $deleteResponse->assertRedirect();
        $deleteResponse->assertSessionHasErrors('error');
        $this->assertDatabaseHas('pengguna', ['id' => $this->superAdmin->id]);
    }

    public function test_absensi_export_handles_dinas_luar_tugas_lapangan_cross_month_cuti_and_clean_excel_borders(): void
    {
        // Hari Senin pasti pada November 2026: 2026-11-02 dan 2026-11-09
        Presensi::create([
            'pegawai_id'      => $this->pegawai->id,
            'tanggal'         => '2026-11-02',
            'jam_masuk'       => '08:00:00',
            'jam_pulang'      => null,
            'shift'           => 'Full Day',
            'jenis_kehadiran' => 'Tugas Lapangan',
            'status'          => 'Dinas Luar',
        ]);

        $pegawaiCuti = Pegawai::create([
            'nip'        => '199105052026011009',
            'nama'       => 'Budi Lintas Bulan',
            'jabatan'    => 'Staf Industri',
            'bidang'     => 'Perindustrian',
            'status'     => 'Aktif',
            'shift'      => 'Full Day',
            'hari_kerja' => [1, 2, 3, 4, 5],
        ]);

        // Cuti lintas bulan: 28 Okt s/d 4 Nov 2026 (hari kerja Nov: 2, 3, 4 = 3 hari)
        PengajuanIzin::create([
            'pegawai_id'      => $pegawaiCuti->id,
            'jenis'           => 'Cuti',
            'tanggal_mulai'   => '2026-10-28',
            'tanggal_selesai' => '2026-11-04',
            'alasan'          => 'Cuti tahunan lintas bulan',
            'status'          => 'Disetujui',
        ]);

        $request = Request::create('/admin/pusat-laporan/export/excel', 'GET', [
            'tab'             => 'absensi',
            'periode_absensi' => 'bulanan',
            'month_absensi'   => '2026-11',
        ]);

        $export = new AbsensiExport($request);
        $reports = $export->viewData['reports'];

        $sitiRow = $reports->firstWhere('employee_name', 'Siti FASE Tiga');
        $this->assertNotNull($sitiRow);
        $this->assertSame('DL', $sitiRow->daily[2]);
        $this->assertSame(1, $sitiRow->i);
        $this->assertSame(0, $sitiRow->tap, 'Dinas Luar dengan jam_masuk tanpa jam_pulang tidak boleh dihitung TAP');
        $this->assertSame(0, $sitiRow->total_h);

        $budiRow = $reports->firstWhere('employee_name', 'Budi Lintas Bulan');
        $this->assertNotNull($budiRow);
        $this->assertSame('C', $budiRow->daily[2]);
        $this->assertSame('C', $budiRow->daily[3]);
        $this->assertSame('C', $budiRow->daily[4]);
        $this->assertSame(3, $budiRow->i);

        // Uji generate Excel aktual & pastikan baris tanda tangan (bawah dataEndRow) tidak diberi border tabel data
        $rawExcel = Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX);
        $tmpPath = tempnam(sys_get_temp_dir(), 'absensi_f3_') . '.xlsx';
        file_put_contents($tmpPath, $rawExcel);

        try {
            $spreadsheet = IOFactory::load($tmpPath);
            $sheet = $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestRow();
            $dataEndRow = 6 + $reports->count();

            $this->assertSame(
                Border::BORDER_THIN,
                $sheet->getStyle("A{$dataEndRow}")->getBorders()->getBottom()->getBorderStyle()
            );
            $this->assertGreaterThan($dataEndRow, $highestRow);
            $this->assertSame(
                Border::BORDER_NONE,
                $sheet->getStyle("A{$highestRow}")->getBorders()->getTop()->getBorderStyle()
            );
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_sp_export_normalizes_tingkat_filter_and_cetak_sp_pdf_renders_authentic_violations(): void
    {
        $sp = SuratPeringatan::create([
            'pegawai_id'       => $this->pegawai->id,
            'tingkat_sp'       => 'SP-1',
            'nomor_surat'      => '800/Disperdagin/099/XI/2026',
            'tanggal_terbit'   => '2026-11-20',
            'jumlah_alpha'     => 3,
            'jumlah_terlambat' => 0,
            'alasan'           => 'Akumulasi Alpha sebanyak 3 hari dalam sebulan',
            'status'           => 'Aktif',
            'siklus_sp'        => 1,
        ]);

        $spExport = new SpExport(Request::create('/admin/pusat-laporan/export/excel', 'GET', [
            'tab'        => 'sp',
            'periode_sp' => 'tahunan',
            'year_sp'    => '2026',
            'tingkat_sp' => 'sp1',
        ]));

        $collection = $spExport->collection();
        $this->assertCount(1, $collection);
        $this->assertSame('800/Disperdagin/099/XI/2026', $collection->first()->letter_number);

        $html = view('admin.exports.cetak-sp-pdf', [
            'sp'       => $sp->load('pegawai'),
            'settings' => $this->settings,
        ])->render();

        $this->assertStringContainsString('SURAT TEGURAN / PERINGATAN (SP-1)', $html);
        $this->assertStringContainsString('teguran tertulis pertama (SP-1)', $html);
        $this->assertStringContainsString('sebanyak 3 hari kerja', $html);
        $this->assertStringContainsString('20 November 2026', $html);
        $this->assertStringContainsString('Peraturan Pemerintah nomor 94 tahun 2021', $html);
        $this->assertStringContainsString('Undang-Undang Nomor 20 Tahun 2023', $html);
        $this->assertStringNotContainsString(
            'Tidak melaksanakan tugas kedinasan yang diperintahkan oleh atasan tanpa alasan yang sah',
            $html
        );
    }

    public function test_pusat_laporan_paginates_results_and_kinerja_rentang_averages_across_months(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            Pegawai::create([
                'nip'        => '199501012026011' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'nama'       => 'Pegawai Paginasi ' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'jabatan'    => 'Staf',
                'bidang'     => 'Perdagangan',
                'status'     => 'Aktif',
                'shift'      => 'Full Day',
                'hari_kerja' => [1, 2, 3, 4, 5],
            ]);
        }

        // Total 12 pegawai aktif; test per_page_absensi = 5
        $page1 = $this->actingAs($this->superAdmin)->get(route('admin.pusat-laporan', [
            'tab'              => 'absensi',
            'per_page_absensi' => '5',
        ]));
        $page1->assertOk();
        $page1->assertSee('page_absensi=2');

        $allPage = $this->actingAs($this->superAdmin)->get(route('admin.pusat-laporan', [
            'tab'              => 'absensi',
            'per_page_absensi' => 'all',
        ]));
        $allPage->assertOk();
        $allPage->assertSee('Pegawai Paginasi 11');

        // Multi-month SkorKinerja test untuk KinerjaExport mode rentang
        SkorKinerja::create([
            'pegawai_id'          => $this->pegawai->id,
            'periode'             => '2026-09',
            'nilai_kehadiran'     => 90,
            'nilai_produktivitas' => 90,
            'nilai_kualitas'      => 90,
            'bobot_kehadiran'     => 60,
            'bobot_produktivitas' => 25,
            'bobot_kualitas'      => 15,
            'nilai_akhir'         => 90.0,
            'kategori'            => 'Sangat Baik',
        ]);
        SkorKinerja::create([
            'pegawai_id'          => $this->pegawai->id,
            'periode'             => '2026-10',
            'nilai_kehadiran'     => 80,
            'nilai_produktivitas' => 80,
            'nilai_kualitas'      => 80,
            'bobot_kehadiran'     => 60,
            'bobot_produktivitas' => 25,
            'bobot_kualitas'      => 15,
            'nilai_akhir'         => 80.0,
            'kategori'            => 'Baik',
        ]);

        $kinerjaExport = new KinerjaExport(Request::create('/admin/pusat-laporan/export/excel', 'GET', [
            'tab'                => 'kinerja',
            'periode_kinerja'    => 'rentang',
            'start_date_kinerja' => '2026-09-01',
            'end_date_kinerja'   => '2026-10-31',
            'search_kinerja'     => $this->pegawai->nip,
        ]));

        $kinerjaRows = $kinerjaExport->collection();
        $this->assertCount(1, $kinerjaRows);
        $this->assertEquals(85.0, $kinerjaRows->first()->ikp_score);
        $this->assertSame('Baik', $kinerjaRows->first()->predikat);
    }

    public function test_wide_range_absensi_pdf_and_pegawai_personal_exports_succeed(): void
    {
        Presensi::create([
            'pegawai_id'   => $this->pegawai->id,
            'tanggal'      => '2026-10-05',
            'jam_masuk'    => '07:25:00',
            'jam_pulang'   => '16:05:00',
            'status_masuk' => 'Tepat Waktu',
            'status_pulang'=> 'Tepat Waktu',
            'status'       => 'Hadir',
        ]);

        LaporanKegiatan::create([
            'pegawai_id'        => $this->pegawai->id,
            'tanggal'           => '2026-10-05',
            'nama_kegiatan'     => 'Monitoring Harga Pasar',
            'deskripsi'         => 'Rekapitulasi harga komoditas pokok harian.',
            'status_verifikasi' => 'Disetujui',
            'nilai_produktivitas' => 90,
        ]);

        $widePdf = $this->actingAs($this->superAdmin)->get(route('admin.pusat-laporan.export', [
            'format'             => 'pdf',
            'tab'                => 'absensi',
            'periode_absensi'    => 'rentang',
            'start_date_absensi' => '2026-10-01',
            'end_date_absensi'   => '2026-11-10',
        ]));
        $widePdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $widePdf->headers->get('content-type'));

        $this->flushSession();

        $pegawaiAbsensiPdf = $this->actingAs($this->pegawaiUser)
            ->get(route('pegawai.riwayat-absensi.export', ['month' => '2026-10']));
        $pegawaiAbsensiPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pegawaiAbsensiPdf->headers->get('content-type'));

        $pegawaiKegiatanPdf = $this->actingAs($this->pegawaiUser)
            ->get(route('pegawai.kegiatan.export', ['month' => '2026-10']));
        $pegawaiKegiatanPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pegawaiKegiatanPdf->headers->get('content-type'));

        $pelanggaranSp = $this->actingAs($this->pegawaiUser)->get(route('pegawai.pelanggaran-sp'));
        $pelanggaranSp->assertOk();
    }

    public function test_pengajuan_form_separates_izin_sakit_cuti_dinas_luar_and_preserves_business_rules(): void
    {
        $this->flushSession();

        // 1. Form menampilkan keempat nilai jenis resmi secara terpisah + multi-line alasan tidak merusak modal Admin
        $formRes = $this->actingAs($this->pegawaiUser)->get(route('pegawai.pengajuan'));
        $formRes->assertOk();
        $html = $formRes->getContent();
        $this->assertStringContainsString('name="jenis" value="Izin"', $html);
        $this->assertStringContainsString('name="jenis" value="Sakit"', $html);
        $this->assertStringContainsString('name="jenis" value="Cuti"', $html);
        $this->assertStringContainsString('name="jenis" value="Dinas Luar"', $html);

        // 2. Pengajuan jenis Sakit tersimpan sebagai 'Sakit' (berbeda dari 'Izin')
        $besok = Carbon::tomorrow('Asia/Makassar')->toDateString();
        $storeSakit = $this->actingAs($this->pegawaiUser)->post(route('pegawai.pengajuan.store'), [
            'jenis'           => 'Sakit',
            'tanggal_mulai'   => $besok,
            'tanggal_selesai' => $besok,
            'alasan'          => "Demam tinggi\nSurat dokter terlampir",
        ]);
        $storeSakit->assertRedirect();
        $storeSakit->assertSessionHas('success');
        $this->assertDatabaseHas('pengajuan_izin', [
            'pegawai_id' => $this->pegawai->id,
            'jenis'      => 'Sakit',
            'status'     => 'Menunggu Review',
        ]);

        $pengajuanSakit = PengajuanIzin::where('pegawai_id', $this->pegawai->id)
            ->where('jenis', 'Sakit')
            ->firstOrFail();

        // 3. Halaman Admin/Kabid Persetujuan aman merender alasan multi-baris via data-* tanpa JS inline addslashes
        $this->flushSession();
        $adminListRes = $this->actingAs($this->superAdmin)->get(route('admin.persetujuan-izin-cuti'));
        $adminListRes->assertOk();
        $adminHtml = $adminListRes->getContent();
        $this->assertStringContainsString('bukaModalReviewPengajuanDariTombol(this)', $adminHtml);
        $this->assertStringNotContainsString('onclick="bukaModalReviewPengajuan(', $adminHtml);

        // 4. Penolakan pengajuan Sakit pada tanggal hari ini / masa depan tidak boleh menandai Alpha secara keliru
        $rejectFuture = $this->actingAs($this->superAdmin)->post(route('admin.persetujuan-izin-cuti.status', $pengajuanSakit->id), [
            'status'        => 'Ditolak',
            'catatan_admin' => 'Surat dokter belum terbaca',
        ]);
        $rejectFuture->assertRedirect();
        $this->assertDatabaseHas('pengajuan_izin', [
            'id'     => $pengajuanSakit->id,
            'status' => 'Ditolak',
        ]);
        $this->assertFalse(
            Presensi::where('pegawai_id', $this->pegawai->id)
                ->whereDate('tanggal', $besok)
                ->where('status', 'Alpha')
                ->exists()
        );

        // 5. Persetujuan Sakit pada tanggal hari ini menyinkronkan Presensi berstatus 'Sakit' (berbeda dengan 'Izin')
        $todayWorkday = Carbon::create(2026, 11, 2, 10, 0, 0, 'Asia/Makassar')->toDateString();
        $izinSakitDisetujui = PengajuanIzin::create([
            'pegawai_id'      => $this->pegawai->id,
            'jenis'           => 'Sakit',
            'tanggal_mulai'   => $todayWorkday,
            'tanggal_selesai' => $todayWorkday,
            'alasan'          => 'Rawat jalan klinik',
            'status'          => 'Menunggu Review',
        ]);
        $approveSakit = $this->actingAs($this->superAdmin)->post(route('admin.pengajuan.status', $izinSakitDisetujui->id), [
            'status' => 'Disetujui',
        ]);
        $approveSakit->assertRedirect();
        $this->assertTrue(
            Presensi::where('pegawai_id', $this->pegawai->id)
                ->whereDate('tanggal', $todayWorkday)
                ->where('status', 'Sakit')
                ->exists()
        );

        // 6. Verifikasi kompilasi CSS animasi lokal dan pembersihan class typo FASE 3.1
        $compiledCss = file_get_contents(public_path('css/app.css'));
        $this->assertStringContainsString('.animate-in', $compiledCss);
        $this->assertStringContainsString('.fade-in', $compiledCss);
        $this->assertStringContainsString('.zoom-in', $compiledCss);
        $this->assertStringContainsString('.zoom-in-95', $compiledCss);
        $this->assertStringContainsString('.backdrop-blur-xs', $compiledCss);
        $this->assertStringContainsString('.py-0\\.5', $compiledCss);
    }

    public function test_standardisasi_tiga_font_aplikasi_dan_laporan(): void
    {
        // 1. Pastikan aset font lokal Inter & Plus Jakarta Sans tersedia offline (tanpa CDN)
        $this->assertFileExists(public_path('fonts/inter/inter-latin-400-normal.woff2'));
        $this->assertFileExists(public_path('fonts/inter/inter-latin-700-normal.woff2'));
        $this->assertFileExists(public_path('fonts/plus-jakarta-sans/plus-jakarta-sans-latin-700-normal.woff2'));

        $compiledCss = file_get_contents(public_path('css/app.css'));
        $this->assertStringContainsString('--font-sans:"Inter", sans-serif', $compiledCss);
        $this->assertStringContainsString('--font-display:"Plus Jakarta Sans", "Inter", sans-serif', $compiledCss);
        $this->assertStringContainsString('--font-mono:"Inter", sans-serif', $compiledCss);
        $this->assertStringContainsString('--font-serif:"Times New Roman", Times, serif', $compiledCss);
        $this->assertStringContainsString('font-family:Inter;', $compiledCss);
        $this->assertStringContainsString('font-family:Plus Jakarta Sans;', $compiledCss);
        $this->assertStringContainsString('.font-display', $compiledCss);
        $this->assertStringNotContainsString('fonts.googleapis.com', $compiledCss);
        $this->assertStringNotContainsString('Roboto', $compiledCss);

        // 2. Halaman UI menggunakan font-display untuk judul halaman, nama profil, & summary card tanpa font-mono
        $adminHtml = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('font-display', $adminHtml);
        $this->assertStringNotContainsString('font-mono', $adminHtml);
        $this->assertStringNotContainsString('fonts.googleapis.com', $adminHtml);

        $this->flushSession();
        $pegawaiHtml = $this->actingAs($this->pegawaiUser)->get(route('pegawai.profil'))->assertOk()->getContent();
        $this->assertStringContainsString('<h3 class="font-display', $pegawaiHtml);
        $this->assertStringNotContainsString('font-mono', $pegawaiHtml);

        $this->flushSession();
        $pegawaiDashHtml = $this->actingAs($this->pegawaiUser)->get(route('pegawai.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5 mb-6 font-display', $pegawaiDashHtml);
        $this->assertStringNotContainsString('fonts.googleapis.com', $pegawaiDashHtml);

        // 3. Laporan Excel seluruh modul menggunakan Times New Roman
        Carbon::setTestNow(Carbon::create(2026, 11, 10, 10, 0, 0, 'Asia/Makassar'));
        foreach ([
            'absensi'  => new AbsensiExport(Request::create('/admin/pusat-laporan/export', 'GET', ['type' => 'absensi', 'periode_absensi' => 'bulanan', 'month_absensi' => '2026-11'])),
            'kinerja'  => new KinerjaExport(Request::create('/admin/pusat-laporan/export', 'GET', ['type' => 'kinerja', 'periode_kinerja' => 'bulanan', 'month_kinerja' => '2026-11'])),
            'kegiatan' => new KegiatanExport(Request::create('/admin/pusat-laporan/export', 'GET', ['type' => 'kegiatan', 'periode_kegiatan' => 'bulanan', 'month_kegiatan' => '2026-11'])),
            'sp'       => new SpExport(Request::create('/admin/pusat-laporan/export', 'GET', ['type' => 'sp', 'periode_sp' => 'bulanan', 'month_sp' => '2026-11'])),
        ] as $key => $export) {
            $binary = Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX);
            $tmpFile = tempnam(sys_get_temp_dir(), "font_{$key}_");
            file_put_contents($tmpFile, $binary);
            $spreadsheet = IOFactory::load($tmpFile);
            @unlink($tmpFile);

            $sheet = $spreadsheet->getActiveSheet();
            $this->assertSame('Times New Roman', $sheet->getStyle('A1')->getFont()->getName());
        }
        Carbon::setTestNow();
    }
}
