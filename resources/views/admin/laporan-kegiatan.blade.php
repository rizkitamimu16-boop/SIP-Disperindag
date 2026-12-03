@extends('layouts.admin')

@section('title', 'Laporan Kegiatan - Panel Administrator')

@section('header_title', 'Monitoring & Verifikasi Laporan Kegiatan Pegawai')
@section('header_subtitle', 'Evaluasi produktivitas kerja harian, uraian tugas, dan validasi bukti fisik staf PPPK')



@section('content')
<div class="space-y-6">



    <!-- 4 KPI CARDS RINGKASAN LAPORAN -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5 font-display">
        <div class="bg-sip-surface p-5 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-sip-muted uppercase tracking-wider">TOTAL LAPORAN</span>
                <div class="w-8 h-8 rounded-full bg-sip-primary-soft text-sip-primary flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-sip-ink mt-2">{{ $totalLaporan ?? 0 }}</div>
            <p class="text-xs text-sip-muted mt-1">Laporan masuk periode ini</p>
        </div>

        <div class="bg-sip-surface p-5 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-sip-muted uppercase tracking-wider">TERVERIFIKASI</span>
                <div
                    class="w-8 h-8 rounded-full bg-sip-success-soft text-sip-success-text flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-emerald-600 mt-2">{{ $terverifikasi ?? 0 }}</div>
            <p class="text-xs text-sip-muted mt-1">Laporan telah dinilai kualitasnya</p>
        </div>

        <div class="bg-sip-surface p-5 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-sip-muted uppercase tracking-wider">MENUNGGU REVIEW</span>
                <div
                    class="w-8 h-8 rounded-full bg-sip-warning-soft text-sip-warning-text flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        stroke-width="2">
                        <circle cx="12" cy="12" r="10" />
                        <polyline points="12 6 12 12 16 14" />
                    </svg>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-amber-600 mt-2">{{ $menungguReview ?? 0 }}</div>
            <p class="text-xs text-sip-muted mt-1">Menunggu penilaian kualitas admin</p>
        </div>

        <div class="bg-sip-surface p-5 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-sip-muted uppercase tracking-wider">RATA-RATA PRODUKTIVITAS</span>
                <div
                    class="w-8 h-8 rounded-full bg-sip-accent-soft text-sky-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                    </svg>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-emerald-600 mt-2">{{ $avgProduktivitas ?? '0.0' }}</div>
            <p class="text-xs text-sip-muted mt-1">Skor rata-rata otomatis sistem</p>
        </div>
    </div>

    <!-- SECTION DUA GRAFIK VISUALISASI KEGIATAN -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

        <!-- Grafik 1: Distribusi Laporan per Bidang (7 Cols) -->
        <div
            class="lg:col-span-7 bg-sip-surface p-4 sm:p-6 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md flex flex-col justify-between">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-3 border-b border-sip-subtle">
                <div class="min-w-0">
                    <h3 class="text-sm sm:text-base font-bold text-sip-ink">Distribusi Laporan per Bidang
                        Kerja</h3>
                    <p class="text-xs text-sip-muted mt-0.5">Jumlah aktivitas kerja terlapor per bidang di
                        DISPERDAGIN</p>
                </div>
                <span id="bidangChartBadge"
                    class="self-start sm:self-center shrink-0 inline-flex items-center justify-center text-center whitespace-nowrap text-xs font-semibold px-2.5 py-1 bg-sip-container text-sip-secondary border border-sip-subtle rounded-sip-8">{{ \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('MMMM Y') }}</span>
            </div>
            <div class="h-64 sm:h-72 w-full mt-4">
                <canvas id="chartLaporanBidang"></canvas>
            </div>
        </div>

        <!-- Grafik 2: Tren Pengumpulan Laporan Harian (5 Cols) -->
        <div
            class="lg:col-span-5 bg-sip-surface p-4 sm:p-6 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md flex flex-col justify-between">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-3 border-b border-sip-subtle">
                <div class="min-w-0">
                    <h3 class="text-sm sm:text-base font-bold text-sip-ink">Tren Pengumpulan Harian</h3>
                    <p class="text-xs text-sip-muted mt-0.5">Volume laporan masuk dalam 7 hari terakhir</p>
                </div>
                <span id="trenChartBadge"
                    class="self-start sm:self-center shrink-0 inline-flex items-center justify-center text-center whitespace-nowrap px-3 py-1 rounded-full text-xs font-semibold bg-sip-success-soft text-sip-success-text border border-sip-success-border">Live 7 Hari</span>
            </div>
            <div class="h-64 sm:h-72 w-full mt-4">
                <canvas id="chartLaporanTren"></canvas>
            </div>
        </div>

    </div>

    <!-- KARTU FILTER DATA LAPORAN KEGIATAN -->
    <div class="bg-sip-surface p-4 sm:p-6 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-sip-ink">Filter Data Laporan Kegiatan</h3>
                <p class="text-xs text-sip-muted mt-0.5">Terapkan filter pencarian, bidang, dan periode untuk menyaring data</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                <button type="button" onclick="resetFilterKegiatan()" title="Reset Filter"
                    class="h-10 px-3 bg-sip-container-secondary hover:bg-slate-200 border border-sip-subtle rounded-sip-12 text-xs font-semibold text-sip-secondary hover:text-sip-ink shadow-sip-sm transition flex items-center space-x-1.5 cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span class="sm:hidden">Reset</span>
                </button>
                @if(!($isKabid ?? false))
                <a id="btnExportKegiatanFiltered" href="{{ route('admin.pusat-laporan.export', ['format' => 'excel', 'tab' => 'kegiatan']) }}"
                    data-base-url="{{ route('admin.pusat-laporan.export', ['format' => 'excel', 'tab' => 'kegiatan']) }}"
                    class="h-10 px-4 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-12 text-xs font-bold shadow-sip-sm transition flex items-center space-x-2 cursor-pointer">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>Export Data</span>
                </a>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 mt-4">

            <!-- 1. Search Nama & Kegiatan -->
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-sip-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </div>
                <input type="text" id="filterKegiatanSearch"
                    placeholder="Cari nama atau kegiatan..."
                    oninput="applyKegiatanFilter()"
                    class="w-full h-10 pl-10 pr-4 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary text-sip-ink placeholder:text-sip-muted transition">
            </div>

            <!-- 2. Dropdown Bidang -->
            @if(auth()->user()->isKabid())
            <input type="hidden" id="filterKegiatanBidang" value="{{ auth()->user()->bidang }}">
            <div class="h-10 px-3.5 bg-sip-primary-soft border border-sip-primary-border rounded-sip-12 text-sip-primary-hover text-xs font-bold flex items-center shrink-0">
                Bidang: {{ auth()->user()->bidang }}
            </div>
            @else
            <div class="relative">
                <select id="filterKegiatanBidang"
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

            <!-- 3. Filter Tanggal Spesifik -->
            <div class="relative">
                <input type="date" id="filterKegiatanTanggal"
                    class="w-full h-10 px-3.5 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary text-sip-secondary transition cursor-pointer">
            </div>

            <!-- 4. Dropdown Bulan -->
            <div class="relative">
                <select id="filterKegiatanBulan"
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

            <!-- 5. Dropdown Tahun -->
            <div class="relative">
                <select id="filterKegiatanTahun"
                    class="w-full h-10 px-3.5 pr-8 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary text-sip-secondary transition cursor-pointer appearance-none">
                    <option value="Semua Tahun">Semua Tahun</option>
                    @php $currentYear = (int)date('Y'); @endphp
                    @for($y = $currentYear + 1; $y >= $currentYear - 3; $y--)
                        <option value="{{ $y }}" {{ $y == $currentYear ? 'selected' : '' }}>Tahun {{ $y }}</option>
                    @endfor
                </select>
                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                    <svg class="w-3.5 h-3.5 text-sip-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </div>
            </div>

            <!-- 6. Dropdown Status Verifikasi -->
            <div class="relative">
                <select id="filterKegiatanStatus"
                    class="w-full h-10 px-3.5 pr-8 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary text-sip-secondary transition cursor-pointer appearance-none">
                    <option value="Semua Status">Semua Status Verifikasi</option>
                    <option value="Disetujui">Disetujui</option>
                    <option value="Menunggu Review">Menunggu Review</option>
                    <option value="Ditolak">Ditolak</option>
                </select>
                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                    <svg class="w-3.5 h-3.5 text-sip-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </div>
            </div>

        </div>

        <!-- Indikator Filter Aktif -->
        <div class="flex items-center space-x-2 mt-3.5 text-xs text-sip-muted">
            <svg class="w-3.5 h-3.5 text-sip-muted shrink-0" fill="none" stroke="currentColor"
                viewBox="0 0 24 24" stroke-width="2">
                <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
            </svg>
            <span id="filterKegiatanActiveLabel" class="text-sip-secondary font-medium">Filter aktif: {{ auth()->user()->isKabid() ? 'Bidang ' . auth()->user()->bidang : request('bidang', 'Semua Bidang') }} â€¢ {{ request('date') ? \Carbon\Carbon::parse(request('date'), 'Asia/Makassar')->locale('id')->isoFormat('D MMMM Y') : \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('MMMM Y') }}</span>
        </div>
    </div>

    <!-- KARTU TABEL REKAP LAPORAN KEGIATAN -->
    <div class="bg-sip-surface p-4 sm:p-6 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-sip-subtle">
            <div>
                <h3 class="text-base font-bold text-sip-ink">Daftar Laporan Pelaksanaan Tugas Harian</h3>
                <p class="text-xs text-sip-muted mt-0.5">Merupakan sumber data produktivitas dan bukti verifikasi untuk penilaian kualitas kerja.</p>
            </div>
            <span class="self-start sm:self-center text-xs font-semibold px-2.5 py-1 bg-sip-container text-sip-secondary border border-sip-subtle rounded-sip-8 shrink-0"
                id="totalKegiatanFiltered">Menampilkan {{ isset($activityReports) ? count($activityReports) : 0 }} laporan</span>
        </div>

        <div class="hidden md:block overflow-x-auto mt-4">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-sip-container text-sip-secondary font-semibold border-b border-sip-subtle">
                    <tr>
                        <th class="py-3 px-3">Pegawai</th>
                        <th class="py-3 px-3">Tanggal</th>
                        <th class="py-3 px-3">Nama Kegiatan</th>
                        <th class="py-3 px-3">Deskripsi</th>
                        <th class="py-3 px-3 text-center">Foto</th>
                        <th class="py-3 px-3 text-center">Produktivitas</th>
                        <th class="py-3 px-3 text-center">Kualitas</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sip-secondary" id="tabelKegiatanBody">
                    @forelse($activityReports ?? [] as $rep)
                    <tr class="kegiatan-data-row hover:bg-sip-container/70 transition"
                        data-nama="{{ $rep->pegawai->nama ?? '-' }}"
                        data-bidang="{{ $rep->pegawai->bidang ?? '-' }}"
                        data-kegiatan="{{ $rep->nama_kegiatan }}"
                        data-tanggal="{{ $rep->tanggal ? \Carbon\Carbon::parse($rep->tanggal, 'Asia/Makassar')->format('Y-m-d') : '' }}"
                        data-bulan="{{ $rep->tanggal ? \Carbon\Carbon::parse($rep->tanggal, 'Asia/Makassar')->format('m') : '' }}"
                        data-tahun="{{ $rep->tanggal ? \Carbon\Carbon::parse($rep->tanggal, 'Asia/Makassar')->format('Y') : '' }}"
                        data-status="{{ $rep->status_verifikasi }}">
                        <td class="py-3.5 px-3">
                            <p class="font-bold text-sip-ink">{{ $rep->pegawai->nama ?? '-' }}</p>
                            <span class="text-[11px] text-sip-muted">NIP {{ $rep->pegawai->nip ?? '-' }}</span>
                        </td>
                        <td class="py-3.5 px-3 text-sip-secondary tabular-nums text-xs">{{ $rep->tanggal ? \Carbon\Carbon::parse($rep->tanggal)->locale('id')->translatedFormat('l, d F Y') : '-' }}</td>
                        <td class="py-3.5 px-3">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-bold text-sip-ink">{{ $rep->nama_kegiatan }}</span>
                                @if($rep->is_tugas_lapangan)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">
                                        Tugas Lapangan
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3.5 px-3 text-sip-secondary min-w-[200px] max-w-sm">
                            <div class="max-h-24 overflow-y-auto whitespace-pre-wrap pr-2 text-xs leading-relaxed">{{ $rep->deskripsi }}</div>
                        </td>
                        <td class="py-3.5 px-3 text-center whitespace-nowrap">
                            <div class="flex items-center justify-center gap-1.5">
                                @if(!empty($rep->foto_url))
                                <button type="button"
                                    data-nama="{{ $rep->pegawai->nama ?? '-' }}"
                                    data-judul="{{ $rep->nama_kegiatan }}"
                                    data-url="{{ $rep->foto_url }}"
                                    onclick="openFotoLaporanDariTombol(this)"
                                    class="inline-flex items-center space-x-1 text-xs font-semibold text-sip-secondary hover:text-sip-primary cursor-pointer transition" title="Lihat Foto Kegiatan">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                    </svg>
                                    <span>Foto</span>
                                </button>
                                @endif
                                @if(!empty($rep->surat_tugas_url))
                                <button type="button"
                                    data-nama="{{ $rep->pegawai->nama ?? '-' }}"
                                    data-judul="Surat Tugas: {{ $rep->nama_kegiatan }}"
                                    data-url="{{ $rep->surat_tugas_url }}"
                                    onclick="openFotoLaporanDariTombol(this)"
                                    class="inline-flex items-center space-x-1 text-xs font-semibold text-sip-secondary hover:text-sip-primary cursor-pointer transition" title="Lihat Surat Turun Lapangan">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Surat</span>
                                </button>
                                @endif
                                @if(empty($rep->foto) && empty($rep->surat_tugas))
                                <span class="text-xs text-sip-muted">-</span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3.5 px-3 text-center">
                            <div class="font-bold text-sip-ink text-sm">{{ $rep->nilai_produktivitas ?? '-' }}</div>
                            <div class="text-[10px] text-emerald-600 font-semibold">{{ $rep->kategori_produktivitas ?? '' }}</div>
                        </td>
                        <td class="py-3.5 px-3 text-center">
                            <div class="font-bold {{ $rep->nilai_kualitas ? 'text-sip-ink' : 'text-sip-muted' }} text-sm">{{ $rep->nilai_kualitas ?? '-' }}</div>
                            <div class="text-[10px] text-sip-primary font-semibold">{{ $rep->kategori_kualitas ?? '' }}</div>
                        </td>
                        <td class="py-3.5 px-3 text-center whitespace-nowrap">
                            @if(strtolower($rep->status_verifikasi) == 'menunggu review')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border text-xs font-semibold whitespace-nowrap">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5 animate-pulse"></span>
                                    Menunggu Review
                                </span>
                            @elseif(strtolower($rep->status_verifikasi) == 'ditolak')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-sip-danger-soft text-sip-danger-text border border-sip-danger-border text-xs font-semibold whitespace-nowrap">
                                    Ditolak
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-sip-success-soft text-sip-success-text border border-sip-success-border text-xs font-semibold whitespace-nowrap">
                                    Disetujui
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 text-center whitespace-nowrap align-middle">
                            <div class="flex flex-col items-stretch gap-1.5 w-24 mx-auto">
                                <button type="button"
                                    data-id="{{ $rep->id }}"
                                    data-nama="{{ $rep->pegawai->nama ?? '-' }}"
                                    data-kegiatan="{{ $rep->nama_kegiatan }}"
                                    data-tanggal="{{ \Carbon\Carbon::parse($rep->tanggal, 'Asia/Makassar')->locale('id')->isoFormat('D MMMM Y') }}"
                                    data-foto="{{ $rep->foto_url ?? '' }}"
                                    data-surat-tugas="{{ $rep->surat_tugas_url ?? '' }}"
                                    data-uraian="{{ $rep->deskripsi }}"
                                    data-status="{{ $rep->status_verifikasi }}"
                                    data-catatan="{{ $rep->catatan_kualitas ?? '' }}"
                                    data-prod="{{ $rep->nilai_produktivitas ?? 0 }}"
                                    data-kual="{{ $rep->nilai_kualitas ?? '' }}"
                                    onclick="openReviewKegiatanModal(this)"
                                    class="w-full px-2.5 py-1.5 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-8 text-xs font-bold transition shadow-sip-sm cursor-pointer text-center">
                                    Detail/Nilai
                                </button>
                                @php
                                    $currentAdminUser = auth()->user();
                                    $canDeleteLaporan = $currentAdminUser && (
                                        !$currentAdminUser->isKabid() ||
                                        trim((string) ($rep->pegawai->bidang ?? '')) === trim((string) ($currentAdminUser->bidang ?? ''))
                                    );
                                @endphp
                                @if($canDeleteLaporan)
                                <form method="POST" action="{{ route('admin.laporan-kegiatan.destroy', $rep->id) }}" class="w-full">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button"
                                        data-nama="{{ $rep->pegawai->nama ?? '-' }}"
                                        data-kegiatan="{{ $rep->nama_kegiatan }}"
                                        onclick="konfirmasiHapusKegiatan(this)"
                                        class="w-full px-2.5 py-1.5 bg-sip-danger-soft hover:bg-red-100 text-sip-danger-text border border-sip-danger-border rounded-sip-8 text-xs font-bold transition cursor-pointer text-center">
                                        Hapus
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="py-12 text-center text-sip-muted">
                            <div class="flex flex-col items-center justify-center space-y-2">
                                <div class="w-12 h-12 rounded-sip-16 bg-sip-container-secondary text-sip-muted flex items-center justify-center">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </div>
                                <p class="text-sm font-bold text-sip-ink">Belum Ada Laporan Kegiatan</p>
                                <p class="text-xs text-sip-muted">Laporan aktivitas tugas harian pegawai PPPK akan ditampilkan di sini.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse

                    <!-- Empty State Row -->
                    <tr id="emptyKegiatanRow" style="display: none;">
                        <td colspan="9" class="py-12 text-center text-sip-muted">
                            <div class="flex flex-col items-center justify-center space-y-2">
                                <svg class="w-8 h-8 text-slate-300" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" stroke-width="2">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                </svg>
                                <p class="text-sm font-semibold text-sip-secondary">Tidak ada laporan kegiatan
                                    yang sesuai kriteria filter</p>
                                <p class="text-xs text-sip-muted">Coba ubah kata kunci pencarian, bidang,
                                    atau periode tanggal.</p>
                            </div>
                        </td>
                    </tr>

                </tbody>
            </table>
        </div>

        <!-- Tampilan Kartu Mobile Laporan Kegiatan (< md) -->
        <div id="mobileKegiatanList" class="md:hidden space-y-3 mt-4">
            @forelse($activityReports ?? [] as $rep)
            @php
                $currentAdminUser = auth()->user();
                $canDeleteLaporan = $currentAdminUser && (
                    !$currentAdminUser->isKabid() ||
                    trim((string) ($rep->pegawai->bidang ?? '')) === trim((string) ($currentAdminUser->bidang ?? ''))
                );
            @endphp
            <div class="kegiatan-mobile-card p-4 rounded-sip-16 border border-sip-subtle bg-sip-container/60 space-y-3"
                data-nama="{{ $rep->pegawai->nama ?? '-' }}"
                data-bidang="{{ $rep->pegawai->bidang ?? '-' }}"
                data-kegiatan="{{ $rep->nama_kegiatan }}"
                data-tanggal="{{ $rep->tanggal ? \Carbon\Carbon::parse($rep->tanggal, 'Asia/Makassar')->format('Y-m-d') : '' }}"
                data-bulan="{{ $rep->tanggal ? \Carbon\Carbon::parse($rep->tanggal, 'Asia/Makassar')->format('m') : '' }}"
                data-tahun="{{ $rep->tanggal ? \Carbon\Carbon::parse($rep->tanggal, 'Asia/Makassar')->format('Y') : '' }}"
                data-status="{{ $rep->status_verifikasi }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-bold text-sip-ink text-sm truncate">{{ $rep->pegawai->nama ?? '-' }}</p>
                        <p class="text-[11px] text-sip-muted">NIP {{ $rep->pegawai->nip ?? '-' }}</p>
                        <p class="text-[11px] text-sip-secondary tabular-nums mt-0.5">{{ $rep->tanggal ? \Carbon\Carbon::parse($rep->tanggal)->locale('id')->translatedFormat('l, d F Y') : '-' }}</p>
                    </div>
                    <div class="shrink-0">
                        @if(strtolower($rep->status_verifikasi) == 'menunggu review')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border text-[11px] font-semibold">
                                Menunggu Review
                            </span>
                        @elseif(strtolower($rep->status_verifikasi) == 'ditolak')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-sip-danger-soft text-sip-danger-text border border-sip-danger-border text-[11px] font-semibold">
                                Ditolak
                            </span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-sip-success-soft text-sip-success-text border border-sip-success-border text-[11px] font-semibold">
                                Disetujui
                            </span>
                        @endif
                    </div>
                </div>

                <div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <h4 class="text-sm font-bold text-sip-ink">{{ $rep->nama_kegiatan }}</h4>
                        @if($rep->is_tugas_lapangan)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">
                                Tugas Lapangan
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-sip-secondary mt-1.5 bg-sip-surface p-2.5 rounded-sip-12 border border-sip-subtle whitespace-pre-wrap leading-relaxed">{{ $rep->deskripsi }}</p>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs">
                    <div class="p-2.5 rounded-sip-12 bg-sip-surface border border-sip-subtle text-center">
                        <span class="text-[11px] text-sip-muted block">Produktivitas</span>
                        <span class="font-bold text-sip-ink text-sm">{{ $rep->nilai_produktivitas ?? '-' }}</span>
                        <span class="block text-[11px] text-emerald-600 font-semibold">{{ $rep->kategori_produktivitas ?? '' }}</span>
                    </div>
                    <div class="p-2.5 rounded-sip-12 bg-sip-surface border border-sip-subtle text-center">
                        <span class="text-[11px] text-sip-muted block">Kualitas</span>
                        <span class="font-bold {{ $rep->nilai_kualitas ? 'text-sip-ink' : 'text-sip-muted' }} text-sm">{{ $rep->nilai_kualitas ?? '-' }}</span>
                        <span class="block text-[11px] text-sip-primary font-semibold">{{ $rep->kategori_kualitas ?? '' }}</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <div class="flex items-center gap-2">
                        @if(!empty($rep->foto_url))
                        <button type="button"
                            data-nama="{{ $rep->pegawai->nama ?? '-' }}"
                            data-judul="{{ $rep->nama_kegiatan }}"
                            data-url="{{ $rep->foto_url }}"
                            onclick="openFotoLaporanDariTombol(this)"
                            class="px-2.5 py-1.5 rounded-sip-8 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary hover:text-sip-ink border border-sip-subtle text-xs font-semibold cursor-pointer transition">Foto</button>
                        @endif
                        @if(!empty($rep->surat_tugas_url))
                        <button type="button"
                            data-nama="{{ $rep->pegawai->nama ?? '-' }}"
                            data-judul="Surat Tugas: {{ $rep->nama_kegiatan }}"
                            data-url="{{ $rep->surat_tugas_url }}"
                            onclick="openFotoLaporanDariTombol(this)"
                            class="px-2.5 py-1.5 rounded-sip-8 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary hover:text-sip-ink border border-sip-subtle text-xs font-semibold cursor-pointer transition">Surat</button>
                        @endif
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button"
                            data-id="{{ $rep->id }}"
                            data-nama="{{ $rep->pegawai->nama ?? '-' }}"
                            data-kegiatan="{{ $rep->nama_kegiatan }}"
                            data-tanggal="{{ \Carbon\Carbon::parse($rep->tanggal, 'Asia/Makassar')->locale('id')->isoFormat('D MMMM Y') }}"
                            data-foto="{{ $rep->foto_url ?? '' }}"
                            data-surat-tugas="{{ $rep->surat_tugas_url ?? '' }}"
                            data-uraian="{{ $rep->deskripsi }}"
                            data-status="{{ $rep->status_verifikasi }}"
                            data-catatan="{{ $rep->catatan_kualitas ?? '' }}"
                            data-prod="{{ $rep->nilai_produktivitas ?? 0 }}"
                            data-kual="{{ $rep->nilai_kualitas ?? '' }}"
                            onclick="openReviewKegiatanModal(this)"
                            class="px-3 py-1.5 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-8 text-xs font-bold transition shadow-sip-sm cursor-pointer">
                            Detail/Nilai
                        </button>
                        @if($canDeleteLaporan)
                        <form method="POST" action="{{ route('admin.laporan-kegiatan.destroy', $rep->id) }}" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="button"
                                data-nama="{{ $rep->pegawai->nama ?? '-' }}"
                                data-kegiatan="{{ $rep->nama_kegiatan }}"
                                onclick="konfirmasiHapusKegiatan(this)"
                                class="px-3 py-1.5 bg-sip-danger-soft hover:bg-red-100 text-sip-danger-text border border-sip-danger-border rounded-sip-8 text-xs font-bold transition cursor-pointer">
                                Hapus
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
            @empty
            <div class="py-10 px-4 text-center text-sip-muted border border-dashed border-sip-subtle rounded-sip-16">
                <p class="text-sm font-bold text-sip-ink">Belum Ada Laporan Kegiatan</p>
                <p class="text-xs text-sip-muted mt-1">Laporan aktivitas tugas harian pegawai PPPK akan ditampilkan di sini.</p>
            </div>
            @endforelse

            <div id="emptyKegiatanMobile" style="display: none;" class="py-10 px-4 text-center text-sip-muted border border-dashed border-sip-subtle rounded-sip-16">
                <p class="text-sm font-semibold text-sip-secondary">Tidak ada laporan kegiatan yang sesuai kriteria filter</p>
                <p class="text-xs text-sip-muted mt-1">Coba ubah kata kunci pencarian, bidang, atau periode tanggal.</p>
            </div>
        </div>
    </div>

</div>

@php
    $trenDateKeys = collect(range(6, 0))
        ->map(fn ($i) => \Carbon\Carbon::today('Asia/Makassar')->subDays($i)->toDateString())
        ->values()
        ->all();
@endphp
<script>
    window.chartDataKegiatan = {
        bidangLabels: {!! json_encode(array_keys($chartBidang ?? [])) !!},
        bidangMasuk: {{ json_encode(array_values(array_column($chartBidang ?? [], 'masuk'))) }},
        bidangTerverifikasi: {{ json_encode(array_values(array_column($chartBidang ?? [], 'terverifikasi'))) }},
        trenLabels: {!! json_encode($chartTrenLabels ?? []) !!},
        trenDateKeys: {!! json_encode($trenDateKeys) !!},
        trenData: {{ json_encode($chartTrenData ?? []) }},
        initialPeriodLabel: {!! json_encode(\Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('MMMM Y')) !!}
    };
</script>
@endsection
