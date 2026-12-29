<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkoutLogStoreRequest;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkoutLogController extends Controller
{
    /**
     * Display listing of workout history logs.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = WorkoutLog::where('user_id', $user->id)->with(['workoutPlan', 'exercise']);

        if ($request->filled('month')) {
            $month = Carbon::parse($request->month);
            $query->whereYear('created_at', $month->year)
                  ->whereMonth('created_at', $month->month);
        }

        $logs = $query->latest('created_at')->paginate(15)->withQueryString();
        $plans = WorkoutPlan::where('user_id', $user->id)->get();

        $viewName = view()->exists('workout-logs.index') ? 'workout-logs.index' : 'dashboard';
        return view($viewName, compact('logs', 'plans'));
    }

    /**
     * Store a new workout log (from session runner or manual entry).
     */
    public function store(WorkoutLogStoreRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $log = WorkoutLog::create([
            'user_id' => $user->id,
            'workout_plan_id' => $validated['workout_plan_id'] ?? null,
            'exercise_id' => $validated['exercise_id'] ?? null,
            'duration_minutes' => $validated['duration_minutes'],
            'notes' => $validated['notes'] ?? null,
            'set_logs' => $validated['set_logs'] ?? null,
            'completed' => $validated['completed'] ?? true,
            'completed_at' => now(),
        ]);

        // Update streak in user profile
        $profile = $user->profile;
        if ($profile) {
            $lastActive = $profile->last_active_at ? Carbon::parse($profile->last_active_at) : null;
            if (!$lastActive || $lastActive->diffInDays(now()) >= 1) {
                if ($lastActive && $lastActive->diffInDays(now()) <= 2) {
                    $profile->increment('streak_count');
                } else {
                    $profile->update(['streak_count' => 1]);
                }
            }
            $profile->update(['last_active_at' => now()]);
        }

        return redirect()->route('progress')->with('success', 'Sesi latihan berhasil dicatat! Pertahankan konsistensimu.');
    }

    /**
     * Update the specified workout log.
     */
    public function update(WorkoutLogStoreRequest $request, WorkoutLog $workoutLog): RedirectResponse
    {
        if ($workoutLog->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            abort(403);
        }

        $validated = $request->validated();

        $data = [
            'workout_plan_id' => $validated['workout_plan_id'] ?? null,
            'duration_minutes' => $validated['duration_minutes'],
            'notes' => $validated['notes'] ?? null,
            'completed' => $validated['completed'] ?? $workoutLog->completed,
        ];

        // Form edit manual tidak mengirim set_logs; pertahankan catatan beban/reps yang sudah ada.
        if (array_key_exists('set_logs', $validated)) {
            $data['set_logs'] = $validated['set_logs'];
        }

        $workoutLog->update($data);

        return redirect()->route('workout-logs.index')
            ->with('success', 'Catatan latihan berhasil diperbarui.');
    }

    /**
     * Remove the specified workout log.
     */
    public function destroy(Request $request, WorkoutLog $workoutLog): RedirectResponse
    {
        if ($workoutLog->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            abort(403);
        }

        $workoutLog->delete();

        return back()->with('success', 'Catatan latihan telah dihapus.');
    }
}
