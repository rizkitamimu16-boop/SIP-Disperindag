<?php

namespace App\Http\Controllers\Admin;

use App\Exports\AbsensiExport;
use App\Exports\KegiatanExport;
use App\Exports\KinerjaExport;
use App\Exports\SpExport;
use App\Http\Controllers\Controller;
use App\Models\PengaturanKantor;
use App\Support\ExportQueryHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminLaporanController extends Controller
{
    public function index(Request $request): View
    {
        if (auth()->user() && auth()->user()->isKabid()) {
            abort(403, 'Kepala Bidang tidak memiliki wewenang untuk mengakses menu Pusat Laporan.');
        }

        $activeTab = $request->get('tab', 'absensi');

        // 1. Laporan Absensi (sumber tunggal dengan AbsensiExport agar layar, PDF, dan Excel identik)
        $absensiSource = (new AbsensiExport($request, false))->viewData['reports'] ?? collect();
        $attendanceReports = ExportQueryHelper::paginateCollection($absensiSource, $request, 'per_page_absensi', 'page_absensi', 'absensi', '10');

        // 2. Laporan Kinerja (sumber tunggal dengan KinerjaExport)
        $kinerjaSource = (new KinerjaExport($request, false))->collection();
        $performanceReports = ExportQueryHelper::paginateCollection($kinerjaSource, $request, 'per_page_kinerja', 'page_kinerja', 'kinerja', '10');

        // 3. Laporan Kegiatan (sumber tunggal dengan KegiatanExport)
        $kegiatanSource = (new KegiatanExport($request))->collectionForScreen();
        $activityReports = ExportQueryHelper::paginateCollection($kegiatanSource, $request, 'per_page_kegiatan', 'page_kegiatan', 'kegiatan', '10');

        // 4. Laporan Surat Peringatan (sumber tunggal dengan SpExport)
        $spSource = (new SpExport($request))->collectionForScreen();
        $spReports = ExportQueryHelper::paginateCollection($spSource, $request, 'per_page_sp', 'page_sp', 'sp', '10');

        return view('admin.pusat-laporan', compact(
            'activeTab',
            'attendanceReports',
            'performanceReports',
            'activityReports',
            'spReports'
        ));
    }

    public function export(Request $request, $format)
    {
        if (auth()->user() && auth()->user()->isKabid()) {
            abort(403, 'Kepala Bidang tidak memiliki wewenang untuk mengekspor rekapitulasi Pusat Laporan.');
        }

        $activeTab = $request->get('tab', 'absensi');
        $settings = PengaturanKantor::getPengaturan();

        if ($format === 'excel') {
            if ($activeTab === 'absensi') {
                return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\AbsensiExport($request), 'Laporan_Absensi_Pegawai.xlsx');
            } elseif ($activeTab === 'kinerja') {
                return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\KinerjaExport($request), 'Laporan_Kinerja_Pegawai.xlsx');
            } elseif ($activeTab === 'kegiatan') {
                return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\KegiatanExport($request), 'Laporan_Kegiatan_Pegawai.xlsx');
            } elseif ($activeTab === 'sp') {
                return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\SpExport($request), 'Laporan_Surat_Peringatan.xlsx');
            }
            return back()->with('error', 'Tab laporan tidak valid untuk ekspor Excel.');
        }

        if ($format === 'pdf') {
            @ini_set('memory_limit', '256M');
            @set_time_limit(120);

            if ($activeTab === 'absensi') {
                $export = new \App\Exports\AbsensiExport($request);
                $dayCount = count($export->viewData['dates'] ?? []);
                if ($export->viewName === 'admin.exports.absensi-rentang' && $dayCount > 93) {
                    return back()->with('error', 'Ekspor PDF rentang waktu dibatasi maksimal 93 hari. Untuk rentang lebih panjang, silakan gunakan Ekspor Excel.');
                }
                $paperSize = ($export->viewName === 'admin.exports.absensi-rentang' && $dayCount > 31)
                    ? 'a3'
                    : 'a4';
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($export->viewName, array_merge($export->viewData, ['settings' => $settings]))->setPaper($paperSize, 'landscape');
                return $pdf->download('Laporan_Absensi_Pegawai.pdf');
            } elseif ($activeTab === 'kinerja') {
                $export = new \App\Exports\KinerjaExport($request);
                $reports = $export->collection();
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.exports.kinerja-pdf', compact('reports', 'settings'))->setPaper('a4', 'portrait');
                return $pdf->download('Laporan_Kinerja_Pegawai.pdf');
            } elseif ($activeTab === 'kegiatan') {
                $export = new \App\Exports\KegiatanExport($request);
                $groupedReports = $export->groupedForPdf();
                $totalActivities = $groupedReports->sum(fn ($group) => $group->activities->count());
                $columnWidths = \App\Exports\KegiatanExport::computeHybridColumnWidths($groupedReports);
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
                    'admin.exports.kegiatan-pdf',
                    compact('groupedReports', 'totalActivities', 'columnWidths', 'settings')
                )->setPaper('a4', 'landscape');
                $pdf->render();
                $canvas = $pdf->getCanvas();
                $font = $pdf->getDomPDF()->getFontMetrics()->getFont('Times New Roman', 'normal');
                $printedAt = Carbon::now('Asia/Makassar')->locale('id')->isoFormat('D MMM Y HH:mm') . ' WITA';
                $canvas->page_text(
                    34,
                    $canvas->get_height() - 24,
                    "SIP-PERFORMA DISPERDAGIN Kota Gorontalo  |  Dicetak: {$printedAt}",
                    $font,
                    8,
                    [0.35, 0.35, 0.35]
                );
                $canvas->page_text(
                    $canvas->get_width() - 115,
                    $canvas->get_height() - 24,
                    'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
                    $font,
                    8.5,
                    [0.2, 0.2, 0.2]
                );
                return $pdf->download('Laporan_Kegiatan_Pegawai.pdf');
            } elseif ($activeTab === 'sp') {
                $export = new \App\Exports\SpExport($request);
                $reports = $export->collection();
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.exports.sp-pdf', compact('reports', 'settings'))->setPaper('a4', 'portrait');
                return $pdf->download('Laporan_Surat_Peringatan.pdf');
            }
            return back()->with('error', 'Tab laporan tidak valid untuk ekspor PDF.');
        }

        return back()->with('error', 'Format tidak valid');
    }
}
