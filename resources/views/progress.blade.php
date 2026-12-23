@php
    $user = $user ?? auth()->user();
    $profile = $profile ?? null;
    $progress = is_array($progress ?? null) ? $progress : [];
    $bodyLogs = $bodyLogs ?? collect();
    $workoutLogs = $workoutLogs ?? collect();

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

    $toCollection = function ($value) {
        if (is_object($value) && method_exists($value, 'getCollection')) {
            return $value->getCollection();
        }
        if ($value instanceof \Illuminate\Support\Collection) {
            return $value;
        }
        return collect($value ?? []);
    };

    $parseDate = function ($raw) {
        if (! $raw) return null;
        try {
            return $raw instanceof \DateTimeInterface ? \Carbon\Carbon::instance($raw) : \Carbon\Carbon::parse($raw);
        } catch (\Throwable $e) {
            return null;
        }
    };

    $formatDateId = function ($date) use ($bulanIndo, $hariIndo) {
        if (! $date) return '-';
        return ($hariIndo[$date->dayName] ?? $date->dayName) . ', '
            . $date->format('d') . ' '
            . $bulanIndo[(int) $date->format('n')] . ' '
            . $date->format('Y');
    };

    $formatKg = function ($value) {
        if ($value === null || $value === '') return '—';
        return number_format((float) $value, 1, ',', '.') . ' kg';
    };

    $bmiCategory = function ($bmi) {
        if ($bmi === null || $bmi === '') return ['label' => '—', 'tone' => 'gray'];
        $value = (float) $bmi;
        if ($value < 18.5) return ['label' => 'Kurus', 'tone' => 'blue'];
        if ($value <= 25.0) return ['label' => 'Normal', 'tone' => 'green'];
        if ($value <= 27.0) return ['label' => 'Gemuk', 'tone' => 'yellow'];
        return ['label' => 'Obesitas', 'tone' => 'red'];
    };

    $bodyLogCollection = $toCollection($bodyLogs);
    $workoutLogCollection = $toCollection($workoutLogs);
    $bodyLogTotal = is_object($bodyLogs) && method_exists($bodyLogs, 'total')
        ? $bodyLogs->total()
        : $bodyLogCollection->count();

    // Ringkasan
    $currentWeightRaw = $progress['current_weight'] ?? ($profile?->current_weight_kg ?? null);
    $currentWeight = $currentWeightRaw !== null && (float) $currentWeightRaw > 0 ? (float) $currentWeightRaw : null;
    $targetWeightRaw = $progress['target_weight'] ?? ($profile?->target_weight_kg ?? null);
    $targetWeight = $targetWeightRaw !== null && (float) $targetWeightRaw > 0 ? (float) $targetWeightRaw : null;
    $initialWeightRaw = $progress['initial_weight'] ?? $currentWeight;
    $initialWeight = $initialWeightRaw !== null && (float) $initialWeightRaw > 0 ? (float) $initialWeightRaw : null;
    $weightChangeRaw = $progress['weight_change'] ?? null;
    $weightChange = ($weightChangeRaw !== null && $initialWeight !== null && $currentWeight !== null)
        ? (float) $weightChangeRaw
        : null;
    $streak = (int) ($progress['streak'] ?? $profile?->streak_count ?? 0);
    $workoutsThisWeek = $progress['workouts_this_week'] ?? null;
    $plannedDaysCount = $progress['planned_days_count'] ?? null;

    // Evaluasi
    $evaluation = is_array($progress['evaluation'] ?? null) ? $progress['evaluation'] : [];
    $evalStatus = $evaluation['status'] ?? 'Data Belum Cukup';
    $evalTone = $evaluation['tone'] ?? 'warning';
    $evalMessage = $evaluation['message'] ?? 'Catat berat badan Anda minimal 2 kali dalam beberapa minggu untuk melihat analisis perkembangan dan evaluasi kepatuhan.';
    $evalBadgeTone = ['success' => 'green', 'danger' => 'red', 'warning' => 'yellow'][$evalTone] ?? 'gray';
    $evalPanelClass = match ($evalTone) {
        'success' => 'border-emerald-200 bg-emerald-50/60',
        'danger' => 'border-rose-200 bg-rose-50/60',
        default => 'border-amber-200 bg-amber-50/60',
    };
    $evalIconClass = match ($evalTone) {
        'success' => 'bg-emerald-100 text-emerald-700',
        'danger' => 'bg-rose-100 text-rose-700',
        default => 'bg-amber-100 text-amber-700',
    };
    $evalIconName = match ($evalTone) {
        'success' => 'check-circle',
        'danger' => 'info',
        default => 'info',
    };
    $evaluationDecision = $profile?->evaluation_decision;
    $evaluationDecidedAt = $profile?->evaluation_decided_at;

    $progressPercent = $evalStatus === 'Data Belum Cukup'
        ? 0
        : max(0, min(100, (int) ($progress['progress_percent'] ?? 0)));

    // Data chart
    $weightChartRaw = is_array($progress['weight_chart'] ?? null) ? $progress['weight_chart'] : [];
    $weightChartLabels = array_values(array_map('strval', (array) ($weightChartRaw['labels'] ?? [])));
    $weightChartData = array_values(array_map('floatval', (array) ($weightChartRaw['data'] ?? [])));

    $workoutChartRaw = is_array($progress['workout_chart'] ?? null) ? $progress['workout_chart'] : [];
    $workoutChartLabels = array_values(array_map('strval', (array) ($workoutChartRaw['labels'] ?? [])));
    $workoutChartData = array_values(array_map('intval', (array) ($workoutChartRaw['data'] ?? [])));

    $hasWeightChart = count($weightChartLabels) > 0 && count($weightChartData) > 0;
    $hasWorkoutChart = count($workoutChartLabels) > 0 && array_sum($workoutChartData) > 0;

    $chartConfig = [
        'weight' => [
            'labels' => $weightChartLabels,
            'data' => $weightChartData,
            'target' => $targetWeight,
        ],
        'workout' => [
            'labels' => $workoutChartLabels,
            'data' => $workoutChartData,
        ],
    ];

    $goalLabels = [
        'lose_weight' => 'Menurunkan berat badan',
        'build_muscle' => 'Membangun massa otot',
        'stamina' => 'Meningkatkan stamina',
        'maintain' => 'Menjaga kebugaran',
    ];
    $goalLabel = $goalLabels[$profile?->goal_type ?? ''] ?? 'Belum diatur';

    $openEditBodyLogId = old('body_log_id') ? (int) old('body_log_id') : null;

    $tabParam = (string) request('tab', '');
    $initialTab = in_array($tabParam, ['berat', 'latihan', 'evaluasi'], true) ? $tabParam : 'berat';
