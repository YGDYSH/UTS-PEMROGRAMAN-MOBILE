<?php

namespace App\Http\Controllers;

use App\Models\WorkoutPlan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkoutSessionController extends Controller
{
    /**
     * Start and run an interactive distraction-free workout runner session.
     */
    public function session(Request $request, WorkoutPlan $plan): View
    {
        $user = $request->user();

        if ($plan->user_id !== $user->id && !$user->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $plan->load(['items.exercise']);

        $viewName = view()->exists('programs.session') ? 'programs.session' : 'dashboard';
        return view($viewName, compact('plan'));
    }
}
