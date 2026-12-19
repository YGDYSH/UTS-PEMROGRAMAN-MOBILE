@php
    $equipment = $equipment ?? null;
    $isEdit = $equipment !== null;
    $formAction = $isEdit ? route('admin.equipment.update', $equipment) : route('admin.equipment.store');
    $formMethod = $isEdit ? 'PUT' : 'POST';
    $submitLabel = $isEdit ? 'Simpan Perubahan' : 'Simpan Peralatan';
@endphp

<form method="POST" action="{{ $formAction }}" class="space-y-5"
    x-data="{ loading: false }" x-on:submit="loading = true">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-danger/30 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-800" role="alert">
            <p class="font-semibold">Periksa kembali isian peralatan:</p>
            <ul class="mt-1 list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6 space-y-4 max-w-2xl">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="font-headline text-base sm:text-lg font-bold text-navy">Informasi Peralatan</h2>
            <p class="mt-1 text-xs sm:text-sm text-muted">Nama dan detail singkat peralatan yang ditampilkan di pustaka latihan.</p>
        </div>

        <x-input name="name" label="Nama Peralatan" :value="$equipment->name ?? ''" required
            maxlength="255" placeholder="Contoh: Resistance Band" autocomplete="off"
            hint="Nama ini muncul sebagai pilihan alat pada form gerakan." />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input name="code" label="Kode Peralatan" :value="$equipment->code ?? ''"
                maxlength="50" placeholder="Contoh: resistance_band"
                hint="Opsional. Maksimal 50 karakter." />
            <x-input name="icon" label="Ikon" :value="$equipment->icon ?? ''"
                maxlength="50" placeholder="Contoh: dumbbell"
                hint="Opsional. Maksimal 50 karakter." />
        </div>

        <x-textarea name="description" label="Deskripsi" rows="4" :value="$equipment->description ?? ''"
            placeholder="Tuliskan deskripsi singkat peralatan ini..."
            maxlength="500" hint="Opsional. Maksimal 500 karakter." />
    </section>

    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
        <x-button href="{{ route('admin.equipment.index') }}" variant="ghost" size="md">
            <x-icon name="arrow-left" class="w-4 h-4" />
            Batal
        </x-button>
        <x-submit-button variant="primary" size="md" loading-text="Menyimpan...">
            <x-icon name="save" class="w-4 h-4" />
            {{ $submitLabel }}
        </x-submit-button>
    </div>
</form>
