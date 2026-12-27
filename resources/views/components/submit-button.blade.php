@props([
    'variant' => 'primary',
    'size' => 'md',
    'loadingText' => 'Memproses...',
])

{{-- Tombol submit dengan spinner otomatis. Pakai di dalam form yang memiliki x-data="{ loading: false }" x-on:submit="loading = true". --}}
<x-button :variant="$variant" :size="$size" type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading ? 'true' : 'false'"
    {{ $attributes->except(['type'])->merge(['class' => '']) }}>
    <svg x-show="loading" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
        <path d="M21 12a9 9 0 1 1-9-9" />
    </svg>
    <span x-show="!loading" class="inline-flex items-center justify-center gap-2">{{ $slot }}</span>
    <span x-show="loading" x-cloak>{{ $loadingText }}</span>
</x-button>
