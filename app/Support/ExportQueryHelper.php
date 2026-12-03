<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Helper terpadu untuk sanitasi filter, sorting tervalidasi, dan pagination/slicing
 * agar seluruh tampilan tabel dan hasil export (PDF & Excel) selalu identik.
 */
class ExportQueryHelper
{
    public const MAX_PER_PAGE = 500;

    /**
     * Resolusi jumlah baris per halaman dari parameter request.
     * Mendukung '10', '25', '50', nilai numerik 1..500, serta 'all'.
     */
    public static function resolvePerPage(?string $raw, string $default = '10'): int
    {
        $val = strtolower(trim((string) ($raw ?? '')));
        if ($val === '') {
            $val = strtolower(trim($default));
        }

        if ($val === 'all') {
            return self::MAX_PER_PAGE;
        }

        if (!is_numeric($val)) {
            return is_numeric($default) ? min(self::MAX_PER_PAGE, max(1, (int) $default)) : 10;
        }

        return min(self::MAX_PER_PAGE, max(1, (int) $val));
    }

    /**
     * Resolusi kolom & arah sorting dengan whitelist ketat di backend.
     *
     * @param array<int, string> $allowedColumns
     * @return array{0: string, 1: string}
     */
    public static function resolveSort(
        Request $request,
        string $sortParam,
        string $dirParam,
        array $allowedColumns,
        string $defaultColumn,
        string $defaultDir = 'asc'
    ): array {
        $rawSort = trim((string) $request->get($sortParam, ''));
        $sortCol = in_array($rawSort, $allowedColumns, true) ? $rawSort : $defaultColumn;

        $rawDir = strtolower(trim((string) $request->get($dirParam, '')));
        $sortDir = in_array($rawDir, ['asc', 'desc'], true)
            ? $rawDir
            : (strtolower($defaultDir) === 'desc' ? 'desc' : 'asc');

        return [$sortCol, $sortDir];
    }

    /**
     * Urutkan koleksi secara konsisten (case-insensitive untuk string, numerik untuk angka/float).
     */
    public static function sortCollection(Collection $items, string $field, string $dir = 'asc', ?string $tieBreakerField = 'employee_name'): Collection
    {
        $descending = strtolower($dir) === 'desc';

        return $items->sort(function ($a, $b) use ($field, $descending, $tieBreakerField) {
            $valA = data_get($a, $field);
            $valB = data_get($b, $field);

            $cmp = self::compareValues($valA, $valB);
            if ($descending) {
                $cmp = -$cmp;
            }

            if ($cmp === 0 && $tieBreakerField !== null && $tieBreakerField !== $field) {
                $cmp = self::compareValues(data_get($a, $tieBreakerField), data_get($b, $tieBreakerField));
            }

            return $cmp;
        })->values();
    }

    private static function compareValues(mixed $a, mixed $b): int
    {
        if (is_numeric($a) && is_numeric($b)) {
            return ((float) $a) <=> ((float) $b);
        }

        return strcmp(
            mb_strtolower(trim((string) ($a ?? '')), 'UTF-8'),
            mb_strtolower(trim((string) ($b ?? '')), 'UTF-8')
        );
    }

    /**
     * Potong koleksi sesuai per_page & halaman aktif (identik dengan LengthAwarePaginator).
     */
    public static function sliceForPage(
        Collection $items,
        Request $request,
        string $perPageParam,
        string $pageParam,
        string $defaultPerPage = '10'
    ): Collection {
        $rawPerPage = (string) $request->get($perPageParam, $defaultPerPage);
        $total = $items->count();
        if ($total === 0) {
            return collect();
        }

        $perPage = strtolower(trim($rawPerPage)) === 'all'
            ? min(max($total, 1), self::MAX_PER_PAGE)
            : self::resolvePerPage($rawPerPage, $defaultPerPage);

        $currentPage = max(1, (int) $request->get($pageParam, 1));
        $lastPage = max(1, (int) ceil($total / $perPage));
        if ($currentPage > $lastPage) {
            $currentPage = $lastPage;
        }

        return $items->forPage($currentPage, $perPage)->values();
    }

    /**
     * Paginasi koleksi untuk tampilan web dengan query string terjaga.
     */
    public static function paginateCollection(
        Collection $items,
        Request $request,
        string $perPageParam,
        string $pageParam,
        ?string $tabName = null,
        string $defaultPerPage = '10'
    ): LengthAwarePaginator {
        $rawPerPage = (string) $request->get($perPageParam, $defaultPerPage);
        $total = $items->count();
        $perPage = strtolower(trim($rawPerPage)) === 'all'
            ? min(max($total, 1), self::MAX_PER_PAGE)
            : self::resolvePerPage($rawPerPage, $defaultPerPage);

        $currentPage = max(1, (int) $request->get($pageParam, 1));
        $lastPage = max(1, (int) ceil($total / $perPage));
        if ($currentPage > $lastPage) {
            $currentPage = $lastPage;
        }

        $sliced = $items->forPage($currentPage, $perPage)->values();
        $appends = $request->except($pageParam);
        if ($tabName !== null) {
            $appends['tab'] = $tabName;
        }

        return (new LengthAwarePaginator(
            $sliced,
            $total,
            $perPage,
            $currentPage,
            [
                'path'     => $request->url(),
                'pageName' => $pageParam,
            ]
        ))->appends($appends);
    }

    public static function sanitizeDate(?string $value): ?string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($value))) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', trim($value), 'Asia/Makassar')->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @return array{0: int, 1: int}
     */
    public static function sanitizeYearMonth(?string $value, Carbon $fallback): array
    {
        if (is_string($value) && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', trim($value), $matches)) {
            return [(int) $matches[1], (int) $matches[2]];
        }

        return [(int) $fallback->year, (int) $fallback->month];
    }
}
