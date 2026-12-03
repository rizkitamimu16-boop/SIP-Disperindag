@extends('layouts.admin')

@section('title', 'Profil Pengguna - Panel Administrator')

@section('header_title', 'Profil Saya')
@section('header_subtitle', 'Informasi akun dinas, bidang penugasan, dan pengaturan profil')

@section('content')
<div class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle p-5 shadow-sip-md mb-6">
    <div class="flex items-center space-x-3">
        <div class="w-10 h-10 rounded-sip-12 bg-sip-primary text-white flex items-center justify-center font-bold text-sm shadow-sip-sm">
            {{ strtoupper(substr($user->nama ?? 'AD', 0, 2)) }}
        </div>
        <div>
            <h2 class="font-display text-base sm:text-lg font-bold text-sip-ink">Profil &amp; Informasi Akun Kedinasan</h2>
            <p class="text-xs text-sip-muted mt-0.5">Kelola identitas resmi, penugasan unit kerja, dan kredensial akses sistem</p>
        </div>
    </div>
</div>

@if(session('success'))
<div class="p-4 mb-6 rounded-sip-16 bg-sip-success-soft border border-sip-success-border text-sip-success-text flex items-start space-x-3 shadow-sip-sm animate-in fade-in duration-200">
    <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
    </svg>
    <div class="flex-1 text-xs">
        <h4 class="font-bold text-sm text-sip-success-text">Berhasil Disimpan</h4>
        <p class="mt-0.5">{{ session('success') }}</p>
    </div>
</div>
@endif

