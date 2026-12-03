<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\PengaturanKantor;
use App\Models\RiwayatJadwalPegawai;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class JadwalKerjaService
{
    public const VALID_SHIFTS = ['Full Day', 'Pagi', 'Siang', 'Jumat'];

    public const VALID_DAILY_VALUES = ['Full Day', 'Pagi', 'Siang', 'Jumat', 'WFH'];

    public const DEFAULT_HARI_KERJA = [1, 2, 3, 4, 5]; // Senin - Jumat

    public const NAMA_HARI = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    public const NAMA_HARI_SINGKAT = [
        1 => 'Sen',
        2 => 'Sel',
        3 => 'Rab',
        4 => 'Kam',
        5 => 'Jum',
        6 => 'Sab',
        7 => 'Min',
    ];

    /**
     * Normalisasi daftar hari kerja ISO (1=Senin .. 7=Minggu).
     *
     * @param array<int|string>|string|null $days
     * @return array<int>
     */
    public static function normalizeHariKerja(array|string|null $days): array
    {
        if (is_string($days)) {
            $days = array_filter(array_map('trim', explode(',', $days)), fn ($v) => $v !== '');
        }

        if (empty($days)) {
            return self::DEFAULT_HARI_KERJA;
        }

        $clean = [];
        foreach ($days as $day) {
            $int = (int) $day;
            if ($int >= 1 && $int <= 7) {
                $clean[$int] = $int;
            }
        }

        if (empty($clean)) {
            return self::DEFAULT_HARI_KERJA;
        }

        ksort($clean);

        return array_values($clean);
    }

    /**
     * Normalisasi peta jadwal kerja per hari (key '1'..'7' -> 'Full Day'|'Pagi'|'Siang'|'WFH'|null).
     *
     * @param array<int|string, mixed>|null $dailyMap
     * @param array<int|string>|string|null $fallbackHariKerja
     * @return array<string, string|null>
     */
    public static function normalizeJadwalHarian(
        ?array $dailyMap,
        ?string $fallbackShift = 'Full Day',
        array|string|null $fallbackHariKerja = null
    ): array {
        $validFallback = in_array($fallbackShift, self::VALID_SHIFTS, true) ? $fallbackShift : 'Full Day';

        if (empty($dailyMap)) {
            $days = self::normalizeHariKerja($fallbackHariKerja);
            $result = [];
            for ($iso = 1; $iso <= 7; $iso++) {
                $result[(string) $iso] = in_array($iso, $days, true) ? $validFallback : null;
            }

            return $result;
        }

        $result = [];
        for ($iso = 1; $iso <= 7; $iso++) {
            $raw = $dailyMap[(string) $iso] ?? ($dailyMap[$iso] ?? null);
            $result[(string) $iso] = self::normalizeSingleDayValue($raw, $iso);
        }

        return $result;
    }

    /**
     * Normalisasi nilai shift untuk satu hari ISO (1..7).
     */
    public static function normalizeSingleDayValue(mixed $value, int $isoDay): ?string
    {
        if ($value === null || $value === false) {
            return null;
        }

        $str = strtolower(trim((string) $value));
        if ($str === '' || in_array($str, ['off', 'libur', 'tidak dijadwalkan', 'nonaktif', 'none', '-'], true)) {
            return null;
        }

        $mapped = match ($str) {
            'full day', 'fullday', 'fd', 'reguler' => 'Full Day',
            'pagi', 'shift pagi', 'sp'             => 'Pagi',
            'siang', 'shift siang', 'ss'           => 'Siang',
            'jumat', 'shift jumat', 'sj'           => 'Jumat',
            'wfh', 'wfh / mengaji', 'mengaji'      => 'WFH',
            default                                => null,
        };

        if ($mapped === 'WFH' && $isoDay !== 5) {
            return 'Full Day';
        }

        return $mapped;
    }

    /**
     * Ekstrak daftar ISO hari aktif (1..7) dari peta jadwal harian.
     *
     * @param array<string, string|null> $dailyMap
     * @return array<int>
     */
    public static function extractHariKerjaFromDaily(array $dailyMap): array
    {
        $days = [];
        for ($iso = 1; $iso <= 7; $iso++) {
            if (($dailyMap[(string) $iso] ?? null) !== null) {
                $days[] = $iso;
            }
        }

        return $days;
    }

    /**
     * Ekstrak shift ringkasan utama dari peta jadwal harian untuk kompatibilitas kolom pegawai.shift.
     *
     * @param array<string, string|null> $dailyMap
     */
    public static function extractPrimaryShiftFromDaily(array $dailyMap, string $fallback = 'Full Day'): string
    {
        foreach ([1, 2, 3, 4, 6, 7, 5] as $iso) {
            $val = $dailyMap[(string) $iso] ?? null;
            if (in_array($val, self::VALID_SHIFTS, true)) {
                return $val;
            }
        }

        if (($dailyMap['5'] ?? null) === 'WFH') {
            return 'Jumat';
        }

        return in_array($fallback, self::VALID_SHIFTS, true) ? $fallback : 'Full Day';
    }

    /**
     * Format ringkasan jadwal 7 hari menjadi string ringkas untuk UI & riwayat perubahan.
     *
     * @param array<string, string|null> $dailyMap
     */
    public static function formatDailyScheduleSummary(array $dailyMap): string
    {
        $normalized = self::normalizeJadwalHarian($dailyMap);
        $groups = [];
        $currentLabel = null;
        $rangeStart = null;
        $rangeEnd = null;

        for ($iso = 1; $iso <= 7; $iso++) {
            $raw = $normalized[(string) $iso] ?? null;
            $label = match ($raw) {
                'Full Day' => 'Full Day',
                'Pagi'     => 'Pagi',
                'Siang'    => 'Siang',
                'Jumat'    => 'Shift Jumat',
                'WFH'      => 'Shift Jumat',
                default    => 'Libur',
            };

            if ($currentLabel === $label) {
                $rangeEnd = $iso;
            } else {
                if ($currentLabel !== null) {
                    $daySpan = $rangeStart === $rangeEnd
                        ? self::NAMA_HARI_SINGKAT[$rangeStart]
                        : self::NAMA_HARI_SINGKAT[$rangeStart] . '–' . self::NAMA_HARI_SINGKAT[$rangeEnd];
                    $groups[] = "{$daySpan}: {$currentLabel}";
                }
                $currentLabel = $label;
                $rangeStart = $iso;
                $rangeEnd = $iso;
            }
        }

        if ($currentLabel !== null) {
            $daySpan = $rangeStart === $rangeEnd
                ? self::NAMA_HARI_SINGKAT[$rangeStart]
                : self::NAMA_HARI_SINGKAT[$rangeStart] . '–' . self::NAMA_HARI_SINGKAT[$rangeEnd];
            $groups[] = "{$daySpan}: {$currentLabel}";
        }

        return implode(' • ', $groups);
    }

    /**
     * Tentukan jadwal aktif pegawai per tanggal (shift hari itu + hari kerja + peta harian)
     * berdasarkan riwayat_jadwal_pegawai sehingga data historis tetap konsisten.
     *
     * @return array{
     *   shift: string,
     *   hari_shift: string|null,
     *   hari_kerja: array<int>,
     *   jadwal_harian: array<string, string|null>,
     *   is_scheduled: bool,
     *   is_friday_wfh: bool
     * }
     */
    public static function resolveForDate(Pegawai $pegawai, string|Carbon $date): array
    {
        $carbon = $date instanceof Carbon
            ? $date->copy()->timezone('Asia/Makassar')
            : Carbon::parse($date, 'Asia/Makassar');
        $dateStr = $carbon->toDateString();
        $iso = (int) $carbon->dayOfWeekIso;

        if ($pegawai->relationLoaded('riwayatJadwal')) {
            $riwayat = $pegawai->riwayatJadwal
                ->filter(fn ($row) => Carbon::parse($row->tanggal_mulai)->toDateString() <= $dateStr)
                ->sortByDesc(fn ($row) => Carbon::parse($row->tanggal_mulai)->toDateString() . '#' . str_pad((string) $row->id, 10, '0', STR_PAD_LEFT))
                ->first();
        } else {
            $riwayat = RiwayatJadwalPegawai::where('pegawai_id', $pegawai->id)
                ->whereDate('tanggal_mulai', '<=', $dateStr)
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id')
                ->first();
        }

        if ($riwayat) {
            $dailyMap = self::normalizeJadwalHarian(
                $riwayat->jadwal_harian,
                $riwayat->shift,
                $riwayat->hari_kerja
            );
            $fallbackSummaryShift = $riwayat->shift ?: 'Full Day';
        } else {
            $dailyMap = self::normalizeJadwalHarian(
                $pegawai->jadwal_harian,
                $pegawai->shift,
                $pegawai->hari_kerja
            );
            $fallbackSummaryShift = $pegawai->shift ?: 'Full Day';
        }

        $hariKerja = self::extractHariKerjaFromDaily($dailyMap);
        $summaryShift = self::extractPrimaryShiftFromDaily($dailyMap, $fallbackSummaryShift);
        $dayShift = $dailyMap[(string) $iso] ?? null;
        $isScheduled = ($dayShift !== null);

        // Jadwal lama hari Jumat bernilai 'WFH' pada DB diarahkan saat runtime ke Shift Jumat tanpa mutasi massal DB.
        if ($iso === 5 && $dayShift === 'WFH') {
            $dayShift = 'Jumat';
        }

        $effectiveShift = in_array($dayShift, self::VALID_SHIFTS, true)
            ? $dayShift
            : $summaryShift;

        return [
            'shift'         => $effectiveShift,
            'hari_shift'    => $dayShift,
            'hari_kerja'    => $hariKerja,
            'jadwal_harian' => $dailyMap,
            'is_scheduled'  => $isScheduled,
            'is_friday_wfh' => false,
        ];
    }

    /**
     * Tetapkan atau ubah jadwal kerja per hari (Senin-Minggu) dan catat riwayat sebelum & sesudah.
     *
     * @param array<int|string, mixed> $dailyMap
     */
    public static function assignDailySchedule(
        Pegawai $pegawai,
        array $dailyMap,
        string|Carbon $tanggalMulai,
        ?User $actor = null,
        ?string $alasan = null
    ): RiwayatJadwalPegawai {
        $effectiveDate = $tanggalMulai instanceof Carbon
            ? $tanggalMulai->copy()->timezone('Asia/Makassar')->toDateString()
            : Carbon::parse($tanggalMulai, 'Asia/Makassar')->toDateString();

        return DB::transaction(function () use ($pegawai, $dailyMap, $effectiveDate, $actor, $alasan) {
            $freshPegawai = Pegawai::findOrFail($pegawai->id);
            $previousDaily = self::normalizeJadwalHarian(
                $freshPegawai->jadwal_harian,
                $freshPegawai->shift,
                $freshPegawai->hari_kerja
            );

            $normalizedDaily = self::normalizeJadwalHarian(
                $dailyMap,
                $freshPegawai->shift,
                $freshPegawai->hari_kerja
            );
            $hariKerja = self::extractHariKerjaFromDaily($normalizedDaily);
            $summaryShift = self::extractPrimaryShiftFromDaily($normalizedDaily, $freshPegawai->shift ?? 'Full Day');

            $history = RiwayatJadwalPegawai::create([
                'pegawai_id'        => $freshPegawai->id,
                'shift'             => $summaryShift,
                'hari_kerja'        => $hariKerja,
                'jadwal_harian'     => $normalizedDaily,
                'jadwal_sebelumnya' => $previousDaily,
                'tanggal_mulai'     => $effectiveDate,
                'diubah_oleh'       => $actor?->id,
                'alasan_perubahan'  => $alasan ?: 'Penyesuaian jadwal kerja pegawai',
            ]);

            $todayStr = Carbon::now('Asia/Makassar')->toDateString();
            if ($effectiveDate <= $todayStr) {
                $freshPegawai->update([
                    'shift'         => $summaryShift,
                    'hari_kerja'    => $hariKerja,
                    'jadwal_harian' => $normalizedDaily,
                ]);
            }

            $pegawai->unsetRelation('riwayatJadwal');
            $pegawai->refresh();

            return $history;
        });
    }

    /**
     * Tetapkan atau ubah jadwal pegawai berbasis satu shift & daftar hari kerja (kompatibel FASE 2).
     */
    public static function assignSchedule(
        Pegawai $pegawai,
        string $shift,
        array $hariKerja,
        string|Carbon $tanggalMulai,
        ?User $actor = null,
        ?string $alasan = null
    ): RiwayatJadwalPegawai {
        $validShift = in_array($shift, self::VALID_SHIFTS, true) ? $shift : 'Full Day';
        $normalizedDays = self::normalizeHariKerja($hariKerja);
        $dailyMap = [];
        for ($iso = 1; $iso <= 7; $iso++) {
            $dailyMap[(string) $iso] = in_array($iso, $normalizedDays, true) ? $validShift : null;
        }

        return self::assignDailySchedule($pegawai, $dailyMap, $tanggalMulai, $actor, $alasan);
    }

    /**
     * Ambil jendela jam kerja untuk shift tertentu tanpa memaksa Jumat menjadi Full Day.
     *
     * @return array{
     *   shift: string,
     *   kode_shift: string,
     *   jam_masuk: string,
     *   batas_terlambat: string,
     *   batas_akhir_masuk: string,
     *   jam_pulang: string,
     *   batas_akhir_pulang: string,
     *   jam_mengaji_mulai: string,
     *   jam_mengaji_selesai: string
     * }
     */
    public static function getShiftWindow(PengaturanKantor $office, string $shift, bool $isFriday = false): array
    {
        $cleanShift = in_array($shift, self::VALID_SHIFTS, true) ? $shift : 'Full Day';
        $mengajiMulai = $office->jam_mengaji_mulai ?: '08:00:00';
        $mengajiSelesai = $office->jam_mengaji_selesai ?: '10:00:00';

        if ($cleanShift === 'Pagi') {
            return [
                'shift'               => 'Pagi',
                'kode_shift'          => 'SP',
                'is_configured'       => true,
                'jam_masuk'           => $office->jam_masuk_pagi ?? '08:00:00',
                'batas_terlambat'     => $office->batas_terlambat_pagi ?? '08:15:00',
                'batas_akhir_masuk'   => $office->jam_pulang_pagi ?? '12:00:00',
                'jam_pulang'          => $office->jam_pulang_pagi ?? '12:00:00',
                'batas_akhir_pulang'  => $office->batas_akhir_pulang_pagi ?? '15:00:00',
                'jam_mengaji_mulai'   => $mengajiMulai,
                'jam_mengaji_selesai' => $mengajiSelesai,
            ];
        }

        if ($cleanShift === 'Siang') {
            return [
                'shift'               => 'Siang',
                'kode_shift'          => 'SS',
                'is_configured'       => true,
                'jam_masuk'           => $office->jam_masuk_siang ?? '12:00:00',
                'batas_terlambat'     => $office->batas_terlambat_siang ?? '12:15:00',
                'batas_akhir_masuk'   => $office->jam_pulang_siang ?? '16:00:00',
                'jam_pulang'          => $office->jam_pulang_siang ?? '16:00:00',
                'batas_akhir_pulang'  => $office->batas_akhir_pulang_siang ?? '18:00:00',
                'jam_mengaji_mulai'   => $mengajiMulai,
                'jam_mengaji_selesai' => $mengajiSelesai,
            ];
        }

        if ($cleanShift === 'Jumat') {
            $isConfigured = $office->hasShiftJumatConfigured();

            return [
                'shift'               => 'Jumat',
                'kode_shift'          => 'SJ',
                'is_configured'       => $isConfigured,
                'jam_masuk'           => $office->jam_masuk_jumat ?: null,
                'batas_terlambat'     => $office->batas_terlambat_jumat ?: null,
                'batas_akhir_masuk'   => $isConfigured ? ($office->jam_pulang_jumat ?: null) : null,
                'jam_pulang'          => $isConfigured ? ($office->jam_pulang_jumat ?: null) : null,
                'batas_akhir_pulang'  => $office->batas_akhir_pulang_jumat ?: null,
                'jam_mengaji_mulai'   => $mengajiMulai,
                'jam_mengaji_selesai' => $mengajiSelesai,
            ];
        }

        return [
            'shift'               => 'Full Day',
            'kode_shift'          => 'FD',
            'is_configured'       => true,
            'jam_masuk'           => $office->jam_masuk ?? '07:30:00',
            'batas_terlambat'     => $office->batas_terlambat ?? '08:30:00',
            'batas_akhir_masuk'   => $office->batas_akhir_masuk ?? '11:00:00',
            'jam_pulang'          => $office->jam_pulang ?? '16:00:00',
            'batas_akhir_pulang'  => $office->batas_akhir_pulang ?? '18:00:00',
            'jam_mengaji_mulai'   => $mengajiMulai,
            'jam_mengaji_selesai' => $mengajiSelesai,
        ];
    }

    /**
     * Cek apakah hari tertentu merupakan hari kerja efektif bagi pegawai yang bersangkutan.
     */
    public static function isWorkDayForPegawai(Pegawai $pegawai, Carbon $date, ?HolidayService $holidayService = null): bool
    {
        $localDate = $date->copy()->timezone('Asia/Makassar');
        $holidaySvc = $holidayService ?? app(HolidayService::class);

        if ($holidaySvc->isHoliday($localDate)) {
            return false;
        }

        $schedule = self::resolveForDate($pegawai, $localDate);

        return in_array((int) $localDate->dayOfWeekIso, $schedule['hari_kerja'], true);
    }

    /**
     * Kebijakan terbaru: Hari Jumat adalah hari kerja reguler (menggunakan Shift Jumat / jadwal pegawai), bukan WFH.
     */
    public static function isFridayWfh(Carbon $date): bool
    {
        return false;
    }
}
