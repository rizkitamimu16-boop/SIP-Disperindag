<?php

namespace App\Models;

use App\Support\SecureFileHandler;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Presensi extends Model
{
    use HasFactory;

    protected $table = 'presensi';

    protected $fillable = [
        'pegawai_id',
        'tanggal',
        'jam_masuk',
        'status_masuk',
        'jarak_masuk',
        'foto_masuk',
        'jam_pulang',
        'status_pulang',
        'jarak_pulang',
        'foto_pulang',
        'status',
        'shift',
        'jenis_kehadiran',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal'      => 'date',
            'jarak_masuk'  => 'float',
            'jarak_pulang' => 'float',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    // Alias kompatibilitas
    public function employee(): BelongsTo
    {
        return $this->pegawai();
    }

    public function getFotoMasukUrlAttribute(): ?string
    {
        return SecureFileHandler::mediaUrl($this->foto_masuk);
    }

    public function getFotoPulangUrlAttribute(): ?string
    {
        return SecureFileHandler::mediaUrl($this->foto_pulang);
    }

    /**
     * Cari catatan presensi berdasarkan pegawai dan tanggal (kompatibel MySQL & SQLite date cast).
     */
    public static function findByPegawaiAndDate(int $pegawaiId, string|CarbonInterface $date, bool $lockForUpdate = false): ?self
    {
        $dateStr = $date instanceof CarbonInterface
            ? $date->copy()->timezone('Asia/Makassar')->toDateString()
            : Carbon::parse($date, 'Asia/Makassar')->toDateString();

        $query = self::where('pegawai_id', $pegawaiId)->whereDate('tanggal', $dateStr);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    /**
     * Buat atau perbarui satu catatan presensi per (pegawai_id, tanggal) tanpa duplikasi.
     */
    public static function upsertForDate(int $pegawaiId, string|CarbonInterface $date, array $attributes): self
    {
        $dateStr = $date instanceof CarbonInterface
            ? $date->copy()->timezone('Asia/Makassar')->toDateString()
            : Carbon::parse($date, 'Asia/Makassar')->toDateString();

        $existing = self::findByPegawaiAndDate($pegawaiId, $dateStr, DB::transactionLevel() > 0);
        if ($existing) {
            $existing->update($attributes);
            return $existing;
        }

        return self::create(array_merge([
            'pegawai_id' => $pegawaiId,
            'tanggal'    => $dateStr,
        ], $attributes));
    }

    /**
     * Ambil atau buat catatan presensi per (pegawai_id, tanggal) tanpa menimpa record yang sudah ada.
     */
    public static function firstOrCreateForDate(int $pegawaiId, string|CarbonInterface $date, array $attributes): self
    {
        $dateStr = $date instanceof CarbonInterface
            ? $date->copy()->timezone('Asia/Makassar')->toDateString()
            : Carbon::parse($date, 'Asia/Makassar')->toDateString();

        $existing = self::findByPegawaiAndDate($pegawaiId, $dateStr);
        if ($existing) {
            return $existing;
        }

        return self::create(array_merge([
            'pegawai_id' => $pegawaiId,
            'tanggal'    => $dateStr,
        ], $attributes));
    }
}
