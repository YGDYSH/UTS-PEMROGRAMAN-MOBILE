@props([
    'exercise',
    'favorited' => false,
    'withLabel' => false,
    'fullWidth' => false,
])

@php
    $favorited = (bool) $favorited;
    $exerciseName = $exercise->name ?? 'gerakan';
    $buttonClasses = 'inline-flex items-center justify-center gap-1.5 min-h-11 min-w-11 rounded-xl border text-sm font-semibold transition disabled:opacity-60 disabled:cursor-wait focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 '
        . ($fullWidth ? 'w-full px-4 ' : ($withLabel ? 'px-3.5 ' : ''))
        . ($favorited
            ? 'border-rose-200 bg-rose-50 text-rose-600 hover:bg-rose-100'
            : 'border-slate-200 bg-white text-muted hover:text-rose-600 hover:border-rose-200 hover:bg-rose-50/60');
@endphp

<form method="POST" action="{{ route('exercises.favorite', $exercise) }}"
    x-data="{ submitting: false }" x-on:submit="submitting = true"
    {{ $attributes->merge(['class' => $fullWidth ? 'w-full' : 'inline-block']) }}>
    @csrf
    <button type="submit" x-bind:disabled="submitting"
        aria-pressed="{{ $favorited ? 'true' : 'false' }}"
        aria-label="{{ ($favorited ? 'Hapus dari favorit: ' : 'Tambahkan ke favorit: ') . $exerciseName }}"
        title="{{ $favorited ? 'Hapus dari favorit' : 'Tambahkan ke favorit' }}"
        class="{{ $buttonClasses }}">
        <x-icon :name="$favorited ? 'heart-filled' : 'heart'" class="w-4 h-4 shrink-0" />
        @if ($withLabel)
            <span>{{ $favorited ? 'Tersimpan di Favorit' : 'Favorit' }}</span>
        @endif
    </button>
</form>
