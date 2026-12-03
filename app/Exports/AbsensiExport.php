<?php

namespace App\Exports;

use App\Models\Pegawai;
use App\Models\PengajuanIzin;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Services\HolidayService;
use App\Services\JadwalKerjaService;
use App\Support\ExportQueryHelper;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AbsensiExport implements FromView, WithStyles, WithColumnWidths
{
    protected Request $request;
    protected bool $applyPagination;
    public string $periode;
    public string $viewName;
    public array $viewData;

    public function __construct(Request $request, bool $applyPagination = true)
    {
        $this->request = $request;
        $this->applyPagination = $applyPagination;
        $this->prepareData();
    }

    protected function prepareData(): void
    {
        $nowWita = Carbon::now('Asia/Makassar');
        $periode = $this->request->get('periode_absensi', 'bulanan');
        $this->periode = $periode;
        $bidang = $this->request->get('bidang_absensi');

        $query = Pegawai::with('riwayatJadwal');
        if ($bidang) {
            $query->where('bidang', $bidang);
        }
        $search = $this->request->get('search_absensi');
        if ($search) {
            $likeSearch = addcslashes((string) $search, '%_');
            $query->where(function ($q) use ($likeSearch) {
                $q->where('nama', 'like', "%{$likeSearch}%")
                    ->orWhere('nip', 'like', "%{$likeSearch}%");
            });
        }
        $pegawaiList = $query->orderBy('nama')->get();
        $pegawaiIds = $pegawaiList->pluck('id');
        $statusAbsensi = strtolower((string) $this->request->get('status_absensi', ''));

        $pengaturan = PengaturanKantor::getPengaturan();
        $holidayService = app(HolidayService::class);
        $currentTimeStr = $nowWita->format('H:i:s');
        $todayDateStr = $nowWita->toDateString();

        if ($periode === 'tahunan') {
            $rawYear = $this->request->get('year_absensi', $nowWita->year);
            $year = is_numeric($rawYear) ? (int) $rawYear : (int) $nowWita->year;
            $attendancesByPegawai = Presensi::whereIn('pegawai_id', $pegawaiIds)
                ->whereYear('tanggal', $year)
                ->get()
                ->groupBy('pegawai_id');

            $reports = $pegawaiList->map(function ($p) use ($year, $todayDateStr, $currentTimeStr, $pengaturan, $attendancesByPegawai) {
                $attendances = $attendancesByPegawai->get($p->id, collect());

                $monthly = [];
                for ($m = 1; $m <= 12; $m++) {
                    $mStr = sprintf('%02d', $m);
                    $monthly[$m] = $attendances->filter(function ($a) use ($year, $mStr) {
                        $tglStr = is_object($a->tanggal) ? $a->tanggal->toDateString() : substr((string) $a->tanggal, 0, 10);
                        return $tglStr >= "{$year}-{$mStr}-01"
                            && $tglStr <= "{$year}-{$mStr}-31"
                            && in_array($a->status, ['Hadir', 'Terlambat', 'WFH'], true);
                    })->count();
                }

                $totalTap = $attendances->filter(function ($a) use ($todayDateStr, $currentTimeStr, $pengaturan) {
                    if ($a->jenis_kehadiran === 'WFH' || in_array($a->status, ['WFH', 'Izin', 'Cuti', 'Sakit', 'Dinas Luar', 'Alpha'], true)) {
                        return false;
                    }
                    $dateStr = is_object($a->tanggal) ? $a->tanggal->toDateString() : substr((string) $a->tanggal, 0, 10);
                    $dateObj = Carbon::parse($dateStr, 'Asia/Makassar');
                    $shiftWindow = JadwalKerjaService::getShiftWindow($pengaturan, $a->shift ?? 'Full Day', false);
                    $batasPulang = $shiftWindow['batas_akhir_pulang'];
                    $isPastDay = ($dateStr < $todayDateStr);
                    $isToday = ($dateStr === $todayDateStr);
                    $isTapCondition = ($isPastDay || ($isToday && !empty($batasPulang) && $currentTimeStr > $batasPulang));

                    return (!empty($a->jam_masuk) && empty($a->jam_pulang) && $isTapCondition);
                })->count();

                return (object) [
                    'pegawai_id'    => $p->id,
                    'employee_name' => $p->nama,
                    'nip'           => $p->nip,
                    'department'    => $p->bidang,
                    'monthly'       => $monthly,
                    'total_hadir'   => $attendances->whereIn('status', ['Hadir', 'Terlambat', 'WFH'])->count(),
                    'total_izin'    => $attendances->whereIn('status', ['Izin', 'Cuti', 'Dinas Luar'])->count(),
                    'total_sakit'   => $attendances->where('status', 'Sakit')->count(),
                    'total_tk'      => $attendances->where('status', 'Alpha')->count(),
                    'total_tl'      => $attendances->where('status', 'Terlambat')->count(),
                    'total_tap'     => $totalTap,
                    'has_cuti'      => $attendances->where('status', 'Cuti')->isNotEmpty(),
                    'has_dl'        => $attendances->where('status', 'Dinas Luar')->isNotEmpty(),
                    'has_izin_only' => $attendances->where('status', 'Izin')->isNotEmpty(),
                    'has_wfh'       => $attendances->filter(fn ($a) => $a->status === 'WFH' || $a->jenis_kehadiran === 'WFH')->isNotEmpty(),
                ];
            });

            if ($statusAbsensi && $statusAbsensi !== 'semua') {
                $reports = $this->filterReportsByStatus($reports, $statusAbsensi, true);
            }

            $reports = $this->applySortAndPagination($reports);

            $this->viewName = 'admin.exports.absensi-tahunan';
            $this->viewData = ['reports' => $reports, 'year' => $year];
            return;
        }

        $weekdayClause = DB::getDriverName() === 'sqlite'
            ? "strftime('%w', tanggal) NOT IN ('0', '6')"
            : 'DAYOFWEEK(tanggal) NOT IN (1, 7)';

        if ($periode === 'rentang') {
            $rawStart = (string) $this->request->get('start_date_absensi', '');
            $rawEnd = (string) $this->request->get('end_date_absensi', '');
            $startDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawStart)
                ? $rawStart
                : $nowWita->copy()->startOfMonth()->toDateString();
            $endDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawEnd)
                ? $rawEnd
                : $todayDateStr;

            $start = Carbon::parse($startDate, 'Asia/Makassar');
            $end = Carbon::parse($endDate, 'Asia/Makassar');
            if ($start->gt($end)) {
                [$start, $end] = [$end, $start];
                [$startDate, $endDate] = [$start->toDateString(), $end->toDateString()];
            }
            $dates = [];
            for ($c = $start->copy(); $c->lte($end); $c->addDay()) {
                $dates[] = $c->copy();
            }

            $activeOfficeDates = Presensi::whereBetween('tanggal', [$startDate, $endDate])
                ->whereRaw($weekdayClause)
                ->distinct('tanggal')
                ->pluck('tanggal')
                ->map(fn ($t) => is_object($t) ? $t->toDateString() : substr((string) $t, 0, 10))
                ->unique()
                ->toArray();

            $attendancesByPegawai = Presensi::whereIn('pegawai_id', $pegawaiIds)
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->get()
                ->groupBy('pegawai_id');

            $izinsByPegawai = PengajuanIzin::whereIn('pegawai_id', $pegawaiIds)
                ->where('status', 'Disetujui')
                ->whereDate('tanggal_selesai', '>=', $startDate)
                ->whereDate('tanggal_mulai', '<=', $endDate)
                ->get()
                ->groupBy('pegawai_id');

            $reports = $pegawaiList->map(function ($p) use ($dates, $todayDateStr, $currentTimeStr, $pengaturan, $activeOfficeDates, $holidayService, $attendancesByPegawai, $izinsByPegawai) {
                return $this->buildEmployeeReport(
                    $p,
                    $dates,
                    fn (Carbon $d) => $d->toDateString(),
                    $attendancesByPegawai->get($p->id, collect()),
                    $izinsByPegawai->get($p->id, collect()),
                    $activeOfficeDates,
                    false,
                    $todayDateStr,
                    $currentTimeStr,
                    $pengaturan,
                    $holidayService
                );
            });

            if ($statusAbsensi && $statusAbsensi !== 'semua') {
                $reports = $this->filterReportsByStatus($reports, $statusAbsensi, false);
            }

            $reports = $this->applySortAndPagination($reports);

            $this->viewName = 'admin.exports.absensi-rentang';
            $this->viewData = [
                'reports'   => $reports,
                'startDate' => $startDate,
                'endDate'   => $endDate,
                'dates'     => $dates,
            ];
            return;
        }

        // Default: Bulanan
        $rawMonth = (string) $this->request->get('month_absensi', '');
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawMonth) ? $rawMonth : $nowWita->format('Y-m');
        $parts = explode('-', $month);
        $year = (int) ($parts[0] ?? $nowWita->year);
        $monthNum = (int) ($parts[1] ?? $nowWita->month);
        $monthStart = sprintf('%04d-%02d-01', $year, $monthNum);
        $monthEnd = Carbon::createFromDate($year, $monthNum, 1, 'Asia/Makassar')->endOfMonth()->toDateString();
        $daysInMonth = Carbon::parse($monthStart, 'Asia/Makassar')->daysInMonth;

        $dates = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dates[] = Carbon::createFromDate($year, $monthNum, $d, 'Asia/Makassar');
        }

        $activeOfficeDates = Presensi::whereYear('tanggal', $year)
            ->whereMonth('tanggal', $monthNum)
            ->whereRaw($weekdayClause)
            ->distinct('tanggal')
            ->pluck('tanggal')
            ->map(fn ($t) => is_object($t) ? $t->toDateString() : substr((string) $t, 0, 10))
            ->unique()
            ->toArray();

        $isPastMonth = ($month < $nowWita->format('Y-m'));

        $attendancesByPegawai = Presensi::whereIn('pegawai_id', $pegawaiIds)
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $monthNum)
            ->get()
            ->groupBy('pegawai_id');

        $izinsByPegawai = PengajuanIzin::whereIn('pegawai_id', $pegawaiIds)
            ->where('status', 'Disetujui')
            ->whereDate('tanggal_selesai', '>=', $monthStart)
            ->whereDate('tanggal_mulai', '<=', $monthEnd)
            ->get()
            ->groupBy('pegawai_id');

        $reports = $pegawaiList->map(function ($p) use ($dates, $todayDateStr, $currentTimeStr, $pengaturan, $activeOfficeDates, $isPastMonth, $holidayService, $attendancesByPegawai, $izinsByPegawai) {
            return $this->buildEmployeeReport(
                $p,
                $dates,
                fn (Carbon $d) => (int) $d->format('j'),
                $attendancesByPegawai->get($p->id, collect()),
                $izinsByPegawai->get($p->id, collect()),
                $activeOfficeDates,
                $isPastMonth,
                $todayDateStr,
                $currentTimeStr,
                $pengaturan,
                $holidayService
            );
        });

        if ($statusAbsensi && $statusAbsensi !== 'semua') {
            $reports = $this->filterReportsByStatus($reports, $statusAbsensi, false);
        }

        $reports = $this->applySortAndPagination($reports);

        $this->viewName = 'admin.exports.absensi-bulanan';
        $this->viewData = [
            'reports'     => $reports,
            'month'       => $month,
            'year'        => $year,
            'monthNum'    => $monthNum,
            'daysInMonth' => $daysInMonth,
        ];
    }

    /**
     * Susun kode harian & rekapitulasi absensi pegawai secara konsisten untuk mode Bulanan dan Rentang.
     */
    private function buildEmployeeReport(
        Pegawai $pegawai,
        array $dates,
        callable $keyResolver,
        $attendances,
        $approvedIzins,
        array $activeOfficeDates,
        bool $isPastMonth,
        string $todayDateStr,
        string $currentTimeStr,
        PengaturanKantor $pengaturan,
        HolidayService $holidayService
    ): object {
        $daily = [];
        $fdCount = 0;
        $spCount = 0;
        $ssCount = 0;
        $sjCount = 0;
        $hCount = 0;
        $sCount = 0;
        $iCount = 0;
        $tkCount = 0;
        $tlCount = 0;
        $tapCount = 0;

        foreach ($dates as $dateObj) {
            $colKey = $keyResolver($dateObj);
            $dateStr = $dateObj->toDateString();
            $isPastDay = ($dateStr < $todayDateStr);
            $isToday = ($dateStr === $todayDateStr);

            $schedule = JadwalKerjaService::resolveForDate($pegawai, $dateStr);
            $isHoliday = $holidayService->isHoliday($dateStr);
            $isScheduledWorkDay = in_array((int) $dateObj->dayOfWeekIso, $schedule['hari_kerja'], true);

            if ($isHoliday || !$isScheduledWorkDay) {
                $daily[$colKey] = '-';
                continue;
            }

            $att = $attendances->first(function ($a) use ($dateStr) {
                if (is_object($a->tanggal)) {
                    return $a->tanggal->toDateString() === $dateStr;
                }
                return str_starts_with((string) $a->tanggal, $dateStr);
            });

            $matchingIzin = $approvedIzins->first(function ($iz) use ($dateStr) {
                $start = is_object($iz->tanggal_mulai) ? $iz->tanggal_mulai->toDateString() : substr((string) $iz->tanggal_mulai, 0, 10);
                $end = is_object($iz->tanggal_selesai) ? $iz->tanggal_selesai->toDateString() : substr((string) $iz->tanggal_selesai, 0, 10);
                return $dateStr >= $start && $dateStr <= $end;
            });

            if ($att) {
                $isDispensation = in_array($att->status, ['Sakit', 'Izin', 'Cuti', 'Dinas Luar', 'Alpha'], true);
                $shift = $att->shift ?: $schedule['shift'];
                $shiftWindow = JadwalKerjaService::getShiftWindow($pengaturan, $shift, false);
                $shiftSuffix = $shiftWindow['kode_shift'];
                $effectiveBatasAkhirPulang = $shiftWindow['batas_akhir_pulang'];

                $isTapCondition = ($isPastDay || ($isToday && !empty($effectiveBatasAkhirPulang) && $currentTimeStr > $effectiveBatasAkhirPulang));
                $isLate = !$isDispensation && ($att->status === 'Terlambat');
                $isTap = !$isDispensation
                    && $att->jenis_kehadiran !== 'WFH'
                    && $att->status !== 'WFH'
                    && !empty($att->jam_masuk)
                    && empty($att->jam_pulang)
                    && $isTapCondition;

                if ($isLate) {
                    $tlCount++;
                }
                if ($isTap) {
                    $tapCount++;
                }

                if ($att->status === 'Sakit') {
                    $daily[$colKey] = 'S';
                    $sCount++;
                } elseif ($att->status === 'Izin') {
                    $daily[$colKey] = 'I';
                    $iCount++;
                } elseif ($att->status === 'Cuti') {
                    $daily[$colKey] = 'C';
                    $iCount++;
                } elseif ($att->status === 'Dinas Luar') {
                    $daily[$colKey] = 'DL';
                    $iCount++;
                } elseif ($att->status === 'Alpha') {
                    $daily[$colKey] = 'TK';
                    $tkCount++;
                } elseif ($att->jenis_kehadiran === 'Mengaji Jumat') {
                    $hCount++;
                    $this->incrementShiftCount($shift, $fdCount, $spCount, $ssCount, $sjCount);
                    $daily[$colKey] = "MGJ-{$shiftSuffix}";
                } elseif ($att->status === 'WFH' || $att->jenis_kehadiran === 'WFH') {
                    $hCount++;
                    $this->incrementShiftCount($shift, $fdCount, $spCount, $ssCount, $sjCount);
                    $daily[$colKey] = "WFH-{$shiftSuffix}";
                } elseif (in_array($att->status, ['Hadir', 'Terlambat'], true) || !empty($att->jam_masuk)) {
                    $hCount++;
                    $this->incrementShiftCount($shift, $fdCount, $spCount, $ssCount, $sjCount);

                    if ($isLate && $isTap) {
                        $daily[$colKey] = "TL-{$shiftSuffix}";
                    } elseif ($isTap) {
                        $daily[$colKey] = "TAP-{$shiftSuffix}";
                    } elseif ($isLate) {
                        $daily[$colKey] = "TL-{$shiftSuffix}";
                    } else {
                        $daily[$colKey] = "H-{$shiftSuffix}";
                    }
                } else {
                    $daily[$colKey] = substr((string) $att->status, 0, 4);
                }
            } elseif ($matchingIzin) {
                if ($matchingIzin->jenis === 'Sakit') {
                    $daily[$colKey] = 'S';
                    $sCount++;
                } elseif ($matchingIzin->jenis === 'Cuti') {
                    $daily[$colKey] = 'C';
                    $iCount++;
                } elseif ($matchingIzin->jenis === 'Dinas Luar') {
                    $daily[$colKey] = 'DL';
                    $iCount++;
                } else {
                    $daily[$colKey] = 'I';
                    $iCount++;
                }
            } else {
                $wasActiveWorkDay = in_array($dateStr, $activeOfficeDates, true) || ($isPastMonth && $isPastDay);
                if ($wasActiveWorkDay && $isPastDay) {
                    $daily[$colKey] = 'TK';
                    $tkCount++;
                } else {
                    $daily[$colKey] = '-';
                }
            }
        }

        return (object) [
            'employee_name' => $pegawai->nama,
            'nip'           => $pegawai->nip,
            'department'    => $pegawai->bidang,
            'daily'         => $daily,
            'fd'            => $fdCount,
            'sp'            => $spCount,
            'ss'            => $ssCount,
            'sj'            => $sjCount,
            'total_h'       => $hCount,
            'total_hadir'   => $hCount,
            'hadir'         => $hCount,
            's'             => $sCount,
            'i'             => $iCount,
            'tk'            => $tkCount,
            'tl'            => $tlCount,
            'tap'           => $tapCount,
        ];
    }

    /**
     * Terapkan sorting tervalidasi dan pemotongan halaman aktif agar export identik dengan tabel web.
     */
    private function applySortAndPagination(\Illuminate\Support\Collection $reports): \Illuminate\Support\Collection
    {
        [$sortCol, $sortDir] = ExportQueryHelper::resolveSort(
            $this->request,
            'sort_absensi',
            'dir_absensi',
            ['employee_name', 'nip', 'department', 'total_hadir'],
            'employee_name',
            'asc'
        );

        $sorted = ExportQueryHelper::sortCollection($reports, $sortCol, $sortDir, 'employee_name');

        if (!$this->applyPagination) {
            return $sorted;
        }

        return ExportQueryHelper::sliceForPage($sorted, $this->request, 'per_page_absensi', 'page_absensi', '10');
    }

    private function incrementShiftCount(string $shift, int &$fd, int &$sp, int &$ss, int &$sj): void
    {
        if ($shift === 'Pagi') {
            $sp++;
        } elseif ($shift === 'Siang') {
            $ss++;
        } elseif ($shift === 'Jumat') {
            $sj++;
        } else {
            $fd++;
        }
    }

    private function filterReportsByStatus($reports, string $statusAbsensi, bool $isTahunan)
    {
        return $reports->filter(function ($row) use ($statusAbsensi, $isTahunan) {
            if ($isTahunan) {
                return match ($statusAbsensi) {
                    'hadir'      => $row->total_hadir > 0,
                    'terlambat'  => $row->total_tl > 0,
                    'alpha'      => $row->total_tk > 0,
                    'sakit'      => $row->total_sakit > 0,
                    'izin'       => $row->has_izin_only,
                    'cuti'       => $row->has_cuti,
                    'dinas_luar' => $row->has_dl,
                    'wfh'        => $row->has_wfh,
                    default      => true,
                };
            }

            $daily = collect($row->daily ?? []);
            return match ($statusAbsensi) {
                'hadir'      => $row->total_h > 0,
                'terlambat'  => $row->tl > 0,
                'alpha'      => $row->tk > 0,
                'sakit'      => $row->s > 0,
                'izin'       => $daily->contains('I'),
                'cuti'       => $daily->contains('C'),
                'dinas_luar' => $daily->contains('DL'),
                'wfh'        => $daily->contains(fn ($v) => str_starts_with((string) $v, 'WFH')),
                default      => true,
            };
        })->values();
    }

    public function view(): View
    {
        return view($this->viewName, array_merge($this->viewData, [
            'isExcel'  => true,
            'settings' => PengaturanKantor::getPengaturan(),
        ]));
    }

    public function columnWidths(): array
    {
        $widths = [
            'A' => 6,
            'B' => 32,
            'C' => 24,
        ];

        if ($this->periode === 'tahunan') {
            $widths['D'] = 22;
            for ($col = 5; $col <= 16; $col++) {
                $widths[Coordinate::stringFromColumnIndex($col)] = 6;
            }
            for ($col = 17; $col <= 22; $col++) {
                $widths[Coordinate::stringFromColumnIndex($col)] = 7;
            }
        } elseif ($this->periode === 'rentang') {
            $numDates = count($this->viewData['dates'] ?? []);
            for ($i = 0; $i < $numDates; $i++) {
                $widths[Coordinate::stringFromColumnIndex(4 + $i)] = 7.5;
            }
            for ($j = 0; $j < 10; $j++) {
                $widths[Coordinate::stringFromColumnIndex(4 + $numDates + $j)] = 7;
            }
        } else {
            $daysInMonth = $this->viewData['daysInMonth'] ?? 30;
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $widths[Coordinate::stringFromColumnIndex(3 + $d)] = 7.5;
            }
            for ($j = 1; $j <= 10; $j++) {
                $widths[Coordinate::stringFromColumnIndex(3 + $daysInMonth + $j)] = 7;
            }
        }

        return $widths;
    }

    public function styles(Worksheet $sheet): ?array
    {
        $highestRow = $sheet->getHighestRow();
        $highestCol = $sheet->getHighestColumn();
        $reportCount = count($this->viewData['reports'] ?? []);
        $dataEndRow = 6 + max($reportCount, 1);

        $sheet->getStyle("A1:{$highestCol}{$highestRow}")->getFont()->setName('Times New Roman')->setSize(9.5);
        $sheet->getStyle("C5:C{$dataEndRow}")->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT);

        $sheet->getStyle("A5:{$highestCol}6")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9.5],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
        ]);

        if ($this->periode === 'bulanan') {
            $daysInMonth = $this->viewData['daysInMonth'] ?? 30;
            $rekapStartCol = Coordinate::stringFromColumnIndex(3 + $daysInMonth + 1);
            $sheet->getStyle("{$rekapStartCol}5:{$highestCol}6")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            ]);

            $year = $this->viewData['year'] ?? (int) Carbon::now('Asia/Makassar')->year;
            $monthNum = $this->viewData['monthNum'] ?? (int) Carbon::now('Asia/Makassar')->month;

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dateObj = Carbon::createFromDate($year, $monthNum, $d, 'Asia/Makassar');
                if ($dateObj->isWeekend()) {
                    $colLetter = Coordinate::stringFromColumnIndex(3 + $d);
                    $sheet->getStyle("{$colLetter}6")->applyFromArray([
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEE2E2']],
                        'font' => ['color' => ['rgb' => 'DC2626'], 'bold' => true],
                    ]);
                    $sheet->getStyle("{$colLetter}7:{$colLetter}{$dataEndRow}")->applyFromArray([
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEF2F2']],
                        'font' => ['color' => ['rgb' => 'DC2626']],
                    ]);
                }
            }
        } elseif ($this->periode === 'rentang') {
            $dates = $this->viewData['dates'] ?? [];
            foreach ($dates as $idx => $dateObj) {
                if ($dateObj->isWeekend()) {
                    $colLetter = Coordinate::stringFromColumnIndex(4 + $idx);
                    $sheet->getStyle("{$colLetter}6")->applyFromArray([
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEE2E2']],
                        'font' => ['color' => ['rgb' => 'DC2626'], 'bold' => true],
                    ]);
                    $sheet->getStyle("{$colLetter}7:{$colLetter}{$dataEndRow}")->applyFromArray([
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEF2F2']],
                        'font' => ['color' => ['rgb' => 'DC2626']],
                    ]);
                }
            }
        }

        $sheet->getStyle("A5:{$highestCol}{$dataEndRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => '444444'],
                ],
            ],
        ]);

        if ($reportCount > 0) {
            $sheet->getStyle("A7:A{$dataEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B7:B{$dataEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("C7:C{$dataEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D7:{$highestCol}{$dataEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        } else {
            $sheet->getStyle("A7:{$highestCol}7")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet->getRowDimension(5)->setRowHeight(22);
        $sheet->getRowDimension(6)->setRowHeight(20);
        for ($r = 7; $r <= $dataEndRow; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(19);
        }

        return [];
    }
}
