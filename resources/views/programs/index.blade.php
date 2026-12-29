@php
    extract(require resource_path('views/programs/_meta.php'));
    $plans = $plans ?? collect();
    $hasActiveFilter = request()->filled('search') || request()->filled('goal');
    $programTemplates = $programTemplates ?? [];
    $templateBaseUrl = $templateBaseUrl ?? route('programs.create');
@endphp

<x-app-layout title="Program Latihan">
    <x-page-header title="Program Latihan"
        subtitle="Atur jadwal dan gerakan latihanmu agar konsisten mencapai target kebugaran.">
        <x-slot:actions>
            <x-button href="{{ route('programs.create') }}" variant="primary" size="md">
                <x-icon name="plus" class="w-4 h-4" />
                Buat Program
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-5">
        @if (! $hasActiveFilter)
            @include('programs._templates', [
                'programTemplates' => $programTemplates,
                'templateBaseUrl' => $templateBaseUrl,
            ])
        @endif

        {{-- PENCARIAN & FILTER --}}
        <form method="GET" action="{{ route('programs.index') }}"
            class="bg-white rounded-card border border-slate-100 shadow-card p-4">
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-5">
                    <x-input name="search" label="Cari Program" :value="request('search')"
                        placeholder="Contoh: bakar lemak, pemula..." />
                </div>
                <div class="sm:col-span-4">
                    <x-select name="goal" label="Filter Tujuan" :options="$goalFilterOptions"
                        :value="request('goal')" placeholder="Semua tujuan" />
                </div>
                <div class="sm:col-span-3 flex items-center gap-2">
                    <x-button type="submit" variant="primary" size="md" class="flex-1 min-h-11">
                        <x-icon name="search" class="w-4 h-4" />
                        Cari
                    </x-button>
                    @if ($hasActiveFilter)
                        <x-button href="{{ route('programs.index') }}" variant="outline" size="md"
                            aria-label="Reset pencarian dan filter" title="Reset filter">
                            <x-icon name="rotate-ccw" class="w-4 h-4" />
                        </x-button>
                    @endif
                </div>
            </div>
        </form>

        @if ($plans->isEmpty())
            <x-empty-state icon="dumbbell" title="Belum ada program latihan"
                text="{{ $hasActiveFilter ? 'Tidak ada program yang cocok dengan pencarian atau filter tujuanmu. Coba kata kunci lain atau reset filter.' : 'Buat program pertamamu sesuai tujuan, jadwal, dan alat latihan yang kamu miliki. Kamu juga bisa membuatnya otomatis dari profil.' }}">
                <x-slot:actions>
                    @if ($hasActiveFilter)
                        <x-button href="{{ route('programs.index') }}" variant="outline" size="md">
                            <x-icon name="rotate-ccw" class="w-4 h-4" />
                            Reset Filter
                        </x-button>
                    @endif
                    <x-button href="{{ route('programs.create') }}" variant="primary" size="md">
                        <x-icon name="plus" class="w-4 h-4" />
                        Buat Program Pertama
                    </x-button>
                </x-slot:actions>
            </x-empty-state>
        @else
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                <p>Menampilkan <strong class="text-navy">{{ $plans->count() }}</strong> program{{ $plans->total() ? ' dari total ' . $plans->total() : '' }}.</p>
                @if ($hasActiveFilter)
                    <a href="{{ route('programs.index') }}" class="min-h-11 inline-flex items-center gap-1 font-semibold text-primary-dark hover:underline">
                        <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                        Tampilkan semua
                    </a>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                @foreach ($plans as $plan)
                    @php
                        $items = $plan->items ?? collect();
                        $exercises = $items->map(fn ($item) => $item->exercise)->filter()->values();
                        $levels = $exercises->pluck('difficulty')->filter()->values();
                        $planLevel = $levels->contains('advanced')
                            ? 'advanced'
                            : ($levels->contains('intermediate') ? 'intermediate' : 'beginner');
                        $tools = $exercises
                            ->flatMap(fn ($exercise) => (array) ($exercise->required_tools ?? []))
                            ->filter()
                            ->unique()
                            ->values();
                        $planDays = (array) ($plan->days ?? []);
                        $totalSets = $items->sum(fn ($item) => (int) ($item->sets ?? 0));
                        $goal = $goalMeta[$plan->goal_type] ?? [
                            'label' => ucfirst(str_replace('_', ' ', (string) $plan->goal_type)),
                            'tone' => 'gray',
                            'icon' => 'target',
                        ];
                        $deleteModal = 'confirm-delete-' . md5(route('programs.destroy', $plan));
                    @endphp

                    <article class="group bg-white rounded-card border border-slate-100 shadow-card hover:shadow-soft transition flex flex-col">
                        <div class="p-5 pb-4 flex-1 space-y-3">
                            <div class="flex items-start justify-between gap-2">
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

                                <div class="relative shrink-0" x-data="{ menu: false }" x-on:click.outside="menu = false">
                                    <button type="button" x-on:click="menu = !menu"
                                        aria-label="Opsi program {{ $plan->name }}"
                                        aria-haspopup="true" x-bind:aria-expanded="menu ? 'true' : 'false'"
                                        class="min-h-11 min-w-11 -mt-1 -mr-1 rounded-xl flex items-center justify-center text-muted hover:text-navy hover:bg-slate-100 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                        <x-icon name="more-vertical" class="w-5 h-5" />
                                    </button>
                                    <div x-show="menu" x-cloak x-transition.opacity.duration.150ms
                                        class="absolute right-0 mt-1 w-44 bg-white rounded-xl border border-slate-100 shadow-lg z-20 py-1">
                                        <a href="{{ route('programs.edit', $plan) }}"
                                            class="min-h-11 px-3 py-2.5 flex items-center gap-2 text-sm text-navy hover:bg-slate-50 transition">
                                            <x-icon name="pencil" class="w-4 h-4 text-muted" />
                                            Edit Program
                                        </a>
                                        <button type="button"
                                            x-on:click="menu = false; $dispatch('open-modal', {{ json_encode($deleteModal) }})"
                                            class="w-full min-h-11 px-3 py-2.5 flex items-center gap-2 text-sm text-danger hover:bg-danger/5 transition text-left">
                                            <x-icon name="trash" class="w-4 h-4" />
                                            Hapus Program
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <h2 class="font-headline font-bold text-navy text-lg leading-snug">
                                <a href="{{ route('programs.show', $plan) }}"
                                    class="rounded hover:text-primary-dark transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                    {{ $plan->name }}
                                </a>
                            </h2>

                            @if ($plan->notes)
                                <p class="text-xs sm:text-sm text-muted leading-relaxed line-clamp-2">{{ $plan->notes }}</p>
                            @else
                                <p class="text-xs sm:text-sm text-muted italic">Belum ada catatan program.</p>
                            @endif

                            <div class="flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-slate-600 pt-1">
                                <span class="inline-flex items-center gap-1.5">
                                    <x-icon name="list" class="w-3.5 h-3.5 text-muted" />
                                    {{ $items->count() }} gerakan
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <x-icon name="activity" class="w-3.5 h-3.5 text-muted" />
                                    {{ $totalSets }} set
                                </span>
                            </div>

                            <div class="space-y-2 pt-1">
                                <div class="flex flex-wrap gap-1.5" aria-label="Hari latihan">
                                    @foreach (array_keys($dayLabels) as $dayKey)
                                        @if (in_array($dayKey, $planDays, true))
                                            <span class="inline-flex items-center justify-center min-w-9 min-h-9 px-2 rounded-lg bg-primary/10 text-primary-dark text-[11px] font-bold"
                                                title="{{ $dayFullLabels[$dayKey] }}">
                                                {{ $dayLabels[$dayKey] }}
                                            </span>
                                        @endif
                                    @endforeach
                                    @if (empty($planDays))
                                        <span class="text-[11px] text-muted">Belum ada hari latihan</span>
                                    @endif
                                </div>

                                @if ($tools->isNotEmpty())
                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-muted">
                                        <x-icon name="dumbbell" class="w-3.5 h-3.5" />
                                        @foreach ($tools->take(2) as $tool)
                                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">{{ $tool }}</span>
                                        @endforeach
                                        @if ($tools->count() > 2)
                                            <span>+{{ $tools->count() - 2 }} lainnya</span>
                                        @endif
                                    </div>
                                @else
                                    <div class="flex items-center gap-1.5 text-[11px] text-muted">
                                        <x-icon name="dumbbell" class="w-3.5 h-3.5" />
                                        Tanpa alat khusus
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="px-5 py-3.5 border-t border-slate-100 flex items-center justify-between gap-2">
                            <a href="{{ route('programs.show', $plan) }}"
                                class="inline-flex items-center gap-1.5 min-h-11 px-2 -ml-2 rounded text-xs font-bold text-primary-dark hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                Lihat Detail
                                <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                            </a>
                            <a href="{{ route('programs.edit', $plan) }}"
                                aria-label="Edit program {{ $plan->name }}" title="Edit program"
                                class="inline-flex items-center justify-center min-h-11 min-w-11 rounded-button text-slate-600 hover:bg-slate-100 hover:text-navy transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                <x-icon name="pencil" class="w-4 h-4" />
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            @if (method_exists($plans, 'links'))
                <div class="mt-6">{{ $plans->links() }}</div>
            @endif

            {{-- MODAL KONFIRMASI HAPUS PER PROGRAM --}}
            @foreach ($plans as $plan)
                <x-confirm-delete :action="route('programs.destroy', $plan)" method="DELETE"
                    :name="$plan->name"
                    title="Hapus Program Latihan?"
                    text="Program latihan dan seluruh daftar gerakannya akan dihapus permanen. Riwayat latihan yang sudah tercatat tidak ikut terhapus."
                    confirm-text="Hapus Program" />
            @endforeach
        @endif
    </div>
</x-app-layout>
