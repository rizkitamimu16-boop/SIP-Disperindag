<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Informasi Absensi & Kinerja DISPERDAGIN')</title>

    <!-- Tailwind CSS (Build Lokal) -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ file_exists(public_path('css/app.css')) ? filemtime(public_path('css/app.css')) : 1 }}">

    <!-- Chart.js Library Lokal untuk Visualisasi Kinerja & Presensi -->
    <script src="{{ asset('js/chart.min.js') }}?v={{ file_exists(public_path('js/chart.min.js')) ? filemtime(public_path('js/chart.min.js')) : 1 }}"></script>
    <script>if (typeof Chart !== 'undefined' && Chart.defaults && Chart.defaults.font) { Chart.defaults.font.family = "'Inter', sans-serif"; }</script>

    <!-- SweetAlert2 Lokal untuk Notifikasi -->
    <script src="{{ asset('js/sweetalert2.all.min.js') }}?v={{ file_exists(public_path('js/sweetalert2.all.min.js')) ? filemtime(public_path('js/sweetalert2.all.min.js')) : 1 }}"></script>

    @stack('styles')
</head>

<body class="bg-sip-canvas text-sip-ink min-h-screen flex flex-col">

    <!-- Mobile Backdrop Overlay -->
    <div id="sidebarOverlay" class="fixed inset-0 bg-slate-900/50 z-40 hidden lg:hidden transition-opacity"></div>

    <!-- SIDEBAR -->
    @yield('sidebar')

    <!-- AREA UTAMA KONTEN -->
    <div class="lg:pl-64 flex flex-col min-h-screen">

        <!-- Header -->
        @include('components.header')

        <!-- Container Konten Halaman -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
            @yield('content')
        </main>

    </div>

    @stack('modals')
    <!-- Universal Table Sorter Script (Pengurutan Heading A-Z / Z-A) -->
    <script src="{{ asset('js/table-sorter.js') }}?v={{ file_exists(public_path('js/table-sorter.js')) ? filemtime(public_path('js/table-sorter.js')) : time() }}"></script>
    @stack('scripts')

    @if(session('success') || session('error') || $errors->any())
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const successMsg = {!! json_encode(session('success'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
            const errorMsg = {!! json_encode(session('error') ?? ($errors->any() ? $errors->first() : null), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};

            if (successMsg && errorMsg) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: successMsg,
                    confirmButtonColor: '#2962FF',
                }).then(function() {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: errorMsg,
                        confirmButtonColor: '#2962FF',
                    });
                });
            } else if (successMsg) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: successMsg,
                    confirmButtonColor: '#2962FF',
                });
            } else if (errorMsg) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Perhatian',
                    text: errorMsg,
                    confirmButtonColor: '#2962FF',
                });
            }
        });
    </script>
    @endif
</body>

</html>
