<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\PengajuanIzin;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Models\SkorKinerja;
use App\Models\SuratPeringatan;
use App\Services\HolidayService;
use App\Services\JadwalKerjaService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAbsensiController extends Controller
{
    public function index(Request $request, HolidayService $holidayService): View
    {
        $today = Carbon::today('Asia/Makassar')->toDateString();
        $rawDate = (string) $request->get('date', $today);
        $targetDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate) ? $rawDate : $today;
        try {
            $targetCarbon = Carbon::parse($targetDate, 'Asia/Makassar');
        } catch (\Throwable $e) {
            $targetDate = $today;
            $targetCarbon = Carbon::today('Asia/Makassar');
        }

        $user = auth()->user();
        $isKabid = $user ? $user->isKabid() : false;
        $kabidBidang = $isKabid ? $user->bidang : null;

        $pegawaiQuery = Pegawai::with('riwayatJadwal')->where('status', 'Aktif')->orderBy('nama');
        if ($isKabid) {
            $pegawaiQuery->where('bidang', $kabidBidang);
        }
        $pegawaiList = $pegawaiQuery->get();
        $totalPegawai = $pegawaiList->count();

        $presensiQuery = Presensi::with('pegawai')->whereDate('tanggal', $targetDate);
        if ($isKabid) {
            $presensiQuery->whereHas('pegawai', fn ($q) => $q->where('bidang', $kabidBidang));
        }
        $presensiHariIni = $presensiQuery->get()->keyBy('pegawai_id');

        $izinQuery = PengajuanIzin::where('status', 'Disetujui')
            ->whereDate('tanggal_mulai', '<=', $targetDate)
            ->whereDate('tanggal_selesai', '>=', $targetDate);
        if ($isKabid) {
            $izinQuery->whereHas('pegawai', fn ($q) => $q->where('bidang', $kabidBidang));
        }
        $izinsHariIni = $izinQuery->get()->keyBy('pegawai_id');

        $isHoliday = $holidayService->isHoliday($targetCarbon);
        $holidayName = $holidayService->getHolidayName($targetCarbon);

        // Read-only: bangun daftar tampilan harian tanpa melakukan mutasi/penulisan ke DB pada GET request
        $dailyRoster = collect();
        foreach ($pegawaiList as $pegawai) {
            if ($presensiHariIni->has($pegawai->id)) {
                $dailyRoster->push($presensiHariIni->get($pegawai->id));
                continue;
            }

            $schedule = JadwalKerjaService::resolveForDate($pegawai, $targetDate);

            if ($izinsHariIni->has($pegawai->id)) {
                $izin = $izinsHariIni->get($pegawai->id);
                $p = new Presensi([
                    'pegawai_id'      => $pegawai->id,
                    'tanggal'         => $targetDate,
                    'status'          => $izin->jenis,
                    'status_masuk'    => $izin->jenis,
                    'shift'           => $schedule['shift'],
                    'jenis_kehadiran' => 'Reguler',
                    'keterangan'      => $izin->alasan,
                ]);
                $p->setRelation('pegawai', $pegawai);
                $dailyRoster->push($p);
                continue;
            }

            $isWorkDay = !$isHoliday && in_array((int) $targetCarbon->dayOfWeekIso, $schedule['hari_kerja'], true);

            if (!$isWorkDay) {
                $displayStatus = 'Libur';
                $subStatus = $isHoliday ? ($holidayName ?? 'Hari Libur') : 'Di Luar Hari Kerja';
            } else {
                $displayStatus = $targetDate < $today ? 'Alpha' : 'Belum Hadir';
                $subStatus = $targetDate < $today ? 'Tanpa Keterangan' : 'Belum Absen';
            }

            $p = new Presensi([
                'pegawai_id'      => $pegawai->id,
                'tanggal'         => $targetDate,
                'status'          => $displayStatus,
                'status_masuk'    => $subStatus,
                'shift'           => $schedule['shift'],
                'jenis_kehadiran' => 'Reguler',
                'jam_masuk'       => null,
                'jam_pulang'      => null,
            ]);
            $p->setRelation('pegawai', $pegawai);
            $dailyRoster->push($p);
        }

        $pastQuery = Presensi::with('pegawai')
            ->whereDate('tanggal', '!=', $targetDate);
        if ($isKabid) {
            $pastQuery->whereHas('pegawai', fn ($q) => $q->where('bidang', $kabidBidang));
        }
        $pastPresensis = $pastQuery->latest('tanggal')
            ->take(300)
            ->get();

        $combinedPresensi = $dailyRoster->merge($pastPresensis);

        $stats = [
            'tepat_waktu' => $dailyRoster->whereIn('status', ['Hadir', 'WFH'])->filter(fn ($p) => ($p->status_masuk ?? 'Tepat Waktu') !== 'Terlambat')->count(),
            'terlambat'   => $dailyRoster->where('status', 'Terlambat')->count(),
            'alpha'       => $dailyRoster->where('status', 'Alpha')->count(),
            'izin_cuti'   => $dailyRoster->whereIn('status', ['Izin', 'Cuti', 'Sakit', 'Dinas Luar'])->count(),
        ];

        return view('admin.monitoring-absensi', [
            'attendances'  => $combinedPresensi,
            'presensiList' => $combinedPresensi,
            'selectedDate' => $targetDate,
            'totalPegawai' => $totalPegawai,
            'stats'        => $stats,
            'pengaturan'   => PengaturanKantor::getPengaturan(),
            'isKabid'      => $isKabid,
            'kabidBidang'  => $kabidBidang,
        ]);
    }

    public function updateShift(Request $request, $id): RedirectResponse
    {
        $validated = $request->validate([
            'shift' => 'required|in:Full Day,Pagi,Siang,Jumat',
        ]);

        $attendance = Presensi::with('pegawai')->findOrFail($id);
        $user = auth()->user();
        if ($user && $user->isKabid() && ($attendance->pegawai->bidang ?? '') !== $user->bidang) {
            abort(403, 'Anda tidak berwenang mengoreksi shift pegawai di luar bidang Anda.');
        }

        $oldShift = $attendance->shift;
        $attendance->update([
            'shift' => $validated['shift'],
        ]);

        if (in_array($validated['shift'], ['Pagi', 'Siang'], true) && $attendance->status === 'Terlambat' && $attendance->pegawai) {
            SuratPeringatan::syncDraftSpForPegawai($attendance->pegawai);
        }

        if ($attendance->pegawai_id && $attendance->tanggal) {
            $periode = Carbon::parse($attendance->tanggal, 'Asia/Makassar')->format('Y-m');
            SkorKinerja::simpanAtauPerbarui((int) $attendance->pegawai_id, $periode);
        }

        $nama = $attendance->pegawai->nama ?? 'Pegawai';
        $tgl = $attendance->tanggal ? Carbon::parse($attendance->tanggal)->format('d/m/Y') : '-';

        return back()->with('success', "Pola shift {$nama} pada tanggal {$tgl} berhasil dikoreksi menjadi '{$validated['shift']}' (sebelumnya: {$oldShift}).");
    }
}
