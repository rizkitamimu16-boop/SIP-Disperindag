@extends('layouts.pegawai')

@section('title', 'Riwayat Kehadiran - Panel Pegawai')

@section('header_title', 'Riwayat Absensi')
@section('header_subtitle', 'Catatan kehadiran harian dan log waktu presensi')

@section('content')
<!-- Header & Filter -->
<div
    class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle p-4 sm:p-5 shadow-sip-md flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h2 class="font-display text-lg font-bold text-sip-ink">Riwayat Kehadiran Lengkap</h2>
        <p class="text-xs text-sip-muted mt-0.5">Daftar rekap log absensi datang, pulang, dan jam kerja
            efektif</p>
    </div>
    <form id="pegawaiAbsensiFilterForm" action="{{ route('pegawai.riwayat-absensi') }}" method="GET" class="flex flex-wrap items-center sm:justify-end gap-2 w-full lg:w-auto">
        <input type="hidden" name="sort" id="pegawaiAbsensiSort" value="{{ request('sort', 'tanggal') }}">
        <input type="hidden" name="dir" id="pegawaiAbsensiDir" value="{{ request('dir', 'desc') }}">
        <input type="month" name="month" value="{{ request('month', \Carbon\Carbon::now('Asia/Makassar')->format('Y-m')) }}" onchange="this.form.submit()"
            class="w-full sm:w-auto text-xs font-semibold bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
        <select name="status" onchange="this.form.submit()"
            class="w-full sm:w-auto text-xs font-semibold bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2 text-sip-secondary focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
            <option value="semua">Semua Status</option>
            <option value="hadir" {{ request('status') == 'hadir' ? 'selected' : '' }}>Hadir / WFH / Terlambat</option>
            <option value="terlambat" {{ request('status') == 'terlambat' ? 'selected' : '' }}>Terlambat</option>
            <option value="wfh" {{ request('status') == 'wfh' ? 'selected' : '' }}>WFH (Historis)</option>
            <option value="alpha" {{ request('status') == 'alpha' ? 'selected' : '' }}>Alpha</option>
            <option value="izin" {{ request('status') == 'izin' ? 'selected' : '' }}>Izin</option>
            <option value="cuti" {{ request('status') == 'cuti' ? 'selected' : '' }}>Cuti</option>
            <option value="sakit" {{ request('status') == 'sakit' ? 'selected' : '' }}>Sakit</option>
            <option value="dinas_luar" {{ request('status') == 'dinas_luar' ? 'selected' : '' }}>Dinas Luar</option>
        </select>
        <select name="per_page" onchange="this.form.submit()"
            class="w-full sm:w-auto text-xs font-semibold bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2 text-sip-secondary focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
            <option value="10" {{ request('per_page', '25') == '10' ? 'selected' : '' }}>10 entri</option>
            <option value="25" {{ request('per_page', '25') == '25' ? 'selected' : '' }}>25 entri</option>
            <option value="50" {{ request('per_page', '25') == '50' ? 'selected' : '' }}>50 entri</option>
            <option value="all" {{ request('per_page', '25') == 'all' ? 'selected' : '' }}>Semua</option>
        </select>
        @php
            $pegAbsExportParams = array_merge(request()->query(), [
                'per_page' => request('per_page', '25'),
                'page'     => method_exists($attendances ?? null, 'currentPage') ? $attendances->currentPage() : 1,
                'sort'     => request('sort', 'tanggal'),
                'dir'      => request('dir', 'desc'),
            ]);
        @endphp
        <a href="{{ route('pegawai.riwayat-absensi.export', $pegAbsExportParams) }}"
            class="w-full sm:w-auto shrink-0 text-xs font-semibold bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white px-4 py-2 rounded-sip-12 shadow-sip-sm transition cursor-pointer flex items-center justify-center space-x-1.5">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            <span>Unduh PDF</span>
        </a>
    </form>
</div>