@if($errors->any())
<div class="p-4 mb-6 rounded-sip-16 bg-sip-danger-soft border border-sip-danger-border text-sip-danger-text flex items-start space-x-3 shadow-sip-sm animate-in fade-in duration-200">
    <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
    </svg>
    <div class="flex-1 text-xs">
        <h4 class="font-bold text-sm text-sip-danger-text">Gagal Memperbarui Profil</h4>
        <ul class="list-disc list-inside mt-1 space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Kartu Identitas (1 Kolom) -->
    <div class="bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle p-6 shadow-sip-md text-center space-y-4">
        <div class="relative w-24 h-24 mx-auto">
            @if($user->avatar_url)
                <img src="{{ $user->avatar_url }}" alt="{{ $user->nama }}" class="w-24 h-24 rounded-full object-cover border-4 border-sip-primary-soft shadow-sip-md mx-auto">
            @else
                <div class="w-24 h-24 rounded-full bg-sip-sidebar text-white font-extrabold text-2xl flex items-center justify-center border-4 border-sip-primary-soft shadow-sip-md mx-auto">
                    {{ strtoupper(substr($user->nama ?? 'AD', 0, 2)) }}
                </div>
            @endif
            <span class="absolute bottom-1 right-1 w-5 h-5 bg-emerald-500 border-2 border-white rounded-full" title="Akun Aktif"></span>
        </div>

        <div>
            <h3 class="font-display text-base font-bold text-sip-ink">{{ $user->nama }}</h3>
            <p class="text-xs font-semibold text-sip-primary">{{ $user->department }}</p>
            <p class="text-[11px] text-sip-muted tabular-nums mt-0.5">Username: &#64;{{ $user->username }}</p>
        </div>

        <div class="pt-3 border-t border-sip-subtle space-y-2.5 text-xs text-left">
            <div>
                <span class="text-sip-muted block text-[10px] uppercase font-bold">Instansi</span>
                <span class="font-semibold text-sip-ink">{{ $officeSettings->nama_skpd ?? 'Dinas Perdagangan dan Perindustrian Kota Gorontalo' }}</span>
            </div>
            <div>
                <span class="text-sip-muted block text-[10px] uppercase font-bold">Unit / Bidang Penugasan</span>
                <span class="font-semibold text-sip-ink">{{ $user->bidang ? 'Bidang ' . $user->bidang : 'Semua Bidang (Global SKPD)' }}</span>
            </div>
            <div>
                <span class="text-sip-muted block text-[10px] uppercase font-bold">Peran Akses</span>
                <span class="inline-block mt-0.5 px-2.5 py-0.5 rounded-sip-8 border {{ $user->isKabid() ? 'bg-sip-primary-soft text-sip-primary-hover border-sip-primary-border font-bold' : ($user->isSuperAdmin() ? 'bg-sip-success-soft text-sip-success-text border-sip-success-border font-bold' : 'bg-sip-accent-soft text-sky-700 border-sky-200 font-bold') }}">
                    {{ $user->department }}
                </span>
            </div>
            <div>
                <span class="text-sip-muted block text-[10px] uppercase font-bold">Nomor Kontak</span>
                <span class="font-semibold text-sip-ink">{{ $user->no_hp ?? '-' }}</span>
            </div>
        </div>
    </div>

    <!-- Form Ubah Biodata & Password (2 Kolom) -->
    <form action="{{ route('admin.profil.update') }}" method="POST" enctype="multipart/form-data" class="lg:col-span-2 bg-sip-surface rounded-sip-16 sm:rounded-sip-20 border border-sip-subtle p-6 shadow-sip-md space-y-6">
        @csrf
        <div>
            <h3 class="text-sm font-bold text-sip-ink pb-2 border-b border-sip-subtle">Informasi Akun &amp; Kontak</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-3">
                <div>
                    <label class="block text-xs font-bold text-sip-secondary mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                    <input type="text" name="nama" value="{{ old('nama', $user->nama) }}" required
                        class="w-full text-xs bg-sip-surface border border-sip-subtle rounded-sip-12 p-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                </div>
                <div>
                    <label class="block text-xs font-bold text-sip-secondary mb-1">Username Login</label>
                    <input type="text" value="{{ $user->username }}" disabled
                        class="w-full text-xs bg-sip-container border border-sip-subtle rounded-sip-12 p-2.5 text-sip-muted cursor-not-allowed tabular-nums">
                    <span class="text-[10px] text-sip-muted mt-0.5 block">Username login dikelola oleh Administrator Utama</span>
                </div>
                <div>
                    <label class="block text-xs font-bold text-sip-secondary mb-1">Email Kedinasan <span class="text-red-500">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                        class="w-full text-xs bg-sip-surface border border-sip-subtle rounded-sip-12 p-2.5 text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                </div>
                <div>
                    <label class="block text-xs font-bold text-sip-secondary mb-1">Nomor WhatsApp / HP</label>
                    <input type="tel" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" placeholder="Contoh: 081234567890"
                        class="w-full text-xs bg-sip-surface border border-sip-subtle rounded-sip-12 p-2.5 text-sip-ink placeholder:text-sip-muted focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-sip-secondary mb-1">Foto Profil Baru (Opsional)</label>
                    <input type="file" name="foto" accept="image/*"
                        class="w-full text-xs bg-sip-surface border border-sip-subtle rounded-sip-12 p-2 text-sip-secondary file:mr-3 file:py-1 file:px-3 file:rounded-sip-8 file:border-0 file:text-xs file:font-semibold file:bg-sip-primary file:text-white hover:file:bg-sip-primary-hover cursor-pointer transition">
                    <span class="text-[10px] text-sip-muted mt-1 block">Format diperbolehkan: JPG, PNG, WEBP. Maksimal ukuran file: 2 MB.</span>
                </div>
            </div>
        </div>

        <div>
            <h3 class="text-sm font-bold text-sip-ink pb-2 border-b border-sip-subtle">Ubah Kata Sandi (Opsional)</h3>
            <p class="text-xs text-sip-muted mt-1">Kosongkan kolom berikut jika tidak bermaksud mengubah kata sandi akun login.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-3">
                <div>
                    <label class="block text-xs font-bold text-sip-secondary mb-1">Kata Sandi Baru</label>
                    <div class="relative">
                        <input type="password" name="password" id="adminProfilPassword" minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter"
                            class="w-full text-xs bg-sip-surface border border-sip-subtle rounded-sip-12 p-2.5 pr-10 text-sip-ink placeholder:text-sip-muted focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        <button type="button" onclick="toggleAdminPasswordVisibility('adminProfilPassword', this)" aria-label="Lihat kata sandi" class="absolute inset-y-0 right-0 px-3 flex items-center text-sip-muted hover:text-sip-ink cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-sip-secondary mb-1">Konfirmasi Kata Sandi Baru</label>
                    <div class="relative">
                        <input type="password" name="password_confirmation" id="adminProfilPasswordConfirm" minlength="8" autocomplete="new-password" placeholder="Ulangi kata sandi baru"
                            class="w-full text-xs bg-sip-surface border border-sip-subtle rounded-sip-12 p-2.5 pr-10 text-sip-ink placeholder:text-sip-muted focus:outline-none focus:ring-2 focus:ring-sip-primary/20 focus:border-sip-primary transition">
                        <button type="button" onclick="toggleAdminPasswordVisibility('adminProfilPasswordConfirm', this)" aria-label="Lihat konfirmasi kata sandi" class="absolute inset-y-0 right-0 px-3 flex items-center text-sip-muted hover:text-sip-ink cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end pt-3 border-t border-sip-subtle">
            <button type="submit"
                class="px-6 py-2.5 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white rounded-sip-12 text-xs font-bold shadow-sip-sm transition flex items-center space-x-2 cursor-pointer">
                <svg class="w-4 h-4 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                <span>Simpan Perubahan Profil</span>
            </button>
        </div>
    </form>

</div>
@push('scripts')
<script>
    function toggleAdminPasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        if (input.type === 'password') {
            input.type = 'text';
            btn.innerHTML = '<svg class="w-4 h-4 text-sip-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.29 3.29m0 0a9.97 9.97 0 015.71-2.29c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>';
        } else {
            input.type = 'password';
            btn.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>';
        }
    }
</script>
@endpush
@endsection
