@extends('layouts.pegawai')

@section('title', 'Pengajuan - Panel Pegawai')

@section('header_title', 'Pengajuan Izin & Cuti')
@section('header_subtitle', 'Layanan pengajuan permohonan dispensasi terpadu pegawai')

@section('content')
<div class="space-y-6">

    <!-- Flash Message Notifikasi -->
    @if(session('success'))
    <div class="p-4 rounded-sip-16 bg-sip-success-soft border border-sip-success-border text-sip-success-text flex items-start space-x-3 shadow-sip-sm animate-in fade-in duration-200">
        <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div class="flex-1 text-xs">
            <h4 class="font-bold text-sm text-sip-success-text">Permohonan Berhasil Diproses</h4>
            <p class="mt-0.5">{{ session('success') }}</p>
        </div>
    </div>
    @endif

    @if(session('error') || $errors->any())
    <div class="p-4 rounded-sip-16 bg-sip-danger-soft border border-sip-danger-border text-sip-danger-text flex items-start space-x-3 shadow-sip-sm animate-in fade-in duration-200">
        <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <div class="flex-1 text-xs">
            <h4 class="font-bold text-sm text-sip-danger-text">Gagal Memproses Permohonan</h4>
            @if(session('error'))
                <p class="mt-0.5">{{ session('error') }}</p>
            @endif
            @if($errors->any())
            <ul class="list-disc list-inside mt-1 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            @endif
        </div>
    </div>
    @endif

    <div class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle p-5 shadow-sip-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="inline-flex items-center space-x-2 px-2.5 py-0.5 rounded-full bg-sip-primary-soft text-sip-primary-hover text-xs font-semibold mb-1 border border-sip-primary-border">
                <span class="w-1.5 h-1.5 rounded-full bg-sip-primary"></span>
                <span>Layanan Pengajuan Terpadu Pegawai</span>
            </div>
            <h2 class="font-display text-lg font-bold text-sip-ink">Pengajuan Izin, Sakit, Cuti Tahunan &amp; Penugasan Dinas Luar</h2>
            <p class="text-xs text-sip-muted mt-0.5">Permohonan resmi dispensasi izin/sakit, cuti tahunan, dan penugasan dinas luar (SPT) ke pimpinan SKPD</p>
        </div>
        <div class="p-3 rounded-sip-12 bg-sip-success-soft/60 border border-sip-success-border shrink-0 font-display">
            <span class="text-[11px] font-semibold text-sip-success-text block">Kuota Cuti Tahunan ({{ $tahunAktif ?? date('Y') }})</span>
            <p class="text-sm font-extrabold text-sip-ink mt-0.5">Sisa {{ $sisaCuti ?? 12 }} / {{ $kuotaCuti ?? 12 }} Hari Kerja</p>
            <span class="text-[10px] text-sip-muted">Terpakai: {{ $cutiDigunakan ?? 0 }} hari kerja disetujui</span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Form Pengajuan Baru: Izin, Cuti, Sakit, dan Dinas Luar -->
        <div id="formPengajuanCard" class="lg:col-span-2 bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle p-4 sm:p-6 shadow-sip-md space-y-4">
            <h3 class="text-base font-bold text-sip-ink pb-2 border-b border-sip-subtle">Buat Permohonan Pengajuan Baru</h3>

            <form action="{{ route('pegawai.pengajuan.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <!-- Pilihan Radio: 4 JENIS RESMI (IZIN, SAKIT, CUTI, & DINAS LUAR) -->
                <div>
                    <label class="block text-xs font-bold text-sip-secondary mb-2">Pilih Jenis Pengajuan <span class="text-red-500">*</span></label>
                    @php
                        $requestedJenis = request('jenis');
                        $defaultJenis = in_array($requestedJenis, ['Izin', 'Sakit', 'Cuti', 'Dinas Luar'], true) ? $requestedJenis : 'Cuti';
                        $selectedJenis = old('jenis', $defaultJenis);
                    @endphp
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                        <label class="p-3.5 border-2 border-sip-warning-border bg-sip-warning-soft/50 rounded-sip-12 flex items-center space-x-3 cursor-pointer hover:border-amber-500 transition">
                            <input type="radio" name="jenis" value="Izin" {{ $selectedJenis === 'Izin' ? 'checked' : '' }} required class="w-4 h-4 text-amber-600 focus:ring-amber-500 accent-amber-600 shrink-0" onchange="updateDokumenRequirementUi()">
                            <div>
                                <span class="text-xs font-bold text-sip-ink block">Izin</span>
                                <span class="text-[11px] text-sip-muted">Lampiran opsional</span>
                            </div>
                        </label>

                        <label class="p-3.5 border-2 border-sip-info-border bg-sip-info-soft/60 rounded-sip-12 flex items-center space-x-3 cursor-pointer hover:border-sky-500 transition">
                            <input type="radio" name="jenis" value="Sakit" {{ $selectedJenis === 'Sakit' ? 'checked' : '' }} class="w-4 h-4 text-sky-600 focus:ring-sky-500 accent-sky-600 shrink-0" onchange="updateDokumenRequirementUi()">
                            <div>
                                <span class="text-xs font-bold text-sip-info-text block">Sakit</span>
                                <span class="text-[11px] text-sky-700">Lampiran opsional</span>
                            </div>
                        </label>

                        <label class="p-3.5 border-2 border-sip-success-border bg-sip-success-soft/50 rounded-sip-12 flex items-center space-x-3 cursor-pointer hover:border-emerald-600 transition">
                            <input type="radio" name="jenis" value="Cuti" {{ $selectedJenis === 'Cuti' ? 'checked' : '' }} class="w-4 h-4 text-emerald-600 focus:ring-emerald-500 accent-emerald-600 shrink-0" onchange="updateDokumenRequirementUi()">
                            <div>
                                <span class="text-xs font-bold text-sip-ink block">Cuti Tahunan</span>
                                <span class="text-[11px] text-sip-muted">Wajib formulir/SK</span>
                            </div>
                        </label>

                        <label class="p-3.5 border-2 border-sip-primary-border bg-sip-primary-soft/60 rounded-sip-12 flex items-center space-x-3 cursor-pointer hover:border-sip-primary transition">
                            <input type="radio" name="jenis" value="Dinas Luar" {{ $selectedJenis === 'Dinas Luar' ? 'checked' : '' }} class="w-4 h-4 text-sip-primary focus:ring-sip-primary accent-[#2962FF] shrink-0" onchange="updateDokumenRequirementUi()">
                            <div>
                                <span class="text-xs font-bold text-sip-primary-hover block">Dinas Luar (SPT)</span>
                                <span class="text-[11px] text-sip-primary">Wajib lampirkan SPT</span>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-sip-secondary mb-1">Mulai Tanggal <span class="text-red-500">*</span></label>
                        <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', \Carbon\Carbon::today('Asia/Makassar')->toDateString()) }}" required
                            class="w-full text-xs bg-sip-surface border border-sip-subtle rounded-sip-12 p-2.5 text-sip-ink focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary focus:outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-sip-secondary mb-1">Sampai Tanggal <span class="text-red-500">*</span></label>
                        <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', \Carbon\Carbon::today('Asia/Makassar')->toDateString()) }}" required
                            class="w-full text-xs bg-sip-surface border border-sip-subtle rounded-sip-12 p-2.5 text-sip-ink focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary focus:outline-none transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-sip-secondary mb-1">Keterangan / Alasan / Nomor Surat Perintah Tugas <span class="text-red-500">*</span></label>
                    <textarea name="alasan" rows="3" required
                        placeholder="Jika Izin: Tuliskan alasan keperluan izin&#10;Jika Sakit: Tuliskan keluhan atau keterangan sakit&#10;Jika Cuti: Tuliskan keperluan cuti tahunan&#10;Jika Dinas Luar: Masukkan nomor SPT resmi dan lokasi tujuan dinas..."
                        class="w-full text-xs bg-sip-surface border border-sip-subtle rounded-sip-12 p-2.5 text-sip-ink placeholder:text-sip-muted focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary focus:outline-none transition">{{ old('alasan') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-sip-secondary mb-1">
                        Upload Berkas Pendukung (Surat Dokter / Formulir Cuti / SPT)
                        <span id="dokumenReqBadge" class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-sip-danger-soft text-sip-danger-text border border-sip-danger-border">Wajib untuk Cuti &amp; Dinas Luar</span>
                    </label>
                    <input type="file" name="dokumen" id="inputDokumenPengajuan" accept=".pdf,.jpg,.jpeg,.png" onchange="compressDokumenPengajuan(this)"
                        class="w-full text-xs bg-sip-surface border border-sip-subtle rounded-sip-12 p-2 text-sip-secondary file:mr-3 file:py-1.5 file:px-4 file:rounded-sip-8 file:border-0 file:text-xs file:font-semibold file:bg-sip-primary file:text-white hover:file:bg-sip-primary-hover cursor-pointer transition">
                    <span id="statusDokumenPengajuan" class="text-[10px] text-sip-muted block mt-1">Format: PDF atau Gambar (Maks 5MB, gambar otomatis dikompresi). Wajib untuk Cuti &amp; Dinas Luar; opsional untuk Izin &amp; Sakit.</span>
                </div>

                <div class="pt-2">
                    <button type="submit"
                        class="w-full py-3 px-4 rounded-sip-12 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white text-xs sm:text-sm font-bold shadow-sip-sm transition active:scale-98 cursor-pointer flex items-center justify-center space-x-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                        </svg>
                        <span>Kirim Permohonan Dispensasi</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Riwayat Pengajuan Terdaftar dari Database -->
        <div class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle p-4 sm:p-6 shadow-sip-md space-y-4">
            <h3 class="text-sm font-bold text-sip-ink pb-2 border-b border-sip-subtle">Riwayat Pengajuan Terdaftar</h3>

            <div class="space-y-3">
                @forelse($leaveRequests ?? [] as $req)
                    @php
                        $highlightMatch = (int) request('highlight') === (int) $req->id;
                        $waktuDiproses = $req->tanggal_diproses ?? $req->tanggal_disetujui;
                    @endphp
                    <div class="p-3.5 rounded-sip-12 border transition {{ $highlightMatch ? 'border-sip-primary bg-sip-primary-soft/40 ring-1 ring-sip-primary' : 'border-sip-subtle bg-sip-container/60 hover:border-sip-primary-border' }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            @php
                                $jenisDotClass = match($req->jenis ?? '') {
                                    'Dinas Luar' => 'bg-sip-primary',
                                    'Cuti'       => 'bg-emerald-500',
                                    'Sakit'      => 'bg-sky-500',
                                    default      => 'bg-amber-500',
                                };
                            @endphp
                            <span class="text-xs font-bold text-sip-ink flex items-center space-x-1.5">
                                <span class="w-2 h-2 rounded-full {{ $jenisDotClass }}"></span>
                                <span>{{ $req->jenis }}</span>
                            </span>
                            @if(($req->status ?? '') == 'Disetujui')
                                <span class="whitespace-nowrap text-[11px] font-semibold text-sip-success-text bg-sip-success-soft px-2 py-0.5 rounded-sip-8 border border-sip-success-border">Disetujui</span>
                            @elseif(($req->status ?? '') == 'Menunggu Review')
                                <span class="whitespace-nowrap text-[11px] font-semibold text-sip-warning-text bg-sip-warning-soft px-2 py-0.5 rounded-sip-8 border border-sip-warning-border">Menunggu Review</span>
                            @elseif(($req->status ?? '') == 'Ditolak')
                                <span class="whitespace-nowrap text-[11px] font-semibold text-sip-danger-text bg-sip-danger-soft px-2 py-0.5 rounded-sip-8 border border-sip-danger-border">Ditolak</span>
                            @else
                                <span class="whitespace-nowrap text-[11px] font-semibold text-sip-secondary bg-sip-container-secondary px-2 py-0.5 rounded-sip-8 border border-sip-subtle">{{ $req->status }}</span>
                            @endif
                        </div>
                        <p class="text-xs text-sip-ink mt-1 font-semibold">
                            {{ \Carbon\Carbon::parse($req->tanggal_mulai)->locale('id')->isoFormat('DD MMM Y') }}
                            @if(!empty($req->tanggal_selesai) && $req->tanggal_selesai != $req->tanggal_mulai)
                                - {{ \Carbon\Carbon::parse($req->tanggal_selesai)->locale('id')->isoFormat('DD MMM Y') }}
                            @endif
                        </p>
                        <p class="text-xs text-sip-secondary mt-0.5 break-words">{{ $req->alasan }}</p>

                        @if(!empty($req->catatan_admin))
                            <p class="text-xs {{ ($req->status ?? '') === 'Ditolak' ? 'text-sip-danger-text bg-sip-danger-soft border-sip-danger-border' : 'text-sip-primary-hover bg-sip-primary-soft border-sip-primary-border' }} border p-2 rounded-sip-8 mt-1.5 font-medium break-words">
                                Catatan Pemroses: {{ $req->catatan_admin }}
                            </p>
                        @endif

                        @if($req->pemroses || $waktuDiproses)
                            <p class="text-[10px] text-sip-muted mt-1.5">
                                Diproses oleh <strong class="text-sip-secondary">{{ $req->pemroses->nama ?? 'Sistem' }}</strong>
                                @if($waktuDiproses)
                                    • {{ \Carbon\Carbon::parse($waktuDiproses, 'Asia/Makassar')->format('d/m/Y H:i') }} WITA
                                @endif
                            </p>
                        @endif

                        <div class="mt-2 pt-2 border-t border-sip-subtle/70 flex flex-wrap items-center justify-between gap-2">
                            @if(!empty($req->dokumen_url))
                                <a href="{{ $req->dokumen_url }}" target="_blank"
                                    class="inline-flex items-center space-x-1 text-[11px] font-bold text-sip-primary hover:text-sip-primary-hover underline">
                                    <span>Lihat Lampiran</span>
                                </a>
                            @else
                                <span class="text-[10px] text-sip-muted">Tanpa lampiran</span>
                            @endif

                            @if(($req->status ?? '') === 'Menunggu Review')
                                <form method="POST" action="{{ route('pegawai.pengajuan.batal', $req->id) }}" class="inline">
                                    @csrf
                                    <button type="button" onclick="konfirmasiBatalkanPengajuan(this)"
                                        class="px-2.5 py-1 rounded-sip-8 bg-sip-danger-soft hover:bg-red-100 text-sip-danger-text border border-sip-danger-border text-[11px] font-bold transition cursor-pointer">
                                        Batalkan
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center text-sip-muted">
                        <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <p class="text-xs font-medium text-sip-secondary">Belum ada riwayat permohonan</p>
                        <p class="text-[11px] text-sip-muted mt-0.5">Permohonan izin, sakit, cuti, atau dinas luar akan tersimpan di sini.</p>
                    </div>
                @endforelse
            </div>
        </div>

    </div>
</div>

<script>
function updateDokumenRequirementUi() {
    const selected = document.querySelector('input[name="jenis"]:checked');
    const fileInput = document.getElementById('inputDokumenPengajuan');
    const badge = document.getElementById('dokumenReqBadge');
    if (!selected || !fileInput || !badge) return;

    const isRequired = selected.value === 'Cuti' || selected.value === 'Dinas Luar';
    fileInput.required = isRequired;
    if (isRequired) {
        badge.textContent = 'Wajib untuk ' + selected.value;
        badge.className = 'ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-sip-danger-soft text-sip-danger-text border border-sip-danger-border';
    } else {
        badge.textContent = 'Opsional untuk ' + selected.value;
        badge.className = 'ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-sip-container-secondary text-sip-secondary border border-sip-subtle';
    }
}

function konfirmasiBatalkanPengajuan(btn) {
    const form = btn ? btn.closest('form') : null;
    if (!form) return;

    Swal.fire({
        icon: 'warning',
        title: 'Batalkan Pengajuan?',
        text: 'Pengajuan yang dibatalkan tidak akan diproses oleh pimpinan/admin.',
        showCancelButton: true,
        confirmButtonColor: '#DC2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Batalkan',
        cancelButtonText: 'Kembali',
    }).then((res) => {
        if (res.isConfirmed) {
            btn.disabled = true;
            form.submit();
        }
    });
}

function compressDokumenPengajuan(input) {
    if (!input || !input.files || !input.files[0]) return;
    const file = input.files[0];
    const status = document.getElementById('statusDokumenPengajuan');
    if (!file.type || !file.type.startsWith('image/') || typeof compressImageFile !== 'function') {
        if (status) {
            status.textContent = `${file.name} (${Math.round(file.size / 1024)} KB) ✓ Siap diunggah`;
        }
        return;
    }
    if (status) status.textContent = 'Mengompresi gambar pendukung...';
    compressImageFile(file, 1280, 1280, 0.75, function(compressedFile) {
        try {
            const dt = new DataTransfer();
            dt.items.add(compressedFile);
            input.files = dt.files;
        } catch (e) {}
        if (status) {
            status.textContent = `${compressedFile.name} (${Math.round(compressedFile.size / 1024)} KB) ✓ Gambar terkompresi siap`;
        }
    });
}

document.addEventListener('DOMContentLoaded', updateDokumenRequirementUi);
</script>
@endsection
