<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Services\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class ExerciseController extends Controller
{
    /**
     * Katalog seluruh gerakan latihan yang bisa dijelajahi pengguna.
     */
    public function index(Request $request, RecommendationService $recommendationService): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $level = trim((string) $request->query('level', ''));
        $muscle = trim((string) $request->query('muscle', ''));
        $favorite = (string) $request->query('favorite', '') === '1';
        $suitable = (string) $request->query('suitable', '') === '1';

        $profile = $user?->profile;
        $userTools = collect($profile?->equipped_tools ?? [])
            ->filter(fn ($tool) => is_string($tool) && trim($tool) !== '')
            ->map(fn ($tool) => trim($tool))
            ->unique()
            ->values()
            ->all();

        if ($userTools === []) {
            $userTools = ['Tanpa Alat (Bodyweight)'];
        }

        $favoriteIds = $user
            ? $user->favoriteExercises()->pluck('exercises.id')->map(fn ($id) => (int) $id)->all()
            : [];
        $favoriteCount = count($favoriteIds);

        $query = Exercise::query();

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('name', 'like', $like)
                    ->orWhere('primary_muscle', 'like', $like)
                    ->orWhere('category', 'like', $like)
                    ->orWhere('description', 'like', $like);
            });
        }

        if (in_array($level, ['beginner', 'intermediate', 'advanced'], true)) {
            $query->where('difficulty', $level);
        }

        if ($muscle !== '') {
            $query->where('primary_muscle', $muscle);
        }

        if ($favorite && $user) {
            $query->whereHas('favoritedBy', fn ($sub) => $sub->where('users.id', $user->getKey()));
        }

        $query->orderByDesc('is_active')->orderBy('name');

        if ($suitable) {
            // Penyaringan alat memakai logika yang sama dengan rekomendasi agar nama alat beralias tetap cocok.
            $filtered = $recommendationService->filterByTools($query->get(), $userTools);
            $perPage = 9;
            $currentPage = max(1, (int) LengthAwarePaginator::resolveCurrentPage());

            $exercises = new LengthAwarePaginator(
                $filtered->forPage($currentPage, $perPage)->values(),
                $filtered->count(),
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $exercises = $query->paginate(9)->withQueryString();
        }

        $muscleOptions = Exercise::query()
            ->whereNotNull('primary_muscle')
            ->where('primary_muscle', '!=', '')
            ->distinct()
            ->orderBy('primary_muscle')
            ->pluck('primary_muscle');

        return view('exercises.index', [
            'exercises' => $exercises,
            'search' => $search,
            'level' => $level,
            'muscle' => $muscle,
            'muscleOptions' => $muscleOptions,
            'favorite' => $favorite,
            'suitable' => $suitable,
            'favoriteIds' => $favoriteIds,
            'favoriteCount' => $favoriteCount,
            'userTools' => $userTools,
        ]);
    }

    /**
     * Detail lengkap satu gerakan untuk semua pengguna aktif.
     */
    public function show(Exercise $exercise): View
    {
        $user = auth()->user();
        $isFavorited = $user
            ? $user->favoriteExercises()->where('exercises.id', $exercise->getKey())->exists()
            : false;

        return view('exercises.show', [
            'exercise' => $exercise,
            'isFavorited' => $isFavorited,
        ]);
    }
}
