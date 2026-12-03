<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit trail histori perubahan status pada modul persetujuan dan verifikasi.
 */
class ApprovalLog extends Model
{
    protected $table = 'approval_logs';

    protected $fillable = [
        'modul',
        'target_id',
        'aksi',
        'status_sebelumnya',
        'status_sesudahnya',
        'catatan',
        'aktor_id',
        'aktor_nama',
        'aktor_jabatan',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function aktor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aktor_id');
    }

    /**
     * Catat satu entri log keputusan/perubahan status persetujuan.
     */
    public static function record(
        string $modul,
        int $targetId,
        string $aksi,
        ?string $fromStatus,
        string $toStatus,
        ?string $catatan,
        ?User $actor,
        ?array $metadata = null
    ): self {
        return self::create([
            'modul'             => $modul,
            'target_id'         => $targetId,
            'aksi'              => $aksi,
            'status_sebelumnya' => $fromStatus,
            'status_sesudahnya' => $toStatus,
            'catatan'           => $catatan,
            'aktor_id'          => $actor?->id,
            'aktor_nama'        => $actor?->nama ?? 'Sistem',
            'aktor_jabatan'     => $actor?->department ?? ($actor?->peran ?? 'Sistem'),
            'metadata'          => $metadata,
        ]);
    }
}
