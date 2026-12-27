<x-auth-layout title="Verifikasi Kode">
    @php
        $codeError = $errors->first('code');
        $displayEmail = old('email', $email);
    @endphp

    <div class="mb-5">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary/10 text-primary-dark text-xs font-semibold mb-3">
            <x-icon name="shield" class="w-3.5 h-3.5" />
            Verifikasi Kode
        </span>
        <h1 class="font-headline text-2xl sm:text-3xl font-extrabold text-navy tracking-tight text-balance">Cek Emailmu</h1>
        <p class="mt-2 text-sm text-muted leading-relaxed">
            Kami mengirim kode verifikasi 6 digit ke
            <strong class="font-semibold text-navy break-all">{{ $displayEmail }}</strong>.
            Masukkan kode tersebut untuk melanjutkan membuat password baru.
        </p>
    </div>

    <x-auth-steps :current="2" />

    @if ($errors->has('email'))
        <div class="mb-4 rounded-xl border border-danger/30 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-800" role="alert">
            {{ $errors->first('email') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.verify.store') }}" class="space-y-4"
        x-data="{ loading: false }" x-on:submit="loading = true">
        @csrf
        <input type="hidden" name="email" value="{{ $displayEmail }}">

        <div class="w-full">
            <label for="code" class="block mb-1.5 text-sm font-medium text-navy">
                Kode Verifikasi
                <span class="text-danger" aria-hidden="true">*</span>
            </label>
            <input id="code" name="code" type="text" value="{{ old('code') }}"
                placeholder="6 digit angka" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                autocomplete="one-time-code" required autofocus
                @if ($codeError) aria-invalid="true" aria-describedby="code-error" @else aria-describedby="code-hint" @endif
                class="w-full h-14 px-4 text-center text-2xl font-headline font-bold tracking-[0.45em] text-navy rounded-button bg-white border transition-colors duration-150 placeholder:text-base placeholder:font-sans placeholder:font-normal placeholder:tracking-normal placeholder:text-muted/70 focus:outline-none {{ $codeError ? 'border-danger focus:border-danger focus:ring-2 focus:ring-danger/20' : 'border-slate-300 focus:border-primary focus:ring-2 focus:ring-primary/20' }}">
            @if ($codeError)
                <p id="code-error" class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                    <x-icon name="info" class="w-3.5 h-3.5 shrink-0" />
                    {{ $codeError }}
                </p>
            @else
                <p id="code-hint" class="mt-1.5 text-xs text-muted">
                    Kode berlaku 10 menit dan hanya bisa dipakai satu kali.
                </p>
            @endif
        </div>

        <div class="pt-2">
            <x-submit-button variant="primary" size="lg" loading-text="Memverifikasi..." class="w-full">
                Verifikasi Kode
                <x-icon name="arrow-right" class="w-4 h-4" />
            </x-submit-button>
        </div>
    </form>

    <div class="mt-4 rounded-xl border border-slate-100 bg-slate-50 p-4 text-center">
        <p class="text-xs sm:text-sm text-muted leading-relaxed">
            Tidak menerima kode? Periksa folder Spam atau Promosi di emailmu, lalu kirim ulang.
        </p>
        <form method="POST" action="{{ route('password.email') }}" class="mt-2"
            x-data="{ loading: false }" x-on:submit="loading = true">
            @csrf
            <input type="hidden" name="email" value="{{ $displayEmail }}">
            <x-submit-button variant="outline" size="sm" loading-text="Mengirim ulang...">
                <x-icon name="rotate-ccw" class="w-4 h-4" />
                Kirim Ulang Kode
            </x-submit-button>
        </form>
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-center text-sm text-muted">
        <a href="{{ route('password.request', ['email' => $displayEmail]) }}"
            class="inline-flex items-center min-h-11 font-medium text-primary-dark hover:text-primary underline underline-offset-4 decoration-primary/40">
            Ubah email
        </a>
        <a href="{{ route('login') }}"
            class="inline-flex items-center min-h-11 font-medium text-primary-dark hover:text-primary underline underline-offset-4 decoration-primary/40">
            Kembali ke halaman masuk
        </a>
    </div>
</x-auth-layout>
