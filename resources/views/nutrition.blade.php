@php
    $user = $user ?? auth()->user();
    $profile = $profile ?? null;
    $nutritionPlan = is_array($nutritionPlan ?? null) ? $nutritionPlan : [];

    $getProfile = function ($key, $default = null) use ($profile) {
        if (is_object($profile)) {
            return $profile->{$key} ?? $default;
        }
        if (is_array($profile)) {
            return $profile[$key] ?? $default;
        }
        return $default;
    };

    $goalLabels = [
        'lose_weight' => 'Menurunkan Berat Badan',
        'build_muscle' => 'Membentuk Otot',
        'stamina' => 'Meningkatkan Stamina',
        'maintain' => 'Menjaga Kebugaran',
    ];
    $goalType = (string) ($getProfile('goal_type') ?? 'maintain');
    $goalLabel = $goalLabels[$goalType] ?? 'Menjaga Kebugaran';

    $activityLabels = [
        'sedentary' => 'Jarang bergerak',
        'light' => 'Aktivitas ringan',
        'moderate' => 'Cukup aktif',
        'active' => 'Sangat aktif',
    ];
    $activityLabel = $activityLabels[(string) ($getProfile('activity_level') ?? 'light')] ?? 'Aktivitas ringan';

    $height = (float) ($getProfile('height_cm') ?? 0);
    $weight = (float) ($getProfile('current_weight_kg') ?? 0);
    $hasNutritionData = $profile !== null
        && $height > 0
        && $weight > 0
        && $nutritionPlan !== []
        && (int) ($nutritionPlan['calorie_target'] ?? 0) > 0;

    $calorieTarget = (int) round((float) ($nutritionPlan['calorie_target'] ?? 0));
    $proteinGrams = (int) round((float) ($nutritionPlan['protein_grams'] ?? 0));
    $carbGrams = (int) round((float) ($nutritionPlan['carb_grams'] ?? 0));
    $fatGrams = (int) round((float) ($nutritionPlan['fat_grams'] ?? 0));
    $bmr = (int) round((float) ($nutritionPlan['bmr'] ?? 0));
    $tdee = (int) round((float) ($nutritionPlan['tdee'] ?? 0));

    $proteinKcal = $proteinGrams * 4;
    $carbKcal = $carbGrams * 4;
    $fatKcal = $fatGrams * 9;
    $safeCalories = max(1, $calorieTarget);
    $proteinPercent = (int) round($proteinKcal / $safeCalories * 100);
    $carbPercent = (int) round($carbKcal / $safeCalories * 100);
    $fatPercent = (int) round($fatKcal / $safeCalories * 100);

    $strategy = is_array($nutritionPlan['strategy'] ?? null) ? $nutritionPlan['strategy'] : [];
    $strategyTitle = $strategy['title'] ?? 'Pola Makan Seimbang';
    $strategySummary = $strategy['summary'] ?? 'Jaga porsi makan seimbang dengan bahan lokal, cukup protein, dan hidrasi rutin.';
    $waterLiters = is_numeric($strategy['water_target_liters'] ?? null) ? (float) $strategy['water_target_liters'] : 2.5;

    $todayIntakeLogs = collect($todayIntakeLogs ?? []);
    $intakeFoodCalories = (int) ($intakeTotals['food_calories'] ?? $todayIntakeLogs->where('type', 'food')->sum('calories'));
    $intakeWaterMl = (int) ($intakeTotals['water_ml'] ?? $todayIntakeLogs->where('type', 'water')->sum('amount_ml'));
    $intakeWaterTargetMl = max(250, (int) ($waterTargetMl ?? round($waterLiters * 1000)));
    $mealOptions = \App\Models\IntakeLog::MEAL_LABELS;
    $hasCalorieTargetForLog = $calorieTarget > 0;
    $calorieLogPercent = $hasCalorieTargetForLog ? min(100, (int) round($intakeFoodCalories / max(1, $calorieTarget) * 100)) : 0;
    $waterLogPercent = min(100, (int) round($intakeWaterMl / max(1, $intakeWaterTargetMl) * 100));
    $waterTargetText = number_format($intakeWaterTargetMl, 0, ',', '.');

    $formula = is_array($nutritionPlan['formula_piring_t'] ?? null) ? $nutritionPlan['formula_piring_t'] : [];
    $formulaParts = [
        'sayur_buah' => [
            'portion' => '1/2 Piring',
            'title' => 'Sayur & Buah',
            'icon' => 'heart',
            'box' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
            'desc' => $formula['sayur_buah'] ?? 'Aneka sayur bening, lalapan, atau buah potong kaya serat.',
        ],
        'protein' => [
            'portion' => '1/4 Piring',
            'title' => 'Protein Lokal',
            'icon' => 'dumbbell',
            'box' => 'bg-orange-50 border-orange-200 text-orange-800',
            'desc' => $formula['protein'] ?? 'Sumber protein lokal minim minyak (ikan, ayam, tempe, tahu, telur).',
        ],
        'karbo' => [
            'portion' => '1/4 Piring',
            'title' => 'Karbo Kompleks',
            'icon' => 'zap',
            'box' => 'bg-sky-50 border-sky-200 text-sky-800',
            'desc' => $formula['karbo'] ?? 'Karbohidrat kompleks (nasi merah, kentang kukus, ubi jalar).',
        ],
    ];

    $meals = is_array($nutritionPlan['meals'] ?? null) ? $nutritionPlan['meals'] : [];
    $mealTabs = [
        'sarapan' => ['label' => 'Sarapan', 'icon' => 'clock', 'time' => '07.00 – 09.00'],
        'makan_siang' => ['label' => 'Makan Siang', 'icon' => 'utensils', 'time' => '12.00 – 13.30'],
        'makan_malam' => ['label' => 'Makan Malam', 'icon' => 'heart', 'time' => '18.30 – 20.00'],
    ];
    $availableMeals = collect(array_keys($mealTabs))
        ->filter(fn ($key) => is_array($meals[$key] ?? null) && ! empty($meals[$key]))
        ->values();
    $requestedMeal = (string) request('meal', '');
    if (in_array($requestedMeal, $availableMeals->all(), true)) {
        $initialMeal = $requestedMeal;
    } elseif ($availableMeals->contains('sarapan')) {
        $initialMeal = 'sarapan';
    } else {
        $initialMeal = (string) ($availableMeals->first() ?? 'sarapan');
    }

    $waterText = number_format($waterLiters, 1, ',', '.');
    $tips = [
        [
            'title' => 'Cara membaca target kalori ini',
            'body' => 'Angka ' . number_format($calorieTarget, 0, ',', '.') . ' kkal adalah perkiraan kebutuhan harian dari data profilmu, bukan angka mutlak. Gunakan sebagai panduan porsi, lalu sesuaikan dengan rasa kenyang, tingkat aktivitas, dan saran tenaga kesehatan.',
        ],
        [
            'title' => 'Lapar tengah malam? Pilih camilan ini',
            'body' => 'Siapkan pilihan ringan tinggi protein atau serat seperti telur rebus, yogurt tanpa gula, pisang, atau segenggam kacang. Hindari makan besar tepat sebelum tidur agar pencernaan tetap nyaman.',
        ],
        [
            'title' => 'Masih ingin makan nasi putih? Boleh',
            'body' => 'Nasi putih tetap bisa masuk menu sehat. Batasi porsinya sekitar 1/4 piring, lalu lengkapi dengan 1/2 piring sayur dan 1/4 piring protein. Selang-seling dengan nasi merah, kentang kukus, atau ubi jalar.',
        ],
        [
            'title' => 'Minum air ' . $waterText . ' liter sehari',
            'body' => 'Minum segelas air sebelum makan dan bawa botol minum ke mana pun. Air putih membantu mengontrol nafsu makan, menjaga fokus, dan mendukung pemulihan otot setelah latihan ringan.',
        ],
        [
            'title' => 'Protein lokal yang ramah kantong',
            'body' => 'Tempe, tahu, telur, ikan kembung, dan ayam tanpa kulit adalah sumber protein terjangkau. Olah dengan cara dikukus, dipanggang, atau ditumis sedikit minyak agar kalori tetap terkendali.',
        ],
    ];
