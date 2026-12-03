@extends('layouts.admin')

@section('title', 'Indeks Kinerja - Panel Administrator')

@section('header_title', 'Indeks Kinerja & Kedisiplinan')
@section('header_subtitle', 'Pantau evaluasi kinerja dan ranking pegawai')



@section('content')
<div class="space-y-6">

    <!-- Filter Indeks Kinerja -->
    <div class="bg-sip-surface p-4 sm:p-6 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-sip-ink">Filter Data Kinerja</h3>
                <p class="text-xs text-sip-muted mt-0.5">Terapkan filter pencarian, bidang, dan periode waktu</p>
            </div>
            <div class="flex items-center">
                <!-- Tombol Reset Filter -->
                <a href="{{ route('admin.indeks-kinerja') }}" title="Reset Filter"
                    class="h-10 px-3 bg-sip-container-secondary hover:bg-slate-200 border border-sip-subtle rounded-sip-12 text-xs font-semibold text-sip-secondary hover:text-sip-ink shadow-sip-sm transition flex items-center justify-center space-x-1.5 cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span>Reset</span>
                </a>
            </div>
        </div>

        <form id="filterKinerjaForm" action="{{ route('admin.indeks-kinerja') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mt-4">
            <!-- 1. Search Nama -->
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-sip-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau NIP..." class="w-full h-10 pl-10 pr-4 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary text-sip-ink placeholder:text-sip-muted transition" onchange="document.getElementById('filterKinerjaForm').submit()">
            </div>

            <!-- 2. Dropdown Bidang -->
            @if(auth()->user()->isKabid())
            <input type="hidden" name="bidang" value="{{ auth()->user()->bidang }}">
            <div class="h-10 px-3.5 bg-sip-primary-soft border border-sip-primary-border rounded-sip-12 text-sip-primary-hover text-xs font-bold flex items-center shrink-0">
                Bidang: {{ auth()->user()->bidang }}
            </div>
            @else
            <div class="relative">
                <select name="bidang" class="w-full h-10 px-3.5 pr-8 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary text-sip-secondary transition cursor-pointer appearance-none" onchange="document.getElementById('filterKinerjaForm').submit()">
                    <option value="Semua Bidang" {{ request('bidang') == 'Semua Bidang' ? 'selected' : '' }}>Semua Bidang</option>
                    <option value="Perindustrian" {{ request('bidang') == 'Perindustrian' ? 'selected' : '' }}>Perindustrian</option>
                    <option value="Perdagangan" {{ request('bidang') == 'Perdagangan' ? 'selected' : '' }}>Perdagangan</option>
                    <option value="Sekretariat" {{ request('bidang') == 'Sekretariat' ? 'selected' : '' }}>Sekretariat</option>
                    <option value="Perlindungan Konsumen" {{ request('bidang') == 'Perlindungan Konsumen' ? 'selected' : '' }}>Perlindungan Konsumen</option>
                </select>
                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-sip-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </div>
            </div>
            @endif

            <!-- 3. Tipe Filter: Bulanan / Harian -->
            <div class="relative">
                <select name="mode" id="filterModeSelect" class="w-full h-10 px-3.5 pr-8 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary text-sip-secondary transition cursor-pointer appearance-none" onchange="document.getElementById('filterKinerjaForm').submit()">
                    <option value="bulanan" {{ ($mode ?? 'bulanan') === 'bulanan' ? 'selected' : '' }}>Mode: Rekap Bulanan</option>
                    <option value="harian" {{ ($mode ?? 'bulanan') === 'harian' ? 'selected' : '' }}>Mode: Rekap Harian</option>
                </select>
                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-sip-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </div>
            </div>
            
            <!-- 4. Pilihan Waktu (Tanggal / Bulan) -->
            <div class="relative">
                @if(($mode ?? 'bulanan') === 'harian')
                    <input type="date" name="date" value="{{ request('date', $selectedDate) }}" class="w-full h-10 px-3.5 pr-8 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary text-sip-secondary transition cursor-pointer appearance-none" onchange="document.getElementById('filterKinerjaForm').submit()">
                @else
                    <input type="month" name="period" value="{{ request('period', $currentPeriod) }}" class="w-full h-10 px-3.5 pr-8 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary text-sip-secondary transition cursor-pointer appearance-none" onchange="document.getElementById('filterKinerjaForm').submit()">
                @endif
            </div>
        </form>
    </div>

    <!-- 2 GRAFIK CHART.JS -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-4">

        <!-- Chart 1: Radar 3 Indikator SKPD -->
        <div class="bg-sip-surface p-5 sm:p-6 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-sip-ink">Evaluasi 3 Aspek Kinerja (IKP)</h3>
                    <p class="text-xs text-sip-muted">Bobot Penilaian: Kehadiran {{ floatval($pengaturan->bobot_kehadiran ?? 60) }}%, Produktivitas {{ floatval($pengaturan->bobot_produktivitas ?? 25) }}%, Kualitas {{ floatval($pengaturan->bobot_kualitas ?? 15) }}%</p>
                </div>
            </div>
            <div class="h-64 sm:h-72 w-full relative">
                <canvas id="chartAdminRadarKinerja"></canvas>
            </div>
        </div>

        <!-- Chart 2: Tren Disiplin 6 Bulan Terakhir -->
        <div class="bg-sip-surface p-5 sm:p-6 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-sip-ink">Tren Kinerja Rata-Rata SKPD</h3>
                    <p class="text-xs text-sip-muted">{{ ($mode ?? 'bulanan') === 'harian' ? 'Pergerakan indeks kinerja 7 hari berjalan' : 'Pergerakan indeks kinerja 6 bulan berjalan' }}</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full {{ $trendBadgeClass ?? 'bg-sip-container-secondary text-sip-secondary border border-sip-subtle' }} text-xs font-bold">
                    {{ $trendLabelBadge ?? 'Belum Ada Tren' }}
                </span>
            </div>
            <div class="h-64 sm:h-72 w-full relative">
                <canvas id="chartAdminTrenKinerja"></canvas>
            </div>
        </div>

    </div>

    <!-- Ranking Kinerja Pegawai -->
    <div class="bg-sip-surface p-4 sm:p-6 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
            <div>
                <h2 class="font-display text-lg font-bold text-sip-ink">Ranking Kinerja Pegawai PPPK</h2>
                <p class="text-xs text-sip-muted">Rentang indeks 0–100 berdasarkan akumulasi seluruh
                    parameter kehadiran dan kinerja</p>
            </div>
            <span class="self-start sm:self-center text-xs font-bold px-3 py-1.5 bg-sip-container border border-sip-subtle rounded-sip-12 text-sip-secondary shrink-0">Periode: {{ $periodLabel }}</span>
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-sip-container text-sip-secondary font-semibold border-b border-sip-subtle">
                    <tr>
                        <th class="py-3 px-3 text-center">Rank</th>
                        <th class="py-3 px-3">Pegawai</th>
                        <th class="py-3 px-3 text-center">Indeks Akhir</th>
                        <th class="py-3 px-3 text-center">Skor Kehadiran</th>
                        <th class="py-3 px-3 text-center">Skor Laporan</th>
                        <th class="py-3 px-3">Kategori</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sip-secondary">
                    @forelse($scores ?? [] as $idx => $ps)
                    <tr class="hover:bg-sip-container/70 transition">
                        <td class="py-3.5 px-3 text-center font-bold text-sip-ink">
                            @if($idx === 0) 🥇 1
                            @elseif($idx === 1) 🥈 2
                            @elseif($idx === 2) 🥉 3
                            @else {{ $idx + 1 }}
                            @endif
                        </td>
                        <td class="py-3.5 px-3">
                            <p class="font-bold text-sip-ink">{{ $ps->pegawai->nama ?? '-' }}</p>
                            <span class="text-[11px] text-sip-muted">NIP {{ $ps->pegawai->nip ?? '-' }} • {{ $ps->pegawai->bidang ?? '-' }}</span>
                        </td>
                        <td class="py-3.5 px-3 text-center font-black {{ ($ps->nilai_akhir ?? 0) >= 80 ? 'text-sip-success-text' : (($ps->nilai_akhir ?? 0) >= 70 ? 'text-sip-primary-hover' : 'text-sip-danger-text') }} text-base">
                            {{ number_format($ps->nilai_akhir ?? 0, 1) }}
                        </td>
                        <td class="py-3.5 px-3 text-center">{{ number_format($ps->nilai_kehadiran ?? 0, 1) }}</td>
                        <td class="py-3.5 px-3 text-center font-bold text-sip-secondary">
                            {{ number_format((($ps->nilai_produktivitas ?? 0) + ($ps->nilai_kualitas ?? 0)) / 2, 1) }}
                        </td>
                        <td class="py-3.5 px-3 whitespace-nowrap">
                            <span class="inline-block whitespace-nowrap px-2.5 py-1 rounded-full border {{ ($ps->kategori ?? '') === 'Sangat Baik' ? 'bg-sip-success-soft text-sip-success-text border-sip-success-border' : (($ps->kategori ?? '') === 'Baik' ? 'bg-sip-primary-soft text-sip-primary-hover border-sip-primary-border' : (($ps->kategori ?? '') === 'Cukup' ? 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border' : 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border')) }} text-xs font-bold">
                                {{ $ps->kategori ?? '-' }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-12 px-4 text-center text-sip-muted">
                            <div class="flex flex-col items-center justify-center space-y-2">
                                <div class="w-12 h-12 rounded-sip-16 bg-sip-container-secondary text-sip-muted flex items-center justify-center">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 01-.982-3.82V7.5a3.75 3.75 0 00-7.5 0v4.055c0 1.348-.358 2.628-.982 3.82m12.464 0a7.482 7.482 0 01-1.464 3.05" />
                                    </svg>
                                </div>
                                <p class="text-sm font-bold text-sip-ink">Belum Ada Rekapitulasi IKP Periode Ini</p>
                                <p class="text-xs text-sip-muted">Skor Indeks Kinerja Pegawai dihitung secara bulanan dari Kehadiran, Produktivitas, dan Kualitas.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Tampilan Kartu Mobile Ranking Kinerja (< md) -->
        <div class="md:hidden space-y-3">
            @forelse($scores ?? [] as $idx => $ps)
            <div class="p-4 rounded-sip-16 border border-sip-subtle bg-sip-container/60 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center space-x-2.5 min-w-0">
                        <span class="w-8 h-8 rounded-sip-12 bg-sip-surface border border-sip-subtle text-sip-ink font-bold text-xs flex items-center justify-center shrink-0">
                            @if($idx === 0) 🥇
                            @elseif($idx === 1) 🥈
                            @elseif($idx === 2) 🥉
                            @else #{{ $idx + 1 }}
                            @endif
                        </span>
                        <div class="min-w-0">
                            <p class="font-bold text-sip-ink text-sm truncate">{{ $ps->pegawai->nama ?? '-' }}</p>
                            <p class="text-[11px] text-sip-muted truncate">NIP {{ $ps->pegawai->nip ?? '-' }} • {{ $ps->pegawai->bidang ?? '-' }}</p>
                        </div>
                    </div>
                    <span class="shrink-0 px-2.5 py-0.5 rounded-full border {{ ($ps->kategori ?? '') === 'Sangat Baik' ? 'bg-sip-success-soft text-sip-success-text border-sip-success-border' : (($ps->kategori ?? '') === 'Baik' ? 'bg-sip-primary-soft text-sip-primary-hover border-sip-primary-border' : (($ps->kategori ?? '') === 'Cukup' ? 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border' : 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border')) }} text-[11px] font-bold">
                        {{ $ps->kategori ?? '-' }}
                    </span>
                </div>
                <div class="grid grid-cols-3 gap-2 text-center bg-sip-surface p-2.5 rounded-sip-12 border border-sip-subtle">
                    <div>
                        <span class="text-[11px] text-sip-muted block">Indeks Akhir</span>
                        <span class="font-black text-base {{ ($ps->nilai_akhir ?? 0) >= 80 ? 'text-sip-success-text' : (($ps->nilai_akhir ?? 0) >= 70 ? 'text-sip-primary-hover' : 'text-sip-danger-text') }}">{{ number_format($ps->nilai_akhir ?? 0, 1) }}</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-sip-muted block">Kehadiran</span>
                        <span class="font-bold text-sm text-sip-ink">{{ number_format($ps->nilai_kehadiran ?? 0, 1) }}</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-sip-muted block">Laporan</span>
                        <span class="font-bold text-sm text-sip-secondary">{{ number_format((($ps->nilai_produktivitas ?? 0) + ($ps->nilai_kualitas ?? 0)) / 2, 1) }}</span>
                    </div>
                </div>
            </div>
            @empty
            <div class="py-10 px-4 text-center text-sip-muted border border-dashed border-sip-subtle rounded-sip-16">
                <p class="text-sm font-bold text-sip-ink">Belum Ada Rekapitulasi IKP Periode Ini</p>
                <p class="text-xs text-sip-muted mt-1">Skor Indeks Kinerja Pegawai dihitung secara bulanan dari Kehadiran, Produktivitas, dan Kualitas.</p>
            </div>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const chartData = {!! $chartData ?? 'null' !!};
        if (typeof Chart === 'undefined' || !chartData) {
            return;
        }
        
        if (chartData) {
            // Radar Chart Dinamis Berdasarkan Bobot Pengaturan
            const ctxRadar = document.getElementById('chartAdminRadarKinerja');
            if (ctxRadar) {
                if (window.adminRadarInstance) window.adminRadarInstance.destroy();
                const radarValues = Array.isArray(chartData.radar) && chartData.radar.length ? chartData.radar : [0, 0, 0];
                window.adminRadarInstance = new Chart(ctxRadar.getContext('2d'), {
                    type: 'radar',
                    data: {
                        labels: Array.isArray(chartData.radar_labels) && chartData.radar_labels.length ? chartData.radar_labels : ['Kehadiran', 'Produktivitas', 'Kualitas'],
                        datasets: [{
                            label: 'Skor Rata-Rata',
                            data: radarValues,
                            backgroundColor: 'rgba(41, 98, 255, 0.18)',
                            borderColor: '#2962FF',
                            pointBackgroundColor: '#2962FF',
                            pointBorderColor: '#FFFFFF',
                            pointHoverBackgroundColor: '#FFFFFF',
                            pointHoverBorderColor: '#2962FF'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            r: {
                                angleLines: { display: false },
                                min: 0,
                                max: 100,
                                ticks: { stepSize: 20, font: { size: 10 } },
                                pointLabels: { font: { size: 11, weight: 'bold' } }
                            }
                        },
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: { font: { size: 11 }, boxWidth: 12 }
                            }
                        }
                    }
                });
            }

            // Line Chart Tren Dinamis (Harian / Bulanan, skala 0-100 indeks)
            const ctxLine = document.getElementById('chartAdminTrenKinerja');
            if (ctxLine) {
                if (window.adminTrenInstance) window.adminTrenInstance.destroy();
                const trendLabels = Array.isArray(chartData.trend_labels) ? chartData.trend_labels : [];
                const trendValues = Array.isArray(chartData.trend_data) ? chartData.trend_data : [];
                window.adminTrenInstance = new Chart(ctxLine.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: trendLabels,
                        datasets: [{
                            label: 'Indeks Kinerja Akhir',
                            data: trendValues,
                            fill: true,
                            spanGaps: true,
                            backgroundColor: 'rgba(16, 185, 129, 0.12)',
                            borderColor: '#10B981',
                            borderWidth: 2.5,
                            pointBackgroundColor: '#10B981',
                            pointBorderColor: '#FFFFFF',
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                min: 0,
                                max: 100,
                                ticks: { stepSize: 20 }
                            }
                        }
                    }
                });
            }
        }
    });
</script>
@endpush
@endsection
