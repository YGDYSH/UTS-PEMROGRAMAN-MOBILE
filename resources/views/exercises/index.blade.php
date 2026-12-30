@php
    $exerciseItems = (is_object($exercises ?? null) && method_exists($exercises, 'getCollection'))
        ? $exercises->getCollection()
        : collect($exercises ?? []);
    $totalExercises = (is_object($exercises ?? null) && method_exists($exercises, 'total'))
        ? $exercises->total()
        : $exerciseItems->count();
    $fromItem = (is_object($exercises ?? null) && method_exists($exercises, 'firstItem'))
        ? $exercises->firstItem()
        : ($exerciseItems->isNotEmpty() ? 1 : 0);
    $toItem = (is_object($exercises ?? null) && method_exists($exercises, 'lastItem'))
        ? $exercises->lastItem()
        : $exerciseItems->count();

    $search = $search ?? '';
    $level = $level ?? '';
    $muscle = $muscle ?? '';
    $suitable = (bool) ($suitable ?? false);
    $favorite = (bool) ($favorite ?? false);
    $favoriteIds = array_map('intval', (array) ($favoriteIds ?? []));
    $favoriteCount = $favoriteCount ?? count($favoriteIds);
    $userTools = array_values(array_filter((array) ($userTools ?? []), fn ($tool) => is_string($tool) && trim($tool) !== ''));
    $muscleOptions = collect($muscleOptions ?? []);
    $hasFilter = $search !== '' || $level !== '' || $muscle !== '' || $suitable || $favorite;

    $difficultyLabels = [
        'beginner' => 'Pemula',
        'intermediate' => 'Menengah',
        'advanced' => 'Lanjut',
    ];
    $difficultyTones = [
        'beginner' => 'green',
        'intermediate' => 'yellow',
        'advanced' => 'red',
    ];

    $estimateMinutes = function ($exercise) {
        $sets = max(1, (int) ($exercise->sets_default ?? 3));
        $seconds = max(15, (int) ($exercise->duration_seconds ?? 45));
        return max(1, (int) ceil($sets * ($seconds + 45) / 60));
    };
@endphp

