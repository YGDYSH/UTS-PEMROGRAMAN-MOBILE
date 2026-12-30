@php
    $equipment = $equipment ?? [];
    $conditions = $conditions ?? [];

    $equipmentList = array_values((array) $equipment);
    if (empty($equipmentList)) {
        $equipmentList = [
            'Tanpa Alat (Bodyweight)',
            'Dumbbell Ringan (1-3 kg)',
            'Matras Olahraga',
            'Resistance Band',
            'Kursi Kokoh',
        ];
    }
    $hasGym = collect($equipmentList)->contains(fn ($item) => stripos((string) $item, 'gym') !== false);
    if (! $hasGym) {
        $equipmentList[] = 'Gym Lengkap';
    }

    $conditionsList = array_values((array) $conditions);
    if (empty($conditionsList)) {
        $conditionsList = [
            'Bebas Tekanan Lutut (Knee-Friendly)',
            'Ramah Punggung Bawah (Lower Back Safe)',
            'Ramah Pergelangan Tangan (Wrist Safe)',
            'Bebas Hentakan Tinggi (Low Impact)',
        ];
    }

    $initialBirthDate = old('birth_date', '');
    $initialGender = old('gender', 'pria');
    $initialGender = in_array($initialGender, ['wanita', 'female'], true) ? 'wanita' : 'pria';
    $initialHeight = old('height_cm', 165);
    $initialWeight = old('current_weight_kg', 60);
    $initialActivity = old('activity_level', 'light');
    $initialActivity = in_array($initialActivity, ['sedentary', 'light', 'moderate', 'active'], true) ? $initialActivity : 'light';
    $initialFitness = old('fitness_level', 'beginner');
    $initialFitness = in_array($initialFitness, ['beginner', 'intermediate', 'advanced'], true) ? $initialFitness : 'beginner';
    $initialGoal = old('goal_type', 'lose_weight');
    $initialGoal = in_array($initialGoal, ['lose_weight', 'build_muscle', 'stamina', 'maintain'], true) ? $initialGoal : 'lose_weight';
    $initialTargetWeight = old('target_weight_kg', '');
    $initialTargetWeeks = old('target_weeks', 8);

    $initialStep = 1;
    if ($errors->hasAny(['gender', 'birth_date', 'height_cm', 'current_weight_kg', 'activity_level', 'fitness_level'])) {
        $initialStep = 1;
    } elseif ($errors->hasAny(['goal_type', 'target_weight_kg', 'target_weeks'])) {
        $initialStep = 2;
    } elseif ($errors->hasAny(['equipped_tools', 'equipped_tools.*'])) {
        $initialStep = 3;
    } elseif ($errors->hasAny(['joint_conditions', 'joint_conditions.*'])) {
        $initialStep = 4;
    }

    $inputClass = 'w-full h-11 px-4 text-sm text-navy rounded-button bg-white border border-slate-300 focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none transition placeholder:text-muted/60';
    $hasError = fn (string $key) => $errors->has($key) || $errors->has($key . '.*');

    $goalOptions = [
        'lose_weight' => [
            'label' => 'Turun Berat Badan',
            'desc' => 'Bakar lemak secara sehat tanpa diet ekstrem dan stres berlebih.',
            'icon' => 'flame',
        ],
        'build_muscle' => [
            'label' => 'Bentuk Otot',
            'desc' => 'Tingkatkan massa otot, postur tegak, dan metabolisme basal.',
            'icon' => 'dumbbell',
        ],
        'stamina' => [
            'label' => 'Tingkatkan Stamina',
            'desc' => 'Tidak gampang lelah saat naik tangga atau aktivitas harian panjang.',
            'icon' => 'zap',
        ],
        'maintain' => [
            'label' => 'Jaga Kesehatan',
            'desc' => 'Tetap aktif, tidur lebih nyenyak, dan bugar jangka panjang.',
            'icon' => 'heart',
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <x-site-head title="Profil Kebugaran" />
</head>
<body class="bg-surface text-navy font-sans antialiased min-h-screen">

    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-100">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 min-h-11 font-headline font-black text-lg tracking-tight shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary rounded-lg">
                    <span class="w-9 h-9 rounded-lg bg-primary text-white flex items-center justify-center shadow-sm">
                        <x-icon name="zap" class="w-5 h-5" />
                    </span>
                    <span>Bugar<span class="text-primary">Ku</span></span>
                </a>
                <div class="hidden sm:block border-l border-slate-200 pl-3">
                    <span class="block text-[10px] font-headline font-bold uppercase tracking-wider text-muted">Program Pemula</span>
                    <span class="block text-xs font-semibold text-primary-dark">4 langkah singkat</span>
                </div>
            </div>
            <div class="flex items-center gap-2 sm:gap-3">
                <span class="hidden md:inline-flex items-center gap-2 text-xs text-muted bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-full">
                    <x-icon name="lock" class="w-3.5 h-3.5 text-primary-dark" />
                    Data tersimpan di akunmu
                </span>
                <form action="{{ url('/logout') }}" method="POST" x-data="{ loading: false }" x-on:submit="loading = true">
                    @csrf
                    <x-submit-button variant="ghost" size="sm" loading-text="Keluar...">
                        <x-icon name="log-out" class="w-4 h-4" />
                        Keluar
                    </x-submit-button>
                </form>
            </div>
        </div>
    </header>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-6 sm:py-8 pb-36"
        x-data='{
            step: {{ (int) $initialStep }},
            loading: false,
            stepError: "",
            gender: {!! json_encode($initialGender, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            birth_date: {!! json_encode($initialBirthDate, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            height: {!! json_encode(is_numeric($initialHeight) ? (float) $initialHeight : 165) !!},
            weight: {!! json_encode(is_numeric($initialWeight) ? (float) $initialWeight : 60) !!},
            activity_level: {!! json_encode($initialActivity, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            fitness_level: {!! json_encode($initialFitness, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            goal_type: {!! json_encode($initialGoal, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            target_weight: {!! json_encode($initialTargetWeight !== "" && $initialTargetWeight !== null ? (float) $initialTargetWeight : "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            target_weeks: {!! json_encode(is_numeric($initialTargetWeeks) ? (int) $initialTargetWeeks : 8) !!},
            conditions: {!! json_encode(array_values((array) old("joint_conditions", [])), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},

            get bmiData() {
                const hCm = parseFloat(this.height);
                const w = parseFloat(this.weight);
                if (!hCm || !w || hCm <= 0 || w <= 0) return null;
                const h = hCm / 100;
                const bmi = Math.round((w / (h * h)) * 10) / 10;
                const minIdeal = Math.round(18.5 * h * h * 10) / 10;
                const maxIdeal = Math.round(25.0 * h * h * 10) / 10;
                let category = "Normal";
                let badge = "bg-emerald-100 text-emerald-800 border-emerald-300";
                let gauge = Math.round(Math.max(0, Math.min(100, ((bmi - 14) / 20) * 100)) * 10) / 10;
                if (bmi < 18.5) {
                    category = "Kurus";
                    badge = "bg-sky-100 text-sky-800 border-sky-300";
                } else if (bmi <= 25.0) {
                    category = "Normal";
                    badge = "bg-emerald-100 text-emerald-800 border-emerald-300";
                } else if (bmi <= 27.0) {
                    category = "Gemuk";
                    badge = "bg-amber-100 text-amber-800 border-amber-300";
                } else {
                    category = "Obesitas";
                    badge = "bg-rose-100 text-rose-800 border-rose-300";
                }
                return {
                    bmi: bmi,
                    bmiText: bmi.toFixed(1).replace(".", ","),
                    category: category,
                    badge: badge,
                    gauge: gauge,
                    marker: Math.min(94, Math.max(6, gauge)),
                    idealText: minIdeal.toFixed(1).replace(".", ",") + " – " + maxIdeal.toFixed(1).replace(".", ",") + " kg"
                };
            },
            get targetDiffText() {
                const tw = parseFloat(this.target_weight);
                const w = parseFloat(this.weight);
                if (isNaN(tw) || !w || tw <= 0) return "";
                const diff = tw - w;
                const sign = diff > 0 ? "+" : "";
                return sign + diff.toFixed(1).replace(".", ",") + " kg dari berat saat ini";
            },
            validateStep(n) {
                if (n === 1) {
                    if (!this.birth_date) return "Tanggal lahir wajib diisi.";
                    if (!["pria", "wanita"].includes(this.gender)) return "Pilih jenis kelamin.";
                    const h = parseFloat(this.height);
                    const w = parseFloat(this.weight);
                    if (!h || h < 100 || h > 250) return "Tinggi badan harus antara 100 dan 250 cm.";
                    if (!w || w < 20 || w > 300) return "Berat badan harus antara 20 dan 300 kg.";
                    if (!this.activity_level) return "Pilih tingkat aktivitas harian.";
                    if (!this.fitness_level) return "Pilih tingkat kebugaran.";
                }
                if (n === 2) {
                    if (!["lose_weight", "build_muscle", "stamina", "maintain"].includes(this.goal_type)) return "Pilih tujuan kebugaran.";
                    const tw = parseFloat(this.target_weight);
                    if (isNaN(tw) || tw < 20 || tw > 300) return "Target berat badan harus antara 20 dan 300 kg.";
                    const weeks = parseInt(this.target_weeks);
                    if (!weeks || weeks < 1 || weeks > 52) return "Target waktu harus antara 1 dan 52 minggu.";
                }
                return "";
            },
            nextStep() {
                const err = this.validateStep(this.step);
                if (err) { this.stepError = err; return; }
                this.stepError = "";
                this.step = Math.min(4, this.step + 1);
                window.scrollTo({ top: 0, behavior: "smooth" });
            },
            prevStep() {
                this.stepError = "";
                this.step = Math.max(1, this.step - 1);
                window.scrollTo({ top: 0, behavior: "smooth" });
            },
            submitWizard(event) {
                for (let i = 1; i <= 4; i++) {
                    const err = this.validateStep(i);
                    if (err) {
                        event.preventDefault();
                        this.step = i;
                        this.stepError = err;
                        return;
                    }
                }
                this.stepError = "";
                this.loading = true;
            }
        }'>

        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-danger/30 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-800" role="alert">
                <p class="font-semibold">Ada data yang perlu diperbaiki:</p>
                <ul class="mt-1 list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- STEPPER --}}
        <section class="mb-6">
            <div class="bg-white rounded-card border border-slate-100 shadow-soft p-4 sm:p-5">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    @php
                        $wizardSteps = [
                            1 => ['title' => 'Data Diri', 'sub' => 'Profil fisik awal', 'icon' => 'user'],
                            2 => ['title' => 'Tujuan & Target', 'sub' => 'Fokus latihanmu', 'icon' => 'target'],
                            3 => ['title' => 'Alat Latihan', 'sub' => 'Yang kamu punya', 'icon' => 'dumbbell'],
                            4 => ['title' => 'Kondisi Tubuh', 'sub' => 'Biar latihan aman', 'icon' => 'stethoscope'],
                        ];
                    @endphp
                    @foreach ($wizardSteps as $num => $item)
                        <div class="rounded-xl border p-3 flex items-center gap-3 transition"
                            x-bind:class="step === {{ $num }}
                                ? 'border-primary bg-primary/5 shadow-sm'
                                : (step > {{ $num }} ? 'border-primary/30 bg-primary/5' : 'border-slate-200 bg-slate-50/60')">
                            <span class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 font-headline font-bold text-sm transition"
                                x-bind:class="step === {{ $num }}
                                    ? 'bg-primary text-white'
                                    : (step > {{ $num }} ? 'bg-primary/15 text-primary-dark' : 'bg-white text-muted border border-slate-200')">
                                <span x-show="step <= {{ $num }}">{{ $num }}</span>
                                <x-icon name="check" x-show="step > {{ $num }}" x-cloak class="w-4 h-4" />
                            </span>
                            <div class="min-w-0">
                                <span class="block text-[10px] font-headline font-bold uppercase tracking-wider"
                                    x-bind:class="step === {{ $num }} ? 'text-primary-dark' : 'text-muted'">Langkah {{ $num }}</span>
                                <span class="block text-xs sm:text-sm font-headline font-bold text-navy leading-snug">{{ $item['title'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- FORM WIZARD (ONE FINAL POST) --}}
        <form id="onboarding-form" method="POST" action="{{ route('onboarding.store') }}" novalidate
            x-on:submit="submitWizard($event)">
            @csrf

            {{-- ============ STEP 1: DATA DIRI ============ --}}
            <section x-show="step === 1" class="space-y-6">
                <div>
                    <div class="inline-flex items-center gap-2 text-primary-dark text-[11px] font-headline font-bold uppercase tracking-wider mb-2">
                        <x-icon name="heart" class="w-4 h-4" />
                        Mulai Perjalanan Kebugaran Tanpa Rasa Takut
                    </div>
                    <h1 class="font-headline text-2xl sm:text-3xl font-extrabold text-navy tracking-tight">Data Diri &amp; Profil Fisik Awal</h1>
                    <p class="text-sm text-muted mt-1.5 max-w-2xl leading-relaxed">
                        Informasi ini dipakai untuk menyusun porsi latihan yang aman, bertahap, dan sesuai kapasitas tubuhmu saat ini.
                    </p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    {{-- Form fields --}}
                    <div class="lg:col-span-7 bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-7 space-y-5">
                        {{-- Tanggal Lahir --}}
                        <div>
                            <label for="birth_date" class="block text-sm font-medium text-navy mb-1.5">
                                Tanggal Lahir <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <input id="birth_date" name="birth_date" type="date" x-model="birth_date"
                                value="{{ $initialBirthDate }}" min="1900-01-01" max="{{ date('Y-m-d') }}" required aria-required="true"
                                class="{{ $inputClass }} {{ $hasError('birth_date') ? 'border-danger' : '' }}">
                            <p class="mt-1.5 flex items-center gap-1.5 text-xs text-muted">
                                <x-icon name="info" class="w-3.5 h-3.5 text-primary-dark shrink-0" />
                                Untuk kalibrasi laju metabolisme dan denyut nadi optimal.
                            </p>
                            @error('birth_date')
                                <p class="mt-1.5 flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Jenis Kelamin --}}
                        <div>
                            <span class="block text-sm font-medium text-navy mb-2">Jenis Kelamin <span class="text-danger" aria-hidden="true">*</span></span>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="cursor-pointer">
                                    <input type="radio" name="gender" value="pria" x-model="gender" class="peer sr-only" @checked($initialGender === 'pria') required>
                                    <span class="min-h-11 px-4 py-2.5 rounded-button border-2 border-slate-200 bg-white text-sm font-semibold text-slate-600 flex items-center justify-center gap-2 transition peer-checked:border-primary peer-checked:bg-primary/10 peer-checked:text-primary-dark peer-focus-visible:ring-2 peer-focus-visible:ring-primary/50 hover:border-primary/50">
                                        <x-icon name="user" class="w-4 h-4" />
                                        Pria
                                    </span>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="gender" value="wanita" x-model="gender" class="peer sr-only" @checked($initialGender === 'wanita')>
                                    <span class="min-h-11 px-4 py-2.5 rounded-button border-2 border-slate-200 bg-white text-sm font-semibold text-slate-600 flex items-center justify-center gap-2 transition peer-checked:border-primary peer-checked:bg-primary/10 peer-checked:text-primary-dark peer-focus-visible:ring-2 peer-focus-visible:ring-primary/50 hover:border-primary/50">
                                        <x-icon name="user" class="w-4 h-4" />
                                        Wanita
                                    </span>
                                </label>
                            </div>
                            @error('gender')
                                <p class="mt-1.5 flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Tinggi & Berat --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="height_cm" class="block text-sm font-medium text-navy mb-1.5">Tinggi Badan <span class="text-danger" aria-hidden="true">*</span></label>
                                <div class="relative">
                                    <input id="height_cm" name="height_cm" type="number" min="100" max="250" step="0.1" inputmode="decimal"
                                        x-model.number="height" value="{{ $initialHeight }}" required aria-required="true"
                                        class="{{ $inputClass }} pr-14 {{ $hasError('height_cm') ? 'border-danger' : '' }}">
                                    <span class="absolute right-3 top-1/2 -translate-y-1/2 px-2 py-1 rounded-md bg-slate-100 text-[11px] font-bold text-muted">cm</span>
                                </div>
                                @error('height_cm')
                                    <p class="mt-1.5 flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="current_weight_kg" class="block text-sm font-medium text-navy mb-1.5">Berat Badan <span class="text-danger" aria-hidden="true">*</span></label>
                                <div class="relative">
                                    <input id="current_weight_kg" name="current_weight_kg" type="number" min="20" max="300" step="0.1" inputmode="decimal"
                                        x-model.number="weight" value="{{ $initialWeight }}" required aria-required="true"
                                        class="{{ $inputClass }} pr-14 {{ $hasError('current_weight_kg') ? 'border-danger' : '' }}">
                                    <span class="absolute right-3 top-1/2 -translate-y-1/2 px-2 py-1 rounded-md bg-slate-100 text-[11px] font-bold text-muted">kg</span>
                                </div>
                                @error('current_weight_kg')
                                    <p class="mt-1.5 flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Aktivitas Harian --}}
                        <div>
                            <label for="activity_level" class="block text-sm font-medium text-navy mb-1.5">Aktivitas Fisik Sehari-hari Saat Ini <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="relative">
                                <select id="activity_level" name="activity_level" x-model="activity_level" required aria-required="true"
                                    class="{{ $inputClass }} pr-10 appearance-none cursor-pointer {{ $hasError('activity_level') ? 'border-danger' : '' }}">
                                    <option value="sedentary" @selected($initialActivity === 'sedentary')>Jarang Bergerak (Banyak Duduk / Pekerja Meja)</option>
                                    <option value="light" @selected($initialActivity === 'light')>Aktivitas Ringan (Jalan santai / 1-2x per minggu)</option>
                                    <option value="moderate" @selected($initialActivity === 'moderate')>Cukup Aktif (Olahraga ringan 3-5x per minggu)</option>
                                    <option value="active" @selected($initialActivity === 'active')>Sangat Aktif (Latihan intensif hampir tiap hari)</option>
                                </select>
                                <x-icon name="chevron-down" class="w-4 h-4 absolute right-3 top-1/2 -translate-y-1/2 text-muted pointer-events-none" />
                            </div>
                            <p class="mt-1.5 text-xs text-muted">Jujur saja ya! Program akan dibangun perlahan tanpa langsung memforsir stamina.</p>
                            @error('activity_level')
                                <p class="mt-1.5 flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Tingkat Kebugaran --}}
                        <div>
                            <label for="fitness_level" class="block text-sm font-medium text-navy mb-1.5">Tingkat Kebugaran Saat Ini <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="relative">
                                <select id="fitness_level" name="fitness_level" x-model="fitness_level" required aria-required="true"
                                    class="{{ $inputClass }} pr-10 appearance-none cursor-pointer {{ $hasError('fitness_level') ? 'border-danger' : '' }}">
                                    <option value="beginner" @selected($initialFitness === 'beginner')>Pemula (Belum pernah rutin / baru mulai)</option>
                                    <option value="intermediate" @selected($initialFitness === 'intermediate')>Menengah (Pernah rutin 1-3 bulan)</option>
                                    <option value="advanced" @selected($initialFitness === 'advanced')>Lanjut (Rutin latihan lebih dari 6 bulan)</option>
                                </select>
                                <x-icon name="chevron-down" class="w-4 h-4 absolute right-3 top-1/2 -translate-y-1/2 text-muted pointer-events-none" />
                            </div>
                            @error('fitness_level')
                                <p class="mt-1.5 flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Live BMI Preview --}}
                    <aside class="lg:col-span-5 bg-white rounded-card border border-primary/20 shadow-card p-5 sm:p-6 space-y-5 lg:sticky lg:top-24">
                        <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-4">
                            <div class="flex items-center gap-2">
                                <span class="w-9 h-9 rounded-xl bg-primary/10 text-primary-dark flex items-center justify-center">
                                    <x-icon name="activity" class="w-4.5 h-4.5" />
                                </span>
                                <h2 class="font-headline font-bold text-navy text-base">Estimasi BMI Kamu</h2>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-primary/10 text-primary-dark text-[10px] font-bold inline-flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-primary animate-pulse"></span>
                                Live
                            </span>
                        </div>

                        <div x-show="!bmiData" class="rounded-2xl bg-slate-50 border border-slate-100 p-6 text-center text-sm text-muted">
                            Isi tinggi dan berat badan untuk melihat estimasi BMI.
                        </div>

                        <div x-show="bmiData" class="space-y-4">
                            <div class="text-center py-4 bg-slate-50 rounded-2xl border border-slate-100">
                                <span class="font-headline text-4xl sm:text-5xl font-black text-navy tracking-tight block" x-text="bmiData ? bmiData.bmiText : '—'">22,0</span>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border text-xs font-bold mt-2"
                                    :class="bmiData ? bmiData.badge : 'bg-slate-100 text-slate-700 border-slate-300'">
                                    <span class="w-2 h-2 rounded-full bg-current"></span>
                                    <span x-text="bmiData ? bmiData.category : '—'">Normal</span>
                                </span>
                            </div>

                            <div class="space-y-2">
                                <div class="flex items-center justify-between text-[11px] text-muted">
                                    <span>Rentang Standar Asia-Pasifik</span>
                                    <span class="font-semibold text-primary-dark">Skala 14 – 34</span>
                                </div>
                                <div class="relative pt-6">
                                    <div class="absolute top-0 -translate-x-1/2 flex flex-col items-center transition-all duration-300 pointer-events-none"
                                        :style="'left: ' + (bmiData ? bmiData.marker : 6) + '%'">
                                        <span class="px-2 py-0.5 rounded bg-navy text-white text-[10px] leading-tight font-bold whitespace-nowrap shadow-md"
                                            x-text="'Kamu (' + (bmiData ? bmiData.bmiText : '—') + ')'">Kamu (22,0)</span>
                                        <div class="w-0 h-0 border-x-4 border-x-transparent border-t-4 border-t-navy"></div>
                                    </div>
                                    <div class="h-3 w-full rounded-full flex overflow-hidden shadow-inner">
                                        <div class="h-full bg-bmi-kurus" style="width: 22.5%" title="Kurus (&lt; 18.5)"></div>
                                        <div class="h-full bg-bmi-normal" style="width: 32.5%" title="Normal (18.5 – 25.0)"></div>
                                        <div class="h-full bg-bmi-gemuk" style="width: 10%" title="Gemuk (25.1 – 27.0)"></div>
                                        <div class="h-full bg-bmi-obesitas" style="width: 35%" title="Obesitas (&gt; 27.0)"></div>
                                    </div>
                                    <div class="grid grid-cols-4 text-center mt-2 text-[10px] text-muted gap-1">
                                        <div><span class="block font-semibold text-sky-600">Kurus</span><span>&lt; 18.5</span></div>
                                        <div><span class="block font-semibold text-emerald-600">Normal</span><span>18.5–25.0</span></div>
                                        <div><span class="block font-semibold text-amber-600">Gemuk</span><span>25.1–27.0</span></div>
                                        <div><span class="block font-semibold text-rose-600">Obesitas</span><span>&gt; 27.0</span></div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-slate-100">
                                <span class="w-9 h-9 rounded-lg bg-primary/10 text-primary-dark flex items-center justify-center shrink-0">
                                    <x-icon name="scale" class="w-4.5 h-4.5" />
                                </span>
                                <div>
                                    <span class="text-[11px] text-muted block">Rentang Berat Ideal</span>
                                    <span class="text-sm font-bold text-navy" x-text="bmiData ? bmiData.idealText : '—'">—</span>
                                </div>
                            </div>
                        </div>

                        <x-bmi-note />
                    </aside>
                </div>
            </section>

            {{-- ============ STEP 2: TUJUAN & TARGET ============ --}}
            <section x-show="step === 2" x-cloak class="space-y-6">
                <div>
                    <div class="inline-flex items-center gap-2 text-accent text-[11px] font-headline font-bold uppercase tracking-wider mb-2">
                        <x-icon name="target" class="w-4 h-4" />
                        Langkah 2 — Tentukan Fokus
                    </div>
                    <h1 class="font-headline text-2xl sm:text-3xl font-extrabold text-navy tracking-tight">Tujuan &amp; Target Spesifik</h1>
                    <p class="text-sm text-muted mt-1.5 max-w-2xl leading-relaxed">
                        Pilih fokus utama agar latihan terarah dan sesuai ritme tubuh. Target bisa kamu ubah kapan saja di halaman profil.
                    </p>
                </div>

                <div class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-7 space-y-6">
                    <div>
                        <span class="block text-sm font-medium text-navy mb-2">Tujuan Utama <span class="text-danger" aria-hidden="true">*</span></span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                            @foreach ($goalOptions as $value => $option)
                                <label class="relative cursor-pointer block">
                                    <input type="radio" name="goal_type" value="{{ $value }}" x-model="goal_type" class="peer sr-only" @checked($initialGoal === $value) required>
                                    <span class="block h-full p-4 rounded-2xl border-2 border-slate-200 bg-white transition peer-checked:border-primary peer-checked:bg-primary/5 peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-primary/50 hover:border-primary/50">
                                        <span class="w-11 h-11 rounded-xl flex items-center justify-center mb-3 transition"
                                            x-bind:class="goal_type === '{{ $value }}' ? 'bg-primary/15 text-primary-dark' : 'bg-slate-100 text-muted'">
                                            <x-icon :name="$option['icon']" class="w-5.5 h-5.5" />
                                        </span>
                                        <span class="block font-headline font-bold text-sm text-navy mb-1">{{ $option['label'] }}</span>
                                        <span class="block text-xs text-muted leading-relaxed">{{ $option['desc'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('goal_type')
                            <p class="mt-1.5 flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 bg-slate-50/70 p-4 sm:p-5 rounded-2xl border border-slate-100">
                        <div>
                            <label for="target_weight_kg" class="block text-sm font-medium text-navy mb-1.5">Target Berat Badan <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="relative">
                                <input id="target_weight_kg" name="target_weight_kg" type="number" min="20" max="300" step="0.1" inputmode="decimal"
                                    x-model.number="target_weight" value="{{ $initialTargetWeight }}" placeholder="contoh: 60" required aria-required="true"
                                    class="{{ $inputClass }} pr-14 {{ $hasError('target_weight_kg') ? 'border-danger' : '' }}">
                                <span class="absolute right-3 top-1/2 -translate-y-1/2 px-2 py-1 rounded-md bg-slate-100 text-[11px] font-bold text-muted">kg</span>
                            </div>
                            <p class="mt-1.5 text-xs text-muted" x-show="targetDiffText" x-cloak x-text="targetDiffText"></p>
                            @error('target_weight_kg')
                                <p class="mt-1.5 flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="target_weeks" class="block text-sm font-medium text-navy mb-1.5">Target Waktu Pencapaian <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="relative">
                                <input id="target_weeks" name="target_weeks" type="number" min="1" max="52" step="1" inputmode="numeric"
                                    x-model.number="target_weeks" value="{{ $initialTargetWeeks }}" required aria-required="true"
                                    class="{{ $inputClass }} pr-20 {{ $hasError('target_weeks') ? 'border-danger' : '' }}">
                                <span class="absolute right-3 top-1/2 -translate-y-1/2 px-2 py-1 rounded-md bg-slate-100 text-[11px] font-bold text-muted">minggu</span>
                            </div>
                            <p class="mt-1.5 text-xs text-muted">Laju aman yang disarankan: sekitar 0,25–0,75 kg per minggu.</p>
                            @error('target_weeks')
                                <p class="mt-1.5 flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex items-start gap-3 p-4 rounded-xl bg-primary/5 border border-primary/15 text-xs sm:text-sm text-slate-700">
                        <x-icon name="info" class="w-4.5 h-4.5 text-primary-dark shrink-0 mt-0.5" />
                        <p>Kamu bisa mengganti tujuan, target berat, dan target waktu kapan saja melalui tab <strong>Tujuan &amp; Target</strong> di halaman profil.</p>
                    </div>
                </div>
            </section>

            {{-- ============ STEP 3: ALAT LATIHAN ============ --}}
            <section x-show="step === 3" x-cloak class="space-y-6">
                <div>
                    <div class="inline-flex items-center gap-2 text-primary-dark text-[11px] font-headline font-bold uppercase tracking-wider mb-2">
                        <x-icon name="dumbbell" class="w-4 h-4" />
                        Langkah 3 — Sesuaikan dengan Alatmu
                    </div>
                    <h1 class="font-headline text-2xl sm:text-3xl font-extrabold text-navy tracking-tight">Alat yang Kamu Miliki</h1>
                    <p class="text-sm text-muted mt-1.5 max-w-2xl leading-relaxed">
                        Latihan di rumah bisa tanpa alat sama sekali atau memakai perlengkapan sederhana. Pilih yang benar-benar kamu punya.
                    </p>
                </div>

                <div class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-7 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-headline font-bold text-navy text-base">Pilih Alat Latihan</h2>
                        <span class="px-3 py-1 rounded-full bg-slate-100 text-muted text-[11px] font-semibold">Bisa pilih lebih dari 1</span>
                    </div>

                    <div class="flex flex-wrap gap-2.5">
                        @foreach ($equipmentList as $tool)
                            <x-chip name="equipped_tools" :value="$tool"
                                :checked="in_array($tool, (array) old('equipped_tools', []), true)">
                                {{ $tool }}
                            </x-chip>
                        @endforeach
                    </div>

                    @error('equipped_tools')
                        <p class="flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                    @enderror
                    @error('equipped_tools.*')
                        <p class="flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                    @enderror

                    <div class="flex items-start gap-3 p-4 rounded-xl bg-slate-50 border border-slate-100 text-xs sm:text-sm text-slate-600">
                        <x-icon name="shield" class="w-4.5 h-4.5 text-primary-dark shrink-0 mt-0.5" />
                        <p>Jika kamu hanya punya ruang kosong di rumah, pilih <strong>Tanpa Alat (Bodyweight)</strong>. Rekomendasi gerakan akan otomatis menyesuaikan alat yang kamu pilih.</p>
                    </div>
                </div>
            </section>

            {{-- ============ STEP 4: KONDISI TUBUH ============ --}}
            <section x-show="step === 4" x-cloak class="space-y-6">
                <div>
                    <div class="inline-flex items-center gap-2 text-accent text-[11px] font-headline font-bold uppercase tracking-wider mb-2">
                        <x-icon name="stethoscope" class="w-4 h-4" />
                        Langkah 4 — Utamakan Keamanan
                    </div>
                    <h1 class="font-headline text-2xl sm:text-3xl font-extrabold text-navy tracking-tight">Kondisi Fisik &amp; Kesiapan Latihan</h1>
                    <p class="text-sm text-muted mt-1.5 max-w-2xl leading-relaxed">
                        Gerakan akan otomatis disaring jika ada bagian tubuh yang sensitif. Pilih semua kondisi yang kamu rasakan, atau pilih "Tidak Ada Keluhan".
                    </p>
                </div>

                <div class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-7 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-headline font-bold text-navy text-base">Kondisi yang Perlu Diperhatikan</h2>
                        <span class="px-3 py-1 rounded-full bg-slate-100 text-muted text-[11px] font-semibold">Boleh pilih lebih dari 1</span>
                    </div>

                    <div class="flex flex-wrap gap-2.5">
                        <button type="button" x-on:click="conditions = []"
                            x-bind:class="conditions.length === 0 ? 'bg-primary/10 border-primary text-primary-dark' : 'bg-white border-slate-300 text-navy hover:border-primary/60'"
                            x-bind:aria-pressed="conditions.length === 0 ? 'true' : 'false'"
                            class="inline-flex items-center justify-center gap-1.5 min-h-11 px-4 py-2 rounded-full border text-xs sm:text-sm font-medium transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                            <x-icon name="check" class="w-4 h-4" x-show="conditions.length === 0" />
                            Tidak Ada Keluhan
                        </button>

                        @foreach ($conditionsList as $condition)
                            <label class="group cursor-pointer">
                                <input type="checkbox" name="joint_conditions[]" value="{{ $condition }}"
                                    x-model="conditions" class="peer sr-only">
                                <span class="inline-flex items-center justify-center gap-1.5 min-h-11 px-4 py-2 rounded-full border text-xs sm:text-sm bg-white text-navy border-slate-300 hover:border-primary/60 transition-colors duration-150 focus-within:ring-2 focus-within:ring-primary/40 focus-within:ring-offset-1 peer-checked:bg-primary/10 peer-checked:border-primary peer-checked:text-primary-dark peer-checked:font-semibold">
                                    {{ $condition }}
                                </span>
                            </label>
                        @endforeach
                    </div>

                    @error('joint_conditions')
                        <p class="flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                    @enderror
                    @error('joint_conditions.*')
                        <p class="flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                    @enderror

                    <x-health-disclaimer />

                    <div class="flex items-start gap-3 p-4 rounded-xl bg-slate-50 border border-slate-100 text-xs sm:text-sm text-slate-600">
                        <x-icon name="info" class="w-4.5 h-4.5 text-primary-dark shrink-0 mt-0.5" />
                        <p>Kamu bisa meninjau pilihan ini nanti di halaman profil. Setelah menekan <strong>Buat Program Saya</strong>, profil kebugaranmu langsung tersimpan.</p>
                    </div>
                </div>
            </section>

            {{-- STICKY FOOTER ACTIONS --}}
            <footer class="fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-md border-t border-slate-100 shadow-[0_-4px_20px_rgba(15,23,42,0.06)]">
                <div class="max-w-5xl mx-auto px-4 sm:px-6 py-3">
                    <div x-show="stepError" x-cloak class="mb-2.5 rounded-lg bg-rose-50 border border-danger/30 px-3 py-2 text-xs text-rose-800 inline-flex items-center gap-1.5" role="alert">
                        <x-icon name="info" class="w-4 h-4 shrink-0" />
                        <span x-text="stepError"></span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <x-button variant="outline" size="md" type="button" x-on:click="prevStep()" x-bind:disabled="step === 1"
                            class="shrink-0">
                            <x-icon name="arrow-left" class="w-4 h-4" />
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </x-button>

                        <div class="flex items-center gap-3 sm:gap-4">
                            <div class="hidden md:block text-right">
                                <span class="block text-[10px] text-muted">100% Personal &amp; Otomatis</span>
                                <span class="block text-xs font-semibold text-primary-dark">Gratis &amp; langsung siap</span>
                            </div>
                            <x-button variant="primary" size="lg" type="button" x-on:click="nextStep()" x-show="step < 4" class="shrink-0">
                                Lanjut
                                <x-icon name="arrow-right" class="w-4 h-4" />
                            </x-button>
                            <x-submit-button variant="primary" size="lg" loading-text="Menyimpan profil..." x-show="step === 4" class="shrink-0">
                                Buat Program Saya
                                <x-icon name="arrow-right" class="w-4 h-4" />
                            </x-submit-button>
                        </div>
                    </div>
                </div>
            </footer>
        </form>
    </div>

</body>
</html>
