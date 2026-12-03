@extends('layouts.admin')

@section('title', 'Monitoring Absensi - Panel Administrator')

@section('header_title', 'Monitoring Absensi')
@section('header_subtitle', 'Validasi waktu presensi WITA, koordinat GPS, dan verifikasi foto')



@section('content')
<div class="space-y-6">

    @if(session('success'))
    <div class="p-4 rounded-sip-16 bg-sip-success-soft border border-sip-success-border text-sip-success-text text-xs font-semibold flex items-center justify-between shadow-sip-sm">
        <div class="flex items-center space-x-2">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 text-sm font-bold">&times;</button>
    </div>
    @endif
    @if(session('error'))
    <div class="p-4 rounded-sip-16 bg-sip-danger-soft border border-sip-danger-border text-sip-danger-text text-xs font-semibold flex items-center justify-between shadow-sip-sm">
        <div class="flex items-center space-x-2">
            <svg class="w-4 h-4 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-red-600 hover:text-red-800 text-sm font-bold">&times;</button>
    </div>
    @endif



    <!-- KARTU FILTER DATA -->
    <div class="bg-sip-surface p-4 sm:p-6 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">
        <h3 class="text-base font-bold text-sip-ink">Filter Data</h3>
        <p class="text-xs text-sip-muted mt-0.5">Terapkan filter untuk menyaring rekap kehadiran</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 mt-4">
            <!-- Input 1: Cari Nama Pegawai -->
            <div class="sm:col-span-2 md:col-span-2 lg:col-span-2 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-sip-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </div>
                <input type="text" id="filterAbsensiNama" placeholder="Cari nama pegawai..."
                    class="w-full h-10 pl-10 pr-4 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary text-sip-ink placeholder:text-sip-muted transition">
            </div>

            <!-- Dropdown Bidang -->
            @if(auth()->user()->isKabid())
            <input type="hidden" id="filterAbsensiBidang" value="{{ auth()->user()->bidang }}">
            <div class="h-10 px-3.5 bg-sip-primary-soft border border-sip-primary-border rounded-sip-12 text-sip-primary-hover text-xs font-bold flex items-center">
                Bidang: {{ auth()->user()->bidang }}
            </div>
            @else
            <div class="relative">
                <select id="filterAbsensiBidang"
                    class="w-full h-10 px-3.5 pr-8 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary text-sip-secondary transition cursor-pointer appearance-none">
                    <option value="Semua Bidang">Semua Bidang</option>
                    <option value="Sekretariat">Sekretariat</option>
                    <option value="Perdagangan">Perdagangan</option>
                    <option value="Perindustrian">Perindustrian</option>
                    <option value="Perlindungan Konsumen">Perlindungan Konsumen</option>
                </select>
                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-sip-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </div>
            </div>
            @endif

            <!-- Input 2: Tanggal -->
            <div class="relative">
                <input type="date" id="filterAbsensiTanggal"
                    class="w-full h-10 px-3 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary text-sip-secondary transition cursor-pointer">
            </div>

            <!-- Dropdown Bulan -->
            <div class="relative">
                <select id="filterAbsensiBulan"
                    class="w-full h-10 px-3.5 pr-8 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary text-sip-secondary transition cursor-pointer appearance-none">
                    <option value="Semua Bulan" selected>Semua Bulan</option>
                    <option value="01">Januari</option>
                    <option value="02">Februari</option>
                    <option value="03">Maret</option>
                    <option value="04">April</option>
                    <option value="05">Mei</option>
                    <option value="06">Juni</option>
                    <option value="07">Juli</option>
                    <option value="08">Agustus</option>
                    <option value="09">September</option>
                    <option value="10">Oktober</option>
                    <option value="11">November</option>
                    <option value="12">Desember</option>
                </select>
                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                    <svg class="w-3.5 h-3.5 text-sip-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </div>
            </div>

            <!-- Dropdown Tahun -->
            <div class="relative">
                <select id="filterAbsensiTahun"
                    class="w-full h-10 px-3.5 pr-8 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary text-sip-secondary transition cursor-pointer appearance-none">
                    <option value="Semua Tahun">Semua Tahun</option>
                    @php $curYear = (int)date('Y'); @endphp
                    @for($y = $curYear + 1; $y >= $curYear - 3; $y--)
                        <option value="{{ $y }}" {{ $y == $curYear ? 'selected' : '' }}>Tahun {{ $y }}</option>
                    @endfor
                </select>
                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                    <svg class="w-3.5 h-3.5 text-sip-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </div>
            </div>

            <!-- Input 3: Dropdown Status -->
            <div class="relative">
                <select id="filterAbsensiStatus"
                    class="w-full h-10 px-3.5 pr-8 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary text-sip-secondary transition cursor-pointer appearance-none">
                    <option value="Semua Status">Semua Status</option>
                    <option value="Tepat Waktu">Tepat Waktu</option>
                    <option value="Terlambat">Terlambat</option>
                    <option value="WFH">WFH (Historis)</option>
                    <option value="Alpha">Alpha</option>
                    <option value="Izin">Izin</option>
                    <option value="Sakit">Sakit</option>
                    <option value="Cuti">Cuti</option>
                    <option value="Dinas Luar">Dinas Luar</option>
                    <option value="Libur">Libur</option>
                </select>
                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-sip-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </div>
            </div>

            <!-- Reset Filter Button -->
            <button type="button" onclick="resetFilterAbsensi()" title="Reset Filter"
                class="w-full h-10 px-3.5 bg-sip-container-secondary hover:bg-slate-200 border border-sip-subtle rounded-sip-12 text-xs font-semibold text-sip-secondary hover:text-sip-ink shadow-sip-sm transition flex items-center justify-center space-x-2 cursor-pointer">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>Reset Filter</span>
            </button>
        </div>

        <!-- Indikator Filter Aktif -->
        <div class="flex items-center space-x-2 mt-3.5 text-xs text-sip-muted">
            <svg class="w-3.5 h-3.5 text-sip-muted shrink-0" fill="none" stroke="currentColor"
                viewBox="0 0 24 24" stroke-width="2">
                <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
            </svg>
            <span id="filterActiveLabel" class="text-sip-secondary font-medium">Filter aktif: semua
                status</span>
        </div>
    </div>

    <!-- KARTU TABEL REKAP PRESENSI -->
    <div class="bg-sip-surface p-4 sm:p-6 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-sip-subtle">
            <div>
                <h3 class="text-base font-bold text-sip-ink">Rekap Presensi Harian Pegawai</h3>
                <p class="text-xs text-sip-muted mt-0.5">Daftar presensi terverifikasi radius geofence &le;
                    {{ $pengaturan->radius_absensi_meter ?? 50 }}m</p>
            </div>
            <span class="self-start sm:self-center text-xs font-semibold px-2.5 py-1 bg-sip-container text-sip-secondary border border-sip-subtle rounded-sip-8 shrink-0"
                id="totalAbsensiFiltered">Menampilkan {{ isset($attendances) ? count($attendances) : 0 }} pegawai</span>
        </div>

        <div class="hidden md:block overflow-x-auto mt-4">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-sip-container text-sip-secondary font-semibold border-b border-sip-subtle">
                    <tr>
                        <th class="py-3 px-3 whitespace-nowrap">Pegawai</th>
                        <th class="py-3 px-3 whitespace-nowrap">Tanggal</th>
                        <th class="py-3 px-3 whitespace-nowrap">Shift</th>
                        <th class="py-3 px-3 whitespace-nowrap">Datang</th>
                        <th class="py-3 px-3 whitespace-nowrap">Status Datang</th>
                        <th class="py-3 px-3 whitespace-nowrap">Jarak Geofence</th>
                        <th class="py-3 px-3 whitespace-nowrap">Pulang</th>
                        <th class="py-3 px-3 whitespace-nowrap">Status Pulang</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Bukti Selfie</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sip-secondary" id="tabelAbsensiBody">
                    @forelse($attendances ?? [] as $att)
                    @php
                        $isIzin = in_array($att->status, ['Izin', 'Cuti', 'Sakit', 'Dinas Luar']);
                        $isAlpha = (($att->status ?? '') === 'Alpha');
                        $shiftVal = $att->shift ?? 'Full Day';
                    @endphp
                    <tr class="data-row hover:bg-sip-container/70 transition" 
                        data-nama="{{ $att->pegawai->nama ?? '-' }}"
                        data-status="{{ $att->status ?? 'Hadir' }}" 
                        data-status-masuk="{{ $att->status_masuk ?? ($att->status === 'Hadir' ? 'Tepat Waktu' : ($att->status ?? '')) }}"
                        data-bidang="{{ $att->pegawai->bidang ?? '-' }}"
                        data-shift="{{ $shiftVal }}"
                        data-tanggal="{{ $att->tanggal ? date('Y-m-d', strtotime($att->tanggal)) : '' }}" 
                        data-bulan="{{ $att->tanggal ? date('m', strtotime($att->tanggal)) : '' }}"
                        data-tahun="{{ $att->tanggal ? date('Y', strtotime($att->tanggal)) : '' }}">
                        <td class="py-3.5 px-3">
                            <p class="font-bold text-sip-ink">{{ $att->pegawai->nama ?? '-' }}</p>
                            <span class="text-[11px] text-sip-muted">{{ $att->pegawai->bidang ?? '-' }} â€¢ NIP {{ $att->pegawai->nip ?? '-' }}</span>
                        </td>
                        <td class="py-3.5 px-3 text-sip-secondary tabular-nums text-xs">
                            {{ $att->tanggal ? \Carbon\Carbon::parse($att->tanggal)->locale('id')->translatedFormat('l, d F Y') : '-' }}
                        </td>
                        
                        @if($isIzin)
                        @php
                            $izinBannerStyle = match($att->status ?? '') {
                                'Izin'       => 'bg-sip-warning-soft border-sip-warning-border text-sip-warning-text',
                                'Cuti'       => 'bg-sip-success-soft border-sip-success-border text-sip-success-text',
                                'Dinas Luar' => 'bg-sip-primary-soft border-sip-primary-border text-sip-primary-hover',
                                default      => 'bg-sip-info-soft border-sip-info-border text-sip-info-text',
                            };
                            $izinDotStyle = match($att->status ?? '') {
                                'Izin'       => 'bg-amber-500',
                                'Cuti'       => 'bg-emerald-500',
                                'Dinas Luar' => 'bg-sip-primary',
                                default      => 'bg-sky-500',
                            };
                        @endphp
                        <td colspan="8" class="py-3.5 px-3">
                            <div class="w-full flex items-center justify-between p-2 rounded-sip-8 border {{ $izinBannerStyle }}">
                                <span class="text-xs font-bold flex items-center space-x-1.5">
                                    <span class="w-2 h-2 rounded-full {{ $izinDotStyle }}"></span>
                                    <span>Pegawai Berstatus: {{ $att->status }}</span>
                                </span>
                                @if(!empty($att->keterangan))
                                    <span class="text-[11px] truncate max-w-xs">{{ $att->keterangan }}</span>
                                @endif
                            </div>
                        </td>
                        @elseif($isAlpha)
                        <td colspan="8" class="py-3.5 px-3">
                            <div class="w-full flex items-center justify-between p-2 rounded-sip-8 bg-sip-danger-soft border border-sip-danger-border">
                                <span class="text-xs font-bold text-sip-danger-text flex items-center space-x-1.5">
                                    <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
                                    <span>Belum Melakukan Presensi (Alpha)</span>
                                </span>
                                <span class="text-[11px] font-semibold text-sip-danger-text bg-sip-surface px-2.5 py-0.5 rounded-sip-8 border border-sip-danger-border">Tidak Hadir</span>
                            </div>
                        </td>
                        @elseif(($att->status ?? '') === 'Libur')
                        <td colspan="8" class="py-3.5 px-3">
                            <div class="w-full flex items-center justify-between p-2 rounded-sip-8 bg-sip-container border border-sip-subtle">
                                <span class="text-xs font-semibold text-sip-secondary flex items-center space-x-1.5">
                                    <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                    <span>{{ $att->status_masuk ?? 'Hari Libur / Non-Hari Kerja' }}</span>
                                </span>
                                <span class="text-[11px] font-semibold text-sip-muted bg-sip-surface px-2.5 py-0.5 rounded-sip-8 border border-sip-subtle">Libur</span>
                            </div>
                        </td>
                        @elseif(($att->status ?? '') === 'WFH')
                        <td colspan="8" class="py-3.5 px-3">
                            <div class="w-full flex items-center justify-between p-2 rounded-sip-8 bg-sip-accent-soft border border-sky-200">
                                <span class="text-xs font-bold text-sky-800 flex items-center space-x-1.5">
                                    <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                                    <span>WFH Hari Jumat &bull; Shift {{ $shiftVal }} ({{ $att->jam_masuk ? 'Tercatat pukul ' . date('H:i', strtotime($att->jam_masuk)) . ' WITA' : 'Standar WFH' }})</span>
                                </span>
                                @if($att->foto_masuk_url)
                                <button type="button"
                                    onclick="openBuktiFotoModal('{{ addslashes($att->pegawai->nama ?? '-') }}', '{{ $att->jam_masuk }} WITA (WFH)', 'WFH Bebas Radius', 'WFH', '{{ $att->foto_masuk_url }}')"
                                    class="text-xs font-bold text-sip-primary hover:text-sip-primary-hover cursor-pointer">Foto WFH</button>
                                @endif
                            </div>
                        </td>
                        @else
                        <td class="py-3.5 px-3 whitespace-nowrap">
                            @if($shiftVal === 'Pagi')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-sip-8 text-xs font-semibold bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">
                                    Shift Pagi (SP)
                                </span>
                            @elseif($shiftVal === 'Siang')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-sip-8 text-xs font-semibold bg-sip-accent-soft text-sky-700 border border-sky-200">
                                    Shift Siang (SS)
                                </span>
                            @elseif($shiftVal === 'Jumat')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-sip-8 text-xs font-semibold bg-sip-success-soft text-sip-success-text border border-sip-success-border">
                                    Shift Jumat (SJ)
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-sip-8 text-xs font-semibold bg-sip-primary-soft text-sip-primary-hover border border-sip-primary-border">
                                    Full Day (FD)
                                </span>
                            @endif
                            @if(($att->jenis_kehadiran ?? 'Reguler') === 'Mengaji Jumat')
                                <span class="mt-1 inline-flex items-center px-2 py-0.5 rounded-sip-8 text-[10px] font-bold bg-sip-success-soft text-sip-success-text border border-sip-success-border">Mengaji Jumat</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 text-sip-success-text font-bold whitespace-nowrap">{{ $att->jam_masuk ? date('H:i', strtotime($att->jam_masuk)).' WITA' : '-' }}</td>
                        <td class="py-3.5 px-3 whitespace-nowrap">
                            <span class="inline-block whitespace-nowrap px-2.5 py-1 rounded-full border {{ ($att->status_masuk ?? '') === 'Tepat Waktu' ? 'bg-sip-success-soft text-sip-success-text border-sip-success-border' : (($att->status_masuk ?? '') === 'Terlambat' ? 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border' : 'bg-sip-container-secondary text-sip-secondary border-sip-subtle') }} text-xs font-semibold">
                                {{ $att->status_masuk ?? '-' }}
                            </span>
                        </td>
                        <td class="py-3.5 px-3 font-medium text-sip-ink whitespace-nowrap">{{ $att->jarak_masuk ? $att->jarak_masuk.' meter' : '-' }}</td>
                        <td class="py-3.5 px-3 text-sip-success-text font-bold whitespace-nowrap">{{ $att->jam_pulang ? date('H:i', strtotime($att->jam_pulang)).' WITA' : '-' }}</td>
                        <td class="py-3.5 px-3 whitespace-nowrap">
                            <span class="inline-block whitespace-nowrap px-2 py-0.5 rounded-sip-8 {{ ($att->status_pulang ?? '') === 'Tepat Waktu' ? 'bg-sip-success-soft text-sip-success-text' : 'bg-sip-container-secondary text-sip-secondary' }} text-xs font-medium">
                                {{ $att->status_pulang ?? ($att->jam_masuk ? 'Sedang Bekerja' : '-') }}
                            </span>
                        </td>
                        <td class="py-3.5 px-3 text-center">
                            @if($att->foto_masuk || $att->foto_pulang)
                                <div class="flex flex-col space-y-1 items-center">
                                    @if($att->foto_masuk_url)
                                    <button type="button"
                                        onclick="openBuktiFotoModal('{{ addslashes($att->pegawai->nama ?? '-') }}', '{{ $att->jam_masuk }} WITA (Masuk)', '{{ $att->jarak_masuk }}m', '{{ $att->status_masuk }}', '{{ $att->foto_masuk_url }}')"
                                        class="text-xs font-semibold text-sip-secondary hover:text-sip-primary cursor-pointer transition">Foto Masuk</button>
                                    @endif
                                    @if($att->foto_pulang_url)
                                    <button type="button"
                                        onclick="openBuktiFotoModal('{{ addslashes($att->pegawai->nama ?? '-') }}', '{{ $att->jam_pulang }} WITA (Pulang)', '{{ $att->jarak_pulang }}m', '{{ $att->status_pulang }}', '{{ $att->foto_pulang_url }}')"
                                        class="text-xs font-semibold text-sip-secondary hover:text-sip-primary cursor-pointer transition">Foto Pulang</button>
                                    @endif
                                </div>
                            @else
                            <span class="text-xs text-sip-muted">-</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 text-center whitespace-nowrap">
                            @if($att->id)
                            <button type="button" 
                                onclick="openModalKoreksiShift({{ $att->id }}, '{{ addslashes($att->pegawai->nama ?? 'Pegawai') }}', '{{ $shiftVal }}', '{{ $att->tanggal ? \Carbon\Carbon::parse($att->tanggal)->format('d/m/Y') : '-' }}')"
                                class="inline-flex items-center space-x-1 px-2.5 py-1 text-xs font-semibold text-sip-secondary hover:text-sip-primary bg-sip-container-secondary hover:bg-sip-primary-soft border border-sip-subtle hover:border-sip-primary-border rounded-sip-8 transition cursor-pointer" title="Koreksi Shift">
                                <svg class="w-3.5 h-3.5 opacity-75" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                                <span>Koreksi</span>
                            </button>
                            @else
                            <span class="text-xs text-sip-muted">-</span>
                            @endif
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="py-12 px-4 text-center text-sip-muted">
                            <div class="flex flex-col items-center justify-center space-y-2">
                                <div class="w-12 h-12 rounded-sip-16 bg-sip-container-secondary text-sip-muted flex items-center justify-center">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <p class="text-sm font-bold text-sip-ink">Belum Ada Rekaman Presensi</p>
                                <p class="text-xs text-sip-muted">Data kehadiran pegawai akan muncul otomatis setelah pegawai melakukan absensi datang/pulang.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse

                    <!-- Empty State Row -->
                    <tr id="emptyAbsensiRow" style="display: none;">
                        <td colspan="10" class="py-12 text-center text-sip-muted">
                            <div class="flex flex-col items-center justify-center space-y-2">
                                <svg class="w-8 h-8 text-slate-300" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" stroke-width="2">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                </svg>
                                <p class="text-sm font-semibold text-sip-secondary">Tidak ada data kehadiran yang
                                    cocok dengan filter</p>
                                <p class="text-xs text-sip-muted">Coba ubah kata kunci pencarian atau ganti
                                    pilihan status.</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Tampilan Kartu Mobile Rekap Presensi (< md) -->
        <div id="mobileAbsensiList" class="md:hidden space-y-3 mt-4">
            @forelse($attendances ?? [] as $att)
            @php
                $isIzin = in_array($att->status, ['Izin', 'Cuti', 'Sakit', 'Dinas Luar']);
                $isAlpha = (($att->status ?? '') === 'Alpha');
                $shiftVal = $att->shift ?? 'Full Day';
            @endphp
            <div class="absensi-mobile-card p-4 rounded-sip-16 border border-sip-subtle bg-sip-container/60 space-y-2.5"
                data-nama="{{ $att->pegawai->nama ?? '-' }}"
                data-status="{{ $att->status ?? 'Hadir' }}"
                data-status-masuk="{{ $att->status_masuk ?? ($att->status === 'Hadir' ? 'Tepat Waktu' : ($att->status ?? '')) }}"
                data-bidang="{{ $att->pegawai->bidang ?? '-' }}"
                data-shift="{{ $shiftVal }}"
                data-tanggal="{{ $att->tanggal ? date('Y-m-d', strtotime($att->tanggal)) : '' }}"
                data-bulan="{{ $att->tanggal ? date('m', strtotime($att->tanggal)) : '' }}"
                data-tahun="{{ $att->tanggal ? date('Y', strtotime($att->tanggal)) : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-bold text-sip-ink text-sm truncate">{{ $att->pegawai->nama ?? '-' }}</p>
                        <p class="text-[11px] text-sip-muted">{{ $att->pegawai->bidang ?? '-' }} â€¢ NIP {{ $att->pegawai->nip ?? '-' }}</p>
                        <p class="text-[11px] text-sip-secondary tabular-nums mt-0.5">
                            {{ $att->tanggal ? \Carbon\Carbon::parse($att->tanggal)->locale('id')->translatedFormat('l, d F Y') : '-' }}
                        </p>
                    </div>
                    <span class="shrink-0 px-2 py-0.5 rounded-sip-8 text-[11px] font-bold bg-sip-primary-soft text-sip-primary-hover border border-sip-primary-border">{{ $shiftVal }}</span>
                </div>

                @if($isIzin)
                    @php
                        $izinCardStyle = match($att->status ?? '') {
                            'Izin'       => 'bg-sip-warning-soft border-sip-warning-border text-sip-warning-text',
                            'Cuti'       => 'bg-sip-success-soft border-sip-success-border text-sip-success-text',
                            'Dinas Luar' => 'bg-sip-primary-soft border-sip-primary-border text-sip-primary-hover',
                            default      => 'bg-sip-info-soft border-sip-info-border text-sip-info-text',
                        };
                    @endphp
                    <div class="p-2.5 rounded-sip-12 border text-xs font-semibold {{ $izinCardStyle }}">
                        Status: {{ $att->status }}
                        @if(!empty($att->keterangan))
                            <p class="text-[11px] font-normal mt-0.5">{{ $att->keterangan }}</p>
                        @endif
                    </div>
                @elseif($isAlpha)
                    <div class="p-2.5 rounded-sip-12 bg-sip-danger-soft border border-sip-danger-border flex items-center justify-between gap-2 text-xs">
                        <span class="font-bold text-sip-danger-text">Belum Presensi (Alpha)</span>
                        <span class="text-[11px] font-semibold text-sip-danger-text bg-sip-surface px-2 py-0.5 rounded-sip-8 border border-sip-danger-border">Tidak Hadir</span>
                    </div>
                @elseif(($att->status ?? '') === 'Libur')
                    <div class="p-2.5 rounded-sip-12 bg-sip-container border border-sip-subtle flex items-center justify-between gap-2 text-xs">
                        <span class="font-semibold text-sip-secondary">{{ $att->status_masuk ?? 'Hari Libur' }}</span>
                        <span class="text-[11px] font-semibold text-sip-muted bg-sip-surface px-2 py-0.5 rounded-sip-8 border border-sip-subtle">Libur</span>
                    </div>
                @elseif(($att->status ?? '') === 'WFH')
                    <div class="p-2.5 rounded-sip-12 bg-sip-accent-soft border border-sky-200 flex items-center justify-between gap-2 text-xs">
                        <span class="font-bold text-sky-800">WFH Jumat ({{ $att->jam_masuk ? date('H:i', strtotime($att->jam_masuk)).' WITA' : 'Standar WFH' }})</span>
                        @if($att->foto_masuk_url)
                        <button type="button"
                            onclick="openBuktiFotoModal('{{ addslashes($att->pegawai->nama ?? '-') }}', '{{ $att->jam_masuk }} WITA (WFH)', 'WFH Bebas Radius', 'WFH', '{{ $att->foto_masuk_url }}')"
                            class="text-xs font-bold text-sip-primary underline cursor-pointer shrink-0">Foto WFH</button>
                        @endif
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-2 text-xs bg-sip-surface p-2.5 rounded-sip-12 border border-sip-subtle">
                        <div>
                            <span class="text-[11px] text-sip-muted block">Datang</span>
                            <span class="font-bold text-sip-success-text">{{ $att->jam_masuk ? date('H:i', strtotime($att->jam_masuk)).' WITA' : '-' }}</span>
                            <span class="block text-[11px] font-semibold {{ ($att->status_masuk ?? '') === 'Tepat Waktu' ? 'text-sip-success-text' : (($att->status_masuk ?? '') === 'Terlambat' ? 'text-sip-warning-text' : 'text-sip-secondary') }}">{{ $att->status_masuk ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-sip-muted block">Pulang</span>
                            <span class="font-bold text-sip-success-text">{{ $att->jam_pulang ? date('H:i', strtotime($att->jam_pulang)).' WITA' : '-' }}</span>
                            <span class="block text-[11px] text-sip-secondary">{{ $att->status_pulang ?? ($att->jam_masuk ? 'Sedang Bekerja' : '-') }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-sip-muted block">Jarak Geofence</span>
                            <span class="font-semibold text-sip-ink">{{ $att->jarak_masuk ? $att->jarak_masuk.' meter' : '-' }}</span>
                        </div>
                        @if(($att->jenis_kehadiran ?? 'Reguler') === 'Mengaji Jumat')
                        <div>
                            <span class="text-[11px] text-sip-muted block">Mode Jumat</span>
                            <span class="font-bold text-sip-success-text">Mengaji Jumat</span>
                        </div>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <div class="flex items-center gap-2">
                            @if($att->foto_masuk_url)
                            <button type="button"
                                onclick="openBuktiFotoModal('{{ addslashes($att->pegawai->nama ?? '-') }}', '{{ $att->jam_masuk }} WITA (Masuk)', '{{ $att->jarak_masuk }}m', '{{ $att->status_masuk }}', '{{ $att->foto_masuk_url }}')"
                                class="px-2.5 py-1.5 rounded-sip-8 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary hover:text-sip-ink text-xs font-semibold border border-sip-subtle cursor-pointer transition">Foto Masuk</button>
                            @endif
                            @if($att->foto_pulang_url)
                            <button type="button"
                                onclick="openBuktiFotoModal('{{ addslashes($att->pegawai->nama ?? '-') }}', '{{ $att->jam_pulang }} WITA (Pulang)', '{{ $att->jarak_pulang }}m', '{{ $att->status_pulang }}', '{{ $att->foto_pulang_url }}')"
                                class="px-2.5 py-1.5 rounded-sip-8 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary hover:text-sip-ink text-xs font-semibold border border-sip-subtle cursor-pointer transition">Foto Pulang</button>
                            @endif
                        </div>
                        @if($att->id)
                        <button type="button"
                            onclick="openModalKoreksiShift({{ $att->id }}, '{{ addslashes($att->pegawai->nama ?? 'Pegawai') }}', '{{ $shiftVal }}', '{{ $att->tanggal ? \Carbon\Carbon::parse($att->tanggal)->format('d/m/Y') : '-' }}')"
                            class="px-3 py-1.5 rounded-sip-8 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary border border-sip-subtle text-xs font-semibold cursor-pointer">
                            Koreksi Shift
                        </button>
                        @endif
                    </div>
                @endif
            </div>
            @empty
            <div class="py-10 px-4 text-center text-sip-muted border border-dashed border-sip-subtle rounded-sip-16">
                <p class="text-sm font-bold text-sip-ink">Belum Ada Rekaman Presensi</p>
                <p class="text-xs text-sip-muted mt-1">Data kehadiran pegawai akan muncul otomatis setelah pegawai melakukan absensi.</p>
            </div>
            @endforelse

            <div id="emptyAbsensiMobile" style="display: none;" class="py-10 px-4 text-center text-sip-muted border border-dashed border-sip-subtle rounded-sip-16">
                <p class="text-sm font-semibold text-sip-secondary">Tidak ada data kehadiran yang cocok dengan filter</p>
                <p class="text-xs text-sip-muted mt-1">Coba ubah kata kunci pencarian atau ganti pilihan status.</p>
            </div>
        </div>
    </div>
</div>

<!-- MODAL KOREKSI SHIFT -->
<div id="modalKoreksiShift" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
    <div class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 max-w-md w-full p-4 sm:p-6 shadow-sip-lg border border-sip-subtle transform transition-all max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-sip-subtle">
            <div class="flex items-center space-x-2.5">
                <div class="w-9 h-9 rounded-sip-12 bg-sip-primary-soft text-sip-primary flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-sip-ink">Koreksi Pola Shift</h3>
                    <p class="text-xs text-sip-muted" id="koreksiShiftPegawaiInfo">Koreksi shift absensi pegawai</p>
                </div>
            </div>
            <button type="button" onclick="closeModalKoreksiShift()" class="text-sip-muted hover:text-sip-ink p-1 rounded-sip-8 hover:bg-sip-container cursor-pointer transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formKoreksiShift" method="POST" action="" class="mt-4 space-y-4">
            @csrf
            @method('PATCH')
            <div>
                <label class="block text-xs font-semibold text-sip-secondary mb-2">Pilih Pola Shift Sebenarnya</label>
                <div class="space-y-2">
                    <label class="flex items-start p-3 border rounded-sip-12 cursor-pointer hover:bg-sip-container transition border-sip-subtle">
                        <input type="radio" name="shift" value="Full Day" id="shiftRadioFD" class="mt-0.5 text-sip-primary focus:ring-sip-primary accent-[#2962FF]">
                        <div class="ml-3">
                            <span class="block text-xs font-bold text-sip-ink">Full Day (FD)</span>
                            <span class="block text-[11px] text-sip-muted">{{ substr($pengaturan->jam_masuk ?? '07:30', 0, 5) }} - {{ substr($pengaturan->jam_pulang ?? '16:00', 0, 5) }} WITA (Batas Terlambat {{ substr($pengaturan->batas_terlambat ?? '08:30', 0, 5) }} WITA)</span>
                        </div>
                    </label>
                    <label class="flex items-start p-3 border rounded-sip-12 cursor-pointer hover:bg-sip-container transition border-sip-subtle">
                        <input type="radio" name="shift" value="Pagi" id="shiftRadioPagi" class="mt-0.5 text-sip-primary focus:ring-sip-primary accent-[#2962FF]">
                        <div class="ml-3">
                            <span class="block text-xs font-bold text-sip-ink">Shift Pagi (SP)</span>
                            <span class="block text-[11px] text-sip-muted">{{ substr($pengaturan->jam_masuk_pagi ?? '08:00', 0, 5) }} - {{ substr($pengaturan->jam_pulang_pagi ?? '12:00', 0, 5) }} WITA (Disiplin Ketat)</span>
                        </div>
                    </label>
                    <label class="flex items-start p-3 border rounded-sip-12 cursor-pointer hover:bg-sip-container transition border-sip-subtle">
                        <input type="radio" name="shift" value="Siang" id="shiftRadioSiang" class="mt-0.5 text-sip-primary focus:ring-sip-primary accent-[#2962FF]">
                        <div class="ml-3">
                            <span class="block text-xs font-bold text-sip-ink">Shift Siang (SS)</span>
                            <span class="block text-[11px] text-sip-muted">{{ substr($pengaturan->jam_masuk_siang ?? '12:00', 0, 5) }} - {{ substr($pengaturan->jam_pulang_siang ?? '16:00', 0, 5) }} WITA (Disiplin Ketat)</span>
                        </div>
                    </label>
                    <label class="flex items-start p-3 border rounded-sip-12 cursor-pointer hover:bg-sip-container transition border-sip-subtle">
                        <input type="radio" name="shift" value="Jumat" id="shiftRadioJumat" class="mt-0.5 text-sip-primary focus:ring-sip-primary accent-[#2962FF]">
                        <div class="ml-3">
                            <span class="block text-xs font-bold text-sip-ink">Shift Jumat (SJ)</span>
                            <span class="block text-[11px] text-sip-muted">
                                @if($pengaturan->hasShiftJumatConfigured())
                                    {{ substr($pengaturan->jam_masuk_jumat, 0, 5) }} - {{ substr($pengaturan->jam_pulang_jumat, 0, 5) }} WITA (Batas Terlambat {{ substr($pengaturan->batas_terlambat_jumat, 0, 5) }} WITA)
                                @else
                                    Belum dikonfigurasi pada Pengaturan Sistem
                                @endif
                            </span>
                        </div>
                    </label>
                </div>
            </div>

            <div class="p-3 bg-sip-warning-soft border border-sip-warning-border rounded-sip-12 text-[11px] text-sip-warning-text leading-relaxed">
                <strong>Catatan:</strong> Jika shift dikoreksi menjadi Shift Pagi/Siang dan status absensinya Terlambat, sistem akan otomatis memperbarui perhitungan SP pegawai.
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-sip-subtle">
                <button type="button" onclick="closeModalKoreksiShift()" class="w-full sm:w-auto px-4 py-2.5 sm:py-2 text-xs font-semibold text-sip-secondary bg-sip-container-secondary hover:bg-slate-200 rounded-sip-12 transition cursor-pointer">Batal</button>
                <button type="submit" class="w-full sm:w-auto px-4 py-2.5 sm:py-2 text-xs font-bold text-white bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active rounded-sip-12 shadow-sip-sm transition cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModalKoreksiShift(id, nama, currentShift, tanggal) {
        const modal = document.getElementById('modalKoreksiShift');
        const form = document.getElementById('formKoreksiShift');
        const info = document.getElementById('koreksiShiftPegawaiInfo');
        
        info.textContent = `${nama} â€¢ ${tanggal}`;
        form.action = `{{ url('admin/monitoring-absensi') }}/${id}/koreksi-shift`;
        
        if (currentShift === 'Pagi') {
            document.getElementById('shiftRadioPagi').checked = true;
        } else if (currentShift === 'Siang') {
            document.getElementById('shiftRadioSiang').checked = true;
        } else if (currentShift === 'Jumat') {
            document.getElementById('shiftRadioJumat').checked = true;
        } else {
            document.getElementById('shiftRadioFD').checked = true;
        }
        
        modal.classList.remove('hidden');
    }

    function closeModalKoreksiShift() {
        document.getElementById('modalKoreksiShift').classList.add('hidden');
    }
</script>
@endsection
