@props([
    'label',
    'value',
    'trend' => null,
    'tone' => 'primary',
])

@php
$tones = [
    'primary' => 'text-primary',
    'accent' => 'text-accent',
    'navy' => 'text-navy',
    'warning' => 'text-warning',
    'danger' => 'text-danger',
    'success' => 'text-success',
];
$iconBg = [
    'primary' => 'bg-primary/10 text-primary',
    'accent' => 'bg-accent/10 text-accent',
    'navy' => 'bg-navy/10 text-navy',
    'warning' => 'bg-warning/10 text-warning',
    'danger' => 'bg-danger/10 text-danger',
    'success' => 'bg-success/10 text-success',
];
@endphp

<div {{ $attributes->merge(['class' => 'bg-white rounded-card shadow-card border border-slate-100 p-4 sm:p-5']) }}>
    <div class="flex items-start justify-between gap-2">
        <p class="text-[11px] sm:text-xs font-medium text-muted leading-snug pt-0.5">{{ $label }}</p>
        @isset($icon)
            <div class="shrink-0 w-8 h-8 sm:w-10 sm:h-10 rounded-lg sm:rounded-xl flex items-center justify-center [&>svg]:w-4 [&>svg]:h-4 sm:[&>svg]:w-5 sm:[&>svg]:h-5 {{ ($iconBg[$tone] ?? $iconBg['primary']) }}">
                {{ $icon }}
            </div>
        @endisset
    </div>
    <p class="font-headline text-xl sm:text-2xl font-extrabold text-navy mt-1 tracking-tight whitespace-nowrap">{{ $value }}</p>
    @if ($trend)
        <p class="mt-1 text-xs leading-snug {{ ($tone === 'success' || $tone === 'primary') ? 'text-success' : ($tone === 'danger' ? 'text-danger' : 'text-muted') }}">{{ $trend }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-2">{{ $slot }}</div>
    @endif
</div>
