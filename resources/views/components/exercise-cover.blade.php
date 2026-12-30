@props([
    'exercise' => null,
    'alt' => null,
    'ratio' => 'aspect-video',
    'rounded' => 'rounded-2xl',
    'iconSize' => 'w-10 h-10',
    'labelClass' => '',
])

@php
    $imageUrl = $exercise?->image_url ?? null;
    $name = $exercise?->name ?? 'Latihan';
    $category = trim((string) ($exercise?->category ?? ''));
    $categoryLower = strtolower($category);

    if (str_contains($categoryLower, 'kardio')) {
        $palette = [
            'bg' => 'bg-gradient-to-br from-orange-50 via-amber-50 to-rose-100',
            'chip' => 'border-orange-100 text-orange-600',
            'label' => 'text-orange-700',
            'icon' => 'activity',
        ];
    } elseif (str_contains($categoryLower, 'seimbang')) {
        $palette = [
            'bg' => 'bg-gradient-to-br from-sky-50 via-blue-50 to-indigo-100',
            'chip' => 'border-sky-100 text-sky-700',
            'label' => 'text-sky-800',
            'icon' => 'target',
        ];
    } elseif (str_contains($categoryLower, 'mobilitas')) {
        $palette = [
            'bg' => 'bg-gradient-to-br from-violet-50 via-purple-50 to-fuchsia-100',
            'chip' => 'border-violet-100 text-violet-700',
            'label' => 'text-violet-800',
            'icon' => 'compass',
        ];
    } else {
        $palette = [
            'bg' => 'bg-gradient-to-br from-emerald-50 via-teal-50 to-emerald-100',
            'chip' => 'border-emerald-100 text-emerald-700',
            'label' => 'text-emerald-800',
            'icon' => 'dumbbell',
        ];
    }

    $placeholderLabel = $category !== '' ? 'Ilustrasi ' . $category : 'Ilustrasi gerakan';
@endphp

<div {{ $attributes->merge(['class' => trim("relative w-full {$ratio} {$rounded} overflow-hidden border border-slate-200 flex items-center justify-center " . ($imageUrl ? 'bg-slate-100 skeleton-shimmer' : $palette['bg']))]) }}>
    @if ($imageUrl)
        <img src="{{ $imageUrl }}" alt="{{ $alt ?? 'Gambar gerakan ' . $name }}" loading="lazy" decoding="async"
            class="relative z-10 w-full h-full object-cover object-center"
            onload="this.parentElement.classList.remove('skeleton-shimmer')"
            onerror="this.classList.add('hidden'); this.parentElement.classList.remove('skeleton-shimmer'); var fallback = this.parentElement.querySelector('[data-exercise-fallback]'); if (fallback) { fallback.classList.remove('hidden'); }">
    @endif

    <div data-exercise-fallback @class([
            'absolute inset-0 flex flex-col items-center justify-center gap-1.5 px-4 py-3 text-center',
            $palette['bg'],
            'hidden' => $imageUrl,
        ]) aria-hidden="true">
        <span class="absolute -right-8 -top-8 w-28 h-28 rounded-full bg-white/40 blur-xl"></span>
        <span class="absolute -left-6 -bottom-8 w-24 h-24 rounded-full bg-white/30 blur-lg"></span>
        <span class="relative w-14 h-14 rounded-2xl border bg-white/85 shadow-sm flex items-center justify-center {{ $palette['chip'] }}">
            <x-icon :name="$palette['icon']" class="{{ $iconSize }}" />
        </span>
        <span class="relative text-[11px] font-semibold tracking-wide {{ $palette['label'] }} {{ $labelClass }}">{{ $placeholderLabel }}</span>
    </div>
</div>
