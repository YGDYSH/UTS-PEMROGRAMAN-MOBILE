<!DOCTYPE html>
<html lang="id">
<head>
    <x-site-head :title="'Sesi Latihan — ' . ($plan->name ?? 'BugarKu')" />
</head>
<body class="bg-surface text-navy font-sans antialiased">
@php
    $plan = $plan ?? null;
    $items = $plan?->items ?? collect();
    $sessionExercises = [];

    foreach ($items as $item) {
        $exercise = $item->exercise ?? null;
        $sessionExercises[] = [
            'id' => $exercise?->id,
            'name' => $exercise?->name ?? 'Latihan Kustom',
            'instructions' => $exercise?->instructions ?? '',
            'description' => $exercise?->description ?? '',
            'primary_muscle' => $exercise?->primary_muscle ?? 'Full Body',
            'image_url' => $exercise?->image_url,
            'detail_url' => $exercise ? route('exercises.show', $exercise) : null,
            'sets' => (int) ($item->sets ?? 1),
            'reps' => (int) ($item->reps ?? 1),
            'rest_seconds' => (int) ($item->rest_seconds ?? 0),
            'unit' => in_array($item->unit ?? 'repetisi', ['detik', 'seconds'], true) ? 'detik' : 'repetisi',
        ];
    }

    $sessionConfig = [
        'planId' => $plan?->id,
        'planName' => $plan?->name,
        'exercises' => $sessionExercises,
    ];
@endphp

@if ($items->isEmpty())
    <div class="min-h-screen flex flex-col">
        <header class="bg-white border-b border-slate-100">
            <div class="max-w-3xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
                <a href="{{ $plan ? route('programs.show', $plan) : route('programs.index') }}"
                    class="inline-flex items-center gap-1.5 min-h-11 px-2 -ml-2 rounded-lg text-sm font-semibold text-muted hover:text-navy transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                    <x-icon name="arrow-left" class="w-4 h-4" />
                    Kembali
                </a>
                <span class="inline-flex items-center gap-1.5 font-headline font-black text-base">
                    <span class="w-7 h-7 rounded-lg bg-primary text-white flex items-center justify-center">
                        <x-icon name="zap" class="w-4 h-4" />
                    </span>
                    Bugar<span class="text-primary -ml-1">Ku</span>
                </span>
            </div>
        </header>

        <main class="flex-1 w-full max-w-xl mx-auto px-4 py-10 flex items-center justify-center">
            <div class="w-full bg-white rounded-card border border-slate-100 shadow-card p-6 sm:p-8 text-center">
                <span class="w-14 h-14 mx-auto rounded-2xl bg-primary/10 text-primary flex items-center justify-center">
                    <x-icon name="dumbbell" class="w-7 h-7" />
                </span>
                <h1 class="mt-4 font-headline text-xl font-bold text-navy">Program belum punya gerakan</h1>
                <p class="mt-2 text-sm text-muted leading-relaxed">
                    Tambahkan minimal satu gerakan ke program ini terlebih dahulu agar sesi latihan bisa dimulai.
                </p>
                <div class="mt-5 flex flex-col sm:flex-row justify-center gap-2">
                    @if ($plan)
                        <x-button href="{{ route('programs.edit', $plan) }}" variant="primary" size="md">
                            <x-icon name="pencil" class="w-4 h-4" />
                            Edit Program
                        </x-button>
                        <x-button href="{{ route('programs.show', $plan) }}" variant="outline" size="md">
                            <x-icon name="arrow-left" class="w-4 h-4" />
                            Detail Program
                        </x-button>
                    @else
                        <x-button href="{{ route('programs.index') }}" variant="primary" size="md">
                            <x-icon name="arrow-left" class="w-4 h-4" />
                            Kembali ke Program
                        </x-button>
                    @endif
                </div>
            </div>
        </main>
    </div>
