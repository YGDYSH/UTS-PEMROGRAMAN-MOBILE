@php
    $exercise = $exercise ?? null;
    $difficultyLabels = ['beginner' => 'Pemula', 'intermediate' => 'Menengah', 'advanced' => 'Lanjut'];
    $difficultyTones = ['beginner' => 'green', 'intermediate' => 'yellow', 'advanced' => 'red'];
    $difficulty = (string) ($exercise->difficulty ?? 'beginner');
    $tools = array_values(array_filter((array) ($exercise->required_tools ?? []), fn ($tool) => is_string($tool) && $tool !== ''));
    $contraindicated = array_values(array_filter((array) ($exercise->contraindicated ?? []), fn ($condition) => is_string($condition) && $condition !== ''));
    $isActive = (bool) ($exercise->is_active ?? true);
    $deleteModal = $exercise ? 'confirm-delete-' . md5(route('admin.exercises.destroy', $exercise)) : null;
    $deleteError = $deleteError ?? session('error');
@endphp

<x-admin-layout :title="'Detail Gerakan: ' . ($exercise->name ?? 'Gerakan')">
    <x-page-header :title="$exercise->name ?? 'Detail Gerakan'"
        :subtitle="$exercise->primary_muscle ? 'Otot utama: ' . $exercise->primary_muscle : 'Detail gerakan latihan.'">
        <x-slot:actions>
            <x-button href="{{ route('admin.exercises.index') }}" variant="outline" size="sm" class="min-h-11">
                <x-icon name="arrow-left" class="w-4 h-4" />
                Kembali
            </x-button>
            @if ($exercise)
                <x-button href="{{ route('admin.exercises.edit', $exercise) }}" variant="primary" size="sm" class="min-h-11">
                    <x-icon name="pencil" class="w-4 h-4" />
                    Edit Gerakan
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if (! $exercise)
        <x-empty-state icon="dumbbell" title="Gerakan tidak ditemukan" text="Data gerakan yang kamu cari belum tersedia.">
            <x-slot:actions>
                <x-button href="{{ route('admin.exercises.index') }}" variant="primary" size="md">
                    <x-icon name="arrow-left" class="w-4 h-4" />
                    Kembali ke Daftar
                </x-button>
            </x-slot:actions>
        </x-empty-state>
    @else
        <div class="space-y-5">
            @include('admin.exercises._delete-error', [
                'deleteError' => $deleteError,
                'deleteErrorExercise' => $deleteError ? $exercise : null,
            ])

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <div class="lg:col-span-8 min-w-0 space-y-5">
                    <section class="bg-white rounded-card border border-slate-100 shadow-card overflow-hidden">
                        @if (! empty($exercise->image_path))
                            <img src="{{ asset('storage/' . ltrim((string) $exercise->image_path, '/')) }}"
                                alt="Gambar gerakan {{ $exercise->name ?? '' }}"
                                class="w-full max-h-72 object-cover border-b border-slate-100 bg-slate-50">
                        @else
                            <div class="w-full h-44 sm:h-56 bg-gradient-to-br from-primary/15 via-emerald-50 to-white border-b border-slate-100 flex flex-col items-center justify-center gap-2 text-primary-dark">
                                <x-icon name="dumbbell" class="w-10 h-10" />
                                <p class="text-xs font-medium text-muted">Belum ada gambar untuk gerakan ini</p>
                            </div>
                        @endif

                        <div class="p-5 sm:p-6 space-y-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-badge :tone="$difficultyTones[$difficulty] ?? 'gray'">{{ $difficultyLabels[$difficulty] ?? ucfirst($difficulty) }}</x-badge>
                                <x-badge :tone="$isActive ? 'green' : 'yellow'" dot>{{ $isActive ? 'Aktif' : 'Nonaktif' }}</x-badge>
                                @if (! empty($exercise->category))
                                    <x-badge tone="gray">
                                        <x-icon name="list" class="w-3 h-3" />
                                        {{ $exercise->category }}
                                    </x-badge>
                                @endif
                            </div>

                            <div>
                                <h2 class="font-headline text-lg sm:text-xl font-bold text-navy">{{ $exercise->name ?? 'Tanpa Nama' }}</h2>
                                <p class="mt-1 text-xs sm:text-sm text-muted">Otot utama: <strong class="text-navy">{{ $exercise->primary_muscle ?? '—' }}</strong></p>
                            </div>

                            <div class="pt-1">
                                <h3 class="font-headline font-bold text-navy text-sm">Deskripsi</h3>
                                <p class="mt-1.5 text-xs sm:text-sm text-slate-600 leading-relaxed whitespace-pre-line">{{ $exercise->description ?: 'Belum ada deskripsi gerakan.' }}</p>
                            </div>

                            <div class="pt-1">
                                <h3 class="font-headline font-bold text-navy text-sm">Cara Melakukan</h3>
                                <p class="mt-1.5 text-xs sm:text-sm text-slate-600 leading-relaxed whitespace-pre-line">{{ $exercise->instructions ?: 'Belum ada panduan cara melakukan gerakan.' }}</p>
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
                                <dd class="mt-0.5 font-headline font-bold text-navy text-sm">{{ ! empty($exercise->duration_seconds) ? (int) $exercise->duration_seconds . ' detik' : '—' }}</dd>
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
                            <h2 class="font-headline font-bold text-navy text-base">Kontraindikasi Kondisi</h2>
                            <div class="flex flex-wrap gap-1.5 mt-2">
                                @forelse ($contraindicated as $condition)
                                    <x-badge tone="yellow">
                                        <x-icon name="info" class="w-3 h-3" />
                                        {{ $condition }}
                                    </x-badge>
                                @empty
                                    <p class="text-xs text-muted">Aman untuk semua kondisi tubuh.</p>
                                @endforelse
                            </div>
                        </div>
                    </section>

                    <section class="bg-white rounded-card border border-slate-100 shadow-card p-5 space-y-3">
                        <h2 class="font-headline font-bold text-navy text-base">Status &amp; Tindakan</h2>
                        <form method="POST" action="{{ route('admin.exercises.toggle', $exercise) }}"
                            x-data="{ loading: false }" x-on:submit="loading = true">
                            @csrf
                            @method('PATCH')
                            <x-submit-button :variant="$isActive ? 'outline' : 'primary'" size="md"
                                class="w-full min-h-11"
                                :loading-text="$isActive ? 'Menonaktifkan...' : 'Mengaktifkan...'">
                                <x-icon :name="$isActive ? 'eye-off' : 'eye'" class="w-4 h-4" />
                                {{ $isActive ? 'Nonaktifkan Gerakan' : 'Aktifkan Gerakan' }}
                            </x-submit-button>
                        </form>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <x-button href="{{ route('admin.exercises.edit', $exercise) }}" variant="outline" size="md" class="flex-1 min-h-11">
                                <x-icon name="pencil" class="w-4 h-4" />
                                Edit
                            </x-button>
                            <button type="button" x-on:click="$dispatch('open-modal', '{{ $deleteModal }}')"
                                class="min-h-11 flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-button border border-danger/30 bg-white text-danger text-sm font-headline font-semibold hover:bg-danger/5 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50">
                                <x-icon name="trash" class="w-4 h-4" />
                                Hapus
                            </button>
                        </div>
                    </section>
                </aside>
            </div>

            <x-confirm-delete :action="route('admin.exercises.destroy', $exercise)" method="DELETE"
                :name="$exercise->name ?? null"
                title="Hapus Gerakan Latihan?"
                text="Gerakan yang masih dipakai di program latihan tidak akan terhapus. Jika masih digunakan, nonaktifkan gerakan sebagai alternatif."
                confirm-text="Hapus Gerakan" />
        </div>
    @endif
</x-admin-layout>
