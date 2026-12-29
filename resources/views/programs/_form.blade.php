@php
    extract(require resource_path('views/programs/_meta.php'));
    $plan = $plan ?? null;
    $mode = $mode ?? ($plan ? 'edit' : 'create');
    $formAction = $formAction ?? route('programs.store');
    $formMethod = $formMethod ?? 'POST';
    $submitLabel = $submitLabel ?? 'Simpan Program';

    $safe = collect($safeExercises ?? []);
    $all = collect($allExercises ?? $safe);
    $excluded = collect($excludedExercises ?? []);

    $normalizeExercise = function ($exercise, array $meta = []) {
        $requiredTools = array_values((array) ($exercise->required_tools ?? []));
        $contraindicated = array_values((array) ($exercise->contraindicated ?? []));
        return [
            'id' => $exercise->id,
            'name' => $exercise->name ?? 'Latihan',
            'primary_muscle' => $exercise->primary_muscle ?? 'Full Body',
            'image_url' => $exercise->image_url ?? null,
            'detail_url' => $exercise->id !== null ? route('exercises.show', $exercise) : null,
            'difficulty' => $exercise->difficulty ?? 'beginner',
            'required_tools' => $requiredTools,
            'contraindicated' => $contraindicated,
            'duration_seconds' => $exercise->duration_seconds ?? null,
            'reps_default' => $exercise->reps_default ?? 12,
            'sets_default' => $exercise->sets_default ?? 3,
            'is_conflict' => (bool) ($meta['is_conflict'] ?? false),
            'exclude_reason' => $meta['exclude_reason'] ?? null,
        ];
    };

    $excludedById = $excluded->filter(fn ($exercise) => $exercise->id !== null)->keyBy('id');

    $allNormalized = $all->map(function ($exercise) use ($normalizeExercise, $excludedById) {
        $meta = [];
        if ($exercise->id !== null && $excludedById->has($exercise->id)) {
            $excludedItem = $excludedById->get($exercise->id);
            $meta = [
                'is_conflict' => (bool) ($excludedItem->is_conflict ?? false),
                'exclude_reason' => $excludedItem->exclude_reason ?? null,
            ];
        } elseif ($exercise->is_conflict ?? false) {
            $meta = [
                'is_conflict' => true,
                'exclude_reason' => $exercise->exclude_reason ?? null,
            ];
        }
        return $normalizeExercise($exercise, $meta);
    })->unique(fn ($exercise) => $exercise['id'])->values();

    $safeNormalized = $safe
        ->map(fn ($exercise) => $normalizeExercise($exercise, ['is_conflict' => false]))
        ->unique(fn ($exercise) => $exercise['id'])
        ->values();

    $safeIds = $safeNormalized->pluck('id')->map(fn ($id) => (string) $id)->all();
    $allNormalized = $safeNormalized
        ->concat($allNormalized->reject(fn ($exercise) => in_array((string) $exercise['id'], $safeIds, true)))
        ->values();

    $planItems = [];
    if ($plan) {
        foreach (($plan->items ?? collect()) as $item) {
            $exercise = $item->exercise ?? null;
            $planItems[] = [
                'exercise_id' => $item->exercise_id,
                'sets' => $item->sets,
                'reps' => $item->reps,
                'rest_seconds' => $item->rest_seconds,
                'unit' => $item->unit ?? 'repetisi',
            ];

            if ($exercise && $exercise->id !== null) {
                $idKey = (string) $exercise->id;
                if (! $allNormalized->contains(fn ($row) => (string) $row['id'] === $idKey)) {
                    $allNormalized->push($normalizeExercise($exercise, [
                        'is_conflict' => (bool) ($exercise->is_conflict ?? false),
                        'exclude_reason' => $exercise->exclude_reason ?? null,
                    ]));
                }
            }
        }
    }

    $hasOldInput = session()->hasOldInput();
    $templatePrefill = $templatePrefill ?? null;
    $defaultDays = $hasOldInput ? [] : ($plan?->days ?? ($templatePrefill['days'] ?? ['mon', 'wed', 'fri']));
    $initialDays = array_values((array) old('days', $defaultDays));
    $initialItems = old('items', $hasOldInput ? [] : ($templatePrefill['items'] ?? $planItems));
    if (! is_array($initialItems)) {
        $initialItems = [];
    }

    // FRONTEND-PREVIEW: prefill gerakan dari halaman Rekomendasi (?exercise= / ?add_exercise=).
    $prefillExerciseId = request('add_exercise', request('exercise'));
    $prefillExercise = null;
    $prefillAdded = false;
    if (! $hasOldInput && $prefillExerciseId !== null && $prefillExerciseId !== '') {
        $prefillExercise = $allNormalized->first(fn ($exercise) => (string) $exercise['id'] === (string) $prefillExerciseId);
        if ($prefillExercise) {
            $alreadyListed = collect($initialItems)->contains(
                fn ($item) => (string) ($item['exercise_id'] ?? '') === (string) $prefillExercise['id']
            );
            if (! $alreadyListed) {
                $initialItems[] = [
                    'exercise_id' => $prefillExercise['id'],
                    'sets' => $prefillExercise['sets_default'] ?? 3,
                    'reps' => $prefillExercise['reps_default'] ?? 12,
                    'rest_seconds' => 45,
                    'unit' => 'repetisi',
                ];
                $prefillAdded = true;
            }
        }
    }

    $initial = [
        'name' => old('name', $plan?->name ?? ($templatePrefill['name'] ?? '')),
        'goal_type' => old('goal_type', $plan?->goal_type ?? ($templatePrefill['goal_type'] ?? 'lose_weight')),
        'days' => $initialDays,
        'notes' => old('notes', $plan?->notes ?? ($templatePrefill['notes'] ?? '')),
        'items' => array_values($initialItems),
    ];

    $dayOptions = collect($dayFullLabels)
        ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
        ->values()
        ->all();

    $goalCards = [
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
            'desc' => 'Tidak gampang lelah saat naik tangga atau aktivitas panjang.',
            'icon' => 'zap',
        ],
        'maintain' => [
            'label' => 'Jaga Kesehatan',
            'desc' => 'Tetap aktif, tidur lebih nyenyak, dan bugar jangka panjang.',
            'icon' => 'heart',
        ],
    ];

    $programFormConfig = [
        'initial' => $initial,
        'safeExercises' => $safeNormalized->all(),
        'allExercises' => $allNormalized->all(),
        'dayOptions' => $dayOptions,
        'autoUrl' => route('programs.auto'),
    ];
