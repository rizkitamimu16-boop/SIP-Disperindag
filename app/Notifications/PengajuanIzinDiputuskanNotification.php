<?php

namespace App\Notifications;

use App\Models\PengajuanIzin;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi database untuk pegawai ketika pengajuan izin/cuti/sakit/dinas luar diputuskan atau dikoreksi.
 */
class PengajuanIzinDiputuskanNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected PengajuanIzin $pengajuan,
        protected ?string $catatan,
        protected ?User $actor,
        protected Carbon $decidedAt,
        protected bool $isCorrection = false
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $actorName = $this->actor?->nama ?? 'Administrator';
        $actorRole = $this->actor?->department ?? 'Admin Kepegawaian';
        $status = $this->pengajuan->status;

        $judulPrefix = $this->isCorrection ? 'Koreksi Keputusan Pengajuan: ' : 'Pengajuan ';

        return [
            'kategori'                => 'pengajuan_izin_diputuskan',
            'judul'                   => $judulPrefix . $status,
            'pengajuan_id'            => $this->pengajuan->id,
            'jenis'                   => $this->pengajuan->jenis,
            'status'                  => $status,
            'tanggal_mulai'           => Carbon::parse($this->pengajuan->tanggal_mulai, 'Asia/Makassar')->toDateString(),
            'tanggal_selesai'         => Carbon::parse($this->pengajuan->tanggal_selesai, 'Asia/Makassar')->toDateString(),
            'catatan_admin'           => $this->catatan,
            'pemroses_id'             => $this->actor?->id,
            'pemroses_nama'           => $actorName,
            'pemroses_jabatan'        => $actorRole,
            'tanggal_keputusan'       => $this->decidedAt->format('Y-m-d H:i:s'),
            'tanggal_keputusan_label' => $this->decidedAt->copy()->locale('id')->isoFormat('D MMM Y, HH:mm') . ' WITA',
            'is_koreksi'              => $this->isCorrection,
        ];
    }
}
