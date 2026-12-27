<x-auth-layout title="Lupa Password">
    <div class="mb-7">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary/10 text-primary-dark text-xs font-semibold mb-3">
            <x-icon name="mail" class="w-3.5 h-3.5" />
            Pemulihan Akun
        </span>
        <h1 class="font-headline text-2xl sm:text-3xl font-extrabold text-navy tracking-tight">Lupa Password?</h1>
        <p class="mt-2 text-sm text-muted leading-relaxed">
            Tidak masalah. Masukkan email yang terdaftar, kami akan mengirimkan tautan untuk membuat password baru.
        </p>
    </div>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4"
        x-data="{ loading: false }" x-on:submit="loading = true">
        @csrf

        <x-input id="email" name="email" type="email" label="Email" placeholder="nama@email.com"
            :value="is_string(request('email')) ? request('email') : ''" required autofocus autocomplete="username" />

        <div class="pt-2">
            <x-submit-button variant="primary" size="lg" loading-text="Mengirim tautan..." class="w-full">
                Kirim Tautan Reset Password
            </x-submit-button>
        </div>
    </form>

    <p class="mt-6 text-center text-sm text-muted">
        Ingat passwordmu?
        <a href="{{ route('login') }}" class="inline-flex items-center min-h-11 font-semibold text-primary-dark hover:text-primary underline underline-offset-4 decoration-primary/40 ml-1">Kembali ke halaman masuk</a>
    </p>
</x-auth-layout>
