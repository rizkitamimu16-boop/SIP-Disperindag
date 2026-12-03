@extends('layouts.pegawai')

@section('title', 'Dashboard - Panel Pegawai')

@section('header_title', 'Selamat pagi, ' . (auth()->user()->name ?? 'Pegawai'))
@section('header_subtitle', 'Ringkasan kehadiran dan performa kerja Anda hari ini')

@section('content')
<!-- HERO BANNER DENGAN LIVE CLOCK & 3 AKSI CEPAT (Opsi A — Deep Royal Navy) -->
<div
    class="bg-sip-sidebar text-white rounded-sip-16 sm:rounded-sip-24 p-6 sm:p-8 shadow-sip-lg relative overflow-hidden mb-6">
    <div
        class="absolute inset-0 bg-[linear-gradient(to_right,rgba(255,255,255,0.03)_1px,transparent_1px),linear-gradient(to_bottom,rgba(255,255,255,0.03)_1px,transparent_1px)] bg-[size:28px_28px] pointer-events-none">
    </div>
    <div class="absolute -top-20 -right-16 w-64 h-64 bg-sip-primary/25 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-24 -left-12 w-56 h-56 bg-sip-accent/15 rounded-full blur-3xl pointer-events-none"></div>

    <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
        <!-- Info Waktu -->
        <div>
            <div
                class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-white/10 text-xs font-semibold text-sip-accent mb-3 border border-white/15">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Waktu Presensi (WITA)</span>
            </div>
            <div class="flex items-baseline space-x-2">
                <div id="liveClock" class="text-3xl sm:text-5xl font-extrabold tracking-tight">07:42:15
                </div>
                <span class="text-sm sm:text-base font-semibold text-sip-accent/90">WITA</span>
            </div>
            <p id="liveDate" class="text-xs sm:text-sm text-slate-200 mt-1">{{ \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('dddd, DD MMMM Y') }}</p>
            @php
                $nowHeaderWita = \Carbon\Carbon::now('Asia/Makassar');
                $isTodayScheduledHero = $todaySchedule['is_scheduled'] ?? true;
                $todayShiftHero = $todaySchedule['shift'] ?? ($employee->shift ?? 'Full Day');
                $heroWindow = \App\Services\JadwalKerjaService::getShiftWindow($officeSettings, $todayShiftHero, false);
                $heroConfigured = $heroWindow['is_configured'] ?? true;
            @endphp
            <p class="text-xs text-slate-300 mt-0.5">
                @if($isTodayScheduledHero)
                    Jadwal Hari Ini: <strong class="text-sip-accent">{{ $todayShiftHero === 'Jumat' ? 'Shift Jumat' : $todayShiftHero }}</strong> &bull;
                    @if($heroConfigured)
                        Masuk: {{ substr($heroWindow['jam_masuk'], 0, 5) }} - {{ substr($heroWindow['batas_terlambat'], 0, 5) }} &bull;
                        Pulang: {{ substr($heroWindow['jam_pulang'], 0, 5) }} - {{ substr($heroWindow['batas_akhir_pulang'], 0, 5) }} WITA
                    @else
                        <span class="text-amber-300 font-semibold">Jam kerja belum dikonfigurasi Administrator</span>
                    @endif
                @else
                    Jadwal Hari Ini: <strong class="text-amber-300">Tidak Dijadwalkan (Libur Jadwal Pegawai)</strong>
                @endif
            </p>
        </div>

        <!-- 3 Tombol Aksi Cepat (Absen Datang, Absen Pulang, Laporan Kegiatan) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-3 w-full lg:w-auto">
            @php
                $hasMasuk = !empty($todayAttendance?->jam_masuk);
                $hasPulang = !empty($todayAttendance?->jam_pulang);
                $nowWita = \Carbon\Carbon::now('Asia/Makassar');
                $isScheduledToday = $todaySchedule['is_scheduled'] ?? true;
                $employeeShift = $todayAttendance?->shift ?? ($todaySchedule['shift'] ?? ($employee->shift ?? 'Full Day'));
                $shiftWindow = \App\Services\JadwalKerjaService::getShiftWindow($officeSettings, $employeeShift, false);
                $isShiftConfigured = $shiftWindow['is_configured'] ?? true;

                if ($isShiftConfigured && !empty($shiftWindow['jam_masuk']) && !empty($shiftWindow['jam_pulang']) && !empty($shiftWindow['batas_akhir_pulang'])) {
                    $jamPulangNormal = \Carbon\Carbon::createFromTimeString($shiftWindow['jam_pulang'], 'Asia/Makassar');
                    $batasAkhirPulang = \Carbon\Carbon::createFromTimeString($shiftWindow['batas_akhir_pulang'], 'Asia/Makassar');
                    $isSudahWaktunyaPulang = $nowWita->gte($jamPulangNormal);
                    $isLewatBatasPulang = $nowWita->gt($batasAkhirPulang);

                    $jamMasukNormal = \Carbon\Carbon::createFromTimeString($shiftWindow['jam_masuk'], 'Asia/Makassar');
                    $jamBukaPresensiDatang = (clone $jamMasukNormal)->subMinutes(30);
                    $isSudahWaktunyaMasuk = $nowWita->gte($jamBukaPresensiDatang);
                    $batasAkhirMasuk = !empty($shiftWindow['batas_akhir_masuk'])
                        ? \Carbon\Carbon::createFromTimeString($shiftWindow['batas_akhir_masuk'], 'Asia/Makassar')
                        : null;
                    $isLewatBatasMasuk = ($employeeShift === 'Full Day') && $batasAkhirMasuk && $nowWita->gt($batasAkhirMasuk);
                } else {
                    $jamPulangNormal = null;
                    $batasAkhirPulang = null;
                    $isSudahWaktunyaPulang = false;
                    $isLewatBatasPulang = false;
                    $jamMasukNormal = null;
                    $jamBukaPresensiDatang = null;
                    $isSudahWaktunyaMasuk = false;
                    $batasAkhirMasuk = null;
                    $isLewatBatasMasuk = false;
                }
            @endphp

            <!-- Aksi 1: Absen Datang (Buka Modal Presensi Datang) -->
            @if(!$isScheduledToday && !$hasMasuk)
                <button type="button" onclick="Swal.fire({title: 'Tidak Dijadwalkan Hari Ini', text: 'Sesuai pengaturan jadwal mingguan Anda, hari ini merupakan hari libur jadwal pegawai.', icon: 'info', confirmButtonColor: '#2962FF', confirmButtonText: 'Mengerti'})"
                    class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-sip-12 bg-white/10 hover:bg-white/15 text-slate-200 font-medium border border-white/15 shadow-sip-sm transition cursor-pointer min-w-[125px]">
                    <svg class="w-5 h-5 mb-1 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span class="text-xs sm:text-sm font-bold text-white">Hari Libur</span>
                    <span class="text-[10px] text-slate-300 mt-0.5">Tidak Dijadwalkan</span>
                </button>
            @elseif($hasMasuk)
                <button type="button" disabled
                    class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-sip-12 bg-emerald-800/50 text-white font-medium border border-emerald-400/40 shadow-sip-sm cursor-default min-w-[125px]">
                    <svg class="w-5 h-5 mb-1 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span class="text-xs sm:text-sm font-bold">Sudah Masuk</span>
                    <span class="text-[10px] text-emerald-200 mt-0.5">Pukul {{ \Carbon\Carbon::parse($todayAttendance->jam_masuk)->format('H:i') }} ({{ $todayAttendance->shift ?? 'Full Day' }})</span>
                </button>
            @elseif(!$isShiftConfigured)
                <button type="button" onclick="Swal.fire({title: 'Jam Shift Belum Dikonfigurasi', text: 'Jam kerja untuk Shift {{ $employeeShift }} belum diisi oleh Administrator di Pengaturan Sistem.', icon: 'warning', confirmButtonColor: '#2962FF', confirmButtonText: 'Mengerti'})"
                    class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-sip-12 bg-white/10 hover:bg-white/15 text-amber-200 font-medium border border-amber-400/40 shadow-sip-sm transition active:scale-98 cursor-pointer min-w-[125px]">
                    <svg class="w-5 h-5 mb-1 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="text-xs sm:text-sm font-bold text-white">Absen Datang</span>
                    <span class="text-[10px] text-amber-300 mt-0.5">Jam Belum Diatur</span>
                </button>
            @elseif(!$isSudahWaktunyaMasuk)
                <button type="button" onclick="Swal.fire({title: 'Belum Waktunya Datang', text: 'Presensi datang kantor baru dibuka pukul {{ $jamBukaPresensiDatang->format('H:i') }} WITA sesuai pengaturan sistem.', icon: 'info', confirmButtonColor: '#2962FF', confirmButtonText: 'Mengerti'})"
                    class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-sip-12 bg-white/10 hover:bg-white/15 text-slate-200 font-medium border border-white/15 shadow-sip-sm transition active:scale-98 cursor-pointer min-w-[125px]">
                    <svg class="w-5 h-5 mb-1 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="text-xs sm:text-sm font-bold text-white">Absen Datang</span>
                    <span class="text-[10px] text-emerald-300 mt-0.5 font-medium">Buka {{ $jamBukaPresensiDatang->format('H:i') }} WITA</span>
                </button>
            @elseif($isLewatBatasMasuk)
                <button type="button" onclick="Swal.fire({title: 'Batas Masuk Berakhir', text: 'Batas waktu presensi datang telah berakhir ({{ $batasAkhirMasuk?->format('H:i') }} WITA). Anda tidak dapat melakukan absen datang.', icon: 'warning', confirmButtonColor: '#2962FF', confirmButtonText: 'Tutup'})"
                    class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-sip-12 bg-red-950/60 hover:bg-red-950/80 text-red-200 font-medium border border-red-500/40 shadow-sip-sm transition active:scale-98 cursor-pointer min-w-[125px]">
                    <svg class="w-5 h-5 mb-1 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="text-xs sm:text-sm font-bold text-white">Absen Datang</span>
                    <span class="text-[10px] text-red-300 mt-0.5">Lewat Batas</span>
                </button>
            @else
                <button type="button" onclick="openPresensiModal('masuk')"
                    class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-sip-12 bg-emerald-500 hover:bg-emerald-600 text-white font-medium shadow-sip-sm transition active:scale-98 cursor-pointer min-w-[125px]">
                    <svg class="w-5 h-5 mb-1 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                    <span class="text-xs sm:text-sm font-bold">Absen Datang</span>
                    <span class="text-[10px] text-emerald-100 mt-0.5">Belum Absen</span>
                </button>
            @endif

            <!-- Aksi 2: Absen Pulang (Buka Modal Presensi Pulang) -->
            @if($hasPulang)
                <button type="button" disabled
                    class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-sip-12 bg-sip-primary/40 text-white font-medium border border-sip-accent/40 shadow-sip-sm cursor-default min-w-[125px]">
                    <svg class="w-5 h-5 mb-1 text-sip-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span class="text-xs sm:text-sm font-bold">Sudah Pulang</span>
                    <span class="text-[10px] text-sky-200 mt-0.5">Pukul {{ \Carbon\Carbon::parse($todayAttendance->jam_pulang)->format('H:i') }} WITA</span>
                </button>
            @elseif(!$isShiftConfigured)
                <button type="button" onclick="Swal.fire({title: 'Jam Shift Belum Dikonfigurasi', text: 'Jam pulang untuk Shift {{ $employeeShift }} belum diisi oleh Administrator di Pengaturan Sistem.', icon: 'warning', confirmButtonColor: '#2962FF', confirmButtonText: 'Tutup'})"
                    class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-sip-12 bg-white/10 hover:bg-white/15 text-white font-medium border border-white/15 shadow-sip-sm transition active:scale-98 cursor-pointer min-w-[125px]">
                    <svg class="w-5 h-5 mb-1 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span class="text-xs sm:text-sm font-bold">Absen Pulang</span>
                    <span class="text-[10px] text-amber-300 mt-0.5">Jam Belum Diatur</span>
                </button>
            @elseif($hasMasuk && !$isSudahWaktunyaPulang)
                <button type="button" onclick="Swal.fire({title: 'Belum Waktunya Pulang', text: 'Absen pulang kantor baru dibuka pukul {{ $jamPulangNormal->format('H:i') }} WITA.', icon: 'info', confirmButtonColor: '#2962FF', confirmButtonText: 'Mengerti'})"
                    class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-sip-12 bg-white/10 hover:bg-white/15 text-slate-200 font-medium border border-white/15 shadow-sip-sm transition active:scale-98 cursor-pointer min-w-[125px]">
                    <svg class="w-5 h-5 mb-1 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span class="text-xs sm:text-sm font-bold text-white">Absen Pulang</span>
                    <span class="text-[10px] text-amber-300 mt-0.5 font-medium">Buka {{ $jamPulangNormal->format('H:i') }} WITA</span>
                </button>
            @elseif($hasMasuk && $isLewatBatasPulang)
                <button type="button" onclick="Swal.fire({title: 'Batas Waktu Berakhir', text: 'Batas waktu absen pulang telah berakhir ({{ $batasAkhirPulang->format('H:i') }} WITA). Anda tidak dapat melakukan absen pulang.', icon: 'warning', confirmButtonColor: '#2962FF', confirmButtonText: 'Tutup'})"
                    class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-sip-12 bg-amber-950/60 hover:bg-amber-950/80 text-amber-200 font-medium border border-amber-500/40 shadow-sip-sm transition active:scale-98 cursor-pointer min-w-[125px]">
                    <svg class="w-5 h-5 mb-1 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="text-xs sm:text-sm font-bold text-white">Absen Pulang</span>
                    <span class="text-[10px] text-amber-300 mt-0.5">Lewat Batas</span>
                </button>
            @elseif($hasMasuk)
                <button type="button" onclick="openPresensiModal('pulang')"
                    class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-sip-12 bg-sip-primary hover:bg-sip-primary-hover text-white font-medium shadow-sip-sm transition active:scale-98 cursor-pointer min-w-[125px]">
                    <svg class="w-5 h-5 mb-1 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span class="text-xs sm:text-sm font-bold">Absen Pulang</span>
                    <span class="text-[10px] text-blue-100 mt-0.5">Buka s/d {{ $batasAkhirPulang->format('H:i') }}</span>
                </button>
            @else
                <button type="button" onclick="Swal.fire({title: 'Perhatian', text: 'Anda belum melakukan absen datang hari ini. Silakan absen datang terlebih dahulu.', icon: 'warning', confirmButtonColor: '#2962FF', confirmButtonText: 'Tutup'})"
                    class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-sip-12 bg-white/10 hover:bg-white/15 text-white font-medium border border-white/15 shadow-sip-sm transition active:scale-98 cursor-pointer min-w-[125px]">
                    <svg class="w-5 h-5 mb-1 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span class="text-xs sm:text-sm font-bold">Absen Pulang</span>
                    <span class="text-[10px] text-slate-300 mt-0.5">Pukul {{ $jamPulangNormal->format('H:i') }}</span>
                </button>
            @endif

            <!-- Aksi 3: Laporan Kegiatan (Buka Modal Lapor Kegiatan) -->
            <button type="button" onclick="openKegiatanModal()"
                class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-sip-12 bg-white/10 hover:bg-white/15 text-white font-medium border border-white/15 shadow-sip-sm transition active:scale-98 cursor-pointer min-w-[125px]">
                <svg class="w-5 h-5 mb-1 text-sip-accent" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span class="text-xs sm:text-sm font-bold">Laporan Kegiatan</span>
                <span class="text-[10px] text-sip-accent/90 mt-0.5">{{ ($hasReportedToday ?? false) ? 'Sudah Lapor' : 'Wajib Harian' }}</span>
            </button>
        </div>
    </div>
