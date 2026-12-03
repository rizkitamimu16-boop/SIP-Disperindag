@extends('layouts.pegawai')

@section('title', 'Surat Peringatan - Panel Pegawai')

@section('header_title', 'Status Disiplin & SP')
@section('header_subtitle', 'Pantau akumulasi pelanggaran dan sanksi')

@section('content')
<!-- Status Disiplin Utama -->
<div
    class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle p-4 sm:p-6 shadow-sip-md flex flex-col md:flex-row md:items-center md:justify-between gap-4 sm:gap-6 mb-6 font-display">
    <div class="flex items-center space-x-3.5 sm:space-x-4 min-w-0">
        <div
            class="w-12 h-12 sm:w-14 sm:h-14 rounded-sip-16 {{ ($spCount ?? 0) > 0 ? 'bg-sip-warning-soft border-sip-warning-border text-sip-warning-text' : 'bg-sip-success-soft border-sip-success-border text-sip-success-text' }} border flex items-center justify-center shrink-0">
            <svg class="w-7 h-7 sm:w-8 sm:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
            </svg>
        </div>
        <div class="min-w-0">
            @if(($spCount ?? 0) > 0)
                <span class="font-sans px-2.5 py-0.5 rounded-full text-xs font-bold bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">
                    TERDAPAT SANKSI AKTIF
                </span>
                <h2 class="text-lg sm:text-xl font-bold text-sip-ink mt-1">Peringatan Disiplin Diterbitkan</h2>
                <p class="text-xs text-sip-muted mt-0.5">Anda memiliki {{ $spCount ?? 0 }} catatan Surat Peringatan aktif</p>
            @else
                <span class="font-sans px-2.5 py-0.5 rounded-full text-xs font-bold bg-sip-success-soft text-sip-success-text border border-sip-success-border">
                    STATUS AMAN &amp; BEBAS SANKSI
                </span>
                <h2 class="text-lg sm:text-xl font-bold text-sip-ink mt-1">Tidak Ada Catatan Pelanggaran Disiplin</h2>
                <p class="text-xs text-sip-muted mt-0.5">Anda tidak memiliki riwayat Surat Peringatan (SP 1, SP 2, atau SP 3)</p>
            @endif
        </div>
    </div>

    <div class="bg-sip-container p-4 rounded-sip-12 border border-sip-subtle text-left md:text-right w-full md:w-auto shrink-0">
        <span class="text-xs font-semibold text-sip-muted">Status Surat Peringatan (SP):</span>
        <p class="text-2xl font-extrabold {{ ($spCount ?? 0) > 0 ? 'text-sip-warning-text' : 'text-sip-success-text' }}">{{ ($spCount ?? 0) > 0 ? ($spCount . ' / TERBIT') : '0 / KOSONG' }}</p>
    </div>
</div>

<!-- Monitoring Ambang Batas Toleransi SP (Siklus Aktif) -->
@php
    $totalCyclePelanggaran = $cycleSummary['total_pelanggaran'] ?? ($alphaCount ?? 0);
    $siklusAktif = $cycleSummary['siklus_aktif'] ?? 1;
    $tahapPeringatan = $cycleSummary['tahap_peringatan'] ?? 'Aman';
