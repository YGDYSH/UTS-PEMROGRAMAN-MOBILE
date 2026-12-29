<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExerciseController extends Controller
{
    /**
     * Katalog seluruh gerakan latihan yang bisa dijelajahi pengguna.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $level = trim((string) $request->query('level', ''));
        $muscle = trim((string) $request->query('muscle', ''));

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

        $exercises = $query
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(9)
            ->withQueryString();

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
        ]);
    }

    /**
     * Detail lengkap satu gerakan untuk semua pengguna aktif.
     */
    public function show(Exercise $exercise): View
    {
        return view('exercises.show', [
            'exercise' => $exercise,
        ]);
    }
}