</div>

<!-- 2 KARTU STATISTIK UTAMA PEGAWAI (KEHADIRAN & LAPORAN KEGIATAN) -->
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5 mb-6 font-display">
    <!-- Kartu 1: Kehadiran Bulan Ini (dengan Sub Terlambat & Izin) -->
    <div
        class="bg-sip-surface p-5 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md hover:shadow-sip-lg transition flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-sip-muted uppercase tracking-wider">Kehadiran
                    Bulan Ini</span>
                <div
                    class="w-9 h-9 rounded-sip-12 bg-sip-success-soft text-sip-success-text flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="mt-3 flex items-baseline space-x-2">
                <span class="text-3xl font-extrabold text-sip-ink">{{ $attendancePercentage ?? '0%' }}</span>
                @php
                    $deltaText = (string) ($attendanceDelta ?? 'Periode Aktif');
                    $deltaClass = str_starts_with($deltaText, '-')
                        ? 'text-sip-danger-text bg-sip-danger-soft border-sip-danger-border'
                        : (str_starts_with($deltaText, '+')
                            ? 'text-sip-success-text bg-sip-success-soft border-sip-success-border'
                            : 'text-sip-secondary bg-sip-container border-sip-subtle');
                @endphp
                <span class="font-sans text-xs font-semibold px-2 py-0.5 rounded-full border {{ $deltaClass }}">{{ $deltaText }}</span>
            </div>
            <p class="text-xs text-sip-muted mt-1">{{ $totalHadirBulanIni ?? 0 }} hadir dari {{ $totalHariKerjaBulanIni ?? 0 }} hari kerja aktif bulan berjalan</p>
        </div>
        <!-- Sub: Terlambat & Izin -->
        <div class="mt-4 pt-3 border-t border-sip-subtle grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div
                class="flex items-center space-x-2.5 p-2.5 rounded-sip-12 bg-sip-warning-soft/80 border border-sip-warning-border">
                <div class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></div>
                <div class="min-w-0">
                    <span class="font-sans text-[11px] font-semibold text-sip-warning-text">Terlambat</span>
                    <p class="text-xs font-bold text-amber-950">{{ $terlambatCount ?? 0 }} Kali <span
                            class="text-[11px] font-normal text-sip-warning-text">({{ $terlambatMenit ?? 0 }} mnt)</span></p>
                </div>
            </div>
            <div
                class="flex items-center space-x-2.5 p-2.5 rounded-sip-12 bg-sip-info-soft/80 border border-sip-info-border">
                <div class="w-2.5 h-2.5 rounded-full bg-sky-500 shrink-0"></div>
                <div class="min-w-0">
                    <span class="font-sans text-[11px] font-semibold text-sip-info-text">Izin / Sakit</span>
                    <p class="text-xs font-bold text-sky-950">{{ $izinSakitCount ?? 0 }} Hari</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Kartu 2: Laporan Kegiatan -->
    <div
        class="bg-sip-surface p-5 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md hover:shadow-sip-lg transition flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-sip-muted uppercase tracking-wider">Laporan
                    Kegiatan</span>
                <div class="w-9 h-9 rounded-sip-12 bg-sip-primary-soft text-sip-primary flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
            </div>
            <div class="mt-3 flex items-baseline space-x-2">
                <span class="text-3xl font-extrabold text-sip-ink">{{ $totalLaporanKegiatan ?? 0 }} Hari</span>
                <span
                    class="font-sans text-xs font-semibold text-sip-primary-hover bg-sip-primary-soft px-2 py-0.5 rounded-full border border-sip-primary-border">{{ $persenLaporan ?? '0%' }}
                    Lengkap</span>
            </div>
            <p class="text-xs text-sip-muted mt-1">Seluruh laporan tugas &amp; kegiatan harian
                terverifikasi pimpinan</p>
        </div>
        <!-- Sub: Status Harian & Verifikasi -->
        <div class="mt-4 pt-3 border-t border-sip-subtle grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div
                class="flex items-center space-x-2.5 p-2.5 rounded-sip-12 bg-sip-success-soft/80 border border-sip-success-border">
                <div class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></div>
                <div class="min-w-0">
                    <span class="font-sans text-[11px] font-semibold text-sip-success-text">Hari Ini</span>
                    <p class="font-sans text-xs font-bold text-emerald-950">{{ ($hasReportedToday ?? false) ? 'Sudah Lapor' : 'Belum Lapor' }}</p>
                </div>
            </div>
            <div
                class="flex items-center space-x-2.5 p-2.5 rounded-sip-12 bg-sip-container border border-sip-subtle">
                <div class="w-2.5 h-2.5 rounded-full bg-slate-400 shrink-0"></div>
                <div class="min-w-0">
                    <span class="font-sans text-[11px] font-semibold text-sip-secondary">Verifikasi</span>
                    <p class="text-xs font-bold text-sip-ink">{{ $laporanTerverifikasiCount ?? 0 }} Disetujui</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- RINGKASAN SKOR IKP BULAN BERJALAN -->
