@props([
    'exercise',
    'favorited' => false,
    'note' => null,
    'noteTone' => 'amber',
    'headingTag' => 'h2',
])

@php
    $exerciseName = $exercise->name ?? 'Latihan';
    $level = (string) ($exercise->difficulty ?? 'beginner');
    $levelLabels = [
        'beginner' => 'Pemula',
        'intermediate' => 'Menengah',
        'advanced' => 'Lanjut',
    ];
    $levelTones = [
        'beginner' => 'bg-emerald-100 text-emerald-800',
        'intermediate' => 'bg-amber-100 text-amber-800',
        'advanced' => 'bg-rose-100 text-rose-800',
    ];
    $isActive = (bool) ($exercise->is_active ?? true);
    $muscle = $exercise->primary_muscle ?? 'Full Body';
    $detailUrl = route('exercises.show', $exercise);
    $tag = in_array($headingTag, ['h2', 'h3', 'h4'], true) ? $headingTag : 'h2';
    $noteToneClass = $noteTone === 'red' ? 'text-rose-700' : 'text-amber-800';
@endphp

<article class="group relative flex flex-col overflow-hidden rounded-card border border-slate-100 bg-white shadow-card transition hover:border-primary/40">
    <a href="{{ $detailUrl }}"
        class="absolute inset-0 z-10 rounded-card focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 focus-visible:ring-inset"
        aria-label="Lihat detail gerakan {{ $exerciseName }}"></a>

    <div class="flex flex-1 gap-3 p-3 sm:block sm:p-5">
        <div class="relative h-24 w-24 shrink-0 sm:h-auto sm:w-full">
            <x-exercise-cover :exercise="$exercise" ratio="aspect-square sm:aspect-video"
                rounded="rounded-xl sm:rounded-2xl" icon-size="w-7 h-7 sm:w-10 sm:h-10"
                class="h-full" />
        </div>

        <div class="min-w-0 flex-1 sm:mt-3.5 sm:flex sm:flex-col sm:items-center sm:text-center">
            <div class="flex flex-wrap items-center gap-1.5 pr-12 sm:justify-center sm:pr-0">
                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-sm font-semibold {{ $levelTones[$level] ?? 'bg-slate-100 text-slate-700' }}">
                    {{ $levelLabels[$level] ?? ucfirst($level) }}
                </span>
                @if (! $isActive)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-1 text-sm font-semibold text-amber-800">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        Nonaktif
                    </span>
                @endif
            </div>

            <{{ $tag }} class="mt-2 pr-12 font-headline text-base font-bold leading-snug text-navy sm:pr-0 sm:text-lg">
                {{ $exerciseName }}
            </{{ $tag }}>
            <p class="mt-1 text-sm text-muted">{{ $muscle }}</p>
            @if ($note)
                <p class="mt-1.5 pr-12 text-sm font-medium {{ $noteToneClass }} sm:pr-0">{{ $note }}</p>
            @endif
        </div>
    </div>

    <x-favorite-button :exercise="$exercise" :favorited="$favorited"
        class="absolute right-2.5 top-2.5 z-20 sm:right-3 sm:top-3" />

    <div class="relative z-20 px-3 pb-3 sm:px-5 sm:pb-5">
        {{ $action }}
    </div>
</article>
