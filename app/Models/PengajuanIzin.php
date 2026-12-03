<?php

namespace App\Models;

use App\Services\HolidayService;
use App\Services\JadwalKerjaService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanIzin extends Model
{
    use HasFactory;

    public const QUOTA_CUTI_TAHUNAN = 12;
    public const STATUS_PENDING = 'Menunggu Review';
    public const STATUS_APPROVED = 'Disetujui';
    public const STATUS_REJECTED = 'Ditolak';
    public const STATUS_CANCELLED = 'Dibatalkan';

    protected $table = 'pengajuan_izin';

    protected $fillable = [
        'pegawai_id',
        'jenis',
        'tanggal_mulai',
        'tanggal_selesai',
        'alasan',
        'dokumen',
        'status',
        'catatan_admin',
        'tanggal_disetujui',
        'diproses_oleh',
        'tanggal_diproses',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai'     => 'date',
            'tanggal_selesai'   => 'date',
            'tanggal_disetujui' => 'datetime',
            'tanggal_diproses'  => 'datetime',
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

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function approvalLogs(): HasMany
    {
        return $this->hasMany(ApprovalLog::class, 'target_id')
            ->where('modul', 'pengajuan_izin')
            ->latest('id');
    }

    public function getDokumenUrlAttribute(): ?string
    {
        return \App\Support\SecureFileHandler::mediaUrl($this->dokumen);
    }

    /**
     * Hitung hari kerja aktual dalam suatu rentang tanggal pada tahun kalender tertentu.
     */
    public static function countWorkDaysInRangeForYear(
        Pegawai $pegawai,
        Carbon $start,
        Carbon $end,
        int $year,
        HolidayService $holidayService
    ): int {
        $yearStart = Carbon::createFromDate($year, 1, 1, 'Asia/Makassar')->startOfDay();
        $yearEnd = Carbon::createFromDate($year, 12, 31, 'Asia/Makassar')->startOfDay();
        $cursor = $start->copy()->startOfDay()->max($yearStart);
        $limit = $end->copy()->startOfDay()->min($yearEnd);

        $days = 0;
        while ($cursor->lte($limit)) {
            if (JadwalKerjaService::isWorkDayForPegawai($pegawai, $cursor, $holidayService)) {
                $days++;
            }
            $cursor->addDay();
        }

        return $days;
    }

    /**
     * Hitung hari kerja cuti yang telah berstatus Disetujui pada tahun tertentu (basis kuota 12 hari).
     */
    public static function countApprovedCutiWorkDaysInYear(
        Pegawai $pegawai,
        int $year,
        HolidayService $holidayService,
        ?int $excludeIzinId = null
    ): int {
        $yearStart = Carbon::createFromDate($year, 1, 1, 'Asia/Makassar')->toDateString();
        $yearEnd = Carbon::createFromDate($year, 12, 31, 'Asia/Makassar')->toDateString();

        $query = self::where('pegawai_id', $pegawai->id)
            ->where('jenis', 'Cuti')
            ->where('status', self::STATUS_APPROVED)
            ->whereDate('tanggal_selesai', '>=', $yearStart)
            ->whereDate('tanggal_mulai', '<=', $yearEnd);

        if ($excludeIzinId !== null) {
            $query->where('id', '!=', $excludeIzinId);
        }

        $total = 0;
        foreach ($query->get() as $leave) {
            $lStart = Carbon::parse($leave->tanggal_mulai, 'Asia/Makassar');
            $lEnd = Carbon::parse($leave->tanggal_selesai, 'Asia/Makassar');
            $total += self::countWorkDaysInRangeForYear($pegawai, $lStart, $lEnd, $year, $holidayService);
        }

        return $total;
    }

    /**
     * Sisa kuota cuti tahunan pegawai pada tahun kalender tertentu.
     */
    public static function getRemainingCutiQuota(Pegawai $pegawai, int $year, HolidayService $holidayService): int
    {
        $used = self::countApprovedCutiWorkDaysInYear($pegawai, $year, $holidayService);
        return max(0, self::QUOTA_CUTI_TAHUNAN - $used);
    }

    /**
     * Hitung kebutuhan hari kerja per tahun kalender untuk satu rentang pengajuan cuti.
     *
     * @return array<int, int>
     */
    public static function countWorkDaysByYear(
        Pegawai $pegawai,
        Carbon $start,
        Carbon $end,
        HolidayService $holidayService
    ): array {
        $byYear = [];
        for ($y = (int) $start->year; $y <= (int) $end->year; $y++) {
            $days = self::countWorkDaysInRangeForYear($pegawai, $start, $end, $y, $holidayService);
            if ($days > 0) {
                $byYear[$y] = $days;
            }
        }

        return $byYear;
    }
}
