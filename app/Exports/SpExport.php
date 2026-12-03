<?php

namespace App\Exports;

use App\Models\SuratPeringatan;
use App\Support\ExportQueryHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SpExport implements FromCollection, WithHeadings, WithMapping, WithColumnFormatting, WithColumnWidths, WithStyles
{
    protected $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function collectionForScreen(): Collection
    {
        $nowWita = Carbon::now('Asia/Makassar');
        $periodeSp = $this->request->get('periode_sp', 'tahunan');
        $bidang = $this->request->get('bidang_sp');
        $tingkat = $this->request->get('tingkat_sp');
        $search = $this->request->get('search_sp');

        $query = SuratPeringatan::with('pegawai');

        if ($periodeSp === 'bulanan') {
            [$spYear, $spMonth] = ExportQueryHelper::sanitizeYearMonth((string) $this->request->get('month_sp', ''), $nowWita);
            $query->whereYear('tanggal_terbit', $spYear)
                ->whereMonth('tanggal_terbit', $spMonth);
        } elseif ($periodeSp === 'rentang') {
            $start = ExportQueryHelper::sanitizeDate($this->request->get('start_date_sp'));
            $end = ExportQueryHelper::sanitizeDate($this->request->get('end_date_sp'));
            if ($start && $end) {
                $query->whereBetween('tanggal_terbit', [$start, $end]);
            } elseif ($start) {
                $query->whereDate('tanggal_terbit', '>=', $start);
            } elseif ($end) {
                $query->whereDate('tanggal_terbit', '<=', $end);
            }
        } else {
            $rawYear = $this->request->get('year_sp', $nowWita->year);
            $year = is_numeric($rawYear) ? (int) $rawYear : (int) $nowWita->year;
            $query->whereYear('tanggal_terbit', $year);
        }

        if ($bidang) {
            $query->whereHas('pegawai', fn ($q) => $q->where('bidang', $bidang));
        }
        if ($tingkat && $tingkat !== 'semua') {
            $spMap = [
                'sp1'  => ['sp1', 'SP-1', 'SP 1'],
                'sp-1' => ['sp1', 'SP-1', 'SP 1'],
                'sp2'  => ['sp2', 'SP-2', 'SP 2'],
                'sp-2' => ['sp2', 'SP-2', 'SP 2'],
                'sp3'  => ['sp3', 'SP-3', 'SP 3'],
                'sp-3' => ['sp3', 'SP-3', 'SP 3'],
            ];
            $normalizedKey = strtolower((string) $tingkat);
            if (isset($spMap[$normalizedKey])) {
                $query->whereIn('tingkat_sp', $spMap[$normalizedKey]);
            } else {
                $query->where('tingkat_sp', $tingkat);
            }
        }
        if ($search) {
            $likeSp = addcslashes((string) $search, '%_');
            $query->where(function ($q) use ($likeSp) {
                $q->where('nomor_surat', 'like', "%{$likeSp}%")
                    ->orWhereHas('pegawai', function ($pq) use ($likeSp) {
                        $pq->where('nama', 'like', "%{$likeSp}%")
                            ->orWhere('nip', 'like', "%{$likeSp}%");
                    });
            });
        }

        $rows = $query->latest('tanggal_terbit')->latest('id')->get()->map(function ($sp) {
            return (object) [
                'id'            => $sp->id,
                'employee_name' => $sp->pegawai->nama ?? '-',
                'nip'           => $sp->pegawai->nip ?? '-',
                'department'    => $sp->pegawai->bidang ?? '-',
                'sp_level'      => $sp->tingkat_sp,
                'letter_number' => $sp->nomor_surat,
                'date_issued'   => $sp->tanggal_terbit ? Carbon::parse($sp->tanggal_terbit, 'Asia/Makassar')->toDateString() : '',
                'status'        => $sp->status,
            ];
        });

        [$sortCol, $sortDir] = ExportQueryHelper::resolveSort(
            $this->request,
            'sort_sp',
            'dir_sp',
            ['employee_name', 'department', 'sp_level', 'letter_number', 'date_issued', 'status'],
            'date_issued',
            'desc'
        );

        return ExportQueryHelper::sortCollection($rows, $sortCol, $sortDir, 'employee_name');
    }

    public function collection(): Collection
    {
        $rows = $this->collectionForScreen();

        return ExportQueryHelper::sliceForPage($rows, $this->request, 'per_page_sp', 'page_sp', '10');
    }

    public function headings(): array
    {
        return [
            'Nama Pegawai',
            'NIP',
            'Bidang/Unit Kerja',
            'Tingkat SP',
            'Nomor Surat',
            'Tanggal Terbit',
            'Status',
        ];
    }

    public function map($row): array
    {
        $dateStr = '-';
        if (!empty($row->date_issued)) {
            try {
                $dateStr = Carbon::parse($row->date_issued, 'Asia/Makassar')->format('d/m/Y');
            } catch (\Throwable $e) {
                $dateStr = (string) $row->date_issued;
            }
        }

        return [
            $row->employee_name,
            (string) $row->nip,
            $row->department,
            strtoupper((string) $row->sp_level),
            $row->letter_number,
            $dateStr,
            $row->status,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 28,
            'B' => 22,
            'C' => 24,
            'D' => 14,
            'E' => 28,
            'F' => 16,
            'G' => 14,
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        $highestRow = max(1, $sheet->getHighestRow());
        $sheet->getStyle("A1:G{$highestRow}")->getFont()->setName('Times New Roman')->setSize(10);
        $sheet->getStyle("A1:G1")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("A1:G{$highestRow}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getStyle("D2:D{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("F2:G{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        return [];
    }
}
