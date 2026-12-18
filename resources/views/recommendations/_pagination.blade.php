@php
    /** @var \Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator */
    $page = $paginator->currentPage();
    $lastPage = $paginator->lastPage();
    $firstItem = $paginator->firstItem() ?? 0;
    $lastItem = $paginator->lastItem() ?? 0;
    $total = $paginator->total();

    $base = 'min-h-11 inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-button border text-xs sm:text-sm font-headline font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50';
    $active = $base . ' border-slate-300 bg-white text-navy hover:border-primary hover:text-primary-dark';
    $disabled = $base . ' border-slate-200 bg-white text-slate-400 cursor-not-allowed';
@endphp

<nav class="mt-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
    aria-label="Navigasi halaman rekomendasi">
    <p class="text-xs text-muted">
        Menampilkan {{ $firstItem }}&ndash;{{ $lastItem }} dari {{ $total }} gerakan
        <span class="hidden sm:inline">&middot; Halaman {{ $page }} dari {{ $lastPage }}</span>
    </p>

    <div class="flex items-center justify-between sm:justify-end gap-2">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" class="{{ $disabled }}">
                <x-icon name="chevron-left" class="w-4 h-4" />
                Sebelumnya
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $active }}">
                <x-icon name="chevron-left" class="w-4 h-4" />
                Sebelumnya
            </a>
        @endif

        <span class="sm:hidden px-2 text-xs font-semibold text-muted" aria-hidden="true">
            {{ $page }} / {{ $lastPage }}
        </span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $active }}">
                Berikutnya
                <x-icon name="chevron-right" class="w-4 h-4" />
            </a>
        @else
            <span aria-disabled="true" class="{{ $disabled }}">
                Berikutnya
                <x-icon name="chevron-right" class="w-4 h-4" />
            </span>
        @endif
    </div>
</nav>
