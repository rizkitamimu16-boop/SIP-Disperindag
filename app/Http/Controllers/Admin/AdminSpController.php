<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\PengaturanKantor;
use App\Models\RiwayatResetSp;
use App\Models\SuratPeringatan;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminSpController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $isKabid = $user ? $user->isKabid() : false;
        $kabidBidang = $isKabid ? $user->bidang : null;

        $query = SuratPeringatan::with('pegawai')->latest();

        if ($isKabid) {
            $query->whereHas('pegawai', fn ($q) => $q->where('bidang', $kabidBidang));
        } elseif ($request->filled('bidang') && in_array($request->bidang, Pegawai::BIDANG_RESMI, true)) {
            $query->whereHas('pegawai', fn ($q) => $q->where('bidang', $request->bidang));
        }

        if ($request->filled('sp_level')) {
            $level = str_replace(['SP', '-'], '', (string) $request->sp_level);
            $query->where('tingkat_sp', 'SP-' . $level);
        }

        if ($request->filled('status')) {
            if (in_array($request->status, ['Pending Review', 'Draft'], true)) {
                $query->where(function ($q) {
                    $q->whereNull('nomor_surat')->orWhere('nomor_surat', '');
                });
            } elseif (in_array($request->status, ['Terbit', 'Aktif'], true)) {
                $query->whereNotNull('nomor_surat')->where('nomor_surat', '!=', '');
            } else {
                $query->where('status', $request->status);
            }
        }

        $spLetters = $query->get();

        // Status pemantauan siklus pelanggaran aktif (Peringatan 1 -> Peringatan 2 -> Draft SP-1)
        $pegawaiQuery = Pegawai::where('status', 'Aktif')->orderBy('nama');
        if ($isKabid) {
            $pegawaiQuery->where('bidang', $kabidBidang);
        } elseif ($request->filled('bidang') && in_array($request->bidang, Pegawai::BIDANG_RESMI, true)) {
            $pegawaiQuery->where('bidang', $request->bidang);
        }
        $cycleSummaries = SuratPeringatan::getCycleSummariesForEmployees($pegawaiQuery->get())
            ->filter(fn ($item) => $item->total_pelanggaran > 0 || $item->siklus_aktif > 1)
            ->values();

        $resetQuery = RiwayatResetSp::with(['pegawai', 'admin'])->latest();
        if ($isKabid) {
            $resetQuery->whereHas('pegawai', fn ($q) => $q->where('bidang', $kabidBidang));
        }
        $riwayatResetList = $resetQuery->limit(50)->get();

        $settings = PengaturanKantor::getPengaturan();

        return view('admin.surat-peringatan', [
            'spLetters'        => $spLetters,
            'cycleSummaries'   => $cycleSummaries,
            'riwayatResetList' => $riwayatResetList,
            'settings'         => $settings,
            'isKabid'          => $isKabid,
            'kabidBidang'      => $kabidBidang,
        ]);
    }

    public function terbitkan(Request $request, $id): RedirectResponse
    {
        if (auth()->user() && auth()->user()->isKabid()) {
            abort(403, 'Kepala Bidang tidak memiliki wewenang untuk menerbitkan Surat Peringatan (SP).');
        }

        $sp = SuratPeringatan::with('pegawai')->findOrFail($id);

        if (!empty($sp->nomor_surat) && $sp->status === 'Aktif') {
            return back()->with('error', "Surat Peringatan {$sp->tingkat_sp} ini sudah pernah diterbitkan (Nomor: {$sp->nomor_surat}).");
        }

        $request->merge([
            'nomor_surat' => trim((string) $request->input('nomor_surat', '')),
        ]);

        $validated = $request->validate([
            'nomor_surat' => [
                'required',
                'string',
                'max:100',
                Rule::unique('surat_peringatan', 'nomor_surat')->ignore($sp->id),
            ],
        ], [
            'nomor_surat.required' => 'Nomor surat resmi wajib diisi secara manual.',
            'nomor_surat.unique'   => 'Nomor surat resmi tersebut sudah digunakan oleh Surat Peringatan lain.',
        ]);

        $sp->update([
            'nomor_surat'    => trim($validated['nomor_surat']),
            'tanggal_terbit' => Carbon::now('Asia/Makassar')->format('Y-m-d'),
            'status'         => 'Aktif',
        ]);

        return back()->with('success', "Surat Peringatan {$sp->tingkat_sp} untuk pegawai {$sp->pegawai->nama} berhasil diterbitkan.");
    }

    /**
     * Reset siklus pelanggaran SP secara manual oleh Admin dengan log audit wajib berisi alasan.
     * Kabid dilarang keras mengakses aksi ini (403).
     */
    public function resetCycle(Request $request, int $pegawaiId): RedirectResponse
    {
        $user = auth()->user();
        if (!$user || $user->isKabid()) {
            abort(403, 'Kepala Bidang tidak memiliki wewenang untuk mereset siklus pelanggaran atau SP.');
        }

        $validated = $request->validate([
            'alasan' => 'required|string|min:5|max:500',
        ], [
            'alasan.required' => 'Alasan reset siklus pelanggaran wajib diisi untuk catatan audit.',
            'alasan.min'      => 'Alasan reset minimal 5 karakter agar jelas untuk jejak audit.',
        ]);

        $pegawai = Pegawai::findOrFail($pegawaiId);
        $audit = SuratPeringatan::resetSiklusForPegawai($pegawai, $user, $validated['alasan']);

        return back()->with(
            'success',
            "Siklus pelanggaran {$pegawai->nama} berhasil direset dari Siklus #{$audit->siklus_sebelumnya} ke Siklus #{$audit->siklus_baru}. Seluruh riwayat pelanggaran & SP lama tetap tersimpan dalam log audit."
        );
    }

    public function exportPdf($id)
    {
        $user = auth()->user();
        $sp = SuratPeringatan::with('pegawai')->findOrFail($id);

        if ($user && $user->isKabid() && ($sp->pegawai->bidang ?? '') !== $user->bidang) {
            abort(403, 'Kepala Bidang hanya dapat mengunduh PDF Surat Peringatan pegawai di bidangnya sendiri.');
        }

        if (empty($sp->nomor_surat)) {
            return back()->with('error', 'Surat Peringatan belum diterbitkan (belum ada nomor surat).');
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
