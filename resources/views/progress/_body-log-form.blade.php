@php
    $method = strtoupper($method ?? 'POST');
    $modalName = $modalName ?? null;
    $logId = $logId ?? null;
    $useOld = $useOld ?? false;
    $idPrefix = $idPrefix ?? 'body-log';
    $weightValue = $weightValue ?? '';
    $dateValue = $dateValue ?? now()->toDateString();
    $notesValue = $notesValue ?? '';
    $submitLabel = $submitLabel ?? 'Simpan Catatan';

    $weightField = $useOld ? old('weight_kg', $weightValue) : $weightValue;
    $dateField = $useOld ? old('log_date', $dateValue) : $dateValue;
    $notesField = $useOld ? old('notes', $notesValue) : $notesValue;
@endphp

<form method="POST" action="{{ $action }}" x-data="{ loading: false }" x-on:submit="loading = true" class="space-y-4">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif
    @if ($logId)
        <input type="hidden" name="body_log_id" value="{{ $logId }}">
    @endif

    <div>
        <label for="{{ $idPrefix }}-log_date" class="block mb-1.5 text-sm font-medium text-navy">
            Tanggal <span class="text-danger" aria-hidden="true">*</span>
        </label>
        <input type="date" id="{{ $idPrefix }}-log_date" name="log_date" value="{{ $dateField }}" required
            @error('log_date') aria-invalid="true" aria-describedby="{{ $idPrefix }}-log_date-error" @enderror
            class="w-full h-11 px-4 text-sm text-navy rounded-button bg-white border transition focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20
                {{ $errors->has('log_date') ? 'border-danger focus:border-danger focus:ring-danger/20' : 'border-slate-300' }}">
        @error('log_date')
            <p id="{{ $idPrefix }}-log_date-error" class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                <x-icon name="info" class="w-3.5 h-3.5 shrink-0" />
                {{ $message }}
            </p>
        @enderror
    </div>

    <div>
        <label for="{{ $idPrefix }}-weight_kg" class="block mb-1.5 text-sm font-medium text-navy">
            Berat Badan (kg) <span class="text-danger" aria-hidden="true">*</span>
        </label>
        <div class="relative">
            <input type="number" id="{{ $idPrefix }}-weight_kg" name="weight_kg" value="{{ $weightField }}"
                min="20" max="300" step="0.1" inputmode="decimal" required placeholder="Contoh: 63,5"
                @error('weight_kg') aria-invalid="true" aria-describedby="{{ $idPrefix }}-weight_kg-error" @enderror
                class="w-full h-11 pl-4 pr-12 text-sm text-navy rounded-button bg-white border transition placeholder:text-muted/60 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20
                    {{ $errors->has('weight_kg') ? 'border-danger focus:border-danger focus:ring-danger/20' : 'border-slate-300' }}">
            <span class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-semibold text-muted pointer-events-none">kg</span>
        </div>
        <p class="mt-1.5 text-xs text-muted">Gunakan angka 20–300 kg dengan satu angka desimal bila perlu.</p>
        @error('weight_kg')
            <p id="{{ $idPrefix }}-weight_kg-error" class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                <x-icon name="info" class="w-3.5 h-3.5 shrink-0" />
                {{ $message }}
            </p>
        @enderror
    </div>

    <div>
        <label for="{{ $idPrefix }}-notes" class="block mb-1.5 text-sm font-medium text-navy">
            Catatan (opsional)
        </label>
        <textarea id="{{ $idPrefix }}-notes" name="notes" rows="3" maxlength="500"
            placeholder="Contoh: timbang pagi sebelum makan, kondisi tidur cukup."
            @error('notes') aria-invalid="true" aria-describedby="{{ $idPrefix }}-notes-error" @enderror
            class="w-full px-4 py-3 text-sm text-navy rounded-button bg-white border transition placeholder:text-muted/60 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 resize-y
                {{ $errors->has('notes') ? 'border-danger focus:border-danger focus:ring-danger/20' : 'border-slate-300' }}">{{ $notesField }}</textarea>
        <p class="mt-1.5 text-xs text-muted">Maksimal 500 karakter.</p>
        @error('notes')
            <p id="{{ $idPrefix }}-notes-error" class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                <x-icon name="info" class="w-3.5 h-3.5 shrink-0" />
                {{ $message }}
            </p>
        @enderror
    </div>

    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-1">
        @if ($modalName)
            <x-button type="button" variant="ghost" size="md"
                x-on:click="$dispatch('close-modal', '{{ $modalName }}')">
                Batal
            </x-button>
        @endif
        <x-submit-button variant="primary" size="md" loading-text="Menyimpan...">
            <x-icon name="save" class="w-4 h-4" />
            {{ $submitLabel }}
        </x-submit-button>
    </div>
</form>
