<?php

namespace App\Services;

use App\Models\HariLibur;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class HolidayService
{
    /**
     * Memoisasi daftar libur tahunan per siklus hidup aplikasi agar loop harian
     * tidak memukul store cache database berulang kali.
     *
     * @var array<int, array<string, string>>
     */
    private array $yearlyHolidaysCache = [];

    /**
     * Cek apakah tanggal tertentu merupakan hari libur resmi / cuti bersama aktif.
     */
    public function isHoliday(string|Carbon $date): bool
    {
        return $this->getHolidayName($date) !== null;
    }

    /**
     * Ambil nama hari libur jika tanggal tersebut terdaftar aktif di database.
     */
    public function getHolidayName(string|Carbon $date): ?string
    {
        $carbon = $date instanceof Carbon
            ? $date->copy()->timezone('Asia/Makassar')
            : Carbon::parse($date, 'Asia/Makassar');

        $year = (int) $carbon->year;
        $dateStr = $carbon->toDateString();

        if (!isset($this->yearlyHolidaysCache[$year])) {
            $this->yearlyHolidaysCache[$year] = Cache::remember("hari_libur:{$year}", 3600, function () use ($year) {
                return HariLibur::whereYear('tanggal', $year)
                    ->where('is_aktif', true)
                    ->get(['tanggal', 'nama_libur'])
                    ->mapWithKeys(fn ($row) => [
                        Carbon::parse($row->tanggal)->toDateString() => $row->nama_libur,
                    ])
                    ->all();
            });
        }

        return $this->yearlyHolidaysCache[$year][$dateStr] ?? null;
    }

    /**
     * Bersihkan cache hari libur tahun tertentu.
     */
    public function clearCache(?int $year = null): void
    {
        $targetYear = $year ?: (int) Carbon::now('Asia/Makassar')->year;
        unset($this->yearlyHolidaysCache[$targetYear]);
        Cache::forget("hari_libur:{$targetYear}");
    }

    /**
     * Sinkronisasi opsional hari libur nasional ke tabel lokal hari_libur.
     * Aman terhadap kegagalan jaringan (tidak memblokir atau melempar exception).
     */
    public function syncFromApi(int $year): int
    {
        try {
            $response = Http::timeout(3)->get("https://api-harilibur.vercel.app/api?year={$year}");
            if (!$response->successful()) {
                return 0;
            }

            $items = $response->json();
            if (!is_array($items)) {
                return 0;
            }

            $synced = 0;
            foreach ($items as $item) {
                if (empty($item['holiday_date']) || empty($item['holiday_name'])) {
                    continue;
                }
                if (isset($item['is_national_holiday']) && !$item['is_national_holiday']) {
                    continue;
                }

                $tanggal = Carbon::parse($item['holiday_date'])->toDateString();
                HariLibur::updateOrCreate(
                    ['tanggal' => $tanggal],
                    [
                        'nama_libur' => trim((string) $item['holiday_name']),
                        'sumber'     => 'api',
                        'is_aktif'   => true,
                    ]
                );
                $synced++;
            }

            $this->clearCache($year);

            return $synced;
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
