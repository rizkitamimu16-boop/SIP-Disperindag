<?php

namespace App\Console\Commands;

use App\Models\Pegawai;
use App\Models\PengaturanKantor;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\SuratPeringatan;
use App\Services\HolidayService;
use App\Services\JadwalKerjaService;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

#[Signature('absensi:alpha')]
#[Description('Otomatisasi Alpha sesuai jadwal pegawai, hari libur, dan pengajuan izin (WITA)')]
class TandaiAlphaOtomatis extends Command
{
    public function handle(HolidayService $holidayService): int
    {
        $nowWita = Carbon::now('Asia/Makassar');
        $today = $nowWita->copy()->startOfDay();
        $dateString = $today->toDateString();

        // 1. Sinkronkan/periksa tabel hari libur lokal terlebih dahulu (opsional sync API non-blocking)
        $holidayService->syncFromApi((int) $today->year);
        if ($holidayService->isHoliday($today)) {
            $namaLibur = $holidayService->getHolidayName($today) ?? 'Libur Resmi';
            $this->info("Hari ini libur ({$namaLibur}). Otomatisasi Alpha dilewati.");
            Log::info("Otomatisasi Alpha dilewati karena hari libur: {$namaLibur}");
            return self::SUCCESS;
        }

        $office = PengaturanKantor::getPengaturan();
        $pegawais = Pegawai::with('riwayatJadwal')->where('status', 'Aktif')->get();
        $countAlpha = 0;

        foreach ($pegawais as $pegawai) {
            $schedule = JadwalKerjaService::resolveForDate($pegawai, $dateString);
            if (!in_array((int) $today->dayOfWeekIso, $schedule['hari_kerja'], true)) {
                continue;
            }

            $shiftWindow = JadwalKerjaService::getShiftWindow($office, $schedule['shift'], false);
            if (!($shiftWindow['is_configured'] ?? true) || empty($shiftWindow['batas_akhir_masuk'])) {
                continue;
            }
            $batasMasuk = $today->copy()->setTimeFromTimeString($shiftWindow['batas_akhir_masuk']);
            if ($nowWita->lte($batasMasuk)) {
                continue;
            }

            if (Presensi::where('pegawai_id', $pegawai->id)->whereDate('tanggal', $dateString)->exists()) {
                continue;
            }

            $izin = PengajuanIzin::where('pegawai_id', $pegawai->id)
                ->whereDate('tanggal_mulai', '<=', $dateString)
                ->whereDate('tanggal_selesai', '>=', $dateString)
                ->whereIn('status', ['Menunggu Review', 'Disetujui'])
                ->orderByRaw("CASE WHEN status = 'Disetujui' THEN 0 ELSE 1 END")
                ->first();

            if ($izin) {
                if ($izin->status === 'Disetujui') {
                    Presensi::firstOrCreateForDate($pegawai->id, $dateString, [
                        'status'          => $izin->jenis,
                        'status_masuk'    => null,
                        'shift'           => $schedule['shift'],
                        'jenis_kehadiran' => 'Reguler',
                        'keterangan'      => $izin->alasan,
                    ]);
                }
                continue;
            }

            Presensi::firstOrCreateForDate($pegawai->id, $dateString, [
                'status'          => 'Alpha',
                'status_masuk'    => null,
                'shift'           => $schedule['shift'],
                'jenis_kehadiran' => 'Reguler',
                'keterangan'      => 'Tidak hadir tanpa keterangan (Otomatis sistem)',
            ]);

            $countAlpha++;
        }

        SuratPeringatan::syncAllDrafts();

        $this->info("Selesai! {$countAlpha} pegawai ditandai Alpha untuk tanggal {$dateString}.");
        Log::info("Otomatisasi Alpha berjalan. {$countAlpha} pegawai ditandai Alpha pada {$dateString}.");

        return self::SUCCESS;
    }
}
