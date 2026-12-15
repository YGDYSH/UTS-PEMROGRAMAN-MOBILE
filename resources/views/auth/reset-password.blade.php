<x-auth-layout title="Reset Password">
    <div class="mb-7">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary/10 text-primary-dark text-xs font-semibold mb-3">
            <x-icon name="lock" class="w-3.5 h-3.5" />
            Keamanan Akun
        </span>
        <h1 class="font-headline text-2xl sm:text-3xl font-extrabold text-navy tracking-tight">Buat Password Baru</h1>
        <p class="mt-2 text-sm text-muted leading-relaxed">Pilih kata sandi baru yang kuat dan mudah kamu ingat.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4"
        x-data="{ loading: false }" x-on:submit="loading = true">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-input id="email" name="email" type="email" label="Email" placeholder="nama@email.com"
            :value="old('email', $request->email)" required autofocus autocomplete="username" />

        <x-password-input name="password" label="Password Baru" placeholder="Minimal 8 karakter"
            hint="Minimal 8 karakter, kombinasikan huruf & angka."
            required autocomplete="new-password" />

        <x-password-input name="password_confirmation" label="Konfirmasi Password Baru"
            placeholder="Ulangi password baru" required autocomplete="new-password" />

        <div class="pt-2">
            <x-submit-button variant="primary" size="lg" loading-text="Menyimpan..." class="w-full">
                Simpan Password Baru
            </x-submit-button>
        </div>
    </form>
</x-auth-layout>
