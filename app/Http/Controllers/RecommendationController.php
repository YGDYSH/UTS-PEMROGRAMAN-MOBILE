<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Exercise;
use App\Models\JointCondition;
use App\Models\WorkoutPlan;
use App\Services\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecommendationController extends Controller
{
    /**
     * Display the intelligent recommendation catalog filtered by user equipment and joint safety.
     */
    public function index(Request $request, RecommendationService $recommendationService): View
    {
        $user = $request->user();
        $profile = $user->profile;

        $rawTools = $request->input('tools', $profile?->equipped_tools ?? ['Tanpa Alat']);
        $rawConditions = $request->input('conditions', $profile?->joint_conditions ?? []);

        // Hidden marker input dapat mengirim string kosong (lalu menjadi null) saat
        // tidak ada checkbox yang dipilih; abaikan nilai kosong agar filter aman.
        $cleanList = static function ($values): array {
            return collect((array) $values)
                ->filter(fn ($value) => is_string($value) && trim($value) !== '')
                ->map(fn ($value) => trim($value))
                ->unique()
                ->values()
                ->all();
        };

        $userTools = $cleanList($rawTools);
        $userConditions = $cleanList($rawConditions);

        // Filter query untuk latihan aktif
        $query = Exercise::active();

        if ($request->filled('muscle')) {
            $query->where('primary_muscle', 'like', '%' . $request->muscle . '%');
        }

        if ($request->filled('level')) {
            $query->where('difficulty', $request->level);
        }

        $exercises = $query->get();

        if ($exercises->isEmpty()) {
            $exercises = $recommendationService->getDefaultExerciseCollection();
        }

        if ($request->filled('duration')) {
            $maxMinutes = (int) $request->duration;
            $exercises = $exercises->filter(function ($exercise) use ($maxMinutes) {
                $sets = (int) ($exercise->sets_default ?? 3);
                $durationSeconds = (int) ($exercise->duration_seconds ?? 45);
                $estimatedMinutes = (int) ceil(($sets * ($durationSeconds + 45)) / 60);
                return $estimatedMinutes <= $maxMinutes;
            })->values();
        }

        $filtered = $recommendationService->filterSafeExercises($exercises, (array) $userTools, (array) $userConditions);

        $equipmentList = [];
        $conditionsList = [];
        try {
            $equipmentList = Equipment::all();
            $conditionsList = JointCondition::all();
        } catch (\Throwable $e) {}

        $userPlans = WorkoutPlan::where('user_id', $user->id)->get();
        $favoriteIds = $user->favoriteExercises()->pluck('exercises.id')->map(fn ($id) => (int) $id)->all();

        $viewName = view()->exists('recommendations') ? 'recommendations' : 'dashboard';
        return view($viewName, [
            'safeExercises' => $filtered['safe'],
            'excludedExercises' => $filtered['excluded'],
            'userTools' => (array) $userTools,
            'userConditions' => (array) $userConditions,
            'equipmentList' => $equipmentList,
            'conditionsList' => $conditionsList,
            'userPlans' => $userPlans,
            'favoriteIds' => $favoriteIds,
        ]);
    }
}
