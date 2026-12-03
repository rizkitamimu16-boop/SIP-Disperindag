@extends('layouts.admin')

@section('title', 'Surat Peringatan - Panel Administrator')

@section('header_title', 'Pengelolaan Surat Peringatan (SP)')
@section('header_subtitle', 'Pemantauan siklus pelanggaran (Peringatan 1, 2, Draft SP-1) & penerbitan SP resmi')

@section('content')
<div class="space-y-6">

    @if(session('success'))
    <div class="p-4 rounded-sip-16 bg-sip-success-soft border border-sip-success-border text-sip-success-text text-xs font-medium shadow-sip-sm">
        {{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 rounded-sip-16 bg-sip-danger-soft border border-sip-danger-border text-sip-danger-text text-xs font-medium shadow-sip-sm">
        {{ session('error') }}
    </div>
    @endif

    @if($errors->any())
    <div class="p-4 rounded-sip-16 bg-sip-danger-soft border border-sip-danger-border text-sip-danger-text text-xs shadow-sip-sm">
        <ul class="list-disc pl-4 space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Bagian 1: Ringkasan Siklus Pelanggaran Aktif -->
    <div class="bg-sip-surface p-4 sm:p-6 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="font-display text-base sm:text-lg font-bold text-sip-ink">Pemantauan Siklus Pelanggaran Aktif</h2>
                <p class="text-xs text-sip-muted">Pelanggaran 1: Peringatan 1 &bull; Pelanggaran 2: Peringatan 2 &bull; Pelanggaran 3: Memicu Draft SP-1 (tanpa auto-eskalasi SP-2/SP-3).</p>
            </div>
            @if(!($isKabid ?? false))
            <a href="{{ route('admin.pengaturan-sistem') }}"
                class="self-start sm:self-auto px-4 py-2.5 bg-sip-surface border border-sip-subtle hover:bg-sip-container-secondary text-sip-secondary hover:text-sip-ink text-xs font-bold rounded-sip-12 inline-flex items-center space-x-2 shadow-sip-sm transition shrink-0">
                <span>Pengaturan Kop &amp; Ambang SP</span>
            </a>
            @else
            <span class="self-start sm:self-auto px-3 py-1.5 bg-sip-primary-soft text-sip-primary-hover border border-sip-primary-border rounded-sip-12 text-xs font-bold shrink-0">
                Mode Baca (Read-Only) &bull; Bidang {{ $kabidBidang ?? '' }}
            </span>
            @endif
        </div>

        <div class="hidden md:block overflow-x-auto rounded-sip-12 border border-sip-subtle">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-sip-container text-sip-secondary font-semibold border-b border-sip-subtle">
                    <tr>
                        <th class="py-3 px-3.5">Pegawai</th>
                        <th class="py-3 px-3 text-center">Siklus</th>
                        <th class="py-3 px-3 text-center">Alpha</th>
                        <th class="py-3 px-3 text-center">Terlambat Shift</th>
                        <th class="py-3 px-3 text-center">Tahap Peringatan</th>
                        @if(!($isKabid ?? false))
                        <th class="py-3 px-3.5 text-center">Reset Siklus</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sip-secondary">
                    @forelse($cycleSummaries ?? [] as $item)
                    <tr class="hover:bg-sip-container/70 transition">
                        <td class="py-3 px-3.5">
                            <div class="font-bold text-sip-ink">{{ $item->pegawai->nama ?? '-' }}</div>
                            <div class="text-[11px] text-sip-muted">NIP: {{ $item->pegawai->nip ?? '-' }} &bull; {{ $item->pegawai->bidang ?? '-' }}</div>
                        </td>
                        <td class="py-3 px-3 text-center tabular-nums text-xs font-semibold">#{{ $item->siklus_aktif }}</td>
                        <td class="py-3 px-3 text-center font-bold text-sip-danger-text">{{ $item->jumlah_alpha }}</td>
                        <td class="py-3 px-3 text-center font-bold text-sip-warning-text">{{ $item->jumlah_terlambat }}</td>
                        <td class="py-3 px-3 text-center">
                            @php
                                $badgeClass = match($item->tahap_peringatan) {
                                    'Memicu Draft SP-1' => 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border',
                                    'Peringatan 2'      => 'bg-orange-100 text-orange-800 border-orange-200',
                                    'Peringatan 1'      => 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border',
                                    default             => 'bg-sip-success-soft text-sip-success-text border-sip-success-border',
                                };
                            @endphp
                            <span class="px-2.5 py-1 rounded-full border text-xs font-bold {{ $badgeClass }}">
                                {{ $item->tahap_peringatan }}
                            </span>
                        </td>
                        @if(!($isKabid ?? false))
                        <td class="py-3 px-3.5 text-center">
                            @if($item->total_pelanggaran > 0)
                            <button type="button"
                                data-pegawai-id="{{ $item->pegawai->id }}"
                                data-pegawai-nama="{{ $item->pegawai->nama }}"
                                data-siklus="{{ $item->siklus_aktif }}"
                                data-total="{{ $item->total_pelanggaran }}"
                                onclick="openResetSiklusModal(this)"
                                class="px-3 py-1.5 bg-sip-danger-soft hover:bg-red-100 text-sip-danger-text border border-sip-danger-border rounded-sip-8 text-xs font-bold transition cursor-pointer">
                                Reset Siklus
                            </button>
                            @else
                            <span class="text-xs text-sip-muted">-</span>
                            @endif
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ ($isKabid ?? false) ? 5 : 6 }}" class="py-6 text-center text-xs text-sip-muted">
                            Tidak ada pelanggaran aktif pada siklus berjalan saat ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Cards Siklus Pelanggaran (< md) -->
        <div class="md:hidden space-y-3">
            @forelse($cycleSummaries ?? [] as $item)
            @php
                $badgeClass = match($item->tahap_peringatan) {
                    'Memicu Draft SP-1' => 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border',
                    'Peringatan 2'      => 'bg-orange-100 text-orange-800 border-orange-200',
                    'Peringatan 1'      => 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border',
                    default             => 'bg-sip-success-soft text-sip-success-text border-sip-success-border',
                };
            @endphp
            <div class="p-4 rounded-sip-16 border border-sip-subtle bg-sip-container/60 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-bold text-sip-ink text-sm truncate">{{ $item->pegawai->nama ?? '-' }}</p>
                        <p class="text-[11px] text-sip-muted">NIP: {{ $item->pegawai->nip ?? '-' }} â€¢ {{ $item->pegawai->bidang ?? '-' }}</p>
                    </div>
                    <span class="shrink-0 px-2.5 py-0.5 rounded-full border text-[11px] font-bold {{ $badgeClass }}">{{ $item->tahap_peringatan }}</span>
                </div>
                <div class="grid grid-cols-3 gap-2 text-center text-xs bg-sip-surface p-2.5 rounded-sip-12 border border-sip-subtle">
                    <div>
                        <span class="text-[11px] text-sip-muted block">Siklus</span>
                        <span class="tabular-nums font-bold text-sip-ink">#{{ $item->siklus_aktif }}</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-sip-muted block">Alpha</span>
                        <span class="font-bold text-sip-danger-text">{{ $item->jumlah_alpha }}</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-sip-muted block">Terlambat</span>
                        <span class="font-bold text-sip-warning-text">{{ $item->jumlah_terlambat }}</span>
                    </div>
                </div>
                @if(!($isKabid ?? false) && $item->total_pelanggaran > 0)
                <div class="pt-1 flex justify-end">
                    <button type="button"
                        data-pegawai-id="{{ $item->pegawai->id }}"
                        data-pegawai-nama="{{ $item->pegawai->nama }}"
                        data-siklus="{{ $item->siklus_aktif }}"
                        data-total="{{ $item->total_pelanggaran }}"
                        onclick="openResetSiklusModal(this)"
                        class="w-full py-2 bg-sip-danger-soft hover:bg-red-100 text-sip-danger-text border border-sip-danger-border rounded-sip-8 text-xs font-bold transition cursor-pointer">
                        Reset Siklus
                    </button>
                </div>
                @endif
            </div>
            @empty
            <div class="py-6 text-center text-xs text-sip-muted border border-dashed border-sip-subtle rounded-sip-12">
                Tidak ada pelanggaran aktif pada siklus berjalan saat ini.
            </div>
            @endforelse
        </div>
    </div>

    <!-- Bagian 2: Daftar Surat Peringatan (SP) -->
    <div class="bg-sip-surface p-4 sm:p-6 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
            <div>
                <h2 class="font-display text-lg font-bold text-sip-ink">Daftar Surat Peringatan (SP)</h2>
                <p class="text-xs text-sip-muted">Dokumen SP hasil akumulasi pelanggaran siklus aktif maupun riwayat SP historis</p>
            </div>
        </div>

        <!-- Filter & Search Bar (Form GET fungsional + Live Search) -->
        <form method="GET" action="{{ route('admin.surat-peringatan') }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5 pb-4 border-b border-sip-subtle">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 w-full">
                <div class="relative w-full">
                    <input type="text" id="searchSPInput" placeholder="Cari nama, NIP, atau nomor surat..."
                        class="w-full h-10 pl-9 pr-3 text-xs bg-sip-surface border border-sip-subtle rounded-sip-12 text-sip-ink placeholder:text-sip-muted focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                    <svg class="w-4 h-4 text-sip-muted absolute left-3 top-3 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </div>
                <select name="sp_level" onchange="this.form.submit()" class="w-full h-10 px-3 text-xs bg-sip-surface border border-sip-subtle rounded-sip-12 text-sip-secondary cursor-pointer focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                    <option value="">Semua Tingkat SP</option>
                    <option value="SP1" {{ request('sp_level') === 'SP1' ? 'selected' : '' }}>SP-1</option>
                    <option value="SP2" {{ request('sp_level') === 'SP2' ? 'selected' : '' }}>SP-2 (Historis)</option>
                    <option value="SP3" {{ request('sp_level') === 'SP3' ? 'selected' : '' }}>SP-3 (Historis)</option>
                </select>
                <div class="flex items-center gap-2">
                    <select name="status" onchange="this.form.submit()" class="flex-1 h-10 px-3 text-xs bg-sip-surface border border-sip-subtle rounded-sip-12 text-sip-secondary cursor-pointer focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        <option value="">Semua Status</option>
                        <option value="Pending Review" {{ request('status') === 'Pending Review' ? 'selected' : '' }}>Pending Review (Draft)</option>
                        <option value="Terbit" {{ request('status') === 'Terbit' ? 'selected' : '' }}>Sudah Terbit</option>
                    </select>
                    <a href="{{ route('admin.surat-peringatan') }}" title="Reset Filter" class="w-10 h-10 shrink-0 bg-sip-container-secondary hover:bg-slate-200 border border-sip-subtle rounded-sip-12 text-sip-secondary hover:text-sip-ink shadow-sip-sm transition flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                    </a>
                </div>
            </div>
        </form>

        <div class="hidden md:block overflow-x-auto rounded-sip-12 border border-sip-subtle">
            <table class="w-full text-left text-xs sm:text-sm" id="spTable">
                <thead class="bg-sip-container text-sip-secondary font-semibold border-b border-sip-subtle">
                    <tr>
                        <th class="py-3 px-3.5">Pegawai</th>
                        <th class="py-3 px-3 text-center">Pelanggaran</th>
                        <th class="py-3 px-3 text-center">Tingkat SP</th>
                        <th class="py-3 px-3.5">Nomor Surat</th>
                        <th class="py-3 px-3">Tanggal Terbit</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-3.5 text-center">Aksi Dokumen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sip-secondary">
                    @forelse($spLetters ?? [] as $sp)
                    @php
                        $isTerbit = !empty($sp->nomor_surat);
                    @endphp
                    <tr class="sp-row hover:bg-sip-container/70 transition">
                        <td class="py-3.5 px-3.5">
                            <div class="font-bold text-sip-ink">{{ $sp->pegawai->nama ?? '-' }}</div>
                            <div class="text-[11px] text-sip-muted">NIP: {{ $sp->pegawai->nip ?? '-' }} &bull; {{ $sp->pegawai->bidang ?? '-' }} &bull; Siklus #{{ $sp->siklus_sp ?? 1 }}</div>
                        </td>
                        <td class="py-3.5 px-3 text-center text-xs font-semibold text-sip-danger-text">
                            {{ $sp->jumlah_alpha ?? 0 }} Alpha
                            @if(($sp->jumlah_terlambat ?? 0) > 0)
                                / {{ $sp->jumlah_terlambat }} TL
                            @endif
                        </td>
                        <td class="py-3.5 px-3 text-center">
                            <span class="px-2.5 py-1 rounded-sip-8 border {{ in_array($sp->tingkat_sp, ['SP1', 'SP-1']) ? 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border' : 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border' }} font-bold text-xs">
                                {{ strtoupper($sp->tingkat_sp) }}
                            </span>
                        </td>
                        <td class="py-3.5 px-3.5 tabular-nums text-xs {{ $isTerbit ? 'text-sip-ink font-semibold' : 'text-sip-muted italic' }}">
                            {{ $isTerbit ? $sp->nomor_surat : '(Belum diterbitkan)' }}
                        </td>
                        <td class="py-3.5 px-3 text-sip-muted">{{ ($isTerbit && $sp->tanggal_terbit) ? \Carbon\Carbon::parse($sp->tanggal_terbit)->format('d M Y') : '-' }}</td>
                        <td class="py-3.5 px-3 text-center">
                            <span class="px-2.5 py-1 rounded-full border {{ $isTerbit ? 'bg-sip-success-soft text-sip-success-text border-sip-success-border' : 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border' }} text-xs font-bold">
                                {{ $isTerbit ? 'Terbit' : 'Pending Review' }}
                            </span>
                        </td>
                        <td class="py-3.5 px-3.5 text-center space-x-1.5">
                            @if($isTerbit)
                            <a href="{{ route('admin.surat-peringatan.pdf', $sp->id) }}" target="_blank"
                                class="px-3 py-1.5 bg-sip-container-secondary hover:bg-slate-200 text-sip-ink border border-sip-subtle rounded-sip-8 text-xs font-bold transition shadow-sip-sm inline-flex items-center space-x-1.5">
                                <span>Cetak SP (PDF)</span>
                            </a>
                            @elseif(!($isKabid ?? false))
                            <button type="button"
                                data-id="{{ $sp->id }}"
                                data-nama="{{ $sp->pegawai->nama ?? '-' }}"
                                data-nip="{{ $sp->pegawai->nip ?? '-' }}"
                                data-jabatan="{{ $sp->pegawai->jabatan ?? '-' }}"
                                data-tingkat="{{ $sp->tingkat_sp ?? 'SP-1' }}"
                                data-alasan="{{ $sp->alasan ?: ('Akumulasi ' . ($sp->jumlah_alpha ?? 3) . ' Pelanggaran Tanpa Keterangan') }}"
                                onclick="openTerbitkanSPModalFromBtn(this)"
                                class="px-3 py-1.5 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-8 text-xs font-bold shadow-sip-sm transition cursor-pointer">
                                Terbitkan SP
                            </button>
                            @else
                            <span class="text-xs text-sip-muted italic">Menunggu Terbit (Admin)</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 px-4 text-center text-sip-muted">
                            <p class="text-sm font-bold text-sip-ink">Tidak Ada Surat Peringatan</p>
                            <p class="text-xs text-sip-muted mt-1">Belum ada pegawai yang mencapai ambang batas penerbitan SP.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Cards Daftar SP (< md) -->
        <div id="mobileSpList" class="md:hidden space-y-3">
            @forelse($spLetters ?? [] as $sp)
            @php
                $isTerbit = !empty($sp->nomor_surat);
            @endphp
            <div class="sp-mobile-card p-4 rounded-sip-16 border border-sip-subtle bg-sip-container/60 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-bold text-sip-ink text-sm truncate">{{ $sp->pegawai->nama ?? '-' }}</p>
                        <p class="text-[11px] text-sip-muted">NIP: {{ $sp->pegawai->nip ?? '-' }} â€¢ {{ $sp->pegawai->bidang ?? '-' }} â€¢ Siklus #{{ $sp->siklus_sp ?? 1 }}</p>
                    </div>
                    <span class="shrink-0 px-2.5 py-0.5 rounded-full border {{ $isTerbit ? 'bg-sip-success-soft text-sip-success-text border-sip-success-border' : 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border' }} text-[11px] font-bold">
                        {{ $isTerbit ? 'Terbit' : 'Pending Review' }}
                    </span>
                </div>
                <div class="grid grid-cols-2 gap-2 text-xs bg-sip-surface p-2.5 rounded-sip-12 border border-sip-subtle">
                    <div>
                        <span class="text-[11px] text-sip-muted block">Tingkat &amp; Pelanggaran</span>
                        <span class="font-bold text-sip-ink">{{ strtoupper($sp->tingkat_sp) }}</span>
                        <span class="text-sip-danger-text font-semibold"> â€¢ {{ $sp->jumlah_alpha ?? 0 }} Alpha</span>
                        @if(($sp->jumlah_terlambat ?? 0) > 0)
                            <span class="text-sip-warning-text font-semibold">/ {{ $sp->jumlah_terlambat }} TL</span>
                        @endif
                    </div>
                    <div>
                        <span class="text-[11px] text-sip-muted block">Tanggal Terbit</span>
                        <span class="font-medium text-sip-secondary">{{ ($isTerbit && $sp->tanggal_terbit) ? \Carbon\Carbon::parse($sp->tanggal_terbit)->format('d M Y') : '-' }}</span>
                    </div>
                    <div class="col-span-2">
                        <span class="text-[11px] text-sip-muted block">Nomor Surat</span>
                        <span class="tabular-nums text-xs break-all {{ $isTerbit ? 'text-sip-ink font-semibold' : 'text-sip-muted italic' }}">{{ $isTerbit ? $sp->nomor_surat : '(Belum diterbitkan)' }}</span>
                    </div>
                </div>
                <div>
                    @if($isTerbit)
                    <a href="{{ route('admin.surat-peringatan.pdf', $sp->id) }}" target="_blank"
                        class="w-full py-2 bg-sip-container-secondary hover:bg-slate-200 text-sip-ink border border-sip-subtle rounded-sip-12 text-xs font-bold transition shadow-sip-sm flex items-center justify-center">
                        <span>Cetak SP (PDF)</span>
                    </a>
                    @elseif(!($isKabid ?? false))
                    <button type="button"
                        data-id="{{ $sp->id }}"
                        data-nama="{{ $sp->pegawai->nama ?? '-' }}"
                        data-nip="{{ $sp->pegawai->nip ?? '-' }}"
                        data-jabatan="{{ $sp->pegawai->jabatan ?? '-' }}"
                        data-tingkat="{{ $sp->tingkat_sp ?? 'SP-1' }}"
                        data-alasan="{{ $sp->alasan ?: ('Akumulasi ' . ($sp->jumlah_alpha ?? 3) . ' Pelanggaran Tanpa Keterangan') }}"
                        onclick="openTerbitkanSPModalFromBtn(this)"
                        class="w-full py-2 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-12 text-xs font-bold shadow-sip-sm transition cursor-pointer">
                        Terbitkan SP
                    </button>
                    @else
                    <span class="block text-center text-xs text-sip-muted italic">Menunggu Terbit (Admin)</span>
                    @endif
                </div>
            </div>
            @empty
            <div class="py-10 px-4 text-center text-sip-muted border border-dashed border-sip-subtle rounded-sip-16">
                <p class="text-sm font-bold text-sip-ink">Tidak Ada Surat Peringatan</p>
                <p class="text-xs text-sip-muted mt-1">Belum ada pegawai yang mencapai ambang batas penerbitan SP.</p>
            </div>
            @endforelse
        </div>
    </div>

    <!-- Bagian 3: Log Audit Reset Siklus SP -->
    @if(($riwayatResetList ?? collect())->isNotEmpty())
    <div class="bg-sip-surface p-4 sm:p-6 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">
        <h3 class="text-base font-bold text-sip-ink mb-3">Log Audit Reset Siklus Pelanggaran</h3>
        <div class="hidden md:block overflow-x-auto rounded-sip-12 border border-sip-subtle">
            <table class="w-full text-left text-xs">
                <thead class="bg-sip-container text-sip-secondary font-semibold border-b border-sip-subtle">
                    <tr>
                        <th class="py-2.5 px-3">Waktu</th>
                        <th class="py-2.5 px-3">Pegawai</th>
                        <th class="py-2.5 px-3 text-center">Perubahan Siklus</th>
                        <th class="py-2.5 px-3 text-center">Pelanggaran Diarsipkan</th>
                        <th class="py-2.5 px-3">Alasan Reset (Audit)</th>
                        <th class="py-2.5 px-3">Oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sip-secondary">
                    @foreach($riwayatResetList as $log)
                    <tr>
                        <td class="py-2.5 px-3 text-sip-muted whitespace-nowrap">{{ $log->created_at ? $log->created_at->timezone('Asia/Makassar')->format('d/m/Y H:i') : '-' }}</td>
                        <td class="py-2.5 px-3 font-semibold text-sip-ink">{{ $log->pegawai->nama ?? '-' }}</td>
                        <td class="py-2.5 px-3 text-center tabular-nums">#{{ $log->siklus_sebelumnya }} &rarr; #{{ $log->siklus_baru }}</td>
                        <td class="py-2.5 px-3 text-center font-bold">{{ $log->jumlah_pelanggaran }}</td>
                        <td class="py-2.5 px-3">{{ $log->alasan }}</td>
                        <td class="py-2.5 px-3 text-sip-secondary">{{ $log->admin->nama ?? 'Admin' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Mobile Cards Log Audit Reset (< md) -->
        <div class="md:hidden space-y-2.5">
            @foreach($riwayatResetList as $log)
            <div class="p-3.5 rounded-sip-12 border border-sip-subtle bg-sip-container/60 space-y-1.5 text-xs">
                <div class="flex items-start justify-between gap-2">
                    <span class="font-bold text-sip-ink">{{ $log->pegawai->nama ?? '-' }}</span>
                    <span class="tabular-nums text-[11px] font-bold px-2 py-0.5 rounded-sip-8 bg-sip-surface border border-sip-subtle text-sip-secondary">#{{ $log->siklus_sebelumnya }} &rarr; #{{ $log->siklus_baru }}</span>
                </div>
                <p class="text-[11px] text-sip-muted tabular-nums">{{ $log->created_at ? $log->created_at->timezone('Asia/Makassar')->format('d/m/Y H:i') : '-' }} &bull; {{ $log->admin->nama ?? 'Admin' }} ({{ $log->jumlah_pelanggaran }} pelanggaran)</p>
                <p class="text-xs text-sip-secondary bg-sip-surface p-2 rounded-sip-8 border border-sip-subtle break-words">{{ $log->alasan }}</p>
            </div>
            @endforeach
        </div>
    </div>
    @endif
</div>

@if(!($isKabid ?? false))
<!-- Modal Terbitkan SP -->
<div id="modalTerbitkanSP" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle max-w-lg w-full p-4 sm:p-6 shadow-sip-lg relative max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-sip-subtle">
            <div class="min-w-0">
                <h3 class="text-base font-bold text-sip-ink">Terbitkan Surat Peringatan</h3>
                <p class="text-xs text-sip-muted">Isi nomor surat resmi agenda dinas untuk menerbitkan dokumen</p>
            </div>
            <button type="button" onclick="closeModal('modalTerbitkanSP')" class="shrink-0 text-sip-muted hover:text-sip-ink p-1.5 rounded-sip-8 hover:bg-sip-container cursor-pointer transition">&times;</button>
        </div>

        <form id="formTerbitkanSP" method="POST" action="" onsubmit="return validateTerbitkanSpForm(this)" class="mt-4 space-y-4">
            @csrf
            <div class="bg-sip-container p-3.5 rounded-sip-12 border border-sip-subtle text-xs space-y-2">
                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2">
                    <span class="text-sip-muted shrink-0">Nama Pegawai:</span>
                    <span class="font-bold text-sip-ink sm:text-right break-words" id="modalPegawaiNama">-</span>
                </div>
                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2">
                    <span class="text-sip-muted shrink-0">NIP / Jabatan:</span>
                    <span class="font-medium text-sip-secondary sm:text-right break-words" id="modalPegawaiNipJabatan">-</span>
                </div>
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-1 sm:gap-2">
                    <span class="text-sip-muted shrink-0">Tingkat Surat:</span>
                    <span class="self-start sm:self-center px-2 py-0.5 bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border rounded-sip-8 font-bold" id="modalPegawaiTingkatSP">-</span>
                </div>
                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2">
                    <span class="text-sip-muted shrink-0">Alasan / Bentuk:</span>
                    <span class="font-medium text-sip-danger-text sm:text-right sm:max-w-xs break-words" id="modalPegawaiAlasan">-</span>
                </div>
                <div class="flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2">
                    <span class="text-sip-muted shrink-0">Tanggal Dikeluarkan:</span>
                    <span class="font-medium text-sip-ink sm:text-right" id="modalTanggalDikeluarkan">-</span>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-sip-secondary mb-1">
                    Nomor Surat Resmi <span class="text-red-500">*</span>
                </label>
                <input type="text" id="inputNomorSuratResmi" name="nomor_surat" value="" required autocomplete="off"
                    placeholder="Contoh: 800/Disperdagin/001/XI/{{ date('Y') }}"
                    class="w-full h-10 px-3.5 tabular-nums text-xs border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                <p class="text-[11px] text-sip-muted mt-1">Ketik manual sesuai nomor surat keluar kantor. SP tidak dapat diterbitkan sebelum nomor diisi.</p>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2 border-t border-sip-subtle">
                <button type="button" onclick="closeModal('modalTerbitkanSP')"
                    class="w-full sm:w-auto px-4 py-2.5 sm:py-2 bg-sip-container-secondary text-sip-secondary rounded-sip-12 text-xs font-semibold hover:bg-slate-200 cursor-pointer transition">
                    Batal
                </button>
                <button type="submit"
                    class="w-full sm:w-auto px-4 py-2.5 sm:py-2 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-12 text-xs font-bold shadow-sip-sm cursor-pointer transition">
                    Terbitkan SP
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Reset Siklus Pelanggaran (Audit Wajib Alasan) -->
<div id="modalResetSiklus" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle max-w-md w-full p-4 sm:p-6 shadow-sip-lg relative max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-sip-subtle">
            <div class="min-w-0">
                <h3 class="text-base font-bold text-sip-ink">Reset Siklus Pelanggaran</h3>
                <p class="text-xs text-sip-muted" id="resetSiklusSubtitle">Catatan audit wajib diisi. Data historis tidak dihapus.</p>
            </div>
            <button type="button" onclick="closeModal('modalResetSiklus')" class="shrink-0 text-sip-muted hover:text-sip-ink p-1.5 rounded-sip-8 hover:bg-sip-container cursor-pointer transition">&times;</button>
        </div>

        <form id="formResetSiklus" method="POST" action="" class="mt-4 space-y-4">
            @csrf
            <div class="p-3 bg-sip-warning-soft border border-sip-warning-border rounded-sip-12 text-[11px] text-sip-warning-text">
                Pegawai akan memulai siklus baru dari 0 pelanggaran. Seluruh catatan pelanggaran &amp; SP historis tetap tersimpan utuh di database.
            </div>
            <div>
                <label class="block text-xs font-bold text-sip-secondary mb-1">
                    Alasan Reset Siklus (Wajib Audit) <span class="text-red-500">*</span>
                </label>
                <textarea name="alasan" rows="3" required minlength="5"
                    placeholder="Contoh: Telah menjalani pembinaan dan evaluasi kedisiplinan periode semester..."
                    class="w-full p-3 text-xs border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition"></textarea>
            </div>
            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2 border-t border-sip-subtle">
                <button type="button" onclick="closeModal('modalResetSiklus')"
                    class="w-full sm:w-auto px-4 py-2.5 sm:py-2 bg-sip-container-secondary text-sip-secondary rounded-sip-12 text-xs font-semibold hover:bg-slate-200 cursor-pointer transition">
                    Batal
                </button>
                <button type="submit"
                    class="w-full sm:w-auto px-4 py-2.5 sm:py-2 bg-red-600 hover:bg-red-700 text-white rounded-sip-12 text-xs font-bold shadow-sip-sm cursor-pointer transition">
                    Simpan &amp; Reset Siklus
                </button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
    function openTerbitkanSPModalFromBtn(btn) {
        const id = btn.getAttribute('data-id');
        const nama = btn.getAttribute('data-nama') || '-';
        const nip = btn.getAttribute('data-nip') || '-';
        const jabatan = btn.getAttribute('data-jabatan') || '-';
        const tingkat = btn.getAttribute('data-tingkat') || 'SP-1';
        const alasan = btn.getAttribute('data-alasan') || '-';

        document.getElementById('modalPegawaiNama').textContent = nama;
        document.getElementById('modalPegawaiNipJabatan').textContent = `${nip} â€¢ ${jabatan}`;
        document.getElementById('modalPegawaiTingkatSP').textContent = tingkat;
        document.getElementById('modalPegawaiAlasan').textContent = alasan;

        const now = new Date();
        document.getElementById('modalTanggalDikeluarkan').textContent = now.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

        const nomorInput = document.getElementById('inputNomorSuratResmi');
        if (nomorInput) {
            nomorInput.value = '';
        }

        const form = document.getElementById('formTerbitkanSP');
        form.action = `{{ url('admin/surat-peringatan') }}/${id}/terbitkan`;
        openModal('modalTerbitkanSP');
        if (nomorInput) {
            setTimeout(() => nomorInput.focus(), 50);
        }
    }

    function validateTerbitkanSpForm(form) {
        const nomorInput = document.getElementById('inputNomorSuratResmi');
        if (!nomorInput) return true;
        const trimmed = nomorInput.value.trim();
        nomorInput.value = trimmed;
        if (!trimmed) {
            nomorInput.setCustomValidity('Nomor surat resmi wajib diisi manual.');
            nomorInput.reportValidity();
            nomorInput.setCustomValidity('');
            nomorInput.focus();
            return false;
        }
        return true;
    }

    function openResetSiklusModal(btn) {
        const pegawaiId = btn.getAttribute('data-pegawai-id');
        const nama = btn.getAttribute('data-pegawai-nama') || 'Pegawai';
        const siklus = btn.getAttribute('data-siklus') || '1';
        const total = btn.getAttribute('data-total') || '0';

        document.getElementById('resetSiklusSubtitle').textContent = `${nama} â€¢ Siklus #${siklus} (${total} pelanggaran aktif)`;
        document.getElementById('formResetSiklus').action = `{{ url('admin/surat-peringatan/pegawai') }}/${pegawaiId}/reset`;
        openModal('modalResetSiklus');
    }

    const searchSP = document.getElementById('searchSPInput');
    if (searchSP) {
        searchSP.addEventListener('keyup', function () {
            const val = this.value.toLowerCase();
            document.querySelectorAll('#spTable tbody tr.sp-row').forEach(r => {
                r.style.display = r.textContent.toLowerCase().includes(val) ? '' : 'none';
            });
            document.querySelectorAll('#mobileSpList .sp-mobile-card').forEach(c => {
                c.style.display = c.textContent.toLowerCase().includes(val) ? '' : 'none';
            });
        });
    }
</script>
@endpush
@endsection
