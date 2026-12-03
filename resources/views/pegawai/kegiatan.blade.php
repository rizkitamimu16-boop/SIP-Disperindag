@extends('layouts.pegawai')

@section('title', 'Laporan Kegiatan - Panel Pegawai')

@section('header_title', 'Laporan Kegiatan Harian')
@section('header_subtitle', 'Rekapitulasi seluruh pekerjaan harian dan tugas dinas')

@section('content')
@if ($errors->any())
<div class="mb-5 p-4 rounded-sip-16 bg-sip-danger-soft border border-sip-danger-border text-sip-danger-text text-xs space-y-1">
    <p class="font-bold">Terjadi kesalahan pada input formulir:</p>
    <ul class="list-disc list-inside space-y-0.5">
        @foreach ($errors->all() as $err)
            <li>{{ $err }}</li>
        @endforeach
    </ul>
</div>
@endif

<!-- Header Banner Laporan Kegiatan & Tombol Popup Lapor -->
<div
    class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle p-5 shadow-sip-md flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
    <div>
        <div
            class="inline-flex items-center space-x-2 px-2.5 py-0.5 rounded-full bg-sip-primary-soft text-sip-primary-hover text-xs font-semibold mb-1 border border-sip-primary-border">
            <span class="w-1.5 h-1.5 rounded-full bg-sip-primary"></span>
            <span>Bobot Produktivitas {{ floatval($pengaturan->bobot_produktivitas ?? 25) }}%</span>
        </div>
        <h2 class="font-display text-lg font-bold text-sip-ink">Daftar Laporan Kegiatan Harian</h2>
        <p class="text-xs text-sip-muted mt-0.5">Rekapitulasi seluruh pekerjaan harian, tugas dinas, dan
            verifikasi atasan</p>
    </div>

    <!-- Tombol Lapor Kegiatan Langsung Pop Up -->
    <button type="button" onclick="openKegiatanModal()"
        class="inline-flex items-center justify-center space-x-2 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white px-5 py-2.5 rounded-sip-12 text-xs sm:text-sm font-semibold shadow-sip-sm transition active:scale-98 cursor-pointer shrink-0">
        <svg class="w-4 h-4 text-sip-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"
            stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
        </svg>
        <span>Tambah / Lapor Kegiatan</span>
    </button>
</div>

<!-- 4 Statistik Ringkasan Kegiatan -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4 mb-6 font-display">
    <div class="bg-sip-surface p-4 rounded-sip-16 border border-sip-subtle shadow-sip-md">
        <span class="text-[11px] font-bold text-sip-muted uppercase tracking-wider">Total Laporan Bulan
            Ini</span>
        <div class="mt-2 flex items-baseline space-x-2">
            <span class="text-2xl font-extrabold text-sip-ink">{{ $totalLaporan ?? 0 }}</span>
            <span
                class="font-sans text-xs font-semibold text-sip-success-text bg-sip-success-soft border border-sip-success-border px-2 py-0.5 rounded-full">{{ $persenTargetLaporan ?? '100%' }}
                Target</span>
        </div>
        <p class="text-[11px] text-sip-muted mt-1">{{ $totalLaporan ?? 0 }} dari {{ $targetHariKerja ?? 22 }} hari kerja aktif</p>
    </div>

    <div class="bg-sip-surface p-4 rounded-sip-16 border border-sip-subtle shadow-sip-md">
        <span class="text-[11px] font-bold text-sip-muted uppercase tracking-wider">Disetujui
            Atasan</span>
        <div class="mt-2 flex items-baseline space-x-2">
            <span class="text-2xl font-extrabold text-emerald-600">{{ $disetujuiCount ?? 0 }}</span>
            <span
                class="font-sans text-xs font-semibold text-sip-success-text bg-sip-success-soft border border-sip-success-border px-2 py-0.5 rounded-full">Terverifikasi</span>
        </div>
        <p class="text-[11px] text-sip-muted mt-1">Sesuai uraian output dinas</p>
    </div>

    <div class="bg-sip-surface p-4 rounded-sip-16 border border-sip-subtle shadow-sip-md">
        <span class="text-[11px] font-bold text-sip-muted uppercase tracking-wider">Menunggu
            Review</span>
        <div class="mt-2 flex items-baseline space-x-2">
            <span class="text-2xl font-extrabold text-amber-600">{{ $menungguReviewCount ?? 0 }}</span>
            <span class="font-sans text-xs font-semibold text-sip-warning-text bg-sip-warning-soft border border-sip-warning-border px-2.5 py-1 rounded-full">Belum Dinilai</span>
        </div>
        <p class="text-[11px] text-sip-muted mt-1">Menunggu paraf subkoordinator</p>
    </div>

    <div class="bg-sip-surface p-4 rounded-sip-16 border border-sip-subtle shadow-sip-md">
        <span class="text-[11px] font-bold text-sip-muted uppercase tracking-wider">Nilai
            Produktivitas</span>
        <div class="mt-2 flex items-baseline space-x-2">
            <span class="text-2xl font-extrabold text-sip-primary">{{ $nilaiProduktivitas ?? '0.0' }}</span>
            <span class="font-sans text-xs font-semibold text-sip-primary-hover bg-sip-primary-soft border border-sip-primary-border px-2 py-0.5 rounded-full">{{ $poinProduktivitas ?? '0.0' }}
                Poin</span>
        </div>
        <p class="text-[11px] text-sip-muted mt-1">Bobot {{ floatval($pengaturan->bobot_produktivitas ?? 25) }}% maksimal dihitung</p>
    </div>
