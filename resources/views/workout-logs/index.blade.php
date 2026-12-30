@php
    $logs = $logs ?? collect();
    $plans = collect($plans ?? []);
    $planOptions = $plans->pluck('name', 'id')->all();

    $bulanIndo = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    $bulanSingkatIndo = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $hariIndo = [
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu',
    ];

    $logDate = function ($log) {
        $raw = $log->completed_at ?? $log->created_at ?? null;
        if (! $raw) return null;
        return $raw instanceof \DateTimeInterface ? \Carbon\Carbon::instance($raw) : \Carbon\Carbon::parse($raw);
    };

    $hasMonthFilter = request()->filled('month');
    $selectedMonth = (string) request('month', '');

    $monthOptions = [];
    $monthCursor = \Carbon\Carbon::now()->startOfMonth();
    for ($i = 0; $i < 12; $i++) {
        $monthOptions[$monthCursor->format('Y-m')] = $bulanIndo[(int) $monthCursor->format('n')] . ' ' . $monthCursor->format('Y');
        $monthCursor->subMonthNoOverflow();
    }
    if ($selectedMonth !== '' && ! isset($monthOptions[$selectedMonth])) {
        try {
            $selectedMonthDate = \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth);
            if ($selectedMonthDate) {
                $monthOptions[$selectedMonth] = $bulanIndo[(int) $selectedMonthDate->format('n')] . ' ' . $selectedMonthDate->format('Y');
            }
        } catch (\Throwable $e) {
            // Format tidak dikenal: biarkan nilai aslinya dipakai sebagai label.
        }
    }
    $selectedMonthLabel = $selectedMonth !== '' ? ($monthOptions[$selectedMonth] ?? $selectedMonth) : '';

    $openEditLogId = old('workout_log_id') ? (int) old('workout_log_id') : null;
    $manualErrors = $errors->any() && ! $openEditLogId;
    $openAddModal = $manualErrors;

    $logsCollection = method_exists($logs, 'getCollection') ? $logs->getCollection() : collect($logs);
    $groupedLogs = $logsCollection->groupBy(function ($log) use ($logDate) {
        $date = $logDate($log);
        return $date ? $date->format('Y-m') : 'tanpa-tanggal';
    });
@endphp

