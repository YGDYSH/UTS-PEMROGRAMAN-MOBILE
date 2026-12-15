<x-auth-layout title="Konfirmasi Password">
    <div class="mb-7">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary/10 text-primary-dark text-xs font-semibold mb-3">
            <x-icon name="shield" class="w-3.5 h-3.5" />
            Area Aman
        </span>
        <h1 class="font-headline text-2xl sm:text-3xl font-extrabold text-navy tracking-tight">Konfirmasi Password</h1>
        <p class="mt-2 text-sm text-muted leading-relaxed">
            Ini adalah area aman aplikasi. Konfirmasi passwordmu sebelum melanjutkan.
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4"
        x-data="{ loading: false }" x-on:submit="loading = true">
        @csrf

        <x-password-input name="password" label="Password" placeholder="Masukkan passwordmu"
            required autocomplete="current-password" />

        <div class="pt-2">
            <x-submit-button variant="primary" size="lg" loading-text="Memeriksa..." class="w-full">
                Konfirmasi
            </x-submit-button>
        </div>
    </form>
</x-auth-layout>
