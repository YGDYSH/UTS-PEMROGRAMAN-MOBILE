@php
    $quoteText = $quote->quote_text ?? 'Satu langkah kecil hari ini lebih baik daripada seratus rencana besok.';
    $quoteAuthor = $quote->author ?? 'BugarKu';
    $isLoggedIn = auth()->check();
    $startUrl = $isLoggedIn ? url('/dashboard') : url('/register');
    $heroCandidates = [
        [
            'file' => 'images/landing/hero-1.jpg',
            'alt' => 'Pria melakukan plank di ruang tamu',
            'width' => 608,
            'height' => 456,
        ],
        [
            'file' => 'images/landing/hero-2.jpg',
            'alt' => 'Tangan mengangkat dumbbell di gym',
            'width' => 736,
            'height' => 552,
        ],
        [
            'file' => 'images/landing/hero-3.jpg',
            'alt' => 'Pelari berlari di lintasan dari atas',
            'width' => 720,
            'height' => 540,
        ],
    ];
    $heroPhotos = [];
    foreach ($heroCandidates as $candidate) {
        if (file_exists(public_path($candidate['file']))) {
            $heroPhotos[] = [
                'src' => asset($candidate['file']),
                'alt' => $candidate['alt'],
                'width' => $candidate['width'],
                'height' => $candidate['height'],
            ];
        }
    }
    if (empty($heroPhotos)) {
        $heroPhotos[] = [
            'src' => asset('images/landing/card-latihan-fleksibel.jpg'),
            'alt' => 'Pria melakukan plank di ruang tamu',
            'width' => 736,
            'height' => 920,
        ];
    }
    $heroPhotoCount = count($heroPhotos);
@endphp

