<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatJadwalPegawai extends Model
{
    protected $table = 'riwayat_jadwal_pegawai';

    protected $fillable = [
        'pegawai_id',
        'shift',
        'hari_kerja',
        'jadwal_harian',
        'jadwal_sebelumnya',
        'tanggal_mulai',
        'diubah_oleh',
        'alasan_perubahan',
    ];

    protected function casts(): array
    {
        return [
            'hari_kerja'        => 'array',
            'jadwal_harian'     => 'array',
            'jadwal_sebelumnya' => 'array',
            'tanggal_mulai'     => 'date',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
