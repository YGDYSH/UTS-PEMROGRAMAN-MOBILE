@props(['title' => null, 'transparent' => false])

<!DOCTYPE html>
<html lang="id">
<head>
    <x-site-head :title="$title" />
</head>
<body class="bg-surface text-navy font-sans antialiased min-h-screen">

{{-- Navbar --}}
<header @class([
    'sticky top-0 z-40 border-b',
    'bg-navy text-white border-slate-800' => $transparent,
    'bg-white text-navy border-slate-200' => ! $transparent,
])>
    <nav class="max-w-6xl lg:max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 lg:h-18 flex items-center justify-between gap-4"
        x-data="{ menuOpen: false }">
        {{-- Logo --}}
        <a href="{{ url('/') }}" class="inline-flex items-center gap-2 min-h-11 font-headline font-black text-xl tracking-tight rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">
            <span class="w-8 h-8 rounded-lg bg-primary text-white flex items-center justify-center">
                <x-icon name="zap" class="w-4.5 h-4.5" />
            </span>
            <span>Bugar<span class="text-primary">Ku</span></span>
        </a>

        {{-- Link desktop --}}
        <div class="hidden lg:flex items-center gap-4 text-base font-medium">
            <a href="{{ url('/') }}#fitur" class="inline-flex items-center min-h-11 px-1.5 rounded-lg opacity-80 hover:opacity-100 transition-opacity focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Fitur</a>
            <a href="{{ url('/') }}#program" class="inline-flex items-center min-h-11 px-1.5 rounded-lg opacity-80 hover:opacity-100 transition-opacity focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Program</a>
            <a href="{{ url('/') }}#cara-kerja" class="inline-flex items-center min-h-11 px-1.5 rounded-lg opacity-80 hover:opacity-100 transition-opacity focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Cara Kerja</a>
            <a href="{{ url('/kalkulator-bmi') }}" class="inline-flex items-center min-h-11 px-1.5 rounded-lg opacity-80 hover:opacity-100 transition-opacity focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Kalkulator BMI</a>
        </div>

        {{-- Aksi kanan --}}
        <div class="flex items-center gap-2 sm:gap-3">
            @guest
                <a href="{{ url('/login') }}" class="hidden sm:inline-flex items-center justify-center min-h-11 px-2 text-base font-medium opacity-90 hover:opacity-100 rounded-lg transition-opacity focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Masuk</a>
                <a href="{{ url('/register') }}"
                    class="inline-flex items-center min-h-11 px-3 sm:px-4 py-2 rounded-button border text-base font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 {{ $transparent ? 'border-white text-white hover:bg-white/10' : 'border-primary-dark text-primary-dark hover:bg-primary/5' }}">
                    Daftar Gratis
                </a>
            @endguest
            @auth
                <a href="{{ url('/dashboard') }}"
                    class="inline-flex items-center min-h-11 px-3 sm:px-4 py-2 rounded-button border text-base font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 {{ $transparent ? 'border-white text-white hover:bg-white/10' : 'border-primary-dark text-primary-dark hover:bg-primary/5' }}">
                    Dashboard
                </a>
            @endauth

            {{-- Hamburger mobile --}}
            <button type="button" x-on:click="menuOpen = !menuOpen" aria-label="Buka menu"
                aria-expanded="false" x-bind:aria-expanded="menuOpen.toString()"
                class="lg:hidden w-11 h-11 flex items-center justify-center rounded-lg {{ $transparent ? 'text-white hover:bg-white/10' : 'text-navy hover:bg-slate-100' }} focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                <x-icon name="menu" class="w-6 h-6" />
            </button>
        </div>

        {{-- Menu mobile dropdown --}}
        <div x-cloak x-show="menuOpen" x-on:click.outside="menuOpen = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            class="absolute top-full inset-x-4 mt-2 rounded-card bg-white text-navy border border-slate-200 p-4 lg:hidden">
            <div class="flex flex-col gap-1 text-base font-medium">
                <a href="{{ url('/') }}#fitur" x-on:click="menuOpen = false" class="min-h-11 flex items-center px-3 rounded-lg hover:bg-slate-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Fitur</a>
                <a href="{{ url('/') }}#program" x-on:click="menuOpen = false" class="min-h-11 flex items-center px-3 rounded-lg hover:bg-slate-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Program</a>
                <a href="{{ url('/') }}#cara-kerja" x-on:click="menuOpen = false" class="min-h-11 flex items-center px-3 rounded-lg hover:bg-slate-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Cara Kerja</a>
                <a href="{{ url('/kalkulator-bmi') }}" x-on:click="menuOpen = false" class="min-h-11 flex items-center px-3 rounded-lg hover:bg-slate-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Kalkulator BMI</a>
                @guest
                    <div class="grid grid-cols-2 gap-2 pt-3 mt-2 border-t border-slate-200">
                        <a href="{{ url('/login') }}" class="min-h-11 flex items-center justify-center rounded-button border border-slate-300 text-navy hover:bg-slate-50 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Masuk</a>
                        <a href="{{ url('/register') }}" class="min-h-11 flex items-center justify-center rounded-button border border-primary-dark text-primary-dark hover:bg-primary/5 transition-colors font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Daftar</a>
                    </div>
                @endguest
                @auth
                    <div class="pt-3 mt-2 border-t border-slate-200">
                        <a href="{{ url('/dashboard') }}" x-on:click="menuOpen = false" class="min-h-11 flex items-center justify-center rounded-button border border-primary-dark text-primary-dark hover:bg-primary/5 transition-colors font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Buka Dashboard</a>
                    </div>
                @endauth
            </div>
        </div>
    </nav>
