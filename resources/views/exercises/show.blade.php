@php
    $exercise = $exercise ?? null;
    $exerciseName = $exercise->name ?? 'Detail Gerakan';
    $difficultyLabels = ['beginner' => 'Pemula', 'intermediate' => 'Menengah', 'advanced' => 'Lanjut'];
    $difficultyTones = ['beginner' => 'green', 'intermediate' => 'yellow', 'advanced' => 'red'];
    $difficulty = (string) ($exercise->difficulty ?? 'beginner');
    $isActive = (bool) ($exercise->is_active ?? true);
    $tools = array_values(array_filter(
        (array) ($exercise->required_tools ?? []),
        fn ($tool) => is_string($tool) && trim($tool) !== ''
    ));
    $contraindicated = array_values(array_filter(
        (array) ($exercise->contraindicated ?? []),
        fn ($condition) => is_string($condition) && trim($condition) !== ''
    ));
    $instructionLines = collect(preg_split('/\r\n|\r|\n/', (string) ($exercise->instructions ?? '')))
        ->map(fn ($line) => trim(preg_replace('/^\s*\d+[\.\)]\s*/', '', trim((string) $line)) ?? trim((string) $line)))
        ->filter()
        ->values();
    $addToProgramUrl = $exercise ? route('programs.create', ['exercise' => $exercise->getKey()]) : route('programs.create');
@endphp

<x-app-layout :title="'Detail Gerakan: ' . $exerciseName">
    <x-page-header :title="$exerciseName"
        :subtitle="'Otot utama: ' . ($exercise->primary_muscle ?? '—')">
        <x-slot:actions>
            <x-button href="{{ route('exercises.index') }}" variant="outline" size="md">
                <x-icon name="arrow-left" class="w-4 h-4" />
                Semua Gerakan
            </x-button>
            <x-button href="{{ $addToProgramUrl }}" variant="primary" size="md">
                <x-icon name="plus" class="w-4 h-4" />
                Tambah ke Program
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-8 min-w-0 space-y-5">
            <section class="bg-white rounded-card border border-slate-100 shadow-card overflow-hidden">
                <div class="p-4 sm:p-6 bg-slate-50/60 border-b border-slate-100">
                    <div class="w-full max-w-2xl mx-auto">
                        <x-exercise-cover :exercise="$exercise" ratio="aspect-video" rounded="rounded-2xl"
                            icon-size="w-12 h-12" class="shadow-sm" />
                    </div>
                </div>

                <div class="p-5 sm:p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-center gap-1.5">
                        <x-badge :tone="$difficultyTones[$difficulty] ?? 'gray'">
                            {{ $difficultyLabels[$difficulty] ?? ucfirst($difficulty) }}
                        </x-badge>
                        <x-badge :tone="$isActive ? 'green' : 'yellow'" dot>
                            {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                        </x-badge>
                        @if (! empty($exercise->category))
                            <x-badge tone="gray">
                                <x-icon name="list" class="w-3 h-3" />
                                {{ $exercise->category }}
                            </x-badge>
                        @endif
                    </div>

                    @if (! $isActive)
                        <p class="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-center text-xs text-amber-900 leading-relaxed">
                            Gerakan ini sedang tidak ditampilkan di rekomendasi, tetapi detail lengkapnya tetap bisa kamu lihat.
                        </p>
                    @endif

                    <div class="border-t border-slate-100 pt-5">
                        <h2 class="font-headline font-bold text-navy text-base">Deskripsi</h2>
                        <p class="mt-2 text-sm text-slate-600 leading-relaxed whitespace-pre-line">{{ $exercise->description ?: 'Belum ada deskripsi gerakan.' }}</p>
                    </div>

                    <div class="border-t border-slate-100 pt-5">
                        <h2 class="font-headline font-bold text-navy text-base">Cara Melakukan</h2>
                        @if ($instructionLines->isNotEmpty())
                            <ol class="mt-3 space-y-2.5">
                                @foreach ($instructionLines as $line)
                                    <li class="flex items-start gap-2.5 text-sm text-slate-600 leading-relaxed">
                                        <span class="mt-0.5 w-5 h-5 rounded-full bg-primary/10 text-primary-dark flex items-center justify-center text-[11px] font-bold shrink-0"
                                            aria-hidden="true">{{ $loop->iteration }}</span>
                                        <span>{{ $line }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        @else
                            <p class="mt-2 text-sm text-muted">Belum ada panduan cara melakukan gerakan.</p>
                        @endif
                    </div>
                </div>
            </section>
        </div>

        <aside class="lg:col-span-4 min-w-0 space-y-5">
            <section class="bg-white rounded-card border border-slate-100 shadow-card p-5 space-y-4">
                <h2 class="font-headline font-bold text-navy text-base">Setelan Latihan</h2>
                <dl class="grid grid-cols-2 gap-3 text-xs">
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                        <dt class="text-muted">Durasi</dt>
                        <dd class="mt-0.5 font-headline font-bold text-navy text-sm">
                            {{ ! empty($exercise->duration_seconds) ? (int) $exercise->duration_seconds . ' detik' : '—' }}
                        </dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                        <dt class="text-muted">Set Default</dt>
                        <dd class="mt-0.5 font-headline font-bold text-navy text-sm">{{ $exercise->sets_default ?? '—' }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                        <dt class="text-muted">Repetisi Default</dt>
                        <dd class="mt-0.5 font-headline font-bold text-navy text-sm">{{ $exercise->reps_default ?? '—' }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                        <dt class="text-muted">Kategori</dt>
                        <dd class="mt-0.5 font-headline font-bold text-navy text-sm truncate">{{ $exercise->category ?? '—' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="bg-white rounded-card border border-slate-100 shadow-card p-5 space-y-4">
                <div>
                    <h2 class="font-headline font-bold text-navy text-base">Alat yang Dibutuhkan</h2>
                    <div class="flex flex-wrap gap-1.5 mt-2">
                        @forelse ($tools as $tool)
                            <x-badge tone="gray">
                                <x-icon name="dumbbell" class="w-3 h-3" />
                                {{ $tool }}
                            </x-badge>
                        @empty
                            <p class="text-xs text-muted">Tidak membutuhkan alat khusus.</p>
                        @endforelse
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-4">
                    <h2 class="font-headline font-bold text-navy text-base">Kondisi yang Perlu Dihindari</h2>
                    <div class="flex flex-wrap gap-1.5 mt-2">
                        @forelse ($contraindicated as $condition)
                            <x-badge tone="yellow">
                                <x-icon name="shield" class="w-3 h-3" />
                                {{ $condition }}
                            </x-badge>
                        @empty
                            <p class="text-xs text-muted">Aman untuk semua kondisi tubuh.</p>
                        @endforelse
                    </div>
                </div>
            </section>

            <section class="bg-white rounded-card border border-slate-100 shadow-card p-5 space-y-2.5">
                <x-favorite-button :exercise="$exercise" :favorited="$isFavorited ?? false" with-label full-width />
                <x-button href="{{ $addToProgramUrl }}" variant="primary" size="md" class="w-full">
                    <x-icon name="plus" class="w-4 h-4" />
                    Tambah ke Program
                </x-button>
                <x-button href="{{ route('recommendations') }}" variant="outline" size="md" class="w-full">
                    <x-icon name="target" class="w-4 h-4" />
                    Lihat Rekomendasi
                </x-button>
            </section>
        </aside>
    </div>
</x-app-layout>
