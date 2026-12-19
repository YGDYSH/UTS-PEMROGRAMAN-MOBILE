@php
    $exercises = $exercises ?? collect();
    $exerciseRows = method_exists($exercises, 'getCollection') ? $exercises->getCollection() : collect($exercises);

    $deleteError = $deleteError ?? session('error');
    $deleteErrorExercise = null;
    if (! empty($deleteError) && preg_match('/Gerakan "([^"]+)"/u', (string) $deleteError, $matchedName)) {
        $deleteErrorExercise = $exerciseRows->first(fn ($item) => (string) ($item->name ?? '') === $matchedName[1]);
    }

    $hasSearch = request()->filled('search');
    $difficultyLabels = ['beginner' => 'Pemula', 'intermediate' => 'Menengah', 'advanced' => 'Lanjut'];
    $difficultyTones = ['beginner' => 'green', 'intermediate' => 'yellow', 'advanced' => 'red'];
@endphp

<x-admin-layout title="Kelola Gerakan Latihan">
    <x-page-header title="Kelola Gerakan Latihan"
        subtitle="Tambah, ubah, nonaktifkan, atau hapus gerakan pada pustaka latihan BugarKu.">
        <x-slot:actions>
            <x-button href="{{ route('admin.exercises.create') }}" variant="primary" size="md">
                <x-icon name="plus" class="w-4 h-4" />
                Tambah Gerakan
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-5">
        @include('admin.exercises._delete-error', [
            'deleteError' => $deleteError,
            'deleteErrorExercise' => $deleteErrorExercise,
        ])

        {{-- PENCARIAN --}}
        <form method="GET" action="{{ route('admin.exercises.index') }}"
            x-data="{ loading: false }" x-on:submit="loading = true"
            class="bg-white rounded-card border border-slate-100 shadow-card p-4">
            <div class="flex flex-col sm:flex-row sm:items-end gap-3">
                <div class="flex-1 min-w-0">
                    <x-input name="search" label="Cari Gerakan" :value="request('search')"
                        placeholder="Nama gerakan atau otot utama..." maxlength="100" />
                </div>
                <div class="flex items-center gap-2">
                    <x-submit-button variant="primary" size="md" loading-text="Mencari..." class="flex-1 sm:flex-none min-h-11">
                        <x-icon name="search" class="w-4 h-4" />
                        Cari
                    </x-submit-button>
                    @if ($hasSearch)
                        <x-button href="{{ route('admin.exercises.index') }}" variant="outline" size="md"
                            class="min-h-11" aria-label="Reset pencarian" title="Reset pencarian">
                            <x-icon name="rotate-ccw" class="w-4 h-4" />
                        </x-button>
                    @endif
                </div>
            </div>
        </form>

        @if ($exerciseRows->isEmpty())
            <x-empty-state icon="dumbbell"
                :title="$hasSearch ? 'Gerakan tidak ditemukan' : 'Belum ada gerakan latihan'"
                text="{{ $hasSearch ? 'Tidak ada gerakan yang cocok dengan kata kunci tersebut. Coba kata kunci lain atau reset pencarian.' : 'Tambahkan gerakan pertama agar pustaka latihan BugarKu bisa dipakai di rekomendasi dan program pengguna.' }}">
                <x-slot:actions>
                    @if ($hasSearch)
                        <x-button href="{{ route('admin.exercises.index') }}" variant="outline" size="md">
                            <x-icon name="rotate-ccw" class="w-4 h-4" />
                            Reset Pencarian
                        </x-button>
                    @endif
                    <x-button href="{{ route('admin.exercises.create') }}" variant="primary" size="md">
                        <x-icon name="plus" class="w-4 h-4" />
                        Tambah Gerakan
                    </x-button>
                </x-slot:actions>
            </x-empty-state>
        @else
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                <p>
                    Menampilkan <strong class="text-navy">{{ $exerciseRows->count() }}</strong> gerakan{{ method_exists($exercises, 'total') && $exercises->total() ? ' dari total ' . $exercises->total() : '' }}.
                </p>
                @if ($hasSearch)
                    <a href="{{ route('admin.exercises.index') }}"
                        class="min-h-11 inline-flex items-center gap-1 font-semibold text-primary-dark hover:underline">
                        <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                        Tampilkan semua
                    </a>
                @endif
            </div>

            <div class="bg-white rounded-card border border-slate-100 shadow-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[820px] text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-navy text-[11px] sm:text-xs">
                                <th scope="col" class="py-3.5 px-4 font-bold">Gerakan</th>
                                <th scope="col" class="py-3.5 px-4 font-bold">Otot &amp; Alat</th>
                                <th scope="col" class="py-3.5 px-4 font-bold">Level</th>
                                <th scope="col" class="py-3.5 px-4 font-bold">Status</th>
                                <th scope="col" class="py-3.5 px-4 font-bold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-600">
                            @foreach ($exerciseRows as $exercise)
                                @php
                                    $exerciseId = $exercise->getKey() ?? $exercise->id ?? null;
                                    $difficulty = (string) ($exercise->difficulty ?? 'beginner');
                                    $tools = array_values(array_filter((array) ($exercise->required_tools ?? []), fn ($tool) => is_string($tool) && $tool !== ''));
                                    $isActive = (bool) ($exercise->is_active ?? true);
                                    $deleteModal = 'confirm-delete-' . md5(route('admin.exercises.destroy', $exercise));
                                @endphp
                                <tr class="hover:bg-slate-50/60 transition-colors align-top">
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-start gap-3 min-w-0">
                                            @if (! empty($exercise->image_path))
                                                <img src="{{ asset('storage/' . ltrim($exercise->image_path, '/')) }}"
                                                    alt="Gambar gerakan {{ $exercise->name ?? '' }}"
                                                    class="w-11 h-11 rounded-xl object-cover border border-slate-200 shrink-0 bg-slate-50">
                                            @else
                                                <span class="w-11 h-11 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0" aria-hidden="true">
                                                    <x-icon name="dumbbell" class="w-5 h-5" />
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="font-semibold text-navy">{{ $exercise->name ?? 'Tanpa Nama' }}</p>
                                                <p class="text-[11px] text-muted mt-0.5">
                                                    {{ $exercise->category ?? 'Tanpa kategori' }}
                                                    @if (! empty($exercise->duration_seconds))
                                                        &middot; {{ (int) $exercise->duration_seconds }} detik/gerakan
                                                    @endif
                                                </p>
                                                <p class="text-[11px] text-muted">
                                                    {{ (int) ($exercise->sets_default ?? 3) }} set &times; {{ (int) ($exercise->reps_default ?? 12) }} repetisi
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <p class="font-medium text-navy">{{ $exercise->primary_muscle ?? '—' }}</p>
                                        <div class="flex flex-wrap gap-1 mt-1.5 max-w-[220px]">
                                            @forelse (array_slice($tools, 0, 2) as $tool)
                                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-medium">{{ $tool }}</span>
                                            @empty
                                                <span class="text-[11px] text-muted">Tanpa alat khusus</span>
                                            @endforelse
                                            @if (count($tools) > 2)
                                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-medium">+{{ count($tools) - 2 }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <x-badge :tone="$difficultyTones[$difficulty] ?? 'gray'">
                                            {{ $difficultyLabels[$difficulty] ?? ucfirst($difficulty) }}
                                        </x-badge>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex flex-col items-start gap-1.5">
                                            <x-badge :tone="$isActive ? 'green' : 'yellow'" dot>{{ $isActive ? 'Aktif' : 'Nonaktif' }}</x-badge>
                                            <form method="POST" action="{{ route('admin.exercises.toggle', $exercise) }}"
                                                x-data="{ loading: false }" x-on:submit="loading = true">
                                                @csrf
                                                @method('PATCH')
                                                <x-submit-button :variant="$isActive ? 'outline' : 'primary'" size="sm"
                                                    class="min-h-11"
                                                    :loading-text="$isActive ? 'Menonaktifkan...' : 'Mengaktifkan...'"
                                                    :aria-label="($isActive ? 'Nonaktifkan gerakan ' : 'Aktifkan gerakan ') . ($exercise->name ?? '')">
                                                    <x-icon :name="$isActive ? 'eye-off' : 'eye'" class="w-4 h-4" />
                                                    {{ $isActive ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </x-submit-button>
                                            </form>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center justify-end gap-1">
                                            <a href="{{ route('admin.exercises.show', $exercise) }}"
                                                aria-label="Lihat detail gerakan {{ $exercise->name ?? '' }}" title="Lihat detail"
                                                class="min-h-11 min-w-11 rounded-xl flex items-center justify-center text-slate-600 hover:bg-slate-100 hover:text-navy transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                                <x-icon name="eye" class="w-4 h-4" />
                                            </a>
                                            <a href="{{ route('admin.exercises.edit', $exercise) }}"
                                                aria-label="Edit gerakan {{ $exercise->name ?? '' }}" title="Edit gerakan"
                                                class="min-h-11 min-w-11 rounded-xl flex items-center justify-center text-slate-600 hover:bg-slate-100 hover:text-navy transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                                <x-icon name="pencil" class="w-4 h-4" />
                                            </a>
                                            <button type="button"
                                                x-on:click="$dispatch('open-modal', '{{ $deleteModal }}')"
                                                aria-label="Hapus gerakan {{ $exercise->name ?? '' }}" title="Hapus gerakan"
                                                class="min-h-11 min-w-11 rounded-xl flex items-center justify-center text-danger hover:bg-danger/10 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50">
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if (method_exists($exercises, 'links'))
                <div class="mt-6">{{ $exercises->links() }}</div>
            @endif

            {{-- MODAL KONFIRMASI HAPUS PER GERAKAN --}}
            @foreach ($exerciseRows as $exercise)
                <x-confirm-delete :action="route('admin.exercises.destroy', $exercise)" method="DELETE"
                    :name="$exercise->name ?? null"
                    title="Hapus Gerakan Latihan?"
                    text="Gerakan yang masih dipakai di program latihan tidak akan terhapus. Jika masih digunakan, nonaktifkan gerakan sebagai alternatif."
                    confirm-text="Hapus Gerakan" />
            @endforeach
        @endif
    </div>
</x-admin-layout>
