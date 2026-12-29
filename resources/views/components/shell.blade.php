@props([
    'title' => null,
    'mode' => 'user', // 'user' | 'admin'
])

<!DOCTYPE html>
<html lang="id">
<head>
    <x-site-head :title="$title" />
</head>
<body class="bg-surface text-navy font-sans antialiased">
<div id="page-progress" class="page-progress" aria-hidden="true"></div>
<div class="min-h-screen bg-surface text-navy font-sans antialiased"
    x-data="{ drawerOpen: false }">

    @php
        $currentUser = auth()->user();
        $isAdminActor = $currentUser && $currentUser->isAdmin();
        $isSuperadminActor = $currentUser && $currentUser->isSuperadmin();

        if ($mode === 'admin') {
            $menu = [
                ['label' => 'Dashboard', 'href' => url('/admin'), 'icon' => 'home', 'match' => 'admin'],
                ['label' => 'Latihan', 'href' => url('/admin/exercises'), 'icon' => 'dumbbell', 'match' => 'admin/exercises'],
                ['label' => 'Alat', 'href' => url('/admin/equipment'), 'icon' => 'list', 'match' => 'admin/equipment'],
                ['label' => 'Kondisi', 'href' => url('/admin/conditions'), 'icon' => 'stethoscope', 'match' => 'admin/conditions'],
                ['label' => 'Kutipan', 'href' => url('/admin/quotes'), 'icon' => 'heart', 'match' => 'admin/quotes'],
                ['label' => 'Pengguna', 'href' => url('/admin/users'), 'icon' => 'user', 'match' => 'admin/users'],
            ];
            $tabs = $menu;
            $adminBadge = $isSuperadminActor ? 'SUPER ADMIN' : 'ADMIN';
        } else {
            $menu = [
                ['label' => 'Dashboard', 'href' => url('/dashboard'), 'icon' => 'home', 'match' => 'dashboard'],
                ['label' => 'Program', 'href' => url('/programs'), 'icon' => 'dumbbell', 'match' => 'programs'],
                ['label' => 'Gerakan', 'href' => url('/exercises'), 'icon' => 'list', 'match' => 'exercises'],
                ['label' => 'Riwayat', 'href' => url('/workout-logs'), 'icon' => 'activity', 'match' => 'workout-logs'],
                ['label' => 'Progres', 'href' => url('/progress'), 'icon' => 'bar-chart', 'match' => 'progress'],
                ['label' => 'Rekomendasi', 'href' => url('/recommendations'), 'icon' => 'target', 'match' => 'recommendations'],
                ['label' => 'Nutrisi', 'href' => url('/nutrition'), 'icon' => 'utensils', 'match' => 'nutrition'],
                ['label' => 'Profil', 'href' => url('/profile'), 'icon' => 'user', 'match' => 'profile'],
            ];
            $tabs = [
                ['label' => 'Home', 'href' => url('/dashboard'), 'icon' => 'home', 'match' => 'dashboard'],
                ['label' => 'Program', 'href' => url('/programs'), 'icon' => 'dumbbell', 'match' => 'programs'],
                [
                    'label' => 'Jelajahi',
                    'href' => url('/jelajahi'),
                    'icon' => 'compass',
                    'match' => 'explore',
                    'matches' => ['explore', 'exercises', 'recommendations', 'nutrition', 'workout-logs'],
                ],
                ['label' => 'Progres', 'href' => url('/progress'), 'icon' => 'bar-chart', 'match' => 'progress'],
                ['label' => 'Profil', 'href' => url('/profile'), 'icon' => 'user', 'match' => 'profile'],
            ];
            $adminBadge = null;
        }

        $isAdminMode = $mode === 'admin';
        $activePath = preg_replace('#^_preview/#', '', trim(request()->path(), '/'));
        $isActive = function (array $item) use ($activePath): bool {
            if ($item['match'] === 'admin') {
                return $activePath === 'admin';
            }

            $targets = $item['matches'] ?? [$item['match']];

            foreach ($targets as $target) {
                if ($activePath === $target
                    || str_starts_with($activePath, $target . '/')
                    || str_starts_with($activePath, $target)) {
                    return true;
                }
            }

            return false;
        };
    @endphp

    {{-- SIDEBAR DESKTOP (navy) --}}
    <aside class="hidden lg:flex flex-col fixed inset-y-0 left-0 w-64 bg-navy text-white z-40" aria-label="Menu utama">
        <div class="px-5 py-5 flex items-center justify-between">
            <a href="{{ $mode === 'admin' ? url('/admin') : url('/dashboard') }}"
                class="inline-flex items-center gap-2 min-h-11 font-headline font-black text-lg tracking-tight rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                <span class="w-8 h-8 rounded-lg bg-primary flex items-center justify-center shadow">
                    <x-icon name="zap" class="w-4.5 h-4.5" />
                </span>
                <span>Bugar<span class="text-primary">Ku</span></span>
            </a>
            @if ($adminBadge)
                <span class="px-2 py-0.5 rounded-md bg-accent text-[10px] font-headline font-bold uppercase tracking-wider">{{ $adminBadge }}</span>
            @endif
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
            @foreach ($menu as $item)
                <a href="{{ $item['href'] }}"
                    @class([
                        'min-h-11 px-3 py-2.5 rounded-xl flex items-center gap-3 text-sm font-medium transition',
                        'bg-primary/90 text-white font-semibold' => $isActive($item),
                        'text-slate-300 hover:text-white hover:bg-white/10' => ! $isActive($item),
                    ])
                    @if ($isActive($item)) aria-current="page" @endif>
                    <x-icon :name="$item['icon']" class="w-5 h-5 shrink-0" />
                    {{ $item['label'] }}
                    <x-icon name="chevron-right" class="w-4 h-4 ml-auto opacity-60" />
                </a>
            @endforeach
            @if ($mode !== 'admin' && $isAdminActor)
                <a href="{{ url('/admin') }}"
                    class="min-h-11 px-3 py-2.5 rounded-xl flex items-center gap-3 text-sm font-medium text-slate-300 hover:text-white hover:bg-white/10 transition">
                    <x-icon name="shield" class="w-5 h-5 shrink-0" />
                    Panel Admin
                    <x-icon name="chevron-right" class="w-4 h-4 ml-auto opacity-60" />
                </a>
            @elseif ($mode === 'admin')
                <a href="{{ url('/dashboard') }}"
                    class="min-h-11 px-3 py-2.5 rounded-xl flex items-center gap-3 text-sm font-medium text-slate-300 hover:text-white hover:bg-white/10 transition">
                    <x-icon name="user" class="w-5 h-5 shrink-0" />
                    Tampilan Member
                    <x-icon name="chevron-right" class="w-4 h-4 ml-auto opacity-60" />
                </a>
            @endif
        </nav>

        <div class="p-4 border-t border-white/10">
            <form action="{{ url('/logout') }}" method="POST" x-data="{ loading: false }" x-on:submit="loading = true">
                @csrf
                <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading ? 'true' : 'false'"
                    class="w-full min-h-11 px-3 py-2.5 rounded-xl flex items-center gap-3 text-sm font-medium text-slate-300 hover:text-white hover:bg-white/10 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-60 disabled:cursor-not-allowed">
                    <svg x-show="loading" x-cloak class="w-5 h-5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                        <path d="M21 12a9 9 0 1 1-9-9" />
                    </svg>
                    <x-icon name="log-out" class="w-5 h-5" x-show="!loading" />
                    <span x-text="loading ? 'Keluar...' : 'Keluar'">Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- KONTEN --}}
    <div class="lg:pl-64 min-h-screen flex flex-col">

        {{-- TOP BAR --}}
        <header class="sticky top-0 z-30 bg-white/90 backdrop-blur border-b border-slate-100">
            <div class="h-16 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    {{-- Logo mobile --}}
                    <a href="{{ $mode === 'admin' ? url('/admin') : url('/dashboard') }}" class="lg:hidden min-h-11 flex items-center gap-1.5 font-headline font-black text-base">
                        <span class="w-7 h-7 rounded-lg bg-primary flex items-center justify-center">
                            <x-icon name="zap" class="w-4 h-4" />
                        </span>
                        Bugar<span class="text-primary -ml-1">Ku</span>
                    </a>
                    <div class="hidden lg:block truncate">
                        <p class="font-headline font-bold text-navy text-base sm:text-lg truncate">{{ $title ?? 'BugarKu' }}</p>
                    </div>
                    @if ($adminBadge)
                        <span class="hidden sm:inline-flex px-2 py-0.5 rounded-md bg-accent text-[10px] font-headline font-bold text-white uppercase tracking-wider">{{ $adminBadge }}</span>
                    @endif
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    {{-- Toolbar atas (avatar + tombol keluar) --}}
                    <div class="hidden sm:block text-xs text-muted">{{ $pageTitle ?? '' }}</div>
                    <button type="button" x-on:click="drawerOpen = !drawerOpen"
                        x-bind:aria-expanded="drawerOpen ? 'true' : 'false'" aria-controls="account-drawer"
                        class="lg:hidden w-11 h-11 rounded-xl flex items-center justify-center text-navy hover:bg-slate-100 transition"
                        aria-label="Info akun">
                        <span class="w-8 h-8 rounded-full bg-primary text-white flex items-center justify-center font-headline font-bold text-sm">
                            {{ strtoupper(substr(auth()->user()->name ?? 'B', 0, 1)) }}
                        </span>
                    </button>
                    <div class="hidden lg:flex items-center gap-2.5" x-data="{ open: false }">
                        <span class="w-9 h-9 rounded-full bg-primary text-white flex items-center justify-center font-headline font-bold text-sm"
                            aria-hidden="true">
                            {{ strtoupper(substr(auth()->user()->name ?? 'B', 0, 1)) }}
                        </span>
                        <span class="text-sm text-navy font-medium max-w-40 truncate">{{ auth()->user()->name ?? 'Pengguna' }}</span>
                        <form action="{{ url('/logout') }}" method="POST" x-data="{ loading: false }" x-on:submit="loading = true">
                            @csrf
                            <button type="submit" title="Keluar" x-bind:disabled="loading" x-bind:aria-busy="loading ? 'true' : 'false'"
                                class="w-11 h-11 rounded-xl flex items-center justify-center text-muted hover:text-danger hover:bg-danger/10 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50 disabled:opacity-60 disabled:cursor-not-allowed"
                                aria-label="Keluar">
                                <svg x-show="loading" x-cloak class="w-5 h-5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                                    <path d="M21 12a9 9 0 1 1-9-9" />
                                </svg>
                                <x-icon name="log-out" class="w-5 h-5" x-show="!loading" />
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="lg:hidden px-4 pb-3">
                <p class="font-headline font-bold text-navy text-base truncate">{{ $title ?? 'BugarKu' }}</p>
            </div>
        </header>

        {{-- Info akun mobile drawer --}}
        <div id="account-drawer" x-cloak x-show="drawerOpen" x-on:click.outside="drawerOpen = false"
            class="lg:hidden fixed top-16 inset-x-0 z-20 bg-white border-b border-slate-100 shadow-soft">
            <div class="p-4 space-y-3">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-full bg-primary text-white flex items-center justify-center font-headline font-bold">{{ strtoupper(substr(auth()->user()->name ?? 'B', 0, 1)) }}</span>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-navy truncate">{{ auth()->user()->name ?? 'Pengguna' }}</p>
                        <p class="text-xs text-muted truncate">{{ auth()->user()->email ?? 'serigala@bugarku.id' }}</p>
                    </div>
                    <form action="{{ url('/logout') }}" method="POST" x-data="{ loading: false }" x-on:submit="loading = true">
                        @csrf
                        <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading ? 'true' : 'false'"
                            class="min-h-11 px-4 rounded-button border border-slate-300 text-sm font-medium text-navy hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/50 disabled:opacity-60 disabled:cursor-not-allowed inline-flex items-center gap-2">
                            <svg x-show="loading" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                                <path d="M12 3a9 9 0 1 0 9 9" />
                            </svg>
                            <span x-text="loading ? 'Keluar...' : 'Keluar'">Keluar</span>
                        </button>
                    </form>
                </div>
                @if ($mode !== 'admin')
                    <a href="{{ url('/exercises') }}"
                        class="min-h-11 px-3 rounded-button border border-slate-200 bg-slate-50 text-sm font-semibold text-navy inline-flex items-center gap-2 w-full focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                        <x-icon name="list" class="w-4 h-4" />
                        Semua Gerakan
                    </a>
                @endif
                @if ($mode !== 'admin' && $isAdminActor)
                    <a href="{{ url('/admin') }}"
                        class="min-h-11 px-3 rounded-button border border-slate-200 bg-slate-50 text-sm font-semibold text-navy inline-flex items-center gap-2 w-full focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                        <x-icon name="shield" class="w-4 h-4" />
                        Panel Admin
                    </a>
                @elseif ($mode === 'admin')
                    <a href="{{ url('/dashboard') }}"
                        class="min-h-11 px-3 rounded-button border border-slate-200 bg-slate-50 text-sm font-semibold text-navy inline-flex items-center gap-2 w-full focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                        <x-icon name="user" class="w-4 h-4" />
                        Tampilan Member
                    </a>
                @endif
            </div>
        </div>

        {{-- AREA KONTEN --}}
        <main class="flex-1 px-4 sm:px-6 lg:px-8 py-4 sm:py-6 {{ $isAdminMode ? 'pb-40 sm:pb-24 lg:pb-8' : 'pb-24 lg:pb-8' }}">
            <x-toast class="mb-4" />
            {{ $slot }}
        </main>

        {{-- COPYRIGHT kecil di bawah --}}
        <div class="hidden lg:block text-center text-[11px] text-muted pb-4">
            &copy; {{ date('Y') }} BugarKu &bull; Semua data latihan hanya kamu yang bisa melihat.
        </div>
    </div>

    {{-- BOTTOM TAB BAR MOBILE --}}
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-slate-100 shadow-[0_-4px_16px_rgba(15,23,42,0.06)]"
        aria-label="{{ $isAdminMode ? 'Navigasi admin mobile' : 'Navigasi utama mobile' }}">
        <div class="{{ $isAdminMode ? 'grid grid-cols-3 sm:grid-cols-6' : 'grid grid-cols-5 max-w-lg mx-auto' }}">
            @foreach ($tabs as $tab)
                <a href="{{ $tab['href'] }}"
                    @class([
                        'min-h-16 flex flex-col items-center justify-center gap-1 text-[10px] font-headline font-semibold transition',
                        'text-primary' => $isActive($tab),
                        'text-muted hover:text-navy' => ! $isActive($tab),
                    ])
                    @if ($isActive($tab)) aria-current="page" @endif>
                    <x-icon :name="$tab['icon']" class="w-5.5 h-5.5" />
                    {{ $tab['label'] }}
                </a>
            @endforeach
        </div>
    </nav>
</div>
</body>
</html>
