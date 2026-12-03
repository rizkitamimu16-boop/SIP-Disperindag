@extends('layouts.auth')

@section('title', 'Masuk - Absensi Pegawai PPPK DISPERDAGIN')

@section('content')
<div class="min-h-screen grid grid-cols-1 lg:grid-cols-2">

    <!-- Kolom Kiri: Informasi Sistem (Tampil pada Desktop) -->
    <div class="hidden lg:flex flex-col justify-between bg-sip-sidebar text-white p-12 relative overflow-hidden">
        <div class="pointer-events-none absolute -top-24 -right-24 w-72 h-72 rounded-full bg-sip-primary/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 w-64 h-64 rounded-full bg-sip-accent/15 blur-3xl"></div>
        
        <!-- Header Kolom Kiri -->
        <div class="relative flex items-center space-x-4">
            <img src="{{ asset('assets/img/logo-kota-gorontalo.png') }}" alt="Logo Kota Gorontalo" class="w-12 h-14 object-contain shrink-0">
            <div>
                <h1 class="font-display text-xl font-bold leading-tight">Absensi Pegawai PPPK</h1>
                <p class="text-sm text-sky-200/90">Dinas Perindustrian dan Perdagangan</p>
            </div>
        </div>

        <!-- Konten Utama Kolom Kiri -->
        <div class="relative max-w-lg my-auto py-8">
            <h2 class="font-display text-3xl font-extrabold leading-snug mb-4">
                Kehadiran pegawai tercatat tepat waktu, tepat lokasi.
            </h2>
            <p class="text-slate-200/90 text-base leading-relaxed mb-8">
                Satu portal untuk absen masuk dan pulang, pengajuan izin, serta pemantauan kehadiran seluruh pegawai PPPK di lingkungan kantor DISPERDAGIN.
            </p>

            <!-- Daftar Fitur -->
            <div class="space-y-4">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-full bg-white/10 border border-sip-accent/35 flex items-center justify-center text-sip-accent shrink-0">
                        <!-- Icon Lokasi -->
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/>
                            <circle cx="12" cy="9" r="2.5"/>
                        </svg>
                    </div>
                    <span class="text-sm font-medium text-slate-100">Validasi GPS lokasi kantor akurat</span>
                </div>

                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-full bg-white/10 border border-sip-accent/35 flex items-center justify-center text-sip-accent shrink-0">
                        <!-- Icon Jam -->
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                    </div>
                    <span class="text-sm font-medium text-slate-100">Jam kerja 08:00–16:00 WITA</span>
                </div>

                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-full bg-white/10 border border-sip-accent/35 flex items-center justify-center text-sip-accent shrink-0">
                        <!-- Icon Rekap Otomatis -->
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <span class="text-sm font-medium text-slate-100">Rekap kehadiran otomatis</span>
                </div>
            </div>
        </div>

        <!-- Footer Kolom Kiri -->
        <div class="relative text-xs text-slate-300/80 border-t border-white/15 pt-4">
            © {{ date('Y') }} Sekretariat DISPERDAGIN • Sekretariat
        </div>
    </div>

    <!-- Kolom Kanan: Card Login -->
    <div class="flex flex-col justify-center items-center p-4 sm:p-8 lg:p-12">
        
        <!-- Header Ringkas Mobile (Hanya tampil di layar HP) -->
        <div class="w-full max-w-md lg:hidden flex items-center space-x-3 bg-sip-sidebar text-white p-4 rounded-sip-16 mb-6 shadow-sip-sm">
            <img src="{{ asset('assets/img/logo-kota-gorontalo.png') }}" alt="Logo Kota Gorontalo" class="w-10 h-12 object-contain shrink-0">
            <div>
                <h2 class="font-display text-base font-bold leading-tight">Absensi Pegawai PPPK</h2>
                <p class="text-xs text-sky-200/90">Dinas Perindustrian dan Perdagangan</p>
            </div>
        </div>

        <!-- Card Formulir Login -->
        <div class="w-full max-w-md bg-sip-surface p-6 sm:p-8 rounded-sip-20 shadow-sip-md border border-sip-subtle">
            
            <!-- Judul & Deskripsi Login -->
            <div class="mb-6">
                <h2 class="font-display text-2xl font-bold text-sip-ink">Masuk ke akun Anda</h2>
                <p class="text-sm text-sip-muted mt-1">Gunakan akun resmi yang terdaftar untuk masuk ke sistem.</p>
            </div>

            <!-- Notifikasi Error / Sukses -->
            @if(!empty($throttleError))
            <div class="p-3.5 mb-5 rounded-sip-12 bg-sip-danger-soft border border-sip-danger-border text-xs text-sip-danger-text flex items-start space-x-2.5">
                <svg class="w-4 h-4 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <p class="font-semibold">{{ $throttleError }}</p>
            </div>
            @endif
            @if($errors->any())
            <div class="p-3.5 mb-5 rounded-sip-12 bg-sip-danger-soft border border-sip-danger-border text-xs text-sip-danger-text flex items-start space-x-2.5">
                <svg class="w-4 h-4 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <div class="space-y-0.5">
                    @foreach($errors->all() as $err)
                        <p class="font-semibold">{{ $err }}</p>
                    @endforeach
                </div>
            </div>
            @endif

            @if(session('success'))
            <div class="p-3.5 mb-5 rounded-sip-12 bg-sip-success-soft border border-sip-success-border text-xs text-sip-success-text flex items-center space-x-2">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                <p class="font-semibold">{{ session('success') }}</p>
            </div>
            @endif

            <!-- Pilihan Role (Tab Selector) -->
            @php $currentRole = old('role', 'pegawai'); @endphp
            <div class="bg-sip-container p-1 rounded-full border border-sip-subtle flex mb-6">
                <button type="button" id="rolePegawai" class="flex-1 py-2 text-sm rounded-full transition cursor-pointer {{ $currentRole === 'pegawai' ? 'bg-sip-surface text-sip-primary font-semibold shadow-sip-sm' : 'text-sip-secondary font-medium' }}">
                    Pegawai
                </button>
                <button type="button" id="roleAdmin" class="flex-1 py-2 text-sm rounded-full transition cursor-pointer {{ $currentRole === 'admin' ? 'bg-sip-surface text-sip-primary font-semibold shadow-sip-sm' : 'text-sip-secondary font-medium' }}">
                    Administrator
                </button>
            </div>

            <!-- Form Login -->
            <form id="loginForm" method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf
                <input type="hidden" id="selectedRole" name="role" value="{{ $currentRole }}">

                <!-- Input Username -->
                <div>
                    <label for="username" class="block text-sm font-semibold text-sip-ink mb-1">
                        Username / Email
                    </label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        value="{{ old('username') }}"
                        placeholder="Contoh: admin atau rani.ayu" 
                        class="w-full h-11 px-3.5 bg-sip-surface border border-sip-subtle rounded-sip-12 text-sm text-sip-ink placeholder-sip-muted focus:outline-none focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary transition"
                        required
                        autofocus
                    >
                </div>

                <!-- Input Password -->
                <div>
                    <div class="flex justify-between items-center mb-1">
                        <label for="password" class="text-sm font-semibold text-sip-ink">
                            Kata Sandi
                        </label>
                        <button type="button" onclick="document.getElementById('forgotPasswordNotice')?.classList.toggle('hidden')" class="text-xs font-semibold text-sip-primary hover:text-sip-primary-hover hover:underline cursor-pointer">
                            Lupa kata sandi?
                        </button>
                    </div>
                    <div id="forgotPasswordNotice" class="hidden mb-2 p-2.5 rounded-sip-12 bg-sip-container border border-sip-subtle text-[11px] text-sip-secondary leading-relaxed">
                        Silakan hubungi Administrator Kepegawaian untuk mendapatkan tautan reset kata sandi resmi melalui email kedinasan Anda.
                    </div>
                    <div class="relative">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="Masukkan kata sandi akun" 
                            class="w-full h-11 pl-3.5 pr-10 bg-sip-surface border border-sip-subtle rounded-sip-12 text-sm text-sip-ink placeholder-sip-muted focus:outline-none focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary transition"
                            required
                        >
                        <button 
                            type="button" 
                            id="togglePassword" 
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-sip-muted hover:text-sip-ink cursor-pointer"
                            aria-label="Lihat kata sandi"
                        >
                            <!-- Eye Icon -->
                            <svg id="eyeIcon" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <!-- Eye Off Icon -->
                            <svg id="eyeOffIcon" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Checkbox Ingat Perangkat -->
                <div class="flex items-center">
                    <input 
                        type="checkbox" 
                        id="remember" 
                        name="remember" 
                        class="w-4 h-4 text-sip-primary border-slate-300 rounded focus:ring-sip-primary"
                    >
                    <label for="remember" class="ml-2 text-sm text-sip-secondary select-none">
                        Ingat perangkat ini
                    </label>
                </div>

                <!-- Tombol Masuk -->
                <button 
                    type="submit" 
                    id="btnSubmit" 
                    class="w-full h-11 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white text-sm font-semibold rounded-sip-12 shadow-sip-sm transition duration-150 flex items-center justify-center cursor-pointer"
                >
                    Masuk ke Sistem
                </button>
            </form>

        </div>

        <!-- Footer Mobile -->
        <p class="mt-6 text-xs text-sip-muted text-center lg:hidden">
            © {{ date('Y') }} Sekretariat DISPERDAGIN
        </p>

    </div>

