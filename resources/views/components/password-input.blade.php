@props([
    'name' => 'password',
    'id' => null,
    'label' => 'Password',
    'hint' => null,
    'error' => $errors->first($name) ?: null,
])

@php
$fieldId = $id ?? $name;
$errorId = $fieldId . '-error';
$invalid = $error !== null;
@endphp

<div class="w-full" x-data="{ show: false }">
    <label for="{{ $fieldId }}" class="block mb-1.5 text-sm font-medium text-navy">
        {{ $label }}
        @if ($attributes->get('required'))
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>

    <div class="relative">
        <input id="{{ $fieldId }}" name="{{ $name }}" type="password"
            x-bind:type="show ? 'text' : 'password'"
            autocomplete="{{ $attributes->get('autocomplete', 'current-password') }}"
            @if ($invalid) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
            {{ $attributes->except(['type', 'autocomplete', 'id'])->merge(['class' => 'w-full h-11 pl-4 pr-11 text-sm text-navy rounded-button bg-white border transition-colors duration-150 '
                . ($invalid ? 'border-danger focus:border-danger focus:ring-2 focus:ring-danger/20' : 'border-slate-300 focus:border-primary focus:ring-2 focus:ring-primary/20')
                . ' placeholder:text-muted/70 focus:outline-none']) }}>
        <button type="button" x-on:click="show = !show"
            x-bind:aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
            aria-label="Tampilkan kata sandi"
            class="absolute inset-y-0 right-0 w-11 flex items-center justify-center text-muted hover:text-navy rounded-r-button focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">
            <x-icon name="eye" x-show="!show" class="w-5 h-5" />
            <x-icon name="eye-off" x-show="show" x-cloak class="w-5 h-5" />
        </button>
    </div>

    @if ($invalid)
        <p id="{{ $errorId }}" class="mt-1.5 flex items-center gap-1 text-xs text-danger">
            <x-icon name="info" class="w-3.5 h-3.5 shrink-0" />
            {{ $error }}
        </p>
    @elseif ($hint)
        <p class="mt-1.5 text-xs text-muted">{{ $hint }}</p>
    @endif
</div>