@endphp

<script type="application/json" id="program-form-config">{!! json_encode($programFormConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>

<form method="POST" action="{{ $formAction }}" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start"
    x-on:submit="handleSubmit($event)">
    @csrf
    @if (strtoupper($formMethod) !== 'POST')
        @method($formMethod)
    @endif

    <div class="lg:col-span-8 min-w-0 space-y-5">

        @if ($errors->any())
            <div class="rounded-xl border border-danger/30 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-800" role="alert">
                <p class="font-semibold">Periksa kembali isian programmu:</p>
                <ul class="mt-1 list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($templatePrefill)
            <div class="rounded-xl border border-accent/30 bg-orange-50/70 px-4 py-3 text-xs sm:text-sm text-orange-900"
                role="status" data-template-notice>
                <div class="flex items-start gap-2.5">
                    <x-icon name="list" class="w-4 h-4 shrink-0 mt-0.5 text-accent" />
                    <p class="leading-relaxed">
                        @if (! empty($templatePrefill['items']))
                            Template <span class="font-semibold">{{ $templatePrefill['name'] }}</span> sudah dimuat
                            ({{ count($templatePrefill['items']) }} gerakan). Periksa nama, jadwal, dan gerakannya lalu simpan.
                        @else
                            Template <span class="font-semibold">{{ $templatePrefill['name'] }}</span> dipilih, tetapi gerakan
                            templatenya belum tersedia di katalog. Nama dan jadwal sudah diisi — tambahkan gerakan manual di bawah.
                        @endif
                    </p>
                </div>
            </div>
        @endif

        @if ($prefillExercise)
            <div class="rounded-xl border border-primary/25 bg-primary/5 px-4 py-3 text-xs sm:text-sm text-primary-dark"
                role="status" data-prefill-notice>
                <div class="flex items-start gap-2.5">
                    <x-icon name="check-circle" class="w-4 h-4 shrink-0 mt-0.5" />
                    <p class="leading-relaxed">
                        @if ($prefillAdded)
                            <span class="font-semibold">{{ $prefillExercise['name'] }}</span> dari rekomendasi sudah ditambahkan ke daftar gerakan.
                            Periksa set dan repetisinya, lengkapi data program, lalu simpan.
                        @else
                            <span class="font-semibold">{{ $prefillExercise['name'] }}</span> sudah ada di daftar gerakan program ini.
                            Kamu tetap bisa mengubah set dan repetisinya sebelum menyimpan.
                        @endif
                    </p>
                </div>
            </div>
        @endif

        <div x-show="formError" x-cloak data-form-error
            class="rounded-xl border border-danger/30 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-800" role="alert">
            <div class="flex items-start gap-2.5">
                <x-icon name="info" class="w-4 h-4 shrink-0 mt-0.5" />
                <p x-text="formError"></p>
            </div>
        </div>

        {{-- INFORMASI PROGRAM --}}
        <section class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6 space-y-5">
            <div class="border-b border-slate-100 pb-4">
                <h2 class="font-headline text-lg font-bold text-navy">Informasi Program</h2>
                <p class="mt-1 text-xs sm:text-sm text-muted">Beri nama yang mudah dikenali, pilih tujuan utama, dan tentukan hari latihanmu.</p>
            </div>

            <x-input name="name" label="Nama Program" type="text" :value="$initial['name']"
                placeholder="Contoh: Program Bakar Lemak Pemula" required maxlength="255" autocomplete="off" />

            <div>
                <span class="block text-sm font-medium text-navy mb-2">
                    Tujuan Program <span class="text-danger" aria-hidden="true">*</span>
                </span>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    @foreach ($goalCards as $value => $option)
                        <label class="relative cursor-pointer block">
                            <input type="radio" name="goal_type" value="{{ $value }}" class="peer sr-only"
                                x-model="goal_type" required>
                            <span class="block h-full p-4 rounded-2xl border-2 border-slate-200 bg-white transition peer-checked:border-primary peer-checked:bg-primary/5 peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-primary/50 hover:border-primary/50">
                                <span class="w-10 h-10 rounded-xl flex items-center justify-center mb-3 transition"
                                    x-bind:class="goal_type === '{{ $value }}' ? 'bg-primary/15 text-primary-dark' : 'bg-slate-100 text-muted'">
                                    <x-icon :name="$option['icon']" class="w-5 h-5" />
                                </span>
                                <span class="block font-headline font-bold text-sm text-navy mb-1">{{ $option['label'] }}</span>
                                <span class="block text-xs text-muted leading-relaxed">{{ $option['desc'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('goal_type')
                    <p class="mt-2 flex items-center gap-1 text-xs text-danger">
                        <x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <span class="block text-sm font-medium text-navy mb-2">
                    Hari Latihan <span class="text-danger" aria-hidden="true">*</span>
                </span>
                <div class="flex flex-wrap gap-2">
                    <template x-for="day in dayOptions" :key="day.value">
                        <label class="cursor-pointer">
                            <input type="checkbox" name="days[]" :value="day.value" x-model="days" class="peer sr-only">
                            <span class="inline-flex items-center justify-center min-h-11 min-w-12 px-4 py-2 rounded-full border text-xs sm:text-sm bg-white text-navy border-slate-300 hover:border-primary/60 transition-colors duration-150 focus-within:ring-2 focus-within:ring-primary/40 focus-within:ring-offset-1 peer-checked:bg-primary/10 peer-checked:border-primary peer-checked:text-primary-dark peer-checked:font-semibold"
                                x-text="day.label"></span>
                        </label>
                    </template>
                </div>
                <p class="mt-1.5 text-xs text-muted">Pilih minimal satu hari. Kamu tetap bisa berlatih di hari lain kapan saja.</p>
                @error('days')
                    <p class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                        <x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}
                    </p>
                @enderror
                @error('days.*')
                    <p class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                        <x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}
                    </p>
                @enderror
            </div>

            <x-textarea name="notes" label="Catatan Program" rows="3" :value="$initial['notes']"
                placeholder="Contoh: fokus pada teknik yang benar, istirahat 60 detik antar set."
                hint="Opsional. Maksimal 1000 karakter." maxlength="1000" />
        </section>

        {{-- DAFTAR LATIHAN --}}
        <section class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="font-headline text-lg font-bold text-navy">Daftar Latihan</h2>
                    <p class="mt-1 text-xs sm:text-sm text-muted">Susun urutan gerakan, jumlah set, target, dan waktu istirahat.</p>
                </div>
                <button type="button" x-on:click="addItem()"
                    class="inline-flex items-center justify-center gap-1.5 min-h-11 px-4 py-2 rounded-button border border-primary/30 bg-primary/5 text-primary-dark text-xs sm:text-sm font-headline font-semibold hover:bg-primary/10 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                    <x-icon name="plus" class="w-4 h-4" />
                    Tambah Latihan
                </button>
            </div>

            @error('items')
                <p class="flex items-center gap-1 text-xs text-danger">
                    <x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}
                </p>
            @enderror

            <div x-show="items.length === 0" x-cloak
                class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 px-5 py-8 text-center">
                <span class="w-12 h-12 mx-auto rounded-2xl bg-primary/10 text-primary flex items-center justify-center">
                    <x-icon name="dumbbell" class="w-6 h-6" />
                </span>
                <p class="mt-3 font-headline font-bold text-navy text-sm">Belum ada gerakan</p>
                <p class="mt-1 text-xs text-muted max-w-sm mx-auto">Tambahkan gerakan satu per satu, atau pilih dari kartu rekomendasi di samping.</p>
                <button type="button" x-on:click="addItem()"
                    class="mt-4 inline-flex items-center justify-center gap-1.5 min-h-11 px-4 py-2 rounded-button bg-primary text-white text-xs font-headline font-semibold hover:bg-primary-dark transition">
                    <x-icon name="plus" class="w-4 h-4" />
                    Tambah Latihan Pertama
                </button>
            </div>

            <div class="space-y-3.5">
                <template x-for="(item, index) in items" :key="item.key">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-4 space-y-3.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-8 h-8 rounded-lg bg-primary/10 text-primary-dark flex items-center justify-center font-headline font-bold text-xs shrink-0"
                                    x-text="index + 1"></span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-navy truncate" x-text="selectedExerciseName(item)"></p>
                                    <p class="text-[11px] text-muted truncate" x-text="selectedExerciseMeta(item)"></p>
                                </div>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button" x-on:click="moveItem(index, -1)" x-bind:disabled="index === 0"
                                    aria-label="Naikkan urutan latihan" title="Naikkan"
                                    class="min-h-11 min-w-11 rounded-lg flex items-center justify-center text-slate-600 hover:bg-white hover:text-navy border border-transparent hover:border-slate-200 disabled:opacity-40 disabled:cursor-not-allowed transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                    <x-icon name="arrow-up" class="w-4 h-4" />
                                </button>
                                <button type="button" x-on:click="moveItem(index, 1)" x-bind:disabled="index === items.length - 1"
                                    aria-label="Turunkan urutan latihan" title="Turunkan"
                                    class="min-h-11 min-w-11 rounded-lg flex items-center justify-center text-slate-600 hover:bg-white hover:text-navy border border-transparent hover:border-slate-200 disabled:opacity-40 disabled:cursor-not-allowed transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                    <x-icon name="arrow-down" class="w-4 h-4" />
                                </button>
                                <button type="button" x-on:click="removeItem(index)"
                                    aria-label="Hapus latihan dari daftar" title="Hapus"
                                    class="min-h-11 min-w-11 rounded-lg flex items-center justify-center text-danger hover:bg-danger/10 border border-transparent hover:border-danger/20 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50">
                                    <x-icon name="trash" class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <template x-if="selectedExerciseImage(item)">
                            <div class="mx-auto w-full max-w-md space-y-1.5">
                                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                                    <img :src="selectedExerciseImage(item)"
                                        :alt="'Gambar gerakan ' + selectedExerciseName(item)"
                                        class="w-full aspect-video object-cover object-center">
                                </div>
                                <template x-if="selectedExerciseDetailUrl(item)">
                                    <div class="flex justify-center">
                                        <a :href="selectedExerciseDetailUrl(item)" target="_blank" rel="noopener"
                                            class="inline-flex items-center gap-1.5 min-h-11 px-3 rounded-lg text-xs font-semibold text-primary-dark hover:bg-primary/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                            <x-icon name="eye" class="w-4 h-4" />
                                            Lihat detail lengkap
                                        </a>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                            <div class="sm:col-span-5">
                                <label :for="'exercise-search-' + item.key" class="block mb-1.5 text-xs font-medium text-navy">Cari Gerakan</label>
                                <div class="relative">
                                    <input :id="'exercise-search-' + item.key" type="search" x-model="item.query"
                                        placeholder="Cari semua gerakan, mis. squat, plank..."
                                        class="w-full h-11 pl-9 pr-3 text-sm text-navy rounded-button bg-white border border-slate-300 transition placeholder:text-muted/60 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                    <x-icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-muted pointer-events-none" />
                                </div>
                            </div>
                            <div class="sm:col-span-7">
                                <label :for="'exercise-select-' + item.key" class="block mb-1.5 text-xs font-medium text-navy">
                                    Pilih Gerakan <span class="text-danger" aria-hidden="true">*</span>
                                </label>
                                <div class="relative">
                                    <select :id="'exercise-select-' + item.key" :name="'items[' + index + '][exercise_id]'"
                                        :value="item.exercise_id ?? ''"
                                        x-on:change="selectExercise(item, $event.target.value)"
                                        class="w-full h-11 px-3 pr-9 text-sm text-navy bg-white border border-slate-300 rounded-button appearance-none cursor-pointer transition focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                        <option value="">Pilih gerakan...</option>
                                        <template x-for="group in exerciseGroups(item)" :key="group.key">
                                            <optgroup :label="group.label">
                                                <template x-for="ex in group.items" :key="ex.id">
                                                    <option :value="ex.id" :selected="String(item.exercise_id ?? '') === String(ex.id)"
                                                        x-text="optionLabel(ex)"></option>
                                                </template>
                                            </optgroup>
                                        </template>
                                    </select>
                                    <x-icon name="chevron-down" class="w-4 h-4 absolute right-3 top-1/2 -translate-y-1/2 text-muted pointer-events-none" />
                                </div>
                            </div>
                        </div>

                        <p class="text-[11px] text-muted leading-relaxed" x-show="item.query && exerciseGroups(item).length === 0" x-cloak>
                            Tidak ada gerakan yang cocok dengan pencarian itu. Coba kata kunci lain.
                        </p>
                        <p class="text-[11px] text-muted leading-relaxed" x-show="!item.query || exerciseGroups(item).length > 0" x-cloak>
                            Semua gerakan aktif bisa dipilih. Yang sesuai profilmu ada di bagian atas daftar; gerakan lain tetap bisa dipilih dengan catatan bila perlu perhatian.
                        </p>

                        <div x-show="isConflict(item.exercise_id)" x-cloak
                            class="flex items-start gap-2.5 rounded-xl border border-warning/40 bg-amber-50 px-3.5 py-3 text-xs text-amber-900" role="status">
                            <x-icon name="info" class="w-4 h-4 text-warning shrink-0 mt-0.5" />
                            <div>
                                <p class="font-semibold">Perhatian: gerakan ini mungkin kurang sesuai dengan kondisimu.</p>
                                <p class="mt-0.5 text-amber-800 leading-relaxed" x-text="conflictMessage(item.exercise_id)"></p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            {{-- SET --}}
                            <div>
                                <label class="block mb-1.5 text-xs font-medium text-navy">Jumlah Set</label>
                                <div class="inline-flex items-stretch h-12 border border-slate-300 rounded-button overflow-hidden bg-white focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20">
                                    <button type="button" x-on:click="adjust(item, 'sets', -1, 1, 10)" aria-label="Kurangi set"
                                        class="w-11 flex items-center justify-center text-navy hover:bg-slate-100 active:bg-slate-200 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/60">
                                        <x-icon name="minus" class="w-4 h-4" />
                                    </button>
                                    <input type="number" :name="'items[' + index + '][sets]'" x-model.number="item.sets"
                                        x-on:change="clampField(item, 'sets', 1, 10)" min="1" max="10" inputmode="numeric"
                                        aria-label="Jumlah set"
                                        class="w-16 text-center text-sm font-semibold text-navy bg-white border-x border-slate-300 focus:outline-none">
                                    <button type="button" x-on:click="adjust(item, 'sets', 1, 1, 10)" aria-label="Tambah set"
                                        class="w-11 flex items-center justify-center text-navy hover:bg-slate-100 active:bg-slate-200 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/60">
                                        <x-icon name="plus" class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>

                            {{-- TARGET & UNIT --}}
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <label class="block text-xs font-medium text-navy" x-text="item.unit === 'detik' ? 'Target (detik)' : 'Target (repetisi)'"></label>
                                    <select :name="'items[' + index + '][unit]'" x-model="item.unit" aria-label="Satuan target"
                                        class="min-h-11 h-11 px-2 rounded-lg border border-slate-300 bg-white text-[11px] font-semibold text-navy cursor-pointer focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                        <option value="repetisi">repetisi</option>
                                        <option value="detik">detik</option>
                                    </select>
                                </div>
                                <div class="inline-flex items-stretch h-12 border border-slate-300 rounded-button overflow-hidden bg-white focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20">
                                    <button type="button" x-on:click="adjust(item, 'reps', -1, 1, 100)" aria-label="Kurangi target"
                                        class="w-11 flex items-center justify-center text-navy hover:bg-slate-100 active:bg-slate-200 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/60">
                                        <x-icon name="minus" class="w-4 h-4" />
                                    </button>
                                    <input type="number" :name="'items[' + index + '][reps]'" x-model.number="item.reps"
                                        x-on:change="clampField(item, 'reps', 1, 100)" min="1" max="100" inputmode="numeric"
                                        aria-label="Target repetisi atau detik"
                                        class="w-16 text-center text-sm font-semibold text-navy bg-white border-x border-slate-300 focus:outline-none">
                                    <button type="button" x-on:click="adjust(item, 'reps', 1, 1, 100)" aria-label="Tambah target"
                                        class="w-11 flex items-center justify-center text-navy hover:bg-slate-100 active:bg-slate-200 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/60">
                                        <x-icon name="plus" class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>

                            {{-- ISTIRAHAT --}}
                            <div>
                                <label class="block mb-1.5 text-xs font-medium text-navy">Istirahat (detik)</label>
                                <div class="inline-flex items-stretch h-12 border border-slate-300 rounded-button overflow-hidden bg-white focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20">
                                    <button type="button" x-on:click="adjust(item, 'rest_seconds', -5, 0, 300)" aria-label="Kurangi waktu istirahat"
                                        class="w-11 flex items-center justify-center text-navy hover:bg-slate-100 active:bg-slate-200 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/60">
                                        <x-icon name="minus" class="w-4 h-4" />
                                    </button>
                                    <input type="number" :name="'items[' + index + '][rest_seconds]'" x-model.number="item.rest_seconds"
                                        x-on:change="clampField(item, 'rest_seconds', 0, 300)" min="0" max="300" step="5" inputmode="numeric"
                                        aria-label="Waktu istirahat dalam detik"
                                        class="w-16 text-center text-sm font-semibold text-navy bg-white border-x border-slate-300 focus:outline-none">
                                    <button type="button" x-on:click="adjust(item, 'rest_seconds', 5, 0, 300)" aria-label="Tambah waktu istirahat"
                                        class="w-11 flex items-center justify-center text-navy hover:bg-slate-100 active:bg-slate-200 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/60">
                                        <x-icon name="plus" class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <input type="hidden" :name="'items[' + index + '][sort_order]'" :value="index + 1">
                    </div>
                </template>
            </div>
        </section>

        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
            <x-button href="{{ $mode === 'edit' ? route('programs.show', $plan) : route('programs.index') }}"
                variant="ghost" size="md">
                <x-icon name="arrow-left" class="w-4 h-4" />
                Batal
            </x-button>
            <x-submit-button variant="primary" size="md" loading-text="Menyimpan...">
                <x-icon name="save" class="w-4 h-4" />
                {{ $submitLabel }}
            </x-submit-button>
        </div>
    </div>

    {{-- SIDEBAR REKOMENDASI --}}
    <aside class="lg:col-span-4 min-w-0 lg:sticky lg:top-24 space-y-4">
        <div x-show="autoError" x-cloak
            class="rounded-xl border border-danger/30 bg-rose-50 px-4 py-3 text-xs text-rose-800" role="alert">
            <div class="flex items-start gap-2">
                <x-icon name="info" class="w-4 h-4 shrink-0 mt-0.5" />
                <p x-text="autoError"></p>
            </div>
        </div>

        <div class="bg-white rounded-card border border-slate-100 shadow-card p-5 space-y-4">
            <div class="flex items-start gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-accent/10 text-accent flex items-center justify-center shrink-0">
                    <x-icon name="zap" class="w-4.5 h-4.5" />
                </span>
                <div>
                    <h2 class="font-headline font-bold text-navy text-base">Rekomendasi untukmu</h2>
                    <p class="text-xs text-muted mt-0.5">{{ $safeNormalized->count() }} gerakan aman sesuai alat dan kondisi tubuh di profilmu.</p>
                </div>
            </div>

            @forelse ($safeNormalized as $exercise)
                @php
                    $schemeSets = (int) ($exercise['sets_default'] ?? 3);
                    $schemeReps = (int) ($exercise['reps_default'] ?? 12);
                    $schemeText = $schemeSets . ' set x ' . $schemeReps . ' repetisi';
                @endphp
                <div class="flex items-start justify-between gap-3 p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="flex items-start gap-2.5 min-w-0">
                        @if (! empty($exercise['image_url']))
                            <img src="{{ $exercise['image_url'] }}"
                                alt="Gambar gerakan {{ $exercise['name'] }}" loading="lazy"
                                class="w-10 h-10 rounded-lg object-cover border border-slate-200 bg-white shrink-0">
                        @endif
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-navy leading-snug">
                                @if (! empty($exercise['detail_url']))
                                    <a href="{{ $exercise['detail_url'] }}" target="_blank" rel="noopener"
                                        class="hover:text-primary-dark hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 rounded">{{ $exercise['name'] }}</a>
                                @else
                                    {{ $exercise['name'] }}
                                @endif
                            </p>
                            <p class="text-[11px] text-muted mt-0.5">{{ $exercise['primary_muscle'] }}</p>
                            <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                <x-badge :tone="$difficultyTones[$exercise['difficulty']] ?? 'green'">
                                    {{ $difficultyLabels[$exercise['difficulty']] ?? ucfirst((string) $exercise['difficulty']) }}
                                </x-badge>
                                <span class="text-[11px] text-slate-600">{{ $schemeText }}</span>
                            </div>
                        </div>
                    </div>
                    <button type="button"
                        data-ex-id="{{ $exercise['id'] }}"
                        data-ex-sets="{{ $schemeSets }}"
                        data-ex-reps="{{ $schemeReps }}"
                        x-on:click="addRecommended({ id: Number($el.dataset.exId), sets_default: Number($el.dataset.exSets), reps_default: Number($el.dataset.exReps) })"
                        class="shrink-0 min-h-11 px-3 rounded-button border border-primary/30 bg-white text-primary-dark text-xs font-headline font-semibold hover:bg-primary/10 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                        Tambah
                    </button>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 p-4 text-center">
                    <p class="text-xs text-muted">Belum ada gerakan yang cocok dengan profilmu. Semua gerakan tetap bisa kamu pilih manual lewat daftar gerakan di form.</p>
                </div>
            @endforelse

            @if ($excluded->isNotEmpty())
                <p class="text-[11px] text-muted leading-relaxed">
                    {{ $excluded->count() }} gerakan lain tidak masuk rekomendasi karena kondisi tubuh atau alat yang belum tersedia, tetapi tetap bisa kamu pilih lewat daftar gerakan di form.
                </p>
            @endif
        </div>

        <div class="hidden lg:block bg-primary/5 rounded-card border border-primary/15 p-4">
            <div class="flex items-start gap-2.5 text-xs text-slate-700 leading-relaxed">
                <x-icon name="info" class="w-4 h-4 text-primary-dark shrink-0 mt-0.5" />
                <p>Kamu bisa memakai tombol <strong>Buat Program Otomatis</strong> di atas untuk mengisi form ini sesuai profil, lalu mengubahnya sebelum menyimpan.</p>
            </div>
        </div>
    </aside>
</form>
