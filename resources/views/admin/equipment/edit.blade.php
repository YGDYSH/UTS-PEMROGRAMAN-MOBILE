<x-admin-layout :title="'Edit Peralatan: ' . ($equipment->name ?? 'Peralatan')">
    <x-page-header :title="'Edit Peralatan: ' . ($equipment->name ?? 'Peralatan')"
        subtitle="Perbarui nama, kode, ikon, atau deskripsi peralatan.">
        <x-slot:actions>
            <x-button href="{{ route('admin.equipment.index') }}" variant="outline" size="sm" class="min-h-11">
                <x-icon name="arrow-left" class="w-4 h-4" />
                Kembali
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @include('admin.equipment._form', ['equipment' => $equipment])
</x-admin-layout>