@endphp

<x-app-layout title="Panduan Nutrisi">
    <div class="space-y-5">
        <x-page-header title="Panduan Nutrisi"
            subtitle="Target kalori, makronutrisi, dan ide menu lokal yang ramah pemula — tanpa diet ekstrem.">
            <x-slot:actions>
                <x-button href="{{ route('progress') }}" variant="outline" size="md">
                    <x-icon name="bar-chart" class="w-4 h-4" />
                    Lihat Progres
                </x-button>
                <x-button href="{{ route('profile.edit', ['tab' => 'tujuan']) }}" variant="outline" size="md">
                    <x-icon name="target" class="w-4 h-4" />
                    Atur Tujuan
                </x-button>
            </x-slot:actions>
        </x-page-header>

        {{-- CATATAN MAKAN & MINUM HARI INI --}}
        <section id="catatan-makan" aria-label="Catatan makan dan minum hari ini"
            class="bg-white rounded-card border border-slate-100 shadow-card p-4 sm:p-6 space-y-4 scroll-mt-24">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-headline font-bold text-navy text-base sm:text-lg">Catatan Makan &amp; Minum Hari Ini</h2>
                    <p class="mt-0.5 text-xs sm:text-sm text-muted">Catat singkat apa yang kamu makan dan minum agar lebih sadar porsi harian.</p>
                </div>
                <x-badge tone="gray">
                    <x-icon name="calendar" class="w-3 h-3" />
                    Hari ini
                </x-badge>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                {{-- RINGKASAN KALORI --}}
                <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600">
                            <x-icon name="utensils" class="w-4 h-4 text-orange-700" />
                            Kalori dari makanan
                        </span>
                        <span class="text-[11px] text-muted">{{ $todayIntakeLogs->where('type', 'food')->count() }} catatan</span>
                    </div>
                    <p class="mt-2 font-headline text-2xl font-extrabold text-navy leading-none">
                        {{ number_format($intakeFoodCalories, 0, ',', '.') }}
                        <span class="text-xs font-bold text-muted">kkal</span>
                    </p>
                    <p class="mt-1 text-[11px] text-muted leading-snug">
                        @if ($hasCalorieTargetForLog)
                            Dari target {{ number_format($calorieTarget, 0, ',', '.') }} kkal/hari
                        @else
                            Target kalori belum tersedia — lengkapi profil untuk perbandingan
                        @endif
                    </p>
                    @if ($hasCalorieTargetForLog)
                        <div class="mt-2.5 h-2 rounded-full bg-white border border-slate-200 overflow-hidden"
                            role="progressbar" aria-label="Kalori tercatat dibanding target harian"
                            aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $calorieLogPercent }}">
                            <div class="h-full rounded-full bg-orange-600" style="width: {{ $calorieLogPercent }}%"></div>
                        </div>
                    @endif
                </div>

                {{-- RINGKASAN AIR MINUM --}}
                <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600">
                            <x-icon name="droplet" class="w-4 h-4 text-sky-600" />
                            Air minum
                        </span>
                        <form method="POST" action="{{ route('intake.store') }}" x-data="{ submitting: false }"
                            x-on:submit="submitting = true" class="shrink-0">
                            @csrf
                            <input type="hidden" name="type" value="water">
                            <input type="hidden" name="amount_ml" value="250">
                            <button type="submit" x-bind:disabled="submitting"
                                class="inline-flex items-center gap-1 min-h-11 px-3 rounded-lg border border-sky-200 bg-white text-[11px] font-bold text-sky-700 hover:bg-sky-50 transition disabled:opacity-60 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-400/60"
                                aria-label="Tambah 250 ml air minum">
                                <x-icon name="plus" class="w-3.5 h-3.5" />
                                250 ml
                            </button>
                        </form>
                    </div>
                    <p class="mt-2 font-headline text-2xl font-extrabold text-navy leading-none">
                        {{ number_format($intakeWaterMl, 0, ',', '.') }}
                        <span class="text-xs font-bold text-muted">ml</span>
                    </p>
                    <p class="mt-1 text-[11px] text-muted leading-snug">
                        Dari target {{ $waterText }} liter ({{ $waterTargetText }} ml) per hari
                    </p>
                    <div class="mt-2.5 h-2 rounded-full bg-white border border-slate-200 overflow-hidden"
                        role="progressbar" aria-label="Air minum tercatat dibanding target harian"
                        aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $waterLogPercent }}">
                        <div class="h-full rounded-full bg-sky-500" style="width: {{ $waterLogPercent }}%"></div>
                    </div>
                </div>
            </div>

            {{-- DAFTAR CATATAN HARI INI --}}
            @if ($todayIntakeLogs->isEmpty())
                <p class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-4 text-xs sm:text-sm text-muted text-center">
                    Belum ada catatan makanan atau minuman hari ini. Mulai dari segelas air atau catat makanan pertamamu.
                </p>
            @else
                <div>
                    <h3 class="font-headline font-bold text-navy text-sm">Catatan Hari Ini</h3>
                    <ul class="mt-2 divide-y divide-slate-100 rounded-2xl border border-slate-100 overflow-hidden">
                        @foreach ($todayIntakeLogs as $log)
                            <li class="flex items-center justify-between gap-3 px-3.5 py-2.5 bg-white">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ $log->type === 'water' ? 'bg-sky-50 text-sky-600' : 'bg-orange-50 text-orange-700' }}">
                                        <x-icon :name="$log->type === 'water' ? 'droplet' : 'utensils'" class="w-4 h-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-navy truncate">{{ $log->label }}</p>
                                        <p class="text-[11px] text-muted">
                                            @if ($log->type === 'water')
                                                {{ number_format((int) $log->amount_ml, 0, ',', '.') }} ml
                                            @else
                                                {{ $log->mealLabel() }}@if ($log->calories !== null) &middot; {{ number_format((int) $log->calories, 0, ',', '.') }} kkal @endif
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('intake.destroy', $log) }}" class="shrink-0"
                                    onsubmit="return confirm('Hapus catatan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="Hapus catatan {{ $log->label }}"
                                        title="Hapus catatan"
                                        class="w-11 h-11 rounded-xl flex items-center justify-center text-muted hover:text-danger hover:bg-danger/5 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50">
                                        <x-icon name="trash" class="w-4 h-4" />
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- FORM TAMBAH MAKANAN (lipat) --}}
            <details class="group rounded-2xl border border-slate-200 bg-slate-50/50 overflow-hidden">
                <summary class="min-h-12 px-4 py-2.5 flex items-center justify-between gap-3 cursor-pointer list-none hover:bg-slate-100/70 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/50">
                    <span class="inline-flex items-center gap-2 text-sm font-semibold text-navy">
                        <x-icon name="plus" class="w-4 h-4 text-primary-dark" />
                        Tambah Makanan
                    </span>
                    <x-icon name="chevron-down" class="w-4 h-4 text-muted transition-transform group-open:rotate-180" />
                </summary>
                <form method="POST" action="{{ route('intake.store') }}" class="px-4 pb-4 pt-2 border-t border-slate-200/70"
                    x-data="{ loading: false }" x-on:submit="loading = true">
                    @csrf
                    <input type="hidden" name="type" value="food">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3.5 items-start">
                        <div class="sm:col-span-4">
                            <x-select name="meal_type" label="Waktu Makan" :options="$mealOptions"
                                :value="old('meal_type', 'sarapan')" required />
                        </div>
                        <div class="sm:col-span-5">
                            <x-input name="label" label="Nama Makanan / Minuman" type="text"
                                placeholder="Contoh: Nasi merah + ayam panggang" required maxlength="120" autocomplete="off" />
                        </div>
                        <div class="sm:col-span-3">
                            <x-input name="calories" label="Kalori (kkal)" type="number" placeholder="Opsional"
                                min="0" max="5000" inputmode="numeric" />
                        </div>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-[11px] text-muted leading-snug">Kalori boleh dikosongkan jika belum tahu perkiraannya.</p>
                        <x-submit-button variant="primary" size="sm" loading-text="Menyimpan...">
                            <x-icon name="save" class="w-4 h-4" />
                            Simpan Makanan
                        </x-submit-button>
                    </div>
                </form>
            </details>
            <p class="text-[11px] text-muted leading-relaxed">
                Catatan ini bersifat perkiraan pribadi untuk membantu kesadaran porsi, bukan pengganti saran tenaga kesehatan.
            </p>
        </section>

        @if (! $hasNutritionData)
            <x-empty-state icon="utensils" title="Data profil belum lengkap untuk menghitung kebutuhan gizi"
                text="Isi tinggi badan, berat badan, dan tujuan utama di profil agar target kalori serta pembagian makronutrisimu bisa dihitung secara personal."
                class="p-6 sm:p-12">
                <x-slot:actions>
                    <x-button href="{{ route('profile.edit', ['tab' => 'data-diri']) }}" variant="primary" size="md">
                        <x-icon name="user" class="w-4 h-4" />
                        Lengkapi Profil
                    </x-button>
                    <x-button href="{{ route('profile.edit', ['tab' => 'tujuan']) }}" variant="outline" size="md">
                        <x-icon name="target" class="w-4 h-4" />
                        Atur Tujuan
                    </x-button>
                </x-slot:actions>
            </x-empty-state>

            <x-health-disclaimer />
        @else
            {{-- RINGKASAN KALORI & MAKRO --}}
            <section aria-label="Ringkasan target kalori dan makronutrisi">
                <div class="flex flex-wrap items-end justify-between gap-2 mb-3">
                    <div>
                        <h2 class="font-headline font-bold text-navy text-base sm:text-lg">Target Harianmu</h2>
                        <p class="mt-0.5 text-xs sm:text-sm text-muted">
                            Dihitung dari profil {{ number_format($weight, 1, ',', '.') }} kg &middot; {{ number_format($height, 0, ',', '.') }} cm
                            &middot; {{ $activityLabel }} &middot; tujuan {{ $goalLabel }}.
                        </p>
                    </div>
                    <x-badge tone="green">{{ $goalLabel }}</x-badge>
                </div>

                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <article class="bg-white rounded-card border border-slate-100 shadow-card p-4 sm:p-5 flex flex-col items-center text-center">
                        <x-progress-ring :value="100" :size="112" :stroke="9" tone="primary"
                            :sublabel="'Target kalori harian ' . number_format($calorieTarget, 0, ',', '.') . ' kkal'">
                            <span class="block font-headline font-extrabold text-navy leading-none text-xl sm:text-2xl">
                                {{ number_format($calorieTarget, 0, ',', '.') }}
                            </span>
                            <span class="block text-[10px] font-semibold text-muted mt-1">kkal / hari</span>
                        </x-progress-ring>
                        <h3 class="mt-3 font-headline font-bold text-navy text-sm">Target Kalori</h3>
                        <p class="mt-0.5 text-[11px] text-muted leading-snug">Total energi harian sesuai tujuanmu</p>
                    </article>

                    <article class="bg-white rounded-card border border-slate-100 shadow-card p-4 sm:p-5 flex flex-col items-center text-center">
                        <x-progress-ring :value="$proteinPercent" :size="112" :stroke="9" tone="success"
                            :sublabel="'Protein ' . $proteinGrams . ' gram per hari, sekitar ' . $proteinPercent . ' persen kalori'">
                            <span class="block font-headline font-extrabold text-navy leading-none text-xl sm:text-2xl">
                                {{ $proteinGrams }}<span class="text-xs font-bold text-muted ml-0.5">g</span>
                            </span>
                            <span class="block text-[10px] font-semibold text-muted mt-1">± {{ $proteinPercent }}% kalori</span>
                        </x-progress-ring>
                        <h3 class="mt-3 font-headline font-bold text-navy text-sm">Protein</h3>
                        <p class="mt-0.5 text-[11px] text-muted leading-snug">Untuk otot &amp; rasa kenyang lebih lama</p>
                    </article>

                    <article class="bg-white rounded-card border border-slate-100 shadow-card p-4 sm:p-5 flex flex-col items-center text-center">
                        <x-progress-ring :value="$carbPercent" :size="112" :stroke="9" tone="accent"
                            :sublabel="'Karbohidrat ' . $carbGrams . ' gram per hari, sekitar ' . $carbPercent . ' persen kalori'">
                            <span class="block font-headline font-extrabold text-navy leading-none text-xl sm:text-2xl">
                                {{ $carbGrams }}<span class="text-xs font-bold text-muted ml-0.5">g</span>
                            </span>
                            <span class="block text-[10px] font-semibold text-muted mt-1">± {{ $carbPercent }}% kalori</span>
                        </x-progress-ring>
                        <h3 class="mt-3 font-headline font-bold text-navy text-sm">Karbohidrat</h3>
                        <p class="mt-0.5 text-[11px] text-muted leading-snug">Sumber tenaga untuk latihan &amp; aktivitas</p>
                    </article>

                    <article class="bg-white rounded-card border border-slate-100 shadow-card p-4 sm:p-5 flex flex-col items-center text-center">
                        <x-progress-ring :value="$fatPercent" :size="112" :stroke="9" tone="warning"
                            :sublabel="'Lemak ' . $fatGrams . ' gram per hari, sekitar ' . $fatPercent . ' persen kalori'">
                            <span class="block font-headline font-extrabold text-navy leading-none text-xl sm:text-2xl">
                                {{ $fatGrams }}<span class="text-xs font-bold text-muted ml-0.5">g</span>
                            </span>
                            <span class="block text-[10px] font-semibold text-muted mt-1">± {{ $fatPercent }}% kalori</span>
                        </x-progress-ring>
                        <h3 class="mt-3 font-headline font-bold text-navy text-sm">Lemak Sehat</h3>
                        <p class="mt-0.5 text-[11px] text-muted leading-snug">Untuk hormon &amp; penyerapan vitamin</p>
                    </article>
                </div>
            </section>

            {{-- STRATEGI & RINGKASAN METABOLISME --}}
            <section class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <div class="lg:col-span-8 min-w-0">
                    <x-card title="Strategi Pola Makan" :subtitle="'Panduan sederhana untuk tujuan: ' . $goalLabel"
                        padding="p-4 sm:p-6" class="h-full">
                        <div class="rounded-2xl border border-primary/20 bg-primary/5 p-4 sm:p-5">
                            <div class="flex items-start gap-3">
                                <span class="w-10 h-10 rounded-xl bg-primary text-white flex items-center justify-center shrink-0">
                                    <x-icon name="flame" class="w-5 h-5" />
                                </span>
                                <div class="min-w-0">
                                    <h3 class="font-headline font-bold text-navy text-base leading-snug">{{ $strategyTitle }}</h3>
                                    <p class="mt-1.5 text-xs sm:text-sm text-slate-700 leading-relaxed">{{ $strategySummary }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5">
                            <div class="flex flex-wrap items-end justify-between gap-2 mb-3">
                                <div>
                                    <h3 class="font-headline font-bold text-navy text-sm sm:text-base">Formula Piring T BugarKu</h3>
                                    <p class="mt-0.5 text-xs text-muted">Bagi piring makanmu menjadi tiga bagian sederhana.</p>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-sky-50 border border-sky-200 text-sky-800 text-[11px] font-bold">
                                    <x-icon name="heart" class="w-3.5 h-3.5" />
                                    Air {{ $waterText }} L/hari
                                </span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                @foreach ($formulaParts as $part)
                                    <div class="rounded-2xl border p-4 {{ $part['box'] }}">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="w-8 h-8 rounded-lg bg-white/70 flex items-center justify-center">
                                                <x-icon :name="$part['icon']" class="w-4 h-4" />
                                            </span>
                                            <span class="px-2 py-0.5 rounded-full bg-white/70 text-[10px] font-bold uppercase tracking-wide">
                                                {{ $part['portion'] }}
                                            </span>
                                        </div>
                                        <h4 class="mt-2.5 font-headline font-bold text-sm">{{ $part['title'] }}</h4>
                                        <p class="mt-1 text-xs leading-relaxed opacity-90">{{ $part['desc'] }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </x-card>
                </div>

                <div class="lg:col-span-4 min-w-0">
                    <x-card title="Ringkasan Harian" subtitle="Perkiraan kebutuhan energi dari profilmu"
                        padding="p-4 sm:p-6" class="h-full">
                        <dl class="space-y-2.5">
                            <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 border border-slate-100 px-3.5 py-3">
                                <dt class="text-xs text-muted">BMR (metabolisme basal)</dt>
                                <dd class="font-headline font-bold text-navy text-sm whitespace-nowrap">{{ number_format($bmr, 0, ',', '.') }} kkal</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 border border-slate-100 px-3.5 py-3">
                                <dt class="text-xs text-muted">TDEE (total kebutuhan energi)</dt>
                                <dd class="font-headline font-bold text-navy text-sm whitespace-nowrap">{{ number_format($tdee, 0, ',', '.') }} kkal</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-xl bg-primary/5 border border-primary/15 px-3.5 py-3">
                                <dt class="text-xs text-muted">Target kalori harian</dt>
                                <dd class="font-headline font-bold text-primary-dark text-sm whitespace-nowrap">{{ number_format($calorieTarget, 0, ',', '.') }} kkal</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 border border-slate-100 px-3.5 py-3">
                                <dt class="text-xs text-muted">Target air minum</dt>
                                <dd class="font-headline font-bold text-navy text-sm whitespace-nowrap">{{ $waterText }} liter</dd>
                            </div>
                        </dl>
                        <p class="mt-3 text-[11px] text-muted leading-relaxed">
                            BMR dihitung dengan rumus Mifflin-St Jeor, lalu disesuaikan dengan tingkat aktivitas dan tujuanmu.
                        </p>
                    </x-card>
                </div>
            </section>

            {{-- TAB SARAN MENU --}}
            <section class="bg-white rounded-card border border-slate-100 shadow-card p-4 sm:p-6"
                x-data="{ meal: '{{ $initialMeal }}' }" aria-label="Saran menu makan">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-headline font-bold text-navy text-base sm:text-lg">Ide Menu Lokal Sehari-hari</h2>
                        <p class="mt-0.5 text-xs sm:text-sm text-muted">
                            Pilih waktu makan untuk melihat saran menu bergizi seimbang dengan bahan yang mudah ditemukan.
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-primary/10 text-primary-dark text-[11px] font-bold">
                        <x-icon name="utensils" class="w-3.5 h-3.5" />
                        Ramah pemula
                    </span>
                </div>

                @if ($availableMeals->isEmpty())
                    <p class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-4 text-xs sm:text-sm text-muted text-center">
                        Saran menu untuk profilmu belum tersedia. Lengkapi profil atau coba lagi beberapa saat.
                    </p>
                @else
                    <div role="tablist" aria-label="Waktu makan"
                        class="mt-4 bg-slate-50 rounded-2xl p-1.5 grid grid-cols-3 gap-1 border border-slate-100">
                        @foreach ($mealTabs as $key => $meta)
                            <button type="button" role="tab" id="meal-tab-{{ $key }}" aria-controls="meal-panel-{{ $key }}"
                                x-on:click="meal = '{{ $key }}'"
                                x-bind:aria-selected="meal === '{{ $key }}' ? 'true' : 'false'"
                                x-bind:tabindex="meal === '{{ $key }}' ? '0' : '-1'"
                                x-bind:class="meal === '{{ $key }}' ? 'bg-primary text-white shadow-sm' : 'text-muted hover:text-navy hover:bg-white'"
                                class="min-h-14 sm:min-h-11 px-2 py-2 rounded-xl flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-1.5 text-[11px] sm:text-sm font-headline font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                <x-icon :name="$meta['icon']" class="w-4 h-4 shrink-0" />
                                <span>{{ $meta['label'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    @foreach ($mealTabs as $key => $meta)
                        @php $meal = is_array($meals[$key] ?? null) ? $meals[$key] : null; @endphp
                        <div id="meal-panel-{{ $key }}" role="tabpanel" aria-labelledby="meal-tab-{{ $key }}"
                            x-show="meal === '{{ $key }}'" class="mt-4">
                            @if ($meal)
                                <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-4 sm:p-5">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 text-[11px] font-semibold text-primary-dark">
                                                <x-icon name="clock" class="w-3.5 h-3.5" />
                                                {{ $meta['time'] }}
                                            </div>
                                            <h3 class="mt-1 font-headline font-bold text-navy text-base leading-snug">
                                                {{ $meal['title'] ?? ('Menu ' . $meta['label']) }}
                                            </h3>
                                        </div>
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white border border-primary/20 text-primary-dark text-xs font-bold whitespace-nowrap">
                                            <x-icon name="flame" class="w-3.5 h-3.5" />
                                            &plusmn; {{ number_format((int) ($meal['calories'] ?? 0), 0, ',', '.') }} kkal
                                        </span>
                                    </div>

                                    <p class="mt-3 text-sm text-slate-700 leading-relaxed">{{ $meal['menu'] ?? 'Saran menu belum tersedia.' }}</p>

                                    <div class="mt-4 grid grid-cols-3 gap-2.5">
                                        <div class="rounded-xl bg-white border border-slate-100 p-3 text-center">
                                            <p class="text-[10px] sm:text-[11px] text-muted">Protein</p>
                                            <p class="mt-0.5 font-headline font-extrabold text-navy text-base sm:text-lg">{{ (int) ($meal['protein'] ?? 0) }}<span class="text-[11px] font-bold text-muted ml-0.5">g</span></p>
                                        </div>
                                        <div class="rounded-xl bg-white border border-slate-100 p-3 text-center">
                                            <p class="text-[10px] sm:text-[11px] text-muted">Karbohidrat</p>
                                            <p class="mt-0.5 font-headline font-extrabold text-navy text-base sm:text-lg">{{ (int) ($meal['carbs'] ?? 0) }}<span class="text-[11px] font-bold text-muted ml-0.5">g</span></p>
                                        </div>
                                        <div class="rounded-xl bg-white border border-slate-100 p-3 text-center">
                                            <p class="text-[10px] sm:text-[11px] text-muted">Lemak</p>
                                            <p class="mt-0.5 font-headline font-extrabold text-navy text-base sm:text-lg">{{ (int) ($meal['fat'] ?? 0) }}<span class="text-[11px] font-bold text-muted ml-0.5">g</span></p>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <p class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/70 p-5 text-xs sm:text-sm text-muted text-center">
                                    Saran menu untuk {{ strtolower($meta['label']) }} belum tersedia.
                                </p>
                            @endif
                        </div>
                    @endforeach

                    <p class="mt-4 text-[11px] text-muted leading-relaxed">
                        Porsi dan angka gizi di atas adalah perkiraan edukatif. Sesuaikan dengan sinyal lapar dan kenyang,
                        tingkat aktivitas, serta anjuran tenaga kesehatan.
                    </p>
                @endif
            </section>

            {{-- AKORDEON TIPS --}}
            <section class="bg-white rounded-card border border-slate-100 shadow-card p-4 sm:p-6"
                x-data="{ openTip: 0 }" aria-label="Tips pola makan pemula">
                <div>
                    <h2 class="font-headline font-bold text-navy text-base sm:text-lg">Tips Pola Makan Pemula</h2>
                    <p class="mt-0.5 text-xs sm:text-sm text-muted">Jawaban singkat untuk pertanyaan yang sering muncul saat mulai makan lebih sehat.</p>
                </div>

                <div class="mt-4 divide-y divide-slate-100 rounded-2xl border border-slate-100 overflow-hidden">
                    @foreach ($tips as $index => $tip)
                        <div>
                            <button type="button" id="tip-btn-{{ $index }}" aria-controls="tip-panel-{{ $index }}"
                                x-on:click="openTip === {{ $index }} ? openTip = null : openTip = {{ $index }}"
                                x-bind:aria-expanded="openTip === {{ $index }} ? 'true' : 'false'"
                                class="w-full min-h-14 px-4 py-3 flex items-center justify-between gap-3 text-left bg-white hover:bg-slate-50 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/50">
                                <span class="flex items-center gap-3 min-w-0">
                                    <span class="w-8 h-8 rounded-lg bg-primary/10 text-primary-dark flex items-center justify-center shrink-0 font-headline font-bold text-xs">
                                        {{ $loop->iteration }}
                                    </span>
                                    <span class="font-semibold text-xs sm:text-sm text-navy leading-snug">{{ $tip['title'] }}</span>
                                </span>
                                <x-icon name="chevron-down" class="w-4 h-4 text-muted shrink-0 transition-transform"
                                    x-bind:class="openTip === {{ $index }} ? 'rotate-180' : ''" />
                            </button>
                            <div id="tip-panel-{{ $index }}" x-show="openTip === {{ $index }}" x-cloak
                                class="px-4 pb-4 pt-0.5">
                                <p class="pl-11 text-xs sm:text-sm text-slate-600 leading-relaxed">{{ $tip['body'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <x-health-disclaimer />
        @endif
    </div>
</x-app-layout>
