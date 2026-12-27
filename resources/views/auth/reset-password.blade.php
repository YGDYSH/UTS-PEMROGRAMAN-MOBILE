<x-auth-layout title="Reset Password">
    <div class="mb-5">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary/10 text-primary-dark text-xs font-semibold mb-3">
            <x-icon name="lock" class="w-3.5 h-3.5" />
            Keamanan Akun
        </span>
        <h1 class="font-headline text-2xl sm:text-3xl font-extrabold text-navy tracking-tight text-balance">Buat Password Baru</h1>
        <p class="mt-2 text-sm text-muted leading-relaxed">
            Pilih kata sandi baru yang kuat dan mudah kamu ingat. Setelah disimpan, kamu bisa masuk dengan email dan kata sandi tersebut.
        </p>
    </div>

    <x-auth-steps :current="3" />

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4"
        x-data="{ loading: false }" x-on:submit="loading = true">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="rounded-xl border border-slate-100 bg-slate-50 px-4 py-3">
            <p class="text-xs text-muted">Email akun</p>
            <p class="mt-0.5 text-sm font-semibold text-navy break-all">{{ old('email', $request->email) }}</p>
        </div>
        <input type="hidden" name="email" value="{{ old('email', $request->email) }}">

        @if ($errors->has('email'))
            <div class="rounded-xl border border-danger/30 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-800" role="alert">
                {{ $errors->first('email') }}
            </div>
        @endif

        <x-password-input name="password" label="Password Baru" placeholder="Minimal 8 karakter"
            hint="Minimal 8 karakter, kombinasikan huruf & angka."
            :strength="true" required autofocus autocomplete="new-password" />

        <x-password-input name="password_confirmation" label="Konfirmasi Password Baru"
            placeholder="Ulangi password baru" required autocomplete="new-password" />

        <div class="pt-2">
            <x-submit-button variant="primary" size="lg" loading-text="Menyimpan..." class="w-full">
                Simpan Password Baru
            </x-submit-button>
        </div>
    </form>

    <p class="mt-6 text-center text-sm text-muted">
        Ingat passwordmu?
        <a href="{{ route('login') }}" class="inline-flex items-center min-h-11 font-semibold text-primary-dark hover:text-primary underline underline-offset-4 decoration-primary/40 ml-1">Kembali ke halaman masuk</a>
    </p>
</x-auth-layout>
