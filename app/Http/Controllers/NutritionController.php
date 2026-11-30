<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\JointCondition;
use App\Services\NutritionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NutritionController extends Controller
{
    /**
     * Display the nutrition guide with calorie targets, macros, and meal ideas.
     */
    public function index(Request $request, NutritionService $nutritionService): View
    {
        $user = $request->user();
        $profile = $user->profile;

        $nutritionPlan = $nutritionService->calculatePlan($profile);

        $viewName = view()->exists('nutrition') ? 'nutrition' : 'dashboard';
        return view($viewName, compact('user', 'profile', 'nutritionPlan'));
    }
}
