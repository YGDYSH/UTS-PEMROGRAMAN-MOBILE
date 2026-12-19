<x-admin-layout title="Edit Kutipan Motivasi">
    <x-page-header title="Edit Kutipan Motivasi"
        subtitle="Perbarui teks, penulis, atau status tampil kutipan.">
        <x-slot:actions>
            <x-button href="{{ route('admin.quotes.index') }}" variant="outline" size="sm" class="min-h-11">
                <x-icon name="arrow-left" class="w-4 h-4" />
                Kembali
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @include('admin.quotes._form', ['quote' => $quote])
</x-admin-layout>
