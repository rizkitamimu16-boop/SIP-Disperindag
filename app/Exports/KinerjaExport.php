<?php

namespace App\Exports;

use App\Models\LaporanKegiatan;
use App\Models\Pegawai;
use App\Models\Presensi;
use App\Models\SkorKinerja;
use App\Support\ExportQueryHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KinerjaExport implements FromCollection, WithHeadings, WithMapping, WithColumnWidths, WithStyles
{
    protected $request;
    protected bool $applyPagination;

    public function __construct(Request $request, bool $applyPagination = true)
    {
        $this->request = $request;
        $this->applyPagination = $applyPagination;
    }

    /**
     * Ambil seluruh baris IKP terfilter & tersortir (untuk paginasi web maupun slicing export).
     */
    public function collectionForScreen(): \Illuminate\Support\Collection
    {
        $nowWita = Carbon::now('Asia/Makassar');
        $todayWita = Carbon::today('Asia/Makassar');
        $periodeKinerja = $this->request->get('periode_kinerja', 'bulanan');
        $bidang = $this->request->get('bidang_kinerja');
        $kategori = $this->request->get('kategori_kinerja');
        $search = $this->request->get('search_kinerja');

        $pegawaiQuery = Pegawai::with('riwayatJadwal')->where('status', 'Aktif');
        if ($bidang) {
            $pegawaiQuery->where('bidang', $bidang);
        }
        if ($search) {
            $likeSearch = addcslashes((string) $search, '%_');
            $pegawaiQuery->where(function ($q) use ($likeSearch) {
                $q->where('nama', 'like', "%{$likeSearch}%")
                    ->orWhere('nip', 'like', "%{$likeSearch}%");
            });
        }
        $pegawaiList = $pegawaiQuery->orderBy('nama')->get();
        $pegawaiIds = $pegawaiList->pluck('id');
        $reports = collect();

        if ($periodeKinerja === 'tahunan') {
            $rawYear = $this->request->get('year_kinerja', $nowWita->year);
            $yearKinerja = is_numeric($rawYear) ? (int) $rawYear : (int) $nowWita->year;

            $activeMonths = [];
            for ($m = 1; $m <= 12; $m++) {
                $mKey = sprintf('%04d-%02d', $yearKinerja, $m);
                $monthHasData = Presensi::whereYear('tanggal', $yearKinerja)->whereMonth('tanggal', $m)->exists()
                    || LaporanKegiatan::whereYear('tanggal', $yearKinerja)->whereMonth('tanggal', $m)->exists()
                    || SkorKinerja::where('periode', $mKey)->exists();
                if ($monthHasData) {
                    $activeMonths[] = $mKey;
                }
            }

            if (!empty($activeMonths) && $pegawaiList->isNotEmpty()) {
                $scoresByMonth = [];
                foreach ($activeMonths as $mKey) {
                    $scoresByMonth[$mKey] = $this->resolveMonthScores($pegawaiList, $pegawaiIds, $mKey);
                }

                $attPegawaiIds = Presensi::whereIn('pegawai_id', $pegawaiIds)
                    ->whereYear('tanggal', $yearKinerja)->distinct()->pluck('pegawai_id')->flip();
                $actPegawaiIds = LaporanKegiatan::whereIn('pegawai_id', $pegawaiIds)
                    ->whereYear('tanggal', $yearKinerja)->distinct()->pluck('pegawai_id')->flip();
                $savedPegawaiIds = SkorKinerja::whereIn('pegawai_id', $pegawaiIds)
                    ->where('periode', 'like', "{$yearKinerja}-%")->distinct()->pluck('pegawai_id')->flip();

                $reports = $pegawaiList->map(function ($p) use ($activeMonths, $scoresByMonth, $attPegawaiIds, $actPegawaiIds, $savedPegawaiIds) {
                    if (!$attPegawaiIds->has($p->id) && !$actPegawaiIds->has($p->id) && !$savedPegawaiIds->has($p->id)) {
                        return null;
                    }

                    $values = [];
                    foreach ($activeMonths as $mKey) {
                        $skor = $scoresByMonth[$mKey][$p->id] ?? null;
                        if ($skor !== null) {
                            $values[] = (float) ($skor->nilai_akhir ?? 0);
                        }
                    }
                    $avgScore = !empty($values) ? (array_sum($values) / count($values)) : 0;

                    return (object) [
                        'employee_name' => $p->nama ?? '-',
                        'department'    => $p->bidang ?? '-',
                        'ikp_score'     => round($avgScore, 1),
                        'predikat'      => $this->resolvePredikat($avgScore),
                    ];
                })->filter()->values();
            }
        } elseif ($periodeKinerja === 'rentang') {
            $rawStart = (string) $this->request->get('start_date_kinerja', '');
            $rawEnd = (string) $this->request->get('end_date_kinerja', '');
            $startDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawStart)
                ? $rawStart
                : $nowWita->copy()->startOfMonth()->toDateString();
            $endDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawEnd)
                ? $rawEnd
                : $todayWita->toDateString();

            $startObj = Carbon::parse($startDate, 'Asia/Makassar')->startOfMonth();
            $endObj = Carbon::parse($endDate, 'Asia/Makassar')->startOfMonth();
            if ($startObj->gt($endObj)) {
                [$startObj, $endObj] = [$endObj, $startObj];
                [$startDate, $endDate] = [$endDate, $startDate];
            }

            $months = [];
            for ($cursor = $startObj->copy(); $cursor->lte($endObj) && count($months) < 24; $cursor->addMonth()) {
                $months[] = $cursor->format('Y-m');
            }

            $activeMonths = [];
            foreach ($months as $mKey) {
                [$yPart, $mPart] = explode('-', $mKey);
                $monthHasData = Presensi::whereYear('tanggal', $yPart)->whereMonth('tanggal', $mPart)
                    ->whereBetween('tanggal', [$startDate, $endDate])->exists()
                    || LaporanKegiatan::whereYear('tanggal', $yPart)->whereMonth('tanggal', $mPart)
                        ->whereBetween('tanggal', [$startDate, $endDate])->exists()
                    || SkorKinerja::where('periode', $mKey)->exists();

                if ($monthHasData) {
                    $activeMonths[] = $mKey;
                }
            }

            if (!empty($activeMonths) && $pegawaiList->isNotEmpty()) {
                $scoresByMonth = [];
                foreach ($activeMonths as $mKey) {
                    $scoresByMonth[$mKey] = $this->resolveMonthScores($pegawaiList, $pegawaiIds, $mKey);
                }

                $reports = $pegawaiList->map(function ($p) use ($activeMonths, $scoresByMonth) {
                    $values = [];
                    foreach ($activeMonths as $mKey) {
                        $skor = $scoresByMonth[$mKey][$p->id] ?? null;
                        if ($skor !== null) {
                            $values[] = (float) ($skor->nilai_akhir ?? 0);
                        }
                    }
                    $avgScore = !empty($values) ? (array_sum($values) / count($values)) : 0;

                    return (object) [
                        'employee_name' => $p->nama ?? '-',
                        'department'    => $p->bidang ?? '-',
                        'ikp_score'     => round($avgScore, 1),
                        'predikat'      => $this->resolvePredikat($avgScore),
                    ];
                });
            }
        } else {
            $rawMonth = (string) $this->request->get('month_kinerja', '');
            $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawMonth) ? $rawMonth : $nowWita->format('Y-m');
            $parts = explode('-', $month);
            $y = $parts[0] ?? $nowWita->year;
            $m = $parts[1] ?? $nowWita->month;
            $hasData = Presensi::whereYear('tanggal', $y)->whereMonth('tanggal', $m)->exists()
                || LaporanKegiatan::whereYear('tanggal', $y)->whereMonth('tanggal', $m)->exists()
                || SkorKinerja::where('periode', $month)->exists();

            if ($hasData && $pegawaiList->isNotEmpty()) {
                $monthScores = $this->resolveMonthScores($pegawaiList, $pegawaiIds, $month);
                $reports = $pegawaiList->map(function ($p) use ($monthScores) {
                    $skor = $monthScores[$p->id] ?? null;
                    return (object) [
                        'employee_name' => $p->nama ?? '-',
                        'department'    => $p->bidang ?? '-',
                        'ikp_score'     => $skor->nilai_akhir ?? 0,
                        'predikat'      => $skor->kategori ?? 'Kurang',
                    ];
                });
            }
        }

        if ($kategori && $kategori !== 'semua') {
            $kategoriMap = [
                'sangat_baik' => 'Sangat Baik',
                'baik'        => 'Baik',
                'cukup'       => 'Cukup',
                'kurang'      => 'Kurang',
            ];
            if (isset($kategoriMap[$kategori])) {
                $reports = $reports->where('predikat', $kategoriMap[$kategori])->values();
            }
        }

        [$sortCol, $sortDir] = ExportQueryHelper::resolveSort(
            $this->request,
            'sort_kinerja',
            'dir_kinerja',
            ['employee_name', 'department', 'ikp_score', 'predikat'],
            'employee_name',
            'asc'
        );

        return ExportQueryHelper::sortCollection($reports, $sortCol, $sortDir, 'employee_name');
    }

    public function collection(): \Illuminate\Support\Collection
    {
        $reports = $this->collectionForScreen();

        if (!$this->applyPagination) {
            return $reports;
        }

        return ExportQueryHelper::sliceForPage($reports, $this->request, 'per_page_kinerja', 'page_kinerja', '10');
    }

    /**
     * Ambil skor IKP bulanan terindeks pegawai_id: prioritas skor tersimpan di DB,
     * sisanya dihitung batch secara efisien.
     *
     * @return array<int, SkorKinerja>
     */
    private function resolveMonthScores($pegawaiList, $pegawaiIds, string $monthKey): array
    {
        $cached = SkorKinerja::whereIn('pegawai_id', $pegawaiIds)
            ->where('periode', $monthKey)
            ->get()
            ->keyBy('pegawai_id');

        $uncached = $pegawaiList->filter(fn ($p) => !$cached->has($p->id));
        $live = $uncached->isNotEmpty()
            ? SkorKinerja::calculateBatchScores($uncached, $monthKey)
            : collect();

        $resolved = [];
        foreach ($pegawaiList as $p) {
            $skor = $cached->get($p->id) ?? $live->get($p->id);
            if ($skor !== null) {
                $resolved[$p->id] = $skor;
            }
        }

        return $resolved;
    }

    private function resolvePredikat(float $score): string
    {
        if ($score >= 90) {
            return 'Sangat Baik';
        }
        if ($score >= 80) {
            return 'Baik';
        }
        if ($score >= 70) {
            return 'Cukup';
        }
        return 'Kurang';
    }

    public function headings(): array
    {
        return [
            'Nama Pegawai',
            'Bidang/Unit Kerja',
            'Indeks Kinerja (IKP)',
            'Predikat',
        ];
    }

    public function map($row): array
    {
        return [
            $row->employee_name,
            $row->department,
            $row->ikp_score,
            $row->predikat,
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 32,
            'B' => 28,
            'C' => 22,
            'D' => 18,
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        $highestRow = max(1, $sheet->getHighestRow());
        $sheet->getStyle("A1:D{$highestRow}")->getFont()->setName('Times New Roman')->setSize(10);
        $sheet->getStyle('A1:D1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("A1:D{$highestRow}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getStyle("C2:D{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        return [];
    }
}
