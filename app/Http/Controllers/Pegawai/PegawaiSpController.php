<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\PengaturanKantor;
use App\Models\Presensi;
use App\Models\SuratPeringatan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PegawaiSpController extends Controller
{
    public function index(): View
    {
        $employee = Auth::user()->pegawai;
        $spCount = 0;
        $alphaCount = 0;
        $spLetters = collect();
        $cycleSummary = null;
        $terlambatCount = 0;
        $terlambatMenit = 0;
        $ketepatanWaktu = 100;
        $officeSettings = PengaturanKantor::getPengaturan();

        if ($employee) {
            $employee->load('riwayatJadwal');
            $alphaCount = Presensi::where('pegawai_id', $employee->id)
                ->where('status', 'Alpha')
                ->count();
            $cycleSummary = SuratPeringatan::getCycleSummary($employee);

            // Hitung keterlambatan dan persentase ketepatan waktu pada bulan berjalan
            $nowWita = \Carbon\Carbon::now('Asia/Makassar');
            $monthPresensis = Presensi::where('pegawai_id', $employee->id)
                ->whereYear('tanggal', $nowWita->year)
                ->whereMonth('tanggal', $nowWita->month)
                ->whereIn('status', ['Hadir', 'Terlambat', 'WFH'])
                ->get();

            $totalHadirLogs = $monthPresensis->count();
            $onTimeLogs = 0;
            foreach ($monthPresensis as $p) {
                if ($p->status === 'Terlambat') {
                    $terlambatCount++;
                    if (!empty($p->jam_masuk)) {
                        $dCarbon = \Carbon\Carbon::parse($p->tanggal, 'Asia/Makassar');
                        $sched = \App\Services\JadwalKerjaService::resolveForDate($employee, $dCarbon);
                        $win = \App\Services\JadwalKerjaService::getShiftWindow(
                            $officeSettings,
                            $p->shift ?: $sched['shift'],
                            $dCarbon->isFriday()
                        );
                        $batas = \Carbon\Carbon::createFromTimeString($win['batas_terlambat'], 'Asia/Makassar');
                        $masuk = \Carbon\Carbon::createFromTimeString(substr((string) $p->jam_masuk, 0, 8), 'Asia/Makassar');
                        if ($masuk->gt($batas)) {
                            $terlambatMenit += $batas->diffInMinutes($masuk);
                        }
                    }
                } else {
                    $onTimeLogs++;
                }
            }
            if ($totalHadirLogs > 0) {
                $ketepatanWaktu = (int) round(($onTimeLogs / $totalHadirLogs) * 100);
            }

            // Pegawai hanya melihat SP yang sudah diterbitkan resmi (memiliki nomor surat)
            $spLetters = SuratPeringatan::where('pegawai_id', $employee->id)
                ->where('status', 'Aktif')
                ->whereNotNull('nomor_surat')
                ->where('nomor_surat', '!=', '')
                ->latest()
                ->get();
            $spCount = $spLetters->count();
        }

        return view('pegawai.pelanggaran-sp', compact(
            'employee',
            'spCount',
            'alphaCount',
            'spLetters',
            'cycleSummary',
            'terlambatCount',
            'terlambatMenit',
            'ketepatanWaktu',
            'officeSettings'
        ));
    }

    public function exportPdf($id)
    {
        $employee = Auth::user()->pegawai;
        if (!$employee) {
            return back()->with('error', 'Data pegawai tidak ditemukan.');
        }

        $sp = SuratPeringatan::with('pegawai')->find($id);
        if (!$sp) {
            abort(404, 'Surat Peringatan tidak ditemukan.');
        }

        if ($sp->pegawai_id !== $employee->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengunduh Surat Peringatan ini.');
        }

        if (empty($sp->nomor_surat)) {
            return back()->with('error', 'Surat Peringatan belum diterbitkan secara resmi.');
        }

        $settings = PengaturanKantor::getPengaturan();

        $pdf = Pdf::loadView('admin.exports.cetak-sp-pdf', [
            'sp'       => $sp,
            'settings' => $settings,
        ])->setPaper('a4', 'portrait');

        $filename = 'Surat_Peringatan_' . $sp->tingkat_sp . '_' . str_replace(' ', '_', $sp->pegawai->nama) . '.pdf';

        return $pdf->download($filename);
    }
}
