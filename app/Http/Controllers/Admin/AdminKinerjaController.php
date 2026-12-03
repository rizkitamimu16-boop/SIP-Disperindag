<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\PengaturanKantor;
use App\Models\SkorKinerja;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminKinerjaController extends Controller
{
    public function index(Request $request): View
    {
        $nowWita = Carbon::now('Asia/Makassar');
        $mode = $request->get('mode', 'bulanan');
        $currentPeriod = $request->get('period', $nowWita->format('Y-m'));
        $selectedDate = $request->get('date', $nowWita->toDateString());

        if ($mode === 'harian') {
            $periodeKey = $selectedDate;
            $periodLabel = Carbon::parse($selectedDate, 'Asia/Makassar')->locale('id')->isoFormat('D MMMM Y');
        } else {
            $mode = 'bulanan';
            $periodeKey = $currentPeriod;
            $periodLabel = Carbon::parse($currentPeriod . '-01', 'Asia/Makassar')->locale('id')->isoFormat('MMMM Y');
        }

        $user = auth()->user();
        $isKabid = $user ? $user->isKabid() : false;
        $kabidBidang = $isKabid ? $user->bidang : null;

        $query = Pegawai::with('riwayatJadwal')->where('status', 'Aktif');

        if ($isKabid) {
            $query->where('bidang', $kabidBidang);
        } elseif ($request->filled('bidang') && $request->bidang !== 'Semua Bidang') {
            $query->where('bidang', $request->bidang);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', '%' . $search . '%')
                    ->orWhere('nip', 'like', '%' . $search . '%');
            });
        }

        $pegawais = $query->orderBy('nama')->get();
        $scores = SkorKinerja::calculateBatchScores($pegawais, $periodeKey)
            ->sortByDesc('nilai_akhir')
            ->values();

        $scoreCount = $scores->count();
        $avgKehadiran = $scoreCount > 0 ? ($scores->sum('nilai_kehadiran') / $scoreCount) : 0.0;
        $avgProduktivitas = $scoreCount > 0 ? ($scores->sum('nilai_produktivitas') / $scoreCount) : 0.0;
        $avgKualitas = $scoreCount > 0 ? ($scores->sum('nilai_kualitas') / $scoreCount) : 0.0;

        // Grafik Tren berbasis baca murni tanpa mutasi DB pada GET request
        $trendLabels = [];
        $trendScores = [];

        if ($mode === 'harian') {
            $baseDate = Carbon::parse($selectedDate, 'Asia/Makassar');
            $dateKeys = [];
            for ($i = 6; $i >= 0; $i--) {
                $tDate = (clone $baseDate)->subDays($i);
                $dateKeys[] = $tDate->toDateString();
                $trendLabels[] = $tDate->locale('id')->isoFormat('D MMM');
            }
            $trendScores = SkorKinerja::calculateBatchDailyTrendScores($pegawais, $dateKeys);
        } else {
            $baseMonth = Carbon::parse($currentPeriod . '-01', 'Asia/Makassar');
            for ($i = 5; $i >= 0; $i--) {
                $tMonth = (clone $baseMonth)->subMonths($i);
                $mKey = $tMonth->format('Y-m');
                $monthScores = SkorKinerja::calculateBatchScores($pegawais, $mKey);

                $trendLabels[] = $tMonth->locale('id')->isoFormat('MMM Y');
                $trendScores[] = $monthScores->isNotEmpty()
                    ? round($monthScores->avg('nilai_akhir'), 1)
                    : 0.0;
            }
        }

        $nonNullTrends = array_values(array_filter($trendScores, fn ($v) => $v !== null));
        $trendLabelBadge = 'Belum Ada Tren';
        $trendBadgeClass = 'bg-slate-100 text-slate-600';
        if (count($nonNullTrends) >= 2 && $scoreCount > 0) {
            $firstVal = (float) $nonNullTrends[0];
            $lastVal = (float) $nonNullTrends[count($nonNullTrends) - 1];
            if ($lastVal > $firstVal) {
                $trendLabelBadge = 'Tren Meningkat ↑';
                $trendBadgeClass = 'bg-emerald-100 text-emerald-800';
            } elseif ($lastVal < $firstVal) {
                $trendLabelBadge = 'Tren Menurun ↓';
                $trendBadgeClass = 'bg-rose-100 text-rose-800';
            } else {
                $trendLabelBadge = 'Tren Stabil →';
                $trendBadgeClass = 'bg-blue-100 text-blue-800';
            }
        }

        $pengaturan = PengaturanKantor::getPengaturan();

        return view('admin.indeks-kinerja', [
            'scores'          => $scores,
            'skorList'        => $scores,
            'mode'            => $mode,
            'selectedDate'    => $selectedDate,
            'currentPeriod'   => $currentPeriod,
            'periodLabel'     => $periodLabel,
            'pengaturan'      => $pengaturan,
            'trendLabelBadge' => $trendLabelBadge,
            'trendBadgeClass' => $trendBadgeClass,
            'chartData'       => json_encode([
                'radar'        => [round($avgKehadiran, 1), round($avgProduktivitas, 1), round($avgKualitas, 1)],
                'radar_labels' => [
                    'Kehadiran (' . floatval($pengaturan->bobot_kehadiran ?? 60) . '%)',
                    'Produktivitas (' . floatval($pengaturan->bobot_produktivitas ?? 25) . '%)',
                    'Kualitas (' . floatval($pengaturan->bobot_kualitas ?? 15) . '%)',
                ],
                'trend_labels' => $trendLabels,
                'trend_data'   => $trendScores,
            ]),
            'isKabid'         => $isKabid,
            'kabidBidang'     => $kabidBidang,
        ]);
    }
}
