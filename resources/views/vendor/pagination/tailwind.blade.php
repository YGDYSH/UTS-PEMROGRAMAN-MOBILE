@if ($paginator->hasPages())
    @php
        $baseLink = 'min-h-11 min-w-11 inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-4 py-2 rounded-button border text-xs sm:text-sm font-headline font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50';
        $activeLink = $baseLink . ' border-slate-300 bg-white text-navy hover:border-primary hover:text-primary-dark';
        $disabledLink = $baseLink . ' border-slate-200 bg-slate-50 text-slate-400 cursor-not-allowed';
        $pageBase = 'min-h-11 min-w-11 inline-flex items-center justify-center px-3 rounded-button border text-xs sm:text-sm font-headline font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50';
    @endphp

    <nav role="navigation" aria-label="Navigasi halaman"
        class="mt-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-xs text-muted">
            Menampilkan
            <strong class="text-navy">{{ $paginator->firstItem() ?? 0 }}</strong>&ndash;<strong class="text-navy">{{ $paginator->lastItem() ?? 0 }}</strong>
            dari <strong class="text-navy">{{ $paginator->total() }}</strong> data
            <span class="hidden sm:inline">&middot; Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        </p>

        <div class="flex flex-wrap items-center justify-between sm:justify-end gap-2">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="Halaman sebelumnya" class="{{ $disabledLink }}">
                    <x-icon name="chevron-left" class="w-4 h-4" />
                    <span class="hidden sm:inline">Sebelumnya</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="{{ $activeLink }}">
                    <x-icon name="chevron-left" class="w-4 h-4" />
                    <span class="hidden sm:inline">Sebelumnya</span>
                </a>
            @endif

            <div class="flex flex-wrap items-center justify-center gap-1">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="{{ $pageBase }} border-transparent bg-transparent text-muted cursor-default" aria-hidden="true">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page"
                                    class="{{ $pageBase }} border-primary bg-primary text-white cursor-default">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" aria-label="Ke halaman {{ $page }}"
                                    class="{{ $pageBase }} border-slate-300 bg-white text-navy hover:border-primary hover:text-primary-dark">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="{{ $activeLink }}">
                    <span class="hidden sm:inline">Berikutnya</span>
                    <x-icon name="chevron-right" class="w-4 h-4" />
                </a>
            @else
                <span aria-disabled="true" aria-label="Halaman berikutnya" class="{{ $disabledLink }}">
                    <span class="hidden sm:inline">Berikutnya</span>
                    <x-icon name="chevron-right" class="w-4 h-4" />
                </span>
            @endif
        </div>
    </nav>
@endif
