@php
    $user = $user ?? (object) ['name' => 'Pengguna', 'email' => 'pengguna@bugarku.id'];
    $profile = $profile ?? null;
    $bmiData = $bmiData ?? null;
    $bodyLogs = $bodyLogs ?? collect();

    $hasPassword = filled($user->password ?? null);
    $socialProviderLabels = [
        'google' => 'Google',
        'github' => 'GitHub',
        'facebook' => 'Facebook',
    ];
    $linkedSocialProviders = collect($user->socialAccounts ?? [])
        ->pluck('provider')
        ->filter()
        ->unique()
        ->map(fn ($provider) => $socialProviderLabels[$provider] ?? ucfirst((string) $provider))
        ->values()
        ->all();
    $linkedSocialProvidersText = implode(', ', $linkedSocialProviders) ?: 'sosial';

    $equipmentList = array_values((array) ($equipmentList ?? []));
    if (empty($equipmentList)) {
        $equipmentList = [
            'Tanpa Alat (Bodyweight)',
            'Dumbbell Ringan (1-3 kg)',
            'Matras Olahraga',
            'Resistance Band',
            'Kursi Kokoh',
        ];
    }
    if (! collect($equipmentList)->contains(fn ($item) => stripos((string) $item, 'gym') !== false)) {
        $equipmentList[] = 'Gym Lengkap';
    }

    $conditionsList = array_values((array) ($conditionsList ?? []));
    if (empty($conditionsList)) {
        $conditionsList = [
            'Bebas Tekanan Lutut (Knee-Friendly)',
            'Ramah Punggung Bawah (Lower Back Safe)',
            'Ramah Pergelangan Tangan (Wrist Safe)',
            'Bebas Hentakan Tinggi (Low Impact)',
        ];
    }

    $validTabs = ['data-diri', 'tujuan', 'alat', 'kondisi', 'akun'];
    $initialTab = (string) request('tab', '');
    if (! in_array($initialTab, $validTabs, true)) {
        if ($errors->hasAny(['name', 'email', 'current_password', 'password', 'password_confirmation']) || $errors->userDeletion->has('password')) {
            $initialTab = 'akun';
        } elseif ($errors->hasAny(['goal_type', 'target_weight_kg', 'target_weeks', 'activity_level', 'fitness_level'])) {
            $initialTab = 'tujuan';
        } elseif ($errors->hasAny(['equipped_tools', 'equipped_tools.*'])) {
            $initialTab = 'alat';
        } elseif ($errors->hasAny(['joint_conditions', 'joint_conditions.*'])) {
            $initialTab = 'kondisi';
        } else {
            $initialTab = 'data-diri';
        }
    }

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

    $activityLabels = [
        'sedentary' => 'Jarang Bergerak (Banyak Duduk / Pekerja Meja)',
        'light' => 'Aktivitas Ringan (Jalan santai / 1-2x per minggu)',
        'moderate' => 'Cukup Aktif (Olahraga ringan 3-5x per minggu)',
        'active' => 'Sangat Aktif (Latihan intensif hampir tiap hari)',
    ];

    $fitnessLabels = [
        'beginner' => 'Pemula (Belum pernah rutin / baru mulai)',
        'intermediate' => 'Menengah (Pernah rutin 1-3 bulan)',
        'advanced' => 'Lanjut (Rutin latihan lebih dari 6 bulan)',
    ];

    $tabs = [
        ['key' => 'data-diri', 'label' => 'Data Diri', 'short' => 'Data Diri', 'sub' => 'Profil fisik & BMI', 'icon' => 'user'],
        ['key' => 'tujuan', 'label' => 'Tujuan & Target', 'short' => 'Tujuan', 'sub' => 'Fokus latihanmu', 'icon' => 'target'],
        ['key' => 'alat', 'label' => 'Alat', 'short' => 'Alat', 'sub' => 'Peralatan di rumah', 'icon' => 'dumbbell'],
        ['key' => 'kondisi', 'label' => 'Kondisi', 'short' => 'Kondisi', 'sub' => 'Keamanan sendi', 'icon' => 'stethoscope'],
        ['key' => 'akun', 'label' => 'Akun', 'short' => 'Akun', 'sub' => 'Keamanan & login', 'icon' => 'settings'],
    ];

    $profileGoal = old('goal_type', $profile?->goal_type ?? 'lose_weight');
    $profileTargetWeight = old('target_weight_kg', $profile?->target_weight_kg ?? '');
    $profileTargetWeeks = old('target_weeks', $profile?->target_weeks ?? 8);
    $profileActivity = old('activity_level', $profile?->activity_level ?? 'light');
    $profileFitness = old('fitness_level', $profile?->fitness_level ?? 'beginner');
    $selectedTools = array_values((array) old('equipped_tools', $profile?->equipped_tools ?? []));
    $selectedConditions = array_values((array) old('joint_conditions', $profile?->joint_conditions ?? []));

    $genderRaw = strtolower((string) ($profile?->gender ?? ''));
    $genderLabel = in_array($genderRaw, ['wanita', 'female'], true) ? 'Wanita' : ($genderRaw !== '' ? 'Pria' : '-');

    $birthDate = $profile?->birth_date;
    $birthDateText = $birthDate instanceof \Carbon\CarbonInterface
        ? $birthDate->translatedFormat('d F Y')
        : ($birthDate ? \Carbon\Carbon::parse($birthDate)->translatedFormat('d F Y') : '-');

    $bmiCategory = $bmiData['category'] ?? null;
    $bmiBadgeTone = match ($bmiCategory) {
        'Kurus' => 'blue',
        'Normal' => 'green',
        'Gemuk' => 'yellow',
        'Obesitas' => 'red',
        default => 'gray',
    };
    $bmiGauge = max(0, min(100, (float) ($bmiData['gauge_percentage'] ?? 0)));
    $bmiMarkerLeft = max(6, min(94, $bmiGauge));

    $formatNumber = fn ($value, int $decimals = 1) => $value === null || $value === '' ? '-' : number_format((float) $value, $decimals, ',', '.');
    $bmiToneFor = function ($value) {
        if ($value === null || $value === '') {
            return 'gray';
        }
        $bmi = (float) $value;
        if ($bmi < 18.5) return 'blue';
        if ($bmi <= 25.0) return 'green';
        if ($bmi <= 27.0) return 'yellow';
        return 'red';
    };
