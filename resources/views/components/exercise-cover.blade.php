@props([
    'exercise' => null,
    'alt' => null,
    'ratio' => 'aspect-video',
    'rounded' => 'rounded-2xl',
    'iconSize' => 'w-10 h-10',
])

@php
    $imageUrl = $exercise?->image_url ?? null;
    $name = $exercise?->name ?? 'Latihan';
@endphp

<div {{ $attributes->merge(['class' => trim("relative w-full {$ratio} {$rounded} overflow-hidden border border-slate-200 bg-slate-100 flex items-center justify-center")]) }}>
    @if ($imageUrl)
        <img src="{{ $imageUrl }}" alt="{{ $alt ?? 'Gambar gerakan ' . $name }}" loading="lazy" decoding="async"
            class="relative z-10 w-full h-full object-cover object-center"
            onerror="this.classList.add('hidden'); var fallback = this.parentElement.querySelector('[data-exercise-fallback]'); if (fallback) { fallback.classList.remove('hidden'); }">
    @endif

    <div data-exercise-fallback data-exercise-placeholder @class([
            'absolute inset-0 flex items-center justify-center bg-slate-100 text-slate-400',
            'hidden' => $imageUrl,
        ]) aria-hidden="true">
        <x-icon name="dumbbell" class="{{ $iconSize }}" />
    </div>
</div>
