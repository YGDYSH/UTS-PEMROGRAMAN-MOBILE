<?php

namespace App\Http\Controllers;

use App\Models\BodyLog;
use App\Models\WorkoutLog;
use App\Services\ProgressService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgressController extends Controller
{
    /**
     * Display the comprehensive progress, evaluation, and charts page.
     */
    public function index(Request $request, ProgressService $progressService): View
    {
        $user = $request->user();
        $profile = $user->profile;

        $progress = $progressService->getUserProgress($user);
        $bodyLogs = BodyLog::where('user_id', $user->id)->orderBy('log_date', 'desc')->paginate(10, ['*'], 'body_page');
        $workoutLogs = WorkoutLog::where('user_id', $user->id)->with('workoutPlan')->latest('created_at')->paginate(10, ['*'], 'workout_page');

        $viewName = view()->exists('progress') ? 'progress' : 'dashboard';
        return view($viewName, compact('user', 'profile', 'progress', 'bodyLogs', 'workoutLogs'));
    }
}
