@props(['title' => null, 'transparent' => false])

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <x-site-head :title="$title" />
</head>
<body class="bg-surface text-navy font-sans antialiased min-h-screen">

{{-- Navbar: transparan overlay (untuk hero) atau solid sticky --}}
<header
    @if ($transparent)
        x-data="{ scrolled: false }"
        x-on:scroll.window="scrolled = window.scrollY > 20"
        x-bind:class="scrolled ? 'bg-navy/95 shadow-lg backdrop-blur-md' : 'bg-transparent'"
    @endif
    @class([
        'fixed inset-x-0 top-0 z-40 text-white transition-colors duration-200' => $transparent,
        'sticky top-0 z-40 bg-white/90 backdrop-blur border-b border-slate-100 text-navy' => ! $transparent,
    ])>
    <nav class="max-w-6xl lg:max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 lg:h-18 flex items-center justify-between gap-4"
        x-data="{ menuOpen: false }">
        {{-- Logo --}}
        <a href="{{ url('/') }}" class="inline-flex items-center gap-2 min-h-11 font-headline font-black text-lg sm:text-xl tracking-tight rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">
            <span class="w-8 h-8 rounded-lg bg-primary text-white flex items-center justify-center shadow-sm">
                <x-icon name="zap" class="w-4.5 h-4.5" />
            </span>
            <span>Bugar<span class="text-primary">Ku</span></span>
        </a>

        {{-- Link desktop --}}
        <div class="hidden md:flex items-center gap-1.5 lg:gap-4 text-[12px] font-headline font-semibold tracking-widest uppercase">
            <a href="{{ url('/') }}#fitur" class="inline-flex items-center min-h-11 px-1.5 rounded-lg opacity-80 hover:opacity-100 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Fitur</a>
            <a href="{{ url('/') }}#program" @class([
                'inline-flex items-center gap-1 min-h-11 px-1.5 rounded-lg font-bold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60',
                'text-primary' => $transparent,
                'text-primary-dark' => ! $transparent,
            ])>Program
                <span class="w-1.5 h-1.5 rounded-full bg-primary inline-block"></span>
            </a>
            <a href="{{ url('/') }}#cara-kerja" class="inline-flex items-center min-h-11 px-1.5 rounded-lg opacity-80 hover:opacity-100 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Cara Kerja</a>
            <a href="{{ url('/kalkulator-bmi') }}" @class([
                'inline-flex items-center min-h-11 px-1.5 rounded-lg transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60',
                'hover:text-accent' => $transparent,
                'hover:text-primary-dark' => ! $transparent,
            ])>Kalkulator BMI</a>
        </div>

        {{-- Aksi kanan --}}
        <div class="flex items-center gap-2 sm:gap-4">
            @guest
                <a href="{{ url('/login') }}" class="hidden sm:inline-flex items-center justify-center min-h-11 min-w-11 px-2 text-[13px] font-headline font-semibold opacity-90 hover:opacity-100 rounded-lg transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Masuk</a>
                <a href="{{ url('/register') }}"
                    class="inline-flex items-center gap-1.5 min-h-11 px-4 py-2 rounded-full text-xs sm:text-sm font-headline font-bold {{ $transparent ? 'bg-white text-navy' : 'bg-primary-dark text-white' }} hover:opacity-90 transition shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">
                    Daftar Gratis
                </a>
            @endguest
            @auth
                <a href="{{ url('/dashboard') }}"
                    class="inline-flex items-center gap-1.5 min-h-11 px-4 py-2 rounded-full text-xs sm:text-sm font-headline font-bold {{ $transparent ? 'bg-white text-navy' : 'bg-primary-dark text-white' }} hover:opacity-90 transition shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">
                    Dashboard
                </a>
            @endauth

            {{-- Hamburger mobile --}}
            <button type="button" x-on:click="menuOpen = !menuOpen" aria-label="Buka menu"
                aria-expanded="false" x-bind:aria-expanded="menuOpen.toString()"
                class="md:hidden w-11 h-11 flex items-center justify-center rounded-lg {{ $transparent ? 'text-white' : 'text-navy' }} hover:opacity-75 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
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
            class="absolute top-full inset-x-4 mt-2 rounded-2xl bg-white text-navy shadow-xl border border-slate-100 p-4 md:hidden">
            <div class="flex flex-col gap-1 text-sm font-headline font-semibold">
                <a href="{{ url('/') }}#fitur" x-on:click="menuOpen = false" class="min-h-11 flex items-center px-3 rounded-xl hover:bg-slate-100 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Fitur</a>
                <a href="{{ url('/') }}#program" x-on:click="menuOpen = false" class="min-h-11 flex items-center px-3 rounded-xl hover:bg-slate-100 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Program</a>
                <a href="{{ url('/') }}#cara-kerja" x-on:click="menuOpen = false" class="min-h-11 flex items-center px-3 rounded-xl hover:bg-slate-100 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Cara Kerja</a>
                <a href="{{ url('/kalkulator-bmi') }}" x-on:click="menuOpen = false" class="min-h-11 flex items-center px-3 rounded-xl hover:bg-slate-100 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Kalkulator BMI</a>
                @guest
                    <div class="grid grid-cols-2 gap-2 pt-2 mt-2 border-t border-slate-100">
                        <a href="{{ url('/login') }}" class="min-h-11 flex items-center justify-center rounded-button border border-slate-300 text-navy hover:bg-slate-50 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Masuk</a>
                        <a href="{{ url('/register') }}" class="min-h-11 flex items-center justify-center rounded-button bg-primary-dark text-white hover:bg-emerald-800 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Daftar</a>
                    </div>
                @endguest
                @auth
                    <div class="pt-2 mt-2 border-t border-slate-100">
                        <a href="{{ url('/dashboard') }}" x-on:click="menuOpen = false" class="min-h-11 flex items-center justify-center rounded-button bg-primary-dark text-white hover:bg-emerald-800 transition font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60">Buka Dashboard</a>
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
        <div class="grid grid-cols-1 md:grid-cols-12 gap-8 pb-8 border-b border-slate-800">
            {{-- Brand --}}
            <div class="md:col-span-5">
                <div class="flex items-center gap-2 mb-4">
                    <span class="w-8 h-8 rounded-lg bg-primary flex items-center justify-center text-white">
                        <x-icon name="zap" class="w-4.5 h-4.5" />
                    </span>
                    <span class="font-headline font-black text-xl tracking-tight">Bugar<span class="text-primary">Ku</span></span>
                </div>
                <p class="text-slate-400 text-xs sm:text-sm max-w-sm leading-relaxed">
                    Platform kebugaran &amp; hidup sehat untuk pemula Indonesia. Membangun kebiasaan olahraga yang
                    konsisten, aman, dan tanpa rasa intimidasi.
                </p>
            </div>
            {{-- Navigasi --}}
            <div class="md:col-span-3">
                <h4 class="font-headline font-bold text-xs uppercase tracking-wider text-slate-300 mb-3">Eksplorasi</h4>
                <ul class="space-y-0 text-xs font-headline text-slate-400">
                    <li><a class="inline-flex items-center min-h-11 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 rounded" href="{{ url('/') }}#program">Program Latihan</a></li>
                    <li><a class="inline-flex items-center min-h-11 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 rounded" href="{{ url('/') }}#cara-kerja">Cara Kerja</a></li>
                    <li><a class="inline-flex items-center min-h-11 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 rounded" href="{{ url('/kalkulator-bmi') }}">Kalkulator BMI</a></li>
                    <li><a class="inline-flex items-center min-h-11 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 rounded" href="{{ url('/register') }}">Daftar Gratis</a></li>
                </ul>
            </div>
            {{-- Disclaimer --}}
            <div class="md:col-span-4">
                <h4 class="font-headline font-bold text-xs uppercase tracking-wider text-slate-300 mb-3">Catatan Kesehatan Penting</h4>
                <x-health-disclaimer class="text-xs" />
            </div>
        </div>
        <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-slate-500 font-headline">
            <p>&copy; {{ date('Y') }} BugarKu Indonesia. Semua hak dilindungi.</p>
            <p>Dibuat untuk langkah kebugaran pertama masyarakat Indonesia.</p>
        </div>
    </div>
</footer>

</body>
</html>
