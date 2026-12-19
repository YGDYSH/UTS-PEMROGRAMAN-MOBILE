@php
    $deleteError = $deleteError ?? session('error');
    $deleteErrorExercise = $deleteErrorExercise ?? null;
    $deleteErrorExerciseName = $deleteErrorExercise->name ?? null;
    $deleteErrorExerciseActive = $deleteErrorExercise ? (bool) ($deleteErrorExercise->is_active ?? true) : false;
@endphp

@if (! empty($deleteError))
    <div class="rounded-card border border-danger/30 bg-rose-50 p-4 sm:p-5" role="alert" data-delete-error>
        <div class="flex flex-col sm:flex-row sm:items-start gap-3">
            <span class="w-10 h-10 rounded-xl bg-danger/10 text-danger flex items-center justify-center shrink-0">
                <x-icon name="info" class="w-5 h-5" />
            </span>
            <div class="flex-1 min-w-0">
                <p class="font-headline font-bold text-navy text-sm sm:text-base">Gerakan tidak dapat dihapus</p>
                <p class="mt-1 text-xs sm:text-sm text-rose-800 leading-relaxed">{{ $deleteError }}</p>
                <p class="mt-1.5 text-xs text-rose-700/90 leading-relaxed">
                    Sebagai alternatif, <strong>nonaktifkan gerakan</strong> agar tidak muncul di rekomendasi dan form program baru tanpa merusak program latihan yang sudah ada.
                </p>
            </div>
            @if ($deleteErrorExercise && $deleteErrorExerciseActive)
                <form method="POST" action="{{ route('admin.exercises.toggle', $deleteErrorExercise) }}"
                    x-data="{ loading: false }" x-on:submit="loading = true"
                    class="shrink-0 w-full sm:w-auto">
                    @csrf
                    @method('PATCH')
                    <x-submit-button variant="danger" size="md" loading-text="Menonaktifkan..."
                        class="w-full sm:w-auto"
                        :aria-label="'Nonaktifkan gerakan ' . ($deleteErrorExerciseName ?? '')">
                        <x-icon name="eye-off" class="w-4 h-4" />
                        Nonaktifkan{{ $deleteErrorExerciseName ? ' ' . \Illuminate\Support\Str::limit($deleteErrorExerciseName, 22) : '' }}
                    </x-submit-button>
                </form>
            @elseif ($deleteErrorExercise && ! $deleteErrorExerciseActive)
                <span class="shrink-0 inline-flex items-center gap-1.5 px-3 py-2 rounded-button bg-white border border-slate-200 text-xs font-semibold text-muted">
                    <x-icon name="eye-off" class="w-4 h-4" />
                    Sudah nonaktif
                </span>
            @endif
        </div>
    </div>
@endif
