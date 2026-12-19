@props([
    'name',
    'id' => null,
    'label' => null,
    'rows' => 3,
    'placeholder' => null,
    'value' => null,
    'hint' => null,
    'error' => $errors->first($name) ?: null,
])

@php
$fieldId = $id ?? $name;
$errorId = $fieldId . '-error';
$invalid = $error !== null;
@endphp

<div class="w-full">
    @if ($label)
        <label for="{{ $fieldId }}" class="block mb-1.5 text-sm font-medium text-navy">
            {{ $label }}
            @if ($attributes->get('required'))
                <span class="text-danger" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <textarea id="{{ $fieldId }}" name="{{ $name }}" rows="{{ $rows }}"
        @if ($invalid) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
        placeholder="{{ $placeholder }}"
        {{ $attributes->except(['id'])->merge(['class' => 'w-full px-4 py-3 text-sm text-navy rounded-button bg-white border transition-colors duration-150
            ' . ($invalid ? 'border-danger focus:border-danger focus:ring-2 focus:ring-danger/20' : 'border-slate-300 focus:border-primary focus:ring-2 focus:ring-primary/20')
            . ' placeholder:text-muted/70 focus:outline-none resize-y']) }}>{{ old($name, $value ?? '') }}</textarea>

    @if ($invalid)
        <p id="{{ $errorId }}" class="mt-1.5 flex items-center gap-1 text-xs text-danger">
            <x-icon name="info" class="w-3.5 h-3.5 shrink-0" />
            {{ $error }}
        </p>
    @elseif ($hint)
        <p class="mt-1.5 text-xs text-muted">{{ $hint }}</p>
    @endif
</div>
