<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use App\Models\WorkoutPlan;
use App\Services\BmiService;
use App\Services\ProgressService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the member dashboard.
     */
    public function index(Request $request, BmiService $bmiService, ProgressService $progressService): View
    {
        $user = $request->user();
        $profile = $user->profile;

        // Tanggal bahasa Indonesia
        Carbon::setLocale('id');
        $todayIndonesian = Carbon::now()->isoFormat('dddd, D MMMM Y');

        // 1. Data BMI & Status
        $bmiData = null;
        if ($profile && $profile->height_cm && $profile->current_weight_kg) {
            $bmiData = $bmiService->calculate((float) $profile->current_weight_kg, (float) $profile->height_cm);
        }

        // 2. Progres & Statistik
        $progress = $progressService->getUserProgress($user);

        // 3. Program Hari Ini
        $todayKey = strtolower(substr(Carbon::now()->format('D'), 0, 3)); // 'mon', 'tue', etc.
        $activePlan = WorkoutPlan::where('user_id', $user->id)
            ->where('is_active', true)
            ->with(['items.exercise'])
            ->first();

        $isScheduledToday = $activePlan && in_array($todayKey, (array) ($activePlan->days ?? []));
        $todayPlan = $isScheduledToday ? $activePlan : null;

        // 3b. Pengingat jadwal hari ini (in-app)
        $nowTime = Carbon::now()->format('H:i');
        $todayReminders = \App\Models\WorkoutReminder::where('user_id', $user->id)
            ->where('is_active', true)
            ->with('workoutPlan')
            ->get()
            ->filter(function ($reminder) use ($todayKey) {
                $plan = $reminder->workoutPlan;
                if (! $plan) {
                    return false;
                }
                $days = array_map('strtolower', (array) ($plan->days ?? []));
                return in_array($todayKey, $days, true);
            })
            ->map(fn ($reminder) => [
                'plan' => $reminder->workoutPlan,
                'time' => $reminder->reminder_time,
                'due' => $nowTime >= $reminder->reminder_time,
            ])
            ->values()
            ->all();

        // 4. Kutipan Motivasi Harian
        $quote = null;
        try {
            $quote = Quote::active()->inRandomOrder()->first();
        } catch (\Throwable $e) {}

        if (!$quote) {
            $quote = (object) [
                'quote_text' => 'Setiap repetisi kecil hari ini adalah investasi kesehatan jangka panjangmu.',
                'author' => 'BugarKu',
            ];
        }

        return view('dashboard', compact(
            'user',
            'profile',
            'todayIndonesian',
            'bmiData',
            'progress',
            'activePlan',
            'todayPlan',
            'todayReminders',
            'quote'
        ));
    }
}