@endphp
<div class="mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
        <h3 class="text-sm font-bold text-sip-ink">Monitoring Pelanggaran &amp; Siklus SP (#{{ $siklusAktif }})</h3>
        <span class="self-start sm:self-center text-[11px] font-semibold {{ ($spCount ?? 0) > 0 ? 'text-sip-warning-text bg-sip-warning-soft border-sip-warning-border' : 'text-sip-success-text bg-sip-success-soft border-sip-success-border' }} px-2.5 py-1 rounded-full border shrink-0">
            Tahap Siklus Aktif: {{ $tahapPeringatan }}
        </span>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 font-display">
        <!-- Akumulasi Pelanggaran Siklus Aktif -->
        <div class="bg-sip-surface p-4 sm:p-5 rounded-sip-16 border border-sip-subtle shadow-sip-md space-y-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-sip-secondary">Akumulasi Pelanggaran Siklus Aktif</span>
                <span
                    class="font-sans shrink-0 text-xs font-bold border {{ $totalCyclePelanggaran > 0 ? 'text-sip-warning-text bg-sip-warning-soft border-sip-warning-border' : 'text-sip-success-text bg-sip-success-soft border-sip-success-border' }} px-2 py-0.5 rounded-full">{{ $totalCyclePelanggaran }} / 3</span>
            </div>
            <div class="w-full bg-sip-container-secondary h-2 rounded-full overflow-hidden">
                <div class="{{ $totalCyclePelanggaran >= 3 ? 'bg-red-500' : 'bg-emerald-500' }} h-full rounded-full" style="width: {{ min(100, ($totalCyclePelanggaran / 3) * 100) }}%"></div>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-[11px] text-sip-muted">
                <span>1: Peringatan 1 &bull; 2: Peringatan 2 &bull; 3: Draft SP-1</span>
                <span class="text-amber-600 font-semibold">Histori Alpha: {{ $alphaCount ?? 0 }} Hari</span>
            </div>
        </div>

        <!-- Status Kedisiplinan Waktu (IKP) -->
        <div class="bg-sip-surface p-4 sm:p-5 rounded-sip-16 border border-sip-subtle shadow-sip-md space-y-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-sip-secondary">Ketepatan Waktu Masuk / Pulang</span>
                <span class="font-sans shrink-0 text-xs font-bold text-sip-primary-hover bg-sip-primary-soft border border-sip-primary-border px-2 py-0.5 rounded-full">{{ $ketepatanWaktu ?? 100 }}% Tepat Waktu</span>
            </div>
            <div class="w-full bg-sip-container-secondary h-2 rounded-full overflow-hidden">
                <div class="bg-sip-primary h-full rounded-full" style="width: {{ min(100, $ketepatanWaktu ?? 100) }}%"></div>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-[11px] text-sip-muted">
                <span>Keterlambatan: {{ $terlambatMenit ?? 0 }} Menit ({{ $terlambatCount ?? 0 }}x)</span>
                <span class="text-sip-muted italic">Mempengaruhi Skor IKP Kehadiran (60%)</span>
            </div>
        </div>
    </div>
</div>

<!-- Riwayat Surat Peringatan (SP) -->
<div class="mb-6">
    <h3 class="text-sm font-bold text-sip-ink mb-3">Riwayat Surat Peringatan Anda</h3>
    <div class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs sm:text-sm">
            <thead class="bg-sip-container text-sip-secondary font-semibold border-b border-sip-subtle">
                <tr>
                    <th class="py-3 px-4">Tanggal SP</th>
                    <th class="py-3 px-4">Tingkat SP</th>
                    <th class="py-3 px-4">Nomor Surat</th>
                    <th class="py-3 px-4">Alasan Pelanggaran</th>
                    <th class="py-3 px-4 text-center">Status Berkas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sip-secondary">
                @forelse($spLetters ?? [] as $sp)
                    <tr class="hover:bg-sip-container/60 transition">
                        <td class="py-3 px-4 font-semibold text-sip-ink">{{ \Carbon\Carbon::parse($sp->tanggal_terbit ?? $sp->date_issued ?? now())->locale('id')->isoFormat('DD MMMM Y') }}</td>
                        <td class="py-3 px-4">
                            @php
                                $tingkat = $sp->tingkat_sp ?? $sp->sp_level ?? 'SP-1';
                            @endphp
                            <span class="px-2.5 py-1 rounded-sip-8 border text-xs font-bold {{ in_array($tingkat, ['SP3', 'SP-3']) ? 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border' : (in_array($tingkat, ['SP2', 'SP-2']) ? 'bg-orange-100 text-orange-800 border-orange-200' : 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border') }}">
                                {{ strtoupper($tingkat) }}
                            </span>
                        </td>
                        <td class="py-3 px-4 tabular-nums text-xs font-semibold text-sip-ink">{{ $sp->nomor_surat ?? $sp->letter_number ?? '-' }}</td>
                        <td class="py-3 px-4 text-sip-danger-text font-medium">{{ $sp->alasan ?: ('Akumulasi ' . ($sp->jumlah_alpha ?? 3) . ' Hari Alpha Tanpa Keterangan') }}</td>
                        <td class="py-3 px-4 text-center">
                            @if(!empty($sp->nomor_surat))
                                <a href="{{ route('pegawai.pelanggaran-sp.pdf', $sp->id) }}" target="_blank" class="px-2.5 py-1 bg-sip-container-secondary text-sip-ink hover:bg-slate-200 border border-sip-subtle rounded-sip-8 text-xs font-bold inline-flex items-center gap-1 transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    <span>Unduh PDF</span>
                                </a>
                            @else
                                <span class="text-xs text-sip-muted italic">Menunggu Terbit</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-8 px-4 text-center text-sip-muted italic">
                            Belum ada riwayat Surat Peringatan (Kosong).
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>

        <!-- Tampilan Kartu Mobile Riwayat SP (< md) -->
        <div class="md:hidden divide-y divide-slate-100">
            @forelse($spLetters ?? [] as $sp)
                @php $tingkat = $sp->tingkat_sp ?? $sp->sp_level ?? 'SP-1'; @endphp
                <div class="p-4 space-y-2.5 bg-sip-surface">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-bold text-sm text-sip-ink">{{ \Carbon\Carbon::parse($sp->tanggal_terbit ?? $sp->date_issued ?? now())->locale('id')->isoFormat('DD MMMM Y') }}</p>
                            <p class="tabular-nums text-xs font-semibold text-sip-secondary break-all mt-0.5">{{ $sp->nomor_surat ?? $sp->letter_number ?? '-' }}</p>
                        </div>
                        <span class="shrink-0 px-2.5 py-0.5 rounded-sip-8 border text-xs font-bold {{ in_array($tingkat, ['SP3', 'SP-3']) ? 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border' : (in_array($tingkat, ['SP2', 'SP-2']) ? 'bg-orange-100 text-orange-800 border-orange-200' : 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border') }}">
                            {{ strtoupper($tingkat) }}
                        </span>
                    </div>
                    <p class="text-xs text-sip-danger-text font-medium bg-sip-danger-soft/70 p-2.5 rounded-sip-12 border border-sip-danger-border break-words">
                        {{ $sp->alasan ?: ('Akumulasi ' . ($sp->jumlah_alpha ?? 3) . ' Hari Alpha Tanpa Keterangan') }}
                    </p>
                    <div>
                        @if(!empty($sp->nomor_surat))
                            <a href="{{ route('pegawai.pelanggaran-sp.pdf', $sp->id) }}" target="_blank" class="w-full py-2 bg-sip-container-secondary text-sip-ink hover:bg-slate-200 border border-sip-subtle rounded-sip-12 text-xs font-bold flex items-center justify-center gap-1.5 transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                <span>Unduh PDF</span>
                            </a>
                        @else
                            <span class="block text-xs text-sip-muted italic">Menunggu Terbit</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-8 px-4 text-center text-sip-muted text-xs italic">
                    Belum ada riwayat Surat Peringatan (Kosong).
                </div>
            @endforelse
        </div>
    </div>
</div>

<!-- Kebijakan Tingkatan Sanksi -->
<div class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle p-4 sm:p-6 shadow-sip-md space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-sip-subtle">
        <div>
            <h3 class="text-sm font-bold text-sip-ink">Ketentuan Surat Peringatan DISPERDAGIN</h3>
            <p class="text-xs text-sip-muted">Alpha merupakan data pelanggaran formal dan satu-satunya dasar penerbitan SP</p>
        </div>
        <span class="self-start sm:self-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sip-container border border-sip-subtle text-sip-secondary shrink-0">Konsep Siklus SP</span>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <div class="p-3.5 rounded-sip-12 border border-sip-warning-border bg-sip-warning-soft/50">
            <div class="flex items-center justify-between mb-1.5">
                <span class="font-bold text-sip-warning-text">SP Pertama (SP 1)</span>
                <span class="px-2 py-0.5 rounded-sip-8 bg-amber-200/70 text-amber-900 font-bold text-[10px]">3 Alpha</span>
            </div>
            <p class="text-sip-secondary leading-relaxed">Diterbitkan apabila pegawai mengumpulkan <strong>3 hari Alpha</strong> tanpa keterangan sah. Berupa teguran dan pembinaan disiplin.</p>
        </div>
        <div class="p-3.5 rounded-sip-12 border border-orange-200 bg-orange-50/50">
            <div class="flex items-center justify-between mb-1.5">
                <span class="font-bold text-orange-900">SP Kedua (SP 2)</span>
                <span class="px-2 py-0.5 rounded-sip-8 bg-orange-200/70 text-orange-900 font-bold text-[10px]">6 Alpha</span>
            </div>
            <p class="text-sip-secondary leading-relaxed">Diterbitkan apabila pelanggaran berlanjut hingga akumulasi <strong>6 hari Alpha</strong>. Penundaan rekomendasi perpanjangan perjanjian kerja.</p>
        </div>
        <div class="p-3.5 rounded-sip-12 border border-sip-danger-border bg-sip-danger-soft/50">
            <div class="flex items-center justify-between mb-1.5">
                <span class="font-bold text-sip-danger-text">SP Ketiga (SP 3)</span>
                <span class="px-2 py-0.5 rounded-sip-8 bg-red-200/70 text-red-900 font-bold text-[10px]">9 Alpha</span>
            </div>
            <p class="text-sip-secondary leading-relaxed">Diterbitkan apabila mencapai batas kritis <strong>9 hari Alpha</strong>. Menjadi dasar rekomendasi pemutusan hubungan perjanjian kerja PPPK.</p>
        </div>
    </div>

    <div class="p-3 rounded-sip-12 bg-sip-primary-soft border border-sip-primary-border text-xs text-sip-primary-hover flex items-start space-x-2.5">
        <svg class="w-4 h-4 text-sip-primary shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div class="leading-relaxed">
            <strong>Aturan Siklus SP:</strong> Jika pegawai memperoleh SP 1 kemudian pada satu periode berikutnya bersih dari Alpha, maka siklus SP di-reset kembali ke awal. Namun jika pelanggaran berlanjut tanpa perbaikan, sistem dapat memicu pengusulan tahapan SP selanjutnya (SP 1, SP 2, hingga SP 3).
        </div>
    </div>
</div>
@endsection
