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
    $bmiStatTone = match ($bmiCategory) {
        'Kurus' => 'primary',
        'Normal' => 'success',
        'Gemuk' => 'warning',
        'Obesitas' => 'danger',
        default => 'navy',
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
    $weightChangeTone = $weightChange === null ? 'text-muted' : ($weightChange < 0 ? 'text-success' : ($weightChange > 0 ? 'text-accent' : 'text-navy'));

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
    $evalBadgeTone = ['success' => 'green', 'danger' => 'red', 'warning' => 'yellow'][$evalTone] ?? 'gray';
    $evalPanelClass = match ($evalTone) {
        'success' => 'border-emerald-200 bg-emerald-50/70',
        'danger' => 'border-rose-200 bg-rose-50/70',
        default => 'border-amber-200 bg-amber-50/70',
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
        <section class="relative overflow-hidden bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6"
            aria-label="Sapaan hari ini">
            <div class="absolute -right-12 -top-14 w-48 h-48 rounded-full bg-primary/10 blur-2xl pointer-events-none"
                aria-hidden="true"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="min-w-0">
                    <p class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-primary/10 text-primary-dark text-xs font-bold">
                        <x-icon name="calendar" class="w-3.5 h-3.5" />
                        {{ $todayIndonesian }}
                    </p>
                    <h1 class="mt-3 font-headline text-2xl sm:text-3xl font-extrabold text-navy tracking-tight leading-tight">
                        {{ $greeting }}, {{ $firstName }}!
                    </h1>
                    <p class="mt-1.5 text-sm text-muted leading-relaxed max-w-xl">
                        @if ($todayPlan)
                            Saatnya bergerak! Program hari ini sudah menunggumu — mulai dari gerakan ringan yang nyaman untuk sendi.
                        @elseif ($streak > 0)
                            Terus jaga konsistensi! Catat progres dan pilih latihan yang sesuai ritmemu hari ini.
                        @else
                            Mulai langkah pertamamu hari ini. Tidak perlu terburu-buru — yang penting konsisten.
                        @endif
                    </p>
                </div>
                <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 shrink-0">
                    <span class="self-start sm:self-auto inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">
                        <x-icon name="flame" class="w-4 h-4" />
                        Streak {{ $streak }} hari
                    </span>
                    <x-button href="{{ route('exercises.index') }}" variant="outline" size="md" class="w-full sm:w-auto">
                        <x-icon name="list" class="w-4 h-4" />
                        Semua Gerakan
                    </x-button>
                    <x-button href="{{ url('/progress?tab=berat') }}" variant="outline" size="md" class="w-full sm:w-auto">
                        <x-icon name="plus" class="w-4 h-4" />
                        Catat Berat
                    </x-button>
                </div>
            </div>
        </section>

        {{-- KARTU LANJUTKAN LATIHAN (satu aksi utama di dashboard) --}}
        <section aria-label="Lanjutkan latihan"
            class="relative overflow-hidden rounded-card border border-emerald-900/10 bg-gradient-to-br from-emerald-700 via-emerald-800 to-teal-900 text-white shadow-card p-5 sm:p-6">
            <div class="absolute -right-16 -top-20 w-64 h-64 rounded-full bg-white/10 blur-2xl pointer-events-none" aria-hidden="true"></div>
            <div class="absolute -left-10 -bottom-16 w-48 h-48 rounded-full bg-primary/30 blur-2xl pointer-events-none" aria-hidden="true"></div>

            <div class="relative grid grid-cols-1 lg:grid-cols-12 gap-5 lg:items-center">
                <div class="lg:col-span-7 min-w-0">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-emerald-100">
                        <x-icon name="play" class="w-3.5 h-3.5" />
                        Lanjutkan Latihan
                    </span>

                    @if ($todayPlan)
                        <h2 class="mt-2 font-headline text-xl sm:text-2xl font-extrabold leading-tight">
                            {{ $todayPlan->name }}
                        </h2>
                        <p class="mt-1.5 text-sm text-emerald-50/90 leading-relaxed">
                            @if ($planItems->isNotEmpty())
                                Program hari ini siap dijalankan. {{ $planItems->count() }} gerakan &middot; &plusmn; {{ $estimatedMinutes }} menit &middot; {{ $totalSets }} set.
                            @else
                                Program hari ini belum punya gerakan. Tambahkan dulu agar bisa mulai latihan.
                            @endif
                        </p>
                        <div class="mt-4 flex flex-col sm:flex-row gap-2">
                            @if ($planItems->isNotEmpty())
                                <x-button href="{{ route('programs.session', $todayPlan) }}" variant="white" size="lg" class="w-full sm:w-auto">
                                    <x-icon name="play" class="w-5 h-5" />
                                    Mulai Latihan
                                </x-button>
                                <a href="{{ route('programs.show', $todayPlan) }}"
                                    class="inline-flex items-center justify-center gap-2 min-h-12 px-6 rounded-button border border-white/30 bg-white/10 text-white font-headline font-semibold text-base sm:text-sm hover:bg-white/20 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70 focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-800">
                                    <x-icon name="list" class="w-4 h-4" />
                                    Lihat Program
                                </a>
                            @else
                                <x-button href="{{ route('programs.edit', $todayPlan) }}" variant="white" size="lg" class="w-full sm:w-auto">
                                    <x-icon name="pencil" class="w-4 h-4" />
                                    Edit Program
                                </x-button>
                            @endif
                        </div>
                    @elseif ($activePlan)
                        <h2 class="mt-2 font-headline text-xl sm:text-2xl font-extrabold leading-tight">
                            Hari istirahat untuk latihan terstruktur
                        </h2>
                        <p class="mt-1.5 text-sm text-emerald-50/90 leading-relaxed">
                            Hari ini bukan jadwal <span class="font-semibold text-white">{{ $activePlan->name }}</span>.
                            Kamu tetap bisa jalan santai atau peregangan ringan agar tubuh tetap segar.
                        </p>
                        <div class="mt-4 flex flex-col sm:flex-row gap-2">
                            <x-button href="{{ route('programs.show', $activePlan) }}" variant="white" size="lg" class="w-full sm:w-auto">
                                <x-icon name="dumbbell" class="w-4 h-4" />
                                Lihat Program
                            </x-button>
                            <a href="{{ route('programs.index') }}"
                                class="inline-flex items-center justify-center gap-2 min-h-12 px-6 rounded-button border border-white/30 bg-white/10 text-white font-headline font-semibold text-base sm:text-sm hover:bg-white/20 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70 focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-800">
                                Semua Program
                            </a>
                        </div>
                    @else
                        <h2 class="mt-2 font-headline text-xl sm:text-2xl font-extrabold leading-tight">
                            Belum ada program latihan
                        </h2>
                        <p class="mt-1.5 text-sm text-emerald-50/90 leading-relaxed">
                            Buat program pertamamu agar latihan harianmu terarah dan mudah dilanjutkan.
                        </p>
                        <div class="mt-4 flex flex-col sm:flex-row gap-2">
                            <x-button href="{{ route('programs.create') }}" variant="white" size="lg" class="w-full sm:w-auto">
                                <x-icon name="plus" class="w-4 h-4" />
                                Buat Program
                            </x-button>
                            <a href="{{ route('programs.index') }}"
                                class="inline-flex items-center justify-center gap-2 min-h-12 px-6 rounded-button border border-white/30 bg-white/10 text-white font-headline font-semibold text-base sm:text-sm hover:bg-white/20 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70 focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-800">
                                Lihat Program
                            </a>
                        </div>
                    @endif
                </div>

                <div class="lg:col-span-5">
                    <div class="rounded-2xl bg-white/10 border border-white/15 p-3.5 sm:p-4">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-100">Minggu ini</p>
                            <p class="text-[11px] text-emerald-50/90">{{ $workoutsThisWeek }} sesi selesai</p>
                        </div>
                        <ol class="mt-3 grid grid-cols-7 gap-1.5" aria-label="Hari latihan minggu ini">
                            @foreach ($weekDayMap as $dayKey => $dayLabel)
                                @php
                                    $dayDone = in_array($dayKey, $workoutDaysThisWeek, true);
                                    $dayIsToday = $dayKey === $todayKey;
                                @endphp
                                <li class="flex flex-col items-center gap-1">
                                    <span class="text-[10px] font-semibold {{ $dayIsToday ? 'text-white' : 'text-emerald-100/80' }}">{{ $dayLabel }}</span>
                                    <span @class([
                                            'w-8 h-8 rounded-full flex items-center justify-center border text-[11px] font-bold',
                                            'bg-white text-emerald-800 border-white' => $dayDone,
                                            'bg-white/5 text-emerald-100/70 border-white/25' => ! $dayDone && ! $dayIsToday,
                                            'bg-white/10 text-white border-white ring-2 ring-white/30' => ! $dayDone && $dayIsToday,
                                        ])
                                        aria-label="{{ $dayLabel }} {{ $dayDone ? 'sudah latihan' : 'belum latihan' }}{{ $dayIsToday ? ', hari ini' : '' }}">
                                        @if ($dayDone)
                                            <x-icon name="check" class="w-3.5 h-3.5" />
                                        @else
                                            <span aria-hidden="true">&middot;</span>
                                        @endif
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                        <p class="mt-2.5 text-[11px] text-emerald-50/80 leading-relaxed">
                            @if (count($workoutDaysThisWeek) > 0)
                                Mantap! Kamu sudah meluangkan waktu untuk bergerak minggu ini.
                            @else
                                Belum ada sesi tercatat minggu ini. Mulai dari yang ringan saja.
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- PENGINGAT JADWAL HARI INI (in-app) --}}
        @if (! empty($todayReminders))
            <section aria-label="Pengingat jadwal hari ini" class="space-y-2">
                @foreach ($todayReminders as $reminderItem)
                    @php
                        $reminderPlan = $reminderItem['plan'] ?? null;
                        $reminderTime = $reminderItem['time'] ?? '17:00';
                        $reminderDue = (bool) ($reminderItem['due'] ?? false);
                    @endphp
                    @if ($reminderPlan)
                        <div class="rounded-card border {{ $reminderDue ? 'border-amber-300 bg-amber-50' : 'border-primary/20 bg-primary/5' }} p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <span class="w-10 h-10 rounded-xl {{ $reminderDue ? 'bg-amber-100 text-amber-800' : 'bg-primary/10 text-primary-dark' }} flex items-center justify-center shrink-0">
                                    <x-icon name="bell" class="w-5 h-5" />
                                </span>
                                <div class="min-w-0">
                                    <p class="font-headline font-bold text-navy text-sm sm:text-base leading-snug">
                                        {{ $reminderDue ? 'Waktunya latihan!' : 'Pengingat jadwal hari ini' }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-slate-600 leading-relaxed">
                                        <span class="font-semibold text-navy">{{ $reminderPlan->name }}</span>
                                        &middot; pukul {{ $reminderTime }}
                                        {{ $reminderDue ? '— jadwal latihanmu sudah masuk waktunya.' : '— siapkan diri menjelang jadwal latihanmu.' }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <x-button href="{{ route('programs.show', $reminderPlan) }}" variant="outline" size="sm">
                                    <x-icon name="dumbbell" class="w-4 h-4" />
                                    Lihat Program
                                </x-button>
                                @if (method_exists($reminderPlan, 'items') && $reminderPlan->items && $reminderPlan->items->isNotEmpty())
                                    <x-button href="{{ route('programs.session', $reminderPlan) }}" variant="primary" size="sm">
                                        <x-icon name="play" class="w-4 h-4" />
                                        Mulai Latihan
                                    </x-button>
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach
            </section>
        @endif

        {{-- 4 KARTU STATISTIK (2x2 di mobile) --}}
        <section aria-label="Ringkasan statistik" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <x-stat-card label="BMI" :value="$bmiValue ?? '—'" :tone="$bmiStatTone">
                <x-slot:icon><x-icon name="scale" class="w-5 h-5" /></x-slot:icon>
                @if ($bmiCategory)
                    <x-badge :tone="$bmiTone">{{ $bmiCategory }}</x-badge>
                @else
                    <p class="text-[11px] sm:text-xs text-muted">Belum dihitung</p>
                @endif
            </x-stat-card>

            <x-stat-card label="Berat Saat Ini"
                :value="$currentWeight !== null ? $formatKg($currentWeight) : '—'"
                tone="primary" :trend="$weightTrend">
                <x-slot:icon><x-icon name="activity" class="w-5 h-5" /></x-slot:icon>
            </x-stat-card>

            <x-stat-card label="Streak" :value="$streak . ' hari'" tone="warning"
                :trend="$streak > 0 ? 'Berturut-turut, mantap!' : 'Mulai hari ini'">
                <x-slot:icon><x-icon name="flame" class="w-5 h-5" /></x-slot:icon>
            </x-stat-card>

            <x-stat-card label="Latihan/Minggu" :value="$workoutStatValue" tone="navy" :trend="$workoutStatTrend">
                <x-slot:icon><x-icon name="dumbbell" class="w-5 h-5" /></x-slot:icon>
            </x-stat-card>
        </section>

        {{-- PROGRAM HARI INI + SARAN PENYESUAIAN --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-start">
            @if ($todayPlan)
            <div class="lg:col-span-7">
                <x-card title="Program Hari Ini" subtitle="Latihan terjadwal yang siap kamu jalankan"
                    padding="p-4 sm:p-6" class="h-full">
                    @if ($todayPlan)
                        @php
                            $planDays = array_map('strtolower', (array) ($todayPlan->days ?? []));
                            $dayShort = [
                                'mon' => 'Sen', 'tue' => 'Sel', 'wed' => 'Rab', 'thu' => 'Kam',
                                'fri' => 'Jum', 'sat' => 'Sab', 'sun' => 'Min',
                            ];
                            $planGoalLabels = [
                                'lose_weight' => 'Turun BB',
                                'build_muscle' => 'Bangun Otot',
                                'stamina' => 'Stamina',
                                'maintain' => 'Jaga Kebugaran',
                            ];
                        @endphp
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-primary-dark">Jadwal hari ini</p>
                                <h3 class="mt-1 font-headline text-lg sm:text-xl font-extrabold text-navy leading-snug">
                                    {{ $todayPlan->name }}
                                </h3>
                                @if ($todayPlan->notes)
                                    <p class="mt-1.5 text-xs sm:text-sm text-muted leading-relaxed">{{ $todayPlan->notes }}</p>
                                @endif
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                @if ($todayPlan->goal_type)
                                    <x-badge tone="green">{{ $planGoalLabels[$todayPlan->goal_type] ?? ucfirst(str_replace('_', ' ', (string) $todayPlan->goal_type)) }}</x-badge>
                                @endif
                                <x-badge tone="gray">{{ $planItems->count() }} gerakan</x-badge>
                            </div>
                        </div>

                        @if (! empty($planDays))
                            <div class="mt-3 flex flex-wrap items-center gap-1.5 text-[11px]">
                                <span class="text-muted mr-0.5">Hari program:</span>
                                @foreach ($dayShort as $key => $label)
                                    <span @class([
                                        'inline-flex items-center px-2 py-0.5 rounded-full border font-semibold',
                                        'bg-primary/10 border-primary/20 text-primary-dark' => in_array($key, $planDays, true),
                                        'bg-slate-50 border-slate-200 text-slate-400' => ! in_array($key, $planDays, true),
                                    ])>{{ $label }}</span>
                                @endforeach
                            </div>
                        @endif

                        @if ($planItems->isNotEmpty())
                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-primary/5 border border-primary/15 p-3.5">
                                <div>
                                    <p class="text-[11px] font-medium text-muted">Estimasi durasi</p>
                                    <p class="font-headline text-xl font-extrabold text-navy leading-tight">± {{ $estimatedMinutes }} menit</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold text-slate-600">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white border border-slate-100">
                                        <x-icon name="activity" class="w-3.5 h-3.5 text-primary-dark" />
                                        {{ $totalSets }} set total
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white border border-slate-100">
                                        <x-icon name="timer" class="w-3.5 h-3.5 text-primary-dark" />
                                        Timer istirahat
                                    </span>
                                </div>
                            </div>

                            <ul class="mt-3.5 grid grid-cols-1 sm:grid-cols-2 gap-3" aria-label="Daftar gerakan hari ini">
                                @foreach ($planItems as $item)
                                    @php
                                        $exercise = $item->exercise ?? null;
                                        $exerciseName = $exercise?->name ?? 'Latihan Kustom';
                                        $detailUrl = $exercise ? route('exercises.show', $exercise) : null;
                                    @endphp
                                    <li class="rounded-2xl border border-slate-100 bg-slate-50/70 p-3 flex flex-col">
                                        <div class="relative w-full max-w-sm mx-auto">
                                            @if ($detailUrl)
                                                <a href="{{ $detailUrl }}"
                                                    class="block rounded-xl group focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                                    aria-label="Lihat detail gerakan {{ $exerciseName }}">
                                                    <x-exercise-cover :exercise="$exercise" ratio="aspect-video" rounded="rounded-xl"
                                                        icon-size="w-7 h-7" class="bg-white group-hover:border-primary/50 transition" />
                                                </a>
                                            @else
                                                <x-exercise-cover :exercise="$exercise" ratio="aspect-video" rounded="rounded-xl"
                                                    icon-size="w-7 h-7" class="bg-white" />
                                            @endif
                                            <span class="absolute top-2 left-2 w-6 h-6 rounded-full bg-primary text-white border-2 border-white flex items-center justify-center font-headline font-bold text-[10px]"
                                                aria-hidden="true">{{ $loop->iteration }}</span>
                                        </div>
                                        <div class="mt-2.5 flex-1 flex flex-col items-center text-center">
                                            <p class="font-semibold text-sm text-navy leading-snug">
                                                @if ($detailUrl)
                                                    <a href="{{ $detailUrl }}" class="hover:text-primary-dark transition">{{ $exerciseName }}</a>
                                                @else
                                                    {{ $exerciseName }}
                                                @endif
                                            </p>
                                            <p class="mt-0.5 text-[11px] text-muted">
                                                {{ $exercise?->primary_muscle ?? 'Latihan umum' }}
                                                @if (! empty($item->rest_seconds))
                                                    &middot; Istirahat {{ (int) $item->rest_seconds }} detik
                                                @endif
                                            </p>
                                            <span class="mt-2 inline-flex items-center px-2.5 py-1 rounded-full bg-white border border-primary/20 text-[11px] font-bold text-primary-dark whitespace-nowrap">
                                                {{ (int) ($item->sets ?? 1) }} set × {{ (int) ($item->reps ?? 0) }} {{ $item->unit ?? 'repetisi' }}
                                            </span>
                                            @if ($detailUrl)
                                                <a href="{{ $detailUrl }}"
                                                    class="mt-1 inline-flex items-center gap-1 min-h-11 px-2 rounded-lg text-[11px] font-semibold text-primary-dark hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                                    <x-icon name="eye" class="w-3.5 h-3.5" />
                                                    Lihat detail
                                                </a>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>

                            <p class="mt-4 text-center text-[11px] text-muted leading-relaxed">
                                Timer istirahat dan penanda set selesai tersedia saat kamu memulai sesi dari kartu <span class="font-semibold text-navy">Lanjutkan Latihan</span> di atas.
                            </p>
                        @else
                            <x-empty-state icon="dumbbell" title="Program ini belum punya gerakan"
                                text="Tambahkan minimal satu gerakan ke program agar bisa mulai latihan hari ini."
                                class="mt-4 border-0 shadow-none p-4 sm:p-6">
                                <x-slot:actions>
                                    <x-button href="{{ route('programs.edit', $todayPlan) }}" variant="primary" size="md">
                                        <x-icon name="pencil" class="w-4 h-4" />
                                        Edit Program
                                    </x-button>
                                </x-slot:actions>
                            </x-empty-state>
                        @endif
                    @elseif ($activePlan)
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 p-5 sm:p-7 text-center">
                            <div class="w-12 h-12 mx-auto rounded-2xl bg-primary/10 text-primary flex items-center justify-center">
                                <x-icon name="calendar" class="w-6 h-6" />
                            </div>
                            <h3 class="mt-3 font-headline font-bold text-navy">Hari istirahat untuk latihan terstruktur</h3>
                            <p class="mt-1 text-sm text-muted leading-relaxed max-w-md mx-auto">
                                Hari ini bukan jadwal program aktifmu, <span class="font-semibold text-navy">{{ $activePlan->name }}</span>.
                                Kamu tetap bisa jalan santai atau peregangan ringan agar tubuh tetap segar.
                            </p>
                            <div class="mt-4 flex flex-wrap justify-center gap-2">
                                <x-button href="{{ route('programs.show', $activePlan) }}" variant="primary" size="md">
                                    <x-icon name="dumbbell" class="w-4 h-4" />
                                    Lihat Program
                                </x-button>
                                <x-button href="{{ route('programs.index') }}" variant="outline" size="md">
                                    Semua Program
                                </x-button>
                            </div>
                        </div>
                    @else
                        <x-empty-state icon="dumbbell" title="Belum ada program latihan"
                            text="Buat program pertamamu agar jadwal latihan harian dan tombol mulai latihan muncul di sini."
                            class="border-0 shadow-none p-4 sm:p-6">
                            <x-slot:actions>
                                <x-button href="{{ route('programs.create') }}" variant="primary" size="md">
                                    <x-icon name="plus" class="w-4 h-4" />
                                    Buat Program
                                </x-button>
                                <x-button href="{{ route('programs.index') }}" variant="outline" size="md">
                                    Lihat Program
                                </x-button>
                            </x-slot:actions>
                        </x-empty-state>
                    @endif
                </x-card>
            </div>
            @endif

            <div class="{{ $todayPlan ? 'lg:col-span-5' : 'lg:col-span-12' }}">
                <div>
                    <x-card title="Saran Penyesuaian"
                        :subtitle="$goalLabel ? 'Untuk tujuan: ' . $goalLabel : 'Berdasarkan catatan progresmu'"
                        padding="p-4 sm:p-6">
                        @if ($evaluationDecision === 'dismiss')
                            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 p-5 text-center">
                                <p class="text-sm text-muted leading-relaxed">Saran ini diabaikan dan disimpan ke profilmu.</p>
                                @if ($evaluationDecidedAt)
                                    <p class="mt-1 text-[11px] text-muted">Disimpan {{ $evaluationDecidedAt->format('d/m/Y H:i') }}.</p>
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
                                        <x-badge :tone="$evalBadgeTone">{{ $evalStatus }}</x-badge>
                                    </div>
                                    <p class="mt-3 text-sm text-slate-700 leading-relaxed">{{ $evalMessage }}</p>
                                </div>

                                @if ($evaluationDecision === 'apply')
                                    <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-xs text-emerald-900 leading-relaxed"
                                        role="status">
                                        <div class="flex items-start gap-2">
                                            <x-icon name="check-circle" class="w-4 h-4 mt-0.5 shrink-0 text-emerald-700" />
                                            <div>
                                                <p class="font-bold">Saran diterapkan untuk sesi ini.</p>
                                                <p class="mt-0.5">Jalankan langkah kecilnya secara konsisten, lalu pantau hasilnya di halaman Progres.</p>
                                                @if ($evaluationDecidedAt)
                                                    <p class="mt-1 text-[11px] text-emerald-800">Disimpan {{ $evaluationDecidedAt->format('d/m/Y H:i') }}.</p>
                                                @endif
                                                <a href="{{ url('/progress?tab=evaluasi') }}"
                                                    class="mt-1.5 inline-flex items-center gap-1 min-h-11 font-bold text-primary-dark hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 rounded">
                                                    Lihat evaluasi lengkap
                                                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    @if ($profile)
                                        <form method="POST" action="{{ route('progress.evaluation') }}" class="mt-2"
                                            x-data="{ loading: false }" x-on:submit="loading = true">
                                            @csrf
                                            <input type="hidden" name="action" value="clear">
                                            <x-submit-button variant="outline" size="sm" loading-text="Memuat...">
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
                                            <x-submit-button variant="primary" size="md" class="w-full" loading-text="Menyimpan...">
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
                                    <p class="mt-3 text-xs text-muted leading-relaxed">
                                        Butuh catatan berat badan minimal 2 kali agar evaluasi lebih akurat.
                                        <a href="{{ url('/progress?tab=berat') }}"
                                            class="inline-flex items-center gap-1 min-h-11 font-semibold text-primary-dark hover:underline">
                                            Catat sekarang
                                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                                        </a>
                                    </p>
                                @endif
                            </div>
                        @endif
                    </x-card>
                </div>
            </div>
        </section>

        {{-- GRAFIK BERAT BADAN + PROGRESS RING TUJUAN --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-stretch">
            <div class="lg:col-span-8">
                <x-card title="Tren Berat Badan" subtitle="8 catatan terakhir" padding="p-4 sm:p-6" class="h-full">
                    <x-slot:actions>
                        <a href="{{ url('/progress?tab=berat') }}"
                            class="inline-flex items-center gap-1 min-h-11 px-2 -mr-2 rounded-lg text-xs font-semibold text-primary-dark hover:bg-primary/5 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                            Kelola
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </x-slot:actions>

                    @if ($hasWeightChart)
                        <div class="relative h-60 sm:h-64 lg:h-72">
                            <canvas id="progress-weight-chart" role="img"
                                aria-label="Grafik garis tren berat badan dari 8 catatan terakhir"></canvas>
                        </div>
                        <p class="mt-3 text-[11px] text-muted leading-relaxed">
                            Garis putus-putus oranye menunjukkan target berat badan{{ $targetWeight !== null ? ' (' . $formatKg($targetWeight) . ')' : '' }}.
                            Hanya 8 catatan terakhir yang ditampilkan di grafik.
                        </p>
                    @else
                        <x-empty-state icon="scale" title="Belum ada data berat badan"
                            text="Catat berat badan pertamamu untuk mulai melihat tren perjalananmu menuju target."
                            class="border-0 shadow-none p-4 sm:p-6">
                            <x-slot:actions>
                                <x-button href="{{ url('/progress?tab=berat') }}" variant="primary" size="md">
                                    <x-icon name="plus" class="w-4 h-4" />
                                    Catat Berat Badan
                                </x-button>
                            </x-slot:actions>
                        </x-empty-state>
                    @endif
                </x-card>
            </div>

            <div class="lg:col-span-4">
                <x-card title="Progres Tujuan" :subtitle="$goalLabel ?? 'Target berat badan'" padding="p-4 sm:p-6" class="h-full">
                    @if ($hasGoalData)
                        <div class="flex flex-col items-center gap-4">
                            <x-progress-ring :value="$progressPercent" label="Menuju target" :size="132" tone="primary" />

                            <div class="w-full grid grid-cols-2 gap-2.5">
                                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                                    <p class="text-[11px] text-muted">Berat Saat Ini</p>
                                    <p class="mt-0.5 font-headline font-bold text-navy text-sm">{{ $formatKg($currentWeight) }}</p>
                                </div>
                                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                                    <p class="text-[11px] text-muted">Target Berat</p>
                                    <p class="mt-0.5 font-headline font-bold text-navy text-sm">{{ $formatKg($targetWeight) }}</p>
                                </div>
                                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                                    <p class="text-[11px] text-muted">Berat Awal</p>
                                    <p class="mt-0.5 font-headline font-bold text-navy text-sm">{{ $formatKg($initialWeight) }}</p>
                                </div>
                                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                                    <p class="text-[11px] text-muted">Perubahan</p>
                                    <p class="mt-0.5 font-headline font-bold text-sm {{ $weightChangeTone }}">{{ $weightChangeText }}</p>
                                </div>
                            </div>

                            <a href="{{ url('/progress?tab=evaluasi') }}"
                                class="inline-flex items-center justify-center gap-1.5 min-h-11 px-3 -mb-1 rounded-lg text-xs font-semibold text-primary-dark hover:bg-primary/5 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                Lihat evaluasi lengkap
                                <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                            </a>
                        </div>
                    @else
                        <x-empty-state icon="target" title="Target belum diatur"
                            text="Lengkapi profil dan target berat badanmu agar persentase progres bisa dipantau di sini."
                            class="border-0 shadow-none p-4 sm:p-6">
                            <x-slot:actions>
                                <x-button href="{{ url('/profile?tab=tujuan') }}" variant="primary" size="md">
                                    <x-icon name="target" class="w-4 h-4" />
                                    Atur Target
                                </x-button>
                            </x-slot:actions>
                        </x-empty-state>
                    @endif
                </x-card>
            </div>
        </section>

        {{-- GRAFIK LATIHAN MINGGUAN + KUTIPAN HARIAN --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-start">
            <div class="lg:col-span-8">
                <x-card title="Konsistensi Latihan" subtitle="Jumlah sesi selesai per minggu selama 8 minggu terakhir"
                    padding="p-4 sm:p-6" class="h-full">
                    <x-slot:actions>
                        <a href="{{ url('/workout-logs') }}"
                            class="inline-flex items-center gap-1 min-h-11 px-2 -mr-2 rounded-lg text-xs font-semibold text-primary-dark hover:bg-primary/5 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                            Riwayat
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </x-slot:actions>

                    @if ($hasWorkoutChart)
                        <div class="relative h-60 sm:h-64">
                            <canvas id="progress-workout-chart" role="img"
                                aria-label="Grafik batang jumlah sesi latihan selesai per minggu selama 8 minggu terakhir"></canvas>
                        </div>
                        <p class="mt-3 text-[11px] text-muted leading-relaxed">
                            Minggu ini: <span class="font-semibold text-navy">{{ $workoutsThisWeek }} sesi selesai</span>.
                            Jaga ritme 2–3 sesi ringan per minggu agar tubuh tetap nyaman.
                        </p>
                    @else
                        <x-empty-state icon="bar-chart" title="Belum ada riwayat latihan"
                            text="Selesaikan sesi pertamamu agar grafik konsistensi mingguan mulai terisi."
                            class="border-0 shadow-none p-4 sm:p-6">
                            <x-slot:actions>
                                <x-button href="{{ route('programs.index') }}" variant="primary" size="md">
                                    <x-icon name="dumbbell" class="w-4 h-4" />
                                    Lihat Program
                                </x-button>
                                <x-button href="{{ url('/workout-logs') }}" variant="outline" size="md">
                                    Riwayat Latihan
                                </x-button>
                            </x-slot:actions>
                        </x-empty-state>
                    @endif
                </x-card>
            </div>

            <div class="lg:col-span-4">
                <article class="relative overflow-hidden rounded-card border border-navy bg-navy text-white shadow-card p-5 sm:p-6 flex flex-col justify-between gap-4">
                    <div class="absolute -right-8 -bottom-10 w-36 h-36 rounded-full bg-primary/20 blur-2xl pointer-events-none"
                        aria-hidden="true"></div>
                    <div class="relative">
                        <span class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-primary">
                            <x-icon name="quote" class="w-4 h-4" />
                            Kutipan Hari Ini
                        </span>
                        <blockquote class="mt-3 font-headline text-base sm:text-lg font-semibold leading-relaxed text-white">
                            “{{ $quoteText }}”
                        </blockquote>
                    </div>
                    <footer class="relative flex items-center justify-between gap-2 text-xs text-slate-300">
                        <span class="truncate">— {{ $quoteAuthor }}</span>
                        <a href="{{ url('/progress') }}"
                            class="inline-flex items-center gap-1 min-h-11 px-2 -mr-2 rounded-lg text-primary hover:text-white transition shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">
                            Lihat Progres
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </footer>
                </article>
            </div>
        </section>
    </div>

    <script type="application/json" id="progress-charts-config">{!! json_encode($chartConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
</x-app-layout>
