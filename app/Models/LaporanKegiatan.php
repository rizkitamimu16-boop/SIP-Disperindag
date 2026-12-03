<?php

namespace App\Models;

use App\Support\SecureFileHandler;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanKegiatan extends Model
{
    use HasFactory;

    protected $table = 'laporan_kegiatan';

    protected $fillable = [
        'pegawai_id',
        'tanggal',
        'nama_kegiatan',
        'deskripsi',
        'foto',
        'surat_tugas',
        'is_tugas_lapangan',
        'waktu_kirim',
        'nilai_produktivitas',
        'kategori_produktivitas',
        'nilai_kualitas',
        'kategori_kualitas',
        'catatan_kualitas',
        'status_verifikasi',
        'diverifikasi_oleh',
        'tanggal_verifikasi',
        'jumlah_revisi',
        'terakhir_direvisi_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal'                => 'date',
            'is_tugas_lapangan'      => 'boolean',
            'nilai_produktivitas'    => 'float',
            'nilai_kualitas'         => 'float',
            'jumlah_revisi'          => 'integer',
            'terakhir_direvisi_pada' => 'datetime',
            'tanggal_verifikasi'     => 'datetime',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function employee(): BelongsTo
    {
        return $this->pegawai();
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function approvalLogs(): HasMany
    {
        return $this->hasMany(ApprovalLog::class, 'target_id')
            ->where('modul', 'laporan_kegiatan')
            ->latest('id');
    }

    public function getFotoUrlAttribute(): ?string
    {
        return SecureFileHandler::mediaUrl($this->foto);
    }

    public function getSuratTugasUrlAttribute(): ?string
    {
        return SecureFileHandler::mediaUrl($this->surat_tugas);
    }

    public function getWaktuKirimFormattedAttribute(): string
    {
        if (!empty($this->waktu_kirim) && $this->waktu_kirim !== '00:00:00' && $this->waktu_kirim !== '00:00') {
            return date('H:i', strtotime($this->waktu_kirim));
        }
        if (!empty($this->created_at)) {
            return Carbon::parse($this->created_at)->timezone('Asia/Makassar')->format('H:i');
        }
        return '08:00';
    }

    /**
     * Hitung skor produktivitas berdasarkan 4 subindikator PRD:
     * 1. Kelengkapan Laporan (25%)
     * 2. Bukti Kegiatan / Foto (25%)
     * 3. Ketepatan Waktu Pelaporan (20%)
     * 4. Jumlah Kegiatan vs Target (30%)
     *
     * @return array{nilai: float, kategori: string, rincian: array}
     */
    public static function hitungProduktivitas(array $data, int $pegawaiId, ?int $excludeId = null): array
    {
        $skorKelengkapan = 0;
        if (!empty($data['nama_kegiatan'])) {
            $skorKelengkapan += 5;
        }
        if (!empty($data['tanggal'])) {
            $skorKelengkapan += 5;
        }
        if (!empty($data['deskripsi'])) {
            $deskripsiLen = strlen(trim((string) $data['deskripsi']));
            if ($deskripsiLen >= 20) {
                $skorKelengkapan += 15;
            } elseif ($deskripsiLen > 0) {
                $skorKelengkapan += 10;
            }
        }

        $skorBukti = !empty($data['foto']) ? 25 : 0;

        $hariIni = Carbon::today('Asia/Makassar')->toDateString();
        $tanggalKegiatan = !empty($data['tanggal'])
            ? Carbon::parse($data['tanggal'], 'Asia/Makassar')->toDateString()
            : $hariIni;

        $tglObj = Carbon::parse($tanggalKegiatan, 'Asia/Makassar');
        $todayObj = Carbon::parse($hariIni, 'Asia/Makassar');
        $selisihHari = abs((int) $tglObj->diffInDays($todayObj));

        if ($tanggalKegiatan === $hariIni) {
            $skorKetepatan = 20;
        } elseif ($selisihHari === 1 && $tglObj->lt($todayObj)) {
            $skorKetepatan = 10;
        } else {
            $skorKetepatan = 0;
        }

        $query = self::where('pegawai_id', $pegawaiId)
            ->whereDate('tanggal', $tanggalKegiatan)
            ->where('status_verifikasi', '!=', 'Ditolak');
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $totalKegiatan = $query->count() + 1;
        $targetHarian = 1;
        $skorJumlah = min(30, round(($totalKegiatan / $targetHarian) * 30, 2));

        $nilaiTotal = min(100.00, round($skorKelengkapan + $skorBukti + $skorKetepatan + $skorJumlah, 2));

        if ($nilaiTotal >= 90) {
            $kategori = 'Sangat Baik';
        } elseif ($nilaiTotal >= 80) {
            $kategori = 'Baik';
        } elseif ($nilaiTotal >= 70) {
            $kategori = 'Cukup';
        } else {
            $kategori = 'Kurang';
        }

        return [
            'nilai'    => (float) $nilaiTotal,
            'kategori' => $kategori,
            'rincian'  => [
                'kelengkapan'     => $skorKelengkapan,
                'bukti'           => $skorBukti,
                'ketepatan_waktu' => $skorKetepatan,
                'jumlah_kegiatan' => $skorJumlah,
            ],
        ];
    }
}