<div class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md p-4 sm:p-5 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 font-display">
    <div class="flex items-center space-x-3.5">
        <div class="w-11 h-11 rounded-sip-12 bg-sip-primary-soft text-sip-primary border border-sip-primary-border flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
        </div>
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold text-sip-ink">Indeks Kinerja Pegawai (IKP) Bulan Ini</span>
                <span class="font-sans px-2 py-0.5 rounded-full text-[11px] font-bold border {{ ($ikpScore ?? 0) >= 80 ? 'bg-sip-success-soft text-sip-success-text border-sip-success-border' : 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border' }}">
                    {{ $ikpScoreText ?? 'Belum Tersedia' }}
                </span>
            </div>
            <p class="text-[11px] text-sip-muted mt-0.5">
                Kehadiran: <strong>{{ number_format($chartRadarData[0] ?? 0, 1) }}</strong> &bull;
                Produktivitas: <strong>{{ number_format($chartRadarData[1] ?? 0, 1) }}</strong> &bull;
                Kualitas: <strong>{{ number_format($chartRadarData[2] ?? 0, 1) }}</strong>
            </p>
        </div>
    </div>
    <div class="flex items-center justify-between sm:justify-end gap-4">
        <div class="text-left sm:text-right">
            <span class="text-2xl font-extrabold text-sip-primary">{{ number_format($ikpScore ?? 0, 1) }}</span>
            <span class="text-xs font-semibold text-sip-muted">/ 100</span>
        </div>
        <a href="{{ route('pegawai.kinerja') }}" class="px-3.5 py-2 rounded-sip-12 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary hover:text-sip-ink border border-sip-subtle text-xs font-bold transition whitespace-nowrap">
            Rincian IKP
        </a>
    </div>
