<?php

namespace App\Http\Controllers;

use App\Models\IntakeLog;
use App\Services\NutritionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NutritionController extends Controller
{
    /**
     * Display the nutrition guide with calorie targets, macros, meal ideas, and today's intake log.
     */
    public function index(Request $request, NutritionService $nutritionService): View
    {
        $user = $request->user();
        $profile = $user->profile;

        $nutritionPlan = $nutritionService->calculatePlan($profile);

        $todayIntakeLogs = IntakeLog::where('user_id', $user->id)
            ->whereDate('log_date', today())
            ->orderBy('id')
            ->get();

        $intakeTotals = [
            'food_calories' => (int) $todayIntakeLogs->where('type', 'food')->sum('calories'),
            'water_ml' => (int) $todayIntakeLogs->where('type', 'water')->sum('amount_ml'),
            'food_count' => $todayIntakeLogs->where('type', 'food')->count(),
            'water_count' => $todayIntakeLogs->where('type', 'water')->count(),
        ];

        $waterTargetLiters = (float) ($nutritionPlan['strategy']['water_target_liters'] ?? 2.5);
        $waterTargetMl = (int) round($waterTargetLiters * 1000);

        $viewName = view()->exists('nutrition') ? 'nutrition' : 'dashboard';
        return view($viewName, compact(
            'user',
            'profile',
            'nutritionPlan',
            'todayIntakeLogs',
            'intakeTotals',
            'waterTargetMl'
        ));
    }
}
