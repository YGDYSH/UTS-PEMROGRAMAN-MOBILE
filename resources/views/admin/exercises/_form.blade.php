@php
    $exercise = $exercise ?? null;
    $isEdit = $exercise !== null;
    $formAction = $formAction ?? ($isEdit ? route('admin.exercises.update', $exercise) : route('admin.exercises.store'));
    $formMethod = $formMethod ?? ($isEdit ? 'PUT' : 'POST');
    $submitLabel = $submitLabel ?? ($isEdit ? 'Simpan Perubahan' : 'Simpan Gerakan');

    $normalizeOptions = function ($list): array {
        if ($list === null) {
            return [];
        }
        $items = $list instanceof \Illuminate\Support\Collection ? $list->all() : (is_array($list) ? $list : (array) $list);
        $names = array_map(fn ($item) => is_object($item) ? ($item->name ?? null) : $item, $items);
        return array_values(array_filter($names, fn ($name) => is_string($name) && $name !== ''));
    };
    $toolOptions = $normalizeOptions($equipmentList ?? []);
    $conditionOptions = $normalizeOptions($conditionsList ?? []);

    $selectedTools = array_values(array_map('strval', (array) old('required_tools', $exercise->required_tools ?? [])));
    $selectedConditions = array_values(array_map('strval', (array) old('contraindicated', $exercise->contraindicated ?? [])));

    $difficultyOptions = ['beginner' => 'Pemula', 'intermediate' => 'Menengah', 'advanced' => 'Lanjut'];
    $initialDifficulty = old('difficulty', $exercise->difficulty ?? 'beginner');
    $initialActive = (bool) old('is_active', $exercise->is_active ?? true);
    $existingImageUrl = ($isEdit && ! empty($exercise->image_path))
        ? asset('storage/' . ltrim((string) $exercise->image_path, '/'))
        : '';
@endphp

