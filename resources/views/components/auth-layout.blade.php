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
                <span class="w-9 h-9 rounded-lg bg-primary text-white flex items-center justify-center">
                    <x-icon name="zap" class="w-5 h-5" />
                </span>
                <span>Bugar<span class="text-primary">Ku</span></span>
            </a>
            <a href="{{ url('/') }}"
                class="inline-flex items-center gap-1.5 min-h-11 px-3.5 py-2 rounded-button text-sm font-medium text-navy hover:bg-slate-50 border border-slate-300 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                <x-icon name="arrow-left" class="w-4 h-4" />
                <span class="sm:hidden">Kembali</span>
                <span class="hidden sm:inline">Kembali ke Beranda</span>
            </a>
        </header>

        <div class="w-full max-w-md mx-auto my-auto py-6 flex-1">
            <x-toast class="mb-5" />
            {{ $slot }}
        </div>

        <footer class="pt-6 border-t border-slate-100 flex flex-wrap items-center justify-between text-slate-600 text-sm gap-2">
            <span>&copy; {{ date('Y') }} BugarKu Nusantara. Hak cipta dilindungi.</span>
            <div class="flex items-center gap-1">
                <a href="{{ url('/') }}#cara-kerja" class="inline-flex items-center min-h-11 px-2 hover:text-primary-dark transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 rounded">Panduan</a>
                <a href="{{ url('/kalkulator-bmi') }}" class="inline-flex items-center min-h-11 px-2 hover:text-primary-dark transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 rounded">Kalkulator BMI</a>
            </div>
        </footer>
    </div>

    {{-- SISI KANAN: Foto motivasi (desktop, sticky setinggi layar) --}}
    <div class="hidden lg:block lg:sticky lg:top-0 lg:self-start lg:w-1/2 lg:h-screen bg-navy overflow-hidden">
        <img src="{{ asset('images/auth/auth-hero.jpg') }}"
            alt="Pria berlatih plank di ruang tamu dengan cahaya matahari"
            width="736" height="920" decoding="async"
            class="block w-full h-full object-cover object-center">
    </div>
</main>

</body>
</html>