</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');
        const eyeOffIcon = document.getElementById('eyeOffIcon');
        
        const rolePegawai = document.getElementById('rolePegawai');
        const roleAdmin = document.getElementById('roleAdmin');
        const selectedRole = document.getElementById('selectedRole');
        const loginForm = document.getElementById('loginForm');

        // Toggle visibility password
        if (togglePassword) {
            togglePassword.addEventListener('click', () => {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                eyeIcon.classList.toggle('hidden');
                eyeOffIcon.classList.toggle('hidden');
            });
        }

        // Toggle Role Selector (Pegawai vs Admin)
        if (rolePegawai && roleAdmin) {
            rolePegawai.addEventListener('click', () => {
                rolePegawai.classList.add('bg-sip-surface', 'text-sip-primary', 'shadow-sip-sm', 'font-semibold');
                rolePegawai.classList.remove('text-sip-secondary', 'font-medium');
                
                roleAdmin.classList.remove('bg-sip-surface', 'text-sip-primary', 'shadow-sip-sm', 'font-semibold');
                roleAdmin.classList.add('text-sip-secondary', 'font-medium');
                
                selectedRole.value = 'pegawai';
            });

            roleAdmin.addEventListener('click', () => {
                roleAdmin.classList.add('bg-sip-surface', 'text-sip-primary', 'shadow-sip-sm', 'font-semibold');
                roleAdmin.classList.remove('text-sip-secondary', 'font-medium');
                
                rolePegawai.classList.remove('bg-sip-surface', 'text-sip-primary', 'shadow-sip-sm', 'font-semibold');
                rolePegawai.classList.add('text-sip-secondary', 'font-medium');
                
                selectedRole.value = 'admin';
            });
        }

        // Handle Submit Real (Tampilkan indikator loading saat submit ke backend)
        if (loginForm) {
            loginForm.addEventListener('submit', () => {
                const btnSubmit = document.getElementById('btnSubmit');
                btnSubmit.innerHTML = `
                    <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Memverifikasi...
                `;
                btnSubmit.classList.add('opacity-80', 'cursor-not-allowed');
                setTimeout(() => { btnSubmit.disabled = true; }, 0);
            });
        }
    });
</script>
@endpush
@endsection
