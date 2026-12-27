@props(['title' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    <x-site-head :title="$title" />
</head>
<body class="bg-surface text-navy font-sans antialiased">

<main class="min-h-screen w-full flex flex-col lg:flex-row bg-white">

    {{-- SISI KIRI: Form --}}
    <div class="w-full lg:w-1/2 flex flex-col justify-between p-6 sm:p-10 lg:p-12 xl:p-14 2xl:p-16 min-h-screen overflow-y-auto">
        <header class="flex items-center justify-between w-full mb-8">
            <a href="{{ url('/') }}" aria-label="Kembali ke beranda BugarKu"
                class="inline-flex items-center gap-2 min-h-11 font-headline font-black text-xl tracking-tight focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary rounded-lg">
                <span class="w-9 h-9 rounded-lg bg-primary text-white flex items-center justify-center shadow-sm">
                    <x-icon name="zap" class="w-5 h-5" />
                </span>
                <span>Bugar<span class="text-primary">Ku</span></span>
            </a>
            <a href="{{ url('/') }}"
                class="inline-flex items-center gap-1.5 min-h-11 px-3.5 py-2 rounded-full text-xs sm:text-sm font-medium text-muted hover:text-navy bg-slate-100 hover:bg-slate-200 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                <x-icon name="arrow-left" class="w-4 h-4" />
                Kembali ke Beranda
            </a>
        </header>

        <div class="w-full max-w-md mx-auto my-auto py-6 flex-1">
            <x-toast class="mb-5" />
            {{ $slot }}
        </div>

        <footer class="pt-6 border-t border-slate-100 flex flex-wrap items-center justify-between text-muted text-xs gap-2">
            <span>&copy; {{ date('Y') }} BugarKu Nusantara. Hak cipta dilindungi.</span>
            <div class="flex items-center gap-1">
                <a href="{{ url('/') }}#cara-kerja" class="inline-flex items-center min-h-11 px-2 hover:text-primary transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 rounded">Panduan</a>
                <a href="{{ url('/kalkulator-bmi') }}" class="inline-flex items-center min-h-11 px-2 hover:text-primary transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 rounded">Kalkulator BMI</a>
            </div>
        </footer>
    </div>

    {{-- SISI KANAN: Foto motivasi (desktop, sticky setinggi layar) --}}
    <div class="hidden lg:flex lg:sticky lg:top-0 lg:self-start lg:w-1/2 lg:h-screen lg:max-h-screen relative bg-navy overflow-hidden flex-col justify-between gap-5 p-10 xl:p-12 2xl:p-16 text-white">
        {{-- Foto motivasi lokal --}}
        <img src="{{ asset('images/auth/auth-hero.jpg') }}"
            alt="Pria berlatih plank di ruang tamu dengan cahaya matahari"
            width="736" height="920" decoding="async"
            class="absolute inset-0 w-full h-full object-cover object-center">
        <div class="absolute inset-0 bg-gradient-to-t from-navy via-navy/75 to-navy/30" aria-hidden="true"></div>
        <div class="absolute -top-24 -left-24 w-96 h-96 rounded-full bg-primary/20 blur-3xl" aria-hidden="true"></div>
        <div class="absolute bottom-0 right-0 w-80 h-80 rounded-full bg-accent/15 blur-3xl" aria-hidden="true"></div>

        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/90 text-navy shadow-lg">
                <span class="w-2.5 h-2.5 rounded-full bg-primary animate-pulse" aria-hidden="true"></span>
                <span class="text-xs font-headline font-bold">Komunitas BugarKu</span>
            </div>
            <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-navy/70 backdrop-blur border border-white/10 text-sm">
                <x-icon name="flame" class="w-4 h-4 text-accent" />
                <span class="text-xs sm:text-sm"><strong class="font-bold">12.000+</strong> pemula telah mulai aktif</span>
            </div>
        </div>

        <div class="relative z-10 flex flex-1 min-h-0 flex-col justify-center gap-5 py-2">
            <div class="max-w-xl">
                <div class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-primary/20 border border-primary/40 text-primary mb-3">
                    <x-icon name="heart" class="w-5 h-5" />
                </div>
                <blockquote class="font-headline text-2xl xl:text-[1.7rem] 2xl:text-3xl font-bold leading-snug tracking-tight text-balance">
                    &ldquo;Tubuh yang sehat bukan dimulai dari olahraga berat, tapi dari niat kecil yang diulang setiap hari.&rdquo;
                </blockquote>
                <div class="flex items-center gap-3 mt-3.5">
                    <div class="h-0.5 w-8 bg-primary" aria-hidden="true"></div>
                    <p class="text-sm text-slate-300 font-medium">Coach BugarKu &bull; Master Trainer Pemula</p>
                </div>
            </div>

            <ul class="grid gap-2.5 max-w-xl" aria-label="Keunggulan BugarKu">
                <li class="flex items-center gap-3 rounded-xl border border-white/10 bg-white/10 px-3.5 py-2.5 backdrop-blur-sm">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-primary/20 text-primary">
                        <x-icon name="target" class="w-4 h-4" />
                    </span>
                    <span class="text-xs xl:text-sm text-slate-100"><strong class="font-semibold text-white">Latihan terarah</strong> &mdash; program sesuai level dan alatmu.</span>
                </li>
                <li class="flex items-center gap-3 rounded-xl border border-white/10 bg-white/10 px-3.5 py-2.5 backdrop-blur-sm">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-primary/20 text-primary">
                        <x-icon name="utensils" class="w-4 h-4" />
                    </span>
                    <span class="text-xs xl:text-sm text-slate-100"><strong class="font-semibold text-white">Panduan bergizi</strong> &mdash; menu sehat ala Nusantara yang praktis.</span>
                </li>
                <li class="flex items-center gap-3 rounded-xl border border-white/10 bg-white/10 px-3.5 py-2.5 backdrop-blur-sm">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-primary/20 text-primary">
                        <x-icon name="activity" class="w-4 h-4" />
                    </span>
                    <span class="text-xs xl:text-sm text-slate-100"><strong class="font-semibold text-white">Progres terukur</strong> &mdash; pantau BMI, latihan, dan kebiasaanmu.</span>
                </li>
            </ul>
        </div>

        <div class="relative z-10 flex flex-wrap items-center justify-between gap-2 text-[11px] xl:text-xs text-slate-300">
            <span class="inline-flex items-center gap-1.5">
                <x-icon name="check-circle" class="w-3.5 h-3.5 text-primary" />
                Gratis, tanpa kartu kredit
            </span>
            <span>Untuk pemula &amp; yang mulai aktif kembali</span>
        </div>
    </div>
</main>

</body>
</html>
