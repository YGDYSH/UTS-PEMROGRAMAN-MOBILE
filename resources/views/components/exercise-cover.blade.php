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

<div {{ $attributes->merge(['class' => trim("w-full {$ratio} {$rounded} overflow-hidden border border-slate-200 bg-slate-50 flex items-center justify-center")]) }}>
    @if ($imageUrl)
        <img src="{{ $imageUrl }}" alt="{{ $alt ?? 'Gambar gerakan ' . $name }}" loading="lazy"
            class="w-full h-full object-cover object-center">
    @else
        <div class="flex flex-col items-center justify-center gap-1.5 px-4 py-3 text-center text-primary-dark" aria-hidden="true">
            <x-icon name="dumbbell" class="{{ $iconSize }}" />
            <span class="text-[11px] font-medium text-muted">Belum ada gambar gerakan</span>
        </div>
    @endif
</div>