</div>

<!-- DUA PANEL KONTEN UTAMA: RIWAYAT TERBARU (KIRI) & PENGAJUAN DINAS LUAR (KANAN) -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Panel Kiri: Riwayat Absensi Terbaru (2 Kolom Lebar) -->
    <div class="lg:col-span-2 bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md p-4 sm:p-6 overflow-hidden">
        <div class="flex items-center justify-between pb-4 border-b border-sip-subtle">
            <div>
                <h3 class="text-base font-bold text-sip-ink">Riwayat Absensi Terbaru</h3>
                <p class="text-xs text-sip-muted mt-0.5">Catatan kehadiran 5 hari kerja terakhir</p>
            </div>
            <a href="{{ url('pegawai/absensi') }}"
                class="text-xs font-semibold text-sip-primary hover:text-sip-primary-hover transition cursor-pointer">
                Lihat Semua
            </a>
        </div>

        <div class="mt-4 divide-y divide-slate-100">
            @forelse($recentAttendances ?? [] as $att)
                <div class="py-3 flex items-center justify-between gap-2 sm:gap-3">
                    <div class="flex items-center space-x-2.5 sm:space-x-3.5 min-w-0 flex-1">
                        @php
                            $attStatus = $att->status ?? '';
                            $attBoxStyle = match(true) {
                                in_array($attStatus, ['Hadir', 'Tepat Waktu', 'Cuti']) => 'bg-sip-success-soft text-sip-success-text',
                                in_array($attStatus, ['Terlambat', 'Izin'])            => 'bg-sip-warning-soft text-sip-warning-text',
                                $attStatus === 'Dinas Luar'                            => 'bg-sip-primary-soft text-sip-primary-hover',
                                $attStatus === 'Sakit'                                 => 'bg-sip-info-soft text-sip-info-text',
                                default                                                => 'bg-sip-container-secondary text-sip-secondary',
                            };
                        @endphp
                        <div
                            class="w-9 h-9 sm:w-10 sm:h-10 rounded-sip-12 {{ $attBoxStyle }} flex flex-col items-center justify-center shrink-0">
                            <span class="text-[9px] sm:text-[10px] font-bold uppercase leading-tight">{{ \Carbon\Carbon::parse($att->tanggal ?? now())->locale('id')->isoFormat('ddd') }}</span>
                            <span class="text-xs sm:text-sm font-extrabold leading-tight">{{ \Carbon\Carbon::parse($att->tanggal ?? now())->format('d') }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs sm:text-sm font-bold text-sip-ink truncate">{{ \Carbon\Carbon::parse($att->tanggal ?? now())->locale('id')->isoFormat('dddd, DD MMMM Y') }}</p>
                            <p class="text-[10px] sm:text-[11px] text-sip-muted truncate">
                                @if(in_array(($att->status ?? ''), ['Dinas Luar', 'Izin', 'Cuti', 'Sakit']))
                                    Keterangan: {{ $att->status }}
                                @else
                                    Masuk: {{ !empty($att->jam_masuk) ? \Carbon\Carbon::parse($att->jam_masuk)->format('H:i') . ' WITA' : '-' }}
                                    @if(!empty($att->jam_pulang))
                                        • Keluar: {{ \Carbon\Carbon::parse($att->jam_pulang)->format('H:i') . ' WITA' }}
                                    @endif
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        @if(($att->status ?? '') == 'Hadir' || ($att->status ?? '') == 'Tepat Waktu')
                            <span class="inline-flex items-center px-2 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-bold whitespace-nowrap bg-sip-success-soft text-sip-success-text border border-sip-success-border">
                                Tepat Waktu
                            </span>
                        @elseif(($att->status ?? '') == 'Terlambat')
                            <span class="inline-flex items-center px-2 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-bold whitespace-nowrap bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">
                                Terlambat
                            </span>
                        @elseif(($att->status ?? '') == 'Dinas Luar')
                            @if(str_contains($att->keterangan ?? '', 'Menunggu Review'))
                                <span class="inline-flex items-center px-2 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-bold whitespace-nowrap bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">
                                    Dinas Luar (Review)
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-bold whitespace-nowrap bg-sip-primary-soft text-sip-primary-hover border border-sip-primary-border">
                                    Dinas Luar
                                </span>
                            @endif
                        @elseif(($att->status ?? '') == 'Sakit')
                            <span class="inline-flex items-center px-2 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-bold whitespace-nowrap bg-sip-info-soft text-sip-info-text border border-sip-info-border">
                                Sakit
                            </span>
                        @elseif(($att->status ?? '') == 'Izin')
                            <span class="inline-flex items-center px-2 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-bold whitespace-nowrap bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">
                                {{ $att->status }}
                            </span>
                        @elseif(($att->status ?? '') == 'Cuti')
                            <span class="inline-flex items-center px-2 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-bold whitespace-nowrap bg-sip-success-soft text-sip-success-text border border-sip-success-border">
                                {{ $att->status }}
                            </span>
                        @else
                            <span class="inline-flex items-center px-2 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-bold whitespace-nowrap bg-sip-container-secondary text-sip-secondary border border-sip-subtle">
                                {{ ucfirst($att->status ?? 'Alpha') }}
                            </span>
                        @endif
                        @php
                            $isDispensasi = in_array(($att->status ?? ''), ['Dinas Luar', 'Izin', 'Cuti', 'Sakit']);
                            $isSudahPulang = !empty($att->jam_pulang);
                            $attShift = $att->shift ?? 'Full Day';
                            if ($attShift === 'Pagi') {
                                $batasAkhirPulangStr = $officeSettings->batas_akhir_pulang_pagi ?? '15:00:00';
                            } elseif ($attShift === 'Siang') {
                                $batasAkhirPulangStr = $officeSettings->batas_akhir_pulang_siang ?? $officeSettings->batas_akhir_pulang ?? '18:00:00';
                            } elseif ($attShift === 'Jumat') {
                                $batasAkhirPulangStr = $officeSettings->batas_akhir_pulang_jumat ?? null;
                            } else {
                                $batasAkhirPulangStr = $officeSettings->batas_akhir_pulang ?? ($pengaturan->batas_akhir_pulang ?? '18:00:00');
                            }
                            $curTimeStr = \Carbon\Carbon::now('Asia/Makassar')->format('H:i:s');
                            $todayStr = \Carbon\Carbon::today('Asia/Makassar')->toDateString();
                            $attDateStr = is_object($att->tanggal ?? null) ? $att->tanggal->format('Y-m-d') : substr((string)($att->tanggal ?? ''), 0, 10);
                            $isLewatBatasPulang = ($attDateStr < $todayStr) || ($attDateStr === $todayStr && !empty($batasAkhirPulangStr) && $curTimeStr > $batasAkhirPulangStr);
                            $isTidakAbsenPulang = !$isDispensasi && !empty($att->jam_masuk) && !$isSudahPulang && $isLewatBatasPulang;
                        @endphp
                        @if($isDispensasi)
                            @if(str_contains($att->keterangan ?? '', 'Menunggu Review'))
                                <p class="text-[10px] sm:text-[11px] text-amber-600 font-semibold mt-0.5 whitespace-nowrap">Menunggu Review</p>
                            @else
                                <p class="text-[10px] sm:text-[11px] text-sip-muted mt-0.5 whitespace-nowrap">Disetujui</p>
                            @endif
                        @elseif($isSudahPulang)
                            <p class="text-[10px] sm:text-[11px] text-sip-muted mt-0.5 whitespace-nowrap">Datang & Pulang</p>
                        @elseif($isTidakAbsenPulang)
                            <p class="text-[10px] sm:text-[11px] text-amber-600 font-bold mt-0.5 whitespace-nowrap">Tidak Absen Pulang</p>
                        @else
                            <p class="text-[10px] sm:text-[11px] text-sip-muted mt-0.5 whitespace-nowrap">Datang</p>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-12 text-center text-sip-muted">
                    <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <p class="text-xs font-medium text-sip-secondary">Belum ada riwayat kehadiran tercatat.</p>
                    <p class="text-[11px] text-sip-muted mt-0.5">Silakan lakukan presensi datang harian Anda.</p>
                </div>
            @endforelse
        </div>
    </div>

    <!-- Panel Kanan: Ajukan Izin, Cuti, & Dinas (Diarahkan ke Nav Pengajuan) -->
    <div
        class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md p-5 sm:p-6 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between pb-4 border-b border-sip-subtle">
                <div>
                    <h3 class="text-base font-bold text-sip-ink">Pengajuan Pegawai</h3>
                    <p class="text-xs text-sip-muted mt-0.5">Ajukan izin sakit, cuti tahunan, atau dinas
                        luar</p>
                </div>

            </div>

            <!-- 3 Kartu Aksi: Ajukan Izin, Cuti, Dinas -->
            <div class="mt-4 space-y-3">
                <!-- 1. Ajukan Izin -->
                <a href="{{ route('pegawai.pengajuan', ['jenis' => 'Izin']) }}"
                    class="group p-3.5 rounded-sip-12 border border-sip-warning-border bg-sip-warning-soft/50 hover:bg-sip-warning-soft hover:shadow-sip-sm transition cursor-pointer flex items-center justify-between gap-2">
                    <div class="flex items-center space-x-3 min-w-0 flex-1">
                        <div
                            class="w-10 h-10 rounded-sip-12 bg-amber-100 text-sip-warning-text flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span
                                    class="text-xs font-bold text-sip-ink group-hover:text-amber-900 transition">Ajukan
                                    Izin</span>
                                <span
                                    class="text-[11px] font-semibold text-sip-warning-text bg-sip-warning-soft border border-sip-warning-border px-2 py-0.5 rounded-full">Sakit
                                    &amp; Izin</span>
                            </div>
                            <p class="text-[11px] text-sip-secondary mt-0.5">Dispensasi izin kerja &amp;
                                surat sakit dokter</p>
                        </div>
                    </div>
                    <span
                        class="shrink-0 text-xs font-bold text-sip-warning-text group-hover:translate-x-1 transition flex items-center">
                        Ajukan
                    </span>
                </a>

                <!-- 2. Ajukan Cuti -->
                <a href="{{ route('pegawai.pengajuan', ['jenis' => 'Cuti']) }}"
                    class="group p-3.5 rounded-sip-12 border border-sip-success-border bg-sip-success-soft/50 hover:bg-sip-success-soft hover:shadow-sip-sm transition cursor-pointer flex items-center justify-between gap-2">
                    <div class="flex items-center space-x-3 min-w-0 flex-1">
                        <div
                            class="w-10 h-10 rounded-sip-12 bg-emerald-100 text-sip-success-text flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span
                                    class="text-xs font-bold text-sip-ink group-hover:text-emerald-900 transition">Ajukan
                                    Cuti</span>
                                <span
                                    class="text-[11px] font-semibold text-sip-success-text bg-emerald-100 px-2 py-0.5 rounded-full">Sisa
                                    {{ $sisaCuti ?? 12 }} Hari</span>
                            </div>
                            <p class="text-[11px] text-sip-secondary mt-0.5">Permohonan resmi cuti tahunan
                                pegawai</p>
                        </div>
                    </div>
                    <span
                        class="shrink-0 text-xs font-bold text-sip-success-text group-hover:translate-x-1 transition flex items-center">
                        Ajukan
                    </span>
                </a>

                <!-- 3. Ajukan Dinas -->
                <a href="{{ route('pegawai.pengajuan', ['jenis' => 'Dinas Luar']) }}"
                    class="group p-3.5 rounded-sip-12 border border-sip-primary-border bg-sip-primary-soft/50 hover:bg-sip-primary-soft hover:shadow-sip-sm transition cursor-pointer flex items-center justify-between gap-2">
                    <div class="flex items-center space-x-3 min-w-0 flex-1">
                        <div
                            class="w-10 h-10 rounded-sip-12 bg-blue-100 text-sip-primary-hover flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span
                                    class="text-xs font-bold text-sip-ink group-hover:text-sip-primary-hover transition">Ajukan
                                    Dinas</span>
                                <span
                                    class="text-[11px] font-semibold text-sip-primary-hover bg-blue-100 px-2 py-0.5 rounded-full">SPT
                                    Luar</span>
                            </div>
                            <p class="text-[11px] text-sip-secondary mt-0.5">Penugasan dinas &amp; workshop
                                luar kantor</p>
                        </div>
                    </div>
                    <span
                        class="shrink-0 text-xs font-bold text-sip-primary group-hover:translate-x-1 transition flex items-center">
                        Ajukan
                    </span>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
