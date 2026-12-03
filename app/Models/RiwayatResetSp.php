<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatResetSp extends Model
{
    protected $table = 'riwayat_reset_sp';

    protected $fillable = [
        'pegawai_id',
        'siklus_sebelumnya',
        'siklus_baru',
        'jumlah_pelanggaran',
        'max_presensi_id',
        'alasan',
        'direset_oleh',
    ];

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'direset_oleh');
    }
}
