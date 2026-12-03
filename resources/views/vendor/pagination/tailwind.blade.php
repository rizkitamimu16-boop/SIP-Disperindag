@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}">
        <p class="sr-only">
            {!! __('Showing') !!}
            @if ($paginator->firstItem())
                {{ $paginator->firstItem() }} {!! __('to') !!} {{ $paginator->lastItem() }}
            @else
                {{ $paginator->count() }}
            @endif
            {!! __('of') !!} {{ $paginator->total() }} {!! __('results') !!}
        </p>

        {{-- Navigasi Mobile (< sm) --}}
        <div class="flex items-center justify-between gap-2 sm:hidden">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="inline-flex items-center px-3.5 py-2 text-xs font-semibold text-sip-muted bg-sip-container border border-sip-subtle cursor-not-allowed rounded-sip-12">
                    {!! __('pagination.previous') !!}
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center px-3.5 py-2 text-xs font-semibold text-sip-ink bg-sip-surface border border-sip-subtle rounded-sip-12 shadow-sip-sm hover:bg-sip-primary-soft hover:text-sip-primary-hover hover:border-sip-primary-border focus:outline-none focus:ring-2 focus:ring-sip-primary/25 transition">
                    {!! __('pagination.previous') !!}
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center px-3.5 py-2 text-xs font-semibold text-sip-ink bg-sip-surface border border-sip-subtle rounded-sip-12 shadow-sip-sm hover:bg-sip-primary-soft hover:text-sip-primary-hover hover:border-sip-primary-border focus:outline-none focus:ring-2 focus:ring-sip-primary/25 transition">
                    {!! __('pagination.next') !!}
                </a>
            @else
                <span aria-disabled="true" class="inline-flex items-center px-3.5 py-2 text-xs font-semibold text-sip-muted bg-sip-container border border-sip-subtle cursor-not-allowed rounded-sip-12">
                    {!! __('pagination.next') !!}
                </span>
            @endif
        </div>

        {{-- Navigasi Desktop & Tablet (>= sm) --}}
        <div class="hidden sm:flex sm:items-center sm:justify-end">
            <span class="inline-flex items-center gap-1 rtl:flex-row-reverse">
                {{-- Previous Page Link --}}
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}">
                        <span class="inline-flex items-center justify-center w-9 h-9 text-xs font-medium text-sip-muted bg-sip-container border border-sip-subtle cursor-not-allowed rounded-sip-8" aria-hidden="true">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                            </svg>
                        </span>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center justify-center w-9 h-9 text-xs font-semibold text-sip-secondary bg-sip-surface border border-sip-subtle rounded-sip-8 shadow-sip-sm hover:bg-sip-primary-soft hover:text-sip-primary-hover hover:border-sip-primary-border focus:outline-none focus:ring-2 focus:ring-sip-primary/25 transition" aria-label="{{ __('pagination.previous') }}">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @endif

                {{-- Pagination Elements --}}
                @foreach ($elements as $element)
                    {{-- "Three Dots" Separator --}}
                    @if (is_string($element))
                        <span aria-disabled="true">
                            <span class="inline-flex items-center justify-center min-w-[32px] h-9 px-2 text-xs font-medium text-sip-muted cursor-default">{{ $element }}</span>
                        </span>
                    @endif

                    {{-- Array Of Links --}}
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page">
                                    <span class="inline-flex items-center justify-center min-w-[36px] h-9 px-3 text-xs font-bold text-white bg-sip-primary border border-sip-primary rounded-sip-8 shadow-sip-sm cursor-default">{{ $page }}</span>
                                </span>
                            @else
                                <a href="{{ $url }}" class="inline-flex items-center justify-center min-w-[36px] h-9 px-3 text-xs font-semibold text-sip-secondary bg-sip-surface border border-sip-subtle rounded-sip-8 shadow-sip-sm hover:bg-sip-primary-soft hover:text-sip-primary-hover hover:border-sip-primary-border focus:outline-none focus:ring-2 focus:ring-sip-primary/25 transition" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                {{-- Next Page Link --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center justify-center w-9 h-9 text-xs font-semibold text-sip-secondary bg-sip-surface border border-sip-subtle rounded-sip-8 shadow-sip-sm hover:bg-sip-primary-soft hover:text-sip-primary-hover hover:border-sip-primary-border focus:outline-none focus:ring-2 focus:ring-sip-primary/25 transition" aria-label="{{ __('pagination.next') }}">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @else
                    <span aria-disabled="true" aria-label="{{ __('pagination.next') }}">
                        <span class="inline-flex items-center justify-center w-9 h-9 text-xs font-medium text-sip-muted bg-sip-container border border-sip-subtle cursor-not-allowed rounded-sip-8" aria-hidden="true">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                            </svg>
                        </span>
                    </span>
                @endif
            </span>
        </div>
    </nav>
@endif
