<x-admin-layout title="Tambah Gerakan Latihan">
    <x-page-header title="Tambah Gerakan Latihan"
        subtitle="Lengkapi informasi gerakan, panduan, alat, dan kondisi yang perlu diperhatikan.">
        <x-slot:actions>
            <x-button href="{{ route('admin.exercises.index') }}" variant="outline" size="sm" class="min-h-11">
                <x-icon name="arrow-left" class="w-4 h-4" />
                Kembali
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @include('admin.exercises._form', [
        'exercise' => null,
        'equipmentList' => $equipmentList ?? [],
        'conditionsList' => $conditionsList ?? [],
    ])
</x-admin-layout>
