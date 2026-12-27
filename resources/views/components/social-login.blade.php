@props(['showDivider' => true])

@php
// Provider yang ditampilkan. Tambahkan 'github' di sini setelah controller,
// config services.github, dan route-nya diaktifkan.
$providers = [
    'google' => [
        'label' => 'Google',
        'enabled' => true,
    ],
];

$enabledProviders = array_filter($providers, fn ($provider) => $provider['enabled']);
$providerText = implode(' atau ', array_map(fn ($provider) => $provider['label'], $enabledProviders));
@endphp

@if (count($enabledProviders) > 0)
    <div {{ $attributes->merge(['class' => '']) }} x-data="{ loading: null }">
        <div class="space-y-3">
            @foreach ($enabledProviders as $key => $provider)
                <a href="{{ route('social.redirect', ['provider' => $key]) }}"
                    x-on:click="if (loading) { $event.preventDefault(); return; } loading = '{{ $key }}'"
                    x-bind:aria-busy="loading === '{{ $key }}' ? 'true' : 'false'"
                    x-bind:aria-disabled="loading && loading !== '{{ $key }}' ? 'true' : 'false'"
                    x-bind:class="loading && loading !== '{{ $key }}' ? 'pointer-events-none opacity-60' : ''"
                    class="relative inline-flex min-h-12 w-full items-center justify-center gap-3 rounded-button border border-slate-300 bg-white px-12 py-3 text-sm font-headline font-semibold text-navy shadow-sm transition-all duration-150 hover:border-slate-400 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 focus-visible:ring-offset-2 active:scale-[0.99]">
                    <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center" aria-hidden="true">
                        @if ($key === 'google')
                            <svg class="h-5 w-5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" focusable="false">
                                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.47a5.53 5.53 0 0 1-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z" />
                                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.15-4.07 1.15-3.13 0-5.78-2.11-6.73-4.96H1.29v3.09C3.26 21.3 7.31 24 12 24z" />
                                <path fill="#FBBC05" d="M5.27 14.28A7.19 7.19 0 0 1 4.9 12c0-.79.14-1.56.37-2.28V6.63H1.29A11.95 11.95 0 0 0 0 12c0 1.93.46 3.76 1.29 5.37l3.98-3.09z" />
                                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.63l3.98 3.09C6.22 6.86 8.87 4.75 12 4.75z" />
                            </svg>
                        @else
                            <x-icon name="user" class="h-5 w-5" />
                        @endif
                    </span>

                    <span class="inline-flex items-center justify-center gap-2" x-show="loading !== '{{ $key }}'">
                        Lanjutkan dengan {{ $provider['label'] }}
                    </span>
                    <span class="inline-flex items-center justify-center gap-2" x-show="loading === '{{ $key }}'" x-cloak>
                        <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                            <path d="M21 12a9 9 0 1 1-9-9" />
                        </svg>
                        Menghubungkan...
                    </span>
                </a>
            @endforeach

            <p class="text-center text-xs leading-relaxed text-muted">
                Dengan melanjutkan login menggunakan {{ $providerText }}, kamu menyetujui
                <span class="font-medium text-slate-600">Syarat &amp; Ketentuan</span> serta
                <span class="font-medium text-slate-600">Kebijakan Privasi</span> BugarKu.
            </p>
        </div>

        @if ($showDivider)
            <div class="relative my-5" role="separator" aria-label="atau lanjutkan dengan email">
                <div class="absolute inset-0 flex items-center" aria-hidden="true">
                    <span class="w-full border-t border-slate-200"></span>
                </div>
                <div class="relative flex justify-center">
                    <span class="bg-white px-3 text-xs font-medium text-muted">atau lanjutkan dengan email</span>
                </div>
            </div>
        @endif
    </div>
@endif
