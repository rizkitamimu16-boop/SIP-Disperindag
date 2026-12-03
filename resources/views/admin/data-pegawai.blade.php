@extends('layouts.admin')

@section('title', 'Data Pegawai - Panel Administrator')

@section('header_title', 'Data Pegawai PPPK')
@section('header_subtitle', 'Kelola biodata, NIP, bidang kerja resmi, dan akun akses sistem')



@section('content')
<div class="space-y-6">

    <!-- Flash Message Notifikasi Database -->
    @if(session('success'))
    <div class="p-4 rounded-sip-16 bg-sip-success-soft border border-sip-success-border text-sip-success-text flex items-start space-x-3 shadow-sip-sm animate-in fade-in duration-200">
        <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div class="flex-1 text-xs">
            <h4 class="font-bold text-sm text-sip-success-text">Berhasil Disimpan</h4>
            <p class="mt-0.5">{{ session('success') }}</p>
        </div>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 rounded-sip-16 bg-sip-danger-soft border border-sip-danger-border text-sip-danger-text flex items-start space-x-3 shadow-sip-sm animate-in fade-in duration-200">
        <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div class="flex-1 text-xs">
            <h4 class="font-bold text-sm text-sip-danger-text">Terjadi Kesalahan</h4>
            <p class="mt-0.5">{{ session('error') }}</p>
        </div>
    </div>
    @endif

    @if($errors->any())
    <div class="p-4 rounded-sip-16 bg-sip-danger-soft border border-sip-danger-border text-sip-danger-text flex items-start space-x-3 shadow-sip-sm animate-in fade-in duration-200">
        <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <div class="flex-1 text-xs">
            <h4 class="font-bold text-sm text-sip-danger-text">Gagal Menyimpan Data</h4>
            <ul class="list-disc list-inside mt-1 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <div class="bg-sip-surface p-4 sm:p-6 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">

        <!-- Header Section & Quick Add Button -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="font-display text-lg sm:text-xl font-bold text-sip-ink">Data Pegawai PPPK</h2>
                <p class="text-xs text-sip-muted">Kelola informasi biodata, NIP, 4 bidang resmi instansi, dan akun akses sistem</p>
            </div>
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <button type="button" onclick="bukaModalJadwalUtama()"
                    class="h-10 px-4 bg-sip-primary-soft hover:bg-blue-100 text-sip-primary-hover border border-sip-primary-border rounded-sip-12 text-xs font-bold shadow-sip-sm transition flex items-center justify-center space-x-2 cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>Atur Jadwal Mingguan</span>
                </button>
                <button type="button" onclick="openModal('modalTambahPegawai')"
                    class="h-10 px-4 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-12 text-xs font-bold shadow-sip-sm transition flex items-center justify-center space-x-2 cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Pegawai Baru</span>
                </button>
            </div>
        </div>

        <!-- Filter & Pencarian Cepat (GET Form) -->
        <form method="GET" action="{{ route('admin.data-pegawai') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 mb-5">
            <div class="sm:col-span-2 lg:col-span-5 relative">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, NIP, atau jabatan..."
                    class="w-full h-10 pl-9 pr-3 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 text-sip-ink placeholder:text-sip-muted focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                <svg class="w-4 h-4 text-sip-muted absolute left-3 top-3" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
            </div>
            @if(auth()->user()->isKabid())
                <input type="hidden" name="bidang" value="{{ auth()->user()->bidang }}">
                <div class="lg:col-span-3 h-10 px-3.5 bg-sip-primary-soft border border-sip-primary-border rounded-sip-12 text-sip-primary-hover text-xs font-bold flex items-center">
                    Bidang: {{ auth()->user()->bidang }}
                </div>
            @else
                <select name="bidang" onchange="this.form.submit()"
                    class="lg:col-span-3 w-full h-10 px-3 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 text-sip-secondary outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                    <option value="">Semua Bidang</option>
                    <option value="Sekretariat" {{ request('bidang') == 'Sekretariat' ? 'selected' : '' }}>Sekretariat</option>
                    <option value="Perdagangan" {{ request('bidang') == 'Perdagangan' ? 'selected' : '' }}>Perdagangan</option>
                    <option value="Perindustrian" {{ request('bidang') == 'Perindustrian' ? 'selected' : '' }}>Perindustrian</option>
                    <option value="Perlindungan Konsumen" {{ request('bidang') == 'Perlindungan Konsumen' ? 'selected' : '' }}>Perlindungan Konsumen</option>
                </select>
            @endif
            <select name="status" onchange="this.form.submit()"
                class="lg:col-span-2 w-full h-10 px-3 text-xs sm:text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 text-sip-secondary outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition cursor-pointer">
                <option value="">Semua Status</option>
                <option value="Aktif" {{ request('status') == 'Aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="Cuti" {{ request('status') == 'Cuti' ? 'selected' : '' }}>Cuti</option>
            </select>
            @if(request('search') || request('bidang') || request('status'))
                <a href="{{ route('admin.data-pegawai') }}" class="lg:col-span-2 w-full h-10 px-3 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary rounded-sip-12 text-xs font-semibold flex items-center justify-center transition">
                    Reset Filter
                </a>
            @endif
        </form>

        <!-- Tabel Data Pegawai (Desktop & Tablet >= md) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-sip-container text-sip-secondary font-semibold border-b border-sip-subtle">
                    <tr>
                        <th class="py-3 px-3 whitespace-nowrap">Pegawai</th>
                        <th class="py-3 px-3 whitespace-nowrap">NIP</th>
                        <th class="py-3 px-3 whitespace-nowrap">Jabatan</th>
                        <th class="py-3 px-3 whitespace-nowrap">Bidang</th>
                        <th class="py-3 px-3 whitespace-nowrap">Jadwal Kerja</th>
                        <th class="py-3 px-3 whitespace-nowrap">Akun Login</th>
                        <th class="py-3 px-3 whitespace-nowrap">Status</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sip-secondary" id="tabelPegawaiBody">
                    @forelse($employees ?? [] as $emp)
                    <tr class="hover:bg-sip-container/70 transition">
                        <td class="py-3.5 px-3">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 rounded-full bg-sip-primary-soft text-sip-primary-hover font-bold text-xs flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($emp->nama ?? 'P', 0, 2)) }}
                                </div>
                                <div>
                                    <p class="font-bold text-sip-ink">{{ $emp->nama }}</p>
                                    <span class="text-[11px] text-sip-muted tabular-nums">{{ $emp->user->email ?? '-' }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-3 tabular-nums text-sip-secondary whitespace-nowrap">{{ $emp->nip }}</td>
                        <td class="py-3.5 px-3 font-medium">{{ $emp->jabatan }}</td>
                        <td class="py-3.5 px-3 whitespace-nowrap text-sip-secondary font-medium">
                            {{ $emp->bidang }}
                        </td>
                        <td class="py-3.5 px-3 max-w-[240px]">
                            <span class="px-2 py-0.5 rounded-sip-8 bg-sip-primary-soft text-sip-primary-hover text-[10px] font-bold border border-sip-primary-border inline-block">{{ $emp->shift ?? 'Full Day' }}</span>
                            <div class="text-[11px] text-sip-secondary mt-1 leading-snug">{{ $emp->jadwal_mingguan_summary }}</div>
                        </td>
                        <td class="py-3.5 px-3 tabular-nums text-xs text-sip-secondary whitespace-nowrap">
                            {{ $emp->user->username ?? '-' }}
                        </td>
                        <td class="py-3.5 px-3 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full border {{ ($emp->status ?? 'Aktif') === 'Aktif' ? 'bg-sip-success-soft text-sip-success-text border-sip-success-border' : 'bg-sip-container-secondary text-sip-secondary border-sip-subtle' }} text-xs font-semibold">
                                {{ $emp->status ?? 'Aktif' }}
                            </span>
                        </td>
                        <td class="py-3.5 px-3 text-center whitespace-nowrap">
                            <div class="inline-flex items-center justify-center space-x-1.5">
                                <!-- Icon 1: Detail Pegawai (Mata) -->
                                <button type="button"
                                    data-nama="{{ $emp->nama }}"
                                    data-nip="{{ $emp->nip }}"
                                    data-jabatan="{{ $emp->jabatan }}"
                                    data-bidang="{{ $emp->bidang }}"
                                    data-email="{{ $emp->user->email ?? '-' }}"
                                    data-status="{{ $emp->status ?? 'Aktif' }}"
                                    data-nohp="{{ $emp->no_hp ?? '-' }}"
                                    data-alamat="{{ $emp->alamat ?? '-' }}"
                                    onclick="bukaDetailPegawaiDariTombol(this)"
                                    title="Lihat Detail Pegawai"
                                    class="w-8 h-8 rounded-sip-12 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary hover:text-sip-ink border border-sip-subtle transition flex items-center justify-center cursor-pointer shadow-sip-sm group">
                                    <svg class="w-4 h-4 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>

                                <!-- Icon 1.5: Edit Pegawai (Pensil) -->
                                <button type="button"
                                    data-id="{{ $emp->id }}"
                                    data-nama="{{ $emp->nama }}"
                                    data-nip="{{ $emp->nip }}"
                                    data-jabatan="{{ $emp->jabatan }}"
                                    data-bidang="{{ $emp->bidang }}"
                                    data-email="{{ $emp->user->email ?? '' }}"
                                    data-status="{{ $emp->status ?? 'Aktif' }}"
                                    onclick="bukaEditPegawaiDariTombol(this)"
                                    title="Edit Pegawai"
                                    class="w-8 h-8 rounded-sip-12 bg-sip-primary-soft hover:bg-blue-100 text-sip-primary hover:text-sip-primary-hover transition flex items-center justify-center cursor-pointer shadow-sip-sm border border-sip-primary-border group">
                                    <svg class="w-4 h-4 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </button>

                                <!-- Icon 1.7: Atur Jadwal Harian & Riwayat Shift -->
                                @php
                                    $normalizedDaily = $emp->normalized_jadwal_harian;
                                    $jadwalHarianJson = json_encode($normalizedDaily);
                                    $riwayatJadwalJson = json_encode(
                                        $emp->riwayatJadwal->sortByDesc('id')->take(8)->map(function ($r) {
                                            $newSummary = \App\Services\JadwalKerjaService::formatDailyScheduleSummary(
                                                \App\Services\JadwalKerjaService::normalizeJadwalHarian($r->jadwal_harian, $r->shift, $r->hari_kerja)
                                            );
                                            $oldSummary = !empty($r->jadwal_sebelumnya)
                                                ? \App\Services\JadwalKerjaService::formatDailyScheduleSummary(
                                                    \App\Services\JadwalKerjaService::normalizeJadwalHarian($r->jadwal_sebelumnya)
                                                )
                                                : '-';
                                            return [
                                                'tanggal_mulai' => $r->tanggal_mulai ? $r->tanggal_mulai->format('d/m/Y') : '-',
                                                'waktu_ubah'    => $r->created_at ? \Carbon\Carbon::parse($r->created_at)->timezone('Asia/Makassar')->format('d/m/Y H:i') . ' WITA' : '-',
                                                'oleh'          => $r->pengubah->nama ?? 'Sistem',
                                                'sebelum'       => $oldSummary,
                                                'baru'          => $newSummary,
                                                'alasan'        => $r->alasan_perubahan ?? '-',
                                            ];
                                        })->values()
                                    );
                                @endphp
                                <button type="button"
                                    id="btnJadwalPegawai-{{ $emp->id }}"
                                    data-id="{{ $emp->id }}"
                                    data-nama="{{ $emp->nama }}"
                                    data-shift="{{ $emp->shift ?? 'Full Day' }}"
                                    data-jadwal="{{ $jadwalHarianJson }}"
                                    data-riwayat="{{ $riwayatJadwalJson }}"
                                    onclick="bukaModalJadwalPegawai(this)"
                                    title="Atur Jadwal Kerja Harian &amp; Riwayat"
                                    class="px-2.5 h-8 rounded-sip-12 bg-sip-primary-soft hover:bg-blue-100 text-sip-primary-hover transition inline-flex items-center justify-center cursor-pointer shadow-sip-sm border border-sip-primary-border text-[11px] font-bold">
                                    Jadwal
                                </button>

                                <!-- Icon 2: Reset Kata Sandi (Kunci) -->
                                <button type="button"
                                    data-id="{{ $emp->id }}"
                                    data-nama="{{ $emp->nama }}"
                                    onclick="bukaResetSandiDariTombol(this)"
                                    title="Reset Kata Sandi"
                                    class="w-8 h-8 rounded-sip-12 bg-sip-warning-soft hover:bg-amber-100 text-sip-warning-text transition flex items-center justify-center cursor-pointer shadow-sip-sm border border-sip-warning-border group">
                                    <svg class="w-4 h-4 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                    </svg>
                                </button>

                                @if(!auth()->user()->isKabid())
                                <!-- Icon 3: Hapus Pegawai (Tempat Sampah) -->
                                <button type="button"
                                    data-id="{{ $emp->id }}"
                                    data-nama="{{ $emp->nama }}"
                                    onclick="bukaHapusPegawaiDariTombol(this)"
                                    title="Hapus Pegawai"
                                    class="w-8 h-8 rounded-sip-12 bg-sip-danger-soft hover:bg-red-100 text-sip-danger-text transition flex items-center justify-center cursor-pointer shadow-sip-sm border border-sip-danger-border group">
                                    <svg class="w-4 h-4 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-12 px-4 text-center text-sip-muted">
                            <div class="flex flex-col items-center justify-center space-y-2">
                                <div class="w-12 h-12 rounded-sip-16 bg-sip-container-secondary text-sip-muted flex items-center justify-center">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                </div>
                                <p class="text-sm font-bold text-sip-ink">Belum Ada Data Pegawai</p>
                                <p class="text-xs text-sip-muted">Silakan gunakan tombol "Tambah Pegawai Baru" untuk mendaftarkan data pegawai PPPK ke dalam sistem.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Tampilan Kartu Mobile Data Pegawai (< md) -->
        <div class="md:hidden space-y-3">
            @forelse($employees ?? [] as $emp)
            <div class="p-4 rounded-sip-16 border border-sip-subtle bg-sip-container/60 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center space-x-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-sip-primary-soft text-sip-primary-hover font-bold text-xs flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($emp->nama ?? 'P', 0, 2)) }}
                        </div>
                        <div class="min-w-0">
                            <p class="font-bold text-sip-ink text-sm leading-tight truncate">{{ $emp->nama }}</p>
                            <p class="text-[11px] text-sip-muted tabular-nums truncate">{{ $emp->user->email ?? '-' }}</p>
                        </div>
                    </div>
                    <span class="shrink-0 px-2.5 py-0.5 rounded-full border {{ ($emp->status ?? 'Aktif') === 'Aktif' ? 'bg-sip-success-soft text-sip-success-text border-sip-success-border' : 'bg-sip-container-secondary text-sip-secondary border-sip-subtle' }} text-[11px] font-semibold">
                        {{ $emp->status ?? 'Aktif' }}
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs bg-sip-surface p-2.5 rounded-sip-12 border border-sip-subtle">
                    <div>
                        <span class="text-[11px] text-sip-muted block">NIP</span>
                        <span class="tabular-nums font-semibold text-sip-ink break-all">{{ $emp->nip }}</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-sip-muted block">Bidang</span>
                        <span class="font-semibold text-sip-ink">{{ $emp->bidang }}</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-sip-muted block">Jabatan</span>
                        <span class="text-sip-secondary font-medium break-words">{{ $emp->jabatan }}</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-sip-muted block">Akun Login</span>
                        <span class="tabular-nums text-sip-secondary break-all">{{ $emp->user->username ?? '-' }}</span>
                    </div>
                </div>

                <div class="bg-sip-surface p-2.5 rounded-sip-12 border border-sip-subtle space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] text-sip-muted font-medium">Jadwal Kerja</span>
                        <span class="px-2 py-0.5 rounded-sip-8 bg-sip-primary-soft text-sip-primary-hover text-[11px] font-bold border border-sip-primary-border">{{ $emp->shift ?? 'Full Day' }}</span>
                    </div>
                    <p class="text-[11px] text-sip-secondary leading-snug">{{ $emp->jadwal_mingguan_summary }}</p>
                </div>

                <div class="grid grid-cols-6 gap-2 pt-2 border-t border-sip-subtle">
                    <button type="button"
                        data-nama="{{ $emp->nama }}"
                        data-nip="{{ $emp->nip }}"
                        data-jabatan="{{ $emp->jabatan }}"
                        data-bidang="{{ $emp->bidang }}"
                        data-email="{{ $emp->user->email ?? '-' }}"
                        data-status="{{ $emp->status ?? 'Aktif' }}"
                        data-nohp="{{ $emp->no_hp ?? '-' }}"
                        data-alamat="{{ $emp->alamat ?? '-' }}"
                        onclick="bukaDetailPegawaiDariTombol(this)"
                        class="col-span-2 w-full h-9 px-2 rounded-sip-8 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary border border-sip-subtle text-xs font-semibold inline-flex items-center justify-center cursor-pointer transition">
                        Detail
                    </button>
                    <button type="button"
                        data-id="{{ $emp->id }}"
                        data-nama="{{ $emp->nama }}"
                        data-nip="{{ $emp->nip }}"
                        data-jabatan="{{ $emp->jabatan }}"
                        data-bidang="{{ $emp->bidang }}"
                        data-email="{{ $emp->user->email ?? '' }}"
                        data-status="{{ $emp->status ?? 'Aktif' }}"
                        onclick="bukaEditPegawaiDariTombol(this)"
                        class="col-span-2 w-full h-9 px-2 rounded-sip-8 bg-sip-primary-soft hover:bg-blue-100 text-sip-primary-hover border border-sip-primary-border text-xs font-semibold inline-flex items-center justify-center cursor-pointer transition">
                        Edit
                    </button>
                    <button type="button"
                        onclick="const btn=document.getElementById('btnJadwalPegawai-{{ $emp->id }}'); if(btn) bukaModalJadwalPegawai(btn);"
                        class="col-span-2 w-full h-9 px-2 rounded-sip-8 bg-sip-primary-soft hover:bg-blue-100 text-sip-primary-hover border border-sip-primary-border text-xs font-bold inline-flex items-center justify-center cursor-pointer transition">
                        Jadwal
                    </button>
                    <button type="button"
                        data-id="{{ $emp->id }}"
                        data-nama="{{ $emp->nama }}"
                        onclick="bukaResetSandiDariTombol(this)"
                        class="{{ auth()->user()->isKabid() ? 'col-span-6' : 'col-span-3' }} w-full h-9 px-2 rounded-sip-8 bg-sip-warning-soft hover:bg-amber-100 text-sip-warning-text border border-sip-warning-border text-xs font-semibold inline-flex items-center justify-center cursor-pointer transition">
                        Reset Sandi
                    </button>
                    @if(!auth()->user()->isKabid())
                    <button type="button"
                        data-id="{{ $emp->id }}"
                        data-nama="{{ $emp->nama }}"
                        onclick="bukaHapusPegawaiDariTombol(this)"
                        class="col-span-3 w-full h-9 px-2 rounded-sip-8 bg-sip-danger-soft hover:bg-red-100 text-sip-danger-text border border-sip-danger-border text-xs font-semibold inline-flex items-center justify-center cursor-pointer transition">
                        Hapus
                    </button>
                    @endif
                </div>
            </div>
            @empty
            <div class="py-10 px-4 text-center text-sip-muted border border-dashed border-sip-subtle rounded-sip-16">
                <p class="text-sm font-bold text-sip-ink">Belum Ada Data Pegawai</p>
                <p class="text-xs text-sip-muted mt-1">Silakan gunakan tombol "Tambah Pegawai Baru" untuk mendaftarkan data pegawai PPPK ke dalam sistem.</p>
            </div>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
<script>
function bukaDetailPegawaiDariTombol(btn) {
    const nama = btn.getAttribute('data-nama');
    const nip = btn.getAttribute('data-nip');
    const jabatan = btn.getAttribute('data-jabatan');
    const bidang = btn.getAttribute('data-bidang');
    const email = btn.getAttribute('data-email');
    const status = btn.getAttribute('data-status');
    const noHp = btn.getAttribute('data-nohp');
    const alamat = btn.getAttribute('data-alamat');

    if (typeof window.openDetailPegawaiModal === 'function') {
        window.openDetailPegawaiModal(nama, nip, nip, jabatan, bidang, email, status, noHp, alamat);
    } else {
        const setSafe = (elemId, text) => {
            const el = document.getElementById(elemId);
            if (el) el.textContent = text || '-';
        };
        setSafe('detailNama', nama);
        setSafe('detailId', nip);
        setSafe('detailNip', nip);
        setSafe('detailJabatan', jabatan);
        setSafe('detailBidang', bidang);
        setSafe('detailEmail', email);
        setSafe('detailStatus', status || 'Aktif');
        setSafe('detailNoHp', noHp);
        setSafe('detailAlamat', alamat);
        openModal('modalDetailPegawai');
    }
}

function bukaEditPegawaiDariTombol(btn) {
    bukaModalEditPegawai(
        btn.getAttribute('data-id'),
        btn.getAttribute('data-nama') || '',
        btn.getAttribute('data-nip') || '',
        btn.getAttribute('data-jabatan') || '',
        btn.getAttribute('data-bidang') || '',
        btn.getAttribute('data-email') || '',
        btn.getAttribute('data-status') || 'Aktif'
    );
}

function bukaResetSandiDariTombol(btn) {
    bukaModalResetSandi(btn.getAttribute('data-id'), btn.getAttribute('data-nama') || 'Pegawai');
}

function bukaHapusPegawaiDariTombol(btn) {
    bukaModalHapusPegawai(btn.getAttribute('data-id'), btn.getAttribute('data-nama') || 'Pegawai');
}

function bukaModalEditPegawai(id, nama, nip, jabatan, bidang, email, status) {
    const form = document.getElementById('formEditPegawai');
    if (form) form.action = `{{ url('admin/pegawai') }}/${id}`;

    const setVal = (elId, val) => {
        const el = document.getElementById(elId);
        if (el) el.value = val ?? '';
    };
    setVal('edit_nama', nama);
    setVal('edit_nip', nip);
    setVal('edit_jabatan', jabatan);
    const editBidangEl = document.getElementById('edit_bidang');
    if (editBidangEl && editBidangEl.tagName === 'SELECT') {
        editBidangEl.value = bidang ?? '';
    }
    setVal('edit_email', email);
    setVal('edit_status', status || 'Aktif');

    openModal('modalEditPegawai');
}

function bukaModalResetSandi(id, nama) {
    document.getElementById('resetPegawaiNama').textContent = nama;
    document.getElementById('formResetSandiPegawai').action = `{{ url('admin/pegawai') }}/${id}/reset-password`;
    openModal('modalResetSandiPegawai');
}

function bukaModalHapusPegawai(id, nama) {
    document.getElementById('hapusPegawaiNama').textContent = nama;
    document.getElementById('formHapusPegawai').action = `{{ url('admin/pegawai') }}/${id}`;
    openModal('modalHapusPegawai');
}

function bukaModalJadwalUtama() {
    const select = document.getElementById('jadwalPegawaiSelect');
    if (select && select.options.length > 0) {
        const targetId = select.value || select.options[0].value;
        const btn = document.getElementById('btnJadwalPegawai-' + targetId);
        if (btn) {
            bukaModalJadwalPegawai(btn);
            return;
        }
    }
    openModal('modalAturJadwalPegawai');
}

function pilihPegawaiJadwal(pegawaiId) {
    const btn = document.getElementById('btnJadwalPegawai-' + pegawaiId);
    if (btn) {
        bukaModalJadwalPegawai(btn);
    }
}

function terapkanPresetJadwal(preset) {
    const maps = {
        'full_day': {'1':'Full Day','2':'Full Day','3':'Full Day','4':'Full Day','5':'Jumat','6':'','7':''},
        'pagi_siang': {'1':'Pagi','2':'Pagi','3':'Pagi','4':'Siang','5':'Jumat','6':'','7':''},
        'siang': {'1':'Siang','2':'Siang','3':'Siang','4':'Siang','5':'Jumat','6':'','7':''}
    };
    const chosen = maps[preset] || maps['full_day'];
    for (let iso = 1; iso <= 7; iso++) {
        const el = document.getElementById('jadwal_hari_' + iso);
        if (el) el.value = chosen[String(iso)] || '';
    }
}

function bukaModalJadwalPegawai(btn) {
    const id = btn.getAttribute('data-id');
    const nama = btn.getAttribute('data-nama') || 'Pegawai';
    const jadwalMap = JSON.parse(btn.getAttribute('data-jadwal') || '{}');
    const riwayatList = JSON.parse(btn.getAttribute('data-riwayat') || '[]');

    const selectEl = document.getElementById('jadwalPegawaiSelect');
    if (selectEl && id) selectEl.value = id;

    document.getElementById('jadwalPegawaiNama').textContent = nama;
    document.getElementById('formAturJadwalPegawai').action = `{{ url('admin/pegawai') }}/${id}/jadwal`;

    for (let iso = 1; iso <= 7; iso++) {
        const el = document.getElementById('jadwal_hari_' + iso);
        if (el) {
            const val = jadwalMap[String(iso)];
            el.value = (iso === 5 && val === 'WFH') ? 'Jumat' : (val ? val : '');
        }
    }

    const tbody = document.getElementById('jadwalRiwayatBody');
    const mobileHist = document.getElementById('jadwalRiwayatMobile');
    tbody.replaceChildren();
    if (mobileHist) mobileHist.replaceChildren();

    if (!riwayatList.length) {
        const tr = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = 6;
        td.className = 'py-3 text-center text-sip-muted';
        td.textContent = 'Belum ada riwayat perubahan jadwal.';
        tr.appendChild(td);
        tbody.appendChild(tr);

        if (mobileHist) {
            const p = document.createElement('p');
            p.className = 'py-3 text-center text-xs text-sip-muted bg-sip-container rounded-sip-12 border border-sip-subtle';
            p.textContent = 'Belum ada riwayat perubahan jadwal.';
            mobileHist.appendChild(p);
        }
    } else {
        riwayatList.forEach(item => {
            const tr = document.createElement('tr');
            [item.tanggal_mulai, item.waktu_ubah, item.oleh, item.sebelum, item.baru, item.alasan].forEach(val => {
                const td = document.createElement('td');
                td.className = 'py-2 px-2 border-t border-sip-subtle text-[11px] align-top';
                td.textContent = val || '-';
                tr.appendChild(td);
            });
            tbody.appendChild(tr);

            if (mobileHist) {
                const card = document.createElement('div');
                card.className = 'p-3 rounded-sip-12 border border-sip-subtle bg-sip-container/60 space-y-1.5 text-xs';

                const top = document.createElement('div');
                top.className = 'flex items-center justify-between gap-2 font-bold text-sip-ink';
                const sMulai = document.createElement('span');
                sMulai.textContent = 'Berlaku: ' + (item.tanggal_mulai || '-');
                const sOleh = document.createElement('span');
                sOleh.className = 'text-[11px] font-medium text-sip-muted';
                sOleh.textContent = item.oleh || 'Sistem';
                top.appendChild(sMulai);
                top.appendChild(sOleh);

                const waktu = document.createElement('p');
                waktu.className = 'text-[11px] text-sip-muted tabular-nums';
                waktu.textContent = item.waktu_ubah || '-';

                const baru = document.createElement('p');
                baru.className = 'text-xs text-sip-ink';
                baru.innerHTML = '';
                const bLbl = document.createElement('span');
                bLbl.className = 'font-semibold text-sip-muted';
                bLbl.textContent = 'Jadwal Baru: ';
                baru.appendChild(bLbl);
                baru.appendChild(document.createTextNode(item.baru || '-'));

                const sebelum = document.createElement('p');
                sebelum.className = 'text-[11px] text-sip-secondary';
                const sLbl = document.createElement('span');
                sLbl.className = 'font-semibold text-sip-muted';
                sLbl.textContent = 'Sebelumnya: ';
                sebelum.appendChild(sLbl);
                sebelum.appendChild(document.createTextNode(item.sebelum || '-'));

                const alasan = document.createElement('p');
                alasan.className = 'text-[11px] text-sip-muted';
                alasan.textContent = 'Alasan: ' + (item.alasan || '-');

                card.appendChild(top);
                card.appendChild(waktu);
                card.appendChild(baru);
                card.appendChild(sebelum);
                card.appendChild(alasan);
                mobileHist.appendChild(card);
            }
        });
    }

    openModal('modalAturJadwalPegawai');
}
</script>

<!-- Modal Atur Jadwal Pegawai Harian & Riwayat -->
<div id="modalAturJadwalPegawai" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle max-w-3xl w-full p-4 sm:p-6 shadow-sip-lg relative max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-sip-subtle">
            <div class="min-w-0">
                <h3 class="text-sm sm:text-base font-bold text-sip-ink">Pengaturan Jadwal Kerja Mingguan Pegawai</h3>
                <p class="text-xs text-sip-muted truncate">Pegawai aktif: <strong id="jadwalPegawaiNama" class="text-sip-ink">-</strong></p>
            </div>
            <button type="button" onclick="closeModal('modalAturJadwalPegawai')" class="shrink-0 text-sip-muted hover:text-sip-ink p-1.5 rounded-sip-8 hover:bg-sip-container transition cursor-pointer text-lg leading-none">&times;</button>
        </div>

        <form id="formAturJadwalPegawai" method="POST" action="" class="mt-4 space-y-4 text-xs">
            @csrf
            @method('PUT')

            <!-- Pemilih Pegawai & Tanggal Mulai Berlaku -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-sip-secondary mb-1">Pilih Pegawai <span class="text-red-500">*</span></label>
                    <select id="jadwalPegawaiSelect" onchange="pilihPegawaiJadwal(this.value)"
                        class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-container font-semibold text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        @foreach($employees ?? [] as $empOpt)
                            <option value="{{ $empOpt->id }}">{{ $empOpt->nama }} ({{ $empOpt->nip }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-sip-secondary mb-1">Tanggal Mulai Berlaku <span class="text-red-500">*</span></label>
                    <input type="date" name="tanggal_mulai" required value="{{ \Carbon\Carbon::now('Asia/Makassar')->toDateString() }}"
                        class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-container text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                </div>
            </div>

            <!-- Preset Cepat & Matriks Jadwal Senin - Minggu -->
            <div class="space-y-2.5">
                <div class="space-y-2">
                    <label class="block font-bold text-sip-ink uppercase tracking-wider text-[11px]">Jadwal Kerja Per Hari (Senin â€“ Minggu)</label>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <button type="button" onclick="terapkanPresetJadwal('full_day')" class="w-full min-h-[38px] px-3 py-2 rounded-sip-12 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary text-xs font-semibold flex items-center justify-center text-center leading-snug cursor-pointer transition border border-sip-subtle">Preset Full Day</button>
                        <button type="button" onclick="terapkanPresetJadwal('pagi_siang')" class="w-full min-h-[38px] px-3 py-2 rounded-sip-12 bg-sip-primary-soft hover:bg-blue-100 text-sip-primary-hover text-xs font-semibold flex items-center justify-center text-center leading-snug cursor-pointer transition border border-sip-primary-border">Preset Sen-Rab Pagi / Kam Siang</button>
                        <button type="button" onclick="terapkanPresetJadwal('siang')" class="w-full min-h-[38px] px-3 py-2 rounded-sip-12 bg-sip-info-soft hover:bg-sky-100 text-sip-info-text text-xs font-semibold flex items-center justify-center text-center leading-snug cursor-pointer transition border border-sip-info-border">Preset Shift Siang</button>
                    </div>
                </div>

                <div class="border border-sip-subtle rounded-sip-12 overflow-hidden divide-y divide-slate-100">
                    <div class="hidden md:grid md:grid-cols-12 gap-3 bg-sip-container text-sip-secondary font-bold py-2.5 px-3 text-xs border-b border-sip-subtle">
                        <div class="col-span-2">Hari</div>
                        <div class="col-span-5">Pengaturan Shift / Status Hari</div>
                        <div class="col-span-5">Keterangan Operasional</div>
                    </div>
                    @foreach([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'] as $isoDay => $dayName)
                    <div class="p-3 grid grid-cols-1 md:grid-cols-12 gap-2 md:gap-3 items-start md:items-center {{ $isoDay === 5 ? 'bg-sip-accent-soft/50' : ($isoDay >= 6 ? 'bg-sip-container/50' : 'bg-sip-surface') }}">
                        <div class="md:col-span-2 font-bold text-sip-ink text-xs">{{ $dayName }}</div>
                        <div class="md:col-span-5 w-full">
                            <select name="jadwal_harian[{{ $isoDay }}]" id="jadwal_hari_{{ $isoDay }}"
                                class="w-full h-9 px-2.5 border border-sip-subtle rounded-sip-8 bg-sip-surface text-xs font-medium text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                                @if($isoDay === 5)
                                    <option value="Jumat">Shift Jumat</option>
                                    <option value="Full Day">Full Day</option>
                                    <option value="Pagi">Shift Pagi</option>
                                    <option value="Siang">Shift Siang</option>
                                    <option value="">Tidak Dijadwalkan (Libur Pegawai)</option>
                                @else
                                    <option value="Full Day">Full Day</option>
                                    <option value="Pagi">Shift Pagi</option>
                                    <option value="Siang">Shift Siang</option>
                                    <option value="Jumat">Shift Jumat</option>
                                    <option value="">Tidak Dijadwalkan (Libur Pegawai)</option>
                                @endif
                            </select>
                        </div>
                        <div class="md:col-span-5 text-[11px] text-sip-muted leading-snug">
                            @if($isoDay === 5)
                                Hari kerja reguler Jumat; presensi wajib mengikuti Shift Jumat atau shift yang dipilih Admin.
                            @elseif($isoDay >= 6)
                                Pilih shift bila ada piket akhir pekan, atau biarkan Tidak Dijadwalkan (tidak dihitung Alpha).
                            @else
                                Jam masuk &amp; pulang mengikuti shift yang dipilih untuk hari {{ $dayName }}.
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block font-semibold text-sip-secondary mb-1">Alasan Perubahan Jadwal</label>
                <input type="text" name="alasan_perubahan" placeholder="Opsional (mis. Rotasi layanan loket pagi/siang, SK tugas shift)"
                    class="w-full h-10 px-3 border border-sip-subtle rounded-sip-12 bg-sip-container text-sip-ink placeholder:text-sip-muted focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
            </div>

            <div class="p-2.5 bg-sip-primary-soft border border-sip-primary-border rounded-sip-12 text-[11px] text-sip-primary-hover">
                Presensi yang sudah tercatat sebelum <strong>Tanggal Mulai Berlaku</strong> tetap mengikuti jadwal saat presensi terjadi dan tidak dihitung ulang. Hari yang diset <em>Tidak Dijadwalkan</em> dikenali sebagai libur pegawai (bukan Alpha).
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2 border-t border-sip-subtle">
                <button type="button" onclick="closeModal('modalAturJadwalPegawai')" class="w-full sm:w-auto px-4 py-2.5 sm:py-2 bg-sip-container-secondary hover:bg-slate-200 text-sip-secondary rounded-sip-12 font-semibold cursor-pointer transition">Batal</button>
                <button type="submit" class="w-full sm:w-auto px-5 py-2.5 sm:py-2 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-12 font-bold shadow-sip-sm cursor-pointer transition">Simpan Jadwal Mingguan</button>
            </div>
        </form>

        <div class="mt-5 pt-4 border-t border-sip-subtle">
            <h4 class="text-xs font-bold text-sip-ink mb-2">Riwayat Perubahan Jadwal Pegawai</h4>
            <div class="hidden md:block overflow-x-auto rounded-sip-12 border border-sip-subtle">
                <table class="w-full text-left text-[11px]" data-no-sort>
                    <thead class="bg-sip-container text-sip-secondary font-semibold">
                        <tr>
                            <th class="py-2 px-2">Berlaku</th>
                            <th class="py-2 px-2">Waktu Ubah</th>
                            <th class="py-2 px-2">Diubah Oleh</th>
                            <th class="py-2 px-2">Jadwal Sebelumnya</th>
                            <th class="py-2 px-2">Jadwal Baru</th>
                            <th class="py-2 px-2">Alasan</th>
                        </tr>
                    </thead>
                    <tbody id="jadwalRiwayatBody"></tbody>
                </table>
            </div>
            <div id="jadwalRiwayatMobile" class="md:hidden space-y-2"></div>
        </div>
    </div>
</div>
@endpush
@endsection
