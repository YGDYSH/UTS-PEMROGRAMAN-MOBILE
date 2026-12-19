<x-admin-layout title="Tambah Kutipan Motivasi">
    <x-page-header title="Tambah Kutipan Motivasi"
        subtitle="Tambahkan kutipan baru yang akan tampil di landing page dan dashboard.">
        <x-slot:actions>
            <x-button href="{{ route('admin.quotes.index') }}" variant="outline" size="sm" class="min-h-11">
                <x-icon name="arrow-left" class="w-4 h-4" />
                Kembali
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @include('admin.quotes._form', ['quote' => null])
</x-admin-layout>
