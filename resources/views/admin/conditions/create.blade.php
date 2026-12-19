<x-admin-layout title="Tambah Kondisi Tubuh">
    <x-page-header title="Tambah Kondisi Tubuh"
        subtitle="Tambahkan kondisi tubuh baru ke master data kontraindikasi BugarKu.">
        <x-slot:actions>
            <x-button href="{{ route('admin.conditions.index') }}" variant="outline" size="sm" class="min-h-11">
                <x-icon name="arrow-left" class="w-4 h-4" />
                Kembali
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @include('admin.conditions._form', ['condition' => null])
</x-admin-layout>