</div>

<!-- Filter & Pencarian List Kegiatan -->
<form id="pegawaiKegiatanFilterForm" action="{{ route('pegawai.kegiatan') }}" method="GET" class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle p-4 shadow-sip-md flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mb-4">
    <input type="hidden" name="sort" id="pegawaiKegiatanSort" value="{{ request('sort', 'tanggal') }}">
    <input type="hidden" name="dir" id="pegawaiKegiatanDir" value="{{ request('dir', 'desc') }}">
    <div class="relative flex-1 w-full lg:max-w-md">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama pekerjaan atau kegiatan..." onchange="this.form.submit()"
            class="w-full text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 pl-9 pr-4 py-2.5 text-sip-ink placeholder:text-sip-muted focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
        <svg class="w-4 h-4 text-sip-muted absolute left-3 top-3" fill="none" stroke="currentColor"
            viewBox="0 0 24 24" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round"
                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
    </div>

    <div class="flex flex-wrap items-center sm:justify-end gap-2 w-full lg:w-auto">
        <input type="month" name="month" value="{{ $validMonth ?? \Carbon\Carbon::now('Asia/Makassar')->format('Y-m') }}" onchange="this.form.submit()"
            class="w-full sm:w-auto text-xs font-semibold bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
        <select name="status" onchange="this.form.submit()"
            class="w-full sm:w-auto text-xs font-semibold bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2 text-sip-secondary focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
            <option value="semua">Semua Status</option>
            <option value="Disetujui" {{ request('status') == 'Disetujui' ? 'selected' : '' }}>Disetujui</option>
            <option value="Menunggu Review" {{ request('status') == 'Menunggu Review' ? 'selected' : '' }}>Menunggu Review</option>
            <option value="Ditolak" {{ request('status') == 'Ditolak' ? 'selected' : '' }}>Ditolak</option>
        </select>
        <select name="per_page" onchange="this.form.submit()"
            class="w-full sm:w-auto text-xs font-semibold bg-sip-surface border border-sip-subtle rounded-sip-12 px-3 py-2 text-sip-secondary focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
            <option value="10" {{ request('per_page', '25') == '10' ? 'selected' : '' }}>10 entri</option>
            <option value="25" {{ request('per_page', '25') == '25' ? 'selected' : '' }}>25 entri</option>
            <option value="50" {{ request('per_page', '25') == '50' ? 'selected' : '' }}>50 entri</option>
            <option value="all" {{ request('per_page', '25') == 'all' ? 'selected' : '' }}>Semua</option>
        </select>
        @php
            $pegKegExportParams = array_merge(request()->query(), [
                'per_page' => request('per_page', '25'),
                'page'     => method_exists($activities ?? null, 'currentPage') ? $activities->currentPage() : 1,
                'sort'     => request('sort', 'tanggal'),
                'dir'      => request('dir', 'desc'),
            ]);
        @endphp
        <a href="{{ route('pegawai.kegiatan.export', $pegKegExportParams) }}"
            class="w-full sm:w-auto shrink-0 text-xs font-semibold bg-sip-container-secondary hover:bg-slate-200 border border-sip-subtle text-sip-secondary hover:text-sip-ink px-3 py-2 rounded-sip-12 transition cursor-pointer flex items-center justify-center space-x-1.5">
            <svg class="w-3.5 h-3.5 text-sip-muted shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            <span>Ekspor PDF</span>
        </a>
    </div>
