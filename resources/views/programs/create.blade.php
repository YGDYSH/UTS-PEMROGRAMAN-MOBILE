<x-app-layout title="Buat Program Latihan">
    <div x-data="programForm()" class="space-y-5">
        <x-page-header title="Buat Program Latihan"
            subtitle="Susun jadwal dan gerakan latihanmu. Kamu bisa mengisi manual atau memakai program otomatis dari profil.">
            <x-slot:actions>
                <x-button href="{{ route('programs.index') }}" variant="outline" size="sm">
                    <x-icon name="arrow-left" class="w-4 h-4" />
                    Kembali
                </x-button>
                <x-button type="button" variant="accent" size="sm"
                    x-on:click="generateAuto()" x-bind:disabled="loadingAuto"
                    x-bind:aria-busy="loadingAuto ? 'true' : 'false'">
                    <svg x-show="loadingAuto" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                        <path d="M21 12a9 9 0 1 1-9-9" />
                    </svg>
                    <x-icon name="rotate-ccw" x-show="!loadingAuto" class="w-4 h-4" />
                    <span x-show="!loadingAuto">Buat Program Otomatis</span>
                    <span x-show="loadingAuto" x-cloak>Menyusun...</span>
                </x-button>
            </x-slot:actions>
        </x-page-header>

        @include('programs._templates', [
            'programTemplates' => $programTemplates ?? [],
            'templateBaseUrl' => $templateBaseUrl ?? route('programs.create'),
            'templateSelectedSlug' => $templatePrefill['slug'] ?? null,
        ])

        @include('programs._form', [
            'mode' => 'create',
            'formAction' => route('programs.store'),
            'formMethod' => 'POST',
            'submitLabel' => 'Simpan Program',
        ])
    </div>
</x-app-layout>