<x-guest-public-layout title="Latihan Sesuai Kemampuanmu">

    {{-- HERO --}}
    <section class="bg-navy text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 lg:py-16 grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12 items-center">
            <div>
                <h1 class="font-headline font-bold text-3xl sm:text-4xl lg:text-5xl leading-tight tracking-tight text-white">
                    Latihan Sesuai Kemampuanmu
                </h1>
                <p class="mt-4 text-base sm:text-lg text-slate-200 leading-relaxed max-w-xl">
                    Program latihan disusun dari tujuan, alat yang kamu punya, dan kondisi tubuhmu.
                </p>
                <a href="{{ $startUrl }}"
                    class="mt-6 inline-flex items-center justify-center min-h-12 px-6 py-3 rounded-button bg-primary-dark text-white font-headline font-semibold text-base hover:bg-emerald-800 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/80">
                    {{ $isLoggedIn ? 'Buka Dashboard' : 'Daftar Gratis' }}
                </a>
            </div>

            <div
                @if ($heroPhotoCount > 1)
                    role="region"
                    aria-roledescription="carousel"
                    aria-label="Foto latihan BugarKu"
                    x-data="{
                        slides: {{ Illuminate\Support\Js::from($heroPhotos) }},
                        active: 0,
                        paused: false,
                        hovering: false,
                        focused: false,
                        reducedMotion: false,
                        timer: null,
                        init() {
                            const query = window.matchMedia('(prefers-reduced-motion: reduce)');
                            this.reducedMotion = query.matches;
                            this.onMotionChange = (event) => {
                                this.reducedMotion = event.matches;
                                this.schedule();
                            };
                            query.addEventListener('change', this.onMotionChange);
                            this.schedule();
                        },
                        destroy() {
                            clearTimeout(this.timer);
                            window.matchMedia('(prefers-reduced-motion: reduce)').removeEventListener('change', this.onMotionChange);
                        },
                        schedule() {
                            clearTimeout(this.timer);
                            this.timer = null;
                            if (this.slides.length < 2 || this.paused || this.hovering || this.focused || this.reducedMotion) {
                                return;
                            }
                            this.timer = setTimeout(() => {
                                this.active = (this.active + 1) % this.slides.length;
                                this.schedule();
                            }, 6000);
                        },
                        goTo(index) {
                            this.active = index;
                            this.schedule();
                        },
                        togglePause() {
                            this.paused = !this.paused;
                            this.schedule();
                        }
                    }"
                    x-on:mouseenter="hovering = true; schedule()"
                    x-on:mouseleave="hovering = false; schedule()"
                    x-on:focusin="focused = true; schedule()"
                    x-on:focusout="if (! $el.contains($event.relatedTarget)) { focused = false; schedule(); }"
                @endif
            >
                <div class="relative overflow-hidden rounded-card border border-slate-700 bg-slate-800 aspect-[4/3]">
                    @foreach ($heroPhotos as $photoIndex => $photo)
                        <img src="{{ $photo['src'] }}"
                            alt="{{ $photo['alt'] }}"
                            width="{{ $photo['width'] }}" height="{{ $photo['height'] }}"
                            @if ($photoIndex === 0)
                                loading="eager" fetchpriority="high"
                            @else
                                loading="lazy"
                            @endif
                            decoding="async" draggable="false"
                            class="absolute inset-0 block w-full h-full object-cover object-center transition-opacity duration-700 ease-in-out motion-reduce:transition-none {{ $photoIndex === 0 ? 'opacity-100' : 'opacity-0' }}"
                            @if ($heroPhotoCount > 1)
                                x-bind:class="active === {{ $photoIndex }} ? 'opacity-100' : 'opacity-0'"
                                x-bind:aria-hidden="active === {{ $photoIndex }} ? 'false' : 'true'"
                            @endif
                        >
                    @endforeach
                </div>

                @if ($heroPhotoCount > 1)
                    <div class="mt-3 flex items-center justify-between gap-3">
                        <div class="flex items-center" role="group" aria-label="Pilih foto">
                            @foreach ($heroPhotos as $photoIndex => $photo)
                                <button type="button" x-on:click="goTo({{ $photoIndex }})"
                                    class="w-11 h-11 flex items-center justify-center rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/80"
                                    aria-label="Tampilkan foto {{ $photoIndex + 1 }} dari {{ $heroPhotoCount }}: {{ $photo['alt'] }}"
                                    x-bind:aria-current="active === {{ $photoIndex }} ? 'true' : 'false'">
                                    <span class="block h-2.5 rounded-full transition-all duration-200 motion-reduce:transition-none"
                                        x-bind:class="active === {{ $photoIndex }} ? 'w-6 bg-white' : 'w-2.5 bg-white/40'"></span>
                                </button>
                            @endforeach
                        </div>

                        <button type="button" x-on:click="togglePause()"
                            x-bind:disabled="reducedMotion"
                            x-bind:aria-pressed="paused ? 'true' : 'false'"
                            class="inline-flex items-center justify-center min-h-11 px-4 rounded-button border border-white/40 text-white text-base font-medium hover:bg-white/10 transition-colors disabled:opacity-50 disabled:cursor-not-allowed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/80"
                            x-text="paused ? 'Lanjut' : 'Jeda'">Jeda</button>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- FITUR UTAMA --}}
    <section id="fitur" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <h2 class="font-headline font-bold text-2xl sm:text-3xl text-navy">Fitur Utama</h2>

        @php
            $features = [
                [
                    'title' => 'Program Latihan',
                    'text' => 'Latihan disusun sesuai tujuan, alat, dan kondisi tubuhmu.',
                    'image' => asset('images/landing/feature-program.png'),
                    'alt' => 'Tampilan halaman Program Latihan di BugarKu',
                ],
                [
                    'title' => 'Rekomendasi Gerakan',
                    'text' => 'Gerakan yang berisiko untuk kondisimu dipisahkan dari daftar utama.',
                    'image' => asset('images/landing/feature-rekomendasi.png'),
                    'alt' => 'Tampilan halaman Rekomendasi Latihan di BugarKu',
                ],
                [
                    'title' => 'Progres & Evaluasi',
                    'text' => 'Catat berat badan dan latihan untuk melihat perubahan dalam grafik.',
                    'image' => asset('images/landing/feature-progress.png'),
                    'alt' => 'Tampilan halaman Progres dan Evaluasi di BugarKu',
                ],
            ];
        @endphp

        <div class="mt-8 space-y-10 sm:space-y-14">
            @foreach ($features as $feature)
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 lg:gap-12 items-center">
                    <div class="{{ $loop->even ? 'lg:order-2' : '' }}">
                        <h3 class="font-headline font-bold text-xl sm:text-2xl text-navy">{{ $feature['title'] }}</h3>
                        <p class="mt-2 text-base text-slate-600 leading-relaxed">{{ $feature['text'] }}</p>
                    </div>
                    <div class="{{ $loop->even ? 'lg:order-1' : '' }} rounded-card border border-slate-200 bg-white overflow-hidden">
                        <img src="{{ $feature['image'] }}" alt="{{ $feature['alt'] }}"
                            width="1280" height="800" loading="lazy" decoding="async"
                            class="block w-full aspect-[16/10] object-cover object-top">
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- PROGRAM --}}
    <section id="program" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <div class="max-w-2xl">
            <h2 class="font-headline font-bold text-2xl sm:text-3xl text-navy">Program Latihan</h2>
            <p class="mt-2 text-base text-slate-600 leading-relaxed">
                Pilih program sesuai tujuan dan alat yang kamu punya.
            </p>
        </div>

        @php
            $programs = [
                [
                    'title' => 'Muscle Gain',
                    'meta' => 'Pemula · 30 menit',
                    'image' => asset('images/landing/card-muscle-gain.jpg'),
                    'image_alt' => 'Pria mengangkat dumbbell di gym',
                    'image_w' => 736,
                    'image_h' => 1105,
                ],
                [
                    'title' => 'Fat Loss di Rumah',
                    'meta' => 'Pemula · 20 menit',
                    'image' => asset('images/landing/card-fat-loss.jpg'),
                    'image_alt' => 'Ilustrasi bentuk tubuh sebelum dan sesudah latihan',
                    'image_w' => 896,
                    'image_h' => 1200,
                ],
                [
                    'title' => 'Stamina Pemula',
                    'meta' => 'Pemula · 15 menit',
                    'image' => asset('images/landing/card-stamina.jpg'),
                    'image_alt' => 'Pelari berlari di lintasan',
                    'image_w' => 720,
                    'image_h' => 1280,
                ],
            ];
        @endphp

        <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($programs as $program)
                <a href="{{ $startUrl }}"
                    class="block rounded-card border border-slate-200 bg-white overflow-hidden hover:border-primary-dark transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">
                    <img src="{{ $program['image'] }}" alt="{{ $program['image_alt'] }}"
                        width="{{ $program['image_w'] }}" height="{{ $program['image_h'] }}"
                        loading="lazy" decoding="async"
                        class="block w-full aspect-[4/3] object-cover object-center">
                    <div class="p-5">
                        <h3 class="font-headline font-bold text-lg text-navy">{{ $program['title'] }}</h3>
                        <p class="mt-1 text-base text-slate-600">{{ $program['meta'] }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    {{-- CARA KERJA --}}
    <section id="cara-kerja" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 border-t border-slate-200">
        <div class="max-w-2xl">
            <h2 class="font-headline font-bold text-2xl sm:text-3xl text-navy">Cara Kerja BugarKu</h2>
            <p class="mt-2 text-base text-slate-600 leading-relaxed">
                Empat langkah untuk menyiapkan program latihanmu.
            </p>
        </div>

        @php
            $steps = [
                [
                    'num' => '01',
                    'title' => 'Isi Profil',
                    'text' => 'Masukkan data fisik awal, tinggi, berat badan, serta kondisi sendi atau lutut.',
                ],
                [
                    'num' => '02',
                    'title' => 'Pilih Tujuan',
                    'text' => 'Tentukan target: turunkan berat badan, tambah stamina, atau bentuk kebiasaan gerak harian.',
                ],
                [
                    'num' => '03',
                    'title' => 'Dapat Program',
                    'text' => 'Sistem menyusun jadwal latihan dengan gerakan yang sesuai alat dan kondisi tubuhmu.',
                ],
                [
                    'num' => '04',
                    'title' => 'Pantau Progres',
                    'text' => 'Catat latihan, berat badan, dan kebiasaan harian untuk melihat perkembanganmu.',
                ],
            ];
        @endphp

        <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach ($steps as $step)
                <div class="border-t border-slate-200 pt-4">
                    <span class="font-headline font-bold text-base text-primary-dark">{{ $step['num'] }}</span>
                    <h3 class="mt-2 font-headline font-bold text-lg text-navy">{{ $step['title'] }}</h3>
                    <p class="mt-2 text-base text-slate-600 leading-relaxed">{{ $step['text'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- KUTIPAN & CTA --}}
    <section id="daftar" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
        <div class="rounded-card bg-navy px-6 py-10 sm:px-10 sm:py-12 text-center">
            <p class="text-base font-medium text-slate-300">Kutipan Hari Ini</p>
            <blockquote class="mt-4 mx-auto max-w-3xl font-headline font-semibold text-xl sm:text-2xl lg:text-3xl leading-snug text-white">
                &ldquo;{{ $quoteText }}&rdquo;
            </blockquote>
            <p class="mt-3 text-base text-slate-300">{{ $quoteAuthor }}</p>
            <p class="mt-6 text-base text-slate-200">
                Isi profil, pilih program, lalu mulai latihan pertama.
            </p>
            <div class="mt-7 flex justify-center">
                <a href="{{ $startUrl }}"
                    class="inline-flex items-center justify-center min-h-12 px-6 py-3 rounded-button border border-white text-white font-headline font-semibold text-base hover:bg-white/10 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/80">
                    {{ $isLoggedIn ? 'Lanjutkan Latihan' : 'Mulai Sekarang' }}
                </a>
            </div>
        </div>
    </section>

</x-guest-public-layout>
