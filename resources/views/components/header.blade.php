<header class="bg-sip-surface/95 backdrop-blur-xs border-b border-sip-subtle sticky top-0 z-30 px-4 sm:px-8 py-3.5 shadow-sip-sm">
    <div class="flex items-center justify-between gap-2 min-w-0">

        <!-- Heading & Subheading Dinamis -->
        <div class="flex items-center space-x-2.5 sm:space-x-3 min-w-0 flex-1">
            <button id="openSidebarBtn"
                class="lg:hidden shrink-0 p-2 rounded-sip-12 text-sip-secondary hover:bg-sip-container hover:text-sip-ink focus:outline-none focus:ring-2 focus:ring-sip-primary/25 transition cursor-pointer"
                aria-label="Buka Menu">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
            <div class="min-w-0 flex-1">
                <h1 id="pageHeading" class="font-display text-lg sm:text-2xl font-bold text-sip-ink leading-tight truncate sm:whitespace-normal">@yield('header_title', 'Selamat pagi')</h1>
                <p id="pageSubHeading" class="text-xs sm:text-sm text-sip-muted mt-0.5 truncate sm:whitespace-normal">@yield('header_subtitle', 'Ringkasan Anda hari ini')</p>
            </div>
        </div>

        <!-- Bagian Kanan Header -->
        <div class="flex items-center space-x-2 sm:space-x-5 shrink-0">
            @include('components.notification-bell')
            @yield('header_right')
        </div>

    </div>
</header>
