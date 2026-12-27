@props([
    'name' => 'password',
    'id' => null,
    'label' => 'Password',
    'hint' => null,
    'error' => $errors->first($name) ?: null,
    'strength' => false,
])

@php
$fieldId = $id ?? $name;
$errorId = $fieldId . '-error';
$hintId = $fieldId . '-hint';
$strengthId = $fieldId . '-strength';
$invalid = $error !== null;

$describedBy = [];
if ($invalid) {
    $describedBy[] = $errorId;
} elseif ($hint) {
    $describedBy[] = $hintId;
}
if ($strength) {
    $describedBy[] = $strengthId;
}
$describedBy = implode(' ', $describedBy);
@endphp

<div class="w-full"
    x-data="{
        show: false,
        value: '',
        get strengthScore() {
            const v = this.value || '';
            if (v.length === 0) return 0;
            if (v.length < 8) return 1;

            const hasLetter = /[a-zA-Z]/.test(v);
            const hasNumber = /[0-9]/.test(v);
            const hasSymbol = /[^a-zA-Z0-9]/.test(v);
            const hasMixedCase = /[a-z]/.test(v) && /[A-Z]/.test(v);

            let score = 1;
            if (hasLetter && hasNumber) score++;
            if (v.length >= 12 && (hasSymbol || hasMixedCase)) score++;
            if (v.length >= 12 && hasLetter && hasNumber && hasSymbol && hasMixedCase) score++;

            return Math.min(4, score);
        },
        get strengthLabel() {
            if ((this.value || '').length < 8) return 'Terlalu pendek — minimal 8 karakter';
            return ['', 'Lemah', 'Cukup', 'Kuat', 'Sangat kuat'][this.strengthScore] || 'Lemah';
        },
        get strengthBarClass() {
            if (this.strengthScore <= 1) return 'bg-red-500';
            if (this.strengthScore === 2) return 'bg-amber-500';
            return 'bg-primary';
        },
        get strengthTextClass() {
            if (this.strengthScore <= 1) return 'text-red-600';
            if (this.strengthScore === 2) return 'text-amber-700';
            return 'text-primary-dark';
        }
    }">
    <label for="{{ $fieldId }}" class="block mb-1.5 text-sm font-medium text-navy">
        {{ $label }}
        @if ($attributes->get('required'))
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>

    <div class="relative">
        <input id="{{ $fieldId }}" name="{{ $name }}" type="password"
            @if ($strength) x-model="value" @endif
            x-bind:type="show ? 'text' : 'password'"
            autocomplete="{{ $attributes->get('autocomplete', 'current-password') }}"
            @if ($invalid) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->except(['type', 'autocomplete', 'id'])->merge(['class' => 'w-full h-11 pl-4 pr-11 text-sm text-navy rounded-button bg-white border transition-colors duration-150 '
                . ($invalid ? 'border-danger focus:border-danger focus:ring-2 focus:ring-danger/20' : 'border-slate-300 focus:border-primary focus:ring-2 focus:ring-primary/20')
                . ' placeholder:text-muted/70 focus:outline-none']) }}>
        <button type="button" x-on:click="show = !show"
            x-bind:aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
            x-bind:aria-pressed="show ? 'true' : 'false'"
            aria-label="Tampilkan kata sandi"
            aria-pressed="false"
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
    @endif

    @if ($strength)
        <div id="{{ $strengthId }}" class="mt-2 space-y-1.5" x-show="value.length > 0" x-cloak aria-live="polite" aria-atomic="true">
            <div class="flex items-center justify-between gap-3 text-xs">
                <span class="font-medium text-muted">Kekuatan kata sandi</span>
                <span class="font-semibold" :class="strengthTextClass" x-text="strengthLabel"></span>
            </div>
            <div class="grid grid-cols-4 gap-1.5" aria-hidden="true">
                <span class="h-1.5 rounded-full transition-colors duration-200" :class="strengthScore >= 1 ? strengthBarClass : 'bg-slate-200'"></span>
                <span class="h-1.5 rounded-full transition-colors duration-200" :class="strengthScore >= 2 ? strengthBarClass : 'bg-slate-200'"></span>
                <span class="h-1.5 rounded-full transition-colors duration-200" :class="strengthScore >= 3 ? strengthBarClass : 'bg-slate-200'"></span>
                <span class="h-1.5 rounded-full transition-colors duration-200" :class="strengthScore >= 4 ? strengthBarClass : 'bg-slate-200'"></span>
            </div>
        </div>
    @endif

    @if (! $invalid && $hint)
        <p id="{{ $hintId }}" class="mt-1.5 text-xs text-muted">{{ $hint }}</p>
    @endif
</div>
