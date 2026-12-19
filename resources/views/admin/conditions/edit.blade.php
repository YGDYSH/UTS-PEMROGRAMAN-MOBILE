<x-admin-layout :title="'Edit Kondisi: ' . ($condition->name ?? 'Kondisi')">
    <x-page-header :title="'Edit Kondisi: ' . ($condition->name ?? 'Kondisi')"
        subtitle="Perbarui nama, kode, atau deskripsi kondisi tubuh.">
        <x-slot:actions>
            <x-button href="{{ route('admin.conditions.index') }}" variant="outline" size="sm" class="min-h-11">
                <x-icon name="arrow-left" class="w-4 h-4" />
                Kembali
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @include('admin.conditions._form', ['condition' => $condition])
</x-admin-layout>