</header>

{{-- Konten halaman --}}
<main>
    {{-- FRONTEND-PREVIEW Phase 9: flash toast untuk aksi simpan dari halaman publik (mis. BMI -> /body-logs) --}}
    <x-toast class="max-w-7xl w-full mx-auto mt-4" />
    {{ $slot }}
</main>

{{-- Footer navy --}}
<footer class="mt-8 bg-navy text-white">
    <div class="max-w-6xl lg:max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-8 pb-8 border-b border-slate-800">
            {{-- Brand --}}
            <div class="md:col-span-2 lg:col-span-5">
                <div class="flex items-center gap-2 mb-4">
                    <span class="w-8 h-8 rounded-lg bg-primary flex items-center justify-center text-white">
                        <x-icon name="zap" class="w-4.5 h-4.5" />
                    </span>
                    <span class="font-headline font-black text-xl tracking-tight">Bugar<span class="text-primary">Ku</span></span>
                </div>
                <p class="text-base text-slate-300 max-w-sm leading-relaxed">
                    Panduan latihan, gizi, dan pencatatan progres untuk pemula.
                </p>
            </div>
            {{-- Navigasi --}}
            <div class="lg:col-span-3">
                <h4 class="font-headline font-semibold text-base text-white mb-3">Eksplorasi</h4>
                <ul class="space-y-0 text-base text-slate-300">
                    <li><a class="inline-flex items-center min-h-11 hover:text-white transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 rounded" href="{{ url('/') }}#program">Program Latihan</a></li>
                    <li><a class="inline-flex items-center min-h-11 hover:text-white transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 rounded" href="{{ url('/') }}#cara-kerja">Cara Kerja</a></li>
                    <li><a class="inline-flex items-center min-h-11 hover:text-white transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 rounded" href="{{ url('/kalkulator-bmi') }}">Kalkulator BMI</a></li>
                    <li><a class="inline-flex items-center min-h-11 hover:text-white transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 rounded" href="{{ url('/register') }}">Daftar Gratis</a></li>
                </ul>
            </div>
            {{-- Disclaimer --}}
            <div class="lg:col-span-4">
                <h4 class="font-headline font-semibold text-base text-white mb-3">Catatan Kesehatan Penting</h4>
                <x-health-disclaimer text-class="text-base" />
            </div>
        </div>
        <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-base text-slate-400">
            <p>&copy; {{ date('Y') }} BugarKu Indonesia. Semua hak dilindungi.</p>
            <p>Dibuat untuk langkah kebugaran pertama masyarakat Indonesia.</p>
        </div>
    </div>
</footer>

</body>
</html>
