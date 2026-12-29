@php
    $user = $user ?? auth()->user();
    $profile = $profile ?? null;
    $userPlans = $userPlans ?? collect();

    $toCollection = function ($value) {
        if (is_object($value) && method_exists($value, 'getCollection')) {
            return $value->getCollection();
        }
        if ($value instanceof \Illuminate\Support\Collection) {
            return $value;
        }
        return collect($value ?? []);
    };

    $optionName = function ($item) {
        if (is_object($item)) {
            return trim((string) ($item->name ?? ''));
        }
        if (is_array($item)) {
            return trim((string) ($item['name'] ?? ''));
        }
        return trim((string) $item);
    };

    $safeExercises = $toCollection($safeExercises ?? []);
    $excludedExercises = $toCollection($excludedExercises ?? []);
    $userPlans = $toCollection($userPlans);
    $favoriteIds = array_map('intval', (array) ($favoriteIds ?? []));

    $userTools = array_values(array_filter(array_map(
        fn ($tool) => is_string($tool) ? trim($tool) : '',
        (array) ($userTools ?? [])
    ), fn ($tool) => $tool !== ''));

    $userConditions = array_values(array_filter(array_map(
        fn ($condition) => is_string($condition) ? trim($condition) : '',
        (array) ($userConditions ?? [])
    ), fn ($condition) => $condition !== ''));

    $equipmentNames = $toCollection($equipmentList ?? [])->map($optionName)->filter()->unique()->values();
    if ($equipmentNames->isEmpty()) {
        $equipmentNames = collect([
            'Tanpa Alat',
            'Dumbbell Ringan (1-3 kg)',
            'Matras Olahraga',
            'Resistance Band',
            'Kursi Kokoh',
            'Gym Lengkap',
        ]);
    }
    foreach ($userTools as $tool) {
        if (! $equipmentNames->contains($tool)) {
            $equipmentNames->push($tool);
        }
    }

    $conditionNames = $toCollection($conditionsList ?? [])->map($optionName)->filter()->unique()->values();
    if ($conditionNames->isEmpty()) {
        $conditionNames = collect([
            'Bebas Tekanan Lutut (Knee-Friendly)',
            'Ramah Punggung Bawah (Lower Back Safe)',
            'Ramah Pergelangan Tangan (Wrist Safe)',
            'Bebas Hentakan Tinggi (Low Impact)',
        ]);
    }
    foreach ($userConditions as $condition) {
        if (! $conditionNames->contains($condition)) {
            $conditionNames->push($condition);
        }
    }

    $muscleFilter = trim((string) request('muscle', ''));
    $levelFilter = trim((string) request('level', ''));
    $durationFilter = max(0, (int) request('duration', 0));

    $levelLabels = [
        'beginner' => 'Pemula',
        'intermediate' => 'Menengah',
        'advanced' => 'Lanjut',
    ];
    $levelTones = [
        'beginner' => 'green',
        'intermediate' => 'yellow',
        'advanced' => 'red',
    ];
    $goalLabels = [
        'lose_weight' => 'Turun Berat Badan',
        'build_muscle' => 'Bentuk Otot',
        'stamina' => 'Stamina',
        'maintain' => 'Jaga Kebugaran',
    ];

    $muscleOptions = $safeExercises->concat($excludedExercises)
        ->map(fn ($exercise) => trim((string) ($exercise->primary_muscle ?? '')))
        ->filter()
        ->unique()
        ->values();
    if ($muscleOptions->isEmpty()) {
        $muscleOptions = collect(['Dada & Lengan', 'Punggung & Core', 'Kaki & Paha', 'Perut & Kardio']);
    }
    $muscleOptions = $muscleOptions->take(10)->values();

    $estimateMinutes = function ($exercise) {
        $sets = max(1, (int) ($exercise->sets_default ?? 3));
        $seconds = max(15, (int) ($exercise->duration_seconds ?? 45));
        return max(1, (int) ceil($sets * ($seconds + 45) / 60));
    };

    if ($durationFilter > 0) {
        $safeExercises = $safeExercises
            ->filter(fn ($exercise) => $estimateMinutes($exercise) <= $durationFilter)
            ->values();
        $excludedExercises = $excludedExercises
            ->filter(fn ($exercise) => $estimateMinutes($exercise) <= $durationFilter)
            ->values();
    }

    $perPage = 6;
    $currentPage = \Illuminate\Pagination\Paginator::resolveCurrentPage('page');
    $safePaginator = new \Illuminate\Pagination\LengthAwarePaginator(
        $safeExercises->forPage($currentPage, $perPage)->values(),
        $safeExercises->count(),
        $perPage,
        $currentPage,
        [
            'path' => request()->url(),
            'query' => request()->query(),
        ]
    );

    $shortCondition = function ($condition) {
        $lower = strtolower((string) $condition);
        if (str_contains($lower, 'lutut') || str_contains($lower, 'knee')) return 'Lutut';
        if (str_contains($lower, 'punggung') || str_contains($lower, 'back')) return 'Punggung';
        if (str_contains($lower, 'pergelangan') || str_contains($lower, 'wrist')) return 'Pergelangan';
        if (str_contains($lower, 'hentakan') || str_contains($lower, 'impact')) return 'Hentakan';
        if (str_contains($lower, 'bahu') || str_contains($lower, 'shoulder')) return 'Bahu';
        if (str_contains($lower, 'sesak') || str_contains($lower, 'napas')) return 'Pernapasan';
        $label = trim(preg_replace('/\s*\(.*?\)\s*/', '', (string) $condition));
        return $label !== '' ? \Illuminate\Support\Str::limit($label, 18, '') : 'Sendi';
    };

    $badgeConditions = $userConditions !== [] ? $userConditions : ['Sendi'];

    $activeFilterCount = 0;
    if ($userTools !== []) $activeFilterCount++;
    if ($userConditions !== []) $activeFilterCount++;
    if ($muscleFilter !== '') $activeFilterCount++;
    if ($levelFilter !== '') $activeFilterCount++;
    if ($durationFilter > 0) $activeFilterCount++;

    $filterData = [
        'formAction' => request()->url(),
        'equipmentNames' => $equipmentNames,
        'conditionNames' => $conditionNames,
        'userTools' => $userTools,
        'userConditions' => $userConditions,
        'muscleOptions' => $muscleOptions,
        'muscleFilter' => $muscleFilter,
        'levelFilter' => $levelFilter,
        'durationFilter' => $durationFilter,
        'levelLabels' => $levelLabels,
    ];
