<?php

namespace App\Exports;

use App\Models\LaporanKegiatan;
use App\Support\ExportQueryHelper;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KegiatanExport implements FromCollection, WithHeadings, WithMapping, WithColumnWidths, WithStyles
{
    protected $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * Bangun query terfilter untuk laporan kegiatan (dipakai bersama oleh Excel & PDF).
     */
    protected function buildFilteredQuery(): Builder
    {
        $nowWita = Carbon::now('Asia/Makassar');
        $todayWita = Carbon::today('Asia/Makassar');
        $periodeKegiatan = $this->request->get('periode_kegiatan', 'rentang');
        $bidang = $this->request->get('bidang_kegiatan');
        $status = $this->request->get('status_kegiatan');
        $pegawaiId = $this->request->get('pegawai_id') ?? $this->request->get('pegawai_kegiatan');

        $query = LaporanKegiatan::with('pegawai');

        $validMonth = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $this->request->get('month_kegiatan', ''))
            ? (string) $this->request->get('month_kegiatan')
            : $nowWita->format('Y-m');
        $validDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->request->get('date_kegiatan', ''))
            ? (string) $this->request->get('date_kegiatan')
            : null;
        $validStart = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->request->get('start_date_kegiatan', ''))
            ? (string) $this->request->get('start_date_kegiatan')
            : $nowWita->copy()->startOfMonth()->toDateString();
        $validEnd = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->request->get('end_date_kegiatan', ''))
            ? (string) $this->request->get('end_date_kegiatan')
            : $todayWita->toDateString();

        if ($periodeKegiatan === 'bulanan') {
            $parts = explode('-', $validMonth);
            $y = (int) ($parts[0] ?? $nowWita->year);
            $m = (int) ($parts[1] ?? $nowWita->month);
            $query->whereYear('tanggal', $y)->whereMonth('tanggal', $m);
        } elseif ($periodeKegiatan === 'tahunan') {
            $rawYear = $this->request->get('year_kegiatan', $nowWita->year);
            $y = is_numeric($rawYear) ? (int) $rawYear : $nowWita->year;
            $query->whereYear('tanggal', $y);
        } elseif ($validDate) {
            $query->whereDate('tanggal', $validDate);
        } else {
            $query->whereDate('tanggal', '>=', $validStart)->whereDate('tanggal', '<=', $validEnd);
        }

        if ($pegawaiId !== null && $pegawaiId !== '' && is_numeric($pegawaiId)) {
            $query->where('pegawai_id', (int) $pegawaiId);
        }

        if ($bidang) {
            $query->whereHas('pegawai', function ($q) use ($bidang) {
                $q->where('bidang', $bidang);
            });
        }

        if ($status && $status !== 'semua') {
            if ($status === 'menunggu') {
                $query->where('status_verifikasi', 'Menunggu Review');
            } elseif ($status === 'disetujui') {
                $query->where('status_verifikasi', 'Disetujui');
            } elseif ($status === 'ditolak') {
                $query->where('status_verifikasi', 'Ditolak');
            } else {
                $query->where('status_verifikasi', ucfirst($status));
            }
        }

        $search = $this->request->get('search_kegiatan');
        if ($search) {
            $likeSearch = addcslashes((string) $search, '%_');
            $query->where(function ($q) use ($likeSearch) {
                $q->where('nama_kegiatan', 'like', "%{$likeSearch}%")
                    ->orWhere('deskripsi', 'like', "%{$likeSearch}%")
                    ->orWhereHas('pegawai', function ($pq) use ($likeSearch) {
                        $pq->where('nama', 'like', "%{$likeSearch}%")
                            ->orWhere('nip', 'like', "%{$likeSearch}%");
                    });
            });
        }

        return $query;
    }

    /**
     * Ambil seluruh baris terfilter dan tersortir (sinkron untuk tampilan web & slicing export).
     */
    public function collectionForScreen(): Collection
    {
        $rows = $this->buildFilteredQuery()->get()->map(function ($act) {
            $rawDate = $act->tanggal ? Carbon::parse($act->tanggal, 'Asia/Makassar') : null;
            $rawDesc = trim((string) ($act->deskripsi ?? ''));
            $rawTitle = trim((string) ($act->nama_kegiatan ?? '-'));

            return (object) [
                'id'             => (int) $act->id,
                'pegawai_id'     => (int) ($act->pegawai_id ?? 0),
                'employee_name'  => trim((string) ($act->pegawai->nama ?? '-')),
                'nip'            => trim((string) ($act->pegawai->nip ?? '-')),
                'bidang'         => trim((string) ($act->pegawai->bidang ?? '-')),
                'date'           => $rawDate ? $rawDate->toDateString() : '-',
                'date_formatted' => $rawDate ? $rawDate->format('d/m/Y') : '-',
                'waktu_kirim'    => $act->waktu_kirim ?? null,
                'activity_name'  => $rawTitle,
                'description'    => $rawDesc !== '' && $rawDesc !== $rawTitle ? $rawDesc : null,
                'status'         => strtolower((string) $act->status_verifikasi),
                'status_label'   => (string) $act->status_verifikasi,
            ];
        });

        [$sortCol, $sortDir] = ExportQueryHelper::resolveSort(
            $this->request,
            'sort_kegiatan',
            'dir_kegiatan',
            ['employee_name', 'date', 'activity_name', 'status'],
            'date',
            'desc'
        );

        $descending = $sortDir === 'desc';

        return $rows->sort(function ($a, $b) use ($sortCol, $descending) {
            $valA = mb_strtolower(trim((string) ($a->{$sortCol} ?? '')), 'UTF-8');
            $valB = mb_strtolower(trim((string) ($b->{$sortCol} ?? '')), 'UTF-8');
            $cmp = strcmp($valA, $valB);
            if ($descending) {
                $cmp = -$cmp;
            }
            if ($cmp !== 0) {
                return $cmp;
            }

            // Tie-breaker deterministik: tanggal desc, waktu_kirim desc, id desc
            $dateCmp = strcmp((string) $b->date, (string) $a->date);
            if ($dateCmp !== 0) {
                return $dateCmp;
            }

            return $b->id <=> $a->id;
        })->values();
    }

    public function collection(): Collection
    {
        $sorted = $this->collectionForScreen();

        return ExportQueryHelper::sliceForPage($sorted, $this->request, 'per_page_kegiatan', 'page_kegiatan', '10');
    }

    /**
     * Ambil data laporan kegiatan terkelompok per pegawai untuk export PDF:
     * - Menerapkan filter, sorting, per_page, dan halaman aktif yang sama dengan tampilan tabel web.
     * - Kelompok pegawai diurutkan alfabetis A-Z berdasarkan nama pegawai.
     * - Kegiatan di dalam tiap kelompok diurutkan tanggal terbaru ke terlama, lalu waktu/ID desc.
     *
     * @return Collection<int, object>
     */
    public function groupedForPdf(): Collection
    {
        $visibleRows = $this->collection();

        return $visibleRows
            ->groupBy(fn ($row) => (int) ($row->pegawai_id ?? 0))
            ->map(function (Collection $items, int $pegawaiId) {
                $first = $items->first();
                $sortedItems = $items->sort(function ($a, $b) {
                    $dateA = (string) ($a->date ?? '0000-00-00');
                    $dateB = (string) ($b->date ?? '0000-00-00');
                    if ($dateA !== $dateB) {
                        return strcmp($dateB, $dateA);
                    }

                    $timeA = !empty($a->waktu_kirim) ? (string) $a->waktu_kirim : '00:00:00';
                    $timeB = !empty($b->waktu_kirim) ? (string) $b->waktu_kirim : '00:00:00';
                    if ($timeA !== $timeB) {
                        return strcmp($timeB, $timeA);
                    }

                    return ((int) $b->id) <=> ((int) $a->id);
                })->values();

                return (object) [
                    'pegawai_id'    => $pegawaiId,
                    'employee_name' => $first->employee_name ?? '-',
                    'nip'           => $first->nip ?? '-',
                    'bidang'        => $first->bidang ?? '-',
                    'activities'    => $sortedItems,
                ];
            })
            ->sort(function ($a, $b) {
                $nameCmp = strcmp(
                    mb_strtolower($a->employee_name, 'UTF-8'),
                    mb_strtolower($b->employee_name, 'UTF-8')
                );

                return $nameCmp !== 0 ? $nameCmp : ($a->pegawai_id <=> $b->pegawai_id);
            })
            ->values();
    }

    /**
     * Hitung lebar kolom Hybrid Dynamic Width (dalam satuan pt) berbasis pengukuran FontMetrics DomPDF:
     * - Kolom No & Tanggal menyesuaikan konten aktual dengan batas min/max ketat.
     * - Kolom Status menyesuaikan teks status terpanjang pada dataset (dengan batas wajar agar tidak mengalahkan Uraian Tugas).
     * - Kolom Uraian Tugas menerima seluruh sisa ruang halaman A4 Landscape (auto).
     *
     * @return array{
     *   no_pt: float,
     *   tanggal_pt: float,
     *   status_pt: float,
     *   status_nowrap: bool,
     *   uraian_estimated_pt: float,
     *   page_printable_pt: float
     * }
     */
    public static function computeHybridColumnWidths(Collection $groupedReports): array
    {
        $fontSizePt = 9.5;
        $printableWidthPt = 773.86; // A4 Landscape (841.89pt) - margin kiri/kanan 24mm (68.03pt)
        $cellPaddingAndBorderPt = 11.25; // padding 5px (~3.75pt)*2 + border 0.75pt + buffer

        $totalActivities = max(1, (int) $groupedReports->sum(fn ($g) => $g->activities->count()));
        $widestNumberStr = (string) $totalActivities;

        $longestDateStr = '28/11/2026';
        $statusCandidates = ['Status'];
        foreach ($groupedReports as $group) {
            foreach ($group->activities as $act) {
                $dStr = (string) ($act->date_formatted ?? '');
                if (strlen($dStr) > strlen($longestDateStr)) {
                    $longestDateStr = $dStr;
                }
                $sStr = trim((string) ($act->status_label ?? ''));
                if ($sStr !== '') {
                    $statusCandidates[$sStr] = $sStr;
                }
            }
        }

        $measure = self::buildTextMeasurer($fontSizePt);

        // 1. Kolom No: cukup untuk header "No" dan angka terlebar (mis. "1" vs "100")
        $rawNoWidth = max($measure('No', true), $measure($widestNumberStr, false)) + 4.5;
        $noContentPt = round(min(38.0, max(16.0, $rawNoWidth)), 2);

        // 2. Kolom Tanggal: cukup untuk header "Tanggal" dan format DD/MM/YYYY tanpa wrapping
        $rawTanggalWidth = max($measure('Tanggal', true), $measure($longestDateStr, false)) + 5.5;
        $tanggalContentPt = round(min(64.0, max(48.0, $rawTanggalWidth)), 2);

        // 3. Kolom Status: menyesuaikan teks status terpanjang pada data dengan batas maksimum proporsional
        $maxStatusTextPt = $measure('Status', true);
        foreach ($statusCandidates as $statusLabel) {
            $maxStatusTextPt = max($maxStatusTextPt, $measure($statusLabel, true));
        }
        $rawStatusWidth = $maxStatusTextPt + 6.5;
        $statusCapPt = 98.0;
        $statusContentPt = round(min($statusCapPt, max(42.0, $rawStatusWidth)), 2);
        $statusNowrap = $rawStatusWidth <= $statusCapPt;

        // 4. Estimasi sisa ruang untuk Kolom Uraian Tugas (prioritas)
        $usedBoxWidthPt = ($noContentPt + $cellPaddingAndBorderPt)
            + ($tanggalContentPt + $cellPaddingAndBorderPt)
            + ($statusContentPt + $cellPaddingAndBorderPt);
        $uraianEstimatedPt = round(max(450.0, $printableWidthPt - $usedBoxWidthPt), 2);

        return [
            'no_pt'               => $noContentPt,
            'tanggal_pt'          => $tanggalContentPt,
            'status_pt'           => $statusContentPt,
            'status_nowrap'       => $statusNowrap,
            'uraian_estimated_pt' => $uraianEstimatedPt,
            'page_printable_pt'   => $printableWidthPt,
        ];
    }

    /**
     * Bangun closure pengukur lebar teks menggunakan FontMetrics DomPDF (Times New Roman).
     */
    private static function buildTextMeasurer(float $fontSizePt): \Closure
    {
        try {
            $dompdf = new \Dompdf\Dompdf(['defaultFont' => 'Times New Roman']);
            $fm = $dompdf->getFontMetrics();
            $normalFont = $fm->getFont('Times New Roman', 'normal');
            $boldFont = $fm->getFont('Times New Roman', 'bold');

            return static function (string $text, bool $bold = false) use ($fm, $normalFont, $boldFont, $fontSizePt): float {
                $font = $bold ? $boldFont : $normalFont;
                return (float) $fm->getTextWidth($text, $font, $fontSizePt);
            };
        } catch (\Throwable $e) {
            // Fallback konservatif berbasis rata-rata lebar karakter jika FontMetrics gagal diinisialisasi
            return static fn (string $text, bool $bold = false): float => mb_strlen($text, 'UTF-8') * ($bold ? 5.6 : 5.2);
        }
    }

    public function headings(): array
    {
        return [
            'Nama Pegawai',
            'Tanggal',
            'Uraian Tugas',
            'Status',
        ];
    }

    public function map($row): array
    {
        $formattedDate = $row->date;
        if (!empty($row->date) && $row->date !== '-') {
            try {
                $formattedDate = Carbon::parse($row->date, 'Asia/Makassar')->format('d/m/Y');
            } catch (\Throwable $e) {
                $formattedDate = $row->date;
            }
        }

        return [
            $row->employee_name,
            $formattedDate,
            $row->activity_name,
            ucfirst($row->status),
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 28,
            'B' => 15,
            'C' => 48,
            'D' => 16,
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
        $sheet->getStyle("B2:B{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("C2:C{$highestRow}")->getAlignment()->setWrapText(true);
        $sheet->getStyle("D2:D{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        return [];
    }
}
