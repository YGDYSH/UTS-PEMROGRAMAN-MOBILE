@php
    $user = $user ?? auth()->user();
    $profile = $profile ?? null;
    $progress = is_array($progress ?? null) ? $progress : [];
    $bmiData = is_array($bmiData ?? null) ? $bmiData : null;
    $activePlan = $activePlan ?? null;
    $todayPlan = $todayPlan ?? null;
    $todayReminders = is_array($todayReminders ?? null) ? $todayReminders : [];
    $quote = $quote ?? null;

    $bulanIndo = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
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

    if (empty($todayIndonesian)) {
        try {
            $now = \Carbon\Carbon::now();
            $todayIndonesian = ($hariIndo[$now->dayName] ?? $now->dayName) . ', '
                . $now->format('d') . ' '
                . $bulanIndo[(int) $now->format('n')] . ' '
                . $now->format('Y');
        } catch (\Throwable $e) {
            $todayIndonesian = date('d/m/Y');
        }
    }

    $formatKg = function ($value) {
        if ($value === null || $value === '' || ! is_numeric($value)) return '—';
        return number_format((float) $value, 1, ',', '.') . ' kg';
    };
    $formatNumber = function ($value, int $decimals = 1) {
        if ($value === null || $value === '' || ! is_numeric($value)) return '—';
        return number_format((float) $value, $decimals, ',', '.');
    };

    $userName = trim((string) ($user->name ?? 'Sahabat BugarKu'));
    $firstName = $userName !== '' ? explode(' ', $userName)[0] : 'Sahabat';
    $hour = (int) date('G');
    $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));

    // BMI & kategori
    $bmiValue = $bmiData && isset($bmiData['bmi']) && is_numeric($bmiData['bmi'])
        ? $formatNumber($bmiData['bmi'], 1)
        : null;
    $bmiCategory = $bmiData['category'] ?? null;
    $bmiTone = match ($bmiCategory) {
        'Kurus' => 'blue',
        'Normal' => 'green',
        'Gemuk' => 'yellow',
        'Obesitas' => 'red',
        default => 'gray',
    };
    $bmiBadgeClass = match ($bmiTone) {
        'blue' => 'bg-sky-100 text-sky-800',
        'green' => 'bg-emerald-100 text-emerald-800',
        'yellow' => 'bg-amber-100 text-amber-800',
        'red' => 'bg-rose-100 text-rose-800',
        default => 'bg-slate-100 text-slate-700',
    };

    // Ringkasan berat badan
    $currentWeightRaw = $progress['current_weight'] ?? ($profile?->current_weight_kg ?? null);
    $currentWeight = is_numeric($currentWeightRaw) && (float) $currentWeightRaw > 0 ? (float) $currentWeightRaw : null;
    $targetWeightRaw = $progress['target_weight'] ?? ($profile?->target_weight_kg ?? null);
    $targetWeight = is_numeric($targetWeightRaw) && (float) $targetWeightRaw > 0 ? (float) $targetWeightRaw : null;
    $initialWeightRaw = $progress['initial_weight'] ?? $currentWeight;
    $initialWeight = is_numeric($initialWeightRaw) && (float) $initialWeightRaw > 0 ? (float) $initialWeightRaw : null;
    $weightChangeRaw = $progress['weight_change'] ?? null;
    $weightChange = ($weightChangeRaw !== null && is_numeric($weightChangeRaw) && $initialWeight !== null && $currentWeight !== null)
        ? (float) $weightChangeRaw
        : null;
    $weightChangeText = $weightChange !== null
        ? (($weightChange > 0 ? '+' : '') . number_format($weightChange, 1, ',', '.') . ' kg')
        : '—';
    $weightChangeTone = $weightChange === null ? 'text-slate-600' : ($weightChange < 0 ? 'text-emerald-700' : ($weightChange > 0 ? 'text-orange-700' : 'text-navy'));

    // Streak & latihan minggu ini
    $streak = (int) ($progress['streak'] ?? $profile?->streak_count ?? 0);
    $workoutsThisWeekRaw = $progress['workouts_this_week'] ?? null;
    $workoutsThisWeek = is_numeric($workoutsThisWeekRaw) ? (int) $workoutsThisWeekRaw : 0;
    $workoutDaysThisWeek = array_values(array_map('strtolower', (array) ($progress['workout_days_this_week'] ?? [])));
    $weekDayMap = [
        'mon' => 'Sen',
        'tue' => 'Sel',
        'wed' => 'Rab',
        'thu' => 'Kam',
        'fri' => 'Jum',
        'sat' => 'Sab',
        'sun' => 'Min',
    ];
    $todayKey = strtolower(\Carbon\Carbon::now()->format('D'));
    $plannedDaysCountRaw = $progress['planned_days_count'] ?? null;
    $plannedDaysCount = is_numeric($plannedDaysCountRaw) ? (int) $plannedDaysCountRaw : 0;
    $hasPlanContext = $activePlan !== null || $workoutsThisWeek > 0;
    $workoutStatValue = $hasPlanContext
        ? ($plannedDaysCount > 0 ? $workoutsThisWeek . ' / ' . $plannedDaysCount : (string) $workoutsThisWeek)
        : '—';
    $workoutStatTrend = ! $hasPlanContext
        ? 'Belum ada program aktif'
        : ($workoutsThisWeek > 0 ? 'Sesi selesai minggu ini' : 'Belum ada sesi minggu ini');

    // Data grafik
    $weightChartRaw = is_array($progress['weight_chart'] ?? null) ? $progress['weight_chart'] : [];
    $weightChartLabels = array_values(array_map('strval', (array) ($weightChartRaw['labels'] ?? [])));
    $weightChartData = array_values(array_map('floatval', (array) ($weightChartRaw['data'] ?? [])));
    $hasWeightChart = count($weightChartLabels) > 0 && count($weightChartData) > 0;

    $workoutChartRaw = is_array($progress['workout_chart'] ?? null) ? $progress['workout_chart'] : [];
    $workoutChartLabels = array_values(array_map('strval', (array) ($workoutChartRaw['labels'] ?? [])));
    $workoutChartData = array_values(array_map('intval', (array) ($workoutChartRaw['data'] ?? [])));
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

    $weightTrend = $currentWeight === null
        ? 'Catat berat badanmu'
        : ($hasWeightChart && $weightChange !== null
            ? $weightChangeText . ' sejak catatan pertama'
            : 'Belum ada riwayat perubahan');

    // Evaluasi / saran penyesuaian
    $evaluation = is_array($progress['evaluation'] ?? null) ? $progress['evaluation'] : [];
    $evalStatus = $evaluation['status'] ?? 'Data Belum Cukup';
    $evalTone = $evaluation['tone'] ?? 'warning';
    $evalMessage = $evaluation['message'] ?? 'Catat berat badan Anda minimal 2 kali dalam beberapa minggu untuk melihat analisis perkembangan dan evaluasi kepatuhan.';
    $evalPanelClass = match ($evalTone) {
        'success' => 'border-emerald-200 bg-emerald-50',
        'danger' => 'border-rose-200 bg-rose-50',
        default => 'border-amber-200 bg-amber-50',
    };
    $evalIconClass = match ($evalTone) {
        'success' => 'bg-emerald-100 text-emerald-700',
        'danger' => 'bg-rose-100 text-rose-700',
        default => 'bg-amber-100 text-amber-700',
    };
    $evalIconName = match ($evalTone) {
        'success' => 'check-circle',
        default => 'info',
    };
    $evalStatusClass = match ($evalTone) {
        'success' => 'bg-emerald-100 text-emerald-800',
        'danger' => 'bg-rose-100 text-rose-800',
        default => 'bg-amber-100 text-amber-800',
    };
    $isEvaluationInsufficient = $evalStatus === 'Data Belum Cukup';
    $evaluationDecision = $profile?->evaluation_decision;
    $evaluationDecidedAt = $profile?->evaluation_decided_at;

    $progressPercentRaw = $progress['progress_percent'] ?? 0;
    $progressPercent = $isEvaluationInsufficient
        ? 0
        : max(0, min(100, (int) round((float) $progressPercentRaw)));
    $hasGoalData = $currentWeight !== null && $targetWeight !== null;

    $goalLabels = [
        'lose_weight' => 'Menurunkan berat badan',
        'build_muscle' => 'Membangun massa otot',
        'stamina' => 'Meningkatkan stamina',
        'maintain' => 'Menjaga kebugaran',
    ];
    $goalLabel = $goalLabels[$profile?->goal_type ?? ''] ?? null;

    // Program hari ini
    $planItems = collect();
    if ($todayPlan) {
        $rawItems = $todayPlan->items ?? [];
        $planItems = $rawItems instanceof \Illuminate\Support\Collection ? $rawItems : collect($rawItems);
    }
    $estimatedMinutes = 0;
    $totalSets = 0;
    if ($planItems->isNotEmpty()) {
        $estimatedSeconds = 0;
        foreach ($planItems as $item) {
            $sets = max(1, (int) ($item->sets ?? 1));
            $reps = max(0, (int) ($item->reps ?? 0));
            $rest = max(0, (int) ($item->rest_seconds ?? 0));
            $unit = strtolower((string) ($item->unit ?? 'repetisi'));
            $workSeconds = $unit === 'detik' ? $reps : $reps * 3;
            $estimatedSeconds += $sets * ($workSeconds + $rest);
            $totalSets += $sets;
        }
        $estimatedMinutes = max(1, (int) ceil($estimatedSeconds / 60));
    }
    $planGoalLabels = [
        'lose_weight' => 'Turun BB',
        'build_muscle' => 'Bangun Otot',
        'stamina' => 'Stamina',
        'maintain' => 'Jaga Kebugaran',
    ];
    $planGoalLabel = $todayPlan && $todayPlan->goal_type
        ? ($planGoalLabels[$todayPlan->goal_type] ?? ucfirst(str_replace('_', ' ', (string) $todayPlan->goal_type)))
        : null;

    // Mode pengguna baru: belum punya program, riwayat latihan, maupun grafik berat badan
    $hasWorkoutHistory = $hasWorkoutChart || $workoutsThisWeek > 0 || $streak > 0 || count($workoutDaysThisWeek) > 0;
    $isNewUser = ! $todayPlan && ! $activePlan && ! $hasWorkoutHistory && ! $hasWeightChart
        && empty($profile?->evaluation_decision);

    $profileComplete = $profile !== null
        && ! empty($profile->gender)
        && ! empty($profile->birth_date)
        && (float) ($profile->height_cm ?? 0) > 0
        && (float) ($profile->current_weight_kg ?? 0) > 0
        && ! empty($profile->goal_type)
        && ! empty($profile->fitness_level)
        && ! empty($profile->activity_level);

    $hasPlanItemsForSession = $activePlan
        && method_exists($activePlan, 'items')
        && $activePlan->items
        && $activePlan->items->isNotEmpty();

    $setupSteps = [
        [
            'title' => 'Lengkapi profil',
            'text' => 'Isi data fisik, tujuan, alat, dan kondisi tubuhmu.',
            'done' => $profileComplete,
            'action' => 'Lengkapi Profil',
            'href' => url('/profile'),
        ],
        [
            'title' => 'Pilih program',
            'text' => 'Pilih program yang sesuai dengan tujuan dan alat yang kamu punya.',
            'done' => $activePlan !== null,
            'action' => 'Pilih Program',
            'href' => route('programs.index'),
        ],
        [
            'title' => 'Mulai latihan',
            'text' => 'Jalankan sesi pertama dari program yang sudah dipilih.',
            'done' => $hasWorkoutHistory,
            'action' => $hasPlanItemsForSession ? 'Mulai Latihan' : 'Lihat Program',
            'href' => $hasPlanItemsForSession ? route('programs.session', $activePlan) : route('programs.index'),
        ],
    ];
    $currentStepIndex = null;
    foreach ($setupSteps as $stepIndex => $setupStep) {
        if (! $setupStep['done']) {
            $currentStepIndex = $stepIndex;
            break;
        }
    }

    // Kutipan harian
    $quoteText = $quote->quote_text ?? null;
    $quoteAuthor = $quote->author ?? null;
    if (! $quoteText) {
        $quoteText = 'Setiap repetisi kecil hari ini adalah investasi kesehatan jangka panjangmu.';
        $quoteAuthor = $quoteAuthor ?: 'BugarKu';
    }