<x-app-layout title="Semua Gerakan">
    <div class="space-y-5">
        <x-page-header title="Semua Gerakan"
            subtitle="Jelajahi seluruh gerakan latihan lengkap dengan gambar dan panduan cara melakukannya.">
            <x-slot:actions>
                <x-button href="{{ route('recommendations') }}" variant="outline" size="md">
                    <x-icon name="target" class="w-4 h-4" />
                    Rekomendasi
                </x-button>
                <x-button href="{{ route('programs.index') }}" variant="outline" size="md">
                    <x-icon name="list" class="w-4 h-4" />
                    Program Saya
                </x-button>
            </x-slot:actions>
        </x-page-header>

        {{-- FILTER PENCARIAN --}}
        <form method="GET" action="{{ $formAction ?? route('exercises.index') }}"
            class="bg-white rounded-card border border-slate-100 shadow-card p-4 sm:p-5"
            role="search" aria-label="Cari dan filter gerakan">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 sm:items-end">
                <div class="sm:col-span-2 lg:col-span-4 min-w-0">
                    <label for="exercise-search" class="block mb-1.5 text-sm font-medium text-navy">Cari Gerakan</label>
                    <div class="relative">
                        <input type="search" id="exercise-search" name="search" value="{{ $search }}"
                            placeholder="Nama gerakan, otot, atau kategori..."
                            class="w-full h-11 pl-9 pr-3 text-sm text-navy rounded-button bg-white border border-slate-300 transition placeholder:text-muted/60 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                        <x-icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-muted pointer-events-none" />
                    </div>
                </div>

                <div class="lg:col-span-3 min-w-0">
                    <label for="exercise-level" class="block mb-1.5 text-sm font-medium text-navy">Level</label>
                    <div class="relative">
                        <select id="exercise-level" name="level"
                            class="w-full h-11 px-3 pr-9 text-sm text-navy bg-white border border-slate-300 rounded-button appearance-none cursor-pointer transition focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                            <option value="">Semua Level</option>
                            @foreach ($difficultyLabels as $value => $label)
                                <option value="{{ $value }}" @selected($level === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" class="w-4 h-4 absolute right-3 top-1/2 -translate-y-1/2 text-muted pointer-events-none" />
                    </div>
                </div>

                <div class="lg:col-span-2 min-w-0">
                    <label for="exercise-muscle" class="block mb-1.5 text-sm font-medium text-navy">Otot Utama</label>
                    <div class="relative">
                        <select id="exercise-muscle" name="muscle"
                            class="w-full h-11 px-3 pr-9 text-sm text-navy bg-white border border-slate-300 rounded-button appearance-none cursor-pointer transition focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                            <option value="">Semua</option>
                            @foreach ($muscleOptions as $option)
                                <option value="{{ $option }}" @selected($muscle === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" class="w-4 h-4 absolute right-3 top-1/2 -translate-y-1/2 text-muted pointer-events-none" />
                    </div>
                </div>

                <div class="sm:col-span-2 lg:col-span-3 min-w-0 flex items-center gap-2">
                    <x-button type="submit" variant="primary" size="md" class="flex-1">
                        <x-icon name="filter" class="w-4 h-4" />
                        Terapkan
                    </x-button>
                    @if ($hasFilter)
                        <x-button href="{{ route('exercises.index') }}" variant="outline" size="md"
                            aria-label="Reset filter gerakan" title="Reset filter">
                            <x-icon name="rotate-ccw" class="w-4 h-4" />
                        </x-button>
                    @endif
                </div>
            </div>

            {{-- FILTER CEPAT: SESUAI ALAT SAYA & FAVORIT --}}
            <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                <label for="exercise-suitable"
                    class="inline-flex items-center gap-2 min-h-11 px-3 rounded-xl border cursor-pointer text-xs sm:text-sm font-semibold transition {{ $suitable ? 'border-primary bg-primary/5 text-primary-dark' : 'border-slate-200 bg-white text-navy hover:border-primary/50' }}">
                    <input id="exercise-suitable" type="checkbox" name="suitable" value="1" @checked($suitable)
                        class="w-4 h-4 rounded border-slate-300 text-primary focus:ring-primary/40 accent-emerald-600">
                    <x-icon name="dumbbell" class="w-4 h-4 shrink-0" />
                    Sesuai Alat Saya
                </label>

                <label for="exercise-favorite"
                    class="inline-flex items-center gap-2 min-h-11 px-3 rounded-xl border cursor-pointer text-xs sm:text-sm font-semibold transition {{ $favorite ? 'border-rose-200 bg-rose-50 text-rose-600' : 'border-slate-200 bg-white text-navy hover:border-rose-200' }}">
                    <input id="exercise-favorite" type="checkbox" name="favorite" value="1" @checked($favorite)
                        class="w-4 h-4 rounded border-slate-300 text-primary focus:ring-primary/40 accent-emerald-600">
                    <x-icon :name="$favorite ? 'heart-filled' : 'heart'" class="w-4 h-4 shrink-0" />
                    Favorit Saya
                    @if ($favoriteCount > 0)
                        <span class="font-normal text-muted">({{ $favoriteCount }})</span>
                    @endif
                </label>

                @if (! empty($userTools))
                    <p class="text-[11px] text-muted leading-snug sm:ml-auto">
                        Alat saya: <span class="font-medium text-slate-600">{{ implode(', ', $userTools) }}</span>
                    </p>
                @endif
            </div>
        </form>

        @if ($hasFilter)
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                <p>
                    Menampilkan <strong class="text-navy">{{ $fromItem }}–{{ $toItem }}</strong>
                    dari <strong class="text-navy">{{ $totalExercises }}</strong> gerakan sesuai filter.
                </p>
                <a href="{{ route('exercises.index') }}"
                    class="inline-flex items-center gap-1 min-h-11 font-semibold text-primary-dark hover:underline">
                    <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                    Tampilkan semua gerakan
                </a>
            </div>
        @else
            <p class="text-xs text-muted">
                Menampilkan <strong class="text-navy">{{ $totalExercises }}</strong> gerakan lengkap.
            </p>
        @endif

        @if ($exerciseItems->isEmpty())
            <x-empty-state icon="dumbbell"
                :title="$favorite && $favoriteCount === 0 ? 'Belum ada gerakan favorit' : 'Gerakan tidak ditemukan'"
                :text="$favorite && $favoriteCount === 0
                    ? 'Ketuk ikon hati pada gerakan yang kamu sukai agar mudah ditemukan lagi di sini.'
                    : 'Coba kata kunci lain atau reset filter untuk melihat semua gerakan yang tersedia.'">
                <x-slot:actions>
                    <x-button href="{{ route('exercises.index') }}" variant="primary" size="md">
                        <x-icon name="rotate-ccw" class="w-4 h-4" />
                        Tampilkan Semua Gerakan
                    </x-button>
                    @if ($suitable)
                        <x-button href="{{ route('profile.edit', ['tab' => 'alat']) }}" variant="outline" size="md">
                            <x-icon name="settings" class="w-4 h-4" />
                            Atur Alat di Profil
                        </x-button>
                    @endif
                </x-slot:actions>
            </x-empty-state>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5 items-stretch">
                @foreach ($exerciseItems as $exercise)
                    @php
                        $exerciseName = $exercise->name ?? 'Latihan';
                        $exerciseLevel = (string) ($exercise->difficulty ?? 'beginner');
                        $isActive = (bool) ($exercise->is_active ?? true);
                        $tools = array_values(array_filter(
                            (array) ($exercise->required_tools ?? []),
                            fn ($tool) => is_string($tool) && trim($tool) !== ''
                        ));
                        $toolLabel = $tools !== [] ? implode(', ', $tools) : 'Tanpa Alat';
                        $catalogUrl = route('exercises.show', $exercise);
                    @endphp
                    <article class="relative bg-white rounded-card border border-slate-100 shadow-card overflow-hidden flex flex-col">
                        <x-favorite-button :exercise="$exercise"
                            :favorited="in_array((int) ($exercise->getKey() ?? 0), $favoriteIds, true)"
                            class="absolute top-2.5 right-2.5 sm:top-3 sm:right-3 z-20 shadow-sm" />

                        <div class="p-3 flex-1 flex gap-3 sm:p-5 sm:block">
                            <div class="relative w-24 h-24 shrink-0 sm:w-full sm:h-auto">
                                <a href="{{ $catalogUrl }}"
                                    class="block w-full h-full sm:max-w-sm sm:mx-auto rounded-xl sm:rounded-2xl group focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                    aria-label="Lihat detail gerakan {{ $exerciseName }}">
                                    <x-exercise-cover :exercise="$exercise" ratio="aspect-square sm:aspect-video"
                                        rounded="rounded-xl sm:rounded-2xl"
                                        icon-size="w-7 h-7 sm:w-10 sm:h-10"
                                        label-class="hidden sm:block"
                                        class="h-full group-hover:border-primary/50 transition" />
                                </a>
                            </div>

                            <div class="min-w-0 flex-1 sm:mt-3.5 sm:flex sm:flex-col sm:items-center sm:text-center">
                                <div class="flex flex-wrap items-center gap-1 sm:gap-1.5 pr-10 sm:justify-center sm:pr-0">
                                    <x-badge :tone="$difficultyTones[$exerciseLevel] ?? 'gray'">
                                        {{ $difficultyLabels[$exerciseLevel] ?? ucfirst($exerciseLevel) }}
                                    </x-badge>
                                    <span class="hidden sm:inline-flex">
                                        <x-badge :tone="$isActive ? 'green' : 'yellow'" dot>
                                            {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                                        </x-badge>
                                    </span>
                                    @if (! empty($exercise->category))
                                        <x-badge tone="gray">
                                            <x-icon name="list" class="w-3 h-3" />
                                            {{ $exercise->category }}
                                        </x-badge>
                                    @endif
                                </div>

                                <h2 class="mt-1.5 sm:mt-2 font-headline font-bold text-navy text-sm sm:text-base lg:text-lg leading-snug pr-10 sm:pr-0">
                                    <a href="{{ $catalogUrl }}" class="hover:text-primary-dark transition">{{ $exerciseName }}</a>
                                </h2>
                                <p class="mt-0.5 text-[11px] sm:text-xs text-muted">{{ $exercise->primary_muscle ?? 'Full Body' }}</p>

                                @if (! empty($exercise->description))
                                    <p class="hidden sm:block mt-2.5 text-xs sm:text-sm text-slate-600 leading-relaxed">
                                        {{ \Illuminate\Support\Str::limit((string) $exercise->description, 140) }}
                                    </p>
                                @endif

                                <div class="mt-2 sm:mt-3 flex flex-wrap gap-1.5 sm:justify-center">
                                    <x-badge tone="gray">
                                        <x-icon name="dumbbell" class="w-3.5 h-3.5" />
                                        {{ \Illuminate\Support\Str::limit($toolLabel, 40) }}
                                    </x-badge>
                                    <x-badge tone="gray">
                                        <x-icon name="clock" class="w-3.5 h-3.5" />
                                        &plusmn; {{ $estimateMinutes($exercise) }} menit
                                    </x-badge>
                                </div>
                            </div>
                        </div>

                        <div class="px-3 pb-3 sm:px-5 sm:pb-5">
                            <x-button href="{{ $catalogUrl }}" variant="outline" size="md" class="w-full">
                                <x-icon name="eye" class="w-4 h-4" />
                                Lihat Detail
                            </x-button>
                        </div>
                    </article>
                @endforeach
            </div>

            @if (is_object($exercises ?? null) && method_exists($exercises, 'hasPages') && $exercises->hasPages())
                <div>
                    {{ $exercises->links() }}
                </div>
            @endif
        @endif
    </div>
</x-app-layout>
