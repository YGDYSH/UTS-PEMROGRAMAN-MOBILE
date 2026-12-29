@php
    $links = [
        [
            'title' => 'Rekomendasi Latihan',
            'description' => 'Gerakan aman yang disesuaikan dengan alat dan kondisi tubuhmu.',
            'href' => route('recommendations'),
            'icon' => 'target',
            'tone' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
            'cta' => 'Lihat rekomendasi',
            'featured' => true,
        ],
        [
            'title' => 'Semua Gerakan',
            'description' => 'Jelajahi katalog gerakan lengkap dengan gambar dan cara melakukannya.',
            'href' => route('exercises.index'),
            'icon' => 'dumbbell',
            'tone' => 'bg-sky-50 text-sky-700 border-sky-100',
            'cta' => 'Buka katalog',
        ],
        [
            'title' => 'Panduan Nutrisi',
            'description' => 'Lihat target kalori, saran menu, dan catat makanan-minuman harianmu.',
            'href' => route('nutrition'),
            'icon' => 'utensils',
            'tone' => 'bg-amber-50 text-amber-700 border-amber-100',
            'cta' => 'Buka panduan',
        ],
        [
            'title' => 'Riwayat Latihan',
            'description' => 'Cek sesi latihan yang sudah selesai beserta catatanmu.',
            'href' => route('workout-logs.index'),
            'icon' => 'activity',
            'tone' => 'bg-violet-50 text-violet-700 border-violet-100',
            'cta' => 'Lihat riwayat',
        ],
    ];
@endphp

<x-app-layout title="Jelajahi">
    <div class="space-y-5">
        <x-page-header title="Jelajahi"
            subtitle="Semua fitur pendukung ada di satu tempat. Pilih yang ingin kamu buka." />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach ($links as $link)
                <a href="{{ $link['href'] }}"
                    @class([
                        'group relative overflow-hidden rounded-card border bg-white p-5 shadow-card transition-all duration-200 hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 focus-visible:ring-offset-2',
                        'border-primary/25 sm:col-span-2' => ! empty($link['featured']),
                        'border-slate-100' => empty($link['featured']),
                    ])
                    data-explore-card>
                    <div class="flex items-start gap-4">
                        <span class="w-12 h-12 rounded-2xl border flex items-center justify-center shrink-0 {{ $link['tone'] }}">
                            <x-icon :name="$link['icon']" class="w-6 h-6" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-headline font-bold text-navy text-base sm:text-lg leading-snug">{{ $link['title'] }}</h2>
                                @if (! empty($link['featured']))
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-primary/10 text-primary-dark text-[10px] font-bold uppercase tracking-wide">Disarankan</span>
                                @endif
                            </div>
                            <p class="mt-1 text-sm text-muted leading-relaxed">{{ $link['description'] }}</p>
                            <span class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-primary-dark group-hover:underline">
                                {{ $link['cta'] }}
                                <x-icon name="arrow-right" class="w-4 h-4 transition-transform duration-200 group-hover:translate-x-0.5" />
                            </span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="flex items-start gap-2.5 rounded-2xl border border-slate-200 bg-white/70 px-4 py-3 text-xs text-muted leading-relaxed">
            <x-icon name="info" class="w-4 h-4 mt-0.5 shrink-0 text-primary-dark" />
            <p>Butuh mengatur profil atau melihat akun? Ketuk ikon akun di kanan atas halaman.</p>
        </div>
    </div>
</x-app-layout>
