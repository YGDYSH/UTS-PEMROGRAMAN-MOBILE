@php
    $method = $method ?? 'POST';
    $modalName = $modalName ?? 'add-workout-log';
    $idPrefix = $idPrefix ?? 'log';
    $useOld = $useOld ?? false;
    $planOptions = $planOptions ?? [];
    $durationValue = $durationValue ?? '';
    $notesValue = $notesValue ?? '';
    $planValue = $planValue ?? '';
    $submitLabel = $submitLabel ?? 'Simpan Catatan';
    $logId = $logId ?? null;

    $planField = $useOld ? old('workout_plan_id', $planValue) : $planValue;
    $durationField = $useOld ? old('duration_minutes', $durationValue) : $durationValue;
    $notesField = $useOld ? old('notes', $notesValue) : $notesValue;
@endphp

<form method="POST" action="{{ $action }}" x-on:submit="loading = true" class="space-y-4">
    @csrf
    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif
    @if ($logId)
        <input type="hidden" name="workout_log_id" value="{{ $logId }}">
    @endif
    <input type="hidden" name="completed" value="1">

    <div>
        <label for="{{ $idPrefix }}-workout_plan_id" class="block mb-1.5 text-sm font-medium text-navy">
            Program Latihan (opsional)
        </label>
        <div class="relative">
            <select id="{{ $idPrefix }}-workout_plan_id" name="workout_plan_id"
                class="w-full h-11 pl-4 pr-10 text-sm text-navy bg-white border border-slate-300 rounded-button appearance-none cursor-pointer transition focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                <option value="">Tanpa program (latihan mandiri)</option>
                @foreach ($planOptions as $planId => $planNameOption)
                    <option value="{{ $planId }}" @selected((string) $planField === (string) $planId)>
                        {{ $planNameOption }}
                    </option>
                @endforeach
            </select>
            <x-icon name="chevron-down" class="w-4 h-4 absolute right-3.5 top-1/2 -translate-y-1/2 text-muted pointer-events-none" />
        </div>
        @error('workout_plan_id')
            <p class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                <x-icon name="info" class="w-3.5 h-3.5 shrink-0" />
                {{ $message }}
            </p>
        @enderror
    </div>

    <div>
        <label for="{{ $idPrefix }}-duration_minutes" class="block mb-1.5 text-sm font-medium text-navy">
            Durasi Latihan (menit) <span class="text-danger" aria-hidden="true">*</span>
        </label>
        <input type="number" id="{{ $idPrefix }}-duration_minutes" name="duration_minutes"
            value="{{ $durationField }}" min="1" max="360" step="1" required inputmode="numeric"
            placeholder="Contoh: 30"
            class="w-full h-11 px-4 text-sm text-navy rounded-button bg-white border border-slate-300 transition placeholder:text-muted/60 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
        @error('duration_minutes')
            <p class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                <x-icon name="info" class="w-3.5 h-3.5 shrink-0" />
                {{ $message }}
            </p>
        @enderror
    </div>

    <div>
        <label for="{{ $idPrefix }}-notes" class="block mb-1.5 text-sm font-medium text-navy">
            Catatan Latihan (opsional)
        </label>
        <textarea id="{{ $idPrefix }}-notes" name="notes" rows="3" maxlength="1000"
            placeholder="Contoh: latihan terasa ringan, fokus pada teknik."
            class="w-full px-4 py-3 text-sm text-navy rounded-button bg-white border border-slate-300 transition placeholder:text-muted/60 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 resize-y">{{ $notesField }}</textarea>
        <p class="mt-1.5 text-xs text-muted">Maksimal 1000 karakter.</p>
        @error('notes')
            <p class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                <x-icon name="info" class="w-3.5 h-3.5 shrink-0" />
                {{ $message }}
            </p>
        @enderror
    </div>

    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-1">
        <x-button type="button" variant="ghost" size="sm"
            x-on:click="$dispatch('close-modal', '{{ $modalName }}')">
            Batal
        </x-button>
        <x-submit-button variant="primary" size="sm" loading-text="Menyimpan...">
            <x-icon name="save" class="w-4 h-4" />
            {{ $submitLabel }}
        </x-submit-button>
    </div>
</form>
