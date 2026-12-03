<?php

namespace App\Models;

use App\Services\HolidayService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class HariLibur extends Model
{
    protected $table = 'hari_libur';

    protected $fillable = [
        'tanggal',
        'nama_libur',
        'sumber',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'tanggal'  => 'date',
            'is_aktif' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        $clear = function (self $holiday): void {
            if ($holiday->tanggal) {
                app(HolidayService::class)->clearCache((int) Carbon::parse($holiday->tanggal)->year);
            }
        };

        static::saved($clear);
        static::deleted($clear);
    }
}
