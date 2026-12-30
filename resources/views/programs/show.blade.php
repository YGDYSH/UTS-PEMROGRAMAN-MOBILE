@php
    extract(require resource_path('views/programs/_meta.php'));
    $plan = $plan ?? null;
    $reminder = $reminder ?? null;
@endphp

<x-app-layout :title="$plan->name ?? 'Detail Program'">
    @if (! $plan)
        <x-empty-state icon="dumbbell" title="Program tidak ditemukan"
            text="Program latihan yang kamu cari tidak tersedia atau sudah dihapus.">
            <x-slot:actions>
                <x-button href="{{ route('programs.index') }}" variant="primary" size="md">
                    <x-icon name="arrow-left" class="w-4 h-4" />
                    Kembali ke Program
                </x-button>
            </x-slot:actions>
        </x-empty-state>
    @else
        @php
            $items = $plan->items ?? collect();
            $exercises = $items->map(fn ($item) => $item->exercise)->filter()->values();
            $levels = $exercises->pluck('difficulty')->filter()->values();
            $planLevel = $levels->contains('advanced')
                ? 'advanced'
                : ($levels->contains('intermediate') ? 'intermediate' : 'beginner');
            $planDays = (array) ($plan->days ?? []);
            $goal = $goalMeta[$plan->goal_type] ?? [
                'label' => ucfirst(str_replace('_', ' ', (string) $plan->goal_type)),
                'tone' => 'gray',
                'icon' => 'target',
            ];
            $deleteModal = 'confirm-delete-' . md5(route('programs.destroy', $plan));

            $totalSets = 0;
            $estimatedSeconds = 0;
            foreach ($items as $item) {
                $sets = max(1, (int) ($item->sets ?? 1));
                $reps = max(0, (int) ($item->reps ?? 0));
                $rest = max(0, (int) ($item->rest_seconds ?? 0));
                $unit = strtolower((string) ($item->unit ?? 'repetisi'));
                $workSeconds = $unit === 'detik' ? $reps : $reps * 3;
                $estimatedSeconds += $sets * ($workSeconds + $rest);
                $totalSets += $sets;
            }
            $estimatedMinutes = $items->isEmpty() ? 0 : max(1, (int) ceil($estimatedSeconds / 60));
            $reminderActive = (bool) ($reminder?->is_active ?? false);
            $reminderTime = old('reminder_time', $reminder?->reminder_time ?? '17:00');
            $reminderDaysText = collect(array_keys($dayFullLabels))
                ->filter(fn ($dayKey) => in_array($dayKey, $planDays, true))
                ->map(fn ($dayKey) => $dayFullLabels[$dayKey] ?? $dayKey)
                ->implode(', ');
        @endphp

        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('programs.index') }}"
                    class="inline-flex items-center gap-1.5 min-h-11 px-2 -ml-2 rounded text-sm font-medium text-muted hover:text-navy transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                    <x-icon name="arrow-left" class="w-4 h-4" />
                    Kembali ke Program
                </a>

                <div class="flex flex-wrap items-center gap-2" x-data>
                    <x-button href="{{ route('programs.edit', $plan) }}" variant="outline" size="sm">
                        <x-icon name="pencil" class="w-4 h-4" />
                        Edit Program
                    </x-button>
                    <button type="button"
                        x-on:click="$dispatch('open-modal', {{ json_encode($deleteModal) }})"
                        class="inline-flex items-center justify-center gap-2 min-h-11 px-4 py-2 rounded-button border border-danger/30 bg-white text-danger text-xs sm:text-[13px] font-headline font-semibold hover:bg-danger/5 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50">
                        <x-icon name="trash" class="w-4 h-4" />
                        Hapus
                    </button>
                </div>
            </div>

            {{-- HERO PROGRAM --}}
            <section class="bg-white rounded-card border border-slate-100 shadow-card overflow-hidden">
                <div class="p-5 sm:p-6 bg-gradient-to-br from-primary/10 via-white to-accent/5 border-b border-slate-100 space-y-4">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <x-badge :tone="$goal['tone']">
                            <x-icon :name="$goal['icon']" class="w-3 h-3" />
                            {{ $goal['label'] }}
                        </x-badge>
                        <x-badge :tone="$difficultyTones[$planLevel] ?? 'green'">
                            {{ $difficultyLabels[$planLevel] ?? 'Pemula' }}
                        </x-badge>
                        @if ($plan->is_active ?? true)
                            <x-badge tone="green" dot>Aktif</x-badge>
                        @endif
                    </div>

                    <div>
                        <h1 class="font-headline text-2xl sm:text-3xl font-extrabold text-navy tracking-tight leading-tight">
                            {{ $plan->name }}
                        </h1>
                        @if ($plan->notes)
                            <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-3xl">{{ $plan->notes }}</p>
                        @else
                            <p class="mt-2 text-sm text-muted italic">Belum ada catatan untuk program ini.</p>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-1.5" aria-label="Hari latihan">
                        @foreach (array_keys($dayLabels) as $dayKey)
                            @if (in_array($dayKey, $planDays, true))
                                <span class="inline-flex items-center gap-1.5 min-h-9 px-3 py-1.5 rounded-full bg-white border border-primary/20 text-primary-dark text-xs font-semibold"
                                    title="{{ $dayFullLabels[$dayKey] }}">
                                    <x-icon name="calendar" class="w-3.5 h-3.5" />
                                    {{ $dayFullLabels[$dayKey] }}
                                </span>
                            @endif
                        @endforeach
                        @if (empty($planDays))
                            <span class="text-xs text-muted">Belum ada hari latihan yang dipilih.</span>
                        @endif
                    </div>
                </div>

                <div class="p-5 sm:p-6 grid grid-cols-1 lg:grid-cols-12 gap-5 items-center">
                    <div class="lg:col-span-8 grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <div class="rounded-xl bg-slate-50 border border-slate-100 p-4">
                            <span class="flex items-center gap-1.5 text-[11px] font-medium text-muted">
                                <x-icon name="list" class="w-3.5 h-3.5" />
                                Total Gerakan
                            </span>
                            <p class="mt-1 font-headline text-2xl font-extrabold text-navy">{{ $items->count() }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-100 p-4">
                            <span class="flex items-center gap-1.5 text-[11px] font-medium text-muted">
                                <x-icon name="activity" class="w-3.5 h-3.5" />
                                Total Set
                            </span>
                            <p class="mt-1 font-headline text-2xl font-extrabold text-navy">{{ $totalSets }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-100 p-4 col-span-2 sm:col-span-1">
                            <span class="flex items-center gap-1.5 text-[11px] font-medium text-muted">
                                <x-icon name="timer" class="w-3.5 h-3.5" />
                                Estimasi Durasi
                            </span>
                            <p class="mt-1 font-headline text-2xl font-extrabold text-navy">
                                {{ $items->isEmpty() ? '-' : '± ' . $estimatedMinutes . ' mnt' }}
                            </p>
                        </div>
                    </div>

                    <div class="lg:col-span-4 flex flex-col items-stretch gap-2">
                        @if ($items->isNotEmpty())
                            <x-button href="{{ route('programs.session', $plan) }}" variant="primary" size="lg" class="w-full">
                                <x-icon name="play" class="w-5 h-5" />
                                Mulai Latihan
                            </x-button>
                            <p class="text-[11px] text-muted leading-relaxed text-center">
                                Timer istirahat, tandai set selesai, dan catat sesi latihanmu langsung dari halaman sesi.
                            </p>
                        @else
                            <button type="button" disabled aria-disabled="true"
                                title="Tambahkan gerakan terlebih dahulu"
                                class="inline-flex items-center justify-center gap-2 min-h-12 px-6 py-3 rounded-button bg-primary text-white font-headline font-bold text-base shadow-sm opacity-60 cursor-not-allowed">
                                <x-icon name="play" class="w-5 h-5" />
                                Mulai Latihan
                            </button>
                            <p class="text-[11px] text-muted leading-relaxed text-center">
                                Tambahkan minimal satu gerakan ke program ini agar sesi latihan bisa dimulai.
                            </p>
                        @endif
                    </div>
                </div>
            </section>

            {{-- PENGINGAT JADWAL --}}
            <section class="bg-white rounded-card border border-slate-100 shadow-card overflow-hidden" aria-label="Pengingat jadwal">
                <details class="group" @if ($errors->has('reminder_time')) open @endif>
                    <summary class="min-h-14 px-4 sm:px-5 py-3 flex items-center justify-between gap-3 cursor-pointer list-none hover:bg-slate-50 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/50">
                        <span class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-xl {{ $reminder && $reminderActive ? 'bg-primary/10 text-primary-dark' : 'bg-slate-100 text-muted' }} flex items-center justify-center shrink-0">
                                <x-icon name="bell" class="w-4.5 h-4.5" />
                            </span>
                            <span class="min-w-0 text-left">
                                <span class="block font-headline font-bold text-navy text-sm sm:text-base">Pengingat Jadwal</span>
                                <span class="block text-[11px] sm:text-xs text-muted leading-snug">
                                    @if ($reminder && $reminderActive)
                                        Aktif pukul {{ $reminder->reminder_time }} pada hari latihan
                                    @elseif ($reminder)
                                        Pengingat nonaktif — ketuk untuk mengaktifkan lagi
                                    @else
                                        Belum diatur — ketuk untuk memasang pengingat di Dashboard
                                    @endif
                                </span>
                            </span>
                        </span>
                        <span class="flex items-center gap-2 shrink-0">
                            @if ($reminder && $reminderActive)
                                <x-badge tone="green" dot>Aktif</x-badge>
                            @endif
                            <x-icon name="chevron-down" class="w-4 h-4 text-muted transition-transform group-open:rotate-180" />
                        </span>
                    </summary>

                    <div class="px-4 sm:px-5 pb-4 sm:pb-5 pt-1 border-t border-slate-100">
                        @if (empty($planDays))
                            <p class="mt-3 text-xs sm:text-sm text-muted leading-relaxed">
                                Pilih hari latihan terlebih dahulu lewat <strong>Edit Program</strong> agar pengingat tahu hari apa saja kamu berlatih.
                            </p>
                        @else
                            <form method="POST" action="{{ route('programs.reminder.update', $plan) }}" class="mt-3 space-y-3.5"
                                x-data="{ loading: false }" x-on:submit="loading = true">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="is_active" value="0">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 items-start">
                                    <div>
                                        <label for="reminder-time" class="block mb-1.5 text-sm font-medium text-navy">
                                            Jam Pengingat <span class="text-danger" aria-hidden="true">*</span>
                                        </label>
                                        <input id="reminder-time" type="time" name="reminder_time" required
                                            value="{{ $reminderTime }}"
                                            class="w-full h-11 px-4 text-sm text-navy rounded-button bg-white border {{ $errors->has('reminder_time') ? 'border-danger focus:border-danger focus:ring-danger/20' : 'border-slate-300 focus:border-primary focus:ring-primary/20' }} focus:outline-none focus:ring-2">
                                        @error('reminder_time')
                                            <p class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                                                <x-icon name="info" class="w-3.5 h-3.5 shrink-0" /> {{ $message }}
                                            </p>
                                        @enderror
                                    </div>
                                    <label class="flex items-start gap-2.5 min-h-11 py-2.5 text-sm text-slate-700 cursor-pointer">
                                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $reminderActive || ! $reminder ? '1' : '0') === '1')
                                            class="mt-0.5 w-4 h-4 rounded border-slate-300 accent-emerald-600 focus:ring-primary/40">
                                        <span>
                                            <span class="block font-medium text-navy">Aktifkan pengingat</span>
                                            <span class="block text-[11px] text-muted leading-snug">Untuk hari latihan: {{ $reminderDaysText ?: '—' }}</span>
                                        </span>
                                    </label>
                                </div>

                                <p class="text-[11px] text-muted leading-relaxed">
                                    Pengingat tampil di Dashboard pada hari latihan sesuai jam yang dipilih. Ini pengingat di dalam aplikasi, bukan notifikasi email.
                                </p>

                                <div class="flex flex-wrap items-center gap-2">
                                    <x-submit-button variant="primary" size="sm" loading-text="Menyimpan...">
                                        <x-icon name="save" class="w-4 h-4" />
                                        Simpan Pengingat
                                    </x-submit-button>
                                </div>
                            </form>

                            @if ($reminder)
                                <form method="POST" action="{{ route('programs.reminder.destroy', $plan) }}" class="mt-2.5"
                                    onsubmit="return confirm('Hapus pengingat jadwal program ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="inline-flex items-center gap-1.5 min-h-11 px-3 rounded-button text-xs font-semibold text-danger hover:bg-danger/5 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50">
                                        <x-icon name="trash" class="w-4 h-4" />
                                        Hapus Pengingat
                                    </button>
                                </form>
                            @endif
                        @endif
                    </div>
                </details>
            </section>

            {{-- DAFTAR GERAKAN --}}
            <section class="space-y-3.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-headline text-lg sm:text-xl font-bold text-navy">Daftar Latihan</h2>
                        <p class="text-xs text-muted mt-0.5">Lakukan gerakan sesuai urutan dan istirahat di antara set.</p>
                    </div>
                    <x-badge tone="gray">{{ $items->count() }} gerakan</x-badge>
                </div>

                @forelse ($items as $index => $item)
                    @php
                        $exercise = $item->exercise ?? null;
                        $tools = array_values((array) ($exercise?->required_tools ?? []));
                        $contraindicated = array_values((array) ($exercise?->contraindicated ?? []));
                        $exerciseName = $exercise?->name ?? 'Latihan Kustom';
                        $detailUrl = $exercise ? route('exercises.show', $exercise) : null;
                    @endphp
                    <article class="bg-white rounded-card border border-slate-100 shadow-card overflow-hidden">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 md:gap-6 p-4 sm:p-6 items-start">
                            <div class="md:col-span-5">
                                <div class="relative w-full max-w-2xl md:max-w-none mx-auto">
                                    @if ($detailUrl)
                                        <a href="{{ $detailUrl }}"
                                            class="block rounded-2xl group focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                            aria-label="Lihat detail gerakan {{ $exerciseName }}">
                                            <x-exercise-cover :exercise="$exercise" ratio="aspect-video"
                                                class="group-hover:border-primary/50 transition" />
                                        </a>
                                    @else
                                        <x-exercise-cover :exercise="$exercise" ratio="aspect-video" />
                                    @endif
                                    <span class="absolute top-3 left-3 w-8 h-8 rounded-full bg-primary text-white border-2 border-white flex items-center justify-center font-headline font-extrabold text-xs shadow-sm"
                                        aria-hidden="true">{{ $index + 1 }}</span>
                                </div>
                            </div>

                            <div class="md:col-span-7 min-w-0 space-y-3">
                                <div class="flex flex-col items-center text-center md:items-start md:text-left gap-2">
                                    <h3 class="font-headline font-bold text-navy text-base sm:text-lg leading-snug">
                                        @if ($detailUrl)
                                            <a href="{{ $detailUrl }}" class="hover:text-primary-dark transition">{{ $exerciseName }}</a>
                                        @else
                                            {{ $exerciseName }}
                                        @endif
                                    </h3>
                                    <p class="text-xs text-muted">{{ $exercise?->primary_muscle ?? 'Full Body' }}</p>
                                    <div class="flex flex-wrap justify-center md:justify-start gap-1.5">
                                        <x-badge tone="navy">
                                            {{ $item->sets }} set &times; {{ $item->reps }} {{ $item->unit }}
                                        </x-badge>
                                        <x-badge tone="gray">
                                            Istirahat {{ $item->rest_seconds }} detik
                                        </x-badge>
                                        @if ($exercise?->difficulty)
                                            <x-badge :tone="$difficultyTones[$exercise->difficulty] ?? 'green'">
                                                {{ $difficultyLabels[$exercise->difficulty] ?? ucfirst((string) $exercise->difficulty) }}
                                            </x-badge>
                                        @endif
                                    </div>
                                </div>

                                @if ($exercise)
                                    @if (! empty($tools) || ! empty($contraindicated))
                                        <div class="flex flex-wrap justify-center md:justify-start gap-1.5 text-[11px]">
                                            @foreach ($tools as $tool)
                                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-slate-100 text-slate-600">
                                                    <x-icon name="dumbbell" class="w-3 h-3" />
                                                    {{ $tool }}
                                                </span>
                                            @endforeach
                                            @foreach ($contraindicated as $condition)
                                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200">
                                                    <x-icon name="shield" class="w-3 h-3" />
                                                    Hindari bila: {{ $condition }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if ($exercise->description)
                                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">{{ $exercise->description }}</p>
                                    @endif

                                    @if ($exercise->instructions)
                                        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5 sm:p-4 text-xs sm:text-sm text-slate-600 leading-relaxed">
                                            <p class="font-semibold text-navy mb-1">Cara melakukan</p>
                                            <p class="whitespace-pre-line">{{ $exercise->instructions }}</p>
                                        </div>
                                    @endif

                                    <div class="flex justify-center md:justify-start pt-1">
                                        <x-button href="{{ $detailUrl }}" variant="outline" size="sm">
                                            <x-icon name="eye" class="w-4 h-4" />
                                            Lihat Detail Lengkap
                                        </x-button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <x-empty-state icon="dumbbell" title="Belum ada gerakan di program ini"
                        text="Tambahkan gerakan melalui tombol Edit Program agar program ini bisa mulai kamu jalankan.">
                        <x-slot:actions>
                            <x-button href="{{ route('programs.edit', $plan) }}" variant="primary" size="sm">
                                <x-icon name="pencil" class="w-4 h-4" />
                                Edit Program
                            </x-button>
                        </x-slot:actions>
                    </x-empty-state>
                @endforelse
            </section>

            <x-confirm-delete :action="route('programs.destroy', $plan)" method="DELETE"
                :name="$plan->name"
                title="Hapus Program Latihan?"
                text="Program latihan dan seluruh daftar gerakannya akan dihapus permanen. Riwayat latihan yang sudah tercatat tidak ikut terhapus."
                confirm-text="Hapus Program" />
        </div>
    @endif
</x-app-layout>