</form>

<div class="mb-3">
    <p class="text-xs text-sip-primary-hover bg-sip-primary-soft p-2.5 rounded-sip-12 border border-sip-primary-border block sm:inline-block font-medium">Merupakan sumber data produktivitas dan bukti verifikasi untuk penilaian kualitas kerja.</p>
</div>
<!-- Tabel List Kegiatan Lengkap -->
<div class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md overflow-hidden mb-6">
    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs text-sip-secondary">
            <thead class="bg-sip-container text-sip-secondary font-bold border-b border-sip-subtle">
                @php
                    $sPegKeg = request('sort', 'tanggal');
                    $dPegKeg = strtolower(request('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
                @endphp
                <tr>
                    <th class="p-3.5"><button type="button" onclick="setPegawaiKegiatanSort('tanggal')" class="font-bold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Tanggal &amp; Waktu @if($sPegKeg === 'tanggal')<span>{{ $dPegKeg === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                    <th class="p-3.5"><button type="button" onclick="setPegawaiKegiatanSort('nama_kegiatan')" class="font-bold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Nama Pekerjaan / Kegiatan @if($sPegKeg === 'nama_kegiatan')<span>{{ $dPegKeg === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                    <th class="p-3.5">Deskripsi Hasil Pekerjaan</th>
                    <th class="p-3.5 text-center">Dokumentasi</th>
                    <th class="p-3.5"><button type="button" onclick="setPegawaiKegiatanSort('status_verifikasi')" class="font-bold hover:text-sip-primary cursor-pointer inline-flex items-center gap-1">Status Penilaian @if($sPegKeg === 'status_verifikasi')<span>{{ $dPegKeg === 'asc' ? '↑' : '↓' }}</span>@endif</button></th>
                    <th class="p-3.5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100" id="tabelKegiatanBody">
                @forelse($activities ?? [] as $rep)
                    <tr id="kegiatanRow-{{ $rep->id }}" class="even:bg-sip-container/40 hover:bg-sip-primary-soft/25 transition {{ (int) request('detail') === (int) $rep->id ? 'bg-sip-danger-soft/50 ring-1 ring-inset ring-sip-danger-border' : (strtolower($rep->status_verifikasi) == 'menunggu review' ? 'bg-sip-warning-soft/20' : '') }}">
                        <td class="p-3.5 font-medium whitespace-nowrap">
                            <p class="font-bold text-sip-ink">{{ \Carbon\Carbon::parse($rep->tanggal)->locale('id')->isoFormat('DD MMM Y (ddd)') }}</p>
                            <p class="text-[11px] text-sip-muted">{{ $rep->waktu_kirim_formatted }} WITA</p>
                        </td>
                        <td class="p-3.5">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-bold text-sip-ink block">{{ $rep->nama_kegiatan ?? '-' }}</span>
                                @if($rep->is_tugas_lapangan)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">
                                        Tugas Lapangan
                                    </span>
                                @endif
                            </div>
                            <span class="text-[11px] text-sip-muted">{{ $employee->bidang ?? '-' }}</span>
                        </td>
                        <td class="p-3.5 max-w-xs">
                            <p class="truncate font-medium text-sip-secondary" title="{{ $rep->deskripsi ?? '' }}">
                                {{ $rep->deskripsi ?? '-' }}
                            </p>
                            @if(!empty($rep->catatan_kualitas))
                                @php $isRejectedNote = ($rep->status_verifikasi ?? '') === 'Ditolak'; @endphp
                                <div class="mt-1 text-[10px] px-2 py-1 rounded-sip-8 border max-w-xs {{ $isRejectedNote ? 'text-sip-danger-text bg-sip-danger-soft border-sip-danger-border' : 'text-sip-primary-hover bg-sip-primary-soft border-sip-primary-border' }}">
                                    <span class="font-bold">{{ $isRejectedNote ? 'Alasan Penolakan:' : 'Feedback Admin:' }}</span> {{ $rep->catatan_kualitas }}
                                </div>
                            @endif
                        </td>
                        <td class="p-3.5 text-center whitespace-nowrap">
                            <div class="inline-flex items-center space-x-1.5">
                                @if(!empty($rep->foto_url))
                                    <button type="button" onclick="openFotoLaporanModal('{{ addslashes($rep->nama_kegiatan) }}', '{{ $rep->foto_url }}')" class="inline-flex items-center space-x-1 px-2 py-1 rounded-sip-8 bg-sip-primary-soft text-sip-primary-hover text-[11px] font-semibold border border-sip-primary-border hover:bg-blue-100 transition cursor-pointer" title="Lihat Foto Kegiatan">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>Foto</span>
                                    </button>
                                @endif
                                @if(!empty($rep->surat_tugas_url))
                                    <button type="button" onclick="openFotoLaporanModal('Surat Tugas: {{ addslashes($rep->nama_kegiatan) }}', '{{ $rep->surat_tugas_url }}')" class="inline-flex items-center space-x-1 px-2 py-1 rounded-sip-8 bg-sip-success-soft text-sip-success-text text-[11px] font-semibold border border-sip-success-border hover:bg-emerald-100 transition cursor-pointer" title="Lihat Surat Tugas (SPT)">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                        <span>SPT</span>
                                    </button>
                                @endif
                                @if(empty($rep->foto_url) && empty($rep->surat_tugas_url))
                                    <span class="text-sip-muted text-[11px]">-</span>
                                @endif
                            </div>
                        </td>
                        <td class="p-3.5 whitespace-nowrap">
                            @if(strtolower($rep->status_verifikasi ?? '') === 'disetujui')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-success-soft text-sip-success-text border border-sip-success-border">
                                    Disetujui
                                </span>
                            @elseif(strtolower($rep->status_verifikasi ?? '') == 'menunggu review')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5 animate-pulse"></span>
                                    Menunggu Review
                                </span>
                            @elseif(strtolower($rep->status_verifikasi ?? '') == 'ditolak')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-danger-soft text-sip-danger-text border border-sip-danger-border">
                                    Ditolak
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sip-success-soft text-sip-success-text border border-sip-success-border">
                                    Disetujui
                                </span>
                            @endif
                        </td>
                        <td class="p-3.5 text-center whitespace-nowrap">
                            <div class="inline-flex items-center space-x-1.5">
                                <button type="button"
                                    id="btnDetailKegiatan-{{ $rep->id }}"
                                    data-id="{{ $rep->id }}"
                                    data-nama="{{ $rep->nama_kegiatan }}"
                                    data-tanggal="{{ \Carbon\Carbon::parse($rep->tanggal)->locale('id')->isoFormat('dddd, D MMMM Y') }}"
                                    data-waktu="{{ $rep->waktu_kirim_formatted }} WITA"
                                    data-deskripsi="{{ $rep->deskripsi }}"
                                    data-status="{{ $rep->status_verifikasi ?? 'Menunggu Review' }}"
                                    data-prod="{{ $rep->nilai_produktivitas ?? 0 }}"
                                    data-kual="{{ $rep->nilai_kualitas ?? '' }}"
                                    data-catatan="{{ $rep->catatan_kualitas ?? '' }}"
                                    data-foto="{{ $rep->foto_url ?? '' }}"
                                    data-surat="{{ $rep->surat_tugas_url ?? '' }}"
                                    onclick="openDetailKegiatanModal(this)"
                                    class="inline-flex items-center space-x-1 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary hover:text-sip-ink border border-sip-subtle font-bold cursor-pointer px-2.5 py-1 rounded-sip-8 transition">
                                    <span>Detail</span>
                                </button>
                                @if(($rep->status_verifikasi ?? '') === 'Ditolak')
                                <button type="button"
                                    data-id="{{ $rep->id }}"
                                    data-nama="{{ $rep->nama_kegiatan }}"
                                    data-deskripsi="{{ $rep->deskripsi }}"
                                    data-catatan="{{ $rep->catatan_kualitas ?? '' }}"
                                    onclick="openRevisiKegiatanModal(this)"
                                    class="px-2.5 py-1 rounded-sip-8 bg-sip-warning-soft hover:bg-amber-100 text-sip-warning-text border border-sip-warning-border font-bold text-[11px] cursor-pointer transition">
                                    Perbaiki &amp; Ajukan Ulang
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="p-12 text-center text-sip-muted">
                            <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            <p class="text-xs font-semibold text-sip-ink">Belum ada laporan kegiatan</p>
                            <p class="text-[11px] text-sip-muted mt-1">Klik tombol "+ Tambah / Lapor Kegiatan" di atas untuk mengisi laporan harian Anda.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Tampilan Kartu Mobile Kegiatan (< md) -->
    <div class="md:hidden p-3 sm:p-4 space-y-3 bg-sip-container">
        @forelse($activities ?? [] as $rep)
            <div class="p-4 rounded-sip-16 border border-sip-subtle shadow-sip-sm space-y-3 {{ (int) request('detail') === (int) $rep->id ? 'bg-sip-danger-soft/60 ring-1 ring-sip-danger-border border-sip-danger-border' : 'bg-sip-surface' }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-bold text-sip-ink text-xs tabular-nums">{{ \Carbon\Carbon::parse($rep->tanggal)->locale('id')->isoFormat('DD MMM Y (ddd)') }}</p>
                        <p class="text-[11px] text-sip-muted">{{ $rep->waktu_kirim_formatted }} WITA</p>
                    </div>
                    <div class="shrink-0">
                        @if(strtolower($rep->status_verifikasi ?? '') === 'disetujui')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sip-success-soft text-sip-success-text border border-sip-success-border">Disetujui</span>
                        @elseif(strtolower($rep->status_verifikasi ?? '') == 'menunggu review')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">Menunggu Review</span>
                        @elseif(strtolower($rep->status_verifikasi ?? '') == 'ditolak')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sip-danger-soft text-sip-danger-text border border-sip-danger-border">Ditolak</span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sip-success-soft text-sip-success-text border border-sip-success-border">Disetujui</span>
                        @endif
                    </div>
                </div>

                <div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <h4 class="font-bold text-sm text-sip-ink">{{ $rep->nama_kegiatan ?? '-' }}</h4>
                        @if($rep->is_tugas_lapangan)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border">Tugas Lapangan</span>
                        @endif
                    </div>
                    <p class="text-xs text-sip-secondary mt-1.5 leading-relaxed break-words">{{ $rep->deskripsi ?? '-' }}</p>
                    @if(!empty($rep->catatan_kualitas))
                        @php $isRejectedNote = ($rep->status_verifikasi ?? '') === 'Ditolak'; @endphp
                        <div class="mt-2 text-xs px-2.5 py-2 rounded-sip-8 border {{ $isRejectedNote ? 'text-sip-danger-text bg-sip-danger-soft border-sip-danger-border' : 'text-sip-primary-hover bg-sip-primary-soft border-sip-primary-border' }}">
                            <span class="font-bold">{{ $isRejectedNote ? 'Alasan Penolakan:' : 'Feedback Admin:' }}</span> {{ $rep->catatan_kualitas }}
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <div class="flex items-center gap-2">
                        @if(!empty($rep->foto_url))
                            <button type="button" onclick="openFotoLaporanModal('{{ addslashes($rep->nama_kegiatan) }}', '{{ $rep->foto_url }}')" class="px-2.5 py-1.5 rounded-sip-8 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary hover:text-sip-ink text-xs font-semibold border border-sip-subtle cursor-pointer transition">Foto</button>
                        @endif
                        @if(!empty($rep->surat_tugas_url))
                            <button type="button" onclick="openFotoLaporanModal('Surat Tugas: {{ addslashes($rep->nama_kegiatan) }}', '{{ $rep->surat_tugas_url }}')" class="px-2.5 py-1.5 rounded-sip-8 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary hover:text-sip-ink text-xs font-semibold border border-sip-subtle cursor-pointer transition">SPT</button>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button"
                            data-id="{{ $rep->id }}"
                            data-nama="{{ $rep->nama_kegiatan }}"
                            data-tanggal="{{ \Carbon\Carbon::parse($rep->tanggal)->locale('id')->isoFormat('dddd, D MMMM Y') }}"
                            data-waktu="{{ $rep->waktu_kirim_formatted }} WITA"
                            data-deskripsi="{{ $rep->deskripsi }}"
                            data-status="{{ $rep->status_verifikasi ?? 'Menunggu Review' }}"
                            data-prod="{{ $rep->nilai_produktivitas ?? 0 }}"
                            data-kual="{{ $rep->nilai_kualitas ?? '' }}"
                            data-catatan="{{ $rep->catatan_kualitas ?? '' }}"
                            data-foto="{{ $rep->foto_url ?? '' }}"
                            data-surat="{{ $rep->surat_tugas_url ?? '' }}"
                            onclick="openDetailKegiatanModal(this)"
                            class="px-3 py-1.5 rounded-sip-8 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary hover:text-sip-ink border border-sip-subtle text-xs font-bold cursor-pointer transition">
                            Detail
                        </button>
                        @if(($rep->status_verifikasi ?? '') === 'Ditolak')
                        <button type="button"
                            data-id="{{ $rep->id }}"
                            data-nama="{{ $rep->nama_kegiatan }}"
                            data-deskripsi="{{ $rep->deskripsi }}"
                            data-catatan="{{ $rep->catatan_kualitas ?? '' }}"
                            onclick="openRevisiKegiatanModal(this)"
                            class="px-3 py-1.5 rounded-sip-8 bg-sip-warning-soft hover:bg-amber-100 text-sip-warning-text border border-sip-warning-border font-bold text-xs cursor-pointer transition">
                            Perbaiki &amp; Ajukan Ulang
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="p-10 text-center text-sip-muted bg-sip-surface rounded-sip-16 border border-dashed border-sip-subtle">
                <p class="text-xs font-semibold text-sip-ink">Belum ada laporan kegiatan</p>
                <p class="text-[11px] text-sip-muted mt-1">Klik tombol "+ Tambah / Lapor Kegiatan" di atas untuk mengisi laporan harian Anda.</p>
            </div>
        @endforelse
    </div>

    <!-- Ringkasan Jumlah Data & Pagination -->
    <div class="p-4 border-t border-sip-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-sip-muted bg-sip-container/50">
        @if(method_exists($activities ?? null, 'total'))
            <span>Menampilkan {{ $activities->firstItem() ?? 0 }}–{{ $activities->lastItem() ?? 0 }} dari {{ $activities->total() }} laporan kegiatan ({{ !empty($validMonth) ? \Carbon\Carbon::parse($validMonth . '-01')->locale('id')->isoFormat('MMMM Y') : 'Semua periode' }})</span>
            @if($activities->hasPages())
                <div class="w-full sm:w-auto overflow-x-auto flex justify-center">{{ $activities->links() }}</div>
            @endif
        @else
            <span>Total {{ $activities->count() }} laporan kegiatan ditampilkan ({{ !empty($validMonth) ? \Carbon\Carbon::parse($validMonth . '-01')->locale('id')->isoFormat('MMMM Y') : 'Semua periode' }})</span>
        @endif
    </div>
</div>
<script>
    function setPegawaiKegiatanSort(col) {
        const form = document.getElementById('pegawaiKegiatanFilterForm');
        const sortInput = document.getElementById('pegawaiKegiatanSort');
        const dirInput = document.getElementById('pegawaiKegiatanDir');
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

<!-- Modal Revisi Laporan Kegiatan Ditolak -->
<div id="modalRevisiKegiatan" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle max-w-lg w-full p-4 sm:p-6 shadow-sip-lg relative max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-sip-subtle">
            <div class="min-w-0">
                <h3 class="text-base font-bold text-sip-ink">Perbaiki &amp; Ajukan Ulang Kegiatan</h3>
                <p class="text-[11px] text-sip-muted">Laporan yang ditolak dapat diperbaiki dan dikirim ulang untuk verifikasi</p>
            </div>
            <button type="button" onclick="closeRevisiKegiatanModal()" class="shrink-0 text-sip-muted hover:text-sip-ink p-1 rounded-sip-8 hover:bg-sip-container cursor-pointer transition">&times;</button>
        </div>
        <div id="revisiCatatanBox" class="mt-3 p-3 rounded-sip-12 bg-sip-danger-soft border border-sip-danger-border text-xs text-sip-danger-text break-words">
            <span class="font-bold block">Alasan Penolakan:</span>
            <span id="revisiCatatanText">-</span>
        </div>
        <form id="formRevisiKegiatan" method="POST" action="" enctype="multipart/form-data" class="mt-4 space-y-3 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Nama Kegiatan <span class="text-red-500">*</span></label>
                <input type="text" name="nama_kegiatan" id="revisiNamaKegiatan" required class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
            </div>
            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Deskripsi Kegiatan <span class="text-red-500">*</span></label>
                <textarea name="deskripsi" id="revisiDeskripsiKegiatan" rows="3" required class="w-full p-3 border border-sip-subtle rounded-sip-12 bg-sip-surface text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition"></textarea>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-sip-secondary mb-1">Ganti Foto (Opsional)</label>
                    <input type="file" name="foto" id="revisiFotoInput" accept="image/jpeg,image/png,image/webp" onchange="compressFileInputElement(this, 1280, 0.75, 'revisiFotoStatus')" class="w-full text-[11px] border border-sip-subtle rounded-sip-12 p-1.5 bg-sip-surface text-sip-secondary">
                    <span id="revisiFotoStatus" class="text-[10px] text-sip-muted block mt-1">Foto otomatis dikompresi sebelum diunggah.</span>
                </div>
                <div>
                    <label class="block font-semibold text-sip-secondary mb-1">Ganti SPT (Opsional)</label>
                    <input type="file" name="surat_tugas" id="revisiSptInput" accept="image/jpeg,image/png,application/pdf" onchange="compressFileInputElement(this, 1280, 0.75, 'revisiSptStatus')" class="w-full text-[11px] border border-sip-subtle rounded-sip-12 p-1.5 bg-sip-surface text-sip-secondary">
                    <span id="revisiSptStatus" class="text-[10px] text-sip-muted block mt-1">Gambar otomatis dikompresi; PDF tetap asli.</span>
                </div>
            </div>
            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-3 border-t border-sip-subtle">
                <button type="button" onclick="closeRevisiKegiatanModal()" class="w-full sm:w-auto px-4 py-2.5 sm:py-2 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary rounded-sip-12 font-semibold cursor-pointer transition">Batal</button>
                <button type="submit" class="w-full sm:w-auto px-5 py-2.5 sm:py-2 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-12 font-bold shadow-sip-sm cursor-pointer transition">Kirim Revisi</button>
            </div>
        </form>
    </div>
</div>
<script>
function openRevisiKegiatanModal(btn) {
    const id = btn.getAttribute('data-id');
    document.getElementById('formRevisiKegiatan').action = `{{ url('pegawai/kegiatan') }}/${id}`;
    document.getElementById('revisiNamaKegiatan').value = btn.getAttribute('data-nama') || '';
    document.getElementById('revisiDeskripsiKegiatan').value = btn.getAttribute('data-deskripsi') || '';
    document.getElementById('revisiCatatanText').textContent = btn.getAttribute('data-catatan') || 'Perbaiki uraian/lampiran laporan.';
    const fotoStatus = document.getElementById('revisiFotoStatus');
    const sptStatus = document.getElementById('revisiSptStatus');
    if (fotoStatus) { fotoStatus.textContent = 'Foto otomatis dikompresi sebelum diunggah.'; fotoStatus.className = 'text-[10px] text-sip-muted block mt-1'; }
    if (sptStatus) { sptStatus.textContent = 'Gambar otomatis dikompresi; PDF tetap asli.'; sptStatus.className = 'text-[10px] text-sip-muted block mt-1'; }
    document.getElementById('modalRevisiKegiatan').classList.remove('hidden');
}
function compressFileInputElement(input, maxDim, quality, statusId) {
    if (!input || !input.files || !input.files[0]) return;
    const file = input.files[0];
    const status = statusId ? document.getElementById(statusId) : null;
    if (!file.type || !file.type.startsWith('image/')) {
        if (status) {
            status.textContent = `${file.name} (${Math.round(file.size / 1024)} KB) âœ“ Siap`;
            status.className = 'text-[10px] font-semibold text-emerald-600 block mt-1';
        }
        return;
    }
    if (status) {
        status.textContent = 'Mengompresi gambar...';
        status.className = 'text-[10px] font-semibold text-sky-600 block mt-1';
    }
    if (typeof compressImageFile !== 'function') return;
    compressImageFile(file, maxDim, maxDim, quality, function(compressedFile) {
        try {
            const dt = new DataTransfer();
            dt.items.add(compressedFile);
            input.files = dt.files;
        } catch (e) {}
        if (status) {
            status.textContent = `${compressedFile.name} (${Math.round(compressedFile.size / 1024)} KB) âœ“ Siap`;
            status.className = 'text-[10px] font-semibold text-emerald-600 block mt-1';
        }
    });
}
function closeRevisiKegiatanModal() {
    document.getElementById('modalRevisiKegiatan').classList.add('hidden');
}
document.addEventListener('DOMContentLoaded', function() {
    const targetId = {{ (int) request('detail', 0) }};
    if (targetId > 0) {
        const detailBtn = document.getElementById('btnDetailKegiatan-' + targetId);
        if (detailBtn && typeof openDetailKegiatanModal === 'function') {
            openDetailKegiatanModal(detailBtn);
        }
    }
});
</script>
@endsection
