@php
    $inputs = $inputs ?? ['gender' => 'pria', 'age' => 25, 'height' => 165, 'weight' => 60];
    $result = $result ?? null;

    $initialGender = old('gender', $inputs['gender'] ?? 'pria');
    $initialGender = in_array($initialGender, ['wanita', 'female'], true) ? 'wanita' : 'pria';
    $initialAge = old('age', $inputs['age'] ?? 25);
    $initialHeight = old('height', $inputs['height'] ?? 165);
    $initialWeight = old('weight', old('weight_kg', $inputs['weight'] ?? 60));

    $initialBmi = $result ? number_format((float) $result['bmi'], 1, ',', '.') : '0,0';
@endphp

<x-guest-public-layout title="Kalkulator BMI">

    <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-10 sm:space-y-12">

        {{-- BREADCRUMB & HERO --}}
        <section class="space-y-4">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-medium text-muted">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-1 min-h-11 hover:text-primary-dark transition rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                    <x-icon name="home" class="w-3.5 h-3.5" />
                    Beranda
                </a>
                <span class="text-slate-300">/</span>
                <span>Alat Kebugaran</span>
                <span class="text-slate-300">/</span>
                <span class="text-primary-dark font-semibold">Kalkulator BMI</span>
            </nav>

            <div class="bg-white rounded-3xl p-6 sm:p-10 border border-slate-100 shadow-card relative overflow-hidden">
                <div class="absolute -right-16 -top-16 w-64 h-64 bg-primary/10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 max-w-3xl space-y-3">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-accent/10 text-orange-700 text-xs font-bold">
                        <x-icon name="zap" class="w-3.5 h-3.5" />
                        Alat Skrining Mandiri Gratis
                    </div>
                    <h1 class="font-headline text-3xl sm:text-5xl font-extrabold text-navy tracking-tight leading-tight">
                        Kalkulator Indeks Massa Tubuh (BMI)
                    </h1>
                    <p class="text-sm sm:text-base text-muted leading-relaxed">
                        Ketahui status berat badanmu secara cepat, akurat, dan ramah pemula tanpa perlu mendaftar.
                        Hitung dalam hitungan detik dan dapatkan rekomendasi awal langkah sehatmu.
                    </p>
                </div>
            </div>
        </section>

        {{-- KALKULATOR --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start"
            x-data='{
                loading: false,
                server: {!! json_encode($result, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
                dirty: false,
                gender: {!! json_encode($initialGender, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
                age: {!! json_encode(is_numeric($initialAge) ? (float) $initialAge : 25) !!},
                height: {!! json_encode(is_numeric($initialHeight) ? (float) $initialHeight : 165) !!},
                weight: {!! json_encode(is_numeric($initialWeight) ? (float) $initialWeight : 60) !!},

                fmt(n) {
                    return Number(n).toFixed(1).replace(".", ",");
                },
                get valid() {
                    return this.age >= 18 && this.age <= 100
                        && this.height >= 100 && this.height <= 250
                        && this.weight >= 20 && this.weight <= 300;
                },
                get ageInvalid() { return this.age === "" || this.age === null || this.age < 18 || this.age > 100; },
                get heightInvalid() { return this.height === "" || this.height === null || this.height < 100 || this.height > 250; },
                get weightInvalid() { return this.weight === "" || this.weight === null || this.weight < 20 || this.weight > 300; },

                get result() {
                    const hCm = parseFloat(this.height);
                    const w = parseFloat(this.weight);

                    if (!hCm || !w || hCm <= 0 || w <= 0) {
                        return {
                            bmiText: "—",
                            category: "Belum valid",
                            badgeClass: "bg-slate-100 text-slate-700 border-slate-300",
                            idealText: "—",
                            diffText: "Lengkapi tinggi dan berat badan untuk melihat hasil.",
                            advice: "Masukkan tinggi dan berat badan yang valid terlebih dahulu.",
                            gauge: 0,
                            markerLeft: 0,
                        };
                    }

                    const h = hCm / 100;
                    const bmi = Math.round((w / (h * h)) * 10) / 10;

                    let minIdeal = Math.round(18.5 * h * h * 10) / 10;
                    let maxIdeal = Math.round(25.0 * h * h * 10) / 10;
                    let gauge = Math.round(Math.max(0, Math.min(100, ((bmi - 14) / 20) * 100)) * 10) / 10;

                    let category = "Normal";
                    let badgeClass = "bg-emerald-100 text-emerald-800 border-emerald-300";
                    let advice = "Selamat! Berat badan Anda berada pada rentang ideal dan sehat. Pertahankan konsistensi latihan rutin dan pola makan seimbang untuk menjaga kebugaran tubuh serta kekuatan sendi.";
                    let diffText = "Sudah berada dalam rentang ideal!";

                    if (bmi < 18.5) {
                        category = "Kurus";
                        badgeClass = "bg-sky-100 text-sky-800 border-sky-300";
                        advice = "Berat badan Anda berada di bawah rentang sehat. Fokuslah pada asupan nutrisi padat gizi, surplus kalori terukur, serta latihan beban untuk membangun massa otot tanpa membebani tubuh.";
                        diffText = "Disarankan menambah sekitar " + this.fmt(Math.max(0, minIdeal - w)) + " kg secara bertahap.";
                    } else if (bmi <= 25.0) {
                        category = "Normal";
                        badgeClass = "bg-emerald-100 text-emerald-800 border-emerald-300";
                        advice = "Selamat! Berat badan Anda berada pada rentang ideal dan sehat. Pertahankan konsistensi latihan rutin dan pola makan seimbang untuk menjaga kebugaran tubuh serta kekuatan sendi.";
                        diffText = "Sudah berada dalam rentang ideal!";
                    } else if (bmi <= 27.0) {
                        category = "Gemuk";
                        badgeClass = "bg-amber-100 text-amber-800 border-amber-300";
                        advice = "Berat badan Anda sedikit di atas batas normal. Mulailah dengan defisit kalori ringan (~300 kkal/hari) dan olahraga teratur berintensitas rendah hingga sedang yang ramah sendi.";
                        diffText = "Berjarak sekitar " + this.fmt(Math.max(0, w - maxIdeal)) + " kg di atas batas atas ideal.";
                    } else {
                        category = "Obesitas";
                        badgeClass = "bg-rose-100 text-rose-800 border-rose-300";
                        advice = "Kategori ini memiliki risiko tekanan lebih besar pada persendian (lutut dan punggung). Sangat disarankan memilih latihan low-impact tanpa lompatan serta menjaga asupan defisit kalori bertahap.";
                        diffText = "Berjarak sekitar " + this.fmt(Math.max(0, w - maxIdeal)) + " kg di atas batas atas ideal.";
                    }

                    // Jika ada hasil dari server dan form belum diubah, pakai nilai resmi server.
                    if (this.server && !this.dirty) {
                        category = this.server.category || category;
                        advice = this.server.advice || advice;
                        gauge = this.server.gauge_percentage !== undefined ? Number(this.server.gauge_percentage) : gauge;
                        minIdeal = this.server.min_ideal_weight !== undefined ? Number(this.server.min_ideal_weight) : minIdeal;
                        maxIdeal = this.server.max_ideal_weight !== undefined ? Number(this.server.max_ideal_weight) : maxIdeal;
                        if (category === "Kurus") {
                            badgeClass = "bg-sky-100 text-sky-800 border-sky-300";
                            diffText = "Disarankan menambah sekitar " + this.fmt(Math.max(0, minIdeal - w)) + " kg secara bertahap.";
                        } else if (category === "Normal") {
                            badgeClass = "bg-emerald-100 text-emerald-800 border-emerald-300";
                            diffText = "Sudah berada dalam rentang ideal!";
                        } else if (category === "Gemuk") {
                            badgeClass = "bg-amber-100 text-amber-800 border-amber-300";
                            diffText = "Berjarak sekitar " + this.fmt(Math.max(0, w - maxIdeal)) + " kg di atas batas atas ideal.";
                        } else {
                            badgeClass = "bg-rose-100 text-rose-800 border-rose-300";
                            diffText = "Berjarak sekitar " + this.fmt(Math.max(0, w - maxIdeal)) + " kg di atas batas atas ideal.";
                        }
                    }

                    return {
                        bmiText: this.fmt(bmi),
                        category: category,
                        badgeClass: badgeClass,
                        idealText: this.fmt(minIdeal) + " – " + this.fmt(maxIdeal) + " kg",
                        diffText: diffText,
                        advice: advice,
                        gauge: gauge,
                        markerLeft: Math.min(94, Math.max(6, gauge)),
                    };
                },
                reset() {
                    this.gender = "pria";
                    this.age = 25;
                    this.height = 165;
                    this.weight = 60;
                    this.dirty = true;
                    this.server = null;
                }
            }'>

            {{-- KIRI: FORM INPUT --}}
            <div class="lg:col-span-6 bg-white rounded-3xl p-6 sm:p-8 border border-slate-100 shadow-card space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="font-headline text-xl sm:text-2xl font-bold text-navy">Hitung BMI-mu</h2>
                    <p class="text-sm text-muted mt-1">Gratis, tanpa daftar. Hasil langsung muncul di samping.</p>
                </div>

                @if ($errors->any())
                    <div class="rounded-xl border border-danger/30 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-800">
                        Periksa kembali isianmu. Beberapa data belum sesuai ketentuan.
                    </div>
                @endif

                <form id="bmi-form" method="POST" action="{{ route('bmi.calculate') }}" class="space-y-6"
                    x-on:submit="if (!valid) { $event.preventDefault(); return; } loading = true"
                    x-on:input="dirty = true" x-on:change="dirty = true">
                    @csrf

                    {{-- Jenis Kelamin --}}
                    <div class="space-y-2">
                        <span class="block text-sm font-medium text-navy">Jenis Kelamin</span>
                        <div class="grid grid-cols-2 gap-3 p-1.5 bg-slate-50 rounded-2xl border border-slate-200">
                            <label class="cursor-pointer">
                                <input type="radio" name="gender" value="pria" x-model="gender" class="peer sr-only" @checked($initialGender === 'pria') required>
                                <span class="min-h-11 py-2.5 rounded-xl text-sm font-semibold flex items-center justify-center gap-2 text-slate-600 hover:text-navy transition peer-checked:bg-primary peer-checked:text-white peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-primary/50">
                                    <x-icon name="user" class="w-4 h-4" />
                                    Pria
                                </span>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="gender" value="wanita" x-model="gender" class="peer sr-only" @checked($initialGender === 'wanita')>
                                <span class="min-h-11 py-2.5 rounded-xl text-sm font-semibold flex items-center justify-center gap-2 text-slate-600 hover:text-navy transition peer-checked:bg-primary peer-checked:text-white peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-primary/50">
                                    <x-icon name="user" class="w-4 h-4" />
                                    Wanita
                                </span>
                            </label>
                        </div>
                        @error('gender')
                            <p class="flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Usia --}}
                    <div class="space-y-1.5">
                        <div class="flex justify-between items-center gap-3">
                            <label class="text-sm font-medium text-navy" for="input-age">Usia</label>
                            <span class="text-[11px] text-muted">Dewasa (18+ tahun)</span>
                        </div>
                        <div class="relative">
                            <input id="input-age" name="age" type="number" min="18" max="100" step="1" required
                                x-model.number="age" value="{{ $initialAge }}"
                                aria-describedby="age-hint"
                                class="w-full h-12 px-4 pr-16 rounded-button border bg-white text-navy text-base focus:outline-none transition
                                {{ $errors->has('age') ? 'border-danger focus:border-danger focus:ring-2 focus:ring-danger/20' : 'border-slate-300 focus:border-primary focus:ring-2 focus:ring-primary/20' }}">
                            <span class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-medium text-muted">tahun</span>
                        </div>
                        <p id="age-hint" class="text-xs text-muted">Hasil formula mengacu pada standar dewasa Kemenkes/WHO Asia-Pasifik.</p>
                        <p x-show="ageInvalid" x-cloak class="text-xs text-danger">Usia harus antara 18 dan 100 tahun.</p>
                        @error('age')
                            <p class="flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Tinggi Badan --}}
                    <div class="space-y-2">
                        <div class="flex justify-between items-center gap-3">
                            <label class="text-sm font-medium text-navy" for="input-height">Tinggi Badan</label>
                            <span class="text-xs font-bold text-primary-dark bg-primary/10 px-2.5 py-1 rounded-lg">cm</span>
                        </div>
                        <input id="input-height" name="height" type="number" min="100" max="250" step="1" required inputmode="decimal"
                            x-model.number="height" value="{{ $initialHeight }}"
                            class="w-full h-12 px-4 rounded-button border bg-white text-navy text-base focus:outline-none transition
                            {{ $errors->has('height') ? 'border-danger focus:border-danger focus:ring-2 focus:ring-danger/20' : 'border-slate-300 focus:border-primary focus:ring-2 focus:ring-primary/20' }}">
                        <div class="pt-1 space-y-1">
                            <input type="range" min="100" max="250" step="1" x-model.number="height"
                                aria-label="Geser tinggi badan dalam sentimeter"
                                class="w-full h-11 accent-primary cursor-pointer">
                            <div class="flex justify-between text-[11px] text-muted">
                                <span>100 cm</span>
                                <span>175 cm</span>
                                <span>250 cm</span>
                            </div>
                        </div>
                        <p x-show="heightInvalid" x-cloak class="text-xs text-danger">Tinggi badan harus antara 100 dan 250 cm.</p>
                        @error('height')
                            <p class="flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Berat Badan --}}
                    <div class="space-y-2">
                        <div class="flex justify-between items-center gap-3">
                            <label class="text-sm font-medium text-navy" for="input-weight">Berat Badan</label>
                            <span class="text-xs font-bold text-primary-dark bg-primary/10 px-2.5 py-1 rounded-lg">kg</span>
                        </div>
                        <input id="input-weight" name="weight" type="number" min="20" max="300" step="0.5" required inputmode="decimal"
                            x-model.number="weight" value="{{ $initialWeight }}"
                            class="w-full h-12 px-4 rounded-button border bg-white text-navy text-base focus:outline-none transition
                            {{ $errors->has('weight') ? 'border-danger focus:border-danger focus:ring-2 focus:ring-danger/20' : 'border-slate-300 focus:border-primary focus:ring-2 focus:ring-primary/20' }}">
                        <div class="pt-1 space-y-1">
                            <input type="range" min="20" max="300" step="0.5" x-model.number="weight"
                                aria-label="Geser berat badan dalam kilogram"
                                class="w-full h-11 accent-primary cursor-pointer">
                            <div class="flex justify-between text-[11px] text-muted">
                                <span>20 kg</span>
                                <span>160 kg</span>
                                <span>300 kg</span>
                            </div>
                        </div>
                        <p x-show="weightInvalid" x-cloak class="text-xs text-danger">Berat badan harus antara 20 dan 300 kg.</p>
                        @error('weight')
                            <p class="flex items-center gap-1 text-xs text-danger"><x-icon name="info" class="w-3.5 h-3.5" /> {{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Tombol aksi --}}
                    <div class="pt-2 space-y-2">
                        <x-submit-button variant="primary" size="lg" loading-text="Menghitung..." class="w-full">
                            Hitung BMI Sekarang
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </x-submit-button>
                        <div class="flex justify-center">
                            <button type="button" x-on:click="reset()"
                                class="min-h-11 inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-medium text-muted hover:text-navy hover:bg-slate-50 transition">
                                <x-icon name="rotate-ccw" class="w-4 h-4" />
                                Reset Nilai
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            {{-- KANAN: KARTU HASIL LIVE --}}
            <div class="lg:col-span-6 bg-white rounded-3xl p-6 sm:p-8 border border-primary/30 shadow-card space-y-6 lg:sticky lg:top-24">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-primary animate-pulse"></span>
                        <span class="text-sm font-bold text-navy">Hasil Analisis BMI Kamu</span>
                    </div>
                    <span class="text-[11px] text-muted" x-text="server && !dirty ? 'Hasil Terverifikasi' : 'Terkini · Real-time'">Terkini · Real-time</span>
                </div>

                {{-- Skor --}}
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-5 rounded-2xl bg-slate-50 border border-slate-100">
                    <div>
                        <span class="text-[11px] uppercase tracking-wider text-muted block">Skor BMI Terhitung</span>
                        <div class="flex items-baseline gap-2 mt-1">
                            <span class="font-headline text-5xl sm:text-6xl font-extrabold text-navy tracking-tight" x-text="result.bmiText">{{ $initialBmi }}</span>
                            <span class="text-xs font-medium text-muted">kg/m&sup2;</span>
                        </div>
                    </div>
                    <div class="flex flex-col items-start sm:items-end">
                        <span class="text-[11px] text-muted mb-1">Status Kategori:</span>
                        <span class="px-4 py-1.5 rounded-full border text-sm font-bold inline-flex items-center gap-1.5"
                            :class="result.badgeClass">
                            <span class="w-2 h-2 rounded-full bg-current"></span>
                            <span x-text="result.category">{{ $result['category'] ?? 'Normal' }}</span>
                        </span>
                    </div>
                </div>

                {{-- Gauge 4 zona (skala 14–34, sesuai BmiService) --}}
                <div class="space-y-3 pt-1">
                    <div class="flex justify-between items-center gap-2">
                        <span class="text-[11px] text-muted">Rentang Standar Asia-Pasifik:</span>
                        <span class="text-[11px] font-medium text-primary-dark">Skala 14 – 34</span>
                    </div>
                    <div class="relative pt-8">
                        <div class="absolute top-0 -translate-x-1/2 flex flex-col items-center transition-all duration-300 pointer-events-none"
                            :style="'left: ' + result.markerLeft + '%'">
                            <span class="px-2 py-0.5 rounded bg-navy text-white text-[10px] leading-tight font-bold whitespace-nowrap shadow-md"
                                x-text="'Kamu (' + result.bmiText + ')'">Kamu ({{ $initialBmi }})</span>
                            <div class="w-0 h-0 border-x-4 border-x-transparent border-t-4 border-t-navy"></div>
                        </div>
                        <div class="h-3.5 w-full rounded-full flex overflow-hidden shadow-inner" role="img" aria-label="Gauge kategori BMI: Kurus, Normal, Gemuk, Obesitas">
                            <div class="h-full bg-bmi-kurus" style="width: 22.5%" title="Kurus (&lt; 18.5)"></div>
                            <div class="h-full bg-bmi-normal" style="width: 32.5%" title="Normal (18.5 – 25.0)"></div>
                            <div class="h-full bg-bmi-gemuk" style="width: 10%" title="Gemuk (25.1 – 27.0)"></div>
                            <div class="h-full bg-bmi-obesitas" style="width: 35%" title="Obesitas (&gt; 27.0)"></div>
                        </div>
                        <div class="grid grid-cols-4 text-center mt-2 text-[10px] sm:text-[11px] text-muted gap-1">
                            <div>
                                <span class="block font-semibold text-sky-600">Kurus</span>
                                <span class="text-[10px]">&lt; 18.5</span>
                            </div>
                            <div>
                                <span class="block font-semibold text-emerald-600">Normal</span>
                                <span class="text-[10px]">18.5 – 25.0</span>
                            </div>
                            <div>
                                <span class="block font-semibold text-amber-600">Gemuk</span>
                                <span class="text-[10px]">25.1 – 27.0</span>
                            </div>
                            <div>
                                <span class="block font-semibold text-rose-600">Obesitas</span>
                                <span class="text-[10px]">&gt; 27.0</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Info ideal --}}
                <div class="space-y-2.5">
                    <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="w-9 h-9 rounded-lg bg-primary/10 text-primary-dark flex items-center justify-center shrink-0">
                            <x-icon name="scale" class="w-4.5 h-4.5" />
                        </span>
                        <div class="min-w-0">
                            <span class="text-[11px] text-muted block">Berat ideal untukmu:</span>
                            <span class="text-sm font-bold text-navy" x-text="result.idealText">{{ $result ? number_format((float) $result['min_ideal_weight'], 1, ',', '.') . ' – ' . number_format((float) $result['max_ideal_weight'], 1, ',', '.') . ' kg' : '—' }}</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="w-9 h-9 rounded-lg bg-accent/10 text-accent flex items-center justify-center shrink-0">
                            <x-icon name="target" class="w-4.5 h-4.5" />
                        </span>
                        <div class="min-w-0">
                            <span class="text-[11px] text-muted block">Selisih dari rentang ideal:</span>
                            <span class="text-sm font-bold text-primary-dark" x-text="result.diffText">—</span>
                        </div>
                    </div>
                </div>

                {{-- Saran --}}
                <div class="p-4 rounded-xl bg-slate-50 border-l-4 border-primary">
                    <p class="text-xs sm:text-sm text-slate-700 leading-relaxed" x-text="result.advice">
                        {{ $result['advice'] ?? 'Isi data di samping untuk melihat saran awal untukmu.' }}
                    </p>
                </div>

                {{-- Catatan BMI wajib --}}
                <x-bmi-note />

                {{-- CTA sesuai status login --}}
                <div class="pt-2 border-t border-slate-100 space-y-3">
                    @guest
                        <x-button href="{{ url('/register') }}" variant="accent" size="lg" class="w-full">
                            Daftar untuk Dapat Program Latihan
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </x-button>
                        <p class="text-center text-xs text-muted">
                            Sudah punya akun?
                            <a href="{{ url('/login') }}" class="inline-flex items-center min-h-11 font-semibold text-primary-dark hover:text-primary underline underline-offset-4">Masuk untuk menyimpan hasil</a>
                        </p>
                    @endguest
                    @auth
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <form method="POST" action="{{ route('body-logs.store') }}"
                                x-data="{ loading: false }" x-on:submit="loading = true">
                                @csrf
                                <input type="hidden" name="weight_kg" value="{{ $initialWeight }}" x-bind:value="weight">
                                <input type="hidden" name="log_date" value="{{ now()->toDateString() }}">
                                <x-submit-button variant="primary" size="md" loading-text="Menyimpan..." class="w-full">
                                    <x-icon name="save" class="w-4 h-4" />
                                    Simpan ke Riwayat
                                </x-submit-button>
                            </form>
                            <x-button href="{{ url('/programs/create') }}" variant="accent" size="md" class="w-full">
                                Buat Program dari Hasil Ini
                                <x-icon name="arrow-right" class="w-4 h-4" />
                            </x-button>
                        </div>
                        @error('weight_kg')
                            <p class="flex items-center justify-center gap-1 text-xs text-danger" role="alert">
                                <x-icon name="info" class="w-3.5 h-3.5 shrink-0" />
                                {{ $message }}
                            </p>
                        @enderror
                        @error('log_date')
                            <p class="flex items-center justify-center gap-1 text-xs text-danger" role="alert">
                                <x-icon name="info" class="w-3.5 h-3.5 shrink-0" />
                                {{ $message }}
                            </p>
                        @enderror
                        <p class="text-center text-[11px] text-muted">
                            Tersimpan dengan tanggal hari ini dan bisa dikelola di halaman Progres.
                        </p>
                        <p class="text-center text-xs text-muted">
                            Kamu juga bisa melihat perkembanganmu di
                            <a href="{{ url('/progress') }}" class="inline-flex items-center min-h-11 font-semibold text-primary-dark hover:text-primary underline underline-offset-4">halaman Progres</a>.
                        </p>
                    @endauth
                </div>
            </div>
        </section>

        {{-- TABEL KATEGORI --}}
        <section class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-100 shadow-card space-y-5">
            <div class="max-w-2xl space-y-1">
                <h2 class="font-headline text-xl sm:text-2xl font-bold text-navy">Apa arti kategorinya?</h2>
                <p class="text-sm text-muted">
                    Panduan klasifikasi Indeks Massa Tubuh berstandar Kemenkes RI dan WHO Asia-Pasifik untuk interpretasi yang lebih relevan bagi masyarakat Indonesia.
                </p>
            </div>
            <div class="overflow-x-auto rounded-2xl border border-slate-200">
                <table class="w-full min-w-[640px] text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-navy text-xs">
                            <th class="py-3.5 px-4 font-bold">Kategori</th>
                            <th class="py-3.5 px-4 font-bold">Rentang BMI Standar</th>
                            <th class="py-3.5 px-4 font-bold">Arti Singkat</th>
                            <th class="py-3.5 px-4 font-bold">Saran Awal Ramah Pemula</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs text-slate-600">
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-4 px-4">
                                <x-badge tone="blue" dot>Kurus</x-badge>
                            </td>
                            <td class="py-4 px-4 font-mono font-medium">&lt; 18.5</td>
                            <td class="py-4 px-4">Massa tubuh kurang dari standar fisiologis.</td>
                            <td class="py-4 px-4">Tingkatkan asupan kalori padat nutrisi, perbanyak protein sehat, dan lakukan latihan beban ringan bertahap.</td>
                        </tr>
                        <tr class="hover:bg-emerald-50/40 transition-colors">
                            <td class="py-4 px-4">
                                <x-badge tone="green" dot>Normal</x-badge>
                            </td>
                            <td class="py-4 px-4 font-mono font-bold text-primary-dark">18.5 – 25.0</td>
                            <td class="py-4 px-4">Keseimbangan energi &amp; metabolisme tubuh berada di titik optimal.</td>
                            <td class="py-4 px-4">Pertahankan konsistensi pola makan sehat, hidrasi cukup, dan aktivitas harian 150 menit per minggu.</td>
                        </tr>
                        <tr class="hover:bg-amber-50/40 transition-colors">
                            <td class="py-4 px-4">
                                <x-badge tone="yellow" dot>Gemuk</x-badge>
                            </td>
                            <td class="py-4 px-4 font-mono font-medium">25.1 – 27.0</td>
                            <td class="py-4 px-4">Potensi penumpukan simpanan cadangan lemak berlebih.</td>
                            <td class="py-4 px-4">Terapkan defisit kalori ringan 200–300 kkal, kurangi minuman manis, dan perbanyak kardio low-impact seperti jalan cepat.</td>
                        </tr>
                        <tr class="hover:bg-rose-50/40 transition-colors">
                            <td class="py-4 px-4">
                                <x-badge tone="red" dot>Obesitas</x-badge>
                            </td>
                            <td class="py-4 px-4 font-mono font-medium">&gt; 27.0</td>
                            <td class="py-4 px-4">Risiko resistensi insulin, tekanan darah, &amp; beban persendian meningkat.</td>
                            <td class="py-4 px-4">Mulai program bertahap yang ramah lutut (renang/jalan kaki santai), catat makanan harian, dan konsultasikan ke dokter gizi bila perlu.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- LANGKAH SELANJUTNYA --}}
        <section class="space-y-5">
            <div class="space-y-1">
                <h2 class="font-headline text-xl sm:text-2xl font-bold text-navy">Langkah Selanjutnya untuk Kebugaranmu</h2>
                <p class="text-sm text-muted">Setelah mengetahui angka BMI, jadikan sebagai titik tolak membangun kebiasaan sehat jangka panjang.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-soft flex flex-col justify-between gap-6">
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-xl bg-primary/10 text-primary-dark flex items-center justify-center">
                            <x-icon name="target" class="w-6 h-6" />
                        </div>
                        <h3 class="font-headline font-bold text-base text-navy">Tentukan Tujuan Realistis</h3>
                        <p class="text-xs sm:text-sm text-muted leading-relaxed">Pilih target penurunan berat badan, penguatan massa otot, atau pemulihan stamina yang terukur dan aman tanpa rasa tersiksa.</p>
                    </div>
                    <a href="{{ auth()->check() ? url('/profile') : url('/register') }}" class="inline-flex items-center gap-1.5 min-h-11 text-sm font-bold text-primary-dark hover:gap-2.5 transition-all">
                        Mulai Rencana Pribadi <x-icon name="arrow-right" class="w-4 h-4" />
                    </a>
                </div>
                <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-soft flex flex-col justify-between gap-6">
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-xl bg-accent/10 text-accent flex items-center justify-center">
                            <x-icon name="utensils" class="w-6 h-6" />
                        </div>
                        <h3 class="font-headline font-bold text-base text-navy">Hitung Kebutuhan Kalori Harian</h3>
                        <p class="text-xs sm:text-sm text-muted leading-relaxed">Lanjutkan ke panduan nutrisi ramah pemula untuk mengetahui porsi makan harian tanpa perlu diet ekstrem.</p>
                    </div>
                    <a href="{{ auth()->check() ? url('/nutrition') : url('/register') }}" class="inline-flex items-center gap-1.5 min-h-11 text-sm font-bold text-accent hover:gap-2.5 transition-all">
                        Buka Panduan Nutrisi <x-icon name="arrow-right" class="w-4 h-4" />
                    </a>
                </div>
                <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-soft flex flex-col justify-between gap-6">
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-xl bg-primary/10 text-primary-dark flex items-center justify-center">
                            <x-icon name="dumbbell" class="w-6 h-6" />
                        </div>
                        <h3 class="font-headline font-bold text-base text-navy">Mulai Program Latihan Bebas Cedera</h3>
                        <p class="text-xs sm:text-sm text-muted leading-relaxed">Dapatkan rekomendasi gerakan adaptif sesuai kondisi sendi, berat badan, dan ketersediaan alat di rumah tanpa beban mental.</p>
                    </div>
                    <a href="{{ auth()->check() ? url('/recommendations') : url('/register') }}" class="inline-flex items-center gap-1.5 min-h-11 text-sm font-bold text-primary-dark hover:gap-2.5 transition-all">
                        Jelajahi Latihan Pemula <x-icon name="arrow-right" class="w-4 h-4" />
                    </a>
                </div>
            </div>
        </section>

        {{-- DISCLAIMER KESEHATAN --}}
        <x-health-disclaimer />

    </div>

</x-guest-public-layout>
