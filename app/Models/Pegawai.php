<?php

namespace App\Models;

use App\Services\JadwalKerjaService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pegawai extends Model
{
    use HasFactory;

    protected $table = 'pegawai';

    // 4 Bidang Resmi Instansi Disperindag Kota Gorontalo (PRD Bab 65.2)
    public const BIDANG_RESMI = [
        'Perindustrian',
        'Perdagangan',
        'Sekretariat',
        'Perlindungan Konsumen',
    ];

    // Alias konstanta lama untuk kompatibilitas
    public const DEPARTMENTS = self::BIDANG_RESMI;

    protected $fillable = [
        'nip',
        'nama',
        'no_hp',
        'jabatan',
        'bidang',
        'alamat',
        'foto',
        'status',
        'shift',
        'hari_kerja',
        'jadwal_harian',
        'siklus_sp_aktif',
    ];

    protected function casts(): array
    {
        return [
            'hari_kerja'      => 'array',
            'jadwal_harian'   => 'array',
            'siklus_sp_aktif' => 'integer',
        ];
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'pegawai_id');
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class, 'pegawai_id');
    }

    public function laporanKegiatan(): HasMany
    {
        return $this->hasMany(LaporanKegiatan::class, 'pegawai_id');
    }

    public function pengajuanIzin(): HasMany
    {
        return $this->hasMany(PengajuanIzin::class, 'pegawai_id');
    }

    public function skorKinerja(): HasMany
    {
        return $this->hasMany(SkorKinerja::class, 'pegawai_id');
    }

    public function catatanAlpha(): HasMany
    {
        return $this->hasMany(CatatanAlpha::class, 'pegawai_id');
    }

    public function suratPeringatan(): HasMany
    {
        return $this->hasMany(SuratPeringatan::class, 'pegawai_id');
    }

    public function riwayatJadwal(): HasMany
    {
        return $this->hasMany(RiwayatJadwalPegawai::class, 'pegawai_id');
    }

    public function riwayatResetSp(): HasMany
    {
        return $this->hasMany(RiwayatResetSp::class, 'pegawai_id');
    }

    /**
     * Selesaikan jadwal aktif (shift + hari_kerja) pada tanggal tertentu tanpa merusak historis.
     *
     * @return array{shift: string, hari_kerja: array<int>}
     */
    public function resolveScheduleForDate(string|Carbon $date): array
    {
        return JadwalKerjaService::resolveForDate($this, $date);
    }

    /**
     * Daftar nama hari kerja terformat untuk tampilan.
     */
    public function getHariKerjaLabelAttribute(): string
    {
        $days = JadwalKerjaService::normalizeHariKerja($this->hari_kerja);
        $names = array_map(fn ($d) => JadwalKerjaService::NAMA_HARI[$d] ?? (string) $d, $days);

        return implode(', ', $names);
    }

    /**
     * Peta jadwal kerja per hari (ISO 1..7) yang sudah dinormalisasi.
     *
     * @return array<string, string|null>
     */
    public function getNormalizedJadwalHarianAttribute(): array
    {
        return JadwalKerjaService::normalizeJadwalHarian($this->jadwal_harian, $this->shift, $this->hari_kerja);
    }

    /**
     * Ringkasan jadwal harian terformat untuk kolom tabel pegawai.
     */
    public function getJadwalMingguanSummaryAttribute(): string
    {
        return JadwalKerjaService::formatDailyScheduleSummary($this->normalized_jadwal_harian);
    }

    // Accessor kompatibilitas bahasa
    public function getNameAttribute(): string
    {
        return $this->nama ?? '';
    }

    public function getEmployeeNumberAttribute(): string
    {
        return $this->nip ?? '';
    }

    public function getDepartmentAttribute(): string
    {
        return $this->bidang ?? '';
    }

    public function getPositionAttribute(): string
    {
        return $this->jabatan ?? '';
    }
}
