<x-guest-public-layout title="403 — Akses Ditolak">
    <section class="max-w-2xl mx-auto px-4 sm:px-6 py-16 sm:py-24 text-center">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-danger/10 text-danger flex items-center justify-center">
            <x-icon name="lock" class="w-8 h-8" />
        </div>
        <p class="mt-6 font-headline text-5xl sm:text-6xl font-black text-navy tracking-tight">403</p>
        <h1 class="mt-2 font-headline text-xl sm:text-2xl font-bold text-navy">Akses Ditolak</h1>
        <p class="mt-2 text-sm sm:text-base text-muted max-w-md mx-auto leading-relaxed">
            Maaf, kamu tidak memiliki izin untuk membuka halaman ini. Pastikan kamu masuk dengan akun yang benar.
        </p>
        <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
            <x-button href="{{ url('/') }}" variant="primary" size="lg">
                <x-icon name="home" class="w-4 h-4" />
                Kembali ke Beranda
            </x-button>
            <x-button href="{{ url('/login') }}" variant="outline" size="lg">Masuk dengan Akun Lain</x-button>
        </div>
    </section>
</x-guest-public-layout>
