@extends('layouts.auth')

@section('title', 'Atur Kata Sandi - SIP-PERFORMA')

@section('content')
<div class="bg-sip-canvas min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-sip-surface rounded-sip-20 shadow-sip-md border border-sip-subtle p-6 md:p-8">
        <div class="mb-6 text-center">
            <img src="{{ asset('assets/img/logo-kota-gorontalo.png') }}" alt="Logo Kota Gorontalo" class="w-12 h-14 object-contain mx-auto mb-3">
            <h1 class="font-display text-xl font-bold text-sip-ink">Atur Kata Sandi Akun</h1>
            <p class="text-xs text-sip-muted mt-1">SIP-PERFORMA Dinas Perindustrian &amp; Perdagangan Kota Gorontalo</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 p-3 rounded-sip-12 bg-sip-danger-soft border border-sip-danger-border text-xs text-sip-danger-text">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('password.setup.submit') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ $email }}">

            <div>
                <label class="block text-xs font-semibold text-sip-secondary mb-1">Email Akun</label>
                <input type="email" value="{{ $email }}" readonly
                       class="w-full px-3.5 py-2.5 text-sm bg-sip-container border border-sip-subtle rounded-sip-12 text-sip-muted cursor-not-allowed">
            </div>

            <div>
                <label class="block text-xs font-semibold text-sip-secondary mb-1">Kata Sandi Baru</label>
                <input type="password" name="password" required minlength="8" autocomplete="new-password"
                       placeholder="Minimal 8 karakter"
                       class="w-full px-3.5 py-2.5 text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 text-sip-ink placeholder-sip-muted focus:outline-none focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary transition">
            </div>

            <div>
                <label class="block text-xs font-semibold text-sip-secondary mb-1">Konfirmasi Kata Sandi Baru</label>
                <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                       placeholder="Ulangi kata sandi baru"
                       class="w-full px-3.5 py-2.5 text-sm bg-sip-surface border border-sip-subtle rounded-sip-12 text-sip-ink placeholder-sip-muted focus:outline-none focus:ring-2 focus:ring-sip-primary/25 focus:border-sip-primary transition">
            </div>

            <button type="submit"
                    class="w-full py-2.5 px-4 bg-sip-primary hover:bg-sip-primary-hover active:bg-sip-primary-active text-white text-sm font-semibold rounded-sip-12 shadow-sip-sm transition cursor-pointer">
                Simpan Kata Sandi &amp; Lanjut Login
            </button>
        </form>
    </div>
</div>
@endsection