<form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" class="space-y-5"
    data-existing-image="{{ $existingImageUrl }}"
    x-data="{
        loading: false,
        initialPreview: '',
        previewUrl: '',
        fileName: '',
        fileError: '',
        onFileChange(event) {
            const file = event.target.files && event.target.files[0];
            this.fileError = '';
            if (!file) {
                this.fileName = '';
                this.previewUrl = this.initialPreview;
                return;
            }
            if (!file.type || !file.type.startsWith('image/')) {
                this.fileError = 'File harus berupa gambar (JPG, PNG, atau WEBP).';
                event.target.value = '';
                this.fileName = '';
                this.previewUrl = this.initialPreview;
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                this.fileError = 'Ukuran gambar maksimal 2 MB.';
                event.target.value = '';
                this.fileName = '';
                this.previewUrl = this.initialPreview;
                return;
            }
            this.fileName = file.name;
            const reader = new FileReader();
            reader.onload = (loadEvent) => { this.previewUrl = loadEvent.target.result; };
            reader.readAsDataURL(file);
        },
    }"
    x-init="initialPreview = $el.dataset.existingImage || ''; previewUrl = initialPreview"
    x-on:submit="loading = true">
    @csrf
    @if (strtoupper($formMethod) !== 'POST')
        @method($formMethod)
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-danger/30 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-800" role="alert">
            <p class="font-semibold">Periksa kembali isian gerakan:</p>
            <ul class="mt-1 list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        <div class="xl:col-span-8 min-w-0 space-y-5">
            {{-- INFORMASI DASAR --}}
            <section class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6 space-y-5">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="font-headline text-base sm:text-lg font-bold text-navy">Informasi Dasar</h2>
                    <p class="mt-1 text-xs sm:text-sm text-muted">Nama, kelompok otot, tingkat kesulitan, dan kategori gerakan.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input name="name" label="Nama Gerakan" :value="$exercise->name ?? ''" required
                        maxlength="255" placeholder="Contoh: Wall Push-up" autocomplete="off" />
                    <x-input name="primary_muscle" label="Otot Utama" :value="$exercise->primary_muscle ?? ''" required
                        maxlength="100" placeholder="Contoh: Dada & Lengan" autocomplete="off" />
                    <x-select name="difficulty" label="Level Kesulitan" :options="$difficultyOptions"
                        :value="$initialDifficulty" required />
                    <x-input name="category" label="Kategori" :value="$exercise->category ?? ''"
                        maxlength="100" placeholder="Contoh: Kekuatan, Kardio, Mobilitas" />
                </div>
            </section>

            {{-- PANDUAN & MEDIA --}}
            <section class="bg-white rounded-card border border-slate-200 shadow-card p-5 sm:p-6 space-y-5">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="font-headline text-base sm:text-lg font-bold text-navy">Panduan &amp; Media</h2>
                    <p class="mt-1 text-xs sm:text-sm text-muted">Jelaskan manfaat dan langkah gerakan agar mudah diikuti pengguna pemula.</p>
                </div>

                <x-textarea name="description" label="Deskripsi Gerakan" rows="3" :value="$exercise->description ?? ''"
                    placeholder="Tuliskan manfaat singkat gerakan ini..." maxlength="1000"
                    hint="Opsional. Tampil di kartu rekomendasi dan halaman detail gerakan." />

                <x-textarea name="instructions" label="Cara Melakukan" rows="5" :value="$exercise->instructions ?? ''"
                    placeholder="Tuliskan langkah-langkah melakukan gerakan dengan aman..."
                    hint="Opsional. Gunakan bahasa sederhana yang mudah diikuti pemula." />

                <div>
                    <label for="image" class="block mb-1.5 text-sm font-medium text-navy">
                        Gambar Gerakan <span class="text-xs font-normal text-muted">(opsional)</span>
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                        <div>
                            <input id="image" name="image" type="file" accept="image/png,image/jpeg,image/webp"
                                x-on:change="onFileChange($event)"
                                @error('image') aria-invalid="true" aria-describedby="image-error" @enderror
                                class="block w-full min-h-11 py-1.5 text-xs sm:text-sm text-slate-600 rounded-button border border-slate-300 bg-white cursor-pointer file:mr-3 file:py-2.5 file:px-4 file:border-0 file:border-r file:border-slate-200 file:bg-primary/10 file:text-primary-dark file:font-headline file:font-semibold hover:file:bg-primary/15 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                            <p class="mt-1.5 text-xs text-muted">Format JPG, PNG, atau WEBP. Maksimal 2 MB. Biarkan kosong bila tidak ingin mengganti gambar.</p>
                            @error('image')
                                <p id="image-error" class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                                    <x-icon name="info" class="w-3.5 h-3.5 shrink-0" />
                                    {{ $message }}
                                </p>
                            @enderror
                            <p class="mt-1.5 text-xs text-primary-dark" x-show="fileName" x-cloak x-text="'File dipilih: ' + fileName"></p>
                            <p class="mt-1.5 flex items-center gap-1 text-xs text-danger" x-show="fileError" x-cloak role="alert">
                                <x-icon name="info" class="w-3.5 h-3.5 shrink-0" />
                                <span x-text="fileError"></span>
                            </p>
                        </div>
                        <div>
                            <div x-show="previewUrl" x-cloak
                                class="relative w-full max-w-xs aspect-video rounded-2xl overflow-hidden border border-slate-200 bg-slate-50">
                                <img :src="previewUrl || null" alt="Pratinjau gambar gerakan" class="w-full h-full object-cover">
                            </div>
                            <div x-show="!previewUrl" class="w-full max-w-xs aspect-video rounded-2xl border border-dashed border-slate-300 bg-slate-50 flex flex-col items-center justify-center gap-2 px-4 text-center text-muted">
                                <x-icon name="image" class="w-7 h-7" />
                                <p class="text-[11px] leading-relaxed">Belum ada gambar.<br>Pratinjau muncul setelah file dipilih.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ALAT & KONTRADIKSI --}}
            <section class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6 space-y-5">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="font-headline text-base sm:text-lg font-bold text-navy">Alat &amp; Kondisi</h2>
                    <p class="mt-1 text-xs sm:text-sm text-muted">Tentukan alat yang dibutuhkan dan kondisi tubuh yang perlu berhati-hati dengan gerakan ini.</p>
                </div>

                <fieldset>
                    <legend class="block mb-1 text-sm font-medium text-navy">Alat yang Dibutuhkan</legend>
                    <p class="text-xs text-muted mb-2.5">Pilih satu atau lebih alat. Biarkan kosong bila gerakan tidak membutuhkan alat khusus.</p>
                    @if (count($toolOptions) > 0)
                        <div class="flex flex-wrap gap-2">
                            @foreach ($toolOptions as $tool)
                                <x-chip name="required_tools" :value="$tool" :checked="in_array($tool, $selectedTools, true)">
                                    {{ $tool }}
                                </x-chip>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-muted italic">Belum ada data peralatan di master data. Tambahkan peralatan terlebih dahulu bila diperlukan.</p>
                    @endif
                    @error('required_tools')
                        <p class="mt-1.5 flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5 shrink-0" /> {{ $message }}</p>
                    @enderror
                    @error('required_tools.*')
                        <p class="mt-1.5 flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5 shrink-0" /> {{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset>
                    <legend class="block mb-1 text-sm font-medium text-navy">Kontraindikasi Kondisi</legend>
                    <p class="text-xs text-muted mb-2.5">Pilih kondisi tubuh yang sebaiknya menghindari gerakan ini. Biarkan kosong bila aman untuk semua kondisi.</p>
                    @if (count($conditionOptions) > 0)
                        <div class="flex flex-wrap gap-2">
                            @foreach ($conditionOptions as $condition)
                                <x-chip name="contraindicated" :value="$condition" :checked="in_array($condition, $selectedConditions, true)" tone="orange">
                                    {{ $condition }}
                                </x-chip>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-muted italic">Belum ada data kondisi tubuh di master data.</p>
                    @endif
                    @error('contraindicated')
                        <p class="mt-1.5 flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5 shrink-0" /> {{ $message }}</p>
                    @enderror
                    @error('contraindicated.*')
                        <p class="mt-1.5 flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5 shrink-0" /> {{ $message }}</p>
                    @enderror
                </fieldset>
            </section>

            {{-- SETELAN & STATUS --}}
            <section class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6 space-y-5">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="font-headline text-base sm:text-lg font-bold text-navy">Setelan Latihan &amp; Status</h2>
                    <p class="mt-1 text-xs sm:text-sm text-muted">Nilai bawaan dipakai saat gerakan ditambahkan ke program latihan.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <x-input name="duration_seconds" label="Durasi (detik)" type="number" min="5" max="600"
                        :value="$exercise->duration_seconds ?? 45" placeholder="45" hint="Rentang 5–600 detik." />
                    <x-input name="reps_default" label="Repetisi Default" type="number" min="1" max="100"
                        :value="$exercise->reps_default ?? 12" placeholder="12" hint="Rentang 1–100." />
                    <x-input name="sets_default" label="Set Default" type="number" min="1" max="10"
                        :value="$exercise->sets_default ?? 3" placeholder="3" hint="Rentang 1–10." />
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50/60 p-4">
                    <div>
                        <p class="text-sm font-semibold text-navy">Status Gerakan</p>
                        <p class="text-xs text-muted mt-0.5 leading-relaxed">Gerakan nonaktif tetap tersimpan, tetapi tidak muncul di rekomendasi dan form program baru.</p>
                    </div>
                    <input type="hidden" name="is_active" value="0">
                    <label for="is_active" class="inline-flex items-center gap-2.5 min-h-11 cursor-pointer select-none shrink-0">
                        <input id="is_active" type="checkbox" name="is_active" value="1" class="peer sr-only" @checked($initialActive)>
                        <span class="relative inline-flex w-12 h-7 rounded-full bg-slate-300 transition peer-checked:bg-primary after:content-[''] after:absolute after:top-1 after:left-1 after:w-5 after:h-5 after:rounded-full after:bg-white after:shadow-sm after:transition peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-primary/50 peer-focus-visible:ring-offset-2" aria-hidden="true"></span>
                        <span class="text-sm font-semibold text-navy">Aktifkan gerakan</span>
                    </label>
                </div>
            </section>
        </div>

        {{-- SIDEBAR RINGKASAN --}}
        <aside class="xl:col-span-4 min-w-0 xl:sticky xl:top-24 space-y-4">
            <div class="bg-white rounded-card border border-slate-100 shadow-card p-5 space-y-3">
                <h2 class="font-headline font-bold text-navy text-base">Tips Pengelolaan</h2>
                <ul class="space-y-2.5 text-xs text-slate-600 leading-relaxed">
                    <li class="flex items-start gap-2">
                        <x-icon name="check-circle" class="w-4 h-4 text-primary shrink-0 mt-0.5" />
                        <span>Gunakan nama gerakan yang singkat dan mudah dikenali pengguna.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <x-icon name="check-circle" class="w-4 h-4 text-primary shrink-0 mt-0.5" />
                        <span>Nilai <strong>Alat</strong> dan <strong>Kontraindikasi</strong> dipakai sistem untuk menyaring rekomendasi yang aman.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <x-icon name="check-circle" class="w-4 h-4 text-primary shrink-0 mt-0.5" />
                        <span>Jika gerakan sudah dipakai program, nonaktifkan saja daripada menghapus agar program pengguna tetap utuh.</span>
                    </li>
                </ul>
            </div>

            <div class="bg-primary/5 rounded-card border border-primary/15 p-4 text-xs text-slate-700 leading-relaxed flex items-start gap-2.5">
                <x-icon name="info" class="w-4 h-4 text-primary-dark shrink-0 mt-0.5" />
                <p>Kolom bertanda <span class="text-danger font-bold">*</span> wajib diisi. Periksa kembali sebelum menyimpan.</p>
            </div>
        </aside>
    </div>

    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
        <x-button href="{{ $isEdit ? route('admin.exercises.show', $exercise) : route('admin.exercises.index') }}"
            variant="ghost" size="md">
            <x-icon name="arrow-left" class="w-4 h-4" />
            Batal
        </x-button>
        <x-submit-button variant="primary" size="md" loading-text="Menyimpan...">
            <x-icon name="save" class="w-4 h-4" />
            {{ $submitLabel }}
        </x-submit-button>
    </div>
</form>
