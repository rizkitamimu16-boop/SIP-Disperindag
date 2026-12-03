@extends('layouts.admin')

@section('title', 'Persetujuan Izin & Cuti - Panel Administrator')

@section('header_title', 'Persetujuan Izin & Cuti')
@section('header_subtitle', 'Pengajuan yang disetujui otomatis menjadi pengecualian resmi')

@section('content')
<div class="space-y-6">
    @if(session('error') || $errors->any())
    <div class="p-4 rounded-sip-16 bg-sip-danger-soft border border-sip-danger-border text-sip-danger-text flex items-start space-x-3 shadow-sip-sm">
        <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <div class="flex-1 text-xs">
            <h4 class="font-bold text-sm">Pemrosesan Tidak Dapat Dilanjutkan</h4>
            <p class="mt-0.5">{{ session('error') ?? $errors->first() }}</p>
        </div>
    </div>
    @endif

    <div class="bg-sip-surface p-4 sm:p-6 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">

        <!-- Top Header & Filter Tab -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="font-display text-lg font-bold text-sip-ink">Persetujuan Izin, Cuti, Sakit, &amp; Dinas Luar</h2>
                <p class="text-xs text-sip-muted mt-0.5">Pengajuan yang disetujui menjadi pengecualian resmi presensi; seluruh keputusan tercatat beserta pejabat pemroses dan audit log.</p>
            </div>
            <div class="grid grid-cols-2 sm:inline-flex flex-wrap gap-1.5 p-1 bg-sip-container border border-sip-subtle rounded-sip-12 w-full sm:w-auto shrink-0">
                <button type="button" onclick="filterPengajuan('all', this)"
                    class="pengajuan-tab-btn px-3 py-1.5 bg-sip-surface text-sip-primary font-bold rounded-sip-8 text-xs shadow-sip-sm transition cursor-pointer text-center">
                    Semua ({{ $stats['total'] ?? 0 }})
                </button>
                <button type="button" onclick="filterPengajuan('pending', this)"
                    class="pengajuan-tab-btn px-3 py-1.5 text-sip-secondary font-medium rounded-sip-8 text-xs hover:text-sip-ink transition cursor-pointer text-center">
                    Pending ({{ $stats['pending'] ?? 0 }})
                </button>
                <button type="button" onclick="filterPengajuan('approved', this)"
                    class="pengajuan-tab-btn px-3 py-1.5 text-sip-secondary font-medium rounded-sip-8 text-xs hover:text-sip-ink transition cursor-pointer text-center">
                    Disetujui ({{ $stats['approved'] ?? 0 }})
                </button>
                @if(($stats['rejected'] ?? 0) > 0)
                <button type="button" onclick="filterPengajuan('rejected', this)"
                    class="pengajuan-tab-btn px-3 py-1.5 text-sip-secondary font-medium rounded-sip-8 text-xs hover:text-sip-ink transition cursor-pointer text-center">
                    Ditolak ({{ $stats['rejected'] ?? 0 }})
                </button>
                @endif
                @if(($stats['cancelled'] ?? 0) > 0)
                <button type="button" onclick="filterPengajuan('cancelled', this)"
                    class="pengajuan-tab-btn px-3 py-1.5 text-sip-secondary font-medium rounded-sip-8 text-xs hover:text-sip-ink transition cursor-pointer text-center">
                    Dibatalkan ({{ $stats['cancelled'] ?? 0 }})
                </button>
                @endif
            </div>
        </div>

        <div class="hidden md:block overflow-x-auto mt-4">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-sip-container text-sip-secondary font-semibold border-b border-sip-subtle">
                    <tr>
                        <th class="py-3 px-3">Pegawai</th>
                        <th class="py-3 px-3 text-center">Jenis</th>
                        <th class="py-3 px-3 text-center">Waktu Pelaksanaan</th>
                        <th class="py-3 px-3">Keterangan / Alasan &amp; Catatan</th>
                        <th class="py-3 px-3 text-center">Lampiran</th>
                        <th class="py-3 px-3 text-center">Status &amp; Pemroses</th>
                        <th class="py-3 px-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="pengajuanTableBody" class="divide-y divide-slate-100 text-sip-secondary">
                    @forelse($leaveRequests ?? [] as $req)
                    @php
                        $statusLower = strtolower($req->status ?? '');
                        $statusKey = match($statusLower) {
                            'disetujui'  => 'approved',
                            'ditolak'    => 'rejected',
                            'dibatalkan' => 'cancelled',
                            default      => 'pending',
                        };
                        $mulaiCarbon = \Carbon\Carbon::parse($req->tanggal_mulai ?? $req->start_date ?? now(), 'Asia/Makassar');
                        $selesaiCarbon = \Carbon\Carbon::parse($req->tanggal_selesai ?? $req->tanggal_mulai ?? now(), 'Asia/Makassar');
                        $jumlahHari = (int) $mulaiCarbon->diffInDays($selesaiCarbon) + 1;
                        $rentangLabel = $selesaiCarbon->gt($mulaiCarbon)
                            ? ($mulaiCarbon->format('d M Y') . ' - ' . $selesaiCarbon->format('d M Y') . " ({$jumlahHari} hari)")
                            : ($mulaiCarbon->format('d M Y') . ' (1 hari)');
                        $dokumenUrl = !empty($req->dokumen) ? \App\Support\SecureFileHandler::mediaUrl($req->dokumen) : '';
                        $waktuKeputusan = $req->tanggal_diproses ?? $req->tanggal_disetujui;
                    @endphp
                    <tr class="hover:bg-sip-container/70 transition" data-status="{{ $statusKey }}">
                        <td class="py-3.5 px-3 align-middle">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 rounded-full bg-sip-primary-soft text-sip-primary-hover font-bold text-xs flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($req->pegawai->nama ?? $req->employee->name ?? 'P', 0, 2)) }}
                                </div>
                                <div>
                                    <p class="font-bold text-sip-ink">{{ $req->pegawai->nama ?? $req->employee->name ?? '-' }}</p>
                                    <span class="text-[11px] text-sip-muted tabular-nums">{{ $req->pegawai->bidang ?? '-' }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-3 text-center align-middle whitespace-nowrap">
                            @php
                                $jenisBadgeClass = match($req->jenis ?? $req->type ?? '') {
                                    'Sakit'      => 'bg-sip-info-soft text-sip-info-text border-sip-info-border',
                                    'Izin'       => 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border',
                                    'Cuti'       => 'bg-sip-success-soft text-sip-success-text border-sip-success-border',
                                    'Dinas Luar' => 'bg-sip-primary-soft text-sip-primary-hover border-sip-primary-border',
                                    default      => 'bg-sip-container-secondary text-sip-secondary border-sip-subtle',
                                };
                            @endphp
                            <span class="inline-block whitespace-nowrap px-2.5 py-1 rounded-sip-8 border text-xs font-semibold {{ $jenisBadgeClass }}">
                                {{ $req->jenis ?? $req->type }}
                            </span>
                        </td>
                        <td class="py-3.5 px-3 text-center align-middle tabular-nums text-xs text-sip-secondary whitespace-nowrap">
                            {{ $mulaiCarbon->format('d/m/Y') }}
                            @if($selesaiCarbon->ne($mulaiCarbon))
                                - {{ $selesaiCarbon->format('d/m/Y') }}
                            @endif
                            <div class="text-[10px] text-sip-muted font-sans">{{ $jumlahHari }} hari kalender</div>
                        </td>
                        <td class="py-3.5 px-3 max-w-xs align-middle">
                            <p class="text-xs text-sip-ink font-medium line-clamp-2" title="{{ $req->alasan ?? $req->reason }}">{{ $req->alasan ?? $req->reason }}</p>
                            @if(!empty($req->catatan_admin))
                                <p class="text-[11px] mt-1 px-2 py-0.5 rounded-sip-8 border {{ $statusKey === 'rejected' ? 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border' : 'bg-sip-container text-sip-secondary border-sip-subtle' }} break-words">
                                    Catatan: {{ $req->catatan_admin }}
                                </p>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 text-center align-middle">
                            @if(!empty($req->dokumen))
                            <button type="button"
                                data-nama="{{ $req->pegawai->nama ?? '-' }}"
                                data-jenis="{{ $req->jenis ?? '-' }}"
                                data-url="{{ $dokumenUrl }}"
                                onclick="bukaModalLampiranDariTombol(this)"
                                class="inline-flex items-center space-x-1 text-xs font-semibold text-sip-secondary hover:text-sip-primary transition cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                </svg>
                                <span>Lihat</span>
                            </button>
                            @else
                            <span class="text-xs text-sip-muted">-</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 text-center align-middle">
                            @php
                                $statusBadge = match($req->status ?? 'Menunggu Review') {
                                    'Disetujui'  => 'bg-sip-success-soft text-sip-success-text border-sip-success-border',
                                    'Ditolak'    => 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border',
                                    'Dibatalkan' => 'bg-sip-container-secondary text-sip-secondary border-sip-subtle',
                                    default      => 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border',
                                };
                            @endphp
                            <span class="inline-block whitespace-nowrap px-2.5 py-1 rounded-full {{ $statusBadge }} text-xs font-bold border">
                                {{ $req->status ?? 'Menunggu Review' }}
                            </span>
                            @if($req->pemroses || $waktuKeputusan)
                            <div class="text-[10px] text-sip-muted mt-1 leading-tight">
                                @if($req->pemroses)
                                    <span class="block font-semibold text-sip-secondary">{{ $req->pemroses->nama }}</span>
                                @endif
                                @if($waktuKeputusan)
                                    <span>{{ \Carbon\Carbon::parse($waktuKeputusan, 'Asia/Makassar')->format('d/m/Y H:i') }} WITA</span>
                                @endif
                            </div>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 text-center align-middle">
                            @if(($req->status ?? 'Menunggu Review') === 'Menunggu Review')
                            <button type="button"
                                data-id="{{ $req->id ?? 0 }}"
                                data-nama="{{ $req->pegawai->nama ?? $req->employee->name ?? '-' }}"
                                data-jenis="{{ $req->jenis ?? $req->type }}"
                                data-waktu="{{ $rentangLabel }}"
                                data-alasan="{{ $req->alasan ?? $req->reason ?? '' }}"
                                data-dokumen="{{ $dokumenUrl }}"
                                onclick="bukaModalReviewPengajuanDariTombol(this)"
                                class="whitespace-nowrap px-3 py-1.5 bg-sip-primary text-white rounded-sip-12 text-xs font-bold hover:bg-sip-primary-hover active:bg-sip-primary-active transition shadow-sip-sm cursor-pointer inline-flex items-center space-x-1">
                                <span>Review &amp; Setujui</span>
                            </button>
                            @elseif(($isSuperAdmin ?? false) && in_array($req->status, ['Disetujui', 'Ditolak'], true))
                            <div class="flex flex-col items-center gap-1">
                                <span class="whitespace-nowrap inline-flex items-center text-[11px] text-sip-secondary font-medium bg-sip-container px-2 py-0.5 rounded-sip-8 border border-sip-subtle">
                                    Final
                                </span>
                                <button type="button"
                                    data-id="{{ $req->id }}"
                                    data-nama="{{ $req->pegawai->nama ?? '-' }}"
                                    data-jenis="{{ $req->jenis ?? '-' }}"
                                    data-waktu="{{ $rentangLabel }}"
                                    data-status="{{ $req->status }}"
                                    onclick="bukaModalKoreksiPengajuanDariTombol(this)"
                                    class="whitespace-nowrap px-2.5 py-1 bg-sip-warning-soft hover:bg-amber-100 text-sip-warning-text border border-sip-warning-border rounded-sip-8 text-[11px] font-bold transition cursor-pointer">
                                    Koreksi
                                </button>
                            </div>
                            @else
                            <span class="whitespace-nowrap inline-flex items-center space-x-1 text-xs text-sip-secondary font-medium bg-sip-container px-2.5 py-1 rounded-sip-8 border border-sip-subtle">
                                <span>Selesai</span>
                            </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 px-4 text-center text-sip-muted">
                            <div class="flex flex-col items-center justify-center space-y-2">
                                <div class="w-12 h-12 rounded-sip-16 bg-sip-container-secondary text-sip-muted flex items-center justify-center">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </div>
                                <p class="text-sm font-bold text-sip-ink">Belum Ada Pengajuan Izin / Cuti</p>
                                <p class="text-xs text-sip-muted">Pengajuan izin, sakit, cuti, atau perjalanan dinas dari pegawai akan tercatat di sini.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                    <tr id="pengajuanEmptyFilterRow" class="hidden">
                        <td colspan="7" class="py-12 px-4 text-center text-sip-muted">
                            <div class="flex flex-col items-center justify-center space-y-1">
                                <p class="text-sm font-bold text-sip-ink">Tidak ada pengajuan pada kategori ini</p>
                                <p class="text-xs text-sip-muted">Silakan pilih tab filter lainnya.</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Tampilan Kartu Mobile Pengajuan (< md) -->
        <div id="mobilePengajuanList" class="md:hidden space-y-3 mt-4">
            @forelse($leaveRequests ?? [] as $req)
            @php
                $statusLower = strtolower($req->status ?? '');
                $statusKey = match($statusLower) {
                    'disetujui'  => 'approved',
                    'ditolak'    => 'rejected',
                    'dibatalkan' => 'cancelled',
                    default      => 'pending',
                };
                $jenisBadgeClass = match($req->jenis ?? $req->type ?? '') {
                    'Sakit'      => 'bg-sip-info-soft text-sip-info-text border-sip-info-border',
                    'Izin'       => 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border',
                    'Cuti'       => 'bg-sip-success-soft text-sip-success-text border-sip-success-border',
                    'Dinas Luar' => 'bg-sip-primary-soft text-sip-primary-hover border-sip-primary-border',
                    default      => 'bg-sip-container-secondary text-sip-secondary border-sip-subtle',
                };
                $statusBadgeMobile = match($req->status ?? 'Menunggu Review') {
                    'Disetujui'  => 'bg-sip-success-soft text-sip-success-text border-sip-success-border',
                    'Ditolak'    => 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border',
                    'Dibatalkan' => 'bg-sip-container-secondary text-sip-secondary border-sip-subtle',
                    default      => 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border',
                };
                $mulaiCarbon = \Carbon\Carbon::parse($req->tanggal_mulai ?? $req->start_date ?? now(), 'Asia/Makassar');
                $selesaiCarbon = \Carbon\Carbon::parse($req->tanggal_selesai ?? $req->tanggal_mulai ?? now(), 'Asia/Makassar');
                $jumlahHari = (int) $mulaiCarbon->diffInDays($selesaiCarbon) + 1;
                $rentangLabel = $selesaiCarbon->gt($mulaiCarbon)
                    ? ($mulaiCarbon->format('d M Y') . ' - ' . $selesaiCarbon->format('d M Y') . " ({$jumlahHari} hari)")
                    : ($mulaiCarbon->format('d M Y') . ' (1 hari)');
                $dokumenUrl = !empty($req->dokumen) ? \App\Support\SecureFileHandler::mediaUrl($req->dokumen) : '';
                $waktuKeputusan = $req->tanggal_diproses ?? $req->tanggal_disetujui;
            @endphp
            <div class="pengajuan-mobile-card p-4 rounded-sip-16 border border-sip-subtle bg-sip-container/60 space-y-3" data-status="{{ $statusKey }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center space-x-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-sip-primary-soft text-sip-primary-hover font-bold text-xs flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($req->pegawai->nama ?? $req->employee->name ?? 'P', 0, 2)) }}
                        </div>
                        <div class="min-w-0">
                            <p class="font-bold text-sip-ink text-sm truncate">{{ $req->pegawai->nama ?? $req->employee->name ?? '-' }}</p>
                            <p class="text-[11px] text-sip-muted tabular-nums">{{ $req->pegawai->bidang ?? '-' }}</p>
                        </div>
                    </div>
                    <span class="shrink-0 px-2.5 py-0.5 rounded-full {{ $statusBadgeMobile }} text-[11px] font-bold border">
                        {{ $req->status ?? 'Menunggu Review' }}
                    </span>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 text-xs bg-sip-surface p-2.5 rounded-sip-12 border border-sip-subtle">
                    <span class="px-2.5 py-0.5 rounded-sip-8 border text-xs font-semibold {{ $jenisBadgeClass }}">
                        {{ $req->jenis ?? $req->type }}
                    </span>
                    <span class="tabular-nums text-xs text-sip-secondary">
                        {{ $mulaiCarbon->format('d/m/Y') }}
                        @if($selesaiCarbon->ne($mulaiCarbon))
                            - {{ $selesaiCarbon->format('d/m/Y') }}
                        @endif
                    </span>
                </div>

                <p class="text-xs text-sip-secondary bg-sip-surface p-2.5 rounded-sip-12 border border-sip-subtle leading-relaxed break-words">
                    {{ $req->alasan ?? $req->reason }}
                </p>

                @if(!empty($req->catatan_admin) || $req->pemroses || $waktuKeputusan)
                <div class="text-[11px] bg-sip-surface p-2.5 rounded-sip-12 border border-sip-subtle space-y-1">
                    @if(!empty($req->catatan_admin))
                        <p class="{{ $statusKey === 'rejected' ? 'text-sip-danger-text font-medium' : 'text-sip-secondary' }} break-words">Catatan: {{ $req->catatan_admin }}</p>
                    @endif
                    @if($req->pemroses || $waktuKeputusan)
                        <p class="text-sip-muted">
                            Diproses: {{ $req->pemroses->nama ?? 'Admin' }}
                            @if($waktuKeputusan)
                                â€¢ {{ \Carbon\Carbon::parse($waktuKeputusan, 'Asia/Makassar')->format('d/m/Y H:i') }} WITA
                            @endif
                        </p>
                    @endif
                </div>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <div>
                        @if(!empty($req->dokumen))
                        <button type="button"
                            data-nama="{{ $req->pegawai->nama ?? '-' }}"
                            data-jenis="{{ $req->jenis ?? '-' }}"
                            data-url="{{ $dokumenUrl }}"
                            onclick="bukaModalLampiranDariTombol(this)"
                            class="inline-flex items-center space-x-1 px-2.5 py-1.5 rounded-sip-8 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary hover:text-sip-ink border border-sip-subtle text-xs font-semibold cursor-pointer transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                            </svg>
                            <span>Lihat Lampiran</span>
                        </button>
                        @else
                        <span class="text-xs text-sip-muted">Tanpa lampiran</span>
                        @endif
                    </div>
                    <div>
                        @if(($req->status ?? 'Menunggu Review') === 'Menunggu Review')
                        <button type="button"
                            data-id="{{ $req->id ?? 0 }}"
                            data-nama="{{ $req->pegawai->nama ?? $req->employee->name ?? '-' }}"
                            data-jenis="{{ $req->jenis ?? $req->type }}"
                            data-waktu="{{ $rentangLabel }}"
                            data-alasan="{{ $req->alasan ?? $req->reason ?? '' }}"
                            data-dokumen="{{ $dokumenUrl }}"
                            onclick="bukaModalReviewPengajuanDariTombol(this)"
                            class="px-3 py-1.5 bg-sip-primary text-white rounded-sip-12 text-xs font-bold hover:bg-sip-primary-hover active:bg-sip-primary-active transition shadow-sip-sm cursor-pointer">
                            Review &amp; Setujui
                        </button>
                        @elseif(($isSuperAdmin ?? false) && in_array($req->status, ['Disetujui', 'Ditolak'], true))
                        <button type="button"
                            data-id="{{ $req->id }}"
                            data-nama="{{ $req->pegawai->nama ?? '-' }}"
                            data-jenis="{{ $req->jenis ?? '-' }}"
                            data-waktu="{{ $rentangLabel }}"
                            data-status="{{ $req->status }}"
                            onclick="bukaModalKoreksiPengajuanDariTombol(this)"
                            class="px-3 py-1.5 bg-sip-warning-soft hover:bg-amber-100 text-sip-warning-text border border-sip-warning-border rounded-sip-12 text-xs font-bold transition cursor-pointer">
                            Koreksi
                        </button>
                        @else
                        <span class="inline-flex items-center text-xs text-sip-secondary font-medium bg-sip-container-secondary px-2.5 py-1 rounded-sip-8 border border-sip-subtle">
                            Selesai
                        </span>
                        @endif
                    </div>
                </div>
            </div>
            @empty
            <div class="py-10 px-4 text-center text-sip-muted border border-dashed border-sip-subtle rounded-sip-16">
                <p class="text-sm font-bold text-sip-ink">Belum Ada Pengajuan Izin / Cuti</p>
                <p class="text-xs text-sip-muted mt-1">Pengajuan izin, sakit, cuti, atau perjalanan dinas dari pegawai akan tercatat di sini.</p>
            </div>
            @endforelse

            <div id="pengajuanEmptyFilterMobile" class="hidden py-10 px-4 text-center text-sip-muted border border-dashed border-sip-subtle rounded-sip-16">
                <p class="text-sm font-bold text-sip-ink">Tidak ada pengajuan pada kategori ini</p>
                <p class="text-xs text-sip-muted mt-1">Silakan pilih tab filter lainnya.</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal Preview Lampiran Dokumen Izin / Sakit / Cuti / Dinas Luar -->
<div id="modalLihatLampiranIzin" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 max-w-xl w-full shadow-sip-lg border border-sip-subtle overflow-hidden flex flex-col max-h-[90vh]">
        <div class="px-4 sm:px-5 py-3.5 sm:py-4 border-b border-sip-subtle flex items-center justify-between gap-2 bg-sip-container shrink-0">
            <div class="min-w-0 flex-1">
                <h3 id="lampiranModalJudul" class="text-sm sm:text-base font-bold text-sip-ink leading-tight truncate">Lampiran Dokumen</h3>
                <p id="lampiranModalSub" class="text-[11px] text-sip-muted mt-0.5 truncate">-</p>
            </div>
            <button type="button" onclick="closeModalLampiran()" class="shrink-0 p-1.5 rounded-sip-12 text-sip-muted hover:text-sip-ink hover:bg-sip-container-secondary transition cursor-pointer" aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="p-4 sm:p-6 overflow-y-auto flex-1 flex flex-col items-center justify-center bg-sip-container/60 min-h-[260px]">
            <div id="lampiranImageContainer" class="hidden w-full flex items-center justify-center">
                <img id="lampiranModalImg" src="" alt="Lampiran" class="max-h-[60vh] max-w-full rounded-sip-12 shadow-sip-sm border border-sip-subtle object-contain">
            </div>
            <div id="lampiranPdfContainer" class="hidden w-full h-[55vh] sm:h-[60vh]">
                <iframe id="lampiranModalIframe" src="" class="w-full h-full rounded-sip-12 border border-sip-subtle bg-sip-surface"></iframe>
            </div>
            <div id="lampiranMissingContainer" class="hidden text-center p-6 space-y-2">
                <p class="text-sm font-bold text-sip-danger-text">Berkas Lampiran Tidak Ditemukan</p>
                <p class="text-xs text-sip-muted">File lampiran tidak tersedia di penyimpanan sistem (kemungkinan data dummy/lama atau telah dihapus).</p>
            </div>
        </div>
        <div class="px-4 sm:px-5 py-3.5 bg-sip-surface border-t border-sip-subtle flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2 shrink-0">
            <a id="lampiranDirectLink" href="#" target="_blank" class="text-xs font-bold text-sip-primary hover:text-sip-primary-hover underline flex items-center justify-center sm:justify-start gap-1">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
                <span>Buka di Tab Baru / Download</span>
            </a>
            <button type="button" onclick="closeModalLampiran()" class="w-full sm:w-auto px-5 py-2.5 sm:py-2 rounded-sip-12 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary text-xs font-bold transition cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
function bukaModalReviewPengajuanDariTombol(btn) {
    bukaModalReviewPengajuan(
        btn.getAttribute('data-id'),
        btn.getAttribute('data-nama') || '-',
        btn.getAttribute('data-jenis') || '-',
        btn.getAttribute('data-waktu') || '-',
        btn.getAttribute('data-alasan') || '',
        btn.getAttribute('data-dokumen') || ''
    );
}

function bukaModalLampiranDariTombol(btn) {
    bukaModalLampiran(
        btn.getAttribute('data-nama') || '-',
        btn.getAttribute('data-jenis') || '-',
        btn.getAttribute('data-url') || ''
    );
}

function bukaModalReviewPengajuan(id, nama, jenis, waktu, alasan, dokumenUrl) {
    document.getElementById('reviewModalNama').textContent = nama;
    document.getElementById('reviewModalJenis').textContent = jenis;
    document.getElementById('reviewModalWaktu').textContent = waktu;
    document.getElementById('reviewModalAlasan').textContent = alasan;
    const catatanEl = document.getElementById('reviewCatatanAdmin');
    if (catatanEl) catatanEl.value = '';

    const lampiranWrap = document.getElementById('reviewModalLampiranWrap');
    const lampiranBtn = document.getElementById('reviewModalLampiranBtn');
    if (lampiranWrap && lampiranBtn) {
        if (dokumenUrl) {
            lampiranWrap.classList.remove('hidden');
            lampiranBtn.onclick = function() {
                bukaModalLampiran(nama, jenis, dokumenUrl);
            };
        } else {
            lampiranWrap.classList.add('hidden');
            lampiranBtn.onclick = null;
        }
    }

    const btnTolak = document.getElementById('btnReviewTolak');
    const btnSetuju = document.getElementById('btnReviewSetuju');
    if (btnTolak) btnTolak.disabled = false;
    if (btnSetuju) btnSetuju.disabled = false;

    document.getElementById('formReviewPengajuan').action = `{{ url('admin/pengajuan') }}/${id}/status`;
    openModal('modalReviewPengajuan');
}

function submitReviewPengajuan(statusTarget) {
    const form = document.getElementById('formReviewPengajuan');
    const statusInput = document.getElementById('reviewModalStatusInput');
    const catatan = document.getElementById('reviewCatatanAdmin');
    const btnTolak = document.getElementById('btnReviewTolak');
    const btnSetuju = document.getElementById('btnReviewSetuju');
    if (!form || !statusInput) return;

    const noteVal = catatan ? catatan.value.trim() : '';
    if (statusTarget === 'Ditolak' && !noteVal) {
        Swal.fire({
            icon: 'warning',
            title: 'Alasan Penolakan Wajib Diisi',
            text: 'Harap tuliskan alasan penolakan yang jelas pada kolom catatan.',
            confirmButtonColor: '#2962FF',
        }).then(() => { if (catatan) catatan.focus(); });
        return;
    }

    const isApprove = statusTarget === 'Disetujui';
    Swal.fire({
        icon: isApprove ? 'question' : 'warning',
        title: isApprove ? 'Setujui Pengajuan Pegawai?' : 'Tolak Pengajuan Pegawai?',
        text: isApprove
            ? 'Keputusan bersifat final dan akan menyinkronkan presensi pegawai sesuai rentang tanggal.'
            : 'Pengajuan akan ditolak dengan alasan yang Anda tuliskan dan diberitahukan ke pegawai.',
        showCancelButton: true,
        confirmButtonColor: isApprove ? '#2962FF' : '#DC2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: isApprove ? 'Ya, Setujui' : 'Ya, Tolak',
        cancelButtonText: 'Batal',
    }).then((res) => {
        if (res.isConfirmed) {
            statusInput.value = statusTarget;
            if (btnTolak) btnTolak.disabled = true;
            if (btnSetuju) btnSetuju.disabled = true;
            form.submit();
        }
    });
}

function bukaModalKoreksiPengajuanDariTombol(btn) {
    const id = btn.getAttribute('data-id');
    const nama = btn.getAttribute('data-nama') || '-';
    const jenis = btn.getAttribute('data-jenis') || '-';
    const waktu = btn.getAttribute('data-waktu') || '-';
    const currentStatus = btn.getAttribute('data-status') || '';
    const targetStatus = currentStatus === 'Disetujui' ? 'Ditolak' : 'Disetujui';

    document.getElementById('koreksiModalNama').textContent = nama;
    document.getElementById('koreksiModalDetail').textContent = `${jenis} â€¢ ${waktu}`;
    document.getElementById('koreksiModalStatusSaatIni').textContent = currentStatus;
    document.getElementById('koreksiModalStatusTarget').textContent = targetStatus;
    document.getElementById('koreksiModalStatusInput').value = targetStatus;
    const catatanEl = document.getElementById('koreksiCatatanAdmin');
    if (catatanEl) catatanEl.value = '';
    const btnSubmit = document.getElementById('btnSubmitKoreksi');
    if (btnSubmit) btnSubmit.disabled = false;

    document.getElementById('formKoreksiPengajuan').action = `{{ url('admin/pengajuan') }}/${id}/koreksi`;
    openModal('modalKoreksiPengajuan');
}

function submitKoreksiPengajuan() {
    const form = document.getElementById('formKoreksiPengajuan');
    const catatan = document.getElementById('koreksiCatatanAdmin');
    const btnSubmit = document.getElementById('btnSubmitKoreksi');
    if (!form || !catatan) return;

    if (!catatan.value.trim()) {
        Swal.fire({
            icon: 'warning',
            title: 'Alasan Koreksi Wajib Diisi',
            text: 'Super Admin wajib mencantumkan alasan administratif koreksi keputusan.',
            confirmButtonColor: '#2962FF',
        }).then(() => catatan.focus());
        return;
    }

    Swal.fire({
        icon: 'warning',
        title: 'Simpan Koreksi Keputusan Final?',
        text: 'Presensi, IKP, SP, dan notifikasi pegawai akan disinkronkan ulang serta dicatat dalam audit log.',
        showCancelButton: true,
        confirmButtonColor: '#2962FF',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Koreksi',
        cancelButtonText: 'Batal',
    }).then((res) => {
        if (res.isConfirmed) {
            if (btnSubmit) btnSubmit.disabled = true;
            form.submit();
        }
    });
}

function bukaModalLampiran(nama, jenis, fileUrl) {
    document.getElementById('lampiranModalJudul').textContent = `Lampiran ${jenis} - ${nama}`;
    document.getElementById('lampiranModalSub').textContent = fileUrl ? fileUrl.split('/').pop() : '-';
    document.getElementById('lampiranDirectLink').href = fileUrl || '#';

    const imgContainer = document.getElementById('lampiranImageContainer');
    const pdfContainer = document.getElementById('lampiranPdfContainer');
    const missingContainer = document.getElementById('lampiranMissingContainer');
    const imgEl = document.getElementById('lampiranModalImg');
    const iframeEl = document.getElementById('lampiranModalIframe');
    const isPdf = (fileUrl || '').toLowerCase().split('?')[0].endsWith('.pdf');

    missingContainer.classList.add('hidden');
    if (!fileUrl) {
        imgContainer.classList.add('hidden');
        pdfContainer.classList.add('hidden');
        missingContainer.classList.remove('hidden');
    } else if (isPdf) {
        imgContainer.classList.add('hidden');
        pdfContainer.classList.remove('hidden');
        iframeEl.src = fileUrl;
    } else {
        pdfContainer.classList.add('hidden');
        imgContainer.classList.remove('hidden');
        imgEl.onerror = function() {
            imgContainer.classList.add('hidden');
            missingContainer.classList.remove('hidden');
        };
        imgEl.src = fileUrl;
    }

    document.getElementById('modalLihatLampiranIzin').classList.remove('hidden');
}

function closeModalLampiran() {
    document.getElementById('modalLihatLampiranIzin').classList.add('hidden');
    document.getElementById('lampiranModalIframe').src = '';
    document.getElementById('lampiranModalImg').src = '';
}

// Filter Tab Pengajuan Realtime (Semua / Pending / Disetujui / Ditolak / Dibatalkan)
window.filterPengajuan = function(status, btnElement) {
    const buttons = document.querySelectorAll('.pengajuan-tab-btn');
    buttons.forEach(btn => {
        btn.className = 'pengajuan-tab-btn px-3 py-1.5 text-sip-secondary font-medium rounded-sip-8 text-xs hover:text-sip-ink transition cursor-pointer text-center';
    });
    if (btnElement) {
        btnElement.className = 'pengajuan-tab-btn px-3 py-1.5 bg-sip-surface text-sip-primary font-bold rounded-sip-8 text-xs shadow-sip-sm transition cursor-pointer text-center';
    }

    const rows = document.querySelectorAll('#pengajuanTableBody tr[data-status]');
    const mobileCards = document.querySelectorAll('#mobilePengajuanList .pengajuan-mobile-card[data-status]');
    let visibleCount = 0;
    rows.forEach(row => {
        const rowStatus = row.getAttribute('data-status');
        if (status === 'all' || rowStatus === status) {
            row.classList.remove('hidden');
            visibleCount++;
        } else {
            row.classList.add('hidden');
        }
    });

    mobileCards.forEach(card => {
        const cardStatus = card.getAttribute('data-status');
        if (status === 'all' || cardStatus === status) {
            card.classList.remove('hidden');
        } else {
            card.classList.add('hidden');
        }
    });

    const emptyFilterRow = document.getElementById('pengajuanEmptyFilterRow');
    if (emptyFilterRow) {
        if (visibleCount === 0 && rows.length > 0) {
            emptyFilterRow.classList.remove('hidden');
        } else {
            emptyFilterRow.classList.add('hidden');
        }
    }

    const emptyFilterMobile = document.getElementById('pengajuanEmptyFilterMobile');
    if (emptyFilterMobile) {
        if (visibleCount === 0 && rows.length > 0) {
            emptyFilterMobile.classList.remove('hidden');
        } else {
            emptyFilterMobile.classList.add('hidden');
        }
    }
};
</script>
@endsection
