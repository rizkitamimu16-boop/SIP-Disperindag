<?php

namespace App\Models;

use App\Services\HolidayService;
use App\Services\JadwalKerjaService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SkorKinerja extends Model
{
    use HasFactory;

    protected $table = 'skor_kinerja';

    protected $fillable = [
        'pegawai_id',
        'periode',
        'nilai_kehadiran',
        'nilai_produktivitas',
        'nilai_kualitas',
        'bobot_kehadiran',
        'bobot_produktivitas',
        'bobot_kualitas',
        'nilai_akhir',
        'kategori',
        'status',
        'rekomendasi_kontrak',
    ];

    protected function casts(): array
    {
        return [
            'nilai_kehadiran'     => 'float',
            'nilai_produktivitas' => 'float',
            'nilai_kualitas'      => 'float',
            'bobot_kehadiran'     => 'float',
            'bobot_produktivitas' => 'float',
            'bobot_kualitas'      => 'float',
            'nilai_akhir'         => 'float',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function employee(): BelongsTo
    {
        return $this->pegawai();
    }

    public function getPredikatAttribute(): ?string
    {
        return $this->kategori;
    }

    /**
     * Hitung skor IKP secara akurat berdasarkan bobot (60/25/15),
     * tanpa pengurangan poin otomatis TAP (-2), tanpa menyamakan kualitas=produktivitas,
     * dan tetap menjaga akurasi kebijakan WFH Jumat & hari kerja pegawai.
     */
    public static function calculateLiveScore(int $pegawaiId, string $periode): self
    {
        $pegawai = Pegawai::with('riwayatJadwal')->find($pegawaiId);
        $pengaturan = PengaturanKantor::getPengaturan();
        $holidayService = app(HolidayService::class);

        if (strlen($periode) === 10) {
            $carbonDate = Carbon::parse($periode, 'Asia/Makassar');
            $targetDate = $carbonDate->toDateString();

            $presensi = Presensi::where('pegawai_id', $pegawaiId)
                ->whereDate('tanggal', $targetDate)
                ->first();

            $izin = PengajuanIzin::where('pegawai_id', $pegawaiId)
                ->where('status', 'Disetujui')
                ->whereDate('tanggal_mulai', '<=', $targetDate)
                ->whereDate('tanggal_selesai', '>=', $targetDate)
                ->first();

            $kegiatans = LaporanKegiatan::where('pegawai_id', $pegawaiId)
                ->whereDate('tanggal', $targetDate)
                ->get();

            return self::computeDailyScore($pegawaiId, $pegawai, $periode, $carbonDate, $presensi, $izin, $kegiatans, $pengaturan, $holidayService);
        }

        $periodDate = Carbon::parse($periode . '-01', 'Asia/Makassar');
        $year = $periodDate->year;
        $month = $periodDate->month;

        $systemActiveRawDates = self::fetchSystemActiveDatesForMonth($year, $month, $holidayService);

        $presensiList = Presensi::where('pegawai_id', $pegawaiId)
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->get()
            ->keyBy(fn ($p) => Carbon::parse($p->tanggal, 'Asia/Makassar')->toDateString());

        $allKegiatan = LaporanKegiatan::where('pegawai_id', $pegawaiId)
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->get();

        return self::computeMonthlyScore($pegawaiId, $pegawai, $periode, $systemActiveRawDates, $presensiList, $allKegiatan, $pengaturan, $holidayService);
    }

    /**
     * Hitung skor IKP untuk banyak pegawai sekaligus tanpa N+1 query (mode bulanan atau harian).
     *
     * @param iterable<int, Pegawai> $pegawais
     * @return Collection<int, self>
     */
    public static function calculateBatchScores(iterable $pegawais, string $periode): Collection
    {
        $pegawaiCollection = collect($pegawais);
        if ($pegawaiCollection->isEmpty()) {
            return collect();
        }

        $pegawaiIds = $pegawaiCollection->pluck('id')->all();
        $pengaturan = PengaturanKantor::getPengaturan();
        $holidayService = app(HolidayService::class);
        $results = collect();

        if (strlen($periode) === 10) {
            $carbonDate = Carbon::parse($periode, 'Asia/Makassar');
            $targetDate = $carbonDate->toDateString();

            $presensiByPegawai = Presensi::whereIn('pegawai_id', $pegawaiIds)
                ->whereDate('tanggal', $targetDate)
                ->get()
                ->keyBy('pegawai_id');

            $izinByPegawai = PengajuanIzin::whereIn('pegawai_id', $pegawaiIds)
                ->where('status', 'Disetujui')
                ->whereDate('tanggal_mulai', '<=', $targetDate)
                ->whereDate('tanggal_selesai', '>=', $targetDate)
                ->get()
                ->keyBy('pegawai_id');

            $kegiatanByPegawai = LaporanKegiatan::whereIn('pegawai_id', $pegawaiIds)
                ->whereDate('tanggal', $targetDate)
                ->get()
                ->groupBy('pegawai_id');

            foreach ($pegawaiCollection as $pegawai) {
                $scoreData = self::computeDailyScore(
                    $pegawai->id,
                    $pegawai,
                    $periode,
                    $carbonDate,
                    $presensiByPegawai->get($pegawai->id),
                    $izinByPegawai->get($pegawai->id),
                    $kegiatanByPegawai->get($pegawai->id, collect()),
                    $pengaturan,
                    $holidayService
                );
                $scoreData->setRelation('pegawai', $pegawai);
                $results->put($pegawai->id, $scoreData);
            }

            return $results;
        }

        $periodDate = Carbon::parse($periode . '-01', 'Asia/Makassar');
        $year = $periodDate->year;
        $month = $periodDate->month;
        $systemActiveRawDates = self::fetchSystemActiveDatesForMonth($year, $month, $holidayService);

        $presensiGrouped = Presensi::whereIn('pegawai_id', $pegawaiIds)
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->get()
            ->groupBy('pegawai_id');

        $kegiatanGrouped = LaporanKegiatan::whereIn('pegawai_id', $pegawaiIds)
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->get()
            ->groupBy('pegawai_id');

        foreach ($pegawaiCollection as $pegawai) {
            $presensiList = $presensiGrouped->get($pegawai->id, collect())
                ->keyBy(fn ($p) => Carbon::parse($p->tanggal, 'Asia/Makassar')->toDateString());
            $kegiatans = $kegiatanGrouped->get($pegawai->id, collect());

            $scoreData = self::computeMonthlyScore(
                $pegawai->id,
                $pegawai,
                $periode,
                $systemActiveRawDates,
                $presensiList,
                $kegiatans,
                $pengaturan,
                $holidayService
            );
            $scoreData->setRelation('pegawai', $pegawai);
            $results->put($pegawai->id, $scoreData);
        }

        return $results;
    }

    /**
     * Hitung tren harian batch (3 query total untuk seluruh rentang tanggal) & abaikan hari libur dari rata-rata.
     *
     * @param iterable<int, Pegawai> $pegawais
     * @param array<int, string> $dateKeys
     * @return array<int, float|null>
     */
    public static function calculateBatchDailyTrendScores(iterable $pegawais, array $dateKeys): array
    {
        $pegawaiCollection = collect($pegawais);
        if ($pegawaiCollection->isEmpty() || empty($dateKeys)) {
            return array_fill(0, count($dateKeys), null);
        }

        $pegawaiIds = $pegawaiCollection->pluck('id')->all();
        $minDate = min($dateKeys);
        $maxDate = max($dateKeys);
        $pengaturan = PengaturanKantor::getPengaturan();
        $holidayService = app(HolidayService::class);

        $presensiMap = Presensi::whereIn('pegawai_id', $pegawaiIds)
            ->whereDate('tanggal', '>=', $minDate)
            ->whereDate('tanggal', '<=', $maxDate)
            ->get()
            ->groupBy(fn ($p) => $p->pegawai_id . '|' . Carbon::parse($p->tanggal, 'Asia/Makassar')->toDateString());

        $izins = PengajuanIzin::whereIn('pegawai_id', $pegawaiIds)
            ->where('status', 'Disetujui')
            ->whereDate('tanggal_mulai', '<=', $maxDate)
            ->whereDate('tanggal_selesai', '>=', $minDate)
            ->get()
            ->groupBy('pegawai_id');

        $kegiatanMap = LaporanKegiatan::whereIn('pegawai_id', $pegawaiIds)
            ->whereDate('tanggal', '>=', $minDate)
            ->whereDate('tanggal', '<=', $maxDate)
            ->get()
            ->groupBy(fn ($k) => $k->pegawai_id . '|' . Carbon::parse($k->tanggal, 'Asia/Makassar')->toDateString());

        $trend = [];
        foreach ($dateKeys as $dKey) {
            $carbonDate = Carbon::parse($dKey, 'Asia/Makassar');
            $dayTotal = 0.0;
            $scheduledCount = 0;

            foreach ($pegawaiCollection as $pegawai) {
                if (!JadwalKerjaService::isWorkDayForPegawai($pegawai, $carbonDate, $holidayService)) {
                    continue;
                }

                $scheduledCount++;
                $compositeKey = $pegawai->id . '|' . $dKey;
                $presensi = $presensiMap->get($compositeKey)?->first();
                $izin = $izins->get($pegawai->id, collect())->first(function ($row) use ($dKey) {
                    $start = Carbon::parse($row->tanggal_mulai, 'Asia/Makassar')->toDateString();
                    $end = Carbon::parse($row->tanggal_selesai, 'Asia/Makassar')->toDateString();
                    return $start <= $dKey && $end >= $dKey;
                });
                $kegiatans = $kegiatanMap->get($compositeKey, collect());

                $score = self::computeDailyScore($pegawai->id, $pegawai, $dKey, $carbonDate, $presensi, $izin, $kegiatans, $pengaturan, $holidayService);
                $dayTotal += $score->nilai_akhir;
            }

            $trend[] = $scheduledCount > 0 ? round($dayTotal / $scheduledCount, 1) : null;
        }

        return $trend;
    }

    private static function fetchSystemActiveDatesForMonth(int $year, int $month, HolidayService $holidayService): Collection
    {
        $weekdayClause = DB::getDriverName() === 'sqlite'
            ? "strftime('%w', tanggal) NOT IN ('0', '6')"
            : 'DAYOFWEEK(tanggal) NOT IN (1, 7)';

        return Presensi::whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->whereRaw($weekdayClause)
            ->distinct()
            ->pluck('tanggal')
            ->map(fn ($d) => Carbon::parse($d, 'Asia/Makassar')->toDateString())
            ->unique()
            ->filter(fn ($d) => !$holidayService->isHoliday($d))
            ->values();
    }

    private static function computeDailyScore(
        int $pegawaiId,
        ?Pegawai $pegawai,
        string $periode,
        Carbon $carbonDate,
        ?Presensi $presensi,
        ?PengajuanIzin $izin,
        Collection $kegiatans,
        PengaturanKantor $pengaturan,
        HolidayService $holidayService
    ): self {
        $isWorkDay = $pegawai
            ? JadwalKerjaService::isWorkDayForPegawai($pegawai, $carbonDate, $holidayService)
            : (!$carbonDate->isWeekend() && !$holidayService->isHoliday($carbonDate));

        if (!$isWorkDay) {
            return self::buildScoreInstance($pegawaiId, $periode, 100.0, 100.0, 100.0, 100.0, 'Sangat Baik', 'Draft', 'Diperpanjang');
        }

        $wKehadiran = ($pengaturan->bobot_kehadiran ?? 60.00) / 100;
        $wProduktivitas = ($pengaturan->bobot_produktivitas ?? 25.00) / 100;
        $wKualitas = ($pengaturan->bobot_kualitas ?? 15.00) / 100;

        if ($izin) {
            $nilaiKehadiran = 100.0;
        } elseif ($presensi) {
            if (in_array($presensi->status, ['Hadir', 'WFH', 'Izin', 'Cuti', 'Sakit', 'Dinas Luar'], true)) {
                $nilaiKehadiran = 100.0;
            } elseif ($presensi->status === 'Terlambat') {
                $nilaiKehadiran = 85.0;
            } else {
                $nilaiKehadiran = 0.0;
            }
        } else {
            $nilaiKehadiran = 0.0;
        }

        [$nilaiProduktivitas, $nilaiKualitas, $hasUnratedReports] = self::evaluateActivities($kegiatans, 1);
        $statusIkp = $hasUnratedReports ? 'Belum Lengkap' : 'Final';
        $nilaiAkhir = round(($nilaiKehadiran * $wKehadiran) + ($nilaiProduktivitas * $wProduktivitas) + ($nilaiKualitas * $wKualitas), 2);

        return self::classifyAndBuildScore($pegawaiId, $periode, (float) $nilaiKehadiran, (float) $nilaiProduktivitas, (float) $nilaiKualitas, (float) $nilaiAkhir, $statusIkp);
    }

    private static function computeMonthlyScore(
        int $pegawaiId,
        ?Pegawai $pegawai,
        string $periode,
        Collection $systemActiveRawDates,
        Collection $presensiList,
        Collection $allKegiatan,
        PengaturanKantor $pengaturan,
        HolidayService $holidayService
    ): self {
        $wKehadiran = ($pengaturan->bobot_kehadiran ?? 60.00) / 100;
        $wProduktivitas = ($pengaturan->bobot_produktivitas ?? 25.00) / 100;
        $wKualitas = ($pengaturan->bobot_kualitas ?? 15.00) / 100;

        $systemActiveDates = $systemActiveRawDates
            ->filter(function ($d) use ($pegawai) {
                if (!$pegawai) {
                    return true;
                }
                $schedule = JadwalKerjaService::resolveForDate($pegawai, $d);
                $iso = Carbon::parse($d, 'Asia/Makassar')->dayOfWeekIso;
                return in_array($iso, $schedule['hari_kerja'], true);
            })
            ->values();

        $targetHariKerja = max($systemActiveDates->count(), 1);

        $hadirCount = 0;
        $terlambatCount = 0;
        $dispensasiCount = 0;
        $wfhCount = 0;
        $alphaExplicitCount = 0;

        foreach ($presensiList as $dateStr => $p) {
            $carbonDay = Carbon::parse($dateStr, 'Asia/Makassar');
            $isEligibleWorkday = $pegawai
                ? in_array($carbonDay->dayOfWeekIso, JadwalKerjaService::resolveForDate($pegawai, $dateStr)['hari_kerja'], true)
                : !$carbonDay->isWeekend();

            if (!$isEligibleWorkday || $holidayService->isHoliday($dateStr)) {
                continue;
            }

            if ($p->status === 'Hadir') {
                $hadirCount++;
            } elseif ($p->status === 'WFH') {
                $wfhCount++;
            } elseif ($p->status === 'Terlambat') {
                $terlambatCount++;
            } elseif (in_array($p->status, ['Izin', 'Cuti', 'Sakit', 'Dinas Luar'], true)) {
                $dispensasiCount++;
            } elseif ($p->status === 'Alpha') {
                $alphaExplicitCount++;
            }
        }

        $totalHariHadir = $hadirCount + $terlambatCount + $dispensasiCount + $wfhCount;
        $rasioKehadiran = min(100.0, ($totalHariHadir / $targetHariKerja) * 100);
        $penalti = ($terlambatCount * 2) + ($alphaExplicitCount * 5);
        $nilaiKehadiran = max(0.0, round($rasioKehadiran - $penalti, 2));

        [$nilaiProduktivitas, $nilaiKualitas, $hasUnratedReports] = self::evaluateActivities($allKegiatan, $targetHariKerja);
        $statusIkp = $hasUnratedReports ? 'Belum Lengkap' : 'Final';
        $nilaiAkhir = round(($nilaiKehadiran * $wKehadiran) + ($nilaiProduktivitas * $wProduktivitas) + ($nilaiKualitas * $wKualitas), 2);

        return self::classifyAndBuildScore($pegawaiId, $periode, (float) $nilaiKehadiran, (float) $nilaiProduktivitas, (float) $nilaiKualitas, (float) $nilaiAkhir, $statusIkp);
    }

    private static function classifyAndBuildScore(
        int $pegawaiId,
        string $periode,
        float $nilaiKehadiran,
        float $nilaiProduktivitas,
        float $nilaiKualitas,
        float $nilaiAkhir,
        string $statusIkp
    ): self {
        if ($nilaiAkhir >= 90) {
            $kategori = 'Sangat Baik';
            $rekomendasi = 'Diperpanjang';
        } elseif ($nilaiAkhir >= 80) {
            $kategori = 'Baik';
            $rekomendasi = 'Diperpanjang';
        } elseif ($nilaiAkhir >= 70) {
            $kategori = 'Cukup';
            $rekomendasi = 'Dipertimbangkan';
        } else {
            $kategori = 'Kurang';
            $rekomendasi = 'Tidak Diperpanjang';
        }

        return self::buildScoreInstance(
            $pegawaiId,
            $periode,
            $nilaiKehadiran,
            $nilaiProduktivitas,
            $nilaiKualitas,
            $nilaiAkhir,
            $kategori,
            $statusIkp,
            $rekomendasi
        );
    }

    /**
     * Evaluasi nilai produktivitas, nilai kualitas, dan status kelengkapan penilaian laporan kegiatan.
     *
     * @return array{0: float, 1: float, 2: bool}
     */
    private static function evaluateActivities($kegiatans, int $targetHariKerja): array
    {
        if ($kegiatans->count() === 0) {
            return [0.0, 0.0, false];
        }

        // Laporan berstatus Menunggu Review atau Disetujui tanpa skor kualitas menandai IKP Belum Lengkap
        $hasUnrated = $kegiatans->contains(function ($item) {
            if ($item->status_verifikasi === 'Menunggu Review') {
                return true;
            }
            if ($item->status_verifikasi === 'Disetujui' && (float) ($item->nilai_kualitas ?? 0) <= 0) {
                return true;
            }
            return false;
        });

        $validForProductivity = $kegiatans->where('status_verifikasi', '!=', 'Ditolak');
        $nilaiProduktivitas = 0.0;
        if ($validForProductivity->count() > 0) {
            $avgProd = (float) ($validForProductivity->avg('nilai_produktivitas') ?? 0);
            $rasioTarget = min(1.0, $validForProductivity->count() / max($targetHariKerja, 1));
            $nilaiProduktivitas = min(100.0, round($avgProd * $rasioTarget, 2));
        }

        // Jangan pernah menyalin nilai produktivitas sebagai nilai kualitas fallback!
        $kegiatanDinilai = $kegiatans
            ->where('status_verifikasi', 'Disetujui')
            ->filter(fn ($item) => (float) ($item->nilai_kualitas ?? 0) > 0);

        $nilaiKualitas = $kegiatanDinilai->count() > 0
            ? round((float) $kegiatanDinilai->avg('nilai_kualitas'), 2)
            : 0.0;

        return [$nilaiProduktivitas, $nilaiKualitas, $hasUnrated];
    }

    private static function buildScoreInstance(
        int $pegawaiId,
        string $periode,
        float $nilaiKehadiran,
        float $nilaiProduktivitas,
        float $nilaiKualitas,
        float $nilaiAkhir,
        string $kategori,
        string $status,
        string $rekomendasi
    ): self {
        $scoreData = new self();
        $scoreData->pegawai_id = $pegawaiId;
        $scoreData->periode = $periode;
        $scoreData->nilai_kehadiran = $nilaiKehadiran;
        $scoreData->nilai_produktivitas = $nilaiProduktivitas;
        $scoreData->nilai_kualitas = $nilaiKualitas;
        $scoreData->nilai_akhir = $nilaiAkhir;
        $scoreData->kategori = $kategori;
        $scoreData->status = $status;
        $scoreData->rekomendasi_kontrak = $rekomendasi;

        return $scoreData;
    }

    public static function simpanAtauPerbarui(int $pegawaiId, string $periode): self
    {
        $live = self::calculateLiveScore($pegawaiId, $periode);
        $pengaturan = PengaturanKantor::getPengaturan();

        return self::updateOrCreate(
            [
                'pegawai_id' => $pegawaiId,
                'periode'    => $periode,
            ],
            [
                'nilai_kehadiran'     => $live->nilai_kehadiran,
                'nilai_produktivitas' => $live->nilai_produktivitas,
                'nilai_kualitas'      => $live->nilai_kualitas,
                'bobot_kehadiran'     => $pengaturan->bobot_kehadiran ?? 60.00,
                'bobot_produktivitas' => $pengaturan->bobot_produktivitas ?? 25.00,
                'bobot_kualitas'      => $pengaturan->bobot_kualitas ?? 15.00,
                'nilai_akhir'         => $live->nilai_akhir,
                'kategori'            => $live->kategori,
                'status'              => $live->status,
                'rekomendasi_kontrak' => $live->rekomendasi_kontrak,
            ]
        );
    }
}
