@props([
    'value' => 0,
    'label' => null,
    'sublabel' => null,
    'size' => 112,
    'stroke' => 10,
    'tone' => 'primary',
])

@php
$clamped = max(0, min(100, (int) $value));
$box = max(40, (int) $size);
$strokeW = max(4, (int) $stroke);
$radius = ($box - $strokeW) / 2;
$center = $box / 2;
$circumference = 2 * M_PI * $radius;
$offset = $circumference * (1 - $clamped / 100);
$colors = [
    'primary' => '#10B981',
    'primary-dark' => '#047857',
    'accent' => '#F97316',
    'warning' => '#F59E0B',
    'danger' => '#EF4444',
    'success' => '#22C55E',
    'navy' => '#0F172A',
];
$strokeColor = $colors[$tone] ?? $colors['primary'];
@endphp

<div class="relative inline-flex items-center justify-center shrink-0" style="width: {{ $box }}px; height: {{ $box }}px"
    role="img" aria-label="{{ $sublabel ?? $label ?? 'Progres ' . $clamped . ' persen' }}">
    <svg width="{{ $box }}" height="{{ $box }}" viewBox="0 0 {{ $box }} {{ $box }}" class="absolute inset-0 -rotate-90">
        <circle cx="{{ $center }}" cy="{{ $center }}" r="{{ $radius }}"
            fill="none" stroke="#E2E8F0" stroke-width="{{ $strokeW }}" />
        <circle cx="{{ $center }}" cy="{{ $center }}" r="{{ $radius }}"
            fill="none" stroke="{{ $strokeColor }}" stroke-width="{{ $strokeW }}" stroke-linecap="round"
            stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $offset }}" />
    </svg>
    <div class="relative text-center leading-tight px-2">
        @if ($slot->isNotEmpty())
            {{ $slot }}
        @else
            <span class="block font-headline font-extrabold text-navy" style="font-size: {{ max(16, $box * 0.22) }}px">{{ $clamped }}%</span>
            @if ($label || $sublabel)
                <span class="block text-[10px] sm:text-xs text-muted mt-0.5 max-w-[92px] mx-auto">{{ $label ?? $sublabel }}</span>
            @endif
        @endif
    </div>
</div>