<!-- Tabel Riwayat Presensi -->
<div class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md overflow-hidden">
    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs text-sip-secondary">
            <thead class="bg-sip-container text-sip-secondary font-bold border-b border-sip-subtle">
                @php
                    $sPegAbs = request('sort', 'tanggal');
                    $dPegAbs = strtolower(request('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
                @endphp
                <tr>
                    <th class="p-3.5"><button type="button" onclick="setPegawaiAbsensiSort('tanggal')" class="font-bold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Tanggal @if($sPegAbs === 'tanggal')<span>{{ $dPegAbs === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                    <th class="p-3.5"><button type="button" onclick="setPegawaiAbsensiSort('jam_masuk')" class="font-bold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Jam Masuk @if($sPegAbs === 'jam_masuk')<span>{{ $dPegAbs === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                    <th class="p-3.5">Jarak Masuk</th>
                    <th class="p-3.5"><button type="button" onclick="setPegawaiAbsensiSort('jam_pulang')" class="font-bold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Jam Pulang @if($sPegAbs === 'jam_pulang')<span>{{ $dPegAbs === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                    <th class="p-3.5">Jarak Pulang</th>
                    <th class="p-3.5">Durasi Kerja</th>
                    <th class="p-3.5"><button type="button" onclick="setPegawaiAbsensiSort('status')" class="font-bold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Status @if($sPegAbs === 'status')<span>{{ $dPegAbs === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                    <th class="p-3.5 text-center">Foto</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($attendances ?? [] as $att)
                    <tr class="hover:bg-sip-container/60 transition {{ strtolower($att->status ?? '') == 'dinas luar' ? 'bg-sip-primary-soft/25' : '' }}">
                        <td class="p-3.5 font-bold text-sip-ink">
                            {{ \Carbon\Carbon::parse($att->tanggal ?? now())->locale('id')->isoFormat('DD MMM Y (ddd)') }}
                            <div class="mt-0.5">
                                @if(($att->shift ?? '') === 'Pagi')
                                    <span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-semibold rounded-sip-8 bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">Shift Pagi</span>
                                @elseif(($att->shift ?? '') === 'Siang')
                                    <span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-semibold rounded-sip-8 bg-sip-accent-soft text-sky-700 border border-sky-200">Shift Siang</span>
                                @elseif(($att->shift ?? '') === 'Full Day')
                                    <span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-semibold rounded-sip-8 bg-sip-primary-soft text-sip-primary-hover border border-sip-primary-border">Full Day</span>
                                @elseif(($att->shift ?? '') === 'Jumat')
                                    <span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-semibold rounded-sip-8 bg-sip-success-soft text-sip-success-text border border-sip-success-border">Shift Jumat</span>
                                @endif
                            </div>
                        </td>
                        <td class="p-3.5 {{ strtolower($att->status ?? '') == 'terlambat' ? 'text-sip-warning-text' : (strtolower($att->status ?? '') == 'dinas luar' ? 'text-sip-primary-hover' : 'text-sip-success-text') }} font-semibold">
                            @if(strtolower($att->status ?? '') == 'dinas luar')
                                Surat Tugas
                            @else
                                {{ !empty($att->jam_masuk) ? \Carbon\Carbon::parse($att->jam_masuk)->format('H:i') . ' WITA' : '-' }}
                            @endif
                        </td>
                        <td class="p-3.5 text-sip-secondary">
                            {{ !empty($att->jarak_masuk) ? round($att->jarak_masuk) . ' meter' : '-' }}
                        </td>
                        <td class="p-3.5 {{ strtolower($att->status ?? '') == 'dinas luar' ? 'text-sip-primary-hover font-semibold' : 'text-sip-success-text font-semibold' }}">
                            @php
                                $attShift = $att->shift ?? 'Full Day';
                                if ($attShift === 'Pagi') {
                                    $batasAkhirPulangStr = $officeSettings->batas_akhir_pulang_pagi ?? '15:00:00';
                                } elseif ($attShift === 'Siang') {
                                    $batasAkhirPulangStr = $officeSettings->batas_akhir_pulang_siang ?? $officeSettings->batas_akhir_pulang ?? '18:00:00';
                                } elseif ($attShift === 'Jumat') {
                                    $batasAkhirPulangStr = $officeSettings->batas_akhir_pulang_jumat ?? null;
                                } else {
                                    $batasAkhirPulangStr = $officeSettings->batas_akhir_pulang ?? '18:00:00';
                                }
                                $curTimeStr = \Carbon\Carbon::now('Asia/Makassar')->format('H:i:s');
                                $todayStr = \Carbon\Carbon::today('Asia/Makassar')->toDateString();
                                $attDateStr = is_object($att->tanggal ?? null) ? $att->tanggal->format('Y-m-d') : substr((string)($att->tanggal ?? ''), 0, 10);
                                $isLewatBatasPulang = ($attDateStr < $todayStr) || ($attDateStr === $todayStr && !empty($batasAkhirPulangStr) && $curTimeStr > $batasAkhirPulangStr);
                                $isTidakAbsenPulang = !in_array(strtolower($att->status ?? ''), ['dinas luar', 'izin', 'cuti', 'sakit']) && !empty($att->jam_masuk) && empty($att->jam_pulang) && $isLewatBatasPulang;
                            @endphp
                            @if(strtolower($att->status ?? '') == 'dinas luar')
                                Surat Tugas
                            @elseif(!empty($att->jam_pulang))
                                {{ \Carbon\Carbon::parse($att->jam_pulang)->format('H:i') . ' WITA' }}
                            @elseif($isTidakAbsenPulang)
                                <span class="text-xs font-bold text-amber-600">Tidak Absen Pulang</span>
                            @else
                                <span class="text-sip-muted font-normal">Belum Pulang</span>
                            @endif
                        </td>
                        <td class="p-3.5 text-sip-secondary">
                            {{ !empty($att->jarak_pulang) ? round($att->jarak_pulang) . ' meter' : '-' }}
                        </td>
                        <td class="p-3.5 font-bold text-sip-ink">
                            @if(strtolower($att->status ?? '') == 'dinas luar')
                                Dinas Luar (SPT)
                            @elseif(!empty($att->jam_masuk) && !empty($att->jam_pulang))
                                {{ \Carbon\Carbon::parse($att->jam_masuk)->diff(\Carbon\Carbon::parse($att->jam_pulang))->format('%Hj %Im') }}
                            @elseif(!empty($att->jam_masuk) && empty($att->jam_pulang))
                                <span class="text-sip-muted font-normal">Berlangsung</span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="p-3.5 whitespace-nowrap">
                            @if(strtolower($att->status ?? '') == 'hadir')
                                @if(($att->jenis_kehadiran ?? '') === 'Mengaji Jumat')
                                    <span class="inline-block whitespace-nowrap px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-success-soft text-sip-success-text border border-sip-success-border">Hadir Mengaji Jumat</span>
                                @else
                                    <span class="inline-block whitespace-nowrap px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-success-soft text-sip-success-text border border-sip-success-border">Hadir Tepat Waktu</span>
                                @endif
                            @elseif(strtolower($att->status ?? '') == 'wfh')
                                <span class="inline-block whitespace-nowrap px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-accent-soft text-sky-700 border border-sky-200">WFH Jumat</span>
                            @elseif(strtolower($att->status ?? '') == 'terlambat')
                                <span class="inline-block whitespace-nowrap px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">Terlambat</span>
                            @elseif(strtolower($att->status ?? '') == 'dinas luar')
                                @if(str_contains($att->keterangan ?? '', 'Menunggu Review'))
                                    <span class="inline-block whitespace-nowrap px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">Dinas Luar (Review)</span>
                                @else
                                    <span class="inline-block whitespace-nowrap px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-primary-soft text-sip-primary-hover border border-sip-primary-border">Dinas Luar</span>
                                @endif
                            @elseif(strtolower($att->status ?? '') == 'sakit')
                                <span class="inline-block whitespace-nowrap px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-info-soft text-sip-info-text border border-sip-info-border">Sakit</span>
                            @elseif(strtolower($att->status ?? '') == 'izin')
                                <span class="inline-block whitespace-nowrap px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">{{ ucfirst($att->status) }}</span>
                            @elseif(strtolower($att->status ?? '') == 'cuti')
                                <span class="inline-block whitespace-nowrap px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-success-soft text-sip-success-text border border-sip-success-border">{{ ucfirst($att->status) }}</span>
                            @else
                                <span class="inline-block whitespace-nowrap px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-danger-soft text-sip-danger-text border border-sip-danger-border">{{ ucfirst($att->status ?? 'Alpha') }}</span>
                            @endif
                        </td>
                        <td class="p-3.5 text-center">
                            @if(!empty($att->foto_masuk_url) || !empty($att->foto_pulang_url))
                                <div class="flex flex-col space-y-1 items-center">
                                    @if(!empty($att->foto_masuk_url))
                                        <button type="button" onclick="openBuktiFotoModal('{{ $att->jam_masuk ? date('H:i', strtotime($att->jam_masuk)) : '-' }} WITA', '{{ $att->jarak_masuk ?? '-' }}m', '{{ $att->status_masuk ?? '-' }}', '{{ $att->foto_masuk_url }}')" class="text-xs text-sip-secondary hover:text-sip-primary hover:underline font-semibold cursor-pointer transition">Foto Masuk</button>
                                    @endif
                                    @if(!empty($att->foto_pulang_url))
                                        <button type="button" onclick="openBuktiFotoModal('{{ $att->jam_pulang ? date('H:i', strtotime($att->jam_pulang)) : '-' }} WITA', '{{ $att->jarak_pulang ?? '-' }}m', '{{ $att->status_pulang ?? '-' }}', '{{ $att->foto_pulang_url }}')" class="text-xs text-sip-secondary hover:text-sip-primary hover:underline font-semibold cursor-pointer transition">Foto Pulang</button>
                                    @endif
                                </div>
                            @else
                                <span class="text-sip-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="p-12 text-center text-sip-muted">
                            <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                            </svg>
                            <p class="text-xs font-semibold text-sip-ink">Belum ada riwayat kehadiran tercatat</p>
                            <p class="text-[11px] text-sip-muted mt-1">Data presensi akan muncul secara otomatis setelah Anda melakukan absensi.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Tampilan Kartu Mobile Riwayat Presensi (< md) -->
    <div class="md:hidden divide-y divide-slate-100">
        @forelse($attendances ?? [] as $att)
            @php
                $attShift = $att->shift ?? 'Full Day';
                if ($attShift === 'Pagi') {
                    $batasAkhirPulangStr = $officeSettings->batas_akhir_pulang_pagi ?? '15:00:00';
                } elseif ($attShift === 'Siang') {
                    $batasAkhirPulangStr = $officeSettings->batas_akhir_pulang_siang ?? $officeSettings->batas_akhir_pulang ?? '18:00:00';
                } elseif ($attShift === 'Jumat') {
                    $batasAkhirPulangStr = $officeSettings->batas_akhir_pulang_jumat ?? null;
                } else {
                    $batasAkhirPulangStr = $officeSettings->batas_akhir_pulang ?? '18:00:00';
                }
                $curTimeStr = \Carbon\Carbon::now('Asia/Makassar')->format('H:i:s');
                $todayStr = \Carbon\Carbon::today('Asia/Makassar')->toDateString();
                $attDateStr = is_object($att->tanggal ?? null) ? $att->tanggal->format('Y-m-d') : substr((string)($att->tanggal ?? ''), 0, 10);
                $isLewatBatasPulang = ($attDateStr < $todayStr) || ($attDateStr === $todayStr && !empty($batasAkhirPulangStr) && $curTimeStr > $batasAkhirPulangStr);
                $isTidakAbsenPulang = !in_array(strtolower($att->status ?? ''), ['dinas luar', 'izin', 'cuti', 'sakit']) && !empty($att->jam_masuk) && empty($att->jam_pulang) && $isLewatBatasPulang;
            @endphp
            <div class="p-4 space-y-3 {{ strtolower($att->status ?? '') == 'dinas luar' ? 'bg-sip-primary-soft/20' : 'bg-sip-surface' }}">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="font-bold text-sip-ink text-sm">{{ \Carbon\Carbon::parse($att->tanggal ?? now())->locale('id')->isoFormat('DD MMM Y (ddd)') }}</p>
                        @if(!empty($att->shift))
                        <span class="inline-flex items-center px-2 py-0.5 text-[11px] font-semibold rounded-sip-8 bg-sip-container text-sip-secondary border border-sip-subtle mt-1">
                            {{ $att->shift === 'Full Day' ? 'Full Day' : 'Shift ' . $att->shift }}
                        </span>
                        @endif
                    </div>
                    <div class="shrink-0">
                        @if(strtolower($att->status ?? '') == 'hadir')
                            @if(($att->jenis_kehadiran ?? '') === 'Mengaji Jumat')
                                <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-success-soft text-sip-success-text border border-sip-success-border">Hadir Mengaji Jumat</span>
                            @else
                                <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-success-soft text-sip-success-text border border-sip-success-border">Hadir Tepat Waktu</span>
                            @endif
                        @elseif(strtolower($att->status ?? '') == 'wfh')
                            <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-accent-soft text-sky-700 border border-sky-200">WFH Jumat</span>
                        @elseif(strtolower($att->status ?? '') == 'terlambat')
                            <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">Terlambat</span>
                        @elseif(strtolower($att->status ?? '') == 'dinas luar')
                            <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold {{ str_contains($att->keterangan ?? '', 'Menunggu Review') ? 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border' : 'bg-sip-primary-soft text-sip-primary-hover border-sip-primary-border' }} border">
                                {{ str_contains($att->keterangan ?? '', 'Menunggu Review') ? 'Dinas Luar (Review)' : 'Dinas Luar' }}
                            </span>
                        @elseif(strtolower($att->status ?? '') == 'sakit')
                            <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-info-soft text-sip-info-text border border-sip-info-border">Sakit</span>
                        @elseif(strtolower($att->status ?? '') == 'izin')
                            <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">{{ ucfirst($att->status) }}</span>
                        @elseif(strtolower($att->status ?? '') == 'cuti')
                            <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-success-soft text-sip-success-text border border-sip-success-border">{{ ucfirst($att->status) }}</span>
                        @else
                            <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-danger-soft text-sip-danger-text border border-sip-danger-border">{{ ucfirst($att->status ?? 'Alpha') }}</span>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs bg-sip-container/80 p-2.5 rounded-sip-12 border border-sip-subtle">
                    <div>
                        <span class="text-[11px] text-sip-muted block">Jam &amp; Jarak Masuk</span>
                        <span class="font-bold {{ strtolower($att->status ?? '') == 'terlambat' ? 'text-sip-warning-text' : (strtolower($att->status ?? '') == 'dinas luar' ? 'text-sip-primary-hover' : 'text-sip-success-text') }}">
                            {{ strtolower($att->status ?? '') == 'dinas luar' ? 'Surat Tugas' : (!empty($att->jam_masuk) ? \Carbon\Carbon::parse($att->jam_masuk)->format('H:i') . ' WITA' : '-') }}
                        </span>
                        <span class="block text-[11px] text-sip-muted">{{ !empty($att->jarak_masuk) ? round($att->jarak_masuk) . ' meter' : '-' }}</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-sip-muted block">Jam &amp; Jarak Pulang</span>
                        <span class="font-bold {{ strtolower($att->status ?? '') == 'dinas luar' ? 'text-sip-primary-hover' : 'text-sip-success-text' }}">
                            @if(strtolower($att->status ?? '') == 'dinas luar')
                                Surat Tugas
                            @elseif(!empty($att->jam_pulang))
                                {{ \Carbon\Carbon::parse($att->jam_pulang)->format('H:i') . ' WITA' }}
                            @elseif($isTidakAbsenPulang)
                                <span class="text-sip-warning-text">Tidak Absen Pulang</span>
                            @else
                                <span class="text-sip-muted font-normal">Belum Pulang</span>
                            @endif
                        </span>
                        <span class="block text-[11px] text-sip-muted">{{ !empty($att->jarak_pulang) ? round($att->jarak_pulang) . ' meter' : '-' }}</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-sip-secondary font-semibold">
                        Durasi:
                        <strong class="text-sip-ink">
                            @if(strtolower($att->status ?? '') == 'dinas luar')
                                Dinas Luar (SPT)
                            @elseif(!empty($att->jam_masuk) && !empty($att->jam_pulang))
                                {{ \Carbon\Carbon::parse($att->jam_masuk)->diff(\Carbon\Carbon::parse($att->jam_pulang))->format('%Hj %Im') }}
                            @elseif(!empty($att->jam_masuk) && empty($att->jam_pulang))
                                Berlangsung
                            @else
                                -
                            @endif
                        </strong>
                    </span>
                    <div class="flex items-center gap-2">
                        @if(!empty($att->foto_masuk_url))
                            <button type="button" onclick="openBuktiFotoModal('{{ $att->jam_masuk ? date('H:i', strtotime($att->jam_masuk)) : '-' }} WITA', '{{ $att->jarak_masuk ?? '-' }}m', '{{ $att->status_masuk ?? '-' }}', '{{ $att->foto_masuk_url }}')" class="px-2.5 py-1 rounded-sip-8 bg-sip-primary-soft text-sip-primary-hover border border-sip-primary-border text-xs font-semibold cursor-pointer">Foto Masuk</button>
                        @endif
                        @if(!empty($att->foto_pulang_url))
                            <button type="button" onclick="openBuktiFotoModal('{{ $att->jam_pulang ? date('H:i', strtotime($att->jam_pulang)) : '-' }} WITA', '{{ $att->jarak_pulang ?? '-' }}m', '{{ $att->status_pulang ?? '-' }}', '{{ $att->foto_pulang_url }}')" class="px-2.5 py-1 rounded-sip-8 bg-sip-success-soft text-sip-success-text border border-sip-success-border text-xs font-semibold cursor-pointer">Foto Pulang</button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="p-10 text-center text-sip-muted">
                <p class="text-xs font-semibold text-sip-ink">Belum ada riwayat kehadiran tercatat</p>
                <p class="text-[11px] text-sip-muted mt-1">Data presensi akan muncul secara otomatis setelah Anda melakukan absensi.</p>
            </div>
        @endforelse
    </div>

    @if(method_exists($attendances ?? null, 'hasPages') && $attendances->hasPages())
    <div class="p-4 border-t border-sip-subtle bg-sip-container flex flex-col sm:flex-row items-center justify-between gap-3">
        <p class="text-xs text-sip-secondary">Menampilkan {{ $attendances->firstItem() ?? 0 }}–{{ $attendances->lastItem() ?? 0 }} dari {{ $attendances->total() }} riwayat</p>
        <div class="w-full sm:w-auto overflow-x-auto flex justify-center">{{ $attendances->links() }}</div>
    </div>
    @endif
</div>
<script>
    function setPegawaiAbsensiSort(col) {
        const form = document.getElementById('pegawaiAbsensiFilterForm');
        const sortInput = document.getElementById('pegawaiAbsensiSort');
        const dirInput = document.getElementById('pegawaiAbsensiDir');
        if (!form || !sortInput || !dirInput) return;
        if (sortInput.value === col) {
            dirInput.value = dirInput.value === 'asc' ? 'desc' : 'asc';
        } else {
            sortInput.value = col;
            dirInput.value = col === 'tanggal' ? 'desc' : 'asc';
        }
        form.submit();
    }
</script>
@endsection
