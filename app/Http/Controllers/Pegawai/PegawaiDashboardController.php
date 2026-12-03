<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\LaporanKegiatan;
use App\Models\PengajuanIzin;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Models\SkorKinerja;
use App\Services\HolidayService;
use App\Services\JadwalKerjaService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PegawaiDashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $employee = $user->pegawai?->load('riwayatJadwal');
        $officeSettings = PengaturanKantor::getPengaturan();
        $holidayService = app(HolidayService::class);
        $nowWita = Carbon::now('Asia/Makassar');
        $today = $nowWita->toDateString();
        $currentMonth = $nowWita->month;
        $currentYear = $nowWita->year;
        $currentPeriod = $nowWita->format('Y-m');

        $todayAttendance = null;
        $todaySchedule = null;
        $recentAttendances = collect();

        $hasReportedToday = false;
        $laporanTerverifikasiCount = 0;

        $attendancePercentage = '0%';
        $attendanceDelta = 'Periode Aktif';
        $totalHadirBulanIni = 0;
        $totalHariKerjaBulanIni = 0;
        $terlambatCount = 0;
        $terlambatMenit = 0;
        $izinSakitCount = 0;

        $totalLaporanKegiatan = 0;
        $persenLaporan = '0%';

        $ikpScore = 0;
        $ikpScoreText = 'Belum Tersedia';
        $chartRadarData = [0, 0, 0];
        $sisaCuti = 12;

        if ($employee) {
            $todaySchedule = JadwalKerjaService::resolveForDate($employee, $today);

            $todayAttendance = Presensi::where('pegawai_id', $employee->id)
                ->whereDate('tanggal', $today)
                ->first();

            $recentAttendances = Presensi::where('pegawai_id', $employee->id)
                ->latest('tanggal')
                ->take(5)
                ->get();

            $hasReportedToday = LaporanKegiatan::where('pegawai_id', $employee->id)
                ->whereDate('tanggal', $today)
                ->where('status_verifikasi', '!=', 'Ditolak')
                ->exists();

            $laporanTerverifikasiCount = LaporanKegiatan::where('pegawai_id', $employee->id)
                ->whereYear('tanggal', $currentYear)
                ->whereMonth('tanggal', $currentMonth)
                ->where('status_verifikasi', 'Disetujui')
                ->count();

            // Hitung jumlah hari kerja efektif pegawai pada bulan berjalan & sampai hari ini
            $monthStart = $nowWita->copy()->startOfMonth();
            $monthEnd = $nowWita->copy()->endOfMonth();
            $scheduledDaysInMonth = [];
            $cursor = $monthStart->copy();
            while ($cursor->lte($monthEnd)) {
                if (JadwalKerjaService::isWorkDayForPegawai($employee, $cursor, $holidayService)) {
                    $scheduledDaysInMonth[] = $cursor->toDateString();
                }
                $cursor->addDay();
            }
            $totalHariKerjaBulanIni = count($scheduledDaysInMonth);

            $monthPresensis = Presensi::where('pegawai_id', $employee->id)
                ->whereYear('tanggal', $currentYear)
                ->whereMonth('tanggal', $currentMonth)
                ->get()
                ->keyBy(fn ($p) => Carbon::parse($p->tanggal, 'Asia/Makassar')->toDateString());

            $hadirStatuses = ['Hadir', 'Terlambat', 'WFH', 'Dinas Luar'];
            foreach ($scheduledDaysInMonth as $workDateStr) {
                $p = $monthPresensis->get($workDateStr);
                if ($p) {
                    if (in_array($p->status, $hadirStatuses, true)) {
                        $totalHadirBulanIni++;
                    }
                    if ($p->status === 'Terlambat') {
                        $terlambatCount++;
                        if (!empty($p->jam_masuk)) {
                            $dayCarbon = Carbon::parse($workDateStr, 'Asia/Makassar');
                            $schedDay = JadwalKerjaService::resolveForDate($employee, $dayCarbon);
                            $winDay = JadwalKerjaService::getShiftWindow(
                                $officeSettings,
                                $p->shift ?: $schedDay['shift'],
                                false
                            );
                            if (!empty($winDay['batas_terlambat'])) {
                                $jamBatas = Carbon::createFromTimeString($winDay['batas_terlambat'], 'Asia/Makassar');
                                $jamMasuk = Carbon::createFromTimeString(substr((string) $p->jam_masuk, 0, 8), 'Asia/Makassar');
                                if ($jamMasuk->gt($jamBatas)) {
                                    $terlambatMenit += $jamBatas->diffInMinutes($jamMasuk);
                                }
                            }
                        }
                    }
                }
            }

            // Hitung hari kerja aktual untuk Izin/Sakit bulan ini dan Cuti tahun ini
            $approvedLeaves = PengajuanIzin::where('pegawai_id', $employee->id)
                ->where('status', 'Disetujui')
                ->whereDate('tanggal_selesai', '>=', $nowWita->copy()->startOfYear()->toDateString())
                ->whereDate('tanggal_mulai', '<=', $nowWita->copy()->endOfYear()->toDateString())
                ->get();

            $cutiDiambilHari = 0;
            foreach ($approvedLeaves as $leave) {
                $lStart = Carbon::parse($leave->tanggal_mulai, 'Asia/Makassar')->startOfDay();
                $lEnd = Carbon::parse($leave->tanggal_selesai, 'Asia/Makassar')->startOfDay();

                if (in_array($leave->jenis, ['Izin', 'Sakit'], true)) {
                    $cStart = $lStart->copy()->max($monthStart);
                    $cEnd = $lEnd->copy()->min($monthEnd);
                    while ($cStart->lte($cEnd)) {
                        if (JadwalKerjaService::isWorkDayForPegawai($employee, $cStart, $holidayService)) {
                            $izinSakitCount++;
                        }
                        $cStart->addDay();
                    }
                } elseif ($leave->jenis === 'Cuti') {
                    $yStart = $nowWita->copy()->startOfYear();
                    $yEnd = $nowWita->copy()->endOfYear();
                    $cStart = $lStart->copy()->max($yStart);
                    $cEnd = $lEnd->copy()->min($yEnd);
                    while ($cStart->lte($cEnd)) {
                        if (JadwalKerjaService::isWorkDayForPegawai($employee, $cStart, $holidayService)) {
                            $cutiDiambilHari++;
                        }
                        $cStart->addDay();
                    }
                }
            }
            $sisaCuti = max(0, 12 - $cutiDiambilHari);

            $totalLaporanKegiatan = LaporanKegiatan::where('pegawai_id', $employee->id)
                ->whereYear('tanggal', $currentYear)
                ->whereMonth('tanggal', $currentMonth)
                ->where('status_verifikasi', '!=', 'Ditolak')
                ->count();

            $currentPct = ($totalHariKerjaBulanIni > 0)
                ? (int) min(100, round(($totalHadirBulanIni / $totalHariKerjaBulanIni) * 100))
                : 0;
            $attendancePercentage = $currentPct . '%';
            $persenLaporan = ($totalHariKerjaBulanIni > 0)
                ? min(100, round(($totalLaporanKegiatan / $totalHariKerjaBulanIni) * 100)) . '%'
                : '0%';

            // Bandingkan dengan persentase kehadiran bulan lalu jika memiliki data historis
            $prevMonth = $nowWita->copy()->subMonthNoOverflow();
            $prevHadirCount = Presensi::where('pegawai_id', $employee->id)
                ->whereYear('tanggal', $prevMonth->year)
                ->whereMonth('tanggal', $prevMonth->month)
                ->whereIn('status', $hadirStatuses)
                ->count();
            $prevHasAnyRecord = Presensi::where('pegawai_id', $employee->id)
                ->whereYear('tanggal', $prevMonth->year)
                ->whereMonth('tanggal', $prevMonth->month)
                ->exists();

            if ($prevHasAnyRecord) {
                $prevWorkdays = 0;
                $pmCur = $prevMonth->copy()->startOfMonth();
                $pmEnd = $prevMonth->copy()->endOfMonth();
                while ($pmCur->lte($pmEnd)) {
                    if (JadwalKerjaService::isWorkDayForPegawai($employee, $pmCur, $holidayService)) {
                        $prevWorkdays++;
                    }
                    $pmCur->addDay();
                }
                if ($prevWorkdays > 0) {
                    $prevPct = (int) min(100, round(($prevHadirCount / $prevWorkdays) * 100));
                    $diff = $currentPct - $prevPct;
                    $attendanceDelta = ($diff > 0 ? '+' : '') . $diff . '% dr bln lalu';
                }
            }

            $score = SkorKinerja::calculateLiveScore($employee->id, $currentPeriod);
            $ikpScore = round($score->nilai_akhir, 1);
            $ikpScoreText = $score->kategori;
            $chartRadarData = [
                round($score->nilai_kehadiran, 1),
                round($score->nilai_produktivitas, 1),
                round($score->nilai_kualitas, 1),
            ];
        }

        return view('pegawai.dashboard', compact(
            'employee',
            'todayAttendance',
            'todaySchedule',
            'recentAttendances',
            'hasReportedToday',
            'laporanTerverifikasiCount',
            'attendancePercentage',
            'attendanceDelta',
            'totalHadirBulanIni',
            'totalHariKerjaBulanIni',
            'terlambatCount',
            'terlambatMenit',
            'izinSakitCount',
            'totalLaporanKegiatan',
            'persenLaporan',
            'ikpScore',
            'ikpScoreText',
            'chartRadarData',
            'sisaCuti',
            'officeSettings'
        ) + ['pengaturan' => $officeSettings]);
    }
}