@else
    <div x-data="workoutSession()" class="min-h-screen flex flex-col">
        <script type="application/json" id="workout-session-config">{!! json_encode($sessionConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>

        {{-- HEADER MINIMAL: KELUAR, TIMER, PROGRES --}}
        <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-100">
            <div class="max-w-3xl mx-auto px-4 py-3 space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <a href="{{ $plan ? route('programs.show', $plan) : route('programs.index') }}"
                        class="inline-flex items-center gap-1.5 min-h-11 px-2 -ml-2 rounded-lg text-sm font-semibold text-muted hover:text-navy transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        title="Keluar dari sesi latihan">
                        <x-icon name="arrow-left" class="w-4 h-4" />
                        Keluar
                    </a>

                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 min-h-10 px-3 rounded-full bg-slate-100 text-xs sm:text-sm font-semibold text-navy tabular-nums"
                            aria-label="Durasi sesi berjalan">
                            <x-icon name="timer" class="w-4 h-4 text-primary" />
                            <span x-text="elapsedLabel">00:00</span>
                        </span>
                        <button type="button" x-on:click="openFinish()"
                            class="inline-flex items-center justify-center gap-1.5 min-h-11 px-3.5 rounded-button bg-accent text-white text-xs sm:text-sm font-headline font-bold shadow-sm hover:bg-orange-600 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/60 focus-visible:ring-offset-2 active:scale-[0.98]">
                            <x-icon name="check-circle" class="w-4 h-4" />
                            Selesai
                        </button>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 text-[11px] sm:text-xs font-semibold">
                        <span class="text-navy truncate">{{ $plan->name ?? 'Program Latihan' }}</span>
                        <span class="text-muted shrink-0">
                            Latihan <span x-text="currentIndex + 1"></span> dari <span x-text="totalExercises"></span>
                        </span>
                    </div>
                    <div class="mt-1.5 h-2 rounded-full bg-slate-100 overflow-hidden" role="progressbar"
                        aria-label="Kemajuan latihan" aria-valuemin="0" aria-valuemax="100"
                        x-bind:aria-valuenow="progressPercent">
                        <div class="h-full rounded-full bg-primary transition-all duration-300 ease-out"
                            x-bind:style="'width: ' + progressPercent + '%'"></div>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 w-full max-w-3xl mx-auto px-4 py-5 sm:py-8 pb-36">
            <div class="space-y-5">
                {{-- KARTU GERAKAN AKTIF --}}
                <section class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-7 space-y-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-wider text-primary-dark"
                                x-text="'Latihan ' + (currentIndex + 1)"></p>
                            <h1 class="mt-1 font-headline text-2xl sm:text-3xl font-extrabold text-navy leading-tight"
                                x-text="currentExercise?.name ?? ''"></h1>
                            <p class="mt-1 text-xs sm:text-sm text-muted"
                                x-text="currentExercise?.primary_muscle ?? ''"></p>
                        </div>

                        <div class="flex flex-wrap gap-1.5">
                            <x-badge tone="green">
                                <x-icon name="activity" class="w-3 h-3" />
                                <span x-text="'Set ' + currentSetNumber + ' dari ' + (currentExercise?.sets ?? 0)"></span>
                            </x-badge>
                            <x-badge tone="navy">
                                <span x-text="(currentExercise?.sets ?? 0) + ' set × ' + (currentExercise?.reps ?? 0) + ' ' + (currentExercise?.unit === 'detik' ? 'detik' : 'repetisi')"></span>
                            </x-badge>
                            <x-badge tone="gray">
                                <x-icon name="timer" class="w-3 h-3" />
                                <span x-text="'Istirahat ' + (currentExercise?.rest_seconds ?? 0) + ' dtk'"></span>
                            </x-badge>
                        </div>
                    </div>

                    {{-- GAMBAR GERAKAN --}}
                    <template x-if="currentExercise?.image_url">
                        <div class="overflow-hidden rounded-2xl border border-slate-100 bg-slate-50">
                            <img :src="currentExercise.image_url"
                                :alt="'Gambar gerakan ' + (currentExercise.name || 'latihan')"
                                class="w-full aspect-video object-cover object-center">
                        </div>
                    </template>

                    <template x-if="currentExercise?.detail_url">
                        <div class="flex justify-center">
                            <a :href="currentExercise.detail_url" target="_blank" rel="noopener"
                                class="inline-flex items-center gap-1.5 min-h-11 px-3.5 rounded-button text-xs sm:text-sm font-semibold text-primary-dark hover:bg-primary/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                <x-icon name="eye" class="w-4 h-4" />
                                Lihat detail lengkap gerakan
                            </a>
                        </div>
                    </template>

                    {{-- PETUNJUK GERAKAN --}}
                    <div class="rounded-2xl bg-slate-50 border border-slate-100 p-4 sm:p-5 space-y-2">
                        <h2 class="font-headline text-sm font-bold text-navy flex items-center gap-1.5">
                            <x-icon name="list" class="w-4 h-4 text-primary-dark" />
                            Cara Melakukan
                        </h2>
                        <p class="text-sm text-slate-600 leading-relaxed whitespace-pre-line"
                            x-text="currentExercise?.instructions || 'Lakukan gerakan dengan teknik yang nyaman dan terkontrol. Ikuti irama napasmu.'"></p>
                        <p class="text-xs text-muted leading-relaxed" x-show="currentExercise?.description"
                            x-text="currentExercise?.description ?? ''"></p>
                    </div>

                    {{-- HITUNG MUNDUR UNTUK GERAKAN BERBASIS DETIK --}}
                    <div x-show="isTimedExercise" x-cloak
                        class="rounded-2xl border border-primary/20 bg-primary/5 p-4 sm:p-5">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-primary-dark">Hitung Mundur Gerakan</p>
                                <p class="mt-1 font-headline text-4xl font-extrabold text-navy tabular-nums"
                                    x-text="formatTime(countdownRemaining)">00:00</p>
                                <p class="text-xs text-muted mt-0.5">Target: <span x-text="countdownTotal"></span> detik</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" x-on:click="toggleCountdown()"
                                    class="inline-flex items-center justify-center gap-1.5 min-h-11 px-4 rounded-button bg-primary text-white text-xs sm:text-sm font-headline font-semibold hover:bg-primary-dark transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 focus-visible:ring-offset-2">
                                    <x-icon name="play" class="w-4 h-4" x-show="!countdownRunning" />
                                    <x-icon name="pause" class="w-4 h-4" x-show="countdownRunning" x-cloak />
                                    <span x-text="countdownRunning ? 'Jeda' : (countdownRemaining < countdownTotal ? 'Lanjutkan' : 'Mulai')"></span>
                                </button>
                                <button type="button" x-on:click="resetCountdown()"
                                    class="inline-flex items-center justify-center gap-1.5 min-h-11 px-4 rounded-button border border-slate-300 bg-white text-navy text-xs sm:text-sm font-headline font-semibold hover:bg-slate-50 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">
                                    <x-icon name="rotate-ccw" class="w-4 h-4" />
                                    Reset
                                </button>
                            </div>
                        </div>
                        <p x-show="countdownFinished" x-cloak class="mt-3 text-xs font-semibold text-primary-dark">
                            Waktu target selesai! Tandai set yang sudah kamu lakukan di bawah.
                        </p>
                    </div>

                    {{-- TOMBOL SET SELESAI --}}
                    <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-4 sm:p-5">
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <h2 class="font-headline text-sm sm:text-base font-bold text-navy">Tandai Set Selesai</h2>
                            <span class="text-xs font-semibold text-muted">
                                <span x-text="currentExercise?.completedSets.filter(Boolean).length ?? 0"></span> / <span x-text="currentExercise?.sets ?? 0"></span> set
                            </span>
                        </div>

                        <div class="grid grid-cols-3 sm:grid-cols-4 gap-2.5">
                            <template x-for="(done, setIndex) in (currentExercise?.completedSets ?? [])" :key="currentIndex + '-' + setIndex">
                                <button type="button" x-on:click="completeSet(setIndex)" x-bind:disabled="done"
                                    x-bind:aria-label="done ? ('Set ' + (setIndex + 1) + ' selesai' + (setSummary(currentExercise, setIndex) ? ', ' + setSummary(currentExercise, setIndex) : '')) : 'Tandai set ' + (setIndex + 1) + ' selesai'"
                                    x-bind:class="done
                                        ? 'bg-primary border-primary text-white shadow-sm'
                                        : 'bg-white border-slate-200 text-navy hover:border-primary/60 hover:bg-primary/5'"
                                    class="min-h-16 rounded-xl border-2 flex flex-col items-center justify-center gap-0.5 px-2 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 focus-visible:ring-offset-2 active:scale-[0.98]">
                                    <span class="font-headline text-lg font-extrabold leading-none" x-show="!done" x-text="setIndex + 1"></span>
                                    <span class="w-5 h-5" x-show="done" x-cloak>
                                        <x-icon name="check" class="w-5 h-5" />
                                    </span>
                                    <span class="text-[10px] font-semibold leading-tight text-center"
                                        x-text="done ? (setSummary(currentExercise, setIndex) || 'Selesai') : 'Set ' + (setIndex + 1)"></span>
                                </button>
                            </template>
                        </div>

                        {{-- CATAT BEBAN & REPS PER SET (OPSIONAL, LIPAT) --}}
                        <div class="mt-3 rounded-xl border border-slate-200 bg-white">
                            <button type="button" x-on:click="currentExercise.logOpen = !currentExercise.logOpen"
                                x-bind:aria-expanded="currentExercise.logOpen ? 'true' : 'false'"
                                aria-controls="set-log-panel"
                                class="w-full min-h-11 px-3.5 py-2 flex items-center justify-between gap-2 text-left rounded-xl hover:bg-slate-50 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                <span class="flex items-center gap-2 min-w-0 text-xs sm:text-sm font-semibold text-navy">
                                    <x-icon name="pencil" class="w-4 h-4 shrink-0 text-primary-dark" />
                                    <span class="whitespace-nowrap">Catat beban &amp; reps</span>
                                </span>
                                <span class="flex items-center gap-2 shrink-0">
                                    <span x-show="currentExerciseLogCount === 0" class="text-[11px] font-normal text-muted">Opsional</span>
                                    <span x-show="currentExerciseLogCount > 0" x-cloak
                                        class="text-[11px] font-semibold text-primary-dark"
                                        x-text="currentExerciseLogCount + ' terisi'"></span>
                                    <x-icon name="chevron-down" class="w-4 h-4 text-muted transition-transform duration-200"
                                        x-bind:class="currentExercise.logOpen ? 'rotate-180' : ''" />
                                </span>
                            </button>

                            <div id="set-log-panel" x-show="currentExercise.logOpen" x-cloak
                                class="px-3.5 pb-3.5 pt-2.5 border-t border-slate-100 space-y-2.5">
                                <p class="text-[11px] text-muted leading-relaxed">
                                    Isi sesuai yang kamu lakukan. Boleh dikosongkan; set tetap tercatat selesai tanpa angka.
                                </p>

                                <template x-for="(entry, setIndex) in (currentExercise?.setEntries ?? [])" :key="currentIndex + '-entry-' + setIndex">
                                    <div class="grid grid-cols-[2.25rem_minmax(0,1fr)_minmax(0,1fr)] items-center gap-2">
                                        <span class="text-xs font-bold text-navy">Set <span x-text="setIndex + 1"></span></span>
                                        <label class="block min-w-0">
                                            <span class="sr-only" x-text="'Beban dalam kg untuk set ' + (setIndex + 1)"></span>
                                            <input type="number" inputmode="decimal" min="0" max="500" step="0.5"
                                                x-model="entry.weight_kg" placeholder="Beban (kg)"
                                                class="w-full h-11 px-3 text-sm text-navy rounded-lg bg-white border border-slate-300 transition placeholder:text-muted/60 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                        </label>
                                        <label class="block min-w-0">
                                            <span class="sr-only" x-text="(currentExercise?.unit === 'detik' ? 'Detik' : 'Reps') + ' untuk set ' + (setIndex + 1)"></span>
                                            <input type="number" inputmode="numeric" min="0" max="100" step="1"
                                                x-model="entry.reps"
                                                x-bind:placeholder="currentExercise?.unit === 'detik' ? 'Detik' : 'Reps'"
                                                class="w-full h-11 px-3 text-sm text-navy rounded-lg bg-white border border-slate-300 transition placeholder:text-muted/60 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                        </label>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <p class="mt-3 text-[11px] sm:text-xs text-muted flex items-start gap-1.5 leading-relaxed">
                            <x-icon name="info" class="w-3.5 h-3.5 shrink-0 mt-0.5" />
                            Ketuk set setelah selesai. Timer istirahat berjalan otomatis sesuai waktu istirahat gerakan ini.
                        </p>
                    </div>

                    <div class="flex items-start gap-2.5 rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-3 text-xs text-amber-900 leading-relaxed">
                        <x-icon name="shield" class="w-4 h-4 text-warning shrink-0 mt-0.5" />
                        <p>Hentikan gerakan bila terasa nyeri tajam, pusing, atau sesak napas. Utamakan teknik yang benar dibanding mengejar jumlah repetisi.</p>
                    </div>
                </section>

                {{-- NAVIGASI GERAKAN --}}
                <div class="space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" x-on:click="prevExercise()" x-bind:disabled="currentIndex === 0"
                            class="inline-flex items-center justify-center gap-1.5 min-h-12 px-4 rounded-button border border-slate-300 bg-white text-sm font-headline font-semibold text-navy hover:border-primary hover:text-primary-dark transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:border-slate-300 disabled:hover:text-navy focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                            <x-icon name="chevron-left" class="w-4 h-4" />
                            Sebelumnya
                        </button>
                        <button type="button" x-on:click="nextExercise()" x-bind:disabled="currentIndex >= exercises.length - 1"
                            class="inline-flex items-center justify-center gap-1.5 min-h-12 px-4 rounded-button border border-slate-300 bg-white text-sm font-headline font-semibold text-navy hover:border-primary hover:text-primary-dark transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:border-slate-300 disabled:hover:text-navy focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                            Berikutnya
                            <x-icon name="chevron-right" class="w-4 h-4" />
                        </button>
                    </div>

                    <button type="button" x-on:click="openFinish()"
                        class="w-full inline-flex items-center justify-center gap-2 min-h-12 px-5 py-3 rounded-button bg-primary text-white font-headline font-bold text-sm sm:text-base shadow-sm hover:bg-primary-dark transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 focus-visible:ring-offset-2 active:scale-[0.98]">
                        <x-icon name="check-circle" class="w-5 h-5" />
                        Selesai &amp; Simpan Latihan
                    </button>
                </div>
            </div>
        </main>

        {{-- TIMER ISTIRAHAT MELINGKAR --}}
        <div x-show="restActive" x-cloak x-transition.opacity.duration.200ms
            class="fixed inset-x-0 bottom-0 z-40 p-4 pointer-events-none">
            <div class="pointer-events-auto max-w-md mx-auto rounded-card bg-navy text-white shadow-xl p-4 sm:p-5 flex items-center gap-4"
                role="status" aria-label="Timer istirahat">
                <div class="relative w-24 h-24 shrink-0">
                    <svg viewBox="0 0 120 120" class="w-full h-full -rotate-90" aria-hidden="true">
                        <circle cx="60" cy="60" r="54" fill="none" stroke="rgba(255,255,255,0.16)" stroke-width="8" />
                        <circle cx="60" cy="60" r="54" fill="none" stroke="#10B981" stroke-width="8" stroke-linecap="round"
                            x-bind:stroke-dasharray="restCircumference"
                            x-bind:stroke-dashoffset="restDashOffset"
                            class="transition-all duration-1000 ease-linear" />
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="font-headline font-extrabold text-xl tabular-nums" x-text="formatTime(restRemaining)">00:00</span>
                        <span class="text-[10px] text-slate-300">Istirahat</span>
                    </div>
                </div>

                <div class="flex-1 min-w-0">
                    <p class="font-headline font-bold text-sm sm:text-base">Istirahat sebentar</p>
                    <p class="mt-0.5 text-xs text-slate-300 leading-relaxed">Atur napas, lalu lanjutkan set berikutnya saat siap.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" x-on:click="skipRest()"
                            class="inline-flex items-center justify-center gap-1.5 min-h-11 px-3 rounded-button bg-white/10 text-white text-xs font-headline font-semibold hover:bg-white/20 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-white/60">
                            <x-icon name="skip-forward" class="w-4 h-4" />
                            Lewati
                        </button>
                        <button type="button" x-on:click="addRestTime(15)"
                            class="inline-flex items-center justify-center gap-1.5 min-h-11 px-3 rounded-button bg-primary text-white text-xs font-headline font-semibold hover:bg-primary-dark transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">
                            <x-icon name="plus" class="w-4 h-4" />
                            +15 detik
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- MODAL SELESAI LATIHAN --}}
        <x-modal name="finish-workout" title="Selesaikan Latihan?" max-width="max-w-md">
            <form method="POST" action="{{ route('workout-logs.store') }}" x-on:submit="handleFinishSubmit()" class="space-y-4">
                @csrf
                <input type="hidden" name="workout_plan_id" value="{{ $plan->id }}">
                <input type="hidden" name="duration_minutes" x-bind:value="durationMinutes">
                <input type="hidden" name="completed" value="1">
                <input type="hidden" name="set_logs" x-bind:value="setLogsJson">

                @if ($errors->any())
                    <div class="rounded-xl border border-danger/30 bg-rose-50 px-3.5 py-3 text-xs text-rose-800" role="alert">
                        <p class="font-semibold">Gagal menyimpan sesi latihan:</p>
                        <ul class="mt-1 list-disc pl-4 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <p class="text-sm text-muted leading-relaxed">
                    Hebat, kamu sudah berlatih! Simpan sesi ini ke riwayat latihan agar progresmu tercatat.
                </p>

                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                        <span class="flex items-center gap-1 text-[11px] font-medium text-muted">
                            <x-icon name="timer" class="w-3.5 h-3.5" />
                            Durasi
                        </span>
                        <p class="mt-1 font-headline text-lg font-extrabold text-navy">
                            <span x-text="durationMinutes"></span> menit
                        </p>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                        <span class="flex items-center gap-1 text-[11px] font-medium text-muted">
                            <x-icon name="activity" class="w-3.5 h-3.5" />
                            Total Set
                        </span>
                        <p class="mt-1 font-headline text-lg font-extrabold text-navy">
                            <span x-text="totalCompletedSets"></span> / <span x-text="totalSetsPlanned"></span>
                        </p>
                    </div>
                </div>

                <p x-show="hasSetLogs" x-cloak
                    class="flex items-start gap-2 rounded-xl bg-primary/5 border border-primary/15 px-3.5 py-2.5 text-xs text-primary-dark leading-relaxed">
                    <x-icon name="check-circle" class="w-4 h-4 mt-0.5 shrink-0" />
                    <span><span class="font-semibold" x-text="loggedSetCount"></span> set dengan beban/reps akan ikut tersimpan di riwayat latihan.</span>
                </p>

                <x-textarea name="notes" label="Catatan Latihan (opsional)" rows="3"
                    placeholder="Contoh: fokus pada teknik, napas stabil, energi cukup."
                    hint="Maksimal 1000 karakter." maxlength="1000" />

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-1">
                    <x-button type="button" variant="ghost" size="sm"
                        x-on:click="$dispatch('close-modal', 'finish-workout')">
                        Kembali Latihan
                    </x-button>
                    <x-submit-button variant="primary" size="sm" loading-text="Menyimpan...">
                        <x-icon name="check-circle" class="w-4 h-4" />
                        Simpan Latihan
                    </x-submit-button>
                </div>
            </form>
        </x-modal>

        @if ($errors->any())
            <div x-data
                x-init="$nextTick(() => window.dispatchEvent(new CustomEvent('open-modal', { detail: 'finish-workout' })))"
                class="hidden" aria-hidden="true"></div>
        @endif
    </div>
@endif
</body>
</html>