<x-app-layout title="Riwayat Latihan">
    <x-page-header title="Riwayat Latihan"
        subtitle="Catatan sesi latihan yang sudah kamu jalani, dikelompokkan per bulan.">
        <x-slot:actions>
            <x-button href="{{ route('programs.index') }}" variant="outline" size="md">
                <x-icon name="dumbbell" class="w-4 h-4" />
                Lihat Program
            </x-button>
            <x-button type="button" variant="primary" size="md"
                x-on:click="$dispatch('open-modal', 'add-workout-log')">
                <x-icon name="plus" class="w-4 h-4" />
                Tambah Catatan
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-5">
        {{-- FILTER BULAN --}}
        <form method="GET" action="{{ route('workout-logs.index') }}"
            class="bg-white rounded-card border border-slate-100 shadow-card p-4 sm:p-5">
            <div class="flex flex-col sm:flex-row sm:items-end gap-3">
                <div class="flex-1 min-w-0">
                    <label for="month" class="block mb-1.5 text-sm font-medium text-navy">Filter Bulan</label>
                    <div class="relative">
                        <select id="month" name="month"
                            class="w-full h-11 pl-4 pr-9 text-sm text-navy rounded-button bg-white border border-slate-300 appearance-none cursor-pointer transition focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                            <option value="">Semua bulan</option>
                            @foreach ($monthOptions as $monthValue => $monthLabel)
                                <option value="{{ $monthValue }}" @selected($selectedMonth === (string) $monthValue)>{{ $monthLabel }}</option>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" class="w-4 h-4 absolute right-3 top-1/2 -translate-y-1/2 text-muted pointer-events-none" />
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="primary" size="md">
                        <x-icon name="filter" class="w-4 h-4" />
                        Terapkan
                    </x-button>
                    @if ($hasMonthFilter)
                        <x-button href="{{ route('workout-logs.index') }}" variant="outline" size="md"
                            aria-label="Reset filter bulan" title="Reset filter">
                            <x-icon name="rotate-ccw" class="w-4 h-4" />
                        </x-button>
                    @endif
                </div>
            </div>
            @if ($hasMonthFilter)
                <p class="mt-3 text-xs text-muted">
                    Menampilkan catatan latihan untuk bulan
                    <span class="font-semibold text-navy">{{ $selectedMonthLabel }}</span>.
                </p>
            @endif
        </form>

        @if ($logs->isEmpty())
            <x-empty-state icon="activity"
                :title="$hasMonthFilter ? 'Tidak ada latihan di bulan ini' : 'Belum ada riwayat latihan'"
                text="{{ $hasMonthFilter ? 'Coba pilih bulan lain atau reset filter untuk melihat semua catatan latihanmu.' : 'Setiap sesi yang kamu selesaikan akan tercatat di sini. Kamu juga bisa menambah catatan latihan manual kapan saja.' }}">
                <x-slot:actions>
                    @if ($hasMonthFilter)
                        <x-button href="{{ route('workout-logs.index') }}" variant="outline" size="md">
                            <x-icon name="rotate-ccw" class="w-4 h-4" />
                            Reset Filter
                        </x-button>
                    @endif
                    <x-button type="button" variant="primary" size="md"
                        x-on:click="$dispatch('open-modal', 'add-workout-log')">
                        <x-icon name="plus" class="w-4 h-4" />
                        Tambah Catatan Manual
                    </x-button>
                </x-slot:actions>
            </x-empty-state>
        @else
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                <p>
                    Menampilkan <strong class="text-navy">{{ $logs->count() }}</strong> catatan latihan{{ method_exists($logs, 'total') && $logs->total() ? ' dari total ' . $logs->total() : '' }}.
                </p>
                @if ($hasMonthFilter)
                    <a href="{{ route('workout-logs.index') }}"
                        class="inline-flex items-center gap-1 min-h-11 font-semibold text-primary-dark hover:underline">
                        <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                        Tampilkan semua
                    </a>
                @endif
            </div>

            {{-- TIMELINE PER BULAN --}}
            <div class="space-y-6">
                @foreach ($groupedLogs as $monthKey => $monthLogs)
                    @php
                        $firstDate = $logDate($monthLogs->first());
                        $monthLabel = $firstDate
                            ? $bulanIndo[(int) $firstDate->format('n')] . ' ' . $firstDate->format('Y')
                            : 'Tanpa Tanggal';
                    @endphp

                    <section aria-label="Riwayat bulan {{ $monthLabel }}">
                        <div class="flex items-center gap-2 mb-3">
                            <h2 class="font-headline text-base sm:text-lg font-bold text-navy">{{ $monthLabel }}</h2>
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-[11px] font-semibold text-muted">
                                {{ $monthLogs->count() }} sesi
                            </span>
                        </div>

                        <ol class="relative ml-4 border-l-2 border-slate-200 space-y-4">
                            @foreach ($monthLogs as $log)
                                @php
                                    $date = $logDate($log);
                                    $deleteModalName = 'confirm-delete-' . md5(route('workout-logs.destroy', $log));
                                    $logLabel = ($log->workoutPlan?->name ?? 'Latihan Mandiri')
                                        . ($date ? ' tanggal ' . $date->format('d/m/Y') : '');
                                @endphp

                                <li class="relative pl-5 sm:pl-6">
                                    <span class="absolute -left-[9px] top-5 w-4 h-4 rounded-full bg-primary border-4 border-white shadow-sm"
                                        aria-hidden="true"></span>

                                    <article class="bg-white rounded-card border border-slate-100 shadow-card p-4 sm:p-5">
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div class="flex items-start gap-3 min-w-0">
                                                <div class="w-12 h-12 rounded-xl bg-primary/10 text-primary-dark flex flex-col items-center justify-center shrink-0 leading-none"
                                                    aria-hidden="true">
                                                    <span class="font-headline text-base font-extrabold">{{ $date?->format('d') ?? '-' }}</span>
                                                    <span class="text-[10px] font-semibold uppercase">{{ $date ? $bulanSingkatIndo[(int) $date->format('n')] : '' }}</span>
                                                </div>
                                                <div class="min-w-0">
                                                    <h3 class="font-headline font-bold text-navy text-sm sm:text-base leading-snug">
                                                        {{ $log->workoutPlan?->name ?? 'Latihan Mandiri' }}
                                                    </h3>
                                                    <p class="mt-0.5 text-[11px] sm:text-xs text-muted">
                                                        @if ($date)
                                                            {{ $hariIndo[$date->dayName] ?? $date->dayName }}, {{ $date->format('d') }} {{ $bulanIndo[(int) $date->format('n')] }} {{ $date->format('Y') }} &bull; {{ $date->format('H:i') }}
                                                        @else
                                                            Tanggal tidak tersedia
                                                        @endif
                                                    </p>
                                                    @if ($log->exercise?->name)
                                                        <a href="{{ route('exercises.show', $log->exercise) }}" target="_blank" rel="noopener"
                                                            class="mt-1 inline-flex items-center gap-1.5 min-h-11 text-xs text-slate-600 hover:text-primary-dark hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 rounded-lg">
                                                            @if ($log->exercise->image_url)
                                                                <img src="{{ $log->exercise->image_url }}"
                                                                    alt="Gambar gerakan {{ $log->exercise->name }}" loading="lazy"
                                                                    class="w-8 h-8 rounded-lg object-cover border border-slate-200 bg-slate-50">
                                                            @else
                                                                <x-icon name="dumbbell" class="w-3.5 h-3.5 text-muted" />
                                                            @endif
                                                            <span>{{ $log->exercise->name }}</span>
                                                            <x-icon name="chevron-right" class="w-3.5 h-3.5 text-muted" />
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <x-badge tone="green">
                                                    <x-icon name="timer" class="w-3 h-3" />
                                                    {{ (int) $log->duration_minutes }} menit
                                                </x-badge>
                                                @if ($log->completed)
                                                    <x-badge tone="blue">
                                                        <x-icon name="check-circle" class="w-3 h-3" />
                                                        Selesai
                                                    </x-badge>
                                                @else
                                                    <x-badge tone="gray">Tidak Selesai</x-badge>
                                                @endif
                                            </div>
                                        </div>

                                        @if ($log->notes)
                                            <p class="mt-3 text-xs sm:text-sm text-slate-600 leading-relaxed whitespace-pre-line">{{ $log->notes }}</p>
                                        @endif

                                        @php
                                            $setLogGroups = method_exists($log, 'setLogGroups') ? $log->setLogGroups() : [];
                                            $setLogTotal = array_sum(array_map(fn ($group) => count($group['sets']), $setLogGroups));
                                        @endphp
                                        @if (! empty($setLogGroups))
                                            <details class="group mt-3 rounded-xl border border-slate-200 bg-slate-50/70">
                                                <summary class="min-h-11 px-3.5 py-2 flex items-center justify-between gap-2 cursor-pointer list-none [&::-webkit-details-marker]:hidden rounded-xl hover:bg-slate-100/70 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                                    <span class="flex items-center gap-2 min-w-0 text-xs font-semibold text-navy">
                                                        <x-icon name="dumbbell" class="w-4 h-4 shrink-0 text-primary-dark" />
                                                        <span>Catatan beban &amp; reps <span class="font-normal text-muted">({{ $setLogTotal }} set)</span></span>
                                                    </span>
                                                    <x-icon name="chevron-down" class="w-4 h-4 shrink-0 text-muted transition-transform duration-200 group-open:rotate-180" />
                                                </summary>
                                                <div class="px-3.5 pb-3.5 pt-1 border-t border-slate-200/70 space-y-2.5">
                                                    @foreach ($setLogGroups as $group)
                                                        <div>
                                                            <p class="text-xs font-bold text-navy">{{ $group['name'] }}</p>
                                                            <div class="mt-1.5 flex flex-wrap gap-1.5">
                                                                @foreach ($group['sets'] as $setEntry)
                                                                    <span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-medium text-slate-700">
                                                                        <span class="text-muted">Set {{ (int) ($setEntry['set'] ?? $loop->iteration) }}:</span>
                                                                        {{ \App\Models\WorkoutLog::formatSetEntry($setEntry, $group['unit']) }}
                                                                    </span>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </details>
                                        @endif

                                        <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-end gap-1">
                                            <button type="button"
                                                x-on:click="$dispatch('open-modal', 'edit-workout-log-{{ $log->id }}')"
                                                aria-label="Edit catatan latihan {{ $logLabel }}" title="Edit catatan"
                                                class="min-h-11 min-w-11 rounded-xl flex items-center justify-center text-slate-600 hover:bg-slate-100 hover:text-navy transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                                <x-icon name="pencil" class="w-4 h-4" />
                                            </button>
                                            <button type="button"
                                                x-on:click="$dispatch('open-modal', '{{ $deleteModalName }}')"
                                                aria-label="Hapus catatan latihan {{ $logLabel }}" title="Hapus catatan"
                                                class="min-h-11 min-w-11 rounded-xl flex items-center justify-center text-danger hover:bg-danger/10 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50">
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </article>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endforeach
            </div>

            @if (method_exists($logs, 'links'))
                <div class="mt-6">{{ $logs->links() }}</div>
            @endif
        @endif
    </div>

    {{-- MODAL TAMBAH CATATAN MANUAL --}}
    <x-modal name="add-workout-log" title="Tambah Catatan Latihan" max-width="max-w-lg">
        <div x-data="{ loading: false }">
            @include('workout-logs._form', [
                'action' => route('workout-logs.store'),
                'method' => 'POST',
                'modalName' => 'add-workout-log',
                'idPrefix' => 'add',
                'useOld' => true,
                'planOptions' => $planOptions,
                'planValue' => '',
                'durationValue' => '',
                'notesValue' => '',
                'submitLabel' => 'Simpan Catatan',
            ])
        </div>
    </x-modal>

    {{-- MODAL EDIT & KONFIRMASI HAPUS PER CATATAN --}}
    @foreach ($logsCollection as $log)
        @php
            $date = $logDate($log);
            $isOldEdit = $openEditLogId === (int) $log->id;
            $editModalName = 'edit-workout-log-' . $log->id;
            $deleteModalName = 'confirm-delete-' . md5(route('workout-logs.destroy', $log));
            $logLabel = ($log->workoutPlan?->name ?? 'Latihan Mandiri')
                . ($date ? ' tanggal ' . $date->format('d/m/Y') : '');
        @endphp

        @php
            $editAction = \Illuminate\Support\Facades\Route::has('workout-logs.update')
                ? route('workout-logs.update', $log)
                : url('/workout-logs/' . $log->getKey());
        @endphp

        <x-modal :name="$editModalName" title="Edit Catatan Latihan" max-width="max-w-lg">
            <div x-data="{ loading: false }">
                @include('workout-logs._form', [
                    'action' => $editAction,
                    'method' => 'PUT',
                    'modalName' => $editModalName,
                    'idPrefix' => 'edit-' . $log->id,
                    'useOld' => $isOldEdit,
                    'planOptions' => $planOptions,
                    'planValue' => $log->workout_plan_id,
                    'durationValue' => $log->duration_minutes,
                    'notesValue' => $log->notes,
                    'logId' => $log->getKey(),
                    'submitLabel' => 'Simpan Perubahan',
                ])
            </div>
        </x-modal>

        <x-confirm-delete :action="route('workout-logs.destroy', $log)" method="DELETE"
            :name="$logLabel"
            title="Hapus Catatan Latihan?"
            text="Catatan latihan ini akan dihapus permanen dari riwayatmu. Tindakan ini tidak bisa dibatalkan."
            confirm-text="Hapus Catatan" />
    @endforeach

    @if ($openAddModal)
        <div x-data
            x-init="$nextTick(() => window.dispatchEvent(new CustomEvent('open-modal', { detail: 'add-workout-log' })))"
            class="hidden" aria-hidden="true"></div>
    @endif

    @if ($openEditLogId)
        <div x-data
            x-init="$nextTick(() => window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-workout-log-{{ (int) $openEditLogId }}' })))"
            class="hidden" aria-hidden="true"></div>
    @endif
</x-app-layout>
