@props([
    'exercise' => null,
    'alt' => null,
    'size' => 'w-14 h-14',
    'iconSize' => 'w-5 h-5',
    'rounded' => 'rounded-xl',
])

@php
    $imageUrl = $exercise?->image_url ?? null;
    $name = $exercise?->name ?? 'Latihan';
@endphp

@if ($imageUrl)
    <img src="{{ $imageUrl }}" alt="{{ $alt ?? 'Gambar gerakan ' . $name }}" loading="lazy"
        {{ $attributes->merge(['class' => trim("{$size} {$rounded} object-cover border border-slate-200 bg-slate-50 shrink-0")]) }}>
@else
    <span {{ $attributes->merge(['class' => trim("{$size} {$rounded} bg-primary/10 text-primary flex items-center justify-center shrink-0")]) }} aria-hidden="true">
        <x-icon name="dumbbell" class="{{ $iconSize }}" />
    </span>
@endif
