@php
    $quote = $quote ?? null;
    $isEdit = $quote !== null;
    $formAction = $isEdit ? route('admin.quotes.update', $quote) : route('admin.quotes.store');
    $submitLabel = $isEdit ? 'Simpan Perubahan' : 'Simpan Kutipan';
    $initialActive = (bool) old('is_active', $quote->is_active ?? true);
@endphp

<form method="POST" action="{{ $formAction }}" class="space-y-5"
    x-data="{ loading: false }" x-on:submit="loading = true">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-danger/30 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-800" role="alert">
            <p class="font-semibold">Periksa kembali isian kutipan:</p>
            <ul class="mt-1 list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6 space-y-4 max-w-2xl">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="font-headline text-base sm:text-lg font-bold text-navy">Isi Kutipan</h2>
            <p class="mt-1 text-xs sm:text-sm text-muted">Tulis kalimat singkat yang membangkitkan semangat pengguna BugarKu.</p>
        </div>

        <x-textarea name="quote_text" label="Teks Kutipan" rows="5" :value="$quote->quote_text ?? ''" required
            placeholder="Contoh: Konsistensi mengalahkan intensitas."
            maxlength="1000" hint="Wajib diisi. Maksimal 1000 karakter." />

        <x-input name="author" label="Penulis / Sumber" :value="$quote->author ?? ''" required
            maxlength="255" placeholder="Contoh: Coach BugarKu" autocomplete="off"
            hint="Wajib diisi. Maksimal 255 karakter." />

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50/60 p-4">
            <div>
                <p class="text-sm font-semibold text-navy">Status Kutipan</p>
                <p class="text-xs text-muted mt-0.5 leading-relaxed">Kutipan nonaktif tetap tersimpan, tetapi tidak ditampilkan ke pengguna.</p>
            </div>
            <input type="hidden" name="is_active" value="0">
            <label for="is_active" class="inline-flex items-center gap-2.5 min-h-11 cursor-pointer select-none shrink-0">
                <input id="is_active" type="checkbox" name="is_active" value="1" class="peer sr-only" @checked($initialActive)>
                <span class="relative inline-flex w-12 h-7 rounded-full bg-slate-300 transition peer-checked:bg-primary after:content-[''] after:absolute after:top-1 after:left-1 after:w-5 after:h-5 after:rounded-full after:bg-white after:shadow-sm after:transition peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-primary/50 peer-focus-visible:ring-offset-2" aria-hidden="true"></span>
                <span class="text-sm font-semibold text-navy">Aktifkan kutipan</span>
            </label>
        </div>
    </section>

    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
        <x-button href="{{ route('admin.quotes.index') }}" variant="ghost" size="md">
            <x-icon name="arrow-left" class="w-4 h-4" />
            Batal
        </x-button>
        <x-submit-button variant="primary" size="md" loading-text="Menyimpan...">
            <x-icon name="save" class="w-4 h-4" />
            {{ $submitLabel }}
        </x-submit-button>
    </div>
</form>
