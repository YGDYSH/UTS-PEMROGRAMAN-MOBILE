@php
    $quotes = $quotes ?? collect();
    $quoteRows = method_exists($quotes, 'getCollection') ? $quotes->getCollection() : collect($quotes);
    $hasSearch = request()->filled('search');
@endphp

<x-admin-layout title="Kelola Kutipan Motivasi">
    <x-page-header title="Kelola Kutipan Motivasi"
        subtitle="Kutipan inspiratif yang tampil di landing page dan dashboard pengguna.">
        <x-slot:actions>
            <x-button href="{{ route('admin.quotes.create') }}" variant="primary" size="md">
                <x-icon name="plus" class="w-4 h-4" />
                Tambah Kutipan
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-5">
        {{-- PENCARIAN --}}
        <form method="GET" action="{{ route('admin.quotes.index') }}"
            x-data="{ loading: false }" x-on:submit="loading = true"
            class="bg-white rounded-card border border-slate-100 shadow-card p-4">
            <div class="flex flex-col sm:flex-row sm:items-end gap-3">
                <div class="flex-1 min-w-0">
                    <x-input name="search" label="Cari Kutipan" :value="request('search')"
                        placeholder="Isi kutipan atau nama penulis..." maxlength="100" />
                </div>
                <div class="flex items-center gap-2">
                    <x-submit-button variant="primary" size="md" loading-text="Mencari..." class="flex-1 sm:flex-none min-h-11">
                        <x-icon name="search" class="w-4 h-4" />
                        Cari
                    </x-submit-button>
                    @if ($hasSearch)
                        <x-button href="{{ route('admin.quotes.index') }}" variant="outline" size="md"
                            class="min-h-11" aria-label="Reset pencarian" title="Reset pencarian">
                            <x-icon name="rotate-ccw" class="w-4 h-4" />
                        </x-button>
                    @endif
                </div>
            </div>
        </form>

        @if ($quoteRows->isEmpty())
            <x-empty-state icon="quote"
                :title="$hasSearch ? 'Kutipan tidak ditemukan' : 'Belum ada kutipan motivasi'"
                text="{{ $hasSearch ? 'Tidak ada kutipan yang cocok dengan kata kunci tersebut. Coba kata kunci lain atau reset pencarian.' : 'Tambahkan kutipan motivasi agar pengguna mendapat semangat di setiap sesi latihan.' }}">
                <x-slot:actions>
                    @if ($hasSearch)
                        <x-button href="{{ route('admin.quotes.index') }}" variant="outline" size="md">
                            <x-icon name="rotate-ccw" class="w-4 h-4" />
                            Reset Pencarian
                        </x-button>
                    @endif
                    <x-button href="{{ route('admin.quotes.create') }}" variant="primary" size="md">
                        <x-icon name="plus" class="w-4 h-4" />
                        Tambah Kutipan
                    </x-button>
                </x-slot:actions>
            </x-empty-state>
        @else
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                <p>
                    Menampilkan <strong class="text-navy">{{ $quoteRows->count() }}</strong> kutipan{{ method_exists($quotes, 'total') && $quotes->total() ? ' dari total ' . $quotes->total() : '' }}.
                </p>
                @if ($hasSearch)
                    <a href="{{ route('admin.quotes.index') }}"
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
                                <th scope="col" class="py-3.5 px-4 font-bold">Kutipan</th>
                                <th scope="col" class="py-3.5 px-4 font-bold">Penulis</th>
                                <th scope="col" class="py-3.5 px-4 font-bold">Status</th>
                                <th scope="col" class="py-3.5 px-4 font-bold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-600">
                            @foreach ($quoteRows as $item)
                                @php
                                    $isActive = (bool) ($item->is_active ?? true);
                                    $deleteModal = 'confirm-delete-' . md5(route('admin.quotes.destroy', $item));
                                @endphp
                                <tr class="hover:bg-slate-50/60 transition-colors align-top">
                                    <td class="py-3.5 px-4 max-w-[420px]">
                                        <div class="flex items-start gap-2.5 min-w-0">
                                            <span class="w-9 h-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0" aria-hidden="true">
                                                <x-icon name="quote" class="w-4 h-4" />
                                            </span>
                                            <p class="leading-relaxed text-navy line-clamp-3">
                                                &ldquo;{{ $item->quote_text ?: 'Tanpa teks kutipan.' }}&rdquo;
                                            </p>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span class="font-semibold text-navy">{{ $item->author ?: '—' }}</span>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <x-badge :tone="$isActive ? 'green' : 'yellow'" dot>
                                            {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                                        </x-badge>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center justify-end gap-1">
                                            <a href="{{ route('admin.quotes.edit', $item) }}"
                                                aria-label="Edit kutipan dari {{ $item->author ?: 'Tanpa Penulis' }}" title="Edit kutipan"
                                                class="min-h-11 min-w-11 rounded-xl flex items-center justify-center text-slate-600 hover:bg-slate-100 hover:text-navy transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                                                <x-icon name="pencil" class="w-4 h-4" />
                                            </a>
                                            <button type="button"
                                                x-on:click="$dispatch('open-modal', '{{ $deleteModal }}')"
                                                aria-label="Hapus kutipan dari {{ $item->author ?: 'Tanpa Penulis' }}" title="Hapus kutipan"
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

            @if (method_exists($quotes, 'links'))
                <div class="mt-6">{{ $quotes->links() }}</div>
            @endif

            @foreach ($quoteRows as $item)
                <x-confirm-delete :action="route('admin.quotes.destroy', $item)" method="DELETE"
                    :name="\Illuminate\Support\Str::limit((string) ($item->quote_text ?? ''), 60)"
                    title="Hapus Kutipan Motivasi?"
                    text="Kutipan yang dihapus tidak dapat dikembalikan. Jika hanya ingin menyembunyikannya sementara, ubah status menjadi nonaktif melalui halaman edit."
                    confirm-text="Hapus Kutipan" />
            @endforeach
        @endif
    </div>
</x-admin-layout>
