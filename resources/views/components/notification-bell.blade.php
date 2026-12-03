<!-- Komponen Lonceng Notifikasi Interaktif -->
<div class="relative" id="notifDropdownContainer">
    <!-- Tombol Lonceng -->
    <button type="button"
        id="notifBellBtn"
        onclick="toggleNotifDropdown(event)"
        aria-label="Notifikasi"
        class="relative p-2 rounded-sip-12 text-sip-secondary hover:text-sip-primary hover:bg-sip-container transition-all focus:outline-none focus:ring-2 focus:ring-sip-primary/25 cursor-pointer flex items-center justify-center">

        <!-- Icon Lonceng (Bell) -->
        <svg class="w-6 h-6 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
        </svg>

        <!-- Badge Merah Counter Notifikasi Belum Dibaca -->
        @if(($notifCount ?? 0) > 0)
            <span id="notifUnreadBadge" style="position: absolute; top: -2px; right: -2px; display: inline-flex; align-items: center; justify-content: center; min-width: 18px; height: 18px; padding: 0 4px; font-size: 10px; font-weight: 800; line-height: 1; color: #ffffff; background-color: #DC2626; border-radius: 9999px; border: 2px solid #ffffff; box-shadow: 0 1px 3px rgba(15,23,42,0.28); z-index: 20; pointer-events: none;"
                  class="animate-pulse">
                {{ $notifCount > 9 ? '9+' : $notifCount }}
            </span>
        @endif
    </button>

    <!-- Popup Dropdown Notifikasi -->
    <div id="notifDropdownMenu"
        class="hidden fixed inset-x-3 top-16 sm:inset-x-auto sm:top-auto sm:absolute sm:right-0 sm:mt-2.5 sm:w-[25.5rem] max-w-[calc(100vw-1.5rem)] bg-sip-surface rounded-sip-16 border border-sip-subtle shadow-sip-lg z-50 overflow-hidden transform transition-all duration-200 origin-top sm:origin-top-right">

        <!-- Header Popup -->
        <div class="px-4 py-3 bg-sip-container border-b border-sip-subtle flex items-center justify-between gap-2">
            <div class="flex items-center space-x-2 min-w-0">
                <span class="w-2 h-2 rounded-full shrink-0 {{ ($notifCount ?? 0) > 0 ? 'bg-sip-primary animate-ping' : 'bg-slate-300' }}"></span>
                <h3 class="text-sm font-bold text-sip-ink tracking-tight truncate">Notifikasi Sistem</h3>
            </div>
            <div class="flex items-center space-x-1.5 shrink-0">
                @if(($notifCount ?? 0) > 0)
                    <span class="px-2.5 py-0.5 rounded-full bg-sip-danger-soft text-sip-danger-text border border-sip-danger-border text-xs font-bold">
                        {{ $notifCount }} Belum Dibaca
                    </span>
                @endif
            </div>
        </div>

        <!-- Daftar Notifikasi -->
        <div class="overflow-y-auto divide-y divide-slate-100" style="max-height: 24rem;">
            @forelse(($notifItems ?? []) as $item)
                @php
                    $isUnread = $item['is_unread'] ?? true;
                @endphp
                <a href="{{ $item['url'] }}"
                   class="block px-4 py-3 hover:bg-sip-container/70 transition-colors group {{ $isUnread ? 'bg-sip-primary-soft/55' : 'bg-sip-surface opacity-85' }}">
                    <div class="flex items-start space-x-3">
                        <!-- Icon Bulat Berwarna Sesuai Jenis -->
                        <div class="w-8 h-8 rounded-sip-12 shrink-0 flex items-center justify-center text-xs border
                            {{ ($item['color'] ?? 'blue') === 'emerald' ? 'bg-sip-success-soft text-sip-success-text border-sip-success-border' : '' }}
                            {{ ($item['color'] ?? 'blue') === 'blue' ? 'bg-sip-info-soft text-sip-info-text border-sip-info-border' : '' }}
                            {{ ($item['color'] ?? 'blue') === 'amber' ? 'bg-sip-warning-soft text-sip-warning-text border-sip-warning-border' : '' }}
                            {{ ($item['color'] ?? 'blue') === 'rose' || ($item['color'] ?? 'blue') === 'red' ? 'bg-sip-danger-soft text-sip-danger-text border-sip-danger-border' : '' }}">

                            @if(($item['icon'] ?? '') === 'calendar')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            @elseif(($item['icon'] ?? '') === 'clipboard')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                            @elseif(($item['icon'] ?? '') === 'alert')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            @elseif(($item['icon'] ?? '') === 'check')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            @else
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            @endif
                        </div>

                        <!-- Deskripsi -->
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-1.5">
                                <p class="text-xs font-bold text-sip-ink group-hover:text-sip-primary transition-colors leading-tight truncate">
                                    {{ $item['title'] }}
                                </p>
                                @if(!empty($item['id']))
                                    <span class="shrink-0 px-1.5 py-0.5 rounded text-[9px] font-bold {{ $isUnread ? 'bg-sip-danger-soft text-sip-danger-text' : 'bg-sip-container text-sip-muted' }}">
                                        {{ $isUnread ? 'Baru' : 'Dibaca' }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-[11px] text-sip-secondary mt-0.5 leading-relaxed break-words">
                                {{ $item['desc'] }}
                            </p>
                            @if(!empty($item['meta']))
                                <p class="text-[10px] text-sip-muted mt-0.5 font-medium">
                                    {{ $item['meta'] }}
                                </p>
                            @else
                                <span class="inline-block text-[10px] text-sip-muted mt-1 font-medium">
                                    {{ $item['time'] }}
                                </span>
                            @endif
                        </div>
                    </div>
                </a>
            @empty
                <!-- Tampilan Kosong -->
                <div class="py-8 px-6 text-center">
                    <div class="w-10 h-10 rounded-full bg-sip-container text-sip-muted flex items-center justify-center mx-auto mb-2">
                        <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <p class="text-xs sm:text-sm font-bold text-sip-ink">Tidak ada notifikasi baru</p>
                    <p class="text-[11px] sm:text-xs text-sip-muted mt-1 leading-relaxed">Semua pengajuan dan aktivitas sudah selesai ditinjau.</p>
                </div>
            @endforelse
        </div>

        <!-- Footer Popup -->
        <div class="px-4 py-2.5 bg-sip-container/75 border-t border-sip-subtle flex items-center justify-between gap-2">
            <span class="text-[11px] text-sip-muted font-medium">
                Pembaruan otomatis sistem DISPERDAGIN
            </span>
            @if(auth()->check() && auth()->user()->isPegawai() && ($notifCount ?? 0) > 0)
                <form action="{{ route('pegawai.notifikasi.baca-semua') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="text-[11px] font-bold text-sip-primary hover:text-sip-primary-hover hover:underline cursor-pointer">
                        Tandai Semua Dibaca
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>

<script>
    function toggleNotifDropdown(event) {
        event.stopPropagation();
        const menu = document.getElementById('notifDropdownMenu');
        if (menu) {
            menu.classList.toggle('hidden');
        }
    }

    document.addEventListener('click', function(event) {
        const container = document.getElementById('notifDropdownContainer');
        const menu = document.getElementById('notifDropdownMenu');
        if (container && menu && !container.contains(event.target)) {
            menu.classList.add('hidden');
        }
    });

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            const menu = document.getElementById('notifDropdownMenu');
            if (menu) menu.classList.add('hidden');
        }
    });
</script>
