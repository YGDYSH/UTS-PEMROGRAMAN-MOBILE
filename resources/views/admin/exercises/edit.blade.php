<x-admin-layout :title="'Edit Gerakan: ' . ($exercise->name ?? 'Gerakan')">
    <x-page-header :title="'Edit Gerakan: ' . ($exercise->name ?? 'Gerakan')"
        subtitle="Perbarui informasi, panduan, alat, kontraindikasi, dan status gerakan.">
        <x-slot:actions>
            <x-button href="{{ route('admin.exercises.show', $exercise) }}" variant="outline" size="sm" class="min-h-11">
                <x-icon name="arrow-left" class="w-4 h-4" />
                Lihat Detail
            </x-button>
            <x-button href="{{ route('admin.exercises.index') }}" variant="ghost" size="sm" class="min-h-11">
                Semua Gerakan
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @include('admin.exercises._form', [
        'exercise' => $exercise,
        'equipmentList' => $equipmentList ?? [],
        'conditionsList' => $conditionsList ?? [],
    ])
</x-admin-layout>
