@php
    extract(require resource_path('views/programs/_meta.php'));
    $templates = $programTemplates ?? [];
    $base = $templateBaseUrl ?? route('programs.create');
    $selectedSlug = $templateSelectedSlug ?? null;
    $buildUrl = fn ($slug) => $base . (str_contains($base, '?') ? '&' : '?') . 'template=' . urlencode($slug);
@endphp

@if (! empty($templates))
    <details id="template-program" class="group bg-white rounded-card border border-slate-100 shadow-card overflow-hidden">
        <summary class="min-h-14 px-4 sm:px-5 py-3 flex items-center justify-between gap-3 cursor-pointer list-none hover:bg-slate-50 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/50">
            <span class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-accent/10 text-accent flex items-center justify-center shrink-0">
                    <x-icon name="list" class="w-4.5 h-4.5" />
                </span>
                <span class="min-w-0">
                    <span class="block font-headline font-bold text-navy text-sm sm:text-base">
                        {{ $selectedSlug ? 'Ganti Template Program' : 'Mulai dari Template Siap Pakai' }}
                    </span>
                    <span class="block text-[11px] sm:text-xs text-muted leading-snug">
                        {{ count($templates) }} template singkat — pilih, lalu sesuaikan sebelum disimpan.
                    </span>
                </span>
            </span>
            <x-icon name="chevron-down" class="w-4 h-4 text-muted shrink-0 transition-transform group-open:rotate-180" />
        </summary>

        <div class="px-4 sm:px-5 pb-4 sm:pb-5 pt-1 border-t border-slate-100">
            <div class="mt-3 grid grid-cols-1 md:grid-cols-3 gap-3.5">
                @foreach ($templates as $template)
                    @php
                        $goal = $goalMeta[$template['goal_type']] ?? ['label' => ucfirst($template['goal_type']), 'tone' => 'gray', 'icon' => 'target'];
                        $days = $template['days'] ?? [];
                    @endphp
                    <article class="rounded-2xl border {{ $selectedSlug === $template['slug'] ? 'border-primary bg-primary/5' : 'border-slate-200 bg-slate-50/60' }} p-4 flex flex-col">
                        <div class="flex items-center gap-2">
                            <span class="w-9 h-9 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-primary-dark shrink-0">
                                <x-icon :name="$template['icon'] ?? 'dumbbell'" class="w-4.5 h-4.5" />
                            </span>
                            <div class="min-w-0">
                                <h3 class="font-headline font-bold text-navy text-sm leading-snug">{{ $template['name'] }}</h3>
                                <p class="text-[11px] text-muted">{{ $template['level'] ?? 'Pemula' }} &middot; {{ count($template['items'] ?? []) }} gerakan</p>
                            </div>
                        </div>

                        <p class="mt-2.5 text-xs text-slate-600 leading-relaxed flex-1">{{ $template['description'] }}</p>

                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                            <x-badge :tone="$goal['tone']">
                                <x-icon :name="$goal['icon']" class="w-3 h-3" />
                                {{ $goal['label'] }}
                            </x-badge>
                            @foreach ($days as $day)
                                <span class="inline-flex items-center justify-center min-w-7 min-h-7 px-1.5 rounded-lg bg-white border border-slate-200 text-[10px] font-bold text-slate-600">
                                    {{ $dayLabels[$day] ?? $day }}
                                </span>
                            @endforeach
                        </div>

                        <a href="{{ $buildUrl($template['slug']) }}"
                            class="mt-3.5 inline-flex items-center justify-center gap-1.5 min-h-11 px-4 rounded-button text-xs font-headline font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 {{ $selectedSlug === $template['slug'] ? 'bg-primary-dark text-white' : 'border border-primary/30 bg-white text-primary-dark hover:bg-primary/10' }}">
                            <x-icon :name="$selectedSlug === $template['slug'] ? 'check' : 'plus'" class="w-4 h-4" />
                            {{ $selectedSlug === $template['slug'] ? 'Template Dipilih' : 'Pakai Template' }}
                        </a>
                    </article>
                @endforeach
            </div>
            <p class="mt-3 text-[11px] text-muted leading-relaxed">
                Template hanya mengisi formulir otomatis. Kamu tetap bisa mengganti nama, jadwal, dan gerakan sebelum menyimpan.
            </p>
        </div>
    </details>
@endif
