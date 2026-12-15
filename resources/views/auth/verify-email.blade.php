<x-auth-layout title="Verifikasi Email">
    <div class="mb-7">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary/10 text-primary-dark text-xs font-semibold mb-3">
            <x-icon name="mail" class="w-3.5 h-3.5" />
            Satu Langkah Lagi
        </span>
        <h1 class="font-headline text-2xl sm:text-3xl font-extrabold text-navy tracking-tight">Verifikasi Emailmu</h1>
        <p class="mt-2 text-sm text-muted leading-relaxed">
            Terima kasih sudah mendaftar! Sebelum memulai, verifikasi alamat emailmu melalui tautan yang sudah kami kirimkan.
            Jika belum menerima email, kami siap mengirim ulang.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 rounded-xl bg-primary/10 border border-primary/20 px-4 py-3 text-sm text-primary-dark">
            Tautan verifikasi baru telah dikirim ke alamat email yang kamu daftarkan.
        </div>
    @endif

    <div class="space-y-3">
        <form method="POST" action="{{ route('verification.send') }}" x-data="{ loading: false }" x-on:submit="loading = true">
            @csrf
            <x-submit-button variant="primary" size="lg" loading-text="Mengirim ulang..." class="w-full">
                Kirim Ulang Email Verifikasi
            </x-submit-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button variant="ghost" type="submit" class="w-full">Keluar</x-button>
        </form>
    </div>
</x-auth-layout>
