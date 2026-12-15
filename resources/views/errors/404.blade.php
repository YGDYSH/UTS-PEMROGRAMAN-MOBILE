<x-guest-public-layout title="404 — Halaman Tidak Ditemukan">
    <section class="max-w-2xl mx-auto px-4 sm:px-6 py-16 sm:py-24 text-center">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-primary/10 text-primary flex items-center justify-center">
            <x-icon name="search" class="w-8 h-8" />
        </div>
        <p class="mt-6 font-headline text-5xl sm:text-6xl font-black text-navy tracking-tight">404</p>
        <h1 class="mt-2 font-headline text-xl sm:text-2xl font-bold text-navy">Halaman Tidak Ditemukan</h1>
        <p class="mt-2 text-sm sm:text-base text-muted max-w-md mx-auto leading-relaxed">
            Halaman yang kamu cari mungkin sudah dipindahkan atau alamatnya salah ketik. Yuk kembali dan mulai dari beranda.
        </p>
        <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
            <x-button href="{{ url('/') }}" variant="primary" size="lg">
                <x-icon name="home" class="w-4 h-4" />
                Kembali ke Beranda
            </x-button>
            <x-button href="{{ url('/kalkulator-bmi') }}" variant="outline" size="lg">Coba Kalkulator BMI</x-button>
        </div>
    </section>
</x-guest-public-layout>
