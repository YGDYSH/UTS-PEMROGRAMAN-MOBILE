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

        $userTools = $request->input('tools', $profile?->equipped_tools ?? ['Tanpa Alat']);
        $userConditions = $request->input('conditions', $profile?->joint_conditions ?? []);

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

        $viewName = view()->exists('recommendations') ? 'recommendations' : 'dashboard';
        return view($viewName, [
            'safeExercises' => $filtered['safe'],
            'excludedExercises' => $filtered['excluded'],
            'userTools' => (array) $userTools,
            'userConditions' => (array) $userConditions,
            'equipmentList' => $equipmentList,
            'conditionsList' => $conditionsList,
            'userPlans' => $userPlans,
        ]);
    }
}
