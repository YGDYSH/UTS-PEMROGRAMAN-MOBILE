<x-auth-layout title="Masuk">
    <div class="mb-6">
        <h1 class="font-headline text-2xl sm:text-3xl font-bold text-navy tracking-tight">Masuk ke BugarKu</h1>
        <p class="mt-2 text-sm text-slate-600 leading-relaxed">Masuk untuk melanjutkan latihan dan melihat progresmu.</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-xl bg-primary/10 border border-primary/20 px-4 py-3 text-sm text-primary-dark">
            {{ session('status') }}
        </div>
    @endif

    <x-social-login />

    <form method="POST" action="{{ route('login') }}" class="space-y-4"
        x-data="{ loading: false }" x-on:submit="loading = true">
        @csrf

        <x-input id="email" name="email" type="email" label="Email" placeholder="nama@email.com"
            required autofocus autocomplete="username" />

        <x-password-input name="password" label="Password" placeholder="Masukkan kata sandi"
            required autocomplete="current-password" />

        <div class="flex items-center justify-between gap-3 pt-1">
            <label for="remember_me" class="inline-flex items-center gap-2 min-h-11 cursor-pointer select-none">
                <input id="remember_me" type="checkbox" name="remember" value="1"
                    class="w-4 h-4 rounded border-slate-300 text-primary focus:ring-primary"
                    @checked(old('remember'))>
                <span class="text-sm text-slate-600">Ingat saya</span>
            </label>

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="inline-flex items-center min-h-11 text-sm font-medium text-primary-dark hover:text-primary transition-colors">
                    Lupa password?
                </a>
            @endif
        </div>

        <div class="pt-2">
            <x-submit-button variant="primary" size="lg" loading-text="Memeriksa..." class="w-full">
                Masuk
                <x-icon name="arrow-right" class="w-4 h-4" />
            </x-submit-button>
        </div>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        Belum punya akun?
        <a href="{{ route('register') }}" class="inline-flex items-center min-h-11 font-semibold text-primary-dark hover:text-primary underline underline-offset-4 decoration-primary/40 ml-1">Daftar Gratis</a>
    </p>
</x-auth-layout>
