@php
    $condition = $condition ?? null;
    $isEdit = $condition !== null;
    $formAction = $isEdit ? route('admin.conditions.update', $condition) : route('admin.conditions.store');
    $submitLabel = $isEdit ? 'Simpan Perubahan' : 'Simpan Kondisi';
@endphp

<form method="POST" action="{{ $formAction }}" class="space-y-5"
    x-data="{ loading: false }" x-on:submit="loading = true">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-danger/30 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-800" role="alert">
            <p class="font-semibold">Periksa kembali isian kondisi tubuh:</p>
            <ul class="mt-1 list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6 space-y-4 max-w-2xl">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="font-headline text-base sm:text-lg font-bold text-navy">Informasi Kondisi Tubuh</h2>
            <p class="mt-1 text-xs sm:text-sm text-muted">Kondisi ini akan tampil sebagai pilihan kontraindikasi pada pengelolaan gerakan.</p>
        </div>

        <x-input name="name" label="Nama Kondisi" :value="$condition->name ?? ''" required
            maxlength="255" placeholder="Contoh: Nyeri Lutut" autocomplete="off"
            hint="Gunakan nama kondisi yang mudah dipahami pengguna." />

        <x-input name="code" label="Kode Kondisi" :value="$condition->code ?? ''"
            maxlength="50" placeholder="Contoh: knee_pain"
            hint="Opsional. Maksimal 50 karakter." />

        <x-textarea name="description" label="Deskripsi" rows="4" :value="$condition->description ?? ''"
            placeholder="Tuliskan penjelasan singkat tentang kondisi ini..."
            maxlength="500" hint="Opsional. Maksimal 500 karakter." />
    </section>

    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
        <x-button href="{{ route('admin.conditions.index') }}" variant="ghost" size="md">
            <x-icon name="arrow-left" class="w-4 h-4" />
            Batal
        </x-button>
        <x-submit-button variant="primary" size="md" loading-text="Menyimpan...">
            <x-icon name="save" class="w-4 h-4" />
            {{ $submitLabel }}
        </x-submit-button>
    </div>
</form>
