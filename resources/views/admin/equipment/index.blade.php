@php
    $equipment = $equipment ?? collect();
    $equipmentRows = method_exists($equipment, 'getCollection') ? $equipment->getCollection() : collect($equipment);
    $hasSearch = request()->filled('search');
@endphp

<x-admin-layout title="Kelola Peralatan">
    <x-page-header title="Kelola Peralatan"
        subtitle="Daftar alat bantu latihan yang bisa dipilih pada gerakan dan program.">
        <x-slot:actions>
            <x-button href="{{ route('admin.equipment.create') }}" variant="primary" size="md">
                <x-icon name="plus" class="w-4 h-4" />
                Tambah Peralatan
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-5">
        {{-- PENCARIAN --}}
        <form method="GET" action="{{ route('admin.equipment.index') }}"
            x-data="{ loading: false }" x-on:submit="loading = true"
            class="bg-white rounded-card border border-slate-100 shadow-card p-4">
            <div class="flex flex-col sm:flex-row sm:items-end gap-3">
                <div class="flex-1 min-w-0">
                    <x-input name="search" label="Cari Peralatan" :value="request('search')"
                        placeholder="Nama peralatan..." maxlength="100" />
                </div>
                <div class="flex items-center gap-2">
                    <x-submit-button variant="primary" size="md" loading-text="Mencari..." class="flex-1 sm:flex-none min-h-11">
                        <x-icon name="search" class="w-4 h-4" />
                        Cari
                    </x-submit-button>
                    @if ($hasSearch)
                        <x-button href="{{ route('admin.equipment.index') }}" variant="outline" size="md"
                            class="min-h-11" aria-label="Reset pencarian" title="Reset pencarian">
                            <x-icon name="rotate-ccw" class="w-4 h-4" />
                        </x-button>
                    @endif
                </div>
            </div>
        </form>

        @if ($equipmentRows->isEmpty())
            <x-empty-state icon="dumbbell"
                :title="$hasSearch ? 'Peralatan tidak ditemukan' : 'Belum ada peralatan'"
                text="{{ $hasSearch ? 'Tidak ada peralatan yang cocok dengan kata kunci tersebut. Coba kata kunci lain atau reset pencarian.' : 'Tambahkan peralatan latihan agar bisa dipilih saat mengelola gerakan.' }}">
                <x-slot:actions>
                    @if ($hasSearch)
                        <x-button href="{{ route('admin.equipment.index') }}" variant="outline" size="md">
                            <x-icon name="rotate-ccw" class="w-4 h-4" />
                            Reset Pencarian
                        </x-button>
                    @endif
                    <x-button href="{{ route('admin.equipment.create') }}" variant="primary" size="md">
                        <x-icon name="plus" class="w-4 h-4" />
                        Tambah Peralatan
                    </x-button>
                </x-slot:actions>
            </x-empty-state>
        @else
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                <p>
                    Menampilkan <strong class="text-navy">{{ $equipmentRows->count() }}</strong> peralatan{{ method_exists($equipment, 'total') && $equipment->total() ? ' dari total ' . $equipment->total() : '' }}.
                </p>
                @if ($hasSearch)
                    <a href="{{ route('admin.equipment.index') }}"
                        class="min-h-11 inline-flex items-center gap-1 font-semibold text-primary-dark hover:underline">
                        <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                        Tampilkan semua
                    </a>
                @endif
            </div>

            <div class="bg-white rounded-card border border-slate-100 shadow-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-navy text-[11px] sm:text-xs">
                                <th scope="col" class="py-3.5 px-4 font-bold">Nama Peralatan</th>
                                <th scope="col" class="py-3.5 px-4 font-bold">Kode</th>
                                <th scope="col" class="py-3.5 px-4 font-bold">Ikon</th>
                                <th scope="col" class="py-3.5 px-4 font-bold">Deskripsi</th>
                                <th scope="col" class="py-3.5 px-4 font-bold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-600">
                            @foreach ($equipmentRows as $item)
                                @php
                                    $itemName = $item->name ?? 'Tanpa Nama';
                                    $deleteModal = 'confirm-delete-' . md5(route('admin.equipment.destroy', $item));
                                @endphp
                                <tr class="hover:bg-slate-50/60 transition-colors align-top">
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-start gap-2.5 min-w-0">
                                            <span class="w-9 h-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0" aria-hidden="true">
                                                <x-icon name="dumbbell" class="w-4 h-4" />
                                            </span>
                                            <span class="font-semibold text-navy">{{ $itemName }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if (! empty($item->code))
                                            <code class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-mono">{{ $item->code }}</code>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if (! empty($item->icon))
                                            <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-mono">{{ $item->icon }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 max-w-[280px]">
                                        <p class="line-clamp-2 leading-relaxed">{{ $item->description ?: 'Tanpa deskripsi.' }}</p>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center justify-end gap-1">
                                            <a href="{{ route('admin.equipment.edit', $item) }}"
                                                aria-label="Edit peralatan {{ $itemName }}" title="Edit peralatan"
                                                class="min-h-11 min-w-11 rounded-xl flex items-center justify-center text-slate-600 hover:bg-slate-100 hover:text-navy transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                                <x-icon name="pencil" class="w-4 h-4" />
                                            </a>
                                            <button type="button"
                                                x-on:click="$dispatch('open-modal', '{{ $deleteModal }}')"
                                                aria-label="Hapus peralatan {{ $itemName }}" title="Hapus peralatan"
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

            @if (method_exists($equipment, 'links'))
                <div class="mt-6">{{ $equipment->links() }}</div>
            @endif

            @foreach ($equipmentRows as $item)
                <x-confirm-delete :action="route('admin.equipment.destroy', $item)" method="DELETE"
                    :name="$item->name ?? null"
                    title="Hapus Peralatan?"
                    text="Peralatan yang dihapus tidak dapat dikembalikan. Pastikan peralatan ini tidak lagi dipakai pada gerakan latihan."
                    confirm-text="Hapus Peralatan" />
            @endforeach
        @endif
    </div>
</x-admin-layout>
