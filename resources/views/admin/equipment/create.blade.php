<x-admin-layout title="Tambah Peralatan">
    <x-page-header title="Tambah Peralatan"
        subtitle="Tambahkan alat bantu latihan baru ke master data BugarKu.">
        <x-slot:actions>
            <x-button href="{{ route('admin.equipment.index') }}" variant="outline" size="sm" class="min-h-11">
                <x-icon name="arrow-left" class="w-4 h-4" />
                Kembali
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @include('admin.equipment._form', ['equipment' => null])
</x-admin-layout>
