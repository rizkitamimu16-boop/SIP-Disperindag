<?php

namespace App\Models;

use App\Services\HolidayService;
use App\Services\JadwalKerjaService;
use App\Support\SecureFileHandler;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class SuratPeringatan extends Model
{
    use HasFactory;

    protected $table = 'surat_peringatan';

    protected $fillable = [
        'pegawai_id',
        'siklus_sp',
        'tingkat_sp',
        'jumlah_alpha',
        'alasan',
        'jumlah_terlambat',
        'nomor_surat',
        'tanggal_terbit',
        'dokumen',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terbit'   => 'date',
            'siklus_sp'        => 'integer',
            'jumlah_alpha'     => 'integer',
            'jumlah_terlambat' => 'integer',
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

    public function getDokumenUrlAttribute(): ?string
    {
        return SecureFileHandler::mediaUrl($this->dokumen);
    }

    public function getIsDraftAttribute(): bool
    {
        return empty($this->nomor_surat);
    }

    public function getIsTerbitAttribute(): bool
    {
        return !empty($this->nomor_surat);
    }

    /**
     * Ringkasan status pelanggaran dan tahap peringatan pada siklus SP aktif saat ini:
     * - Pelanggaran 1 -> Peringatan 1
     * - Pelanggaran 2 -> Peringatan 2
     * - Pelanggaran >= 3 -> Memicu Draft SP-1 (tanpa auto-eskalasi ke SP-2/SP-3).
     *
     * @return array{
     *   siklus_aktif: int,
     *   jumlah_alpha: int,
     *   jumlah_terlambat: int,
     *   total_pelanggaran: int,
     *   tahap_peringatan: string
     * }
     */
    public static function getCycleSummary(Pegawai $pegawai): array
    {
        $siklus = (int) ($pegawai->siklus_sp_aktif ?: 1);
        $lastReset = RiwayatResetSp::where('pegawai_id', $pegawai->id)
            ->orderByDesc('id')
            ->first();
        $cutoffPresensiId = (int) ($lastReset?->max_presensi_id ?? 0);

        $presensiAlpha = Presensi::where('pegawai_id', $pegawai->id)
            ->where('id', '>', $cutoffPresensiId)
            ->where('status', 'Alpha')
            ->get(['id', 'tanggal', 'keterangan']);

        $presensiTerlambatShift = Presensi::where('pegawai_id', $pegawai->id)
            ->where('id', '>', $cutoffPresensiId)
            ->whereIn('shift', ['Pagi', 'Siang'])
            ->where('status', 'Terlambat')
            ->get(['id', 'tanggal', 'shift']);

        // Hitung juga catatan manual tanpa tautan presensi_id pada siklus aktif
        $manualAlphaCount = CatatanAlpha::where('pegawai_id', $pegawai->id)
            ->where('siklus_sp', $siklus)
            ->where('status', 'Aktif')
            ->whereNull('presensi_id')
            ->where('jenis_pelanggaran', '!=', 'Terlambat')
            ->count();

        $manualLateCount = CatatanAlpha::where('pegawai_id', $pegawai->id)
            ->where('siklus_sp', $siklus)
            ->where('status', 'Aktif')
            ->whereNull('presensi_id')
            ->where('jenis_pelanggaran', 'Terlambat')
            ->count();

        $alphaCount = $presensiAlpha->count() + $manualAlphaCount;
        $lateShiftCount = $presensiTerlambatShift->count() + $manualLateCount;
        $totalPelanggaran = $alphaCount + $lateShiftCount;

        $office = PengaturanKantor::getPengaturan();
        $ambangSp1 = max(1, (int) ($office->ambang_sp1 ?? 3));

        if ($totalPelanggaran >= $ambangSp1 || $alphaCount >= $ambangSp1 || $lateShiftCount >= $ambangSp1) {
            $tahap = 'Memicu Draft SP-1';
        } elseif ($totalPelanggaran === 2) {
            $tahap = 'Peringatan 2';
        } elseif ($totalPelanggaran === 1) {
            $tahap = 'Peringatan 1';
        } else {
            $tahap = 'Aman';
        }

        return [
            'siklus_aktif'      => $siklus,
            'jumlah_alpha'      => $alphaCount,
            'jumlah_terlambat'  => $lateShiftCount,
            'total_pelanggaran' => $totalPelanggaran,
            'tahap_peringatan'  => $tahap,
            'presensi_alpha'    => $presensiAlpha,
            'presensi_late'     => $presensiTerlambatShift,
        ];
    }

    /**
     * Hitung ringkasan siklus pelanggaran aktif untuk kumpulan pegawai dalam query batch (anti N+1).
     *
     * @param \Illuminate\Support\Collection<int, Pegawai> $pegawaiList
     * @return \Illuminate\Support\Collection<int, object>
     */
    public static function getCycleSummariesForEmployees(\Illuminate\Support\Collection $pegawaiList): \Illuminate\Support\Collection
    {
        if ($pegawaiList->isEmpty()) {
            return collect();
        }

        $pegawaiIds = $pegawaiList->pluck('id')->all();
        $office = PengaturanKantor::getPengaturan();
        $ambangSp1 = max(1, (int) ($office->ambang_sp1 ?? 3));

        $lastResets = RiwayatResetSp::whereIn('pegawai_id', $pegawaiIds)
            ->orderByDesc('id')
            ->get(['id', 'pegawai_id', 'max_presensi_id'])
            ->unique('pegawai_id')
            ->keyBy('pegawai_id');

        $alphaPresensis = Presensi::whereIn('pegawai_id', $pegawaiIds)
            ->where('status', 'Alpha')
            ->get(['id', 'pegawai_id'])
            ->groupBy('pegawai_id');

        $latePresensis = Presensi::whereIn('pegawai_id', $pegawaiIds)
            ->whereIn('shift', ['Pagi', 'Siang'])
            ->where('status', 'Terlambat')
            ->get(['id', 'pegawai_id'])
            ->groupBy('pegawai_id');

        $manualCatatan = CatatanAlpha::whereIn('pegawai_id', $pegawaiIds)
            ->where('status', 'Aktif')
            ->whereNull('presensi_id')
            ->get(['pegawai_id', 'siklus_sp', 'jenis_pelanggaran'])
            ->groupBy('pegawai_id');

        return $pegawaiList->map(function (Pegawai $p) use ($lastResets, $alphaPresensis, $latePresensis, $manualCatatan, $ambangSp1) {
            $siklus = (int) ($p->siklus_sp_aktif ?: 1);
            $cutoff = (int) ($lastResets->get($p->id)?->max_presensi_id ?? 0);

            $alphaFromPresensi = ($alphaPresensis->get($p->id) ?? collect())
                ->where('id', '>', $cutoff)
                ->count();
            $lateFromPresensi = ($latePresensis->get($p->id) ?? collect())
                ->where('id', '>', $cutoff)
                ->count();

            $manualRows = ($manualCatatan->get($p->id) ?? collect())
                ->where('siklus_sp', $siklus);
            $manualAlphaCount = $manualRows->where('jenis_pelanggaran', '!=', 'Terlambat')->count();
            $manualLateCount = $manualRows->where('jenis_pelanggaran', 'Terlambat')->count();

            $alphaCount = $alphaFromPresensi + $manualAlphaCount;
            $lateShiftCount = $lateFromPresensi + $manualLateCount;
            $totalPelanggaran = $alphaCount + $lateShiftCount;

            if ($totalPelanggaran >= $ambangSp1 || $alphaCount >= $ambangSp1 || $lateShiftCount >= $ambangSp1) {
                $tahap = 'Memicu Draft SP-1';
            } elseif ($totalPelanggaran === 2) {
                $tahap = 'Peringatan 2';
            } elseif ($totalPelanggaran === 1) {
                $tahap = 'Peringatan 1';
            } else {
                $tahap = 'Aman';
            }

            return (object) [
                'pegawai'           => $p,
                'siklus_aktif'      => $siklus,
                'jumlah_alpha'      => $alphaCount,
                'jumlah_terlambat'  => $lateShiftCount,
                'total_pelanggaran' => $totalPelanggaran,
                'tahap_peringatan'  => $tahap,
            ];
        });
    }

    /**
     * Sinkronisasi draf SP-1 pada siklus aktif saat ini:
     * - Pelanggaran 1 -> Peringatan 1 (tercatat di catatan_alpha siklus aktif)
     * - Pelanggaran 2 -> Peringatan 2 (tercatat di catatan_alpha siklus aktif)
     * - Pelanggaran >= 3 -> Memicu draft SP-1 (maksimal SP-1, TANPA auto-eskalasi SP-2/SP-3).
     */
    public static function syncDraftSpForPegawai(Pegawai $pegawai): ?self
    {
        return DB::transaction(function () use ($pegawai) {
            $office = PengaturanKantor::getPengaturan();
            $ambangSp1 = max(1, (int) ($office->ambang_sp1 ?? 3));
            $summary = self::getCycleSummary($pegawai);
            $siklus = $summary['siklus_aktif'];

            // Sinkronkan catatan_alpha untuk presensi pelanggaran di siklus aktif agar tercatat Peringatan 1/2/3
            foreach ($summary['presensi_alpha'] as $p) {
                CatatanAlpha::firstOrCreate(
                    [
                        'pegawai_id'  => $pegawai->id,
                        'presensi_id' => $p->id,
                        'siklus_sp'   => $siklus,
                    ],
                    [
                        'tanggal'           => $p->tanggal,
                        'alasan'            => $p->keterangan ?: 'Tidak hadir tanpa keterangan (Alpha)',
                        'jenis_pelanggaran' => 'Alpha',
                        'status'            => 'Aktif',
                    ]
                );
            }

            foreach ($summary['presensi_late'] as $p) {
                CatatanAlpha::firstOrCreate(
                    [
                        'pegawai_id'  => $pegawai->id,
                        'presensi_id' => $p->id,
                        'siklus_sp'   => $siklus,
                    ],
                    [
                        'tanggal'           => $p->tanggal,
                        'alasan'            => "Terlambat pada Shift {$p->shift}",
                        'jenis_pelanggaran' => 'Terlambat',
                        'status'            => 'Aktif',
                    ]
                );
            }

            $alphaCount = $summary['jumlah_alpha'];
            $lateShiftCount = $summary['jumlah_terlambat'];
            $totalPelanggaran = $summary['total_pelanggaran'];

            if ($totalPelanggaran < $ambangSp1) {
                return null;
            }

            // TIDAK ADA auto-eskalasi ke SP-2 / SP-3 dari akumulasi seumur hidup; selalu SP-1 pada siklus aktif.
            $tingkatSp = 'SP-1';

            if ($lateShiftCount > 0 && $alphaCount > 0) {
                $alasanSp = "Akumulasi {$lateShiftCount}x Terlambat Shift Pagi/Siang & {$alphaCount} hari Alpha (Siklus #{$siklus})";
            } elseif ($lateShiftCount >= $ambangSp1) {
                $alasanSp = "Akumulasi {$lateShiftCount}x Terlambat pada Shift Pagi/Siang";
            } else {
                $alasanSp = "Akumulasi {$alphaCount} hari Alpha (Tanpa Keterangan)";
            }

            $existing = self::where('pegawai_id', $pegawai->id)
                ->where('siklus_sp', $siklus)
                ->where('tingkat_sp', $tingkatSp)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if (empty($existing->nomor_surat)) {
                    $existing->update([
                        'jumlah_alpha'     => $alphaCount,
                        'jumlah_terlambat' => $lateShiftCount,
                        'alasan'           => $alasanSp,
                    ]);
                }
                return $existing;
            }

            return self::create([
                'pegawai_id'       => $pegawai->id,
                'siklus_sp'        => $siklus,
                'tingkat_sp'       => $tingkatSp,
                'jumlah_alpha'     => $alphaCount,
                'jumlah_terlambat' => $lateShiftCount,
                'alasan'           => $alasanSp,
                'nomor_surat'      => '',
                'tanggal_terbit'   => Carbon::today('Asia/Makassar')->toDateString(),
                'status'           => 'Aktif',
            ]);
        });
    }

    /**
     * Reset siklus pelanggaran SP secara manual oleh Admin (Kabid dilarang).
     * Menyimpan seluruh histori pelanggaran dan SP lama tanpa menghapusnya secara permanen.
     */
    public static function resetSiklusForPegawai(Pegawai $pegawai, User $admin, string $alasan): RiwayatResetSp
    {
        return DB::transaction(function () use ($pegawai, $admin, $alasan) {
            $lockedPegawai = Pegawai::where('id', $pegawai->id)->lockForUpdate()->firstOrFail();
            $siklusLama = (int) ($lockedPegawai->siklus_sp_aktif ?: 1);
            $summary = self::getCycleSummary($lockedPegawai);
            $maxPresensiId = (int) (Presensi::where('pegawai_id', $lockedPegawai->id)->max('id') ?? 0);

            // Arsipkan status catatan pelanggaran siklus lama menjadi 'Direset' (data historis tetap utuh)
            CatatanAlpha::where('pegawai_id', $lockedPegawai->id)
                ->where('siklus_sp', $siklusLama)
                ->where('status', 'Aktif')
                ->update(['status' => 'Direset']);

            $audit = RiwayatResetSp::create([
                'pegawai_id'         => $lockedPegawai->id,
                'siklus_sebelumnya'  => $siklusLama,
                'siklus_baru'        => $siklusLama + 1,
                'jumlah_pelanggaran' => $summary['total_pelanggaran'],
                'max_presensi_id'    => $maxPresensiId,
                'alasan'             => trim($alasan),
                'direset_oleh'       => $admin->id,
            ]);

            $lockedPegawai->update([
                'siklus_sp_aktif' => $siklusLama + 1,
            ]);

            return $audit;
        });
    }

    /**
     * Otomatisasi pencatatan Alpha di tabel presensi untuk hari kerja pegawai (WITA)
     * dengan menghormati hari libur (tabel hari_libur),
     * hari kerja khusus pegawai, dan batas_akhir_masuk per shift pegawai.
     */
    public static function autoRecordMissingAlphas(): void
    {
        $office = PengaturanKantor::getPengaturan();
        $holidayService = app(HolidayService::class);
        $nowWita = Carbon::now('Asia/Makassar');
        $todayWita = Carbon::today('Asia/Makassar');

        $startOfMonth = (clone $todayWita)->startOfMonth();
        $maxLookback = (clone $todayWita)->subDays(30);
        $startDate = $startOfMonth->lt($maxLookback) ? $maxLookback : $startOfMonth;

        $pegawais = Pegawai::with('riwayatJadwal')->where('status', 'Aktif')->get();

        $currentDate = clone $startDate;
        while ($currentDate->lte($todayWita)) {
            $dateStr = $currentDate->toDateString();

            // Lewati hari libur resmi
            if ($holidayService->isHoliday($dateStr)) {
                $currentDate->addDay();
                continue;
            }

            $isToday = ($dateStr === $todayWita->toDateString());

            foreach ($pegawais as $pegawai) {
                $schedule = JadwalKerjaService::resolveForDate($pegawai, $dateStr);
                if (!in_array((int) $currentDate->dayOfWeekIso, $schedule['hari_kerja'], true)) {
                    continue;
                }

                if ($pegawai->created_at && Carbon::parse($pegawai->created_at, 'Asia/Makassar')->toDateString() > $dateStr) {
                    continue;
                }

                $shiftWindow = JadwalKerjaService::getShiftWindow($office, $schedule['shift'], false);
                if (!($shiftWindow['is_configured'] ?? true) || empty($shiftWindow['batas_akhir_masuk'])) {
                    continue;
                }
                $batasMasukHariIni = (clone $currentDate)->setTimeFromTimeString($shiftWindow['batas_akhir_masuk']);
                if ($isToday && $nowWita->lte($batasMasukHariIni)) {
                    continue;
                }

                $sudahAdaPresensi = Presensi::where('pegawai_id', $pegawai->id)
                    ->whereDate('tanggal', $dateStr)
                    ->exists();

                if ($sudahAdaPresensi) {
                    continue;
                }

                $izin = PengajuanIzin::where('pegawai_id', $pegawai->id)
                    ->whereDate('tanggal_mulai', '<=', $dateStr)
                    ->whereDate('tanggal_selesai', '>=', $dateStr)
                    ->whereIn('status', ['Menunggu Review', 'Disetujui'])
                    ->orderByRaw("CASE WHEN status = 'Disetujui' THEN 0 ELSE 1 END")
                    ->first();

                if ($izin) {
                    if ($izin->status === 'Disetujui') {
                        Presensi::firstOrCreateForDate($pegawai->id, $dateStr, [
                            'status'          => $izin->jenis,
                            'status_masuk'    => null,
                            'shift'           => $schedule['shift'],
                            'jenis_kehadiran' => 'Reguler',
                            'keterangan'      => $izin->alasan,
                        ]);
                    }
                    continue;
                }

                Presensi::firstOrCreateForDate($pegawai->id, $dateStr, [
                    'status'          => 'Alpha',
                    'status_masuk'    => null,
                    'shift'           => $schedule['shift'],
                    'jenis_kehadiran' => 'Reguler',
                    'keterangan'      => 'Tidak hadir tanpa keterangan (Otomatis sistem)',
                ]);
            }

            $currentDate->addDay();
        }
    }

    /**
     * Sinkronisasi seluruh pegawai aktif yang mencapai ambang batas SP-1 pada siklus aktifnya.
     */
    public static function syncAllDrafts(): void
    {
        self::autoRecordMissingAlphas();

        $pegawais = Pegawai::with('riwayatJadwal')->where('status', 'Aktif')->get();
        foreach ($pegawais as $pegawai) {
            self::syncDraftSpForPegawai($pegawai);
        }
    }
}
