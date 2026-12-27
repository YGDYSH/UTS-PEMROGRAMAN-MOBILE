<x-auth-layout title="Daftar Akun">
    <div class="mb-7">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary/10 text-primary-dark text-xs font-semibold mb-3">
            <x-icon name="zap" class="w-3.5 h-3.5" />
            Aman &amp; Ramah Pemula
        </span>
        <h1 class="font-headline text-2xl sm:text-3xl font-extrabold text-navy tracking-tight text-balance">Mulai Langkah Sehatmu Hari Ini</h1>
        <p class="mt-2 text-sm text-muted leading-relaxed">Daftar gratis dalam hitungan detik. Tanpa ribet, langsung siap bimbingan gerak.</p>
    </div>

    <x-social-login />

    <form method="POST" action="{{ route('register') }}" class="space-y-4"
        x-data="{ loading: false }" x-on:submit="loading = true">
        @csrf

        <x-input id="name" name="name" type="text" label="Nama Lengkap" placeholder="contoh: Rian Pratama"
            required autofocus autocomplete="name" />

        <x-input id="email" name="email" type="email" label="Email" placeholder="nama@email.com"
            required autocomplete="username" />

        <x-password-input name="password" label="Password" placeholder="Minimal 8 karakter"
            hint="Minimal 8 karakter, kombinasikan huruf & angka."
            :strength="true" required autocomplete="new-password" />

        <x-password-input name="password_confirmation" label="Konfirmasi Password"
            placeholder="Ulangi kata sandi" required autocomplete="new-password" />

        <div class="pt-1">
            <label for="terms" class="flex items-start gap-2.5 min-h-11 cursor-pointer select-none">
                <input id="terms" type="checkbox" name="terms" value="1" required
                    class="mt-0.5 w-4 h-4 rounded border-slate-300 text-primary focus:ring-primary">
                <span class="text-xs sm:text-sm text-muted leading-relaxed">
                    Saya setuju dengan Syarat &amp; Ketentuan serta Kebijakan Privasi BugarKu.
                </span>
            </label>
            @error('terms')
                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div class="pt-2">
            <x-submit-button variant="primary" size="lg" loading-text="Membuat akun..." class="w-full">
                Buat Akun
                <x-icon name="arrow-right" class="w-4 h-4" />
            </x-submit-button>
        </div>
    </form>

    <p class="mt-6 text-center text-sm text-muted">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="inline-flex items-center min-h-11 font-semibold text-primary-dark hover:text-primary underline underline-offset-4 decoration-primary/40 ml-1">Masuk</a>
    </p>
</x-auth-layout>