@endphp

<x-app-layout title="Profil Kebugaran">
    <div x-data="{ tab: 'data-diri' }"
        x-init="tab = $el.dataset.initialTab || 'data-diri'"
        data-initial-tab="{{ $initialTab }}"
        class="space-y-5">

        <x-page-header title="Profil Kebugaran"
            subtitle="Kelola data diri, tujuan, alat latihan, kondisi tubuh, dan keamanan akun BugarKu-mu.">
            <x-slot:actions>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-accent/10 text-orange-700 text-xs font-bold">
                    <x-icon name="flame" class="w-3.5 h-3.5" />
                    Streak {{ (int) ($profile?->streak_count ?? 0) }} hari
                </span>
            </x-slot:actions>
        </x-page-header>

        <div class="lg:grid lg:grid-cols-12 lg:gap-6 items-start">

            {{-- TAB MENU DESKTOP --}}
            <aside class="hidden lg:block lg:col-span-3 lg:sticky lg:top-24">
                <nav class="bg-white rounded-card border border-slate-100 shadow-card p-3 space-y-1" aria-label="Menu profil">
                    <p class="px-3 pt-2 pb-2 text-[10px] font-headline font-bold uppercase tracking-wider text-muted">Pengaturan Profil</p>
                    @foreach ($tabs as $tabItem)
                        <button type="button" x-on:click="tab = '{{ $tabItem['key'] }}'"
                            x-bind:class="tab === '{{ $tabItem['key'] }}' ? 'bg-primary/10 text-primary-dark' : 'text-slate-600 hover:bg-slate-50 hover:text-navy'"
                            x-bind:aria-current="tab === '{{ $tabItem['key'] }}' ? 'page' : 'false'"
                            class="w-full min-h-11 px-3 py-2.5 rounded-xl flex items-center gap-3 text-sm font-medium text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                            <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                                x-bind:class="tab === '{{ $tabItem['key'] }}' ? 'bg-primary text-white' : 'bg-slate-100 text-muted'">
                                <x-icon :name="$tabItem['icon']" class="w-4 h-4" />
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate">{{ $tabItem['label'] }}</span>
                                <span class="block text-[11px] font-normal text-muted truncate">{{ $tabItem['sub'] }}</span>
                            </span>
                        </button>
                    @endforeach
                </nav>
            </aside>

            <div class="lg:col-span-9 min-w-0 space-y-5">

                {{-- TAB MENU MOBILE --}}
                <div role="tablist" aria-label="Menu profil mobile"
                    class="lg:hidden bg-white rounded-card border border-slate-100 shadow-card p-1.5 grid grid-cols-5 gap-1">
                    @foreach ($tabs as $tabItem)
                        <button type="button" x-on:click="tab = '{{ $tabItem['key'] }}'"
                            x-bind:class="tab === '{{ $tabItem['key'] }}' ? 'bg-primary text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50 hover:text-navy'"
                            x-bind:aria-selected="tab === '{{ $tabItem['key'] }}' ? 'true' : 'false'"
                            aria-label="{{ $tabItem['label'] }}"
                            class="min-h-14 px-1 py-2 rounded-xl flex flex-col items-center justify-center gap-1 text-[11px] font-headline font-semibold leading-none transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                            <x-icon :name="$tabItem['icon']" class="w-4 h-4 shrink-0" />
                            <span>{{ $tabItem['short'] ?? $tabItem['label'] }}</span>
                        </button>
                    @endforeach
                </div>

                {{-- ================= DATA DIRI ================= --}}
                <section x-show="tab === 'data-diri'" class="space-y-5">
                    <div class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4 mb-5">
                            <div>
                                <h2 class="font-headline text-lg sm:text-xl font-bold text-navy">Data Diri &amp; Profil Fisik</h2>
                                <p class="mt-1 text-xs sm:text-sm text-muted">Ringkasan informasi fisik yang dipakai untuk menghitung BMI dan menyusun program latihanmu.</p>
                            </div>
                            <x-button href="{{ route('onboarding.show') }}" variant="outline" size="sm">
                                <x-icon name="pencil" class="w-4 h-4" />
                                Perbarui Data
                            </x-button>
                        </div>

                        <dl class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                                <dt class="text-[11px] font-medium text-muted">Nama Lengkap</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-navy break-words">{{ $user->name }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                                <dt class="text-[11px] font-medium text-muted">Email</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-navy break-all">{{ $user->email }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                                <dt class="text-[11px] font-medium text-muted">Jenis Kelamin</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-navy">{{ $genderLabel }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                                <dt class="text-[11px] font-medium text-muted">Tanggal Lahir</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-navy">{{ $birthDateText }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                                <dt class="text-[11px] font-medium text-muted">Usia</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-navy">{{ $profile?->age ? $profile->age . ' tahun' : '-' }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                                <dt class="text-[11px] font-medium text-muted">Tinggi Badan</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-navy">{{ $profile?->height_cm ? $formatNumber($profile->height_cm, 0) . ' cm' : '-' }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                                <dt class="text-[11px] font-medium text-muted">Berat Saat Ini</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-navy">{{ $profile?->current_weight_kg ? $formatNumber($profile->current_weight_kg, 1) . ' kg' : '-' }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                                <dt class="text-[11px] font-medium text-muted">Target Berat Badan</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-navy">{{ $profile?->target_weight_kg ? $formatNumber($profile->target_weight_kg, 1) . ' kg' : '-' }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                                <dt class="text-[11px] font-medium text-muted">Target Waktu</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-navy">{{ $profile?->target_weeks ? $profile->target_weeks . ' minggu' : '-' }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5 sm:col-span-2 xl:col-span-1">
                                <dt class="text-[11px] font-medium text-muted">Aktivitas Harian</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-navy">{{ $activityLabels[$profile?->activity_level] ?? '-' }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5 sm:col-span-2">
                                <dt class="text-[11px] font-medium text-muted">Tingkat Kebugaran</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-navy">{{ $fitnessLabels[$profile?->fitness_level] ?? '-' }}</dd>
                            </div>
                        </dl>

                        <div class="mt-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 p-4 rounded-xl bg-primary/5 border border-primary/15">
                            <div class="flex items-start gap-2.5 text-xs sm:text-sm text-slate-700">
                                <x-icon name="info" class="w-4.5 h-4.5 text-primary-dark shrink-0 mt-0.5" />
                                <p>Data fisik awal berasal dari wizard onboarding. Perbarui lewat tombol <strong>Perbarui Data</strong>, atau catat penimbangan terbaru di halaman Progres.</p>
                            </div>
                            <a href="{{ route('progress') }}"
                                class="shrink-0 min-h-11 inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-button text-xs font-bold text-primary-dark hover:bg-primary/10 transition">
                                Buka Progres
                                <x-icon name="arrow-right" class="w-4 h-4" />
                            </a>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
                        {{-- KARTU BMI --}}
                        <div class="bg-white rounded-card border border-primary/20 shadow-card p-5 sm:p-6 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-9 h-9 rounded-xl bg-primary/10 text-primary-dark flex items-center justify-center">
                                        <x-icon name="activity" class="w-4.5 h-4.5" />
                                    </span>
                                    <div>
                                        <h2 class="font-headline text-base font-bold text-navy">Kartu BMI Terkini</h2>
                                        <p class="text-[11px] text-muted">Berdasarkan tinggi &amp; berat di profilmu</p>
                                    </div>
                                </div>
                                @if ($bmiData)
                                    <x-badge :tone="$bmiBadgeTone" dot>{{ $bmiCategory }}</x-badge>
                                @endif
                            </div>

                            @if ($bmiData)
                                <div class="flex flex-wrap items-center justify-between gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-100">
                                    <div>
                                        <span class="text-[11px] uppercase tracking-wider text-muted">Skor BMI</span>
                                        <div class="flex items-baseline gap-1.5 mt-0.5">
                                            <span class="font-headline text-4xl sm:text-5xl font-extrabold text-navy tracking-tight">{{ $formatNumber($bmiData['bmi'] ?? null) }}</span>
                                            <span class="text-xs text-muted">kg/m&sup2;</span>
                                        </div>
                                    </div>
                                    <div class="text-left sm:text-right">
                                        <span class="block text-[11px] text-muted">Rentang Berat Ideal</span>
                                        <span class="block text-sm font-bold text-primary-dark">
                                            {{ $formatNumber($bmiData['min_ideal_weight'] ?? null) }} – {{ $formatNumber($bmiData['max_ideal_weight'] ?? null) }} kg
                                        </span>
                                    </div>
                                </div>

                                <div class="space-y-2 pt-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[11px] text-muted">Rentang Standar Asia-Pasifik</span>
                                        <span class="text-[11px] font-medium text-primary-dark">Skala 14 – 34</span>
                                    </div>
                                    <div class="relative pt-7">
                                        <div class="absolute top-0 -translate-x-1/2 flex flex-col items-center transition-all duration-300 pointer-events-none"
                                            style="left: {{ $bmiMarkerLeft }}%">
                                            <span class="px-2 py-0.5 rounded bg-navy text-white text-[10px] leading-tight font-bold whitespace-nowrap shadow-md">
                                                Kamu ({{ $formatNumber($bmiData['bmi'] ?? null) }})
                                            </span>
                                            <div class="w-0 h-0 border-x-4 border-x-transparent border-t-4 border-t-navy"></div>
                                        </div>
                                        <div class="h-3 w-full rounded-full flex overflow-hidden shadow-inner" role="img" aria-label="Gauge kategori BMI: Kurus, Normal, Gemuk, Obesitas">
                                            <div class="h-full bg-bmi-kurus" style="width: 22.5%" title="Kurus (< 18.5)"></div>
                                            <div class="h-full bg-bmi-normal" style="width: 32.5%" title="Normal (18.5 – 25.0)"></div>
                                            <div class="h-full bg-bmi-gemuk" style="width: 10%" title="Gemuk (25.1 – 27.0)"></div>
                                            <div class="h-full bg-bmi-obesitas" style="width: 35%" title="Obesitas (> 27.0)"></div>
                                        </div>
                                        <div class="grid grid-cols-4 text-center mt-2 text-[10px] text-muted gap-1">
                                            <div><span class="block font-semibold text-sky-600">Kurus</span>&lt; 18.5</div>
                                            <div><span class="block font-semibold text-emerald-600">Normal</span>18.5–25.0</div>
                                            <div><span class="block font-semibold text-amber-600">Gemuk</span>25.1–27.0</div>
                                            <div><span class="block font-semibold text-rose-600">Obesitas</span>&gt; 27.0</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="p-3.5 rounded-xl bg-slate-50 border-l-4 border-primary">
                                    <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">{{ $bmiData['advice'] ?? '-' }}</p>
                                </div>

                                <x-bmi-note />

                                <div class="pt-1">
                                    <x-button href="{{ route('bmi') }}" variant="outline" size="sm" class="w-full">
                                        <x-icon name="scale" class="w-4 h-4" />
                                        Hitung Ulang di Kalkulator BMI
                                    </x-button>
                                </div>
                            @else
                                <x-empty-state title="BMI belum tersedia" icon="activity"
                                    text="Lengkapi tinggi badan dan berat badan di onboarding untuk melihat kartu BMI dan rentang berat idealmu.">
                                    <x-slot:actions>
                                        <x-button href="{{ route('onboarding.show') }}" variant="primary" size="sm">Isi Data Diri</x-button>
                                    </x-slot:actions>
                                </x-empty-state>
                            @endif
                        </div>

                        {{-- RIWAYAT MINI --}}
                        <div class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-9 h-9 rounded-xl bg-accent/10 text-accent flex items-center justify-center">
                                        <x-icon name="clock" class="w-4.5 h-4.5" />
                                    </span>
                                    <div>
                                        <h2 class="font-headline text-base font-bold text-navy">Riwayat Berat Terbaru</h2>
                                        <p class="text-[11px] text-muted">4 catatan penimbangan terakhir</p>
                                    </div>
                                </div>
                                <a href="{{ route('progress') }}"
                                    class="min-h-11 inline-flex items-center gap-1 text-xs font-bold text-primary-dark hover:underline">
                                    Lihat semua
                                    <x-icon name="chevron-right" class="w-3.5 h-3.5" />
                                </a>
                            </div>

                            @forelse ($bodyLogs as $log)
                                @php
                                    $logDate = $log->log_date ?? null;
                                    $logDateText = $logDate instanceof \Carbon\CarbonInterface
                                        ? $logDate->translatedFormat('d M Y')
                                        : ($logDate ? \Carbon\Carbon::parse($logDate)->translatedFormat('d M Y') : '-');
                                    $logBmiTone = $bmiToneFor($log->bmi_value ?? null);
                                @endphp
                                <div class="flex items-start justify-between gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                            <span class="text-sm font-bold text-navy">{{ $formatNumber($log->weight_kg ?? null) }} kg</span>
                                            @if (($log->bmi_value ?? null) !== null)
                                                <x-badge :tone="$logBmiTone">BMI {{ $formatNumber($log->bmi_value) }}</x-badge>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 text-[11px] text-muted">{{ $logDateText }}</p>
                                        @if (! empty($log->notes))
                                            <p class="mt-1 text-xs text-slate-600 line-clamp-2">{{ $log->notes }}</p>
                                        @endif
                                    </div>
                                    <div class="w-9 h-9 rounded-lg bg-white border border-slate-200 text-primary-dark flex items-center justify-center shrink-0">
                                        <x-icon name="scale" class="w-4 h-4" />
                                    </div>
                                </div>
                            @empty
                                <x-empty-state title="Belum ada riwayat berat" icon="scale"
                                    text="Catat penimbangan pertamamu di halaman Progres agar perubahan berat badan bisa dipantau." />
                            @endforelse
                        </div>
                    </div>
                </section>

                {{-- ================= TUJUAN & TARGET ================= --}}
                <section x-show="tab === 'tujuan'" x-cloak
                    class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6">
                    <div class="border-b border-slate-100 pb-4 mb-6">
                        <h2 class="font-headline text-lg sm:text-xl font-bold text-navy">Tujuan &amp; Target Latihan</h2>
                        <p class="mt-1 text-xs sm:text-sm text-muted">Pilih fokus utama dan target yang realistis. Kamu bisa mengubahnya kapan saja mengikuti perkembangan tubuhmu.</p>
                    </div>

                    <form method="POST" action="{{ route('profile.goal.update') }}" class="space-y-6"
                        x-data="{ loading: false, goalType: 'lose_weight' }"
                        x-init="goalType = $el.dataset.goalType || 'lose_weight'"
                        data-goal-type="{{ $profileGoal }}"
                        x-on:submit="loading = true">
                        @csrf
                        @method('PATCH')

                        <div>
                            <span class="block text-sm font-medium text-navy mb-2">Tujuan Utama <span class="text-danger" aria-hidden="true">*</span></span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
                                @foreach ($goalOptions as $value => $option)
                                    <label class="relative cursor-pointer block">
                                        <input type="radio" name="goal_type" value="{{ $value }}" class="peer sr-only"
                                            x-model="goalType" @checked($profileGoal === $value) required>
                                        <span class="block h-full p-4 rounded-2xl border-2 border-slate-200 bg-white transition peer-checked:border-primary peer-checked:bg-primary/5 peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-primary/50 hover:border-primary/50">
                                            <span class="w-10 h-10 rounded-xl flex items-center justify-center mb-3 transition"
                                                x-bind:class="goalType === '{{ $value }}' ? 'bg-primary/15 text-primary-dark' : 'bg-slate-100 text-muted'">
                                                <x-icon :name="$option['icon']" class="w-5 h-5" />
                                            </span>
                                            <span class="block font-headline font-bold text-sm text-navy mb-1">{{ $option['label'] }}</span>
                                            <span class="block text-xs text-muted leading-relaxed">{{ $option['desc'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('goal_type')
                                <p class="mt-2 flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50/70 p-4 sm:p-5 rounded-2xl border border-slate-100">
                            <div>
                                <label for="target_weight_kg" class="block mb-1.5 text-sm font-medium text-navy">Target Berat Badan</label>
                                <div class="relative">
                                    <input id="target_weight_kg" name="target_weight_kg" type="number" min="20" max="300" step="0.1" inputmode="decimal"
                                        value="{{ $profileTargetWeight }}" placeholder="contoh: 60"
                                        class="w-full h-11 px-4 pr-14 text-sm text-navy rounded-button bg-white border transition placeholder:text-muted/60 focus:outline-none
                                        {{ $errors->has('target_weight_kg') ? 'border-danger focus:border-danger focus:ring-2 focus:ring-danger/20' : 'border-slate-300 focus:border-primary focus:ring-2 focus:ring-primary/20' }}">
                                    <span class="absolute right-3 top-1/2 -translate-y-1/2 px-2 py-1 rounded-md bg-slate-100 text-[11px] font-bold text-muted">kg</span>
                                </div>
                                <p class="mt-1.5 text-xs text-muted">Isi sesuai kondisi tubuhmu, antara 20 sampai 300 kg.</p>
                                @error('target_weight_kg')
                                    <p class="mt-1.5 flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="target_weeks" class="block mb-1.5 text-sm font-medium text-navy">Target Waktu Pencapaian</label>
                                <div class="relative">
                                    <input id="target_weeks" name="target_weeks" type="number" min="1" max="52" step="1" inputmode="numeric"
                                        value="{{ $profileTargetWeeks }}" placeholder="contoh: 8"
                                        class="w-full h-11 px-4 pr-20 text-sm text-navy rounded-button bg-white border transition placeholder:text-muted/60 focus:outline-none
                                        {{ $errors->has('target_weeks') ? 'border-danger focus:border-danger focus:ring-2 focus:ring-danger/20' : 'border-slate-300 focus:border-primary focus:ring-2 focus:ring-primary/20' }}">
                                    <span class="absolute right-3 top-1/2 -translate-y-1/2 px-2 py-1 rounded-md bg-slate-100 text-[11px] font-bold text-muted">minggu</span>
                                </div>
                                <p class="mt-1.5 text-xs text-muted">Target 1 sampai 52 minggu. Laju aman sekitar 0,25–0,75 kg per minggu.</p>
                                @error('target_weeks')
                                    <p class="mt-1.5 flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-select name="activity_level" label="Aktivitas Fisik Harian" :options="$activityLabels"
                                :value="$profileActivity" required />
                            <x-select name="fitness_level" label="Tingkat Kebugaran Saat Ini" :options="$fitnessLabels"
                                :value="$profileFitness" required />
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2 border-t border-slate-100">
                            <p class="text-xs text-muted">Perubahan berlaku untuk rekomendasi dan program latihan berikutnya.</p>
                            <x-submit-button variant="primary" size="md" loading-text="Menyimpan...">
                                <x-icon name="save" class="w-4 h-4" />
                                Simpan Tujuan &amp; Target
                            </x-submit-button>
                        </div>
                    </form>
                </section>

                {{-- ================= ALAT LATIHAN ================= --}}
                <section x-show="tab === 'alat'" x-cloak
                    class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6">
                    <div class="border-b border-slate-100 pb-4 mb-6">
                        <h2 class="font-headline text-lg sm:text-xl font-bold text-navy">Alat Latihan yang Kamu Miliki</h2>
                        <p class="mt-1 text-xs sm:text-sm text-muted">Pilih peralatan yang benar-benar tersedia di rumah atau tempat latihanmu. Rekomendasi gerakan akan menyesuaikan pilihan ini.</p>
                    </div>

                    <form method="POST" action="{{ route('profile.equipment.update') }}" class="space-y-5"
                        x-data="{ loading: false }" x-on:submit="loading = true">
                        @csrf
                        @method('PATCH')

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-sm font-semibold text-navy">Pilih Alat Latihan</span>
                            <span class="px-3 py-1 rounded-full bg-slate-100 text-muted text-[11px] font-semibold">Bisa pilih lebih dari 1</span>
                        </div>

                        <div class="flex flex-wrap gap-2.5">
                            @foreach ($equipmentList as $tool)
                                <x-chip name="equipped_tools" :value="$tool"
                                    :checked="in_array($tool, $selectedTools, true)">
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
                            <p>Jika kamu tidak memilih alat apa pun, sistem akan menganggapmu berlatih dengan <strong>Tanpa Alat (Bodyweight)</strong>. Pilihan alat hanya memengaruhi jenis gerakan yang direkomendasikan.</p>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2 border-t border-slate-100">
                            <p class="text-xs text-muted">Perubahan alat langsung dipakai saat kamu membuka rekomendasi latihan.</p>
                            <x-submit-button variant="primary" size="md" loading-text="Menyimpan...">
                                <x-icon name="save" class="w-4 h-4" />
                                Simpan Alat Latihan
                            </x-submit-button>
                        </div>
                    </form>
                </section>

                {{-- ================= KONDISI TUBUH ================= --}}
                <section x-show="tab === 'kondisi'" x-cloak
                    class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6">
                    <div class="border-b border-slate-100 pb-4 mb-6">
                        <h2 class="font-headline text-lg sm:text-xl font-bold text-navy">Kondisi Tubuh &amp; Keamanan Latihan</h2>
                        <p class="mt-1 text-xs sm:text-sm text-muted">Pilih kondisi yang perlu diperhatikan agar gerakan berisiko tinggi otomatis disaring dari rekomendasi untukmu.</p>
                    </div>

                    <form method="POST" action="{{ route('profile.conditions.update') }}" class="space-y-5"
                        x-data="{ loading: false, conditions: [] }"
                        x-init="conditions = JSON.parse($el.dataset.selectedConditions || '[]')"
                        data-selected-conditions="{{ json_encode($selectedConditions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                        x-on:submit="loading = true">
                        @csrf
                        @method('PATCH')

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-sm font-semibold text-navy">Kondisi yang Perlu Diperhatikan</span>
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
                            <p>Jika kamu memilih <strong>Tidak Ada Keluhan</strong>, semua gerakan yang tersedia tetap bisa direkomendasikan. Konsultasikan kondisi kesehatanmu ke tenaga medis sebelum memulai program baru bila ragu.</p>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2 border-t border-slate-100">
                            <p class="text-xs text-muted">Pilihan kondisi memengaruhi filter gerakan aman di halaman rekomendasi.</p>
                            <x-submit-button variant="primary" size="md" loading-text="Menyimpan...">
                                <x-icon name="save" class="w-4 h-4" />
                                Simpan Kondisi Tubuh
                            </x-submit-button>
                        </div>
                    </form>
                </section>

                {{-- ================= AKUN ================= --}}
                <section x-show="tab === 'akun'" x-cloak class="space-y-5">

                    @unless ($hasPassword)
                        <div class="rounded-card border border-primary/20 bg-primary/5 p-5 sm:p-6" role="note">
                            <div class="flex items-start gap-3">
                                <span class="w-9 h-9 rounded-xl bg-primary/10 text-primary-dark flex items-center justify-center shrink-0" aria-hidden="true">
                                    <x-icon name="info" class="w-5 h-5" />
                                </span>
                                <div class="min-w-0">
                                    <h2 class="font-headline text-base sm:text-lg font-bold text-navy">Akun ini masuk lewat {{ $linkedSocialProvidersText }}</h2>
                                    <p class="mt-1.5 text-xs sm:text-sm text-muted leading-relaxed">
                                        Akun ini belum memiliki kata sandi. Untuk membuat atau mengatur kata sandi, gunakan fitur Lupa Password.
                                        Setelah kata sandi dibuat, kamu bisa kembali ke halaman ini untuk mengubahnya atau menghapus akun.
                                    </p>
                                    <a href="{{ route('password.request', ['email' => $user->email]) }}"
                                        class="mt-3 inline-flex min-h-11 items-center justify-center gap-2 px-4 py-2.5 rounded-button bg-primary-dark text-white text-sm font-headline font-semibold hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 focus-visible:ring-offset-2 transition">
                                        <x-icon name="mail" class="w-4 h-4" />
                                        Atur kata sandi lewat Lupa Password
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endunless

                    {{-- Informasi akun --}}
                    <div class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6">
                        <div class="border-b border-slate-100 pb-4 mb-5">
                            <h2 class="font-headline text-lg sm:text-xl font-bold text-navy">Informasi Akun</h2>
                            <p class="mt-1 text-xs sm:text-sm text-muted">Perbarui nama lengkap dan alamat email yang dipakai untuk masuk ke BugarKu.</p>
                        </div>

                        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4"
                            x-data="{ loading: false }" x-on:submit="loading = true">
                            @csrf
                            @method('PATCH')

                            <x-input name="name" label="Nama Lengkap" type="text" :value="$user->name"
                                placeholder="contoh: Rian Pratama" required autocomplete="name" />

                            <x-input name="email" label="Alamat Email" type="email" :value="$user->email"
                                placeholder="nama@email.com" required autocomplete="username"
                                hint="Jika kamu mengganti email, verifikasi email baru mungkin diperlukan." />

                            @if (session('status') === 'profile-updated')
                                <p class="text-xs font-medium text-primary-dark">Profil berhasil diperbarui.</p>
                            @endif

                            <div class="flex justify-end pt-2 border-t border-slate-100">
                                <x-submit-button variant="primary" size="md" loading-text="Menyimpan...">
                                    <x-icon name="save" class="w-4 h-4" />
                                    Simpan Informasi Akun
                                </x-submit-button>
                            </div>
                        </form>
                    </div>

                    {{-- Ubah kata sandi --}}
                    <div class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6">
                        <div class="border-b border-slate-100 pb-4 mb-5">
                            <h2 class="font-headline text-lg sm:text-xl font-bold text-navy">Ubah Kata Sandi</h2>
                            <p class="mt-1 text-xs sm:text-sm text-muted">Gunakan kata sandi yang kuat dan tidak dipakai di akun lain. Minimal 8 karakter.</p>
                        </div>

                        @if ($hasPassword)
                            <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4"
                                x-data="{ loading: false }" x-on:submit="loading = true">
                                @csrf
                                @method('PATCH')

                                <x-password-input name="current_password" label="Kata Sandi Saat Ini"
                                    placeholder="Masukkan kata sandi saat ini" required autocomplete="current-password" />

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <x-password-input name="password" label="Kata Sandi Baru"
                                        placeholder="Minimal 8 karakter" hint="Kombinasikan huruf, angka, dan simbol."
                                        required autocomplete="new-password" />
                                    <x-password-input name="password_confirmation" label="Konfirmasi Kata Sandi Baru"
                                        placeholder="Ulangi kata sandi baru" required autocomplete="new-password" />
                                </div>

                                <div class="flex justify-end pt-2 border-t border-slate-100">
                                    <x-submit-button variant="primary" size="md" loading-text="Mengubah...">
                                        <x-icon name="lock" class="w-4 h-4" />
                                        Perbarui Kata Sandi
                                    </x-submit-button>
                                </div>
                            </form>
                        @else
                            <p class="text-xs sm:text-sm text-muted leading-relaxed">
                                Form ubah kata sandi aktif setelah kamu membuat kata sandi melalui tautan Lupa Password di atas.
                            </p>
                        @endif
                    </div>

                    {{-- Hapus akun --}}
                    <div class="bg-white rounded-card border border-danger/30 shadow-card p-5 sm:p-6">
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                            <div class="max-w-2xl">
                                <div class="flex items-center gap-2 text-danger">
                                    <x-icon name="trash" class="w-4.5 h-4.5" />
                                    <h2 class="font-headline text-lg sm:text-xl font-bold">Hapus Akun</h2>
                                </div>
                                <p class="mt-1.5 text-xs sm:text-sm text-muted leading-relaxed">
                                    Menghapus akun bersifat permanen. Profil, program latihan, riwayat latihan, dan catatan berat badanmu
                                    akan ikut terhapus dan tidak bisa dikembalikan.
                                </p>
                            </div>
                        </div>

                        @if ($hasPassword)
                            @if ($errors->userDeletion->has('password'))
                                <div class="mt-4 rounded-xl border border-danger/30 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-800" role="alert">
                                    <p class="font-semibold">Akun belum dapat dihapus.</p>
                                    <p class="mt-0.5">Kata sandi yang kamu masukkan tidak sesuai. Silakan coba lagi.</p>
                                </div>
                            @endif

                            <div class="mt-5 pt-4 border-t border-slate-100">
                                <x-confirm-delete :action="route('profile.destroy')" method="DELETE"
                                    title="Hapus Akun Permanen?"
                                    confirm-text="Hapus Akun Saya"
                                    text="Seluruh data profil, program latihan, riwayat, dan catatan berat badanmu akan dihapus permanen dan tidak dapat dikembalikan."
                                    :open="$errors->userDeletion->has('password')">
                                    <x-slot:trigger>
                                        <x-button type="button" variant="danger" size="md">
                                            <x-icon name="trash" class="w-4 h-4" />
                                            Hapus Akun Saya
                                        </x-button>
                                    </x-slot:trigger>

                                    <x-slot:fields>
                                        <x-password-input name="password" id="delete-password" label="Konfirmasi Kata Sandi"
                                            placeholder="Masukkan kata sandi akunmu"
                                            :error="$errors->userDeletion->first('password')"
                                            hint="Masukkan kata sandi saat ini untuk mengonfirmasi penghapusan akun."
                                            required autocomplete="current-password" />
                                    </x-slot:fields>
                                </x-confirm-delete>
                            </div>
                        @else
                            <p class="mt-5 pt-4 border-t border-slate-100 text-xs sm:text-sm text-muted leading-relaxed">
                                Penghapusan akun memerlukan kata sandi. Atur kata sandi terlebih dahulu melalui Lupa Password, lalu kembali ke halaman ini.
                            </p>
                        @endif
                    </div>
                </section>

            </div>
        </div>
    </div>
</x-app-layout>
