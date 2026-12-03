@extends('layouts.admin')

@section('title', 'Pusat Laporan - Panel Administrator')

@section('header_title', 'Pusat Rekapitulasi Laporan')
@section('header_subtitle', 'Pilih format laporan absensi dan kinerja resmi untuk arsip dinas')



@section('content')
<div class="space-y-6">
    <div class="bg-sip-surface p-4 sm:p-6 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">
        <!-- Tabs Navigasi Laporan -->
        <div class="flex overflow-x-auto border-b border-sip-subtle mb-5 custom-scrollbar gap-2">
            <button type="button" onclick="openReportTab('tab-absensi')" id="btn-tab-absensi" class="report-tab-btn {{ ($activeTab ?? 'absensi') === 'absensi' ? 'active font-bold text-sip-primary border-sip-primary' : 'font-medium text-sip-muted border-transparent hover:text-sip-ink hover:border-sip-primary-border' }} px-4 py-3 text-sm border-b-2 whitespace-nowrap transition cursor-pointer">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                    Laporan Absensi
                </div>
            </button>
            <button type="button" onclick="openReportTab('tab-kinerja')" id="btn-tab-kinerja" class="report-tab-btn {{ ($activeTab ?? 'absensi') === 'kinerja' ? 'active font-bold text-sip-primary border-sip-primary' : 'font-medium text-sip-muted border-transparent hover:text-sip-ink hover:border-sip-primary-border' }} px-4 py-3 text-sm border-b-2 whitespace-nowrap transition cursor-pointer">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                    Laporan Kinerja
                </div>
            </button>
            <button type="button" onclick="openReportTab('tab-kegiatan')" id="btn-tab-kegiatan" class="report-tab-btn {{ ($activeTab ?? 'absensi') === 'kegiatan' ? 'active font-bold text-sip-primary border-sip-primary' : 'font-medium text-sip-muted border-transparent hover:text-sip-ink hover:border-sip-primary-border' }} px-4 py-3 text-sm border-b-2 whitespace-nowrap transition cursor-pointer">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    Laporan Kegiatan
                </div>
            </button>
            <button type="button" onclick="openReportTab('tab-sp')" id="btn-tab-sp" class="report-tab-btn {{ ($activeTab ?? 'absensi') === 'sp' ? 'active font-bold text-sip-primary border-sip-primary' : 'font-medium text-sip-muted border-transparent hover:text-sip-ink hover:border-sip-primary-border' }} px-4 py-3 text-sm border-b-2 whitespace-nowrap transition cursor-pointer">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    Laporan SP
                </div>
            </button>
        </div>
        
        <form id="reportForm" method="GET" action="{{ route('admin.pusat-laporan') }}">
            <input type="hidden" name="tab" id="activeTabInput" value="{{ $activeTab ?? 'absensi' }}">
            <input type="hidden" name="sort_absensi" id="sort-absensi" value="{{ request('sort_absensi', 'employee_name') }}">
            <input type="hidden" name="dir_absensi" id="dir-absensi" value="{{ request('dir_absensi', 'asc') }}">
            <input type="hidden" name="sort_kinerja" id="sort-kinerja" value="{{ request('sort_kinerja', 'employee_name') }}">
            <input type="hidden" name="dir_kinerja" id="dir-kinerja" value="{{ request('dir_kinerja', 'asc') }}">
            <input type="hidden" name="sort_kegiatan" id="sort-kegiatan" value="{{ request('sort_kegiatan', 'date') }}">
            <input type="hidden" name="dir_kegiatan" id="dir-kegiatan" value="{{ request('dir_kegiatan', 'desc') }}">
            <input type="hidden" name="sort_sp" id="sort-sp" value="{{ request('sort_sp', 'date_issued') }}">
            <input type="hidden" name="dir_sp" id="dir-sp" value="{{ request('dir_sp', 'desc') }}">

        <!-- ==============================
             TAB: LAPORAN ABSENSI 
             ============================== -->
        <div id="tab-absensi" class="report-tab-content {{ ($activeTab ?? 'absensi') === 'absensi' ? 'block' : 'hidden' }} animate-[fadeInUp_0.3s_ease-out]">
            <div class="mb-6 bg-sip-container p-4 sm:p-5 rounded-sip-16 border border-sip-subtle">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                    <div>
                        <label class="block text-xs font-bold text-sip-secondary mb-1">Periode Filter</label>
                        <select name="periode_absensi" id="filter-periode-absensi" onchange="toggleFilterType('absensi')" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                            <option value="bulanan" {{ request('periode_absensi', 'bulanan') == 'bulanan' ? 'selected' : '' }}>Bulanan</option>
                            <option value="tahunan" {{ request('periode_absensi') == 'tahunan' ? 'selected' : '' }}>Tahunan</option>
                            <option value="rentang" {{ request('periode_absensi') == 'rentang' ? 'selected' : '' }}>Rentang Waktu</option>
                        </select>
                    </div>
                    <div id="input-waktu-absensi">
                        @if(request('periode_absensi') == 'tahunan')
                            <label class="block text-xs font-bold text-sip-secondary mb-1">Tahun</label>
                            <select name="year_absensi" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                                @for($y=date('Y')+1; $y>=2020; $y--)
                                <option value="{{$y}}" {{ request('year_absensi', date('Y')) == $y ? 'selected' : '' }}>{{$y}}</option>
                                @endfor
                            </select>
                        @elseif(request('periode_absensi') == 'rentang')
                            <label class="block text-xs font-bold text-sip-secondary mb-1">Rentang Tanggal</label>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                <input type="date" name="start_date_absensi" value="{{ request('start_date_absensi') }}" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-2.5 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition" title="Mulai">
                                <span class="text-sip-muted text-xs font-medium text-center sm:text-left shrink-0">s/d</span>
                                <input type="date" name="end_date_absensi" value="{{ request('end_date_absensi') }}" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-2.5 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition" title="Selesai">
                            </div>
                        @else
                            <label class="block text-xs font-bold text-sip-secondary mb-1">Bulan</label>
                            <input type="month" name="month_absensi" value="{{ request('month_absensi', \Carbon\Carbon::now('Asia/Makassar')->format('Y-m')) }}" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        @endif
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-sip-secondary mb-1">Unit Kerja / Bidang</label>
                        <select name="bidang_absensi" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                            <option value="">Semua Bidang</option>
                            <option value="Perindustrian" {{ request('bidang_absensi') == 'Perindustrian' ? 'selected' : '' }}>Perindustrian</option>
                            <option value="Perdagangan" {{ request('bidang_absensi') == 'Perdagangan' ? 'selected' : '' }}>Perdagangan</option>
                            <option value="Sekretariat" {{ request('bidang_absensi') == 'Sekretariat' ? 'selected' : '' }}>Sekretariat</option>
                            <option value="Perlindungan Konsumen" {{ request('bidang_absensi') == 'Perlindungan Konsumen' ? 'selected' : '' }}>Perlindungan Konsumen</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-sip-secondary mb-1">Status Kehadiran</label>
                        <select name="status_absensi" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                            <option value="">Semua Status</option>
                            <option value="hadir" {{ request('status_absensi') == 'hadir' ? 'selected' : '' }}>Hadir</option>
                            <option value="wfh" {{ request('status_absensi') == 'wfh' ? 'selected' : '' }}>WFH</option>
                            <option value="terlambat" {{ request('status_absensi') == 'terlambat' ? 'selected' : '' }}>Terlambat</option>
                            <option value="alpha" {{ request('status_absensi') == 'alpha' ? 'selected' : '' }}>Alpha</option>
                            <option value="izin" {{ request('status_absensi') == 'izin' ? 'selected' : '' }}>Izin</option>
                            <option value="cuti" {{ request('status_absensi') == 'cuti' ? 'selected' : '' }}>Cuti</option>
                            <option value="sakit" {{ request('status_absensi') == 'sakit' ? 'selected' : '' }}>Sakit</option>
                            <option value="dinas_luar" {{ request('status_absensi') == 'dinas_luar' ? 'selected' : '' }}>Dinas Luar</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="border border-sip-subtle rounded-sip-16 bg-sip-surface overflow-hidden shadow-sip-sm">
                <div class="p-4 border-b border-sip-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-sip-surface">
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-sip-secondary">Tampilkan</span>
                        <select name="per_page_absensi" onchange="document.getElementById('reportForm').submit()" class="text-sm bg-sip-surface border border-sip-subtle rounded-sip-8 px-2 py-1.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary cursor-pointer transition">
                            <option value="10" {{ request('per_page_absensi', '10') == '10' ? 'selected' : '' }}>10</option>
                            <option value="25" {{ request('per_page_absensi') == '25' ? 'selected' : '' }}>25</option>
                            <option value="50" {{ request('per_page_absensi') == '50' ? 'selected' : '' }}>50</option>
                            <option value="all" {{ request('per_page_absensi') == 'all' ? 'selected' : '' }}>Semua</option>
                        </select>
                        <span class="text-sm text-sip-secondary">entri</span>
                    </div>
                    <div class="relative w-full sm:w-64">
                        <input type="text" name="search_absensi" value="{{ request('search_absensi') }}" placeholder="Cari nama atau NIP pegawai..."
                            onkeydown="if(event.key === 'Enter'){ event.preventDefault(); document.getElementById('reportForm').submit(); }"
                            class="w-full h-10 pl-9 pr-3 text-xs bg-sip-surface border border-sip-subtle rounded-sip-12 text-sip-ink placeholder:text-sip-muted focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        <svg class="w-4 h-4 text-sip-muted absolute left-3 top-3 pointer-events-none" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" stroke-width="2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </div>
                </div>
                
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left divide-y divide-slate-200 text-sm">
                        <thead class="bg-sip-container text-sip-secondary font-semibold border-b border-sip-subtle">
                            @php
                                $sAbs = request('sort_absensi', 'employee_name');
                                $dAbs = strtolower(request('dir_absensi', 'asc')) === 'desc' ? 'desc' : 'asc';
                            @endphp
                            <tr>
                                <th class="px-4 py-3 text-left">No</th>
                                <th class="px-4 py-3 text-left"><button type="button" onclick="setReportSort('absensi', 'employee_name')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Nama Pegawai @if($sAbs === 'employee_name')<span>{{ $dAbs === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                                <th class="px-4 py-3 text-left"><button type="button" onclick="setReportSort('absensi', 'nip')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">NIP @if($sAbs === 'nip')<span>{{ $dAbs === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                                <th class="px-4 py-3 text-left"><button type="button" onclick="setReportSort('absensi', 'department')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Bidang @if($sAbs === 'department')<span>{{ $dAbs === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                                <th class="px-4 py-3 text-left"><button type="button" onclick="setReportSort('absensi', 'total_hadir')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Total Hadir @if($sAbs === 'total_hadir')<span>{{ $dAbs === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                            </tr>
                        </thead>
                        <tbody class="bg-sip-surface divide-y divide-slate-100">
                            @forelse($attendanceReports ?? [] as $idx => $row)
                                <tr class="hover:bg-sip-container/60 transition">
                                    <td class="px-4 py-3 whitespace-nowrap text-sip-muted">{{ (method_exists($attendanceReports, 'firstItem') && $attendanceReports->firstItem() !== null) ? ($attendanceReports->firstItem() + $idx) : ($idx + 1) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap font-bold text-sip-ink">{{ $row->employee_name ?? '-' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sip-muted">{{ $row->nip ?? '-' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sip-secondary">{{ $row->department ?? '-' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap"><span class="px-2.5 py-1 bg-sip-success-soft text-sip-success-text border border-sip-success-border rounded-sip-8 font-bold text-xs">{{ $row->total_hadir ?? 0 }} Hari</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-12 text-center text-sip-muted">
                                        <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                                        </svg>
                                        <p class="text-xs font-semibold text-sip-ink">Belum ada data rekapitulasi absensi</p>
                                        <p class="text-[11px] text-sip-muted mt-0.5">Terapkan filter periode atau bidang untuk menampilkan data.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="md:hidden divide-y divide-slate-100">
                    @forelse($attendanceReports ?? [] as $idx => $row)
                        <div class="p-3.5 space-y-1.5 bg-sip-surface">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-bold text-sip-ink text-xs truncate">{{ $row->employee_name ?? '-' }}</p>
                                    <p class="text-[11px] text-sip-muted tabular-nums">NIP: {{ $row->nip ?? '-' }}</p>
                                </div>
                                <span class="shrink-0 px-2.5 py-0.5 bg-sip-success-soft text-sip-success-text border border-sip-success-border rounded-sip-8 font-bold text-xs">{{ $row->total_hadir ?? 0 }} Hari</span>
                            </div>
                            <p class="text-[11px] text-sip-secondary">{{ $row->department ?? '-' }}</p>
                        </div>
                    @empty
                        <p class="p-6 text-center text-xs text-sip-muted">Belum ada data rekapitulasi absensi.</p>
                    @endforelse
                </div>

                <div class="p-4 border-t border-sip-subtle flex flex-col sm:flex-row items-center justify-between gap-4 bg-sip-container">
                    @if(method_exists($attendanceReports ?? null, 'total'))
                        <p class="text-sm text-sip-secondary text-center sm:text-left">Menampilkan <span class="font-bold text-sip-ink">{{ $attendanceReports->firstItem() ?? 0 }}</span> hingga <span class="font-bold text-sip-ink">{{ $attendanceReports->lastItem() ?? 0 }}</span> dari <span class="font-bold text-sip-ink">{{ $attendanceReports->total() }}</span> data pegawai</p>
                        <div class="w-full sm:w-auto overflow-x-auto flex justify-center">{{ $attendanceReports->links() }}</div>
                    @endif
                </div>
            </div>

            @php
                $absensiExportParams = array_merge(request()->all(), [
                    'tab'              => 'absensi',
                    'per_page_absensi' => request('per_page_absensi', '10'),
                    'page_absensi'     => method_exists($attendanceReports ?? null, 'currentPage') ? $attendanceReports->currentPage() : 1,
                    'sort_absensi'     => request('sort_absensi', 'employee_name'),
                    'dir_absensi'      => request('dir_absensi', 'asc'),
                ]);
            @endphp
            <div class="mt-6 flex flex-col sm:flex-row sm:justify-end gap-2.5 sm:gap-3">
                <a href="{{ route('admin.pusat-laporan.export', array_merge($absensiExportParams, ['format' => 'excel'])) }}" class="w-full sm:w-auto px-5 py-2.5 bg-sip-surface text-sip-ink border border-sip-subtle rounded-sip-12 text-sm font-bold hover:bg-sip-container-secondary flex items-center justify-center gap-2 shadow-sip-sm transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    Ekspor Excel
                </a>
                <a href="{{ route('admin.pusat-laporan.export', array_merge($absensiExportParams, ['format' => 'pdf'])) }}" class="w-full sm:w-auto px-5 py-2.5 bg-sip-primary text-white rounded-sip-12 text-sm font-bold hover:bg-sip-primary-hover active:bg-sip-primary-active flex items-center justify-center gap-2 shadow-sip-sm transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    Ekspor PDF
                </a>
            </div>
        </div>

        <!-- ==============================
             TAB: LAPORAN KINERJA 
             ============================== -->
        <div id="tab-kinerja" class="report-tab-content {{ ($activeTab ?? 'absensi') === 'kinerja' ? 'block' : 'hidden' }} animate-[fadeInUp_0.3s_ease-out]">
            <div class="mb-6 bg-sip-container p-4 sm:p-5 rounded-sip-16 border border-sip-subtle">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                    <div>
                        <label class="block text-xs font-bold text-sip-secondary mb-1">Periode Filter</label>
                        <select id="filter-periode-kinerja" name="periode_kinerja" onchange="toggleFilterType('kinerja')" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                            <option value="bulanan" {{ request('periode_kinerja', 'bulanan') == 'bulanan' ? 'selected' : '' }}>Bulanan</option>
                            <option value="tahunan" {{ request('periode_kinerja') == 'tahunan' ? 'selected' : '' }}>Tahunan</option>
                            <option value="rentang" {{ request('periode_kinerja') == 'rentang' ? 'selected' : '' }}>Rentang Waktu</option>
                        </select>
                    </div>
                    <div id="input-waktu-kinerja">
                        @if(request('periode_kinerja') == 'tahunan')
                            <label class="block text-xs font-bold text-sip-secondary mb-1">Tahun</label>
                            <select name="year_kinerja" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                                @for($y=date('Y')+1; $y>=2020; $y--)
                                <option value="{{$y}}" {{ request('year_kinerja', date('Y')) == $y ? 'selected' : '' }}>{{$y}}</option>
                                @endfor
                            </select>
                        @elseif(request('periode_kinerja') == 'rentang')
                            <label class="block text-xs font-bold text-sip-secondary mb-1">Rentang Tanggal</label>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                <input type="date" name="start_date_kinerja" value="{{ request('start_date_kinerja') }}" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-2.5 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition" title="Mulai">
                                <span class="text-sip-muted text-xs font-medium text-center sm:text-left shrink-0">s/d</span>
                                <input type="date" name="end_date_kinerja" value="{{ request('end_date_kinerja') }}" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-2.5 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition" title="Selesai">
                            </div>
                        @else
                            <label class="block text-xs font-bold text-sip-secondary mb-1">Bulan</label>
                            <input type="month" name="month_kinerja" value="{{ request('month_kinerja', \Carbon\Carbon::now('Asia/Makassar')->format('Y-m')) }}" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        @endif
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-sip-secondary mb-1">Unit Kerja / Bidang</label>
                        <select name="bidang_kinerja" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                            <option value="">Semua Bidang</option>
                            <option value="Perindustrian" {{ request('bidang_kinerja') == 'Perindustrian' ? 'selected' : '' }}>Perindustrian</option>
                            <option value="Perdagangan" {{ request('bidang_kinerja') == 'Perdagangan' ? 'selected' : '' }}>Perdagangan</option>
                            <option value="Sekretariat" {{ request('bidang_kinerja') == 'Sekretariat' ? 'selected' : '' }}>Sekretariat</option>
                            <option value="Perlindungan Konsumen" {{ request('bidang_kinerja') == 'Perlindungan Konsumen' ? 'selected' : '' }}>Perlindungan Konsumen</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-sip-secondary mb-1">Kategori Predikat</label>
                        <select name="kategori_kinerja" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                            <option value="">Semua Predikat</option>
                            <option value="sangat_baik" {{ request('kategori_kinerja') == 'sangat_baik' ? 'selected' : '' }}>Sangat Baik</option>
                            <option value="baik" {{ request('kategori_kinerja') == 'baik' ? 'selected' : '' }}>Baik</option>
                            <option value="cukup" {{ request('kategori_kinerja') == 'cukup' ? 'selected' : '' }}>Cukup</option>
                            <option value="kurang" {{ request('kategori_kinerja') == 'kurang' ? 'selected' : '' }}>Kurang</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="border border-sip-subtle rounded-sip-16 bg-sip-surface overflow-hidden shadow-sip-sm">
                <div class="p-4 border-b border-sip-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-sip-surface">
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-sip-secondary">Tampilkan</span>
                        <select name="per_page_kinerja" onchange="document.getElementById('reportForm').submit()" class="text-sm bg-sip-surface border border-sip-subtle rounded-sip-8 px-2 py-1.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary cursor-pointer transition">
                            <option value="10" {{ request('per_page_kinerja', '10') == '10' ? 'selected' : '' }}>10</option>
                            <option value="25" {{ request('per_page_kinerja') == '25' ? 'selected' : '' }}>25</option>
                            <option value="50" {{ request('per_page_kinerja') == '50' ? 'selected' : '' }}>50</option>
                            <option value="all" {{ request('per_page_kinerja') == 'all' ? 'selected' : '' }}>Semua</option>
                        </select>
                        <span class="text-sm text-sip-secondary">entri</span>
                    </div>
                    <div class="relative w-full sm:w-64">
                        <input type="text" name="search_kinerja" value="{{ request('search_kinerja') }}" placeholder="Cari nama atau NIP pegawai..."
                            onkeydown="if(event.key === 'Enter'){ event.preventDefault(); document.getElementById('reportForm').submit(); }"
                            class="w-full h-10 pl-9 pr-3 text-xs bg-sip-surface border border-sip-subtle rounded-sip-12 text-sip-ink placeholder:text-sip-muted focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        <svg class="w-4 h-4 text-sip-muted absolute left-3 top-3 pointer-events-none" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" stroke-width="2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </div>
                </div>
                
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left divide-y divide-slate-200 text-sm">
                        <thead class="bg-sip-container text-sip-secondary font-semibold border-b border-sip-subtle">
                            @php
                                $sKin = request('sort_kinerja', 'employee_name');
                                $dKin = strtolower(request('dir_kinerja', 'asc')) === 'desc' ? 'desc' : 'asc';
                            @endphp
                            <tr>
                                <th class="px-4 py-3 text-left">No</th>
                                <th class="px-4 py-3 text-left"><button type="button" onclick="setReportSort('kinerja', 'employee_name')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Nama Pegawai @if($sKin === 'employee_name')<span>{{ $dKin === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                                <th class="px-4 py-3 text-left"><button type="button" onclick="setReportSort('kinerja', 'department')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Bidang @if($sKin === 'department')<span>{{ $dKin === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                                <th class="px-4 py-3 text-left"><button type="button" onclick="setReportSort('kinerja', 'ikp_score')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Indeks SKPD @if($sKin === 'ikp_score')<span>{{ $dKin === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                                <th class="px-4 py-3 text-left"><button type="button" onclick="setReportSort('kinerja', 'predikat')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Predikat @if($sKin === 'predikat')<span>{{ $dKin === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                            </tr>
                        </thead>
                        <tbody class="bg-sip-surface divide-y divide-slate-100">
                            @forelse($performanceReports ?? [] as $idx => $row)
                                <tr class="hover:bg-sip-container/60 transition">
                                    <td class="px-4 py-3 whitespace-nowrap text-sip-muted">{{ (method_exists($performanceReports, 'firstItem') && $performanceReports->firstItem() !== null) ? ($performanceReports->firstItem() + $idx) : ($idx + 1) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap font-bold text-sip-ink">{{ $row->employee_name ?? '-' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sip-secondary">{{ $row->department ?? '-' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap font-bold text-sip-ink">{{ number_format($row->ikp_score ?? 0, 1) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="px-2.5 py-1 border {{ ($row->ikp_score ?? 0) >= 90 ? 'bg-sip-success-soft text-sip-success-text border-sip-success-border' : (($row->ikp_score ?? 0) >= 80 ? 'bg-sip-primary-soft text-sip-primary-hover border-sip-primary-border' : (($row->ikp_score ?? 0) >= 70 ? 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border' : 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border')) }} rounded-sip-8 font-bold text-xs">
                                            {{ $row->predikat ?? 'Cukup' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-12 text-center text-sip-muted">
                                        <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                        </svg>
                                        <p class="text-xs font-semibold text-sip-ink">Belum ada data rekapitulasi kinerja</p>
                                        <p class="text-[11px] text-sip-muted mt-0.5">Pilih periode atau terapkan filter untuk melihat peringkat pegawai.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="md:hidden divide-y divide-slate-100">
                    @forelse($performanceReports ?? [] as $idx => $row)
                        <div class="p-3.5 space-y-1.5 bg-sip-surface">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-bold text-sip-ink text-xs truncate">{{ $row->employee_name ?? '-' }}</p>
                                    <p class="text-[11px] text-sip-secondary">{{ $row->department ?? '-' }}</p>
                                </div>
                                <span class="shrink-0 px-2.5 py-0.5 border {{ ($row->ikp_score ?? 0) >= 90 ? 'bg-sip-success-soft text-sip-success-text border-sip-success-border' : (($row->ikp_score ?? 0) >= 80 ? 'bg-sip-primary-soft text-sip-primary-hover border-sip-primary-border' : (($row->ikp_score ?? 0) >= 70 ? 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border' : 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border')) }} rounded-sip-8 font-bold text-xs">{{ $row->predikat ?? 'Cukup' }}</span>
                            </div>
                            <p class="text-xs font-bold text-sip-ink">Indeks SKPD: {{ number_format($row->ikp_score ?? 0, 1) }}</p>
                        </div>
                    @empty
                        <p class="p-6 text-center text-xs text-sip-muted">Belum ada data rekapitulasi kinerja.</p>
                    @endforelse
                </div>

                <div class="p-4 border-t border-sip-subtle flex flex-col sm:flex-row items-center justify-between gap-4 bg-sip-container">
                    @if(method_exists($performanceReports ?? null, 'total'))
                        <p class="text-sm text-sip-secondary text-center sm:text-left">Menampilkan <span class="font-bold text-sip-ink">{{ $performanceReports->firstItem() ?? 0 }}</span> hingga <span class="font-bold text-sip-ink">{{ $performanceReports->lastItem() ?? 0 }}</span> dari <span class="font-bold text-sip-ink">{{ $performanceReports->total() }}</span> data</p>
                        <div class="w-full sm:w-auto overflow-x-auto flex justify-center">{{ $performanceReports->links() }}</div>
                    @endif
                </div>
            </div>

            @php
                $kinerjaExportParams = array_merge(request()->all(), [
                    'tab'              => 'kinerja',
                    'per_page_kinerja' => request('per_page_kinerja', '10'),
                    'page_kinerja'     => method_exists($performanceReports ?? null, 'currentPage') ? $performanceReports->currentPage() : 1,
                    'sort_kinerja'     => request('sort_kinerja', 'employee_name'),
                    'dir_kinerja'      => request('dir_kinerja', 'asc'),
                ]);
            @endphp
            <div class="mt-6 flex flex-col sm:flex-row sm:justify-end gap-2.5 sm:gap-3">
                <a href="{{ route('admin.pusat-laporan.export', array_merge($kinerjaExportParams, ['format' => 'excel'])) }}" class="w-full sm:w-auto px-5 py-2.5 bg-sip-surface text-sip-ink border border-sip-subtle rounded-sip-12 text-sm font-bold hover:bg-sip-container-secondary flex items-center justify-center gap-2 shadow-sip-sm transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    Ekspor Excel
                </a>
                <a href="{{ route('admin.pusat-laporan.export', array_merge($kinerjaExportParams, ['format' => 'pdf'])) }}" class="w-full sm:w-auto px-5 py-2.5 bg-sip-primary text-white rounded-sip-12 text-sm font-bold hover:bg-sip-primary-hover active:bg-sip-primary-active flex items-center justify-center gap-2 shadow-sip-sm transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    Ekspor PDF
                </a>
            </div>
        </div>

        <!-- ==============================
             TAB: LAPORAN KEGIATAN
             ============================== -->
        <div id="tab-kegiatan" class="report-tab-content {{ ($activeTab ?? 'absensi') === 'kegiatan' ? 'block' : 'hidden' }} animate-[fadeInUp_0.3s_ease-out]">
            <div class="mb-6 bg-sip-container p-4 sm:p-5 rounded-sip-16 border border-sip-subtle">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                    <div>
                        <label class="block text-xs font-bold text-sip-secondary mb-1">Periode Filter</label>
                        <select id="filter-periode-kegiatan" name="periode_kegiatan" onchange="toggleFilterType('kegiatan')" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                            <option value="bulanan" {{ request('periode_kegiatan') == 'bulanan' ? 'selected' : '' }}>Bulanan</option>
                            <option value="tahunan" {{ request('periode_kegiatan') == 'tahunan' ? 'selected' : '' }}>Tahunan</option>
                            <option value="rentang" {{ request('periode_kegiatan', 'rentang') == 'rentang' ? 'selected' : '' }}>Rentang Waktu</option>
                        </select>
                    </div>
                    <div id="input-waktu-kegiatan">
                        @if(request('periode_kegiatan') == 'tahunan')
                            <label class="block text-xs font-bold text-sip-secondary mb-1">Tahun</label>
                            <select name="year_kegiatan" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                                @for($y=date('Y')+1; $y>=2020; $y--)
                                <option value="{{$y}}" {{ request('year_kegiatan', date('Y')) == $y ? 'selected' : '' }}>{{$y}}</option>
                                @endfor
                            </select>
                        @elseif(request('periode_kegiatan', 'rentang') == 'rentang')
                            <label class="block text-xs font-bold text-sip-secondary mb-1">Rentang Tanggal</label>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                <input type="date" name="start_date_kegiatan" value="{{ request('start_date_kegiatan', \Carbon\Carbon::now('Asia/Makassar')->startOfMonth()->toDateString()) }}" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-2.5 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition" title="Mulai">
                                <span class="text-sip-muted text-xs font-medium text-center sm:text-left shrink-0">s/d</span>
                                <input type="date" name="end_date_kegiatan" value="{{ request('end_date_kegiatan', \Carbon\Carbon::today('Asia/Makassar')->toDateString()) }}" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-2.5 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition" title="Selesai">
                            </div>
                        @else
                            <label class="block text-xs font-bold text-sip-secondary mb-1">Bulan</label>
                            <input type="month" name="month_kegiatan" value="{{ request('month_kegiatan', \Carbon\Carbon::now('Asia/Makassar')->format('Y-m')) }}" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        @endif
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-sip-secondary mb-1">Unit Kerja / Bidang</label>
                        <select name="bidang_kegiatan" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                            <option value="">Semua Bidang</option>
                            <option value="Perindustrian" {{ request('bidang_kegiatan') == 'Perindustrian' ? 'selected' : '' }}>Perindustrian</option>
                            <option value="Perdagangan" {{ request('bidang_kegiatan') == 'Perdagangan' ? 'selected' : '' }}>Perdagangan</option>
                            <option value="Sekretariat" {{ request('bidang_kegiatan') == 'Sekretariat' ? 'selected' : '' }}>Sekretariat</option>
                            <option value="Perlindungan Konsumen" {{ request('bidang_kegiatan') == 'Perlindungan Konsumen' ? 'selected' : '' }}>Perlindungan Konsumen</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-sip-secondary mb-1">Status Verifikasi</label>
                        <select name="status_kegiatan" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                            <option value="">Semua Status</option>
                            <option value="disetujui" {{ request('status_kegiatan') == 'disetujui' ? 'selected' : '' }}>Disetujui</option>
                            <option value="menunggu" {{ request('status_kegiatan') == 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                            <option value="ditolak" {{ request('status_kegiatan') == 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="border border-sip-subtle rounded-sip-16 bg-sip-surface overflow-hidden shadow-sip-sm">
                <div class="p-4 border-b border-sip-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-sip-surface">
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-sip-secondary">Tampilkan</span>
                        <select name="per_page_kegiatan" onchange="document.getElementById('reportForm').submit()" class="text-sm bg-sip-surface border border-sip-subtle rounded-sip-8 px-2 py-1.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary cursor-pointer transition">
                            <option value="10" {{ request('per_page_kegiatan', '10') == '10' ? 'selected' : '' }}>10</option>
                            <option value="25" {{ request('per_page_kegiatan') == '25' ? 'selected' : '' }}>25</option>
                            <option value="50" {{ request('per_page_kegiatan') == '50' ? 'selected' : '' }}>50</option>
                            <option value="all" {{ request('per_page_kegiatan') == 'all' ? 'selected' : '' }}>Semua</option>
                        </select>
                        <span class="text-sm text-sip-secondary">entri</span>
                    </div>
                    <div class="relative w-full sm:w-64">
                        <input type="text" name="search_kegiatan" value="{{ request('search_kegiatan') }}" placeholder="Cari kegiatan atau nama..."
                            onkeydown="if(event.key === 'Enter'){ event.preventDefault(); document.getElementById('reportForm').submit(); }"
                            class="w-full h-10 pl-9 pr-3 text-xs bg-sip-surface border border-sip-subtle rounded-sip-12 text-sip-ink placeholder:text-sip-muted focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        <svg class="w-4 h-4 text-sip-muted absolute left-3 top-3 pointer-events-none" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" stroke-width="2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </div>
                </div>
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left divide-y divide-slate-200 text-sm">
                        <thead class="bg-sip-container text-sip-secondary font-semibold border-b border-sip-subtle">
                            @php
                                $sKeg = request('sort_kegiatan', 'date');
                                $dKeg = strtolower(request('dir_kegiatan', 'desc')) === 'asc' ? 'asc' : 'desc';
                            @endphp
                            <tr>
                                <th class="px-4 py-3 text-left">No</th>
                                <th class="px-4 py-3 text-left"><button type="button" onclick="setReportSort('kegiatan', 'employee_name')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Nama Pegawai @if($sKeg === 'employee_name')<span>{{ $dKeg === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                                <th class="px-4 py-3 text-left"><button type="button" onclick="setReportSort('kegiatan', 'date')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Tanggal @if($sKeg === 'date')<span>{{ $dKeg === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                                <th class="px-4 py-3 text-left w-1/3"><button type="button" onclick="setReportSort('kegiatan', 'activity_name')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Uraian Tugas @if($sKeg === 'activity_name')<span>{{ $dKeg === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                                <th class="px-4 py-3 text-left"><button type="button" onclick="setReportSort('kegiatan', 'status')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Status @if($sKeg === 'status')<span>{{ $dKeg === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                            </tr>
                        </thead>
                        <tbody class="bg-sip-surface divide-y divide-slate-100">
                            @forelse($activityReports ?? [] as $idx => $row)
                                <tr class="hover:bg-sip-container/60 transition">
                                    <td class="px-4 py-3 whitespace-nowrap text-sip-muted">{{ (method_exists($activityReports, 'firstItem') && $activityReports->firstItem() !== null) ? ($activityReports->firstItem() + $idx) : ($idx + 1) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap font-bold text-sip-ink">{{ $row->employee_name ?? '-' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sip-secondary">{{ \Carbon\Carbon::parse($row->date ?? now(), 'Asia/Makassar')->locale('id')->isoFormat('DD MMM Y') }}</td>
                                    <td class="px-4 py-3 text-sip-secondary">{{ $row->activity_name ?? ($row->description ?? '-') }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @php $kegSt = strtolower($row->status ?? 'menunggu'); @endphp
                                        <span class="px-2.5 py-1 border {{ $kegSt == 'disetujui' ? 'bg-sip-success-soft text-sip-success-text border-sip-success-border' : ($kegSt == 'ditolak' ? 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border' : 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border') }} rounded-sip-8 font-bold text-xs">
                                            {{ ucwords($row->status ?? 'menunggu') }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-12 text-center text-sip-muted">
                                        <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                                        </svg>
                                        <p class="text-xs font-semibold text-sip-ink">Belum ada data rekapitulasi kegiatan</p>
                                        <p class="text-[11px] text-sip-muted mt-0.5">Terapkan filter periode atau bidang untuk menampilkan data.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="md:hidden divide-y divide-slate-100">
                    @forelse($activityReports ?? [] as $idx => $row)
                        @php $kegStMob = strtolower($row->status ?? 'menunggu'); @endphp
                        <div class="p-3.5 space-y-1.5 bg-sip-surface">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-bold text-sip-ink text-xs truncate">{{ $row->employee_name ?? '-' }}</p>
                                    <p class="text-[11px] text-sip-muted">{{ \Carbon\Carbon::parse($row->date ?? now(), 'Asia/Makassar')->locale('id')->isoFormat('DD MMM Y') }}</p>
                                </div>
                                <span class="shrink-0 px-2.5 py-0.5 border {{ $kegStMob == 'disetujui' ? 'bg-sip-success-soft text-sip-success-text border-sip-success-border' : ($kegStMob == 'ditolak' ? 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border' : 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border') }} rounded-sip-8 font-bold text-xs">{{ ucwords($row->status ?? 'menunggu') }}</span>
                            </div>
                            <p class="text-xs text-sip-secondary">{{ $row->activity_name ?? ($row->description ?? '-') }}</p>
                        </div>
                    @empty
                        <p class="p-6 text-center text-xs text-sip-muted">Belum ada data rekapitulasi kegiatan.</p>
                    @endforelse
                </div>
                <div class="p-4 border-t border-sip-subtle flex flex-col sm:flex-row items-center justify-between gap-4 bg-sip-container">
                    @if(method_exists($activityReports ?? null, 'total'))
                        <p class="text-sm text-sip-secondary text-center sm:text-left">Menampilkan <span class="font-bold text-sip-ink">{{ $activityReports->firstItem() ?? 0 }}</span> hingga <span class="font-bold text-sip-ink">{{ $activityReports->lastItem() ?? 0 }}</span> dari <span class="font-bold text-sip-ink">{{ $activityReports->total() }}</span> data</p>
                        <div class="w-full sm:w-auto overflow-x-auto flex justify-center">{{ $activityReports->links() }}</div>
                    @endif
                </div>
            </div>

            @php
                $kegiatanExportParams = array_merge(request()->all(), [
                    'tab'               => 'kegiatan',
                    'per_page_kegiatan' => request('per_page_kegiatan', '10'),
                    'page_kegiatan'     => method_exists($activityReports ?? null, 'currentPage') ? $activityReports->currentPage() : 1,
                    'sort_kegiatan'     => request('sort_kegiatan', 'date'),
                    'dir_kegiatan'      => request('dir_kegiatan', 'desc'),
                ]);
            @endphp
            <div class="mt-6 flex flex-col sm:flex-row sm:justify-end gap-2.5 sm:gap-3">
                <a href="{{ route('admin.pusat-laporan.export', array_merge($kegiatanExportParams, ['format' => 'excel'])) }}" class="w-full sm:w-auto px-5 py-2.5 bg-sip-surface text-sip-ink border border-sip-subtle rounded-sip-12 text-sm font-bold hover:bg-sip-container-secondary flex items-center justify-center gap-2 shadow-sip-sm transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    Ekspor Excel
                </a>
                <a href="{{ route('admin.pusat-laporan.export', array_merge($kegiatanExportParams, ['format' => 'pdf'])) }}" class="w-full sm:w-auto px-5 py-2.5 bg-sip-primary text-white rounded-sip-12 text-sm font-bold hover:bg-sip-primary-hover active:bg-sip-primary-active flex items-center justify-center gap-2 shadow-sip-sm transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    Ekspor PDF
                </a>
            </div>
        </div>

        <!-- ==============================
             TAB: LAPORAN SP
             ============================== -->
        <div id="tab-sp" class="report-tab-content {{ ($activeTab ?? 'absensi') === 'sp' ? 'block' : 'hidden' }} animate-[fadeInUp_0.3s_ease-out]">
            <div class="mb-6 bg-sip-container p-4 sm:p-5 rounded-sip-16 border border-sip-subtle">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                    <div>
                        <label class="block text-xs font-bold text-sip-secondary mb-1">Periode Filter</label>
                        <select id="filter-periode-sp" name="periode_sp" onchange="toggleFilterType('sp')" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                            <option value="bulanan" {{ request('periode_sp') == 'bulanan' ? 'selected' : '' }}>Bulanan</option>
                            <option value="tahunan" {{ request('periode_sp', 'tahunan') == 'tahunan' ? 'selected' : '' }}>Tahunan</option>
                            <option value="rentang" {{ request('periode_sp') == 'rentang' ? 'selected' : '' }}>Rentang Waktu</option>
                        </select>
                    </div>
                    <div id="input-waktu-sp">
                        @if(request('periode_sp', 'tahunan') == 'tahunan')
                            <label class="block text-xs font-bold text-sip-secondary mb-1">Tahun</label>
                            <select name="year_sp" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                                @for($y=date('Y')+1; $y>=2020; $y--)
                                <option value="{{$y}}" {{ request('year_sp', date('Y')) == $y ? 'selected' : '' }}>{{$y}}</option>
                                @endfor
                            </select>
                        @elseif(request('periode_sp') == 'rentang')
                            <label class="block text-xs font-bold text-sip-secondary mb-1">Rentang Tanggal</label>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                <input type="date" name="start_date_sp" value="{{ request('start_date_sp') }}" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-2.5 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition" title="Mulai">
                                <span class="text-sip-muted text-xs font-medium text-center sm:text-left shrink-0">s/d</span>
                                <input type="date" name="end_date_sp" value="{{ request('end_date_sp') }}" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-2.5 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition" title="Selesai">
                            </div>
                        @else
                            <label class="block text-xs font-bold text-sip-secondary mb-1">Bulan</label>
                            <input type="month" name="month_sp" value="{{ request('month_sp', \Carbon\Carbon::now('Asia/Makassar')->format('Y-m')) }}" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        @endif
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-sip-secondary mb-1">Unit Kerja / Bidang</label>
                        <select name="bidang_sp" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                            <option value="">Semua Bidang</option>
                            <option value="Perindustrian" {{ request('bidang_sp') == 'Perindustrian' ? 'selected' : '' }}>Perindustrian</option>
                            <option value="Perdagangan" {{ request('bidang_sp') == 'Perdagangan' ? 'selected' : '' }}>Perdagangan</option>
                            <option value="Sekretariat" {{ request('bidang_sp') == 'Sekretariat' ? 'selected' : '' }}>Sekretariat</option>
                            <option value="Perlindungan Konsumen" {{ request('bidang_sp') == 'Perlindungan Konsumen' ? 'selected' : '' }}>Perlindungan Konsumen</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-sip-secondary mb-1">Tingkat SP</label>
                        <select name="tingkat_sp" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                            <option value="">Semua SP</option>
                            <option value="sp1" {{ request('tingkat_sp') == 'sp1' ? 'selected' : '' }}>Surat Peringatan 1</option>
                            <option value="sp2" {{ request('tingkat_sp') == 'sp2' ? 'selected' : '' }}>Surat Peringatan 2</option>
                            <option value="sp3" {{ request('tingkat_sp') == 'sp3' ? 'selected' : '' }}>Surat Peringatan 3</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="border border-sip-subtle rounded-sip-16 bg-sip-surface overflow-hidden shadow-sip-sm">
                <div class="p-4 border-b border-sip-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-sip-surface">
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-sip-secondary">Tampilkan</span>
                        <select name="per_page_sp" onchange="document.getElementById('reportForm').submit()" class="text-sm bg-sip-surface border border-sip-subtle rounded-sip-8 px-2 py-1.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary cursor-pointer transition">
                            <option value="10" {{ request('per_page_sp', '10') == '10' ? 'selected' : '' }}>10</option>
                            <option value="25" {{ request('per_page_sp') == '25' ? 'selected' : '' }}>25</option>
                            <option value="50" {{ request('per_page_sp') == '50' ? 'selected' : '' }}>50</option>
                            <option value="all" {{ request('per_page_sp') == 'all' ? 'selected' : '' }}>Semua</option>
                        </select>
                        <span class="text-sm text-sip-secondary">entri</span>
                    </div>
                    <div class="relative w-full sm:w-64">
                        <input type="text" name="search_sp" value="{{ request('search_sp') }}" placeholder="Cari nama atau No. SP..."
                            onkeydown="if(event.key === 'Enter'){ event.preventDefault(); document.getElementById('reportForm').submit(); }"
                            class="w-full h-10 pl-9 pr-3 text-xs bg-sip-surface border border-sip-subtle rounded-sip-12 text-sip-ink placeholder:text-sip-muted focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        <svg class="w-4 h-4 text-sip-muted absolute left-3 top-3 pointer-events-none" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" stroke-width="2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </div>
                </div>
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left divide-y divide-slate-200 text-sm">
                        <thead class="bg-sip-container text-sip-secondary font-semibold border-b border-sip-subtle">
                            @php
                                $sSp = request('sort_sp', 'date_issued');
                                $dSp = strtolower(request('dir_sp', 'desc')) === 'asc' ? 'asc' : 'desc';
                            @endphp
                            <tr>
                                <th class="px-4 py-3 text-left">No</th>
                                <th class="px-4 py-3 text-left"><button type="button" onclick="setReportSort('sp', 'employee_name')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Nama Pegawai @if($sSp === 'employee_name')<span>{{ $dSp === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                                <th class="px-4 py-3 text-left"><button type="button" onclick="setReportSort('sp', 'department')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Bidang @if($sSp === 'department')<span>{{ $dSp === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                                <th class="px-4 py-3 text-left"><button type="button" onclick="setReportSort('sp', 'sp_level')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Tingkat SP @if($sSp === 'sp_level')<span>{{ $dSp === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                                <th class="px-4 py-3 text-left"><button type="button" onclick="setReportSort('sp', 'letter_number')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Nomor Surat @if($sSp === 'letter_number')<span>{{ $dSp === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                                <th class="px-4 py-3 text-left"><button type="button" onclick="setReportSort('sp', 'date_issued')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Tanggal Terbit @if($sSp === 'date_issued')<span>{{ $dSp === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                                <th class="px-4 py-3 text-left"><button type="button" onclick="setReportSort('sp', 'status')" class="font-semibold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Status @if($sSp === 'status')<span>{{ $dSp === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                                <th class="px-4 py-3 text-center">Dokumen SP</th>
                            </tr>
                        </thead>
                        <tbody class="bg-sip-surface divide-y divide-slate-100">
                            @forelse($spReports ?? [] as $idx => $row)
                                @php $spLvlUpper = strtoupper((string) ($row->sp_level ?? 'SP-1')); @endphp
                                <tr class="hover:bg-sip-container/60 transition">
                                    <td class="px-4 py-3 whitespace-nowrap text-sip-muted">{{ (method_exists($spReports, 'firstItem') && $spReports->firstItem() !== null) ? ($spReports->firstItem() + $idx) : ($idx + 1) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="font-bold text-sip-ink">{{ $row->employee_name ?? '-' }}</div>
                                        <div class="text-[11px] text-sip-muted">NIP: {{ $row->nip ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sip-secondary">{{ $row->department ?? '-' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="px-2.5 py-1 border {{ in_array($spLvlUpper, ['SP3', 'SP-3', 'SP 3']) ? 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border' : (in_array($spLvlUpper, ['SP2', 'SP-2', 'SP 2']) ? 'bg-orange-100 text-orange-800 border-orange-200' : 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border') }} rounded-sip-8 font-bold text-xs">
                                            {{ $spLvlUpper }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap tabular-nums text-xs font-semibold text-sip-ink">{{ $row->letter_number ?? '-' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sip-secondary">{{ \Carbon\Carbon::parse($row->date_issued ?? now())->locale('id')->isoFormat('DD MMM Y') }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="px-2.5 py-1 bg-sip-success-soft text-sip-success-text border border-sip-success-border rounded-full font-bold text-xs">{{ $row->status ?? 'Terbit' }}</span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-center space-x-1.5">
                                        @if(!empty($row->id) && !empty($row->letter_number))
                                            <a href="{{ route('admin.surat-peringatan.pdf', $row->id) }}" target="_blank" class="px-2.5 py-1 bg-sip-container-secondary text-sip-ink border border-sip-subtle hover:bg-slate-200 rounded-sip-8 text-xs font-semibold transition cursor-pointer">Unduh PDF</a>
                                        @else
                                            <span class="text-xs text-sip-muted italic">Draf</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-12 text-center text-sip-muted">
                                        <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                        </svg>
                                        <p class="text-xs font-semibold text-sip-ink">Belum ada data rekapitulasi Surat Peringatan</p>
                                        <p class="text-[11px] text-sip-muted mt-0.5">Tidak ditemukan penerbitan SP pada periode ini.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="md:hidden divide-y divide-slate-100">
                    @forelse($spReports ?? [] as $idx => $row)
                        @php $spLvlUpperMob = strtoupper((string) ($row->sp_level ?? 'SP-1')); @endphp
                        <div class="p-3.5 space-y-2 bg-sip-surface">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-bold text-sip-ink text-xs truncate">{{ $row->employee_name ?? '-' }}</p>
                                    <p class="text-[11px] text-sip-muted tabular-nums">NIP: {{ $row->nip ?? '-' }}</p>
                                </div>
                                <span class="shrink-0 px-2.5 py-0.5 border {{ in_array($spLvlUpperMob, ['SP3', 'SP-3', 'SP 3']) ? 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border' : (in_array($spLvlUpperMob, ['SP2', 'SP-2', 'SP 2']) ? 'bg-orange-100 text-orange-800 border-orange-200' : 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border') }} rounded-sip-8 font-bold text-xs">{{ $spLvlUpperMob }}</span>
                            </div>
                            <div class="text-xs text-sip-secondary space-y-0.5">
                                <p>{{ $row->department ?? '-' }} &bull; {{ \Carbon\Carbon::parse($row->date_issued ?? now())->locale('id')->isoFormat('DD MMM Y') }}</p>
                                <p class="tabular-nums text-[11px] text-sip-ink">No: {{ $row->letter_number ?? 'Draf' }}</p>
                            </div>
                            @if(!empty($row->id) && !empty($row->letter_number))
                                <a href="{{ route('admin.surat-peringatan.pdf', $row->id) }}" target="_blank" class="inline-block px-3 py-1 bg-sip-container-secondary text-sip-ink border border-sip-subtle hover:bg-slate-200 rounded-sip-8 text-xs font-semibold">Unduh PDF</a>
                            @endif
                        </div>
                    @empty
                        <p class="p-6 text-center text-xs text-sip-muted">Belum ada data rekapitulasi Surat Peringatan.</p>
                    @endforelse
                </div>
                <div class="p-4 border-t border-sip-subtle flex flex-col sm:flex-row items-center justify-between gap-4 bg-sip-container">
                    @if(method_exists($spReports ?? null, 'total'))
                        <p class="text-sm text-sip-secondary text-center sm:text-left">Menampilkan <span class="font-bold text-sip-ink">{{ $spReports->firstItem() ?? 0 }}</span> hingga <span class="font-bold text-sip-ink">{{ $spReports->lastItem() ?? 0 }}</span> dari <span class="font-bold text-sip-ink">{{ $spReports->total() }}</span> data</p>
                        <div class="w-full sm:w-auto overflow-x-auto flex justify-center">{{ $spReports->links() }}</div>
                    @endif
                </div>
            </div>

            @php
                $spExportParams = array_merge(request()->all(), [
                    'tab'         => 'sp',
                    'per_page_sp' => request('per_page_sp', '10'),
                    'page_sp'     => method_exists($spReports ?? null, 'currentPage') ? $spReports->currentPage() : 1,
                    'sort_sp'     => request('sort_sp', 'date_issued'),
                    'dir_sp'      => request('dir_sp', 'desc'),
                ]);
            @endphp
            <div class="mt-6 flex flex-col sm:flex-row sm:justify-end gap-2.5 sm:gap-3">
                <a href="{{ route('admin.pusat-laporan.export', array_merge($spExportParams, ['format' => 'excel'])) }}" class="w-full sm:w-auto px-5 py-2.5 bg-sip-surface text-sip-ink border border-sip-subtle rounded-sip-12 text-sm font-bold hover:bg-sip-container-secondary flex items-center justify-center gap-2 shadow-sip-sm transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    Ekspor Excel
                </a>
                <a href="{{ route('admin.pusat-laporan.export', array_merge($spExportParams, ['format' => 'pdf'])) }}" class="w-full sm:w-auto px-5 py-2.5 bg-sip-primary text-white rounded-sip-12 text-sm font-bold hover:bg-sip-primary-hover active:bg-sip-primary-active flex items-center justify-center gap-2 shadow-sip-sm transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    Ekspor PDF
                </a>
            </div>
        </div>
        </form>

        <!-- Script for Tab Logic & Filter Dynamics -->
        <script>
            function openReportTab(tabId) {
                document.querySelectorAll('.report-tab-content').forEach(el => {
                    el.classList.add('hidden');
                    el.classList.remove('block');
                });
                document.querySelectorAll('.report-tab-btn').forEach(el => {
                    el.classList.remove('active', 'text-sip-primary', 'border-sip-primary', 'font-bold');
                    el.classList.add('text-sip-muted', 'border-transparent', 'font-medium');
                });
                
                document.getElementById(tabId).classList.remove('hidden');
                document.getElementById(tabId).classList.add('block');
                
                const activeBtn = document.getElementById('btn-' + tabId);
                if(activeBtn) {
                    activeBtn.classList.add('active', 'text-sip-primary', 'border-sip-primary', 'font-bold');
                    activeBtn.classList.remove('text-sip-muted', 'border-transparent', 'font-medium');
                }

                const cleanTab = tabId.replace('tab-', '');
                const tabInput = document.getElementById('activeTabInput');
                if (tabInput) tabInput.value = cleanTab;

                try {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', cleanTab);
                    window.history.replaceState({}, '', url.toString());
                } catch (e) {}
            }

            function toggleFilterType(tabName) {
                const selectElement = document.getElementById(`filter-periode-${tabName}`);
                const container = document.getElementById(`input-waktu-${tabName}`);
                const val = selectElement.value;
                
                let html = '';
                if (val === 'bulanan') {
                    html = `
                        <label class="block text-xs font-bold text-sip-secondary mb-1">Bulan</label>
                        <input type="month" name="month_${tabName}" value="{{ \Carbon\Carbon::now('Asia/Makassar')->format('Y-m') }}" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                    `;
                } else if (val === 'tahunan') {
                    let yearOptions = '';
                    let currentYear = new Date().getFullYear();
                    for(let y = currentYear + 1; y >= 2020; y--) {
                        yearOptions += `<option value="${y}" ${y === currentYear ? 'selected' : ''}>${y}</option>`;
                    }
                    html = `
                        <label class="block text-xs font-bold text-sip-secondary mb-1">Tahun</label>
                        <select name="year_${tabName}" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                            ${yearOptions}
                        </select>
                    `;
                } else if (val === 'rentang') {
                    html = `
                        <label class="block text-xs font-bold text-sip-secondary mb-1">Rentang Tanggal</label>
                        <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                            <input type="date" name="start_date_${tabName}" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-2.5 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition" title="Mulai">
                            <span class="text-sip-muted text-xs font-medium text-center sm:text-left shrink-0">s/d</span>
                            <input type="date" name="end_date_${tabName}" onchange="document.getElementById('reportForm').submit()" class="w-full text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 px-2.5 py-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition" title="Selesai">
                        </div>
                    `;
                }
                
                container.innerHTML = html;
                const tabInput = document.getElementById('activeTabInput');
                if (tabInput) tabInput.value = tabName;
                document.getElementById('reportForm').submit();
            }

            function setReportSort(tabName, column) {
                const sortInput = document.getElementById(`sort-${tabName}`);
                const dirInput = document.getElementById(`dir-${tabName}`);
                if (!sortInput || !dirInput) return;

                if (sortInput.value === column) {
                    dirInput.value = dirInput.value === 'asc' ? 'desc' : 'asc';
                } else {
                    sortInput.value = column;
                    dirInput.value = (column === 'date' || column === 'date_issued' || column === 'ikp_score' || column === 'total_hadir') ? 'desc' : 'asc';
                }

                const tabInput = document.getElementById('activeTabInput');
                if (tabInput) tabInput.value = tabName;
                document.getElementById('reportForm').submit();
            }

            document.getElementById('reportForm').addEventListener('submit', function(e) {
                const visibleTab = document.querySelector('.report-tab-content:not(.hidden)');
                if (visibleTab) {
                    const cleanTab = visibleTab.id.replace('tab-', '');
                    const tabInput = document.getElementById('activeTabInput');
                    if (tabInput) tabInput.value = cleanTab;
                }
            });
        </script>
    </div>
</div>

@endsection
