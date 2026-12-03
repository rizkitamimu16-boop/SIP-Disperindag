<?php

namespace App\Notifications;

use App\Models\LaporanKegiatan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LaporanKegiatanDitolakNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected LaporanKegiatan $laporan,
        protected string $alasan,
        protected ?User $rejector,
        protected Carbon $rejectedAt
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
        $rejectorName = $this->rejector?->nama ?? 'Administrator';
        $rejectorRole = $this->rejector?->department ?? 'Admin Kepegawaian';

        return [
            'kategori'                => 'kegiatan_ditolak',
            'judul'                   => 'Laporan Kegiatan Ditolak',
            'laporan_id'              => $this->laporan->id,
            'nama_kegiatan'           => $this->laporan->nama_kegiatan,
            'tanggal_kegiatan'        => Carbon::parse($this->laporan->tanggal, 'Asia/Makassar')->toDateString(),
            'tanggal_penolakan'       => $this->rejectedAt->format('Y-m-d H:i:s'),
            'tanggal_penolakan_label' => $this->rejectedAt->copy()->locale('id')->isoFormat('D MMM Y, HH:mm') . ' WITA',
            'penolak_id'              => $this->rejector?->id,
            'penolak_nama'            => $rejectorName,
            'penolak_jabatan'         => $rejectorRole,
            'alasan_penolakan'        => $this->alasan,
        ];
    }
}
