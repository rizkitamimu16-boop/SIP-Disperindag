<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk - Absensi Pegawai PPPK DISPERDAGIN')</title>
    
    <!-- Tailwind CSS (Build Lokal) -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ file_exists(public_path('css/app.css')) ? filemtime(public_path('css/app.css')) : 1 }}">
    
    @stack('styles')
</head>
<body class="bg-sip-canvas text-sip-ink min-h-screen">
    @yield('content')
    
    @stack('scripts')
</body>
</html>
