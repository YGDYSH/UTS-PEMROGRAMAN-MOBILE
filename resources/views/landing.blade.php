@php
    $quoteText = $quote->quote_text ?? 'Satu langkah kecil hari ini lebih baik daripada seratus rencana besok.';
    $quoteAuthor = $quote->author ?? 'BugarKu';
    $isLoggedIn = auth()->check();
    $startUrl = $isLoggedIn ? url('/dashboard') : url('/register');
@endphp

<x-guest-public-layout title="Latihan Sesuai Kemampuanmu" :transparent="true">

    {{-- HERO --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-3">
        <section class="relative rounded-[24px] sm:rounded-[32px] overflow-hidden bg-navy text-white shadow-2xl">
        {{-- Banner visual: navbar transparan berada di area navy di atas gambar --}}
        <div class="relative pt-16 lg:pt-[72px]">
            <img src="{{ asset('images/landing/header-landing.jpg') }}"
                alt="Kolase semangat berolahraga: push-up di rumah, lari, latihan beban, dan angkat dumbbell"
                width="1920" height="800" fetchpriority="high" decoding="async"
                class="block w-full h-auto">
        </div>

        <div class="relative z-10 max-w-7xl w-full mx-auto px-5 sm:px-8 lg:px-12 pt-6 pb-9 sm:pt-8 sm:pb-12">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                {{-- Kolom kiri --}}
                <div class="lg:col-span-8">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary/20 backdrop-blur-md border border-primary/40 text-emerald-200 text-[11px] font-headline font-bold uppercase tracking-wider mb-4 w-fit">
                        <span class="w-2 h-2 rounded-full bg-primary animate-pulse"></span>
                        Edisi Khusus Pemula Indonesia
                    </div>

                    <h1 class="font-headline font-black text-[34px] sm:text-[52px] lg:text-[64px] leading-[0.95] tracking-tighter uppercase text-white mb-4">
                        Latihan Sesuai<br>
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-white via-emerald-100 to-emerald-300">Kemampuanmu</span>
                    </h1>

                    <p class="text-slate-200 text-sm sm:text-base max-w-xl leading-relaxed mb-6">
                        Program latihan personal berdasarkan tujuan, alat yang kamu punya, dan kondisi tubuhmu.
                        Mulai dari nol, tanpa bingung.
                    </p>

                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ $startUrl }}"
                            class="inline-flex items-center justify-center min-h-12 px-6 sm:px-8 py-3.5 rounded-full bg-white text-navy font-headline font-bold text-sm sm:text-base hover:bg-slate-100 hover:shadow-lg transition-all duration-150 hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/80">
                            {{ $isLoggedIn ? 'Buka Dashboard' : 'Daftar Gratis Hari Ini' }}
                        </a>
                        <a href="#program" aria-label="Lihat program latihan"
                            class="w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-white text-navy flex items-center justify-center hover:bg-slate-100 hover:shadow-lg transition-all duration-150 hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/80">
                            <x-icon name="arrow-up-right" class="w-5 h-5 sm:w-6 sm:h-6" />
                        </a>
                        <span class="text-xs text-white/75 font-headline font-medium sm:ml-2">
                            <span class="text-primary font-bold">&#10003;</span> Bebas biaya selamanya
                        </span>
                    </div>
                </div>

                {{-- Kolom kanan: kartu kaca & pill tag --}}
                <div class="lg:col-span-4 flex flex-col gap-4 items-start lg:items-end">
                    <div class="w-full sm:max-w-sm lg:max-w-xs bg-white/10 backdrop-blur-xl border border-white/25 p-3.5 sm:p-4 rounded-2xl shadow-2xl flex items-center gap-3.5">
                        <div class="relative w-16 h-16 rounded-xl overflow-hidden shrink-0 bg-gradient-to-br from-primary to-primary-dark flex items-center justify-center">
                            <x-icon name="play" class="w-6 h-6 text-white" />
                        </div>
                        <div>
                            <span class="text-[10px] font-headline font-bold uppercase tracking-wider text-orange-200 bg-white/15 px-2 py-0.5 rounded-full inline-block mb-1">Rekomendasi</span>
                            <p class="text-[13px] font-headline font-semibold text-white leading-snug">
                                Latihan 15 Menit di Rumah, Cocok untuk Pemula
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2 lg:justify-end">
                        <span class="px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-white text-xs font-headline font-semibold">Turun Berat Badan</span>
                        <span class="px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-white text-xs font-headline font-semibold">Bentuk Otot</span>
                        <span class="px-3.5 py-1.5 rounded-full bg-accent/40 backdrop-blur-md border border-accent/60 text-white text-xs font-headline font-semibold">Tanpa Alat</span>
                        <span class="px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-white text-xs font-headline font-semibold">Latihan di Rumah</span>
                        <span class="px-3.5 py-1.5 rounded-full bg-primary/35 backdrop-blur-md border border-primary/60 text-white text-xs font-headline font-semibold">Pemula</span>
                        <span class="px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-white text-xs font-headline font-semibold">Gym</span>
                    </div>
                </div>
            </div>
        </div>
        </section>
    </div>

    {{-- SEHAT — STATEMENT --}}
    <section id="fitur" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 border-b border-slate-100">
        <div class="w-full text-center sm:text-right overflow-hidden select-none">
            <span class="font-headline font-extralight tracking-tighter text-[80px] sm:text-[120px] md:text-[150px] lg:text-[170px] leading-none text-navy/90 block uppercase">SEHAT</span>
        </div>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-4 border-t border-slate-200/80">
            <div class="flex items-center gap-2">
                <span class="text-accent font-mono font-bold text-lg">//</span>
                <p class="font-headline font-medium text-base sm:text-lg text-navy tracking-tight">Kamu rugi kalau belum tahu ini.</p>
            </div>
            <a href="#program" class="group inline-flex items-center gap-2 min-h-11 font-headline font-bold text-sm sm:text-base text-navy hover:text-accent transition">
                <span>Fitur baru, semangat baru</span>
                <span class="w-8 h-8 rounded-full bg-slate-100 group-hover:bg-accent group-hover:text-white flex items-center justify-center transition">
                    <x-icon name="arrow-right" class="w-4 h-4" />
                </span>
            </a>
        </div>
    </section>

    {{-- FITUR UTAMA --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 items-stretch">
            {{-- Kartu dashed --}}
            <div class="lg:col-span-5 border-2 border-dashed border-slate-300 rounded-3xl p-6 sm:p-9 flex flex-col justify-between bg-slate-50/70 hover:border-accent/60 transition-colors duration-200">
                <div class="flex items-center justify-between mb-8">
                    <span class="px-3 py-1 rounded-md bg-navy text-white text-[11px] font-headline font-bold uppercase tracking-wider">Eksklusif Pemula</span>
                    <span class="w-8 h-8 rounded-full border border-slate-300 flex items-center justify-center text-slate-500 font-mono text-xs">01</span>
                </div>
                <p class="font-headline font-black text-xl sm:text-2xl tracking-tight text-navy uppercase leading-snug my-auto">
                    Setiap kali kamu buka BugarKu, ada hal baru: latihan baru, saran baru, target baru.
                    Jangan biarkan orang lain duluan.
                </p>
                <div class="pt-6 border-t border-slate-200 flex items-center justify-between gap-3 mt-6">
                    <span class="text-xs font-headline font-medium text-slate-500">Pembaruan sesuai progresmu</span>
                    <span class="text-primary-dark font-bold text-xs uppercase font-headline whitespace-nowrap">Aktif Hari Ini &#9679;</span>
                </div>
            </div>

            {{-- Kartu visual latihan rumah --}}
            <div class="lg:col-span-7 relative min-h-[360px] sm:min-h-[420px] rounded-3xl overflow-hidden group shadow-lg bg-navy text-white flex flex-col justify-between p-6 sm:p-8">
                <img src="{{ asset('images/landing/card-latihan-fleksibel.jpg') }}"
                    alt="Pria melakukan latihan plank di ruang tamu dengan cahaya matahari"
                    width="736" height="920" loading="lazy" decoding="async"
                    class="absolute inset-0 w-full h-full object-cover object-center transition-transform duration-500 motion-safe:group-hover:scale-[1.03]">
                <div class="absolute inset-0 bg-gradient-to-t from-navy/95 via-navy/60 to-navy/15" aria-hidden="true"></div>
                <div class="relative z-10 flex items-start justify-between">
                    <span class="inline-block bg-navy/80 backdrop-blur-md text-white font-headline font-extrabold text-xs sm:text-sm tracking-wider uppercase px-4 py-2 rounded-lg border border-white/20 shadow-md">
                        Latihan di Rumah
                    </span>
                    <span class="w-12 h-12 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center">
                        <x-icon name="dumbbell" class="w-6 h-6" />
                    </span>
                </div>
                <div class="relative z-10 mt-10">
                    <div class="flex flex-wrap gap-2 mb-4">
                        <span class="px-3 py-1 rounded-full bg-white/15 text-xs font-semibold">Tanpa Alat</span>
                        <span class="px-3 py-1 rounded-full bg-white/15 text-xs font-semibold">Ramah Sendi</span>
                        <span class="px-3 py-1 rounded-full bg-white/15 text-xs font-semibold">15–30 Menit</span>
                    </div>
                    <p class="font-headline font-black text-2xl sm:text-3xl tracking-tight">Latihan Fleksibel Tanpa Alat Mahal</p>
                    <p class="text-emerald-50/90 text-xs sm:text-sm mt-2 max-w-md">Gunakan karet resistance band atau berat tubuh sendiri — gerakan disesuaikan kondisi lutut dan punggungmu.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- BARIS CTA & CHIP --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6">
            <a href="{{ url('/kalkulator-bmi') }}" class="group bg-slate-100 hover:bg-slate-200/90 rounded-2xl p-5 sm:p-6 flex items-center justify-between gap-3 border border-slate-200/70 transition min-h-16">
                <span class="font-headline font-extrabold text-sm sm:text-base tracking-tight text-navy group-hover:text-accent transition">KALKULATOR BMI &rarr;</span>
                <span class="inline-flex items-center gap-1.5 bg-white text-navy px-3 py-1 rounded-full text-[11px] font-headline font-bold shadow-sm shrink-0">
                    <span class="w-2 h-2 rounded-full bg-accent"></span> BARU
                </span>
            </a>
            <a href="{{ $startUrl }}#cara-kerja" class="group bg-slate-100 hover:bg-slate-200/90 rounded-2xl p-5 sm:p-6 flex items-center justify-between gap-3 border border-slate-200/70 transition min-h-16">
                <span class="font-headline font-extrabold text-sm sm:text-base tracking-tight text-navy group-hover:text-accent transition">SESUAI ALAT KAMU &rarr;</span>
                <span class="inline-flex items-center gap-1.5 bg-white text-navy px-3 py-1 rounded-full text-[11px] font-headline font-bold shadow-sm shrink-0">
                    <span class="w-2 h-2 rounded-full bg-primary"></span> BARU
                </span>
            </a>
            <div class="bg-slate-100 rounded-2xl p-2.5 sm:p-3 flex items-center justify-between gap-3 border border-slate-200/70">
                <a href="{{ $startUrl }}" class="flex-1 min-h-12 flex items-center justify-center bg-primary hover:bg-primary-dark text-white text-center font-headline font-extrabold text-xs sm:text-sm tracking-wider uppercase py-3 px-4 rounded-full transition shadow-md">
                    {{ $isLoggedIn ? 'Buka Dashboard' : 'Daftar Sekarang' }}
                </a>
                <a href="#program" aria-label="Lihat program latihan" class="w-11 h-11 rounded-full bg-navy text-white flex items-center justify-center hover:bg-black transition shrink-0 shadow focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">
                    <x-icon name="chevron-right" class="w-5 h-5" />
                </a>
            </div>
        </div>
    </section>

    {{-- PROGRAM PILIHAN --}}
    <section id="program" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-8 gap-3">
            <div>
                <span class="text-accent font-headline font-bold text-xs uppercase tracking-widest">Pilihan Terbaik</span>
                <h2 class="font-headline font-black text-2xl sm:text-4xl uppercase tracking-tight text-navy mt-1">
                    Program Latihan Paling Diminati
                </h2>
            </div>
            <p class="text-slate-500 text-xs sm:text-sm max-w-xs">
                Dirancang khusus untuk adaptasi otot tanpa risiko cedera bagi pemula.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6">
            @php
                $programs = [
                    [
                        'title' => 'Muscle Gain',
                        'badge' => 'Beban Ringan',
                        'meta' => 'Pemula · 30 menit',
                        'icon' => 'dumbbell',
                        'gradient' => 'from-navy via-slate-800 to-primary-dark',
                        'accent' => 'bg-white/15',
                        'image' => asset('images/landing/card-muscle-gain.jpg'),
                        'image_alt' => 'Pria mengangkat dumbbell di gym untuk melatih otot',
                        'image_w' => 736,
                        'image_h' => 1105,
                    ],
                    [
                        'title' => 'Fat Loss di Rumah',
                        'badge' => 'Favorit Pemula',
                        'meta' => 'Pemula · 20 menit',
                        'icon' => 'flame',
                        'gradient' => 'from-[#7c2d12] via-accent to-amber-400',
                        'accent' => 'bg-accent/80',
                        'image' => asset('images/landing/card-fat-loss.jpg'),
                        'image_alt' => 'Perbandingan bentuk tubuh sebelum dan sesudah program fat loss',
                        'image_w' => 896,
                        'image_h' => 1200,
                    ],
                    [
                        'title' => 'Stamina Pemula',
                        'badge' => 'Kardio Ringan',
                        'meta' => 'Pemula · 15 menit',
                        'icon' => 'activity',
                        'gradient' => 'from-primary-dark via-primary to-sky-400',
                        'accent' => 'bg-primary/80',
                        'image' => asset('images/landing/card-stamina.jpg'),
                        'image_alt' => 'Pelari berlari di lintasan untuk melatih stamina',
                        'image_w' => 720,
                        'image_h' => 1280,
                    ],
                ];
            @endphp

            @foreach ($programs as $program)
                <a href="{{ $startUrl }}"
                    class="relative min-h-[380px] sm:min-h-[440px] rounded-[20px] overflow-hidden group shadow-md flex flex-col justify-between p-5 sm:p-6 text-white bg-gradient-to-br {{ $program['gradient'] }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 focus-visible:ring-offset-2">
                    <img src="{{ $program['image'] }}" alt="{{ $program['image_alt'] }}"
                        width="{{ $program['image_w'] }}" height="{{ $program['image_h'] }}"
                        loading="lazy" decoding="async"
                        class="absolute inset-0 w-full h-full object-cover object-center transition-transform duration-500 motion-safe:group-hover:scale-[1.04]">
                    <div class="absolute inset-0 bg-gradient-to-t from-navy via-navy/55 to-navy/25" aria-hidden="true"></div>
                    <div class="absolute -right-10 -top-10 w-48 h-48 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></div>

                    <div class="relative z-10 flex justify-between items-center gap-2">
                        <span class="px-3 py-1 rounded-full backdrop-blur-md text-[11px] font-headline font-bold uppercase tracking-wider text-white {{ $program['accent'] }}">
                            {{ $program['badge'] }}
                        </span>
                        <span class="w-9 h-9 rounded-full bg-white/10 backdrop-blur-md flex items-center justify-center text-white">
                            <x-icon :name="$program['icon']" class="w-4.5 h-4.5" />
                        </span>
                    </div>

                    <div class="relative z-10 mt-10">
                        <div class="w-14 h-14 rounded-2xl bg-white/15 border border-white/20 flex items-center justify-center mb-4">
                            <x-icon :name="$program['icon']" class="w-7 h-7" />
                        </div>
                        <h3 class="font-headline font-black text-2xl sm:text-3xl uppercase tracking-tight text-white mb-3">
                            {{ $program['title'] }}
                        </h3>
                        <span class="inline-block bg-white text-navy font-headline font-bold text-xs px-3.5 py-1.5 rounded-full shadow-md">
                            {{ $program['meta'] }}
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    {{-- CARA KERJA --}}
    <section id="cara-kerja" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 border-t border-slate-100">
        <div class="mb-10 sm:mb-12">
            <span class="text-primary-dark font-headline font-bold text-xs uppercase tracking-widest">Langkah Sederhana</span>
            <h2 class="font-headline font-black text-2xl sm:text-4xl uppercase tracking-tight text-navy mt-1">Cara Kerja BugarKu</h2>
            <p class="text-slate-500 text-sm mt-1">4 langkah cepat tanpa ribet untuk memulai kebiasaan sehatmu.</p>
        </div>

        @php
            $steps = [
                [
                    'num' => '01',
                    'title' => 'Isi Profil',
                    'text' => 'Masukkan data fisik awal, tinggi, berat badan, serta riwayat keluhan sendi atau lutut.',
                    'note' => 'Estimasi 1 Menit',
                    'noteColor' => 'text-accent',
                ],
                [
                    'num' => '02',
                    'title' => 'Pilih Tujuan',
                    'text' => 'Tentukan target: turunkan berat badan, bangun stamina aktif, atau bentuk kebiasaan gerak harian.',
                    'note' => 'Bebas Ganti Kapan Saja',
                    'noteColor' => 'text-primary-dark',
                ],
                [
                    'num' => '03',
                    'title' => 'Dapat Program',
                    'text' => 'Sistem menyusun jadwal latihan otomatis dengan panduan gerakan yang aman bagi pemula.',
                    'note' => '100% Ramah Sendi',
                    'noteColor' => 'text-navy',
                ],
                [
                    'num' => '04',
                    'title' => 'Pantau Progres',
                    'text' => 'Catat streak harian, evaluasi grafik penurunan berat badan, dan rayakan pencapaian kecilmu.',
                    'note' => 'Lencana & Streak',
                    'noteColor' => 'text-accent',
                ],
            ];
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 lg:gap-0 lg:divide-x lg:divide-slate-200">
            @foreach ($steps as $step)
                <div class="lg:px-6 first:lg:pl-0 last:lg:pr-0 flex flex-col justify-between">
                    <div>
                        <span class="font-headline font-black text-4xl sm:text-5xl text-navy block tracking-tighter mb-2">{{ $step['num'] }}</span>
                        <h3 class="font-headline font-extrabold text-lg text-navy uppercase mb-2">{{ $step['title'] }}</h3>
                        <p class="text-slate-500 text-xs sm:text-sm leading-relaxed">{{ $step['text'] }}</p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-slate-100">
                        <span class="text-[11px] font-headline font-semibold {{ $step['noteColor'] }} uppercase">{{ $step['note'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- KUTIPAN & CTA --}}
    <section id="daftar" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        <div class="w-full rounded-[24px] sm:rounded-[28px] bg-navy text-white p-8 sm:p-12 lg:p-16 relative overflow-hidden shadow-2xl flex flex-col items-center text-center">
            <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-primary/20 blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -left-24 w-96 h-96 rounded-full bg-accent/20 blur-3xl pointer-events-none"></div>

            <span class="relative text-orange-200 font-headline font-extrabold text-xs tracking-widest uppercase mb-4 px-3 py-1 rounded-full bg-accent/20 border border-accent/40">
                Kutipan Hari Ini
            </span>
            <blockquote class="relative font-headline font-extrabold text-2xl sm:text-4xl lg:text-5xl max-w-4xl leading-tight tracking-tight mb-4">
                &ldquo;{{ $quoteText }}&rdquo;
            </blockquote>
            <p class="relative text-emerald-200 text-sm font-semibold mb-6">&mdash; {{ $quoteAuthor }}</p>
            <p class="relative text-slate-300 text-sm sm:text-base max-w-lg mb-8">
                Jangan tunggu hari Senin atau awal bulan. Mulai sekarang bersama ribuan pemula lainnya di seluruh Indonesia.
            </p>
            <div class="relative flex flex-col sm:flex-row items-center gap-4">
                <a href="{{ $startUrl }}"
                    class="inline-flex items-center justify-center min-h-12 px-9 py-4 rounded-full bg-accent text-white font-headline font-extrabold text-base hover:bg-orange-600 hover:shadow-xl transition-all duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/80">
                    {{ $isLoggedIn ? 'Lanjutkan Latihan' : 'Mulai Sekarang' }}
                </a>
                <a href="#cara-kerja" class="min-h-11 inline-flex items-center text-xs font-headline font-semibold text-slate-300 hover:text-white underline underline-offset-4 transition">
                    Pelajari Cara Kerja Lebih Lanjut
                </a>
            </div>
        </div>
    </section>

</x-guest-public-layout>
