<?php

namespace App\Http\Controllers;

use App\Models\BodyLog;
use App\Models\WorkoutLog;
use App\Services\ProgressService;
use Illuminate\Http\RedirectResponse;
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

    /**
     * Save the user's evaluation decision ("apply", "dismiss", or clear it).
     */
    public function updateEvaluation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', 'in:apply,dismiss,clear'],
        ]);

        $profile = $request->user()->profile;

        if (! $profile) {
            return back()->with('error', 'Lengkapi profil terlebih dahulu untuk menyimpan keputusan evaluasi.');
        }

        $action = $validated['action'];

        if ($action === 'clear') {
            $profile->update([
                'evaluation_decision' => null,
                'evaluation_decided_at' => null,
            ]);

            return back()->with('success', 'Keputusan evaluasi berhasil direset.');
        }

        $profile->update([
            'evaluation_decision' => $action,
            'evaluation_decided_at' => now(),
        ]);

        $message = $action === 'apply'
            ? 'Saran evaluasi diterapkan dan disimpan ke profilmu.'
            : 'Saran evaluasi diabaikan. Kamu bisa menerapkannya kembali kapan saja.';

        return back()->with('success', $message);
    }
}
