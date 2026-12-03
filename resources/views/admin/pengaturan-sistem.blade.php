@extends('layouts.admin')

@section('title', 'Pengaturan Sistem - Panel Administrator')

@section('header_title', 'Pengaturan Konfigurasi Sistem')
@section('header_subtitle', 'Konfigurasi identitas instansi, jadwal 4 shift, lokasi GPS, bobot IKP, surat peringatan, admin, dan hari libur')

@section('content')
@php
    $currentTab = $activeTab ?? 'identitas';
    $jumatConfigured = $pengaturan->hasShiftJumatConfigured();
    $jumatPulangDefault = ($jumatConfigured || !empty($pengaturan->jam_masuk_jumat)) && !empty($pengaturan->jam_pulang_jumat)
        ? substr($pengaturan->jam_pulang_jumat, 0, 5)
        : '';
@endphp

<div class="space-y-6">

    <!-- Flash Message Notifikasi -->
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
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <div class="flex-1 text-xs">
            <h4 class="font-bold text-sm text-sip-danger-text">Validasi Gagal</h4>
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
            <h4 class="font-bold text-sm text-sip-danger-text">Terjadi Kesalahan</h4>
            <ul class="list-disc list-inside mt-1 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <!-- Panel Navigasi Tab Pengaturan Sistem -->
    <div class="bg-sip-surface p-4 sm:p-6 rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle shadow-sip-md">
        <div class="flex overflow-x-auto border-b border-sip-subtle mb-6 custom-scrollbar gap-2">
            <button type="button" onclick="openSettingsTab('identitas')" id="btn-settings-identitas"
                class="settings-tab-btn {{ $currentTab === 'identitas' ? 'font-bold text-sip-primary border-sip-primary' : 'font-medium text-sip-muted border-transparent hover:text-sip-ink hover:border-sip-primary-border' }} px-4 py-3 text-xs sm:text-sm border-b-2 whitespace-nowrap transition cursor-pointer">
                <span class="inline-flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                    <span>Identitas &amp; Pimpinan</span>
                </span>
            </button>
            <button type="button" onclick="openSettingsTab('shift')" id="btn-settings-shift"
                class="settings-tab-btn {{ $currentTab === 'shift' ? 'font-bold text-sip-primary border-sip-primary' : 'font-medium text-sip-muted border-transparent hover:text-sip-ink hover:border-sip-primary-border' }} px-4 py-3 text-xs sm:text-sm border-b-2 whitespace-nowrap transition cursor-pointer">
                <span class="inline-flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Pengaturan Shift (4)</span>
                </span>
            </button>
            <button type="button" onclick="openSettingsTab('lokasi')" id="btn-settings-lokasi"
                class="settings-tab-btn {{ $currentTab === 'lokasi' ? 'font-bold text-sip-primary border-sip-primary' : 'font-medium text-sip-muted border-transparent hover:text-sip-ink hover:border-sip-primary-border' }} px-4 py-3 text-xs sm:text-sm border-b-2 whitespace-nowrap transition cursor-pointer">
                <span class="inline-flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Lokasi &amp; Radius</span>
                </span>
            </button>
            <button type="button" onclick="openSettingsTab('ikp-sp')" id="btn-settings-ikp-sp"
                class="settings-tab-btn {{ $currentTab === 'ikp-sp' ? 'font-bold text-sip-primary border-sip-primary' : 'font-medium text-sip-muted border-transparent hover:text-sip-ink hover:border-sip-primary-border' }} px-4 py-3 text-xs sm:text-sm border-b-2 whitespace-nowrap transition cursor-pointer">
                <span class="inline-flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    <span>IKP &amp; Surat Peringatan</span>
                </span>
            </button>
            <button type="button" onclick="openSettingsTab('admin')" id="btn-settings-admin"
                class="settings-tab-btn {{ $currentTab === 'admin' ? 'font-bold text-sip-primary border-sip-primary' : 'font-medium text-sip-muted border-transparent hover:text-sip-ink hover:border-sip-primary-border' }} px-4 py-3 text-xs sm:text-sm border-b-2 whitespace-nowrap transition cursor-pointer">
                <span class="inline-flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <span>Manajemen Admin</span>
                </span>
            </button>
            @if(!auth()->user()->isKabid())
            <button type="button" onclick="openSettingsTab('libur')" id="btn-settings-libur"
                class="settings-tab-btn {{ $currentTab === 'libur' ? 'font-bold text-sip-primary border-sip-primary' : 'font-medium text-sip-muted border-transparent hover:text-sip-ink hover:border-sip-primary-border' }} px-4 py-3 text-xs sm:text-sm border-b-2 whitespace-nowrap transition cursor-pointer">
                <span class="inline-flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>Kalender Hari Libur</span>
                </span>
            </button>
            @endif
        </div>

        <!-- ==============================
             TAB 1: IDENTITAS INSTANSI & PIMPINAN
             ============================== -->
        <div id="tab-settings-identitas" class="settings-tab-panel {{ $currentTab === 'identitas' ? 'block' : 'hidden' }} space-y-6">
            <form action="{{ route('admin.pengaturan.update') }}" method="POST" class="space-y-6 w-full">
                @csrf
                <input type="hidden" name="active_tab" value="identitas">

                <div class="border-b border-sip-subtle pb-5">
                    <div class="mb-4">
                        <h3 class="text-sm sm:text-base font-bold text-sip-ink">Identitas Instansi &amp; Kop Surat Kedinasan</h3>
                        <p class="text-xs text-sip-muted mt-0.5">Informasi ini otomatis tercetak pada kop surat SP, laporan rekapitulasi, dan dokumen resmi sistem.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-semibold text-sip-secondary mb-1">Nama SKPD / Dinas</label>
                            <input type="text" name="nama_skpd" value="{{ old('nama_skpd', $pengaturan->nama_skpd ?? 'Dinas Perdagangan & Perindustrian') }}" required
                                class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        </div>
                        <div>
                            <label class="block font-semibold text-sip-secondary mb-1">Nama Pemerintah / Instansi Induk</label>
                            <input type="text" name="nama_instansi" value="{{ old('nama_instansi', $pengaturan->nama_instansi ?? 'Pemerintah Kota Gorontalo') }}" required
                                class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        </div>
                        <div>
                            <label class="block font-semibold text-sip-secondary mb-1">Alamat Lengkap Kantor</label>
                            <input type="text" name="alamat_kantor" value="{{ old('alamat_kantor', $pengaturan->alamat_kantor ?? 'Jalan Ahmad Nadjamuddin Nomor 12') }}"
                                class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        </div>
                        <div>
                            <label class="block font-semibold text-sip-secondary mb-1">Kode Pos</label>
                            <input type="text" name="kode_pos" value="{{ old('kode_pos', $pengaturan->kode_pos ?? '96112') }}"
                                class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        </div>
                        <div>
                            <label class="block font-semibold text-sip-secondary mb-1">Telepon Resmi Kantor</label>
                            <input type="text" name="telepon_kantor" value="{{ old('telepon_kantor', $pengaturan->telepon_kantor ?? '(0435) 821-456') }}"
                                class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        </div>
                        <div>
                            <label class="block font-semibold text-sip-secondary mb-1">Email Resmi Kantor</label>
                            <input type="email" name="email_kantor" value="{{ old('email_kantor', $pengaturan->email_kantor ?? 'disperindag@gorontalokota.go.id') }}"
                                class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        </div>
                    </div>
                </div>

                <div class="border-b border-sip-subtle pb-5">
                    <div class="mb-4">
                        <h3 class="text-sm sm:text-base font-bold text-sip-ink">Pimpinan Instansi (Kepala Dinas) &amp; Tanda Tangan Dokumen</h3>
                        <p class="text-xs text-sip-muted mt-0.5">Jika Kepala Dinas berganti, ubah nama dan NIP di sini. Seluruh dokumen Surat Peringatan (SP) dan laporan otomatis menggunakan data pimpinan terbaru.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-semibold text-sip-secondary mb-1">Nama Lengkap &amp; Gelar Kepala Dinas</label>
                            <input type="text" name="nama_kepala_dinas" value="{{ old('nama_kepala_dinas', $pengaturan->nama_kepala_dinas ?? 'HARYONO SOERONOTO, S.STP., M.SI') }}" required
                                class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-bold text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        </div>
                        <div>
                            <label class="block font-semibold text-sip-secondary mb-1">NIP Kepala Dinas</label>
                            <input type="text" name="nip_kepala_dinas" value="{{ old('nip_kepala_dinas', $pengaturan->nip_kepala_dinas ?? '19820216 200012 1 004') }}" required
                                class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 tabular-nums text-sip-ink font-semibold focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        </div>
                        <div>
                            <label class="block font-semibold text-sip-secondary mb-1">Sebutan Jabatan Pimpinan</label>
                            <input type="text" name="jabatan_kepala_dinas" value="{{ old('jabatan_kepala_dinas', $pengaturan->jabatan_kepala_dinas ?? 'Kepala Dinas') }}" required
                                placeholder="Contoh: Kepala Dinas, Plt. Kepala Dinas"
                                class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        </div>
                        <div>
                            <label class="block font-semibold text-sip-secondary mb-1">Pangkat / Golongan Ruang</label>
                            <input type="text" name="pangkat_kepala_dinas" value="{{ old('pangkat_kepala_dinas', $pengaturan->pangkat_kepala_dinas ?? 'Pembina Tingkat I (IV/b)') }}"
                                placeholder="Contoh: Pembina Tingkat I (IV/b)"
                                class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-sip-secondary mb-1">Format Tembusan Surat SP</label>
                            <textarea name="tembusan_sp" rows="3"
                                class="w-full p-3 bg-sip-surface border border-sip-subtle rounded-sip-12 tabular-nums text-xs text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">{{ old('tembusan_sp', $pengaturan->tembusan_sp ?? "1. Yth. Kepala BKPP Kota Gorontalo\n2. Yang Bersangkutan\n3. Arsip") }}</textarea>
                            <p class="text-[11px] text-sip-muted mt-1">Daftar tembusan resmi pada bagian bawah Surat Peringatan (pisahkan dengan baris baru).</p>
                        </div>
                    </div>
                </div>

                @if(!auth()->user()->isKabid())
                <div class="flex justify-end">
                    <button type="submit"
                        class="w-full sm:w-auto px-6 py-2.5 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-12 text-xs font-bold shadow-sip-sm transition flex items-center justify-center space-x-2 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Identitas &amp; Pimpinan</span>
                    </button>
                </div>
                @endif
            </form>
        </div>

        <!-- ==============================
             TAB 2: PENGATURAN SHIFT (4 SHIFT TERORGANISASI)
             ============================== -->
        <div id="tab-settings-shift" class="settings-tab-panel {{ $currentTab === 'shift' ? 'block' : 'hidden' }} space-y-5">
            <form action="{{ route('admin.pengaturan.update') }}" method="POST" class="space-y-5">
                @csrf
                <input type="hidden" name="active_tab" value="shift">
                <input type="hidden" name="shift_jumat_form" value="1">

                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-sip-ink">Jadwal Jam Kerja Absensi (WITA)</h3>
                        <p class="text-xs text-sip-muted mt-0.5">Konfigurasi jam masuk, jam pulang, batas terlambat, dan batas akhir untuk 4 jenis shift kerja resmi.</p>
                    </div>
                    <!-- Filter sub-navigasi 4 Shift agar mudah fokus di desktop & HP -->
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" onclick="filterShiftCards('all')" id="subshift-btn-all" class="shift-sub-btn px-3 py-1.5 rounded-sip-12 text-xs font-bold bg-sip-primary text-white border border-sip-primary transition cursor-pointer">Semua (4)</button>
                        <button type="button" onclick="filterShiftCards('fullday')" id="subshift-btn-fullday" class="shift-sub-btn px-3 py-1.5 rounded-sip-12 text-xs font-semibold bg-sip-container text-sip-secondary border border-sip-subtle hover:bg-sip-container-secondary transition cursor-pointer">Full Day</button>
                        <button type="button" onclick="filterShiftCards('pagi')" id="subshift-btn-pagi" class="shift-sub-btn px-3 py-1.5 rounded-sip-12 text-xs font-semibold bg-sip-container text-sip-secondary border border-sip-subtle hover:bg-sip-container-secondary transition cursor-pointer">Shift Pagi</button>
                        <button type="button" onclick="filterShiftCards('siang')" id="subshift-btn-siang" class="shift-sub-btn px-3 py-1.5 rounded-sip-12 text-xs font-semibold bg-sip-container text-sip-secondary border border-sip-subtle hover:bg-sip-container-secondary transition cursor-pointer">Shift Siang</button>
                        <button type="button" onclick="filterShiftCards('jumat')" id="subshift-btn-jumat" class="shift-sub-btn px-3 py-1.5 rounded-sip-12 text-xs font-semibold bg-sip-container text-sip-secondary border border-sip-subtle hover:bg-sip-container-secondary transition cursor-pointer">Shift Jumat</button>
                    </div>
                </div>

                <div id="shiftCardsGrid" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <!-- 1. BLOK JAM KERJA FULL DAY -->
                    <div data-shift-card="fullday" class="shift-config-card p-4 sm:p-5 bg-sip-surface rounded-sip-16 border border-sip-subtle shadow-sip-sm hover:shadow-sip-md transition-all duration-200 space-y-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-sip-subtle">
                            <div class="flex items-center space-x-2">
                                <span class="w-2.5 h-2.5 min-w-[10px] min-h-[10px] rounded-full inline-block shrink-0" style="background-color: #2962FF;"></span>
                                <h4 class="text-xs font-bold text-sip-ink uppercase tracking-wide">1. Jam Kerja Full Day</h4>
                            </div>
                            <span class="text-[11px] font-semibold text-sip-secondary bg-sip-container border border-sip-subtle px-2.5 py-0.5 rounded-sip-8 shrink-0">{{ $pengaturan->ambang_sp1 ?? 3 }}x Alpha &rarr; SP-1</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div>
                                <label class="block text-sip-secondary mb-1 font-semibold">Jam Masuk</label>
                                <input type="time" name="jam_masuk" value="{{ old('jam_masuk', substr($pengaturan->jam_masuk ?? '07:30:00', 0, 5)) }}" required
                                    class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary outline-none transition">
                                <span class="text-[11px] text-sip-muted mt-1 block">Mulai presensi datang</span>
                            </div>
                            <div>
                                <label class="block text-sip-secondary mb-1 font-semibold">Jam Pulang</label>
                                <input type="time" name="jam_pulang" value="{{ old('jam_pulang', substr($pengaturan->jam_pulang ?? '16:00:00', 0, 5)) }}" required
                                    class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary outline-none transition">
                                <span class="text-[11px] text-sip-muted mt-1 block">Jam buka tombol absen pulang</span>
                            </div>
                            <div>
                                <label class="block text-sip-secondary mb-1 font-semibold">Batas Terlambat</label>
                                <input type="time" name="batas_terlambat" value="{{ old('batas_terlambat', substr($pengaturan->batas_terlambat ?? '08:30:00', 0, 5)) }}" required
                                    class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary outline-none transition">
                                <span class="text-[11px] text-sip-muted mt-1 block">Lewat jam ini: Terlambat</span>
                            </div>
                            <div>
                                <label class="block text-sip-secondary mb-1 font-semibold">Batas Akhir Masuk</label>
                                <input type="time" name="batas_akhir_masuk" value="{{ old('batas_akhir_masuk', substr($pengaturan->batas_akhir_masuk ?? '11:00:00', 0, 5)) }}" required
                                    class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary outline-none transition">
                                <span class="text-[11px] text-sip-muted mt-1 block">Lewat jam ini: Ditolak / Alpha</span>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-sip-secondary mb-1 font-semibold">Batas Akhir Pulang</label>
                                <input type="time" name="batas_akhir_pulang" value="{{ old('batas_akhir_pulang', substr($pengaturan->batas_akhir_pulang ?? '18:00:00', 0, 5)) }}" required
                                    class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary outline-none transition">
                                <span class="text-[11px] text-sip-muted mt-1 block">Batas maksimal absen pulang sore</span>
                            </div>
                        </div>
                    </div>

                    <!-- 2. BLOK JAM KERJA SHIFT PAGI -->
                    <div data-shift-card="pagi" class="shift-config-card p-4 sm:p-5 bg-sip-surface rounded-sip-16 border border-sip-subtle shadow-sip-sm hover:shadow-sip-md transition-all duration-200 space-y-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-sip-subtle">
                            <div class="flex items-center space-x-2">
                                <span class="w-2.5 h-2.5 min-w-[10px] min-h-[10px] rounded-full inline-block shrink-0" style="background-color: #10B981;"></span>
                                <h4 class="text-xs font-bold text-sip-ink uppercase tracking-wide">2. Jam Kerja Shift Pagi</h4>
                            </div>
                            <span class="text-[11px] font-semibold text-sip-secondary bg-sip-container border border-sip-subtle px-2.5 py-0.5 rounded-sip-8 shrink-0">Disiplin Ketat &rarr; SP</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div>
                                <label class="block text-sip-secondary mb-1 font-semibold">Jam Masuk</label>
                                <input type="time" name="jam_masuk_pagi" value="{{ old('jam_masuk_pagi', substr($pengaturan->jam_masuk_pagi ?? '08:00:00', 0, 5)) }}" required
                                    class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary outline-none transition">
                                <span class="text-[11px] text-sip-muted mt-1 block">Mulai presensi datang shift pagi</span>
                            </div>
                            <div>
                                <label class="block text-sip-secondary mb-1 font-semibold">Jam Pulang</label>
                                <input type="time" name="jam_pulang_pagi" value="{{ old('jam_pulang_pagi', substr($pengaturan->jam_pulang_pagi ?? '12:00:00', 0, 5)) }}" required
                                    class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary outline-none transition">
                                <span class="text-[11px] text-sip-muted mt-1 block">Jam buka tombol absen pulang</span>
                            </div>
                            <div>
                                <label class="block text-sip-secondary mb-1 font-semibold">Batas Terlambat</label>
                                <input type="time" name="batas_terlambat_pagi" value="{{ old('batas_terlambat_pagi', substr($pengaturan->batas_terlambat_pagi ?? '08:15:00', 0, 5)) }}" required
                                    class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary outline-none transition">
                                <span class="text-[11px] text-sip-muted mt-1 block">Lewat jam ini: Terlambat &amp; memicu SP</span>
                            </div>
                            <div>
                                <label class="block text-sip-secondary mb-1 font-semibold">Batas Akhir Pulang</label>
                                <input type="time" name="batas_akhir_pulang_pagi" value="{{ old('batas_akhir_pulang_pagi', substr($pengaturan->batas_akhir_pulang_pagi ?? '15:00:00', 0, 5)) }}" required
                                    class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary outline-none transition">
                                <span class="text-[11px] text-sip-muted mt-1 block">Batas maksimal absen pulang siang</span>
                            </div>
                            <div class="sm:col-span-2">
                                <div class="p-3 bg-sip-container border border-sip-subtle rounded-sip-12 text-sip-secondary text-xs leading-relaxed">
                                    Presensi masuk dibuka sepanjang shift tanpa batas akhir masuk. Keterlambatan langsung memicu akumulasi SP.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. BLOK JAM KERJA SHIFT SIANG -->
                    <div data-shift-card="siang" class="shift-config-card p-4 sm:p-5 bg-sip-surface rounded-sip-16 border border-sip-subtle shadow-sip-sm hover:shadow-sip-md transition-all duration-200 space-y-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-sip-subtle">
                            <div class="flex items-center space-x-2">
                                <span class="w-2.5 h-2.5 min-w-[10px] min-h-[10px] rounded-full inline-block shrink-0" style="background-color: #F59E0B;"></span>
                                <h4 class="text-xs font-bold text-sip-ink uppercase tracking-wide">3. Jam Kerja Shift Siang</h4>
                            </div>
                            <span class="text-[11px] font-semibold text-sip-secondary bg-sip-container border border-sip-subtle px-2.5 py-0.5 rounded-sip-8 shrink-0">Disiplin Ketat &rarr; SP</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div>
                                <label class="block text-sip-secondary mb-1 font-semibold">Jam Masuk</label>
                                <input type="time" name="jam_masuk_siang" value="{{ old('jam_masuk_siang', substr($pengaturan->jam_masuk_siang ?? '12:00:00', 0, 5)) }}" required
                                    class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary outline-none transition">
                                <span class="text-[11px] text-sip-muted mt-1 block">Mulai presensi datang shift siang</span>
                            </div>
                            <div>
                                <label class="block text-sip-secondary mb-1 font-semibold">Jam Pulang</label>
                                <input type="time" name="jam_pulang_siang" value="{{ old('jam_pulang_siang', substr($pengaturan->jam_pulang_siang ?? '16:00:00', 0, 5)) }}" required
                                    class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary outline-none transition">
                                <span class="text-[11px] text-sip-muted mt-1 block">Jam buka tombol absen pulang</span>
                            </div>
                            <div>
                                <label class="block text-sip-secondary mb-1 font-semibold">Batas Terlambat</label>
                                <input type="time" name="batas_terlambat_siang" value="{{ old('batas_terlambat_siang', substr($pengaturan->batas_terlambat_siang ?? '12:15:00', 0, 5)) }}" required
                                    class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary outline-none transition">
                                <span class="text-[11px] text-sip-muted mt-1 block">Lewat jam ini: Terlambat &amp; memicu SP</span>
                            </div>
                            <div>
                                <label class="block text-sip-secondary mb-1 font-semibold">Batas Akhir Pulang</label>
                                <input type="time" name="batas_akhir_pulang_siang" value="{{ old('batas_akhir_pulang_siang', substr($pengaturan->batas_akhir_pulang_siang ?? '18:00:00', 0, 5)) }}" required
                                    class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary outline-none transition">
                                <span class="text-[11px] text-sip-muted mt-1 block">Batas maksimal absen pulang sore</span>
                            </div>
                            <div class="sm:col-span-2">
                                <div class="p-3 bg-sip-container border border-sip-subtle rounded-sip-12 text-sip-secondary text-xs leading-relaxed">
                                    Presensi masuk dibuka sepanjang shift tanpa batas akhir masuk. Keterlambatan langsung memicu akumulasi SP.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4. BLOK JAM KERJA SHIFT JUMAT -->
                    <div data-shift-card="jumat" class="shift-config-card p-4 sm:p-5 bg-sip-surface rounded-sip-16 border border-sip-subtle shadow-sip-sm hover:shadow-sip-md transition-all duration-200 space-y-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-sip-subtle">
                            <div class="flex items-center space-x-2">
                                <span class="w-2.5 h-2.5 min-w-[10px] min-h-[10px] rounded-full inline-block shrink-0" style="background-color: #7C3AED;"></span>
                                <h4 class="text-xs font-bold text-sip-ink uppercase tracking-wide">4. Jam Kerja Shift Jumat</h4>
                            </div>
                            @if($jumatConfigured)
                                <span class="text-[11px] font-bold bg-sip-success-soft text-sip-success-text border border-sip-success-border px-2.5 py-0.5 rounded-sip-8 shrink-0">Aktif</span>
                            @else
                                <span class="text-[11px] font-bold bg-sip-warning-soft text-sip-warning-text border border-sip-warning-border px-2.5 py-0.5 rounded-sip-8 shrink-0">Belum Diisi</span>
                            @endif
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div>
                                <label class="block text-sip-secondary mb-1 font-semibold">Jam Masuk</label>
                                <input type="time" name="jam_masuk_jumat" value="{{ old('jam_masuk_jumat', !empty($pengaturan->jam_masuk_jumat) ? substr($pengaturan->jam_masuk_jumat, 0, 5) : '') }}"
                                    class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary outline-none transition">
                                <span class="text-[11px] text-sip-muted mt-1 block">Jam masuk wajib hari Jumat</span>
                            </div>
                            <div>
                                <label class="block text-sip-secondary mb-1 font-semibold">Jam Pulang</label>
                                <input type="time" name="jam_pulang_jumat" value="{{ old('jam_pulang_jumat', $jumatPulangDefault) }}"
                                    class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary outline-none transition">
                                <span class="text-[11px] text-sip-muted mt-1 block">Jam pulang / akhir kegiatan Jumat</span>
                            </div>
                            <div>
                                <label class="block text-sip-secondary mb-1 font-semibold">Batas Keterlambatan</label>
                                <input type="time" name="batas_terlambat_jumat" value="{{ old('batas_terlambat_jumat', !empty($pengaturan->batas_terlambat_jumat) ? substr($pengaturan->batas_terlambat_jumat, 0, 5) : '') }}"
                                    class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary outline-none transition">
                                <span class="text-[11px] text-sip-muted mt-1 block">Lewat jam ini: Terlambat</span>
                            </div>
                            <div>
                                <label class="block text-sip-secondary mb-1 font-semibold">Batas Akhir Pulang</label>
                                <input type="time" name="batas_akhir_pulang_jumat" value="{{ old('batas_akhir_pulang_jumat', !empty($pengaturan->batas_akhir_pulang_jumat) ? substr($pengaturan->batas_akhir_pulang_jumat, 0, 5) : '') }}"
                                    class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-medium text-sip-ink text-xs focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary outline-none transition">
                                <span class="text-[11px] text-sip-muted mt-1 block">Batas maksimal absen pulang Shift Jumat</span>
                            </div>
                            <div class="sm:col-span-2">
                                <div class="p-3 bg-sip-container border border-sip-subtle rounded-sip-12 text-sip-secondary text-xs leading-relaxed">
                                    Hari Jumat adalah hari kerja reguler (tanpa batas akhir masuk, presensi masuk dibuka sepanjang shift). Lengkapi ke-4 kolom waktu di atas agar pegawai dengan jadwal Shift Jumat dapat melakukan presensi GPS &amp; kamera.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @if(!auth()->user()->isKabid())
                <div class="flex justify-end pt-2 border-t border-sip-subtle">
                    <button type="submit"
                        class="w-full sm:w-auto px-6 py-2.5 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-12 text-xs font-bold shadow-sip-sm transition flex items-center justify-center space-x-2 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Pengaturan Shift</span>
                    </button>
                </div>
                @endif
            </form>
        </div>

        <!-- ==============================
             TAB 3: LOKASI & RADIUS ABSENSI
             ============================== -->
        <div id="tab-settings-lokasi" class="settings-tab-panel {{ $currentTab === 'lokasi' ? 'block' : 'hidden' }} space-y-6">
            <form action="{{ route('admin.pengaturan.update') }}" method="POST" class="space-y-5 w-full">
                @csrf
                <input type="hidden" name="active_tab" value="lokasi">

                <div>
                    <h3 class="text-sm sm:text-base font-bold text-sip-ink">Lokasi &amp; Geofencing Presensi GPS</h3>
                    <p class="text-xs text-sip-muted mt-0.5">Menentukan koordinat pusat kantor dan radius jarak toleransi wajib untuk seluruh shift kerja (termasuk Shift Jumat).</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label class="block text-sip-secondary mb-1 font-semibold">Titik Koordinat Kantor (Lat, Long)</label>
                        <input type="text" name="titik_koordinat" value="{{ old('titik_koordinat', $pengaturan->titik_koordinat ?? '0.5375000,123.0625000') }}" required
                            class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 tabular-nums text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition" placeholder="0.5375000, 123.0625000">
                    </div>
                    <div>
                        <label class="block text-sip-secondary mb-1 font-semibold">Radius Toleransi (Meter)</label>
                        <input type="number" name="radius_absensi_meter" min="10" max="5000" value="{{ old('radius_absensi_meter', $pengaturan->radius_absensi_meter ?? 50) }}" required
                            class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-bold text-sip-primary focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                    </div>
                </div>

                <div class="p-3.5 bg-sip-primary-soft border border-sip-primary-border rounded-sip-12 text-xs text-sip-primary-hover">
                    Presensi di luar radius toleransi maksimal otomatis ditolak oleh sistem validasi GPS server.
                </div>

                @if(!auth()->user()->isKabid())
                <div class="flex justify-end pt-2 border-t border-sip-subtle">
                    <button type="submit"
                        class="w-full sm:w-auto px-6 py-2.5 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-12 text-xs font-bold shadow-sip-sm transition flex items-center justify-center space-x-2 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Lokasi &amp; Radius</span>
                    </button>
                </div>
                @endif
            </form>
        </div>

        <!-- ==============================
             TAB 4: BOBOT IKP & SURAT PERINGATAN
             ============================== -->
        <div id="tab-settings-ikp-sp" class="settings-tab-panel {{ $currentTab === 'ikp-sp' ? 'block' : 'hidden' }} space-y-6">
            <form action="{{ route('admin.pengaturan.update') }}" method="POST" class="space-y-6 w-full">
                @csrf
                <input type="hidden" name="active_tab" value="ikp-sp">

                <!-- Bobot IKP -->
                <div class="border-b border-sip-subtle pb-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-4">
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-sip-ink">Bobot Indeks Kinerja Pegawai (IKP)</h3>
                            <p class="text-xs text-sip-muted mt-0.5">Total akumulasi ketiga komponen bobot harus berjumlah tepat 100%.</p>
                        </div>
                        <span id="labelTotalBobot" class="self-start sm:self-center px-3 py-1 rounded-full text-xs font-bold bg-sip-success-soft text-sip-success-text border border-sip-success-border">
                            Total Bobot: 100% (Valid)
                        </span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                        <div class="p-3.5 bg-sip-container rounded-sip-12 border border-sip-subtle space-y-2">
                            <div class="flex justify-between items-center">
                                <label class="font-bold text-sip-ink">1. Kehadiran &amp; Ketepatan</label>
                                <span class="tabular-nums font-bold text-sip-primary" id="valBobotKehadiran">{{ old('bobot_kehadiran', $pengaturan->bobot_kehadiran ?? 60) }}%</span>
                            </div>
                            <input type="number" name="bobot_kehadiran" id="inputBobotKehadiran" min="0" max="100" value="{{ old('bobot_kehadiran', $pengaturan->bobot_kehadiran ?? 60) }}" oninput="hitungTotalBobot()"
                                class="w-full h-9 px-3 bg-sip-surface border border-sip-subtle rounded-sip-8 text-xs font-bold text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                            <span class="text-[11px] text-sip-muted block">Dihitung dari presensi harian</span>
                        </div>
                        <div class="p-3.5 bg-sip-container rounded-sip-12 border border-sip-subtle space-y-2">
                            <div class="flex justify-between items-center">
                                <label class="font-bold text-sip-ink">2. Produktivitas Kerja</label>
                                <span class="tabular-nums font-bold text-sip-primary" id="valBobotProduktivitas">{{ old('bobot_produktivitas', $pengaturan->bobot_produktivitas ?? 25) }}%</span>
                            </div>
                            <input type="number" name="bobot_produktivitas" id="inputBobotProduktivitas" min="0" max="100" value="{{ old('bobot_produktivitas', $pengaturan->bobot_produktivitas ?? 25) }}" oninput="hitungTotalBobot()"
                                class="w-full h-9 px-3 bg-sip-surface border border-sip-subtle rounded-sip-8 text-xs font-bold text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                            <span class="text-[11px] text-sip-muted block">Dihitung dari laporan kegiatan</span>
                        </div>
                        <div class="p-3.5 bg-sip-container rounded-sip-12 border border-sip-subtle space-y-2">
                            <div class="flex justify-between items-center">
                                <label class="font-bold text-sip-ink">3. Kualitas Kerja</label>
                                <span class="tabular-nums font-bold text-sip-primary" id="valBobotKualitas">{{ old('bobot_kualitas', $pengaturan->bobot_kualitas ?? 15) }}%</span>
                            </div>
                            <input type="number" name="bobot_kualitas" id="inputBobotKualitas" min="0" max="100" value="{{ old('bobot_kualitas', $pengaturan->bobot_kualitas ?? 15) }}" oninput="hitungTotalBobot()"
                                class="w-full h-9 px-3 bg-sip-surface border border-sip-subtle rounded-sip-8 text-xs font-bold text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                            <span class="text-[11px] text-sip-muted block">Penilaian mutu atasan/admin</span>
                        </div>
                    </div>
                </div>

                <!-- Pengaturan Surat Peringatan -->
                <div class="border-b border-sip-subtle pb-5">
                    <div class="mb-4">
                        <h3 class="text-sm sm:text-base font-bold text-sip-ink">Ambang Batas Pemicu Surat Peringatan (SP)</h3>
                        <p class="text-xs text-sip-muted mt-0.5">Menentukan batas pelanggaran pemicu draf SP. Penomoran surat resmi diisi manual saat menerbitkan SP.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div>
                            <label class="block text-sip-secondary mb-1 font-semibold">Akumulasi SP-1 (Hari Alpha)</label>
                            <input type="number" name="ambang_sp1" value="{{ old('ambang_sp1', $pengaturan->ambang_sp1 ?? 3) }}" min="1" max="30"
                                class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-bold text-sip-warning-text focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        </div>
                        <div>
                            <label class="block text-sip-secondary mb-1 font-semibold">Akumulasi SP-2 (Hari Alpha)</label>
                            <input type="number" name="ambang_sp2" value="{{ old('ambang_sp2', $pengaturan->ambang_sp2 ?? 6) }}" min="1" max="60"
                                class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-bold text-orange-700 focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        </div>
                        <div>
                            <label class="block text-sip-secondary mb-1 font-semibold">Akumulasi SP-3 (Hari Alpha)</label>
                            <input type="number" name="ambang_sp3" value="{{ old('ambang_sp3', $pengaturan->ambang_sp3 ?? 9) }}" min="1" max="90"
                                class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 font-bold text-sip-danger-text focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        </div>
                    </div>
                </div>

                @if(!auth()->user()->isKabid())
                <div class="flex justify-end">
                    <button type="submit"
                        class="w-full sm:w-auto px-6 py-2.5 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-12 text-xs font-bold shadow-sip-sm transition flex items-center justify-center space-x-2 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Bobot IKP &amp; SP</span>
                    </button>
                </div>
                @endif
            </form>
        </div>

        <!-- ==============================
             TAB 5: MANAJEMEN AKUN ADMINISTRATOR
             ============================== -->
        <div id="tab-settings-admin" class="settings-tab-panel {{ $currentTab === 'admin' ? 'block' : 'hidden' }} space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-sip-subtle">
                <div>
                    <h3 class="font-display text-sm sm:text-base font-bold text-sip-ink">Manajemen Akun Administrator</h3>
                    <p class="text-xs text-sip-muted mt-0.5">Kelola petugas personalia dan Kepala Bidang yang memiliki akses panel administrator sistem.</p>
                </div>
                @if(!auth()->user()->isKabid())
                <button type="button" onclick="openModal('modalTambahAdmin')"
                    class="h-10 px-4 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-12 text-xs font-bold shadow-sip-sm transition flex items-center justify-center space-x-2 shrink-0 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Admin Baru</span>
                </button>
                @endif
            </div>

            <!-- Tabel Daftar Administrator (Desktop >= md) -->
            <div class="hidden md:block overflow-x-auto rounded-sip-12 border border-sip-subtle">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-sip-container text-sip-secondary font-semibold border-b border-sip-subtle">
                        <tr>
                            <th class="py-3 px-3.5 whitespace-nowrap">Administrator</th>
                            <th class="py-3 px-3 whitespace-nowrap">Username</th>
                            <th class="py-3 px-3 whitespace-nowrap">Email Dinas</th>
                            <th class="py-3 px-3 text-center whitespace-nowrap">Peran</th>
                            <th class="py-3 px-3 text-center whitespace-nowrap">Status</th>
                            <th class="py-3 px-3 text-center whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sip-secondary" id="tabelAdminBody">
                        @forelse($adminUsers ?? [] as $adm)
                        <tr class="hover:bg-sip-container/70 transition">
                            <td class="py-3.5 px-3.5 whitespace-nowrap">
                                <div class="flex items-center space-x-3">
                                    <div class="w-8 h-8 rounded-full bg-sip-primary text-white font-bold text-xs flex items-center justify-center shrink-0 shadow-sip-sm">
                                        {{ strtoupper(substr($adm->nama ?? 'AD', 0, 2)) }}
                                    </div>
                                    <div>
                                        <p class="font-bold text-sip-ink">{{ $adm->nama }}</p>
                                        <span class="text-[11px] text-sip-muted tabular-nums">ID: ADM-{{ str_pad($adm->id, 3, '0', STR_PAD_LEFT) }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-3 tabular-nums font-bold text-sip-ink whitespace-nowrap">{{ $adm->username }}</td>
                            <td class="py-3.5 px-3 tabular-nums text-sip-secondary whitespace-nowrap">{{ $adm->email }}</td>
                            <td class="py-3.5 px-3 text-center align-middle whitespace-nowrap">
                                <div class="flex items-center justify-center">
                                    @if($adm->isKabid())
                                        <span class="flex flex-col items-center justify-center text-center text-sip-primary-hover text-xs font-semibold leading-tight">
                                            <span>Kabid</span>
                                            <span>{{ $adm->bidang }}</span>
                                        </span>
                                    @elseif($adm->isSuperAdmin())
                                        <span class="flex flex-col items-center justify-center text-center text-sip-success-text text-xs font-semibold leading-tight">
                                            <span>Super</span>
                                            <span>Admin</span>
                                        </span>
                                    @else
                                        <span class="flex flex-col items-center justify-center text-center text-sky-700 text-xs font-semibold leading-tight">
                                            <span>Admin</span>
                                            <span>Kepegawaian</span>
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-3 text-center align-middle whitespace-nowrap">
                                <div class="flex items-center justify-center">
                                    @php $isAktifAdm = strtolower($adm->status ?? 'aktif') === 'aktif'; @endphp
                                    <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full border {{ $isAktifAdm ? 'bg-sip-success-soft text-sip-success-text border-sip-success-border' : 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border' }} text-xs font-semibold whitespace-nowrap">{{ ucfirst($adm->status) }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-3 text-center align-middle whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    @php
                                        $canManageAdm = !auth()->user()->isKabid()
                                            && (auth()->user()->isSuperAdmin() || (!$adm->isSuperAdmin() && (!empty($adm->bidang) || $adm->id === auth()->id())));
                                    @endphp
                                    @if($canManageAdm)
                                    <button type="button" onclick="openEditAdminModal({{ $adm->id }}, '{{ addslashes($adm->username) }}', '{{ addslashes($adm->nama) }}', '{{ addslashes($adm->email) }}', '{{ $adm->status }}', {{ auth()->user()->isSuperAdmin() && $adm->id !== auth()->id() ? 'true' : 'false' }}, '{{ addslashes($adm->bidang ?? '') }}')" class="p-1.5 bg-sip-primary-soft text-sip-primary hover:bg-blue-100 hover:text-sip-primary-hover border border-sip-primary-border rounded-sip-8 transition cursor-pointer" title="Edit Admin">
                                        <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>
                                    <button type="button" onclick="openResetAdminModal({{ $adm->id }}, '{{ addslashes($adm->nama) }}')" class="p-1.5 bg-sip-warning-soft text-sip-warning-text hover:bg-amber-100 border border-sip-warning-border rounded-sip-8 transition cursor-pointer" title="Reset Kata Sandi (admin.123)">
                                        <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                        </svg>
                                    </button>
                                    @else
                                    <span class="text-xs text-sip-muted italic">{{ auth()->user()->isKabid() ? 'Khusus Admin Global' : 'Khusus Super Admin' }}</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="py-4 text-center text-sip-muted">Belum ada administrator terdaftar.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Tampilan Kartu Mobile Administrator (< md) -->
            <div class="md:hidden space-y-3">
                @forelse($adminUsers ?? [] as $adm)
                @php $isAktifAdm = strtolower($adm->status ?? 'aktif') === 'aktif'; @endphp
                <div class="p-3.5 rounded-sip-12 border border-sip-subtle bg-sip-container space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center space-x-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-full bg-sip-primary text-white font-bold text-xs flex items-center justify-center shrink-0">
                                {{ strtoupper(substr($adm->nama ?? 'AD', 0, 2)) }}
                            </div>
                            <div class="min-w-0">
                                <p class="font-bold text-sip-ink text-xs truncate">{{ $adm->nama }}</p>
                                <p class="text-[11px] text-sip-muted tabular-nums truncate">{{ $adm->username }} &bull; {{ $adm->email }}</p>
                            </div>
                        </div>
                        <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-full border {{ $isAktifAdm ? 'bg-sip-success-soft text-sip-success-text border-sip-success-border' : 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border' }} text-[11px] font-semibold">{{ ucfirst($adm->status) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-sip-subtle text-xs">
                        <span class="font-semibold {{ $adm->isKabid() ? 'text-sip-primary-hover' : ($adm->isSuperAdmin() ? 'text-sip-success-text' : 'text-sky-700') }}">
                            {{ $adm->isKabid() ? 'Kabid ' . $adm->bidang : ($adm->isSuperAdmin() ? 'Super Admin' : 'Admin Kepegawaian') }}
                        </span>
                        @php
                            $canManageAdmMobile = !auth()->user()->isKabid()
                                && (auth()->user()->isSuperAdmin() || (!$adm->isSuperAdmin() && (!empty($adm->bidang) || $adm->id === auth()->id())));
                        @endphp
                        @if($canManageAdmMobile)
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="openResetAdminModal({{ $adm->id }}, '{{ addslashes($adm->nama) }}')" class="px-2.5 py-1 bg-sip-warning-soft text-sip-warning-text hover:bg-amber-100 border border-sip-warning-border rounded-sip-8 text-xs font-semibold cursor-pointer">Reset Sandi</button>
                            <button type="button" onclick="openEditAdminModal({{ $adm->id }}, '{{ addslashes($adm->username) }}', '{{ addslashes($adm->nama) }}', '{{ addslashes($adm->email) }}', '{{ $adm->status }}', {{ auth()->user()->isSuperAdmin() && $adm->id !== auth()->id() ? 'true' : 'false' }}, '{{ addslashes($adm->bidang ?? '') }}')" class="px-3 py-1 bg-sip-primary-soft text-sip-primary hover:bg-blue-100 border border-sip-primary-border rounded-sip-8 text-xs font-semibold cursor-pointer">Edit Admin</button>
                        </div>
                        @endif
                    </div>
                </div>
                @empty
                <p class="text-xs text-center text-sip-muted py-4">Belum ada administrator terdaftar.</p>
                @endforelse
            </div>
        </div>

        <!-- ==============================
             TAB 6: KALENDER HARI LIBUR
             ============================== -->
        @if(!auth()->user()->isKabid())
        <div id="tab-settings-libur" class="settings-tab-panel {{ $currentTab === 'libur' ? 'block' : 'hidden' }} space-y-5">
            <div>
                <h3 class="text-sm sm:text-base font-bold text-sip-ink">Daftar Hari Libur Resmi &amp; Cuti Bersama</h3>
                <p class="text-xs text-sip-muted mt-0.5">Tanggal pada daftar ini dikecualikan dari presensi reguler dan otomatisasi Alpha.</p>
            </div>
            <form action="{{ route('admin.pengaturan.hari-libur.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 items-end gap-3 text-xs">
                @csrf
                <div class="sm:col-span-3">
                    <label class="block text-sip-secondary font-semibold mb-1">Tanggal</label>
                    <input type="date" name="tanggal" required class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                </div>
                <div class="sm:col-span-6">
                    <label class="block text-sip-secondary font-semibold mb-1">Nama Hari Libur</label>
                    <input type="text" name="nama_libur" required placeholder="Mis. Libur Nasional / Cuti Bersama" class="w-full h-10 px-3 bg-sip-surface border border-sip-subtle rounded-sip-12 text-sip-ink placeholder:text-sip-muted focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                </div>
                <button type="submit" class="sm:col-span-3 w-full h-10 px-4 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white font-bold rounded-sip-12 shadow-sip-sm cursor-pointer transition">Tambah Hari Libur</button>
            </form>

            <div class="hidden md:block overflow-x-auto rounded-sip-12 border border-sip-subtle">
                <table class="w-full text-left text-xs">
                    <thead class="bg-sip-container text-sip-secondary font-semibold border-b border-sip-subtle">
                        <tr>
                            <th class="py-2.5 px-3">Tanggal</th>
                            <th class="py-2.5 px-3">Keterangan</th>
                            <th class="py-2.5 px-3 text-center">Sumber</th>
                            <th class="py-2.5 px-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sip-secondary">
                        @forelse($hariLiburList ?? [] as $libur)
                        <tr class="hover:bg-sip-container/60 transition">
                            <td class="py-2.5 px-3 tabular-nums">{{ \Carbon\Carbon::parse($libur->tanggal)->format('d/m/Y') }}</td>
                            <td class="py-2.5 px-3 font-semibold text-sip-ink">{{ $libur->nama_libur }}</td>
                            <td class="py-2.5 px-3 text-center uppercase text-[10px] font-bold text-sip-muted">{{ $libur->sumber }}</td>
                            <td class="py-2.5 px-3 text-center">
                                <form action="{{ route('admin.pengaturan.hari-libur.destroy', $libur->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 bg-sip-danger-soft hover:bg-red-100 text-sip-danger-text border border-sip-danger-border rounded-sip-8 text-xs font-bold transition cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="py-4 text-center text-sip-muted">Belum ada hari libur tersimpan di database lokal.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="md:hidden space-y-2.5">
                @forelse($hariLiburList ?? [] as $libur)
                <div class="p-3 rounded-sip-12 border border-sip-subtle bg-sip-container flex items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <p class="font-bold text-sip-ink truncate">{{ $libur->nama_libur }}</p>
                        <p class="text-[11px] text-sip-muted tabular-nums">{{ \Carbon\Carbon::parse($libur->tanggal)->format('d/m/Y') }} &bull; {{ strtoupper($libur->sumber) }}</p>
                    </div>
                    <form action="{{ route('admin.pengaturan.hari-libur.destroy', $libur->id) }}" method="POST" class="shrink-0">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-2.5 py-1 bg-sip-danger-soft hover:bg-red-100 text-sip-danger-text border border-sip-danger-border rounded-sip-8 text-xs font-bold cursor-pointer">Hapus</button>
                    </form>
                </div>
                @empty
                <p class="text-xs text-center text-sip-muted py-4">Belum ada hari libur tersimpan di database lokal.</p>
                @endforelse
            </div>
        </div>
        @endif
    </div>
</div>

<script>
function openSettingsTab(tabKey) {
    document.querySelectorAll('.settings-tab-panel').forEach(panel => {
        panel.classList.add('hidden');
        panel.classList.remove('block');
    });
    document.querySelectorAll('.settings-tab-btn').forEach(btn => {
        btn.classList.remove('font-bold', 'text-sip-primary', 'border-sip-primary');
        btn.classList.add('font-medium', 'text-sip-muted', 'border-transparent');
    });

    const targetPanel = document.getElementById('tab-settings-' + tabKey);
    const targetBtn = document.getElementById('btn-settings-' + tabKey);
    if (targetPanel) {
        targetPanel.classList.remove('hidden');
        targetPanel.classList.add('block');
    }
    if (targetBtn) {
        targetBtn.classList.add('font-bold', 'text-sip-primary', 'border-sip-primary');
        targetBtn.classList.remove('font-medium', 'text-sip-muted', 'border-transparent');
    }

    if (window.history && window.history.replaceState) {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabKey);
        window.history.replaceState({}, '', url.toString());
    }
}

function filterShiftCards(shiftKey) {
    const grid = document.getElementById('shiftCardsGrid');
    const cards = document.querySelectorAll('.shift-config-card');
    const btns = document.querySelectorAll('.shift-sub-btn');

    btns.forEach(btn => {
        btn.classList.remove('font-bold', 'bg-sip-primary', 'text-white', 'border-sip-primary');
        btn.classList.add('font-semibold', 'bg-sip-container', 'text-sip-secondary', 'border-sip-subtle');
    });

    const activeBtn = document.getElementById('subshift-btn-' + shiftKey);
    if (activeBtn) {
        activeBtn.classList.add('font-bold', 'bg-sip-primary', 'text-white', 'border-sip-primary');
        activeBtn.classList.remove('font-semibold', 'bg-sip-container', 'text-sip-secondary', 'border-sip-subtle');
    }

    if (grid) {
        if (shiftKey === 'all') {
            grid.classList.add('lg:grid-cols-2');
        } else {
            grid.classList.remove('lg:grid-cols-2');
        }
    }

    cards.forEach(card => {
        if (shiftKey === 'all' || card.getAttribute('data-shift-card') === shiftKey) {
            card.classList.remove('hidden');
        } else {
            card.classList.add('hidden');
        }
    });
}

function hitungTotalBobot() {
    const kEl = document.getElementById('inputBobotKehadiran');
    const pEl = document.getElementById('inputBobotProduktivitas');
    const qEl = document.getElementById('inputBobotKualitas');
    if (!kEl || !pEl || !qEl) return;

    const k = parseFloat(kEl.value) || 0;
    const p = parseFloat(pEl.value) || 0;
    const q = parseFloat(qEl.value) || 0;
    const total = Math.round((k + p + q) * 100) / 100;

    document.getElementById('valBobotKehadiran').textContent = `${k}%`;
    document.getElementById('valBobotProduktivitas').textContent = `${p}%`;
    document.getElementById('valBobotKualitas').textContent = `${q}%`;

    const label = document.getElementById('labelTotalBobot');
    if (Math.abs(total - 100) < 0.01) {
        label.className = 'self-start sm:self-center px-3 py-1 rounded-full text-xs font-bold bg-sip-success-soft text-sip-success-text border border-sip-success-border';
        label.textContent = `Total Bobot: ${total}% (Valid)`;
    } else {
        label.className = 'self-start sm:self-center px-3 py-1 rounded-full text-xs font-bold bg-sip-danger-soft text-sip-danger-text border border-sip-danger-border';
        label.textContent = `Total Bobot: ${total}% (Wajib 100%)`;
    }
}

document.addEventListener('DOMContentLoaded', function () {
    hitungTotalBobot();
});
</script>
@endsection
