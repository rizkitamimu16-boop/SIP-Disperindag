@extends('layouts.admin')

@section('title', 'Dashboard - Panel Administrator')

@section('header_title', 'Selamat datang, ' . (auth()->user()->name ?? 'Administrator'))
@section('header_subtitle', (auth()->user() && auth()->user()->isKabid()) ? 'Ringkasan sistem & kehadiran staf Bidang ' . auth()->user()->bidang : 'Ringkasan sistem dan kehadiran hari ini')



@section('content')
<div class="space-y-6">

    @if(($pendingTugasLapanganCount ?? 0) > 0)
    <div class="bg-sip-warning-soft border border-sip-warning-border rounded-sip-16 p-4 sm:p-4.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sip-sm">
        <div class="flex items-start space-x-3.5">
            <div class="w-9 h-9 rounded-sip-12 bg-amber-500/15 text-sip-warning-text flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div>
                <h4 class="text-xs sm:text-sm font-bold text-amber-950">
                    Terdapat {{ $pendingTugasLapanganCount }} Laporan Tugas Lapangan Menunggu Review
                </h4>
                <p class="text-[11px] sm:text-xs text-sip-warning-text mt-0.5 leading-relaxed">
                    Pegawai langsung bertugas ke lapangan sebelum absen kantor. Harap lakukan verifikasi laporan agar status kehadiran Dinas Luar dan kalkulasi nilai kinerja resmi tercatat sebelum tutup buku/ekspor laporan.
                </p>
            </div>
        </div>
        <div class="shrink-0 pl-12 sm:pl-0">
            <a href="{{ route('admin.laporan-kegiatan') }}" class="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-sip-12 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-sip-sm transition">
                <span>Periksa Sekarang</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        </div>
    </div>
    @endif

    <!-- HERO BANNER (Opsi A â€” Deep Royal Navy) -->
    <div
        class="bg-sip-sidebar text-white rounded-sip-16 sm:rounded-sip-24 p-6 sm:p-7 shadow-sip-lg relative overflow-hidden">
        <div
            class="absolute inset-0 bg-[linear-gradient(to_right,rgba(255,255,255,0.04)_1px,transparent_1px),linear-gradient(to_bottom,rgba(255,255,255,0.04)_1px,transparent_1px)] bg-[size:28px_28px] pointer-events-none">
        </div>
        <div class="absolute -top-20 -right-16 w-64 h-64 bg-sip-primary/25 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-12 w-56 h-56 bg-sip-accent/15 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
            <!-- Kiri: Tanggal, Live Clock & Badge Info -->
            <div class="lg:col-span-6 flex flex-col justify-center">
                <span id="heroDateUpper"
                    class="text-xs font-bold tracking-wider text-sip-accent uppercase">{{ strtoupper(\Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('dddd, D MMMM Y')) }}</span>
                <div class="flex items-baseline space-x-2 my-1">
                    <div id="liveClock"
                        class="text-3xl sm:text-5xl font-extrabold tracking-tight text-white">07:42:15</div>
                    <span class="text-sm sm:text-base font-semibold text-sip-accent/90">WITA</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 mt-2">
                    <div
                        class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-sip-12 bg-white/10 text-xs font-medium text-white border border-white/15">
                        <svg class="w-3.5 h-3.5 text-sip-accent shrink-0" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Kantor DISPERDAGIN</span>
                    </div>
                    <div
                        class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-sip-12 bg-white/10 text-xs font-medium text-white border border-white/15">
                        <svg class="w-3.5 h-3.5 text-sip-accent shrink-0" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" stroke-width="2">
                            <circle cx="12" cy="12" r="10" />
                            <polyline points="12 6 12 12 16 14" />
                        </svg>
                        <span>Jam kerja {{ substr($officeSettings->jam_masuk ?? '07:30', 0, 5) }} â€“ {{ substr($officeSettings->jam_pulang ?? '16:00', 0, 5) }} WITA</span>
                    </div>
                </div>
            </div>

            <!-- Kanan: Box Portal Administrator / Kepala Bidang -->
            <div
                class="lg:col-span-6 bg-white/10 backdrop-blur-xs rounded-sip-16 p-6 sm:p-7 border border-white/15 flex flex-col justify-center items-center text-center">
                <h3 class="font-display text-lg sm:text-xl font-bold text-white tracking-tight">
                    {{ (auth()->user() && auth()->user()->isKabid()) ? 'Portal Kepala Bidang' : 'Portal Administrator' }}
                </h3>
                <p class="text-xs sm:text-sm text-slate-200 mt-2 leading-relaxed max-w-md">
                    {{ (auth()->user() && auth()->user()->isKabid()) ? 'Monitoring absensi, persetujuan perizinan, dan verifikasi kegiatan staf Bidang ' . auth()->user()->bidang . '.' : 'Kelola absensi, perizinan, dan laporan kegiatan seluruh pegawai DISPERDAGIN secara terpusat.' }}
                </p>
            </div>
        </div>
    </div>

    <!-- 4 KARTU METRIK STATISTIK -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5 font-display">

        <!-- Kartu 1: TOTAL PEGAWAI -->
        <div
            class="bg-sip-surface p-5 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md flex flex-col justify-between h-full hover:shadow-sip-lg transition-shadow duration-300">
            <div class="flex items-center justify-between mb-4">
                <span class="text-[11px] font-bold text-sip-muted uppercase tracking-wider">TOTAL PEGAWAI</span>
                <div class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-full bg-sip-primary-soft text-sip-primary flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                </div>
            </div>
            <div class="mt-1">
                <div class="text-4xl font-extrabold text-sip-ink tracking-tight">{{ $totalPegawai ?? 0 }}</div>
                <p class="text-[11px] font-medium text-sip-muted mt-1">{{ !empty($kabidBidang) ? 'Pegawai aktif Bidang ' . $kabidBidang : 'Pegawai terdaftar aktif' }}</p>
            </div>
        </div>

        <!-- Kartu 2: HADIR HARI INI -->
        <div
            class="bg-sip-surface p-5 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md flex flex-col justify-between h-full hover:shadow-sip-lg transition-shadow duration-300">
            <div class="flex items-center justify-between mb-4">
                <span class="text-[11px] font-bold text-sip-muted uppercase tracking-wider">HADIR HARI INI</span>
                <div class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-full bg-sip-success-soft text-sip-success-text flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                </div>
            </div>
            <div class="mt-1">
                <div class="text-4xl font-extrabold text-sip-ink tracking-tight">{{ $hadirHariIni ?? 0 }}</div>
                <p class="text-[11px] font-medium text-sip-muted mt-1">Absensi masuk terverifikasi</p>
            </div>
        </div>

        <!-- Kartu 3: IZIN / SAKIT / CUTI -->
        <div
            class="bg-sip-surface p-5 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md flex flex-col justify-between h-full hover:shadow-sip-lg transition-shadow duration-300">
            <div class="flex items-center justify-between mb-4">
                <span class="text-[11px] font-bold text-sip-muted uppercase tracking-wider">IZIN / SAKIT / CUTI</span>
                <div class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-full bg-sip-warning-soft text-sip-warning-text flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                </div>
            </div>
            <div class="mt-1">
                <div class="text-4xl font-extrabold text-sip-ink tracking-tight">{{ $izinSakitCuti ?? 0 }}</div>
                <p class="text-[11px] font-medium text-sip-muted mt-1">Disetujui tidak masuk kerja</p>
            </div>
        </div>

        <!-- Kartu 4: DINAS LUAR -->
        <div
            class="bg-sip-surface p-5 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md flex flex-col justify-between h-full hover:shadow-sip-lg transition-shadow duration-300">
            <div class="flex items-center justify-between mb-4">
                <span class="text-[11px] font-bold text-sip-muted uppercase tracking-wider">DINAS LUAR</span>
                <div class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-full bg-sip-accent-soft text-sky-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                </div>
            </div>
            <div class="mt-1">
                <div class="text-4xl font-extrabold text-sip-ink tracking-tight">{{ $dinasLuar ?? 0 }}</div>
                <p class="text-[11px] font-medium text-sip-muted mt-1">Pegawai bertugas di luar kantor</p>
            </div>
        </div>

    </div>

    <!-- DUA PANEL KONTEN UTAMA: KEHADIRAN PEGAWAI HARI INI & MENUNGGU PERSETUJUAN -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Panel Kiri: Kehadiran Pegawai Hari Ini (Live) (8 Cols) -->
        <div class="lg:col-span-8 bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md p-4 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-sip-subtle">
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-sip-ink">Kehadiran Pegawai Hari Ini (Live)</h3>
                    <p id="tabelKehadiranDate" class="text-xs text-sip-secondary font-medium mt-0.5">
                        {{ \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('dddd, D MMMM Y') }}
                    </p>
                </div>
                <a href="{{ url('admin/monitoring-absensi') }}"
                    class="self-start sm:self-center shrink-0 inline-flex items-center px-3 py-1.5 sm:px-2.5 sm:py-1 rounded-sip-8 bg-sip-container/90 sm:bg-transparent hover:bg-sip-primary-soft text-xs font-semibold text-sip-primary hover:text-sip-primary-hover transition cursor-pointer whitespace-nowrap">
                    Lihat Rekap Lengkap
                </a>
            </div>

            <div class="hidden md:block overflow-x-auto mt-4">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead>
                        <tr class="text-sip-muted font-medium text-xs border-b border-sip-subtle">
                            <th class="py-3 px-3 font-medium">Nama</th>
                            <th class="py-3 px-3 font-medium">Bidang</th>
                            <th class="py-3 px-3 font-medium">Datang</th>
                            <th class="py-3 px-3 font-medium">Pulang</th>
                            <th class="py-3 px-3 font-medium text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sip-secondary">
                        @forelse($kehadiranHariIni ?? [] as $k)
                        <tr class="hover:bg-sip-container/60 transition">
                            <td class="py-3.5 px-3 font-bold text-sip-ink">{{ $k->pegawai->nama ?? $k->employee->name ?? '-' }}</td>
                            <td class="py-3.5 px-3 text-sip-secondary">{{ $k->pegawai->bidang ?? $k->employee->department ?? '-' }}</td>
                            <td class="py-3.5 px-3 text-sip-secondary tabular-nums text-xs">{{ $k->jam_masuk ? \Carbon\Carbon::parse($k->jam_masuk)->format('H:i') : ($k->arrival_time ? \Carbon\Carbon::parse($k->arrival_time)->format('H:i') : '-') }}</td>
                            <td class="py-3.5 px-3 text-sip-secondary tabular-nums text-xs">{{ $k->jam_pulang ? \Carbon\Carbon::parse($k->jam_pulang)->format('H:i') : ($k->checkout_time ? \Carbon\Carbon::parse($k->checkout_time)->format('H:i') : '-') }}</td>
                            <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold whitespace-nowrap border {{ ($k->status_masuk ?? $k->arrival_status ?? '') === 'Tepat Waktu' ? 'border-sip-success-border bg-sip-success-soft text-sip-success-text' : 'border-sip-warning-border bg-sip-warning-soft text-sip-warning-text' }}">
                                    {{ $k->status_masuk ?? $k->arrival_status ?? $k->status ?? 'Hadir' }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-sip-muted">
                                <div class="flex flex-col items-center justify-center space-y-1.5">
                                    <svg class="w-5 h-5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <p class="text-xs font-medium text-sip-secondary">Belum ada aktivitas presensi hari ini.</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Tampilan Kartu Mobile Kehadiran Hari Ini (< md) -->
            <div class="md:hidden divide-y divide-slate-100 mt-4">
                @forelse($kehadiranHariIni ?? [] as $k)
                <div class="py-3 space-y-1.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-sip-ink text-xs truncate">{{ $k->pegawai->nama ?? $k->employee->name ?? '-' }}</p>
                            <p class="text-[11px] text-sip-muted truncate">{{ $k->pegawai->bidang ?? $k->employee->department ?? '-' }}</p>
                        </div>
                        <span class="shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ ($k->status_masuk ?? $k->arrival_status ?? '') === 'Tepat Waktu' ? 'border-sip-success-border bg-sip-success-soft text-sip-success-text' : 'border-sip-warning-border bg-sip-warning-soft text-sip-warning-text' }}">
                            {{ $k->status_masuk ?? $k->arrival_status ?? $k->status ?? 'Hadir' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-sip-secondary tabular-nums bg-sip-container px-2.5 py-1.5 rounded-sip-8">
                        <span>Datang: <strong class="text-sip-ink">{{ $k->jam_masuk ? \Carbon\Carbon::parse($k->jam_masuk)->format('H:i') : ($k->arrival_time ? \Carbon\Carbon::parse($k->arrival_time)->format('H:i') : '-') }}</strong></span>
                        <span>Pulang: <strong class="text-sip-ink">{{ $k->jam_pulang ? \Carbon\Carbon::parse($k->jam_pulang)->format('H:i') : ($k->checkout_time ? \Carbon\Carbon::parse($k->checkout_time)->format('H:i') : '-') }}</strong></span>
                    </div>
                </div>
                @empty
                <div class="py-8 text-center text-sip-muted">
                    <p class="text-xs font-medium text-sip-secondary">Belum ada aktivitas presensi hari ini.</p>
                </div>
                @endforelse
            </div>
        </div>

        <!-- Panel Kanan: Menunggu Persetujuan (4 Cols) -->
        <div class="lg:col-span-4 bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md p-6">
            <div class="pb-4 border-b border-sip-subtle flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-sip-ink">Menunggu Persetujuan</h3>
                    <p class="text-xs text-sip-muted mt-0.5">{{ $pendingPengajuanCount ?? count($pendingPengajuan ?? []) }} pengajuan izin/cuti</p>
                </div>
                <a href="{{ url('admin/persetujuan-izin-cuti') }}" class="text-xs font-semibold text-sip-primary hover:text-sip-primary-hover">Lihat Semua</a>
            </div>

            <div class="mt-4 space-y-3">
                @forelse($pendingPengajuan ?? [] as $pp)
                @php
                    $ppJenis = $pp->jenis ?? $pp->type ?? '';
                    $ppBadgeClass = match($ppJenis) {
                        'Sakit'      => 'bg-sip-info-soft text-sip-info-text border-sip-info-border',
                        'Izin'       => 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border',
                        'Cuti'       => 'bg-sip-success-soft text-sip-success-text border-sip-success-border',
                        'Dinas Luar' => 'bg-sip-primary-soft text-sip-primary-hover border-sip-primary-border',
                        default      => 'bg-sip-container-secondary text-sip-secondary border-sip-subtle',
                    };
                @endphp
                <div class="border border-sip-subtle rounded-sip-16 p-4 bg-sip-surface shadow-sip-sm hover:shadow-sip-md transition text-center space-y-2">
                    <div class="flex items-center justify-center space-x-2">
                        <h4 class="text-sm font-bold text-sip-ink">{{ $pp->pegawai->nama ?? $pp->employee->name ?? '-' }}</h4>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $ppBadgeClass }}">
                            {{ $ppJenis }}
                        </span>
                    </div>
                    <p class="text-xs text-sip-muted font-medium">{{ $pp->tanggal_mulai ? \Carbon\Carbon::parse($pp->tanggal_mulai)->locale('id')->isoFormat('D MMM Y') : '-' }}</p>
                    <p class="text-xs text-sip-secondary leading-relaxed px-2 truncate">
                        {{ $pp->alasan ?? $pp->reason }}
                    </p>
                    <div class="pt-1 flex justify-center">
                        <a href="{{ url('admin/persetujuan-izin-cuti') }}"
                            class="px-4 py-1.5 rounded-sip-12 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white text-xs font-bold transition shadow-sip-sm cursor-pointer">
                            Review
                        </a>
                    </div>
                </div>
                @empty
                <div class="py-10 px-4 text-center">
                    <div class="flex flex-col items-center justify-center">
                        <!-- Icon Centang Hijau Bersih, Indah & Proporsional (Kecil) -->
                        <div class="w-12 h-12 rounded-full bg-sip-success-soft border border-sip-success-border flex items-center justify-center text-sip-success-text shadow-sip-sm mb-3" style="width: 48px; height: 48px; min-width: 48px; min-height: 48px;">
                            <svg class="w-6 h-6 text-emerald-600" width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5" style="width: 24px; height: 24px;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <h4 class="text-xs font-bold text-sip-ink">Semua pengajuan telah ditinjau.</h4>
                        <p class="text-[11px] text-sip-muted mt-1">Tidak ada permohonan tertunda.</p>
                    </div>
                </div>
                @endforelse
            </div>
        </div>

    </div>
</div>
@endsection
