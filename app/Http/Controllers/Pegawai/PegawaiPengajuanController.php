<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\ApprovalLog;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Services\HolidayService;
use App\Support\SecureFileHandler;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PegawaiPengajuanController extends Controller
{
    public function index(HolidayService $holidayService): View
    {
        $employee = Auth::user()->pegawai;
        $leaveRequests = collect();
        $tahunAktif = (int) Carbon::now('Asia/Makassar')->year;
        $kuotaCuti = PengajuanIzin::QUOTA_CUTI_TAHUNAN;
        $cutiDigunakan = 0;
        $sisaCuti = $kuotaCuti;

        if ($employee) {
            $employee->loadMissing('riwayatJadwal');
            $leaveRequests = PengajuanIzin::with(['pemroses', 'approvalLogs'])
                ->where('pegawai_id', $employee->id)
                ->latest()
                ->get();

            $cutiDigunakan = PengajuanIzin::countApprovedCutiWorkDaysInYear($employee, $tahunAktif, $holidayService);
            $sisaCuti = max(0, $kuotaCuti - $cutiDigunakan);
        }

        return view('pegawai.pengajuan', [
            'leaveRequests' => $leaveRequests,
            'pengajuanList' => $leaveRequests,
            'employee'      => $employee,
            'tahunAktif'    => $tahunAktif,
            'kuotaCuti'     => $kuotaCuti,
            'cutiDigunakan' => $cutiDigunakan,
            'sisaCuti'      => $sisaCuti,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis'           => 'required|in:Cuti,Izin,Sakit,Dinas Luar',
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'alasan'          => 'required|string|max:1000',
            'dokumen'         => [
                Rule::requiredIf(fn () => in_array($request->input('jenis'), ['Cuti', 'Dinas Luar'], true)),
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ], [
            'jenis.required'                 => 'Pilih jenis permohonan dispensasi.',
            'tanggal_mulai.required'         => 'Tanggal mulai dispensasi wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'alasan.required'                => 'Uraian alasan permohonan wajib diisi.',
            'dokumen.required'               => 'Lampiran dokumen pendukung (formulir cuti / SPT) wajib diunggah untuk pengajuan Cuti dan Dinas Luar.',
        ]);

        $employee = Auth::user()->pegawai;
        if (!$employee) {
            return back()->withErrors(['error' => 'Data pegawai tidak ditemukan.'])->withInput();
        }

        $startStr = Carbon::parse($validated['tanggal_mulai'], 'Asia/Makassar')->toDateString();
        $endStr = Carbon::parse($validated['tanggal_selesai'], 'Asia/Makassar')->toDateString();

        $documentPath = $request->hasFile('dokumen')
            ? SecureFileHandler::storeUploadedFile($request->file('dokumen'), 'dokumen_izin', 'izin_' . $employee->id)
            : null;

        try {
            DB::transaction(function () use ($employee, $validated, $startStr, $endStr, $documentPath) {
                $overlap = PengajuanIzin::where('pegawai_id', $employee->id)
                    ->whereIn('status', [PengajuanIzin::STATUS_PENDING, PengajuanIzin::STATUS_APPROVED])
                    ->whereDate('tanggal_mulai', '<=', $endStr)
                    ->whereDate('tanggal_selesai', '>=', $startStr)
                    ->lockForUpdate()
                    ->first();

                if ($overlap) {
                    $mulaiFmt = Carbon::parse($overlap->tanggal_mulai, 'Asia/Makassar')->format('d/m/Y');
                    $selesaiFmt = Carbon::parse($overlap->tanggal_selesai, 'Asia/Makassar')->format('d/m/Y');
                    throw ValidationException::withMessages([
                        'error' => "Rentang tanggal bertumpuk dengan pengajuan {$overlap->jenis} ({$mulaiFmt} - {$selesaiFmt}) yang berstatus {$overlap->status}.",
                    ]);
                }

                // Blokir tanggal yang sudah tercatat Hadir/Terlambat; tanggal Alpha tetap boleh diajukan untuk ditinjau
                $attendedConflicts = Presensi::where('pegawai_id', $employee->id)
                    ->whereDate('tanggal', '>=', $startStr)
                    ->whereDate('tanggal', '<=', $endStr)
                    ->whereIn('status', ['Hadir', 'Terlambat'])
                    ->orderBy('tanggal')
                    ->get();

                if ($attendedConflicts->isNotEmpty()) {
                    $datesList = $attendedConflicts
                        ->map(fn ($p) => Carbon::parse($p->tanggal, 'Asia/Makassar')->format('d/m/Y'))
                        ->implode(', ');
                    throw ValidationException::withMessages([
                        'error' => "Pengajuan ditolak karena sudah terdapat presensi Hadir/Terlambat pada tanggal: {$datesList}.",
                    ]);
                }

                $pengajuan = PengajuanIzin::create([
                    'pegawai_id'      => $employee->id,
                    'jenis'           => $validated['jenis'],
                    'tanggal_mulai'   => $startStr,
                    'tanggal_selesai' => $endStr,
                    'alasan'          => trim($validated['alasan']),
                    'dokumen'         => $documentPath,
                    'status'          => PengajuanIzin::STATUS_PENDING,
                ]);

                ApprovalLog::record(
                    'pengajuan_izin',
                    $pengajuan->id,
                    'Diajukan',
                    null,
                    PengajuanIzin::STATUS_PENDING,
                    trim($validated['alasan']),
                    Auth::user(),
                    [
                        'jenis'           => $validated['jenis'],
                        'tanggal_mulai'   => $startStr,
                        'tanggal_selesai' => $endStr,
                    ]
                );
            });
        } catch (\Throwable $e) {
            SecureFileHandler::deleteIfExists($documentPath);
            throw $e;
        }

        return back()->with('success', 'Permohonan dispensasi berhasil diajukan dan sedang menunggu persetujuan admin.');
    }

    /**
     * Pegawai membatalkan pengajuan miliknya selama masih berstatus Menunggu Review.
     */
    public function cancel(int $id): RedirectResponse
    {
        $user = Auth::user();
        $employee = $user?->pegawai;
        if (!$employee) {
            abort(403, 'Data pegawai tidak ditemukan.');
        }

        $errorMessage = null;

        DB::transaction(function () use ($id, $employee, $user, &$errorMessage) {
            $pengajuan = PengajuanIzin::lockForUpdate()->findOrFail($id);

            if ((int) $pengajuan->pegawai_id !== (int) $employee->id) {
                abort(403, 'Anda tidak berwenang membatalkan pengajuan pegawai lain.');
            }

            if ($pengajuan->status !== PengajuanIzin::STATUS_PENDING) {
                $errorMessage = "Pengajuan berstatus {$pengajuan->status} tidak dapat dibatalkan.";
                return;
            }

            $nowWita = Carbon::now('Asia/Makassar');
            $previousStatus = $pengajuan->status;

            $pengajuan->update([
                'status'           => PengajuanIzin::STATUS_CANCELLED,
                'diproses_oleh'    => $user->id,
                'tanggal_diproses' => $nowWita,
            ]);

            ApprovalLog::record(
                'pengajuan_izin',
                $pengajuan->id,
                'Dibatalkan',
                $previousStatus,
                PengajuanIzin::STATUS_CANCELLED,
                'Dibatalkan oleh pegawai pemohon.',
                $user
            );
        });

        if ($errorMessage) {
            return back()->with('error', $errorMessage);
        }

        return back()->with('success', 'Pengajuan dispensasi berhasil dibatalkan.');
    }
}