@endphp

<x-app-layout title="Rekomendasi Latihan">
    <div class="space-y-5"
        x-data="{
            pickerOpen: false,
            selectedId: null,
            selectedName: '',
            openPicker(el) {
                this.selectedId = el.dataset.exerciseId || '';
                this.selectedName = el.dataset.exerciseName || 'Latihan';
                this.pickerOpen = true;
            },
            closePicker() {
                this.pickerOpen = false;
            }
        }"
        x-on:keydown.escape.window="if (pickerOpen) closePicker()">

        <x-page-header title="Rekomendasi Latihan"
            subtitle="Gerakan ramah sendi yang disaring otomatis sesuai alat dan kondisi tubuhmu.">
            <x-slot:actions>
                <x-button href="{{ route('exercises.index') }}" variant="primary" size="md">
                    <x-icon name="list" class="w-4 h-4" />
                    Semua Gerakan
                </x-button>
                <x-button href="{{ route('programs.index') }}" variant="outline" size="md">
                    <x-icon name="dumbbell" class="w-4 h-4" />
                    Program Saya
                </x-button>
            </x-slot:actions>
        </x-page-header>

        {{-- BANNER PENYARINGAN --}}
        <section class="relative overflow-hidden rounded-card border border-primary/20 bg-gradient-to-br from-primary/10 via-white to-white shadow-card p-5 sm:p-6"
            aria-label="Ringkasan penyaringan otomatis">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                <div class="flex items-start gap-3 min-w-0">
                    <span class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-primary text-white flex items-center justify-center shrink-0 shadow-sm">
                        <x-icon name="shield" class="w-5 h-5" />
                    </span>
                    <div class="min-w-0">
                        <h2 class="font-headline font-bold text-navy text-base sm:text-lg leading-snug">
                            Latihan ini sudah disaring sesuai alat dan kondisimu
                        </h2>
                        <p class="mt-1 text-xs sm:text-sm text-muted leading-relaxed">
                            Gerakan yang membutuhkan alat lain atau kurang aman untuk kondisi tubuhmu dipindahkan ke bagian
                            &ldquo;Disembunyikan&rdquo; di bawah daftar.
                        </p>
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @forelse ($userTools as $tool)
                                <x-badge tone="gray" wrap>
                                    <x-icon name="dumbbell" class="w-3.5 h-3.5 shrink-0" />
                                    <span class="min-w-0 break-words">{{ $tool }}</span>
                                </x-badge>
                            @empty
                                <x-badge tone="gray">
                                    <x-icon name="dumbbell" class="w-3.5 h-3.5" />
                                    Tanpa Alat
                                </x-badge>
                            @endforelse
                            @foreach ($userConditions as $condition)
                                <x-badge tone="green" wrap>
                                    <x-icon name="shield" class="w-3.5 h-3.5 shrink-0" />
                                    <span class="min-w-0 break-words">{{ $condition }}</span>
                                </x-badge>
                            @endforeach
                        </div>
                    </div>
                </div>
                <x-button href="{{ route('profile.edit', ['tab' => 'alat']) }}" variant="outline" size="md" class="shrink-0">
                    <x-icon name="settings" class="w-4 h-4" />
                    Ubah di Profil
                </x-button>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- FILTER DESKTOP --}}
            <aside class="hidden lg:block lg:col-span-4 xl:col-span-3 lg:sticky lg:top-24" aria-label="Filter rekomendasi">
                <section class="bg-white rounded-card border border-slate-100 shadow-card p-4 sm:p-5">
                    <div class="flex items-start gap-2.5 border-b border-slate-100 pb-4 mb-4">
                        <span class="w-9 h-9 rounded-xl bg-primary/10 text-primary-dark flex items-center justify-center shrink-0">
                            <x-icon name="filter" class="w-4.5 h-4.5" />
                        </span>
                        <div>
                            <h2 class="font-headline font-bold text-navy text-base">Filter Cerdas</h2>
                            <p class="text-[11px] text-muted leading-snug">Sesuaikan dengan alat &amp; kondisi terbaru.</p>
                        </div>
                    </div>
                    @include('recommendations._filters', array_merge($filterData, ['idPrefix' => 'desktop-filter']))
                </section>
            </aside>

            {{-- KONTEN UTAMA --}}
            <div class="lg:col-span-8 xl:col-span-9 min-w-0 space-y-5">
                {{-- FILTER MOBILE --}}
                <div class="lg:hidden" x-data="{ open: false }">
                    <button type="button" x-on:click="open = !open"
                        x-bind:aria-expanded="open ? 'true' : 'false'" aria-controls="mobile-filter-panel"
                        class="w-full min-h-12 px-4 py-2.5 rounded-button bg-white border border-slate-200 shadow-sm flex items-center justify-between gap-3 text-sm font-headline font-semibold text-navy transition hover:border-primary/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                        <span class="inline-flex items-center gap-2">
                            <x-icon name="filter" class="w-4.5 h-4.5 text-primary-dark" />
                            Filter Latihan
                            <span class="inline-flex items-center justify-center min-w-6 h-6 px-1.5 rounded-full bg-primary/10 text-primary-dark text-[11px] font-bold">
                                {{ $activeFilterCount }}
                            </span>
                        </span>
                        <x-icon name="chevron-down" class="w-5 h-5 text-muted transition-transform"
                            x-bind:class="open ? 'rotate-180' : ''" />
                    </button>
                    <div id="mobile-filter-panel" x-show="open" x-cloak class="mt-3">
                        <section class="bg-white rounded-card border border-slate-100 shadow-card p-4 sm:p-5">
                            @include('recommendations._filters', array_merge($filterData, ['idPrefix' => 'mobile-filter']))
                        </section>
                    </div>
                </div>

                {{-- DAFTAR LATIHAN AMAN --}}
                <section aria-label="Daftar latihan yang aman">
                    <div class="flex flex-wrap items-end justify-between gap-2 mb-3">
                        <div>
                            <h2 class="font-headline font-bold text-navy text-base sm:text-lg">Latihan Aman untukmu</h2>
                            <p class="mt-0.5 text-xs sm:text-sm text-muted">
                                @if ($safePaginator->total() > 0)
                                    Menampilkan {{ $safePaginator->firstItem() }}&ndash;{{ $safePaginator->lastItem() }}
                                    dari {{ $safePaginator->total() }} gerakan yang sesuai.
                                @else
                                    Belum ada gerakan yang lolos filter saat ini.
                                @endif
                            </p>
                        </div>
                    </div>

                    @if ($safePaginator->isEmpty())
                        <x-empty-state icon="dumbbell" title="Belum ada gerakan yang cocok"
                            text="Coba longgarkan filter alat, kondisi, atau durasi untuk melihat lebih banyak gerakan yang aman untukmu."
                            class="p-6 sm:p-10">
                            <x-slot:actions>
                                <x-button href="{{ request()->url() }}" variant="primary" size="md">
                                    <x-icon name="rotate-ccw" class="w-4 h-4" />
                                    Reset Filter
                                </x-button>
                                <x-button href="{{ route('profile.edit', ['tab' => 'kondisi']) }}" variant="outline" size="md">
                                    <x-icon name="user" class="w-4 h-4" />
                                    Perbarui Profil
                                </x-button>
                            </x-slot:actions>
                        </x-empty-state>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach ($safePaginator as $exercise)
                                @php
                                    $level = (string) ($exercise->difficulty ?? 'beginner');
                                    $tools = array_values(array_filter((array) ($exercise->required_tools ?? [])));
                                    $toolLabel = $tools !== [] ? implode(', ', $tools) : 'Tanpa Alat';
                                    $minutes = $estimateMinutes($exercise);
                                    $exerciseName = $exercise->name ?? 'Latihan';
                                    $detailUrl = route('exercises.show', $exercise);
                                @endphp
                                <article class="relative bg-white rounded-card border border-slate-100 shadow-card flex flex-col overflow-hidden">
                                    <x-favorite-button :exercise="$exercise"
                                        :favorited="in_array((int) ($exercise->getKey() ?? 0), $favoriteIds, true)"
                                        class="absolute top-3 right-3 z-10 shadow-sm" />
                                    <div class="p-4 sm:p-5 flex-1 flex flex-col items-center text-center">
                                        <a href="{{ $detailUrl }}"
                                            class="block w-full max-w-sm mx-auto rounded-2xl group focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                            aria-label="Lihat detail gerakan {{ $exerciseName }}">
                                            <x-exercise-cover :exercise="$exercise" ratio="aspect-video"
                                                class="group-hover:border-primary/50 transition" />
                                        </a>

                                        <div class="mt-3.5 flex flex-wrap items-center justify-center gap-1.5">
                                            <x-badge :tone="$levelTones[$level] ?? 'green'">
                                                {{ $levelLabels[$level] ?? 'Pemula' }}
                                            </x-badge>
                                            @if (! empty($exercise->category))
                                                <x-badge tone="gray">
                                                    <x-icon name="list" class="w-3 h-3" />
                                                    {{ $exercise->category }}
                                                </x-badge>
                                            @endif
                                        </div>

                                        <h3 class="mt-2 font-headline font-bold text-navy text-base sm:text-lg leading-snug">
                                            <a href="{{ $detailUrl }}" class="hover:text-primary-dark transition">{{ $exerciseName }}</a>
                                        </h3>
                                        <p class="mt-0.5 text-[11px] text-muted leading-snug">
                                            {{ $exercise->primary_muscle ?? 'Full Body' }}
                                        </p>

                                        @if (! empty($exercise->description))
                                            <p class="mt-2.5 text-xs sm:text-sm text-slate-600 leading-relaxed">
                                                {{ \Illuminate\Support\Str::limit((string) $exercise->description, 140) }}
                                            </p>
                                        @endif

                                        <div class="mt-3 flex flex-wrap justify-center gap-1.5">
                                            <x-badge tone="gray">
                                                <x-icon name="dumbbell" class="w-3.5 h-3.5" />
                                                {{ $toolLabel }}
                                            </x-badge>
                                            <x-badge tone="gray">
                                                <x-icon name="clock" class="w-3.5 h-3.5" />
                                                &plusmn; {{ $minutes }} menit
                                            </x-badge>
                                        </div>

                                        <div class="mt-2 flex flex-wrap justify-center gap-1.5" aria-label="Aman untuk kondisi">
                                            @foreach ($badgeConditions as $condition)
                                                <x-badge tone="green">
                                                    <x-icon name="shield" class="w-3.5 h-3.5" />
                                                    Aman untuk {{ $shortCondition($condition) }}
                                                </x-badge>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div class="px-4 pb-4 sm:px-5 sm:pb-5 flex flex-col gap-2">
                                        <x-button href="{{ $detailUrl }}" variant="outline" size="md" class="w-full">
                                            <x-icon name="eye" class="w-4 h-4" />
                                            Lihat Detail
                                        </x-button>
                                        <x-button type="button" variant="primary" size="md" class="w-full"
                                            x-on:click="openPicker($el)"
                                            data-exercise-id="{{ $exercise->id }}"
                                            data-exercise-name="{{ $exerciseName }}">
                                            <x-icon name="plus" class="w-4 h-4" />
                                            Tambah ke Program
                                        </x-button>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        @if ($safePaginator->hasPages())
                            {{ $safePaginator->links('recommendations._pagination') }}
                        @endif
                    @endif
                </section>

                {{-- DISEMBUNYIKAN --}}
                <section x-data="{ hiddenOpen: false }"
                    class="bg-white rounded-card border border-slate-100 shadow-card overflow-hidden"
                    aria-label="Gerakan yang disembunyikan">
                    <button type="button" x-on:click="hiddenOpen = !hiddenOpen"
                        x-bind:aria-expanded="hiddenOpen ? 'true' : 'false'" aria-controls="hidden-exercises-panel"
                        class="w-full min-h-14 px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3 text-left hover:bg-slate-50/70 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/50">
                        <span class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                                <x-icon name="info" class="w-4.5 h-4.5" />
                            </span>
                            <span class="min-w-0">
                                <span class="block font-headline font-bold text-navy text-sm sm:text-base">
                                    Disembunyikan ({{ $excludedExercises->count() }})
                                </span>
                                <span class="block text-[11px] sm:text-xs text-muted leading-snug">
                                    Gerakan yang tidak sesuai alat atau kondisi tubuhmu
                                </span>
                            </span>
                        </span>
                        <span class="flex items-center gap-2 shrink-0">
                            <span class="hidden sm:inline text-[11px] text-muted" x-text="hiddenOpen ? 'Sembunyikan' : 'Lihat daftar'"></span>
                            <x-icon name="chevron-down" class="w-5 h-5 text-muted transition-transform"
                                x-bind:class="hiddenOpen ? 'rotate-180' : ''" />
                        </span>
                    </button>

                    <div id="hidden-exercises-panel" x-show="hiddenOpen" x-cloak
                        class="border-t border-slate-100 p-4 sm:p-5">
                        @if ($excludedExercises->isEmpty())
                            <p class="text-xs sm:text-sm text-muted text-center py-2">
                                Tidak ada gerakan yang perlu disembunyikan untuk filter ini.
                            </p>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                @foreach ($excludedExercises as $exercise)
                                    @php
                                        $isConflict = (bool) ($exercise->is_conflict ?? false);
                                        $level = (string) ($exercise->difficulty ?? 'beginner');
                                        $reason = $exercise->exclude_reason ?? ($isConflict ? 'Hindari: kondisi tubuhmu' : 'Butuh: alat tambahan');
                                        $muscle = $exercise->primary_muscle ?? 'Full Body';
                                        $toolsLabel = \Illuminate\Support\Str::limit(
                                            implode(', ', array_values(array_filter((array) ($exercise->required_tools ?? [])))) ?: 'Tanpa Alat',
                                            40
                                        );
                                        $detailUrl = route('exercises.show', $exercise);
                                        $exerciseName = $exercise->name ?? 'Latihan';
                                    @endphp
                                    <article class="rounded-2xl border p-3.5 flex flex-col items-center text-center
                                        {{ $isConflict ? 'border-rose-200 bg-rose-50/50' : 'border-slate-200 bg-slate-50/70' }}">
                                        <a href="{{ $detailUrl }}"
                                            class="block w-full max-w-xs mx-auto rounded-xl group focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                            aria-label="Lihat detail gerakan {{ $exerciseName }}">
                                            <x-exercise-cover :exercise="$exercise" ratio="aspect-video" rounded="rounded-xl"
                                                icon-size="w-7 h-7" class="bg-white group-hover:border-primary/50 transition" />
                                        </a>
                                        <h4 class="mt-2.5 font-headline font-bold text-navy text-sm leading-snug">
                                            <a href="{{ $detailUrl }}" class="hover:text-primary-dark transition">{{ $exerciseName }}</a>
                                        </h4>
                                        <p class="mt-0.5 text-[11px] text-muted">
                                            {{ $muscle }} &middot; {{ $levelLabels[$level] ?? 'Pemula' }} &middot; {{ $toolsLabel }}
                                        </p>
                                        <div class="mt-2 flex flex-wrap justify-center gap-1.5">
                                            <x-badge :tone="$isConflict ? 'red' : 'yellow'">
                                                <x-icon :name="$isConflict ? 'info' : 'dumbbell'" class="w-3.5 h-3.5" />
                                                {{ $reason }}
                                            </x-badge>
                                        </div>
                                        <a href="{{ $detailUrl }}"
                                            class="mt-1 inline-flex items-center gap-1 min-h-11 px-2 rounded-lg text-xs font-semibold text-primary-dark hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                            <x-icon name="eye" class="w-4 h-4" />
                                            Lihat Detail
                                        </a>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            </div>
        </div>

        {{-- MODAL TAMBAH KE PROGRAM --}}
        <div x-cloak x-show="pickerOpen" class="fixed inset-0 z-50" role="dialog" aria-modal="true"
            aria-labelledby="picker-title">
            <div x-show="pickerOpen" x-transition.opacity.duration.200ms
                class="fixed inset-0 bg-navy/60 backdrop-blur-sm" x-on:click="closePicker()" aria-hidden="true"></div>
            <div class="fixed inset-0 overflow-y-auto p-4 sm:p-6 flex items-end sm:items-center justify-center">
                <div x-show="pickerOpen" x-on:click.outside="closePicker()"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-6 sm:translate-y-4 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95"
                    class="relative w-full max-w-md max-h-[85vh] overflow-y-auto bg-white rounded-2xl shadow-xl">
                    <div class="flex items-start justify-between gap-3 p-5 border-b border-slate-100">
                        <div class="min-w-0">
                            <h2 id="picker-title" class="font-headline font-bold text-navy text-base sm:text-lg">Tambah ke Program</h2>
                            <p class="mt-0.5 text-xs text-muted leading-snug">Pilih program tujuan untuk gerakan ini.</p>
                        </div>
                        <button type="button" x-on:click="closePicker()" aria-label="Tutup modal"
                            class="w-11 h-11 -mr-2 -mt-2 rounded-xl flex items-center justify-center text-muted hover:text-navy hover:bg-slate-100 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <div class="p-5 space-y-4">
                        <div class="rounded-xl bg-primary/5 border border-primary/15 p-3.5">
                            <p class="text-[11px] text-muted">Gerakan yang dipilih</p>
                            <p class="mt-0.5 font-headline font-bold text-navy text-sm sm:text-base" x-text="selectedName || 'Latihan'"></p>
                        </div>

                        @if ($userPlans->isNotEmpty())
                            <div class="space-y-2">
                                <p class="text-xs font-semibold text-navy">Program yang sudah ada</p>
                                @foreach ($userPlans as $plan)
                                    <form method="GET" action="{{ route('programs.edit', $plan) }}"
                                        x-data="{ loading: false }" x-on:submit="loading = true">
                                        <input type="hidden" name="add_exercise" x-bind:value="selectedId">
                                        <x-submit-button variant="outline" size="md" class="w-full text-left" loading-text="Membuka...">
                                            <span class="flex items-center justify-between gap-3 w-full min-w-0">
                                                <span class="flex flex-col items-start min-w-0">
                                                    <span class="font-headline font-semibold text-navy text-sm truncate max-w-full">
                                                        {{ $plan->name ?? 'Program Latihan' }}
                                                    </span>
                                                    <span class="text-[11px] font-normal text-muted">
                                                        {{ $goalLabels[$plan->goal_type ?? ''] ?? 'Program Latihan' }}
                                                        &middot; {{ count((array) ($plan->days ?? [])) }} hari/minggu
                                                    </span>
                                                </span>
                                                <x-icon name="arrow-right" class="w-4 h-4 text-primary-dark shrink-0" />
                                            </span>
                                        </x-submit-button>
                                    </form>
                                @endforeach
                            </div>
                        @else
                            <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-3.5 text-xs text-muted leading-relaxed">
                                Belum ada program latihan. Buat program pertamamu dengan gerakan ini agar bisa langsung dijadwalkan.
                            </p>
                        @endif

                        <div class="relative py-1" aria-hidden="true">
                            <div class="absolute inset-0 flex items-center">
                                <div class="w-full border-t border-slate-200"></div>
                            </div>
                            <div class="relative flex justify-center">
                                <span class="bg-white px-3 text-[11px] text-muted">atau</span>
                            </div>
                        </div>

                        <form method="GET" action="{{ route('programs.create') }}"
                            x-data="{ loading: false }" x-on:submit="loading = true">
                            <input type="hidden" name="exercise" x-bind:value="selectedId">
                            <x-submit-button variant="primary" size="md" class="w-full" loading-text="Membuka Form...">
                                <x-icon name="plus" class="w-4 h-4" />
                                Buat Program Baru dengan Gerakan Ini
                            </x-submit-button>
                        </form>

                        <p class="text-[11px] text-muted leading-relaxed">
                            Setelah memilih, kamu diarahkan ke form program dengan gerakan ini sudah terisi.
                            Periksa set dan repetisinya, lalu tekan Simpan.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