@endphp

<x-app-layout title="Dashboard">
    <div class="space-y-5">

        {{-- SAPAAN & TANGGAL --}}
        <section class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between" aria-label="Sapaan hari ini">
            <div class="min-w-0">
                <p class="inline-flex items-center gap-2 text-sm font-medium text-slate-600">
                    <x-icon name="calendar" class="w-4 h-4 text-primary-dark" />
                    <span data-dashboard-date>{{ $todayIndonesian }}</span>
                </p>
                <h1 class="mt-2 font-headline text-2xl sm:text-3xl font-bold text-navy leading-tight"
                    data-dashboard-greeting data-first-name="{{ $firstName }}">
                    {{ $greeting }}, {{ $firstName }}
                </h1>
                <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-2xl">
                    @if ($isNewUser)
                        Selesaikan tiga langkah di bawah untuk mulai latihan pertama.
                    @elseif ($todayPlan)
                        Program hari ini sudah tersedia di bawah.
                    @elseif ($activePlan)
                        Hari ini bukan jadwal program aktifmu.
                    @else
                        Belum ada program aktif. Buat program agar latihan harianmu terarah.
                    @endif
                </p>
            </div>
            @unless ($isNewUser)
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <x-button href="{{ route('exercises.index') }}" variant="outline" size="md">
                        <x-icon name="list" class="w-4 h-4" />
                        Semua Gerakan
                    </x-button>
                    <x-button href="{{ url('/progress?tab=berat') }}" variant="outline" size="md">
                        <x-icon name="plus" class="w-4 h-4" />
                        Catat Berat
                    </x-button>
                </div>
            @endunless
        </section>

        @if ($isNewUser)
            {{-- CHECKLIST PENGGUNA BARU --}}
            <section aria-label="Langkah awal" class="max-w-3xl">
                <div class="bg-white rounded-card border border-slate-200 p-5 sm:p-6">
                    <h2 class="font-headline text-xl font-bold text-navy">Langkah Awal</h2>
                    <p class="mt-1 text-sm text-slate-600">Selesaikan tiga langkah ini untuk mulai berlatih.</p>

                    <ol class="mt-5 space-y-3">
                        @foreach ($setupSteps as $stepIndex => $setupStep)
                            <li class="rounded-xl border {{ $stepIndex === $currentStepIndex ? 'border-primary/40 bg-primary/5' : 'border-slate-200 bg-white' }} p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="flex items-start gap-3 min-w-0">
                                    <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 border text-sm font-bold {{ $setupStep['done'] ? 'bg-primary/10 border-primary text-primary-dark' : 'border-slate-300 text-slate-600' }}"
                                        aria-hidden="true">
                                        @if ($setupStep['done'])
                                            <x-icon name="check" class="w-4 h-4" />
                                        @else
                                            {{ $stepIndex + 1 }}
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-base font-semibold text-navy">
                                            {{ $setupStep['title'] }}
                                            @if ($setupStep['done'])
                                                <span class="text-sm font-normal text-slate-500">· Selesai</span>
                                            @endif
                                        </p>
                                        <p class="mt-0.5 text-sm text-slate-600">{{ $setupStep['text'] }}</p>
                                    </div>
                                </div>
                                @if (! $setupStep['done'] && $stepIndex === $currentStepIndex)
                                    <x-button href="{{ $setupStep['href'] }}" variant="primary" size="md" class="w-full sm:w-auto shrink-0">
                                        {{ $setupStep['action'] }}
                                    </x-button>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        @else
            {{-- 1. PROGRAM HARI INI --}}
            <section id="program-hari-ini" aria-label="Program Hari Ini">
                <div class="bg-white rounded-card border border-slate-200 p-5 sm:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="font-headline text-xl sm:text-2xl font-bold text-navy">Program Hari Ini</h2>
                            <p class="mt-1 text-sm text-slate-600">
                                @if ($todayPlan)
                                    Lanjutkan Latihan
                                @elseif ($activePlan)
                                    Tidak ada jadwal latihan hari ini
                                @else
                                    Belum ada program aktif
                                @endif
                            </p>
                        </div>
                    </div>

                    @if ($todayPlan)
                        <div class="mt-4 flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                            <div class="min-w-0">
                                <h3 class="font-headline text-lg sm:text-xl font-bold text-navy leading-snug">{{ $todayPlan->name }}</h3>
                                @if ($todayPlan->notes)
                                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">{{ $todayPlan->notes }}</p>
                                @endif
                                <p class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-600">
                                    @if ($planGoalLabel)
                                        <span>{{ $planGoalLabel }}</span>
                                    @endif
                                    <span>{{ $planItems->count() }} gerakan</span>
                                    @if ($planItems->isNotEmpty())
                                        <span>&plusmn; {{ $estimatedMinutes }} menit</span>
                                        <span>{{ $totalSets }} set</span>
                                    @endif
                                </p>
                            </div>
                            <div class="flex flex-col sm:flex-row gap-2 shrink-0">
                                @if ($planItems->isNotEmpty())
                                    <x-button href="{{ route('programs.session', $todayPlan) }}" variant="primary" size="md">
                                        <x-icon name="play" class="w-4 h-4" />
                                        Mulai Latihan
                                    </x-button>
                                    <x-button href="{{ route('programs.show', $todayPlan) }}" variant="outline" size="md">
                                        <x-icon name="list" class="w-4 h-4" />
                                        Lihat Program
                                    </x-button>
                                @else
                                    <x-button href="{{ route('programs.edit', $todayPlan) }}" variant="primary" size="md">
                                        <x-icon name="pencil" class="w-4 h-4" />
                                        Edit Program
                                    </x-button>
                                @endif
                            </div>
                        </div>

                        @if ($planItems->isNotEmpty())
                            <ul class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-3" aria-label="Daftar gerakan hari ini">
                                @foreach ($planItems as $item)
                                    @php
                                        $exercise = $item->exercise ?? null;
                                        $exerciseName = $exercise?->name ?? 'Latihan Kustom';
                                        $detailUrl = $exercise ? route('exercises.show', $exercise) : null;
                                    @endphp
                                    <li class="rounded-xl border border-slate-200 bg-slate-50 p-3 flex items-start gap-3">
                                        <div class="w-20 h-20 shrink-0 rounded-lg overflow-hidden border border-slate-200 bg-white">
                                            @if ($exercise?->image_url)
                                                <img src="{{ $exercise->image_url }}" alt="Gambar gerakan {{ $exerciseName }}"
                                                    loading="lazy" decoding="async" class="w-full h-full object-cover object-center">
                                            @else
                                                <div class="w-full h-full flex items-center justify-center text-slate-500" aria-hidden="true">
                                                    <x-icon name="dumbbell" class="w-6 h-6" />
                                                </div>
                                            @endif
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-base font-semibold text-navy leading-snug">
                                                @if ($detailUrl)
                                                    <a href="{{ $detailUrl }}" class="hover:text-primary-dark hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 rounded">{{ $exerciseName }}</a>
                                                @else
                                                    {{ $exerciseName }}
                                                @endif
                                            </p>
                                            <p class="mt-0.5 text-sm text-slate-600">
                                                {{ $exercise?->primary_muscle ?? 'Latihan umum' }}@if (! empty($item->rest_seconds)) &middot; Istirahat {{ (int) $item->rest_seconds }} detik @endif
                                            </p>
                                            <p class="mt-1 text-sm font-semibold text-primary-dark">
                                                {{ (int) ($item->sets ?? 1) }} set &times; {{ (int) ($item->reps ?? 0) }} {{ $item->unit ?? 'repetisi' }}
                                            </p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                            <p class="mt-3 text-sm text-slate-600 leading-relaxed">
                                Timer istirahat tersedia saat kamu memulai sesi latihan.
                            </p>
                        @else
                            <p class="mt-4 text-sm text-slate-600 leading-relaxed">
                                Program ini belum punya gerakan. Tambahkan minimal satu gerakan agar bisa mulai latihan hari ini.
                            </p>
                        @endif
                    @elseif ($activePlan)
                        <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:p-5">
                            <h3 class="font-headline text-lg font-bold text-navy">Hari istirahat untuk latihan terstruktur</h3>
                            <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                                Hari ini bukan jadwal <span class="font-semibold text-navy">{{ $activePlan->name }}</span>.
                                Kamu tetap bisa jalan santai atau peregangan ringan agar tubuh tetap segar.
                            </p>
                            <div class="mt-4 flex flex-col sm:flex-row gap-2">
                                <x-button href="{{ route('programs.show', $activePlan) }}" variant="outline" size="md" class="w-full sm:w-auto">
                                    <x-icon name="dumbbell" class="w-4 h-4" />
                                    Lihat Program
                                </x-button>
                                <x-button href="{{ route('programs.index') }}" variant="outline" size="md" class="w-full sm:w-auto">
                                    Semua Program
                                </x-button>
                            </div>
                        </div>
                    @else
                        <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:p-5">
                            <h3 class="font-headline text-lg font-bold text-navy">Belum ada program latihan</h3>
                            <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                                Buat program pertamamu agar latihan harianmu terarah dan mudah dilanjutkan.
                            </p>
                            <div class="mt-4 flex flex-col sm:flex-row gap-2">
                                <x-button href="{{ route('programs.create') }}" variant="primary" size="md" class="w-full sm:w-auto">
                                    <x-icon name="plus" class="w-4 h-4" />
                                    Buat Program
                                </x-button>
                                <x-button href="{{ route('programs.index') }}" variant="outline" size="md" class="w-full sm:w-auto">
                                    Lihat Program
                                </x-button>
                            </div>
                        </div>
                    @endif

                    {{-- JADWAL MINGGU INI --}}
                    <div class="mt-5 pt-4 border-t border-slate-200">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-navy">Minggu ini</p>
                            <p class="text-sm text-slate-600">{{ $workoutsThisWeek }} sesi selesai</p>
                        </div>
                        <ol class="mt-3 grid grid-cols-7 gap-1.5" aria-label="Hari latihan minggu ini">
                            @foreach ($weekDayMap as $dayKey => $dayLabel)
                                @php
                                    $dayDone = in_array($dayKey, $workoutDaysThisWeek, true);
                                    $dayIsToday = $dayKey === $todayKey;
                                @endphp
                                <li class="flex flex-col items-center gap-1">
                                    <span class="text-sm {{ $dayIsToday ? 'font-bold text-navy' : 'text-slate-600' }}">{{ $dayLabel }}</span>
                                    <span @class([
                                            'w-9 h-9 sm:w-10 sm:h-10 rounded-full flex items-center justify-center border text-sm font-semibold',
                                            'bg-primary/10 border-primary text-primary-dark' => $dayDone,
                                            'bg-slate-50 border-slate-200 text-slate-500' => ! $dayDone && ! $dayIsToday,
                                            'bg-white border-navy text-navy' => ! $dayDone && $dayIsToday,
                                        ])
                                        aria-label="{{ $dayLabel }} {{ $dayDone ? 'sudah latihan' : 'belum latihan' }}{{ $dayIsToday ? ', hari ini' : '' }}">
                                        @if ($dayDone)
                                            <x-icon name="check" class="w-4 h-4" />
                                        @else
                                            <span aria-hidden="true">&middot;</span>
                                        @endif
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>
            </section>

            {{-- 2. PROGRES --}}
            <section id="progres" aria-label="Progres" class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-headline text-xl sm:text-2xl font-bold text-navy">Progres</h2>
                    <a href="{{ url('/progress') }}"
                        class="inline-flex items-center gap-1 min-h-11 px-2 text-sm font-semibold text-primary-dark hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 rounded">
                        Lihat semua
                        <x-icon name="arrow-right" class="w-4 h-4" />
                    </a>
                </div>

                {{-- Ringkasan statistik --}}
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div class="bg-white rounded-card border border-slate-200 p-4 sm:p-5 flex flex-col">
                        <p class="text-sm font-medium text-slate-600">BMI</p>
                        <p class="mt-1 font-headline text-xl sm:text-2xl font-bold text-navy">{{ $bmiValue ?? '—' }}</p>
                        <div class="mt-2">
                            @if ($bmiCategory)
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-sm font-semibold {{ $bmiBadgeClass }}">{{ $bmiCategory }}</span>
                            @else
                                <p class="text-sm text-slate-600">Belum dihitung</p>
                            @endif
                        </div>
                    </div>

                    <div class="bg-white rounded-card border border-slate-200 p-4 sm:p-5 flex flex-col">
                        <p class="text-sm font-medium text-slate-600">Berat Saat Ini</p>
                        <p class="mt-1 font-headline text-xl sm:text-2xl font-bold text-navy whitespace-nowrap">{{ $currentWeight !== null ? $formatKg($currentWeight) : '—' }}</p>
                        <p class="mt-2 text-sm leading-snug {{ $weightChange !== null && $weightChange < 0 ? 'text-emerald-700' : 'text-slate-600' }}">{{ $weightTrend }}</p>
                    </div>

                    <div class="bg-white rounded-card border border-slate-200 p-4 sm:p-5 flex flex-col">
                        <p class="text-sm font-medium text-slate-600">Streak</p>
                        <p class="mt-1 font-headline text-xl sm:text-2xl font-bold text-navy whitespace-nowrap">{{ $streak }} hari</p>
                        <p class="mt-2 text-sm leading-snug text-slate-600">{{ $streak > 0 ? 'Berturut-turut' : 'Belum ada streak' }}</p>
                    </div>

                    <div class="bg-white rounded-card border border-slate-200 p-4 sm:p-5 flex flex-col">
                        <p class="text-sm font-medium text-slate-600">Latihan/Minggu</p>
                        <p class="mt-1 font-headline text-xl sm:text-2xl font-bold text-navy whitespace-nowrap">{{ $workoutStatValue }}</p>
                        <p class="mt-2 text-sm leading-snug text-slate-600">{{ $workoutStatTrend }}</p>
                    </div>
                </div>

                {{-- Grafik berat badan + progres tujuan --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-stretch">
                    <div class="lg:col-span-8 bg-white rounded-card border border-slate-200 p-5 sm:p-6 flex flex-col">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="font-headline text-lg font-bold text-navy">Tren Berat Badan</h3>
                                <p class="mt-0.5 text-sm text-slate-600">8 catatan terakhir</p>
                            </div>
                            <a href="{{ url('/progress?tab=berat') }}"
                                class="inline-flex items-center min-h-11 px-2 text-sm font-semibold text-primary-dark hover:underline shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 rounded">
                                Kelola
                            </a>
                        </div>

                        @if ($hasWeightChart)
                            <div class="relative h-60 sm:h-64 lg:h-72 mt-3">
                                <canvas id="progress-weight-chart" role="img"
                                    aria-label="Grafik garis tren berat badan dari 8 catatan terakhir"></canvas>
                            </div>
                            <p class="mt-3 text-sm text-slate-600 leading-relaxed">
                                Garis putus-putus oranye menunjukkan target berat badan{{ $targetWeight !== null ? ' (' . $formatKg($targetWeight) . ')' : '' }}.
                                Hanya 8 catatan terakhir yang ditampilkan di grafik.
                            </p>
                        @else
                            <div class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-center">
                                <p class="text-sm text-slate-600">Belum ada data berat badan. Catat berat badan pertamamu untuk melihat tren.</p>
                                <x-button href="{{ url('/progress?tab=berat') }}" variant="outline" size="md" class="mt-3">
                                    <x-icon name="plus" class="w-4 h-4" />
                                    Catat Berat Badan
                                </x-button>
                            </div>
                        @endif
                    </div>

                    <div class="lg:col-span-4 bg-white rounded-card border border-slate-200 p-5 sm:p-6 flex flex-col">
                        <h3 class="font-headline text-lg font-bold text-navy">Progres Tujuan</h3>
                        <p class="mt-0.5 text-sm text-slate-600">{{ $goalLabel ?? 'Target berat badan' }}</p>

                        @if ($hasGoalData)
                            <div class="mt-4 flex flex-col items-center gap-4">
                                <x-progress-ring :value="$progressPercent" :size="132" tone="primary"
                                    :sublabel="'Progres menuju target ' . $progressPercent . ' persen'">
                                    <span class="block font-headline font-extrabold text-navy text-2xl">{{ $progressPercent }}%</span>
                                    <span class="block text-sm text-slate-600 mt-0.5">Menuju target</span>
                                </x-progress-ring>

                                <div class="w-full grid grid-cols-2 gap-2.5">
                                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                                        <p class="text-sm text-slate-600">Berat Saat Ini</p>
                                        <p class="mt-0.5 font-headline font-bold text-navy text-sm">{{ $formatKg($currentWeight) }}</p>
                                    </div>
                                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                                        <p class="text-sm text-slate-600">Target Berat</p>
                                        <p class="mt-0.5 font-headline font-bold text-navy text-sm">{{ $formatKg($targetWeight) }}</p>
                                    </div>
                                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                                        <p class="text-sm text-slate-600">Berat Awal</p>
                                        <p class="mt-0.5 font-headline font-bold text-navy text-sm">{{ $formatKg($initialWeight) }}</p>
                                    </div>
                                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                                        <p class="text-sm text-slate-600">Perubahan</p>
                                        <p class="mt-0.5 font-headline font-bold text-sm {{ $weightChangeTone }}">{{ $weightChangeText }}</p>
                                    </div>
                                </div>

                                <a href="{{ url('/progress?tab=evaluasi') }}"
                                    class="inline-flex items-center justify-center gap-1.5 min-h-11 px-2 text-sm font-semibold text-primary-dark hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 rounded">
                                    Lihat evaluasi lengkap
                                    <x-icon name="arrow-right" class="w-4 h-4" />
                                </a>
                            </div>
                        @else
                            <div class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-center">
                                <p class="text-sm text-slate-600">Target belum diatur. Lengkapi profil dan target berat badanmu agar progres bisa dipantau.</p>
                                <x-button href="{{ url('/profile?tab=tujuan') }}" variant="outline" size="md" class="mt-3">
                                    <x-icon name="target" class="w-4 h-4" />
                                    Atur Target
                                </x-button>
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- 3. KONTEN LAIN --}}
            {{-- Pengingat jadwal hari ini --}}
            @if (! empty($todayReminders))
                <section aria-label="Pengingat jadwal hari ini" class="space-y-3">
                    @foreach ($todayReminders as $reminderItem)
                        @php
                            $reminderPlan = $reminderItem['plan'] ?? null;
                            $reminderTime = $reminderItem['time'] ?? '17:00';
                            $reminderDue = (bool) ($reminderItem['due'] ?? false);
                        @endphp
                        @if ($reminderPlan)
                            <div class="bg-white rounded-card border {{ $reminderDue ? 'border-amber-300' : 'border-slate-200' }} p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-start gap-3 min-w-0">
                                    <span class="w-10 h-10 rounded-lg {{ $reminderDue ? 'bg-amber-100 text-amber-800' : 'bg-primary/10 text-primary-dark' }} flex items-center justify-center shrink-0">
                                        <x-icon name="bell" class="w-5 h-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-headline font-bold text-navy text-base leading-snug">
                                            {{ $reminderDue ? 'Waktunya latihan!' : 'Pengingat jadwal hari ini' }}
                                        </p>
                                        <p class="mt-0.5 text-sm text-slate-600 leading-relaxed">
                                            <span class="font-semibold text-navy">{{ $reminderPlan->name }}</span>
                                            &middot; pukul {{ $reminderTime }}
                                            &mdash; {{ $reminderDue ? 'jadwal latihanmu sudah masuk waktunya.' : 'siapkan diri menjelang jadwal latihanmu.' }}
                                        </p>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <x-button href="{{ route('programs.show', $reminderPlan) }}" variant="outline" size="md">
                                        <x-icon name="dumbbell" class="w-4 h-4" />
                                        Lihat Program
                                    </x-button>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </section>
            @endif

            {{-- Saran penyesuaian + konsistensi latihan --}}
            <section class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-start">
                <div class="lg:col-span-5 bg-white rounded-card border border-slate-200 p-5 sm:p-6">
                    <h2 class="font-headline text-lg font-bold text-navy">Saran Penyesuaian</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ $goalLabel ? 'Untuk tujuan: ' . $goalLabel : 'Berdasarkan catatan progresmu' }}</p>

                    <div class="mt-4">
                        @if ($evaluationDecision === 'dismiss')
                            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-center">
                                <p class="text-sm text-slate-600 leading-relaxed">Saran ini diabaikan dan disimpan ke profilmu.</p>
                                @if ($evaluationDecidedAt)
                                    <p class="mt-1 text-sm text-slate-600">Disimpan {{ $evaluationDecidedAt->format('d/m/Y H:i') }}.</p>
                                @endif
                                @if ($profile)
                                    <form method="POST" action="{{ route('progress.evaluation') }}" class="mt-3"
                                        x-data="{ loading: false }" x-on:submit="loading = true">
                                        @csrf
                                        <input type="hidden" name="action" value="clear">
                                        <x-submit-button variant="outline" size="md" loading-text="Memuat...">
                                            <x-icon name="rotate-ccw" class="w-4 h-4" />
                                            Tampilkan Lagi
                                        </x-submit-button>
                                    </form>
                                @endif
                            </div>
                        @else
                            <div>
                                <div class="rounded-xl border p-4 {{ $evalPanelClass }}">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 {{ $evalIconClass }}">
                                            <x-icon :name="$evalIconName" class="w-4 h-4" />
                                        </span>
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-sm font-semibold {{ $evalStatusClass }}">{{ $evalStatus }}</span>
                                    </div>
                                    <p class="mt-3 text-sm text-slate-700 leading-relaxed">{{ $evalMessage }}</p>
                                </div>

                                @if ($evaluationDecision === 'apply')
                                    <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900 leading-relaxed"
                                        role="status">
                                        <div class="flex items-start gap-2">
                                            <x-icon name="check-circle" class="w-4 h-4 mt-0.5 shrink-0 text-emerald-700" />
                                            <div>
                                                <p class="font-bold">Saran diterapkan untuk sesi ini.</p>
                                                <p class="mt-0.5">Jalankan langkah kecilnya secara konsisten, lalu pantau hasilnya di halaman Progres.</p>
                                                @if ($evaluationDecidedAt)
                                                    <p class="mt-1 text-sm text-emerald-800">Disimpan {{ $evaluationDecidedAt->format('d/m/Y H:i') }}.</p>
                                                @endif
                                                <a href="{{ url('/progress?tab=evaluasi') }}"
                                                    class="mt-1.5 inline-flex items-center gap-1 min-h-11 font-bold text-primary-dark hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 rounded">
                                                    Lihat evaluasi lengkap
                                                    <x-icon name="arrow-right" class="w-4 h-4" />
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    @if ($profile)
                                        <form method="POST" action="{{ route('progress.evaluation') }}" class="mt-3"
                                            x-data="{ loading: false }" x-on:submit="loading = true">
                                            @csrf
                                            <input type="hidden" name="action" value="clear">
                                            <x-submit-button variant="outline" size="md" loading-text="Memuat...">
                                                <x-icon name="rotate-ccw" class="w-4 h-4" />
                                                Ubah Keputusan
                                            </x-submit-button>
                                        </form>
                                    @endif
                                @elseif ($profile)
                                    <div class="mt-4 flex flex-col sm:flex-row gap-2">
                                        <form method="POST" action="{{ route('progress.evaluation') }}" class="flex-1"
                                            x-data="{ loading: false }" x-on:submit="loading = true">
                                            @csrf
                                            <input type="hidden" name="action" value="apply">
                                            <x-submit-button variant="outline" size="md" class="w-full" loading-text="Menyimpan...">
                                                <x-icon name="check" class="w-4 h-4" />
                                                Terapkan
                                            </x-submit-button>
                                        </form>
                                        <form method="POST" action="{{ route('progress.evaluation') }}" class="flex-1"
                                            x-data="{ loading: false }" x-on:submit="loading = true">
                                            @csrf
                                            <input type="hidden" name="action" value="dismiss">
                                            <x-submit-button variant="outline" size="md" class="w-full" loading-text="Menyimpan...">
                                                <x-icon name="x" class="w-4 h-4" />
                                                Abaikan
                                            </x-submit-button>
                                        </form>
                                    </div>
                                @endif

                                @if ($isEvaluationInsufficient)
                                    <p class="mt-3 text-sm text-slate-600 leading-relaxed">
                                        Butuh catatan berat badan minimal 2 kali agar evaluasi lebih akurat.
                                        <a href="{{ url('/progress?tab=berat') }}"
                                            class="inline-flex items-center gap-1 min-h-11 font-semibold text-primary-dark hover:underline">
                                            Catat sekarang
                                            <x-icon name="arrow-right" class="w-4 h-4" />
                                        </a>
                                    </p>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-7 bg-white rounded-card border border-slate-200 p-5 sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="font-headline text-lg font-bold text-navy">Konsistensi Latihan</h2>
                            <p class="mt-0.5 text-sm text-slate-600">Jumlah sesi selesai per minggu selama 8 minggu terakhir</p>
                        </div>
                        <a href="{{ url('/workout-logs') }}"
                            class="inline-flex items-center min-h-11 px-2 text-sm font-semibold text-primary-dark hover:underline shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 rounded">
                            Riwayat
                        </a>
                    </div>

                    @if ($hasWorkoutChart)
                        <div class="relative h-60 sm:h-64 mt-3">
                            <canvas id="progress-workout-chart" role="img"
                                aria-label="Grafik batang jumlah sesi latihan selesai per minggu selama 8 minggu terakhir"></canvas>
                        </div>
                        <p class="mt-3 text-sm text-slate-600 leading-relaxed">
                            Minggu ini: <span class="font-semibold text-navy">{{ $workoutsThisWeek }} sesi selesai</span>.
                            Jaga ritme 2&ndash;3 sesi ringan per minggu agar tubuh tetap nyaman.
                        </p>
                    @else
                        <div class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-center">
                            <p class="text-sm text-slate-600">Belum ada riwayat latihan. Selesaikan sesi pertamamu agar grafik konsistensi mulai terisi.</p>
                            <div class="mt-3 flex flex-col sm:flex-row justify-center gap-2">
                                <x-button href="{{ route('programs.index') }}" variant="outline" size="md">
                                    <x-icon name="dumbbell" class="w-4 h-4" />
                                    Lihat Program
                                </x-button>
                                <x-button href="{{ url('/workout-logs') }}" variant="outline" size="md">
                                    Riwayat Latihan
                                </x-button>
                            </div>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- KUTIPAN HARIAN --}}
        <section aria-label="Kutipan hari ini">
            <div class="rounded-card bg-navy text-white p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="min-w-0">
                    <p class="flex items-center gap-2 text-sm font-semibold text-emerald-200">
                        <x-icon name="quote" class="w-4 h-4" />
                        Kutipan Hari Ini
                    </p>
                    <blockquote class="mt-2 font-headline text-base sm:text-lg font-semibold leading-relaxed text-white">
                        &ldquo;{{ $quoteText }}&rdquo;
                    </blockquote>
                    <p class="mt-2 text-sm text-slate-300">&mdash; {{ $quoteAuthor }}</p>
                </div>
                <a href="{{ url('/progress') }}"
                    class="inline-flex items-center justify-center gap-1.5 min-h-11 px-4 rounded-button border border-white/40 text-white text-sm font-semibold hover:bg-white/10 transition shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/80">
                    Lihat Progres
                    <x-icon name="arrow-right" class="w-4 h-4" />
                </a>
            </div>
        </section>
    </div>

    <script type="application/json" id="progress-charts-config">{!! json_encode($chartConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    <script>
        (function () {
            var now = new Date();
            var hour = now.getHours();
            var greeting = hour < 11 ? 'Selamat pagi' : hour < 15 ? 'Selamat siang' : hour < 18 ? 'Selamat sore' : 'Selamat malam';

            var greetingEl = document.querySelector('[data-dashboard-greeting]');
            if (greetingEl) {
                greetingEl.textContent = greeting + ', ' + (greetingEl.dataset.firstName || '');
            }

            var dateEl = document.querySelector('[data-dashboard-date]');
            if (dateEl && typeof Intl !== 'undefined') {
                try {
                    dateEl.textContent = new Intl.DateTimeFormat('id-ID', {
                        weekday: 'long',
                        day: 'numeric',
                        month: 'long',
                        year: 'numeric'
                    }).format(now);
                } catch (error) {}
            }
        })();
    </script>
</x-app-layout>
