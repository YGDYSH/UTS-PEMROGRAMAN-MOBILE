@php
    $formAction = $formAction ?? request()->url();
    $idPrefix = $idPrefix ?? 'filter';
    $equipmentNames = $equipmentNames ?? collect();
    $conditionNames = $conditionNames ?? collect();
    $userTools = $userTools ?? [];
    $userConditions = $userConditions ?? [];
    $muscleOptions = $muscleOptions ?? collect();
    $muscleFilter = $muscleFilter ?? '';
    $levelFilter = $levelFilter ?? '';
    $durationFilter = $durationFilter ?? 0;
    $levelLabels = $levelLabels ?? [
        'beginner' => 'Pemula',
        'intermediate' => 'Menengah',
        'advanced' => 'Lanjut',
    ];
@endphp

<form method="GET" action="{{ $formAction }}" class="space-y-5"
    x-data="{ loading: false }" x-on:submit="loading = true">
    {{-- Penanda agar pilihan kosong tetap terkirim saat semua checkbox dilepas. --}}
    <input type="hidden" name="tools[]" value="">
    <input type="hidden" name="conditions[]" value="">

    {{-- ALAT --}}
    <fieldset>
        <legend class="text-xs sm:text-sm font-headline font-bold text-navy">Alat yang Kamu Miliki</legend>
        <p class="mt-0.5 text-[11px] text-muted leading-relaxed">Latihan tanpa alat selalu tersedia.</p>
        <div class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-100 bg-slate-50/50 px-3">
            @foreach ($equipmentNames as $tool)
                <label for="{{ $idPrefix }}-tool-{{ $loop->index }}"
                    class="flex items-start gap-2.5 min-h-11 py-2.5 cursor-pointer text-xs sm:text-sm text-navy">
                    <input id="{{ $idPrefix }}-tool-{{ $loop->index }}" type="checkbox" name="tools[]"
                        value="{{ $tool }}" @checked(in_array($tool, $userTools, true))
                        class="mt-0.5 w-4 h-4 rounded border-slate-300 text-primary focus:ring-primary/40 accent-emerald-600">
                    <span class="leading-snug">{{ $tool }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    {{-- KONDISI --}}
    <fieldset>
        <legend class="text-xs sm:text-sm font-headline font-bold text-navy">Kondisi Tubuh / Sendi</legend>
        <p class="mt-0.5 text-[11px] text-muted leading-relaxed">Gerakan yang berisiko untuk kondisi ini akan disembunyikan.</p>
        <div class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-100 bg-slate-50/50 px-3">
            @foreach ($conditionNames as $condition)
                <label for="{{ $idPrefix }}-condition-{{ $loop->index }}"
                    class="flex items-start gap-2.5 min-h-11 py-2.5 cursor-pointer text-xs sm:text-sm text-navy">
                    <input id="{{ $idPrefix }}-condition-{{ $loop->index }}" type="checkbox" name="conditions[]"
                        value="{{ $condition }}" @checked(in_array($condition, $userConditions, true))
                        class="mt-0.5 w-4 h-4 rounded border-slate-300 text-primary focus:ring-primary/40 accent-emerald-600">
                    <span class="leading-snug">{{ $condition }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    {{-- KELOMPOK OTOT --}}
    <fieldset>
        <legend class="text-xs sm:text-sm font-headline font-bold text-navy">Kelompok Otot Target</legend>
        <div class="mt-2 flex flex-wrap gap-2">
            <x-chip type="radio" name="muscle" value="" :checked="$muscleFilter === ''">
                Semua
            </x-chip>
            @foreach ($muscleOptions as $muscle)
                <x-chip type="radio" name="muscle" :value="$muscle" :checked="$muscleFilter === $muscle">
                    {{ $muscle }}
                </x-chip>
            @endforeach
        </div>
    </fieldset>

    {{-- LEVEL & DURASI --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-3">
        <div>
            <label for="{{ $idPrefix }}-level" class="block mb-1.5 text-xs sm:text-sm font-headline font-bold text-navy">
                Tingkat Kesulitan
            </label>
            <div class="relative">
                <select id="{{ $idPrefix }}-level" name="level"
                    class="w-full h-11 px-4 pr-10 text-sm text-navy bg-white border border-slate-300 rounded-button appearance-none cursor-pointer transition focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                    <option value="" @selected($levelFilter === '')>Semua level</option>
                    @foreach ($levelLabels as $value => $label)
                        <option value="{{ $value }}" @selected($levelFilter === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-icon name="chevron-down" class="w-4 h-4 absolute right-3 top-1/2 -translate-y-1/2 text-muted pointer-events-none" />
            </div>
        </div>

        <div>
            <label for="{{ $idPrefix }}-duration" class="block mb-1.5 text-xs sm:text-sm font-headline font-bold text-navy">
                Estimasi Durasi
            </label>
            <div class="relative">
                <select id="{{ $idPrefix }}-duration" name="duration"
                    class="w-full h-11 px-4 pr-10 text-sm text-navy bg-white border border-slate-300 rounded-button appearance-none cursor-pointer transition focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                    <option value="" @selected($durationFilter <= 0)>Semua durasi</option>
                    <option value="5" @selected($durationFilter === 5)>&le; 5 menit</option>
                    <option value="7" @selected($durationFilter === 7)>&le; 7 menit</option>
                    <option value="10" @selected($durationFilter === 10)>&le; 10 menit</option>
                </select>
                <x-icon name="chevron-down" class="w-4 h-4 absolute right-3 top-1/2 -translate-y-1/2 text-muted pointer-events-none" />
            </div>
        </div>
    </div>

    <div class="flex flex-col sm:flex-row gap-2 pt-1">
        <x-submit-button variant="primary" size="md" class="flex-1" loading-text="Menyaring...">
            <x-icon name="filter" class="w-4 h-4" />
            Terapkan Filter
        </x-submit-button>
        <x-button href="{{ $formAction }}" variant="outline" size="md" class="sm:flex-none">
            <x-icon name="rotate-ccw" class="w-4 h-4" />
            Reset
        </x-button>
    </div>
</form>