@endphp

<x-app-layout title="Progres & Evaluasi">
    <x-page-header title="Progres & Evaluasi"
        subtitle="Pantau perubahan berat badan, konsistensi latihan, dan evaluasi targetmu dalam satu tempat.">
        <x-slot:actions>
            <x-button href="{{ url('/kalkulator-bmi') }}" variant="outline" size="md">
                <x-icon name="scale" class="w-4 h-4" />
                Hitung BMI
            </x-button>
            <x-button href="{{ url('/workout-logs') }}" variant="outline" size="md">
                <x-icon name="activity" class="w-4 h-4" />
                Riwayat Latihan
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-5">
        {{-- RINGKASAN SINGKAT --}}
        <section aria-label="Ringkasan progres" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <x-stat-card label="Berat Saat Ini" :value="$formatKg($currentWeight)" tone="primary">
                <x-slot:icon><x-icon name="scale" class="w-5 h-5" /></x-slot:icon>
            </x-stat-card>
            <x-stat-card label="Perubahan Berat"
                :value="$weightChange !== null ? (($weightChange > 0 ? '+' : '') . number_format($weightChange, 1, ',', '.') . ' kg') : '—'"
                :tone="($weightChange !== null && $weightChange < 0) ? 'success' : 'accent'"
                :trend="$weightChange !== null ? 'Dari catatan pertama' : 'Belum ada catatan'">
                <x-slot:icon><x-icon name="activity" class="w-5 h-5" /></x-slot:icon>
            </x-stat-card>
            <x-stat-card label="Target Berat" :value="$formatKg($targetWeight)" tone="navy"
                :trend="$targetWeight !== null && $profile?->target_weeks ? 'Target ' . (int) $profile->target_weeks . ' minggu' : null">
                <x-slot:icon><x-icon name="target" class="w-5 h-5" /></x-slot:icon>
            </x-stat-card>
            <x-stat-card label="Latihan/Minggu"
                :value="$workoutsThisWeek !== null ? ((int) $workoutsThisWeek . ($plannedDaysCount ? ' / ' . (int) $plannedDaysCount : '')) : '—'"
                tone="primary"
                :trend="$streak > 0 ? 'Streak ' . $streak . ' hari' : ((int) $workoutsThisWeek > 0 ? 'Sesi selesai' : 'Belum ada sesi')">
                <x-slot:icon><x-icon name="flame" class="w-5 h-5" /></x-slot:icon>
            </x-stat-card>
        </section>

        {{-- TABS --}}
        <div class="space-y-5"
            x-data="{ tab: '{{ $initialTab }}' }"
            x-init="$watch('tab', (value) => { $nextTick(() => window.dispatchEvent(new CustomEvent('progress:tab-change', { detail: { tab: value } }))); })">
            <div role="tablist" aria-label="Bagian halaman progres"
                class="bg-white rounded-card border border-slate-100 shadow-card p-1.5 grid grid-cols-3 gap-1">
                <button type="button" role="tab" id="tab-berat" aria-controls="panel-berat"
                    x-on:click="tab = 'berat'"
                    x-bind:aria-selected="tab === 'berat' ? 'true' : 'false'"
                    x-bind:tabindex="tab === 'berat' ? '0' : '-1'"
                    x-bind:class="tab === 'berat' ? 'bg-primary text-white shadow-sm' : 'text-muted hover:text-navy hover:bg-slate-50'"
                    class="min-h-14 sm:min-h-11 px-2 py-2 rounded-xl flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-1.5 text-[11px] sm:text-sm font-headline font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                    <x-icon name="scale" class="w-4 h-4 shrink-0" />
                    <span>Berat Badan</span>
                </button>
                <button type="button" role="tab" id="tab-latihan" aria-controls="panel-latihan"
                    x-on:click="tab = 'latihan'"
                    x-bind:aria-selected="tab === 'latihan' ? 'true' : 'false'"
                    x-bind:tabindex="tab === 'latihan' ? '0' : '-1'"
                    x-bind:class="tab === 'latihan' ? 'bg-primary text-white shadow-sm' : 'text-muted hover:text-navy hover:bg-slate-50'"
                    class="min-h-14 sm:min-h-11 px-2 py-2 rounded-xl flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-1.5 text-[11px] sm:text-sm font-headline font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                    <x-icon name="dumbbell" class="w-4 h-4 shrink-0" />
                    <span>Riwayat Latihan</span>
                </button>
                <button type="button" role="tab" id="tab-evaluasi" aria-controls="panel-evaluasi"
                    x-on:click="tab = 'evaluasi'"
                    x-bind:aria-selected="tab === 'evaluasi' ? 'true' : 'false'"
                    x-bind:tabindex="tab === 'evaluasi' ? '0' : '-1'"
                    x-bind:class="tab === 'evaluasi' ? 'bg-primary text-white shadow-sm' : 'text-muted hover:text-navy hover:bg-slate-50'"
                    class="min-h-14 sm:min-h-11 px-2 py-2 rounded-xl flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-1.5 text-[11px] sm:text-sm font-headline font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                    <x-icon name="target" class="w-4 h-4 shrink-0" />
                    <span>Evaluasi</span>
                </button>
            </div>

            {{-- ================= TAB 1: BERAT BADAN ================= --}}
            <section id="panel-berat" role="tabpanel" aria-labelledby="tab-berat"
                x-show="tab === 'berat'" class="space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    {{-- Form tambah catatan --}}
                    <div class="lg:col-span-4 lg:order-2 bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6">
                        <div class="border-b border-slate-100 pb-4 mb-5">
                            <div class="flex items-center gap-2">
                                <span class="w-9 h-9 rounded-xl bg-primary/10 text-primary-dark flex items-center justify-center shrink-0">
                                    <x-icon name="plus" class="w-4.5 h-4.5" />
                                </span>
                                <div>
                                    <h2 class="font-headline text-base sm:text-lg font-bold text-navy">Tambah Catatan</h2>
                                    <p class="text-xs text-muted">Catat berat badan rutin untuk memantau tren.</p>
                                </div>
                            </div>
                        </div>

                        @include('progress._body-log-form', [
                            'action' => route('body-logs.store'),
                            'method' => 'POST',
                            'modalName' => null,
                            'idPrefix' => 'add-body-log',
                            'useOld' => true,
                            'weightValue' => '',
                            'dateValue' => now()->toDateString(),
                            'notesValue' => '',
                            'submitLabel' => 'Simpan Catatan',
                        ])

                        <p class="mt-4 text-[11px] text-muted leading-relaxed">
                            Catatan di tanggal yang sama akan memperbarui data yang sudah ada. BMI dihitung otomatis
                            dari tinggi badan di profilmu.
                        </p>
                    </div>

                    {{-- Chart tren berat badan --}}
                    <div class="lg:col-span-8 lg:order-1 bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4 mb-5">
                            <div>
                                <h2 class="font-headline text-base sm:text-lg font-bold text-navy">Tren Berat Badan</h2>
                                <p class="mt-0.5 text-xs sm:text-sm text-muted">
                                    Hingga 8 catatan terakhir dengan garis putus-putus target berat badan.
                                </p>
                            </div>
                            @if ($targetWeight !== null)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-orange-50 text-orange-700 text-[11px] font-bold">
                                    <span class="w-3 h-0 border-t-2 border-dashed border-accent" aria-hidden="true"></span>
                                    Target {{ $formatKg($targetWeight) }}
                                </span>
                            @endif
                        </div>

                        @if ($hasWeightChart)
                            <div class="relative w-full h-64 sm:h-72" x-data>
                                <canvas id="progress-weight-chart" role="img"
                                    aria-label="Grafik garis tren berat badan dari {{ count($weightChartLabels) }} catatan terakhir menuju target {{ $formatKg($targetWeight) }}"></canvas>
                            </div>
                            <p class="sr-only">
                                Data grafik berat badan:
                                @foreach ($weightChartLabels as $index => $label)
                                    {{ $label }}: {{ $formatKg($weightChartData[$index] ?? null) }}{{ $loop->last ? '' : ',' }}
                                @endforeach
                            </p>
                        @else
                            <x-empty-state icon="bar-chart" title="Belum ada grafik berat badan"
                                text="Catat berat badanmu lewat form untuk mulai melihat tren. Grafik akan muncul otomatis setelah data tersimpan."
                                class="border-0 shadow-none p-6 sm:p-8" />
                        @endif
                    </div>
                </div>

                {{-- Tabel riwayat berat badan --}}
                <div class="bg-white rounded-card border border-slate-100 shadow-card overflow-hidden">
                    <div class="flex flex-wrap items-start justify-between gap-3 p-5 sm:p-6 pb-4">
                        <div>
                            <h2 class="font-headline text-base sm:text-lg font-bold text-navy">Riwayat Berat Badan</h2>
                            <p class="mt-0.5 text-xs sm:text-sm text-muted">
                                @if ($bodyLogTotal > 0)
                                    Menampilkan {{ $bodyLogCollection->count() }} dari {{ $bodyLogTotal }} catatan berat badan.
                                @else
                                    Semua catatan berat badanmu akan tersimpan di sini.
                                @endif
                            </p>
                        </div>
                    </div>

                    @if ($bodyLogCollection->isEmpty())
                        <div class="px-5 pb-5 sm:px-6 sm:pb-6">
                            <x-empty-state icon="scale" title="Belum ada catatan berat badan"
                                text="Tambahkan catatan pertamamu lewat form di atas atau simpan langsung dari hasil kalkulator BMI."
                                class="border-0 shadow-none p-6 sm:p-8">
                                <x-slot:actions>
                                    <x-button href="{{ url('/kalkulator-bmi') }}" variant="outline" size="md">
                                        <x-icon name="scale" class="w-4 h-4" />
                                        Hitung BMI
                                    </x-button>
                                </x-slot:actions>
                            </x-empty-state>
                        </div>
                    @else
                        <div class="px-5 sm:px-6 pb-2">
                            <div class="overflow-x-auto rounded-2xl border border-slate-200">
                                <table class="w-full min-w-[720px] text-left border-collapse">
                                    <thead>
                                        <tr class="bg-slate-50 border-b border-slate-200 text-navy text-[11px] sm:text-xs">
                                            <th scope="col" class="py-3.5 px-4 font-bold">Tanggal</th>
                                            <th scope="col" class="py-3.5 px-4 font-bold">Berat Badan</th>
                                            <th scope="col" class="py-3.5 px-4 font-bold">BMI</th>
                                            <th scope="col" class="py-3.5 px-4 font-bold">Catatan</th>
                                            <th scope="col" class="py-3.5 px-4 font-bold text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-600">
                                        @foreach ($bodyLogCollection as $log)
                                            @php
                                                $logDate = $parseDate($log->log_date ?? null);
                                                $dateLabel = $logDate ? $formatDateId($logDate) : '-';
                                                $bmiInfo = $bmiCategory($log->bmi_value ?? null);
                                                $editModalName = 'edit-body-log-' . $log->getKey();
                                                $deleteModalName = 'confirm-delete-' . md5(route('body-logs.destroy', $log));
                                                $logLabel = 'Catatan ' . $formatKg($log->weight_kg ?? null) . ($logDate ? ' tanggal ' . $logDate->format('d/m/Y') : '');
                                            @endphp
                                            <tr class="hover:bg-slate-50/60 transition-colors align-top">
                                                <td class="py-3.5 px-4">
                                                    <span class="font-semibold text-navy whitespace-nowrap">{{ $dateLabel }}</span>
                                                </td>
                                                <td class="py-3.5 px-4">
                                                    <span class="font-headline font-bold text-navy whitespace-nowrap">{{ $formatKg($log->weight_kg ?? null) }}</span>
                                                </td>
                                                <td class="py-3.5 px-4">
                                                    <div class="flex flex-col items-start gap-1">
                                                        <span class="font-semibold text-navy">
                                                            {{ ($log->bmi_value ?? null) !== null ? number_format((float) $log->bmi_value, 1, ',', '.') : '—' }}
                                                        </span>
                                                        <x-badge :tone="$bmiInfo['tone']">{{ $bmiInfo['label'] }}</x-badge>
                                                    </div>
                                                </td>
                                                <td class="py-3.5 px-4 max-w-xs">
                                                    @if (! empty($log->notes))
                                                        <p class="leading-relaxed text-slate-600 line-clamp-2" title="{{ $log->notes }}">{{ $log->notes }}</p>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td class="py-3.5 px-4">
                                                    <div class="flex items-center justify-end gap-1">
                                                        <button type="button"
                                                            x-on:click="$dispatch('open-modal', '{{ $editModalName }}')"
                                                            aria-label="Edit {{ $logLabel }}" title="Edit catatan"
                                                            class="min-h-11 min-w-11 rounded-xl flex items-center justify-center text-slate-600 hover:bg-slate-100 hover:text-navy transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                                            <x-icon name="pencil" class="w-4 h-4" />
                                                        </button>
                                                        <button type="button"
                                                            x-on:click="$dispatch('open-modal', '{{ $deleteModalName }}')"
                                                            aria-label="Hapus {{ $logLabel }}" title="Hapus catatan"
                                                            class="min-h-11 min-w-11 rounded-xl flex items-center justify-center text-danger hover:bg-danger/10 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50">
                                                            <x-icon name="trash" class="w-4 h-4" />
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        @if (is_object($bodyLogs) && method_exists($bodyLogs, 'links'))
                            <div class="px-5 sm:px-6 py-4 border-t border-slate-100">
                                {{ $bodyLogs->links() }}
                            </div>
                        @endif
                    @endif
                </div>
            </section>

            {{-- ================= TAB 2: RIWAYAT LATIHAN ================= --}}
            <section id="panel-latihan" role="tabpanel" aria-labelledby="tab-latihan"
                x-show="tab === 'latihan'" x-cloak class="space-y-5">
                {{-- Chart latihan mingguan --}}
                <div class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4 mb-5">
                        <div>
                            <h2 class="font-headline text-base sm:text-lg font-bold text-navy">Latihan per Minggu</h2>
                            <p class="mt-0.5 text-xs sm:text-sm text-muted">
                                Jumlah sesi latihan selesai dalam 8 minggu terakhir.
                            </p>
                        </div>
                        @if ($plannedDaysCount)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary/10 text-primary-dark text-[11px] font-bold">
                                <x-icon name="target" class="w-3.5 h-3.5" />
                                Target {{ (int) $plannedDaysCount }} sesi/minggu
                            </span>
                        @endif
                    </div>

                    @if ($hasWorkoutChart)
                        <div class="relative w-full h-60 sm:h-72">
                            <canvas id="progress-workout-chart" role="img"
                                aria-label="Grafik batang jumlah sesi latihan selesai per minggu selama 8 minggu terakhir"></canvas>
                        </div>
                        <p class="sr-only">
                            Data grafik latihan mingguan:
                            @foreach ($workoutChartLabels as $index => $label)
                                {{ $label }}: {{ $workoutChartData[$index] ?? 0 }} sesi{{ $loop->last ? '' : ',' }}
                            @endforeach
                        </p>
                    @else
                        <x-empty-state icon="bar-chart" title="Belum ada data latihan mingguan"
                            text="Selesaikan sesi latihan pertamamu untuk melihat grafik konsistensi 8 minggu terakhir."
                            class="border-0 shadow-none p-6 sm:p-8" />
                    @endif
                </div>

                {{-- Daftar riwayat latihan terbaru --}}
                <div class="bg-white rounded-card border border-slate-100 shadow-card overflow-hidden">
                    <div class="flex flex-wrap items-start justify-between gap-3 p-5 sm:p-6 pb-4">
                        <div>
                            <h2 class="font-headline text-base sm:text-lg font-bold text-navy">Riwayat Latihan Terbaru</h2>
                            <p class="mt-0.5 text-xs sm:text-sm text-muted">
                                Sesi latihan yang sudah kamu catat. Buka halaman riwayat untuk mengelola semuanya.
                            </p>
                        </div>
                        <x-button href="{{ url('/workout-logs') }}" variant="outline" size="sm">
                            <x-icon name="activity" class="w-4 h-4" />
                            Lihat Semua
                        </x-button>
                    </div>

                    @if ($workoutLogCollection->isEmpty())
                        <div class="px-5 pb-5 sm:px-6 sm:pb-6">
                            <x-empty-state icon="activity" title="Belum ada riwayat latihan"
                                text="Setiap sesi yang selesai akan tercatat di sini. Kamu juga bisa menambah catatan latihan manual."
                                class="border-0 shadow-none p-6 sm:p-8">
                                <x-slot:actions>
                                    <x-button href="{{ url('/programs') }}" variant="primary" size="md">
                                        <x-icon name="dumbbell" class="w-4 h-4" />
                                        Pilih Program
                                    </x-button>
                                    <x-button href="{{ url('/workout-logs') }}" variant="outline" size="md">
                                        <x-icon name="plus" class="w-4 h-4" />
                                        Tambah Catatan
                                    </x-button>
                                </x-slot:actions>
                            </x-empty-state>
                        </div>
                    @else
                        <ul class="divide-y divide-slate-100 border-t border-slate-100">
                            @foreach ($workoutLogCollection as $log)
                                @php
                                    $logDate = $parseDate($log->completed_at ?? $log->created_at ?? null);
                                @endphp
                                <li class="p-4 sm:px-6 flex flex-wrap items-start justify-between gap-3">
                                    <div class="flex items-start gap-3 min-w-0">
                                        <span class="w-10 h-10 rounded-xl bg-primary/10 text-primary-dark flex items-center justify-center shrink-0" aria-hidden="true">
                                            <x-icon name="dumbbell" class="w-4.5 h-4.5" />
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-headline text-sm font-bold text-navy truncate">
                                                {{ $log->workoutPlan?->name ?? 'Latihan Mandiri' }}
                                            </p>
                                            <p class="mt-0.5 text-[11px] sm:text-xs text-muted">
                                                {{ $logDate ? $formatDateId($logDate) : 'Tanggal tidak tersedia' }}
                                            </p>
                                            @if (! empty($log->notes))
                                                <p class="mt-1 text-xs text-slate-600 line-clamp-1" title="{{ $log->notes }}">{{ $log->notes }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                        <x-badge tone="green">
                                            <x-icon name="timer" class="w-3 h-3" />
                                            {{ (int) ($log->duration_minutes ?? 0) }} menit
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
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>

            {{-- ================= TAB 3: EVALUASI ================= --}}
            <section id="panel-evaluasi" role="tabpanel" aria-labelledby="tab-evaluasi"
                x-show="tab === 'evaluasi'" x-cloak class="space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    {{-- Kartu evaluasi --}}
                    <div class="lg:col-span-8 bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4 mb-5">
                            <div>
                                <h2 class="font-headline text-base sm:text-lg font-bold text-navy">Evaluasi Progres</h2>
                                <p class="mt-0.5 text-xs sm:text-sm text-muted">
                                    Ringkasan kesesuaian tren berat badanmu dengan tujuan yang dipilih.
                                </p>
                            </div>
                            <x-badge :tone="$evalBadgeTone" dot>{{ $evalStatus }}</x-badge>
                        </div>

                        <div class="rounded-2xl border p-4 sm:p-5 {{ $evalPanelClass }}">
                            <div class="flex items-start gap-3">
                                <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $evalIconClass }}">
                                    <x-icon :name="$evalIconName" class="w-5 h-5" />
                                </span>
                                <div class="min-w-0">
                                    <p class="font-headline font-bold text-navy text-sm sm:text-base">{{ $evalStatus }}</p>
                                    <p class="mt-1 text-xs sm:text-sm text-slate-700 leading-relaxed">{{ $evalMessage }}</p>
                                </div>
                            </div>
                        </div>

                        <dl class="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs sm:text-sm">
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                                <dt class="text-muted">Tujuan</dt>
                                <dd class="mt-0.5 font-semibold text-navy">{{ $goalLabel }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                                <dt class="text-muted">Perubahan Berat</dt>
                                <dd class="mt-0.5 font-semibold text-navy">
                                    {{ $weightChange !== null ? (($weightChange > 0 ? '+' : '') . number_format($weightChange, 1, ',', '.') . ' kg') : '—' }}
                                </dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                                <dt class="text-muted">Target Berat</dt>
                                <dd class="mt-0.5 font-semibold text-navy">{{ $formatKg($targetWeight) }}</dd>
                            </div>
                        </dl>

                        {{-- Keputusan evaluasi tersimpan di profil --}}
                        <div class="mt-5 pt-5 border-t border-slate-100">
                            @if ($profile)
                                <div class="flex flex-col sm:flex-row gap-2">
                                    <form method="POST" action="{{ route('progress.evaluation') }}"
                                        x-data="{ loading: false }" x-on:submit="loading = true" class="w-full sm:w-auto">
                                        @csrf
                                        <input type="hidden" name="action" value="apply">
                                        <x-submit-button :variant="$evaluationDecision === 'apply' ? 'primary' : 'outline'" size="md"
                                            class="w-full sm:w-auto" loading-text="Menyimpan...">
                                            <x-icon name="check" class="w-4 h-4" />
                                            {{ $evaluationDecision === 'apply' ? 'Diterapkan' : 'Terapkan' }}
                                        </x-submit-button>
                                    </form>
                                    <form method="POST" action="{{ route('progress.evaluation') }}"
                                        x-data="{ loading: false }" x-on:submit="loading = true" class="w-full sm:w-auto">
                                        @csrf
                                        <input type="hidden" name="action" value="dismiss">
                                        <x-submit-button variant="outline" size="md" class="w-full sm:w-auto" loading-text="Menyimpan...">
                                            <x-icon name="x" class="w-4 h-4" />
                                            Abaikan
                                        </x-submit-button>
                                    </form>
                                </div>
                                @if ($evaluationDecision === 'apply')
                                    <div class="mt-3 rounded-xl border border-primary/30 bg-primary/5 p-3.5 text-xs sm:text-sm text-primary-dark" role="status">
                                        Saran evaluasi diterapkan. Lanjutkan catatan berat badan dan latihan rutinmu, lalu
                                        periksa kembali evaluasi ini setelah beberapa minggu.
                                        @if ($evaluationDecidedAt)
                                            <span class="block mt-1 text-[11px] text-muted">
                                                Disimpan {{ $evaluationDecidedAt->format('d/m/Y H:i') }}.
                                            </span>
                                        @endif
                                    </div>
                                @elseif ($evaluationDecision === 'dismiss')
                                    <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs sm:text-sm text-slate-600" role="status">
                                        Saran ini diabaikan. Kamu bisa menerapkannya kembali kapan saja.
                                        @if ($evaluationDecidedAt)
                                            <span class="block mt-1 text-[11px] text-muted">
                                                Disimpan {{ $evaluationDecidedAt->format('d/m/Y H:i') }}.
                                            </span>
                                        @endif
                                        <form method="POST" action="{{ route('progress.evaluation') }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="action" value="clear">
                                            <button type="submit"
                                                class="ml-1 min-h-11 font-semibold text-primary-dark underline underline-offset-4 hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 rounded">
                                                Tampilkan lagi
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <p class="mt-3 text-[11px] text-muted">
                                        Keputusan Terapkan atau Abaikan disimpan di akunmu agar tetap tersedia di dashboard dan halaman ini.
                                    </p>
                                @endif
                            @else
                                <p class="text-xs sm:text-sm text-muted">
                                    Lengkapi profil terlebih dahulu untuk menyimpan keputusan evaluasi.
                                </p>
                            @endif
                        </div>
                    </div>

                    {{-- Progress ring --}}
                    <div class="lg:col-span-4 bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6">
                        <div class="border-b border-slate-100 pb-4 mb-5">
                            <h2 class="font-headline text-base sm:text-lg font-bold text-navy">Ketercapaian Target</h2>
                            <p class="mt-0.5 text-xs sm:text-sm text-muted">
                                Persentase perubahan berat badan yang sudah dicapai.
                            </p>
                        </div>
                        <div class="flex flex-col items-center text-center gap-4">
                            <x-progress-ring :value="$progressPercent" label="dari target"
                                sublabel="Progres perubahan berat badan {{ $progressPercent }} persen"
                                :size="132" :stroke="11"
                                :tone="$evalStatus === 'Perlu Penyesuaian' ? 'warning' : ($evalStatus === 'Sesuai Target' ? 'primary' : 'navy')" />
                            <p class="text-xs text-muted max-w-xs">
                                @if ($evalStatus === 'Data Belum Cukup')
                                    Butuh minimal 2 catatan berat badan untuk menghitung ketercapaian target.
                                @else
                                    Dihitung dari perubahan berat badan menuju target {{ $formatKg($targetWeight) }}.
                                @endif
                            </p>
                        </div>
                        <dl class="mt-5 space-y-2.5 text-xs sm:text-sm">
                            <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 border border-slate-100">
                                <dt class="text-muted">Berat awal</dt>
                                <dd class="font-semibold text-navy">{{ $formatKg($initialWeight) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 border border-slate-100">
                                <dt class="text-muted">Berat saat ini</dt>
                                <dd class="font-semibold text-navy">{{ $formatKg($currentWeight) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 border border-slate-100">
                                <dt class="text-muted">Target</dt>
                                <dd class="font-semibold text-primary-dark">{{ $formatKg($targetWeight) }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <x-health-disclaimer />
            </section>
        </div>

        {{-- KONFIGURASI DATA CHART (JSON, bukan inline PHP di JS) --}}
        <script type="application/json" id="progress-charts-config">{!! json_encode($chartConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>

        {{-- MODAL EDIT & KONFIRMASI HAPUS CATATAN BERAT BADAN --}}
        @foreach ($bodyLogCollection as $log)
            @php
                $logDate = $parseDate($log->log_date ?? null);
                $isOldEdit = $openEditBodyLogId === (int) $log->getKey();
                $editModalName = 'edit-body-log-' . $log->getKey();
                $logLabel = 'Catatan ' . $formatKg($log->weight_kg ?? null) . ($logDate ? ' tanggal ' . $logDate->format('d/m/Y') : '');
                $editAction = \Illuminate\Support\Facades\Route::has('body-logs.update')
                    ? route('body-logs.update', $log)
                    : url('/body-logs/' . $log->getKey());
            @endphp

            <x-modal :name="$editModalName" title="Edit Catatan Berat Badan" max-width="max-w-lg">
                @include('progress._body-log-form', [
                    'action' => $editAction,
                    'method' => 'PUT',
                    'modalName' => $editModalName,
                    'idPrefix' => 'edit-body-log-' . $log->getKey(),
                    'useOld' => $isOldEdit,
                    'logId' => $log->getKey(),
                    'weightValue' => $log->weight_kg,
                    'dateValue' => $logDate ? $logDate->format('Y-m-d') : now()->toDateString(),
                    'notesValue' => $log->notes ?? '',
                    'submitLabel' => 'Simpan Perubahan',
                ])
            </x-modal>

            <x-confirm-delete :action="route('body-logs.destroy', $log)" method="DELETE"
                :name="$logLabel"
                title="Hapus Catatan Berat Badan?"
                text="Catatan berat badan ini akan dihapus permanen. Berat terkini di profil akan disesuaikan dengan catatan terbaru yang tersisa."
                confirm-text="Hapus Catatan" />
        @endforeach

        @if ($openEditBodyLogId)
            @foreach ($bodyLogCollection as $log)
                @if ((int) $log->getKey() === $openEditBodyLogId)
                    <div x-data
                        x-init="$nextTick(() => window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-body-log-{{ (int) $log->getKey() }}' })))"
                        class="hidden" aria-hidden="true"></div>
                @endif
            @endforeach
        @endif
    </div>
</x-app-layout>
