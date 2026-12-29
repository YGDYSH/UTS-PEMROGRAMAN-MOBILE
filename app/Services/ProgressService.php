<?php

namespace App\Services;

use App\Models\BodyLog;
use App\Models\User;
use App\Models\WorkoutLog;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ProgressService
{
    /**
     * Evaluate progress and generate chart-ready statistics for user dashboard & progress page.
     */
    public function getUserProgress(User $user): array
    {
        $profile = $user->profile;
        $currentWeight = $profile?->current_weight_kg ?? 0.0;
        $targetWeight = $profile?->target_weight_kg ?? 0.0;
        $goal = $profile?->goal_type ?? 'lose_weight';

        // 1. Catatan berat badan (8 minggu terakhir)
        $bodyLogs = BodyLog::where('user_id', $user->id)
            ->orderBy('log_date', 'asc')
            ->get();

        $initialWeight = $bodyLogs->first()?->weight_kg ?? $currentWeight;
        $latestWeight = $bodyLogs->last()?->weight_kg ?? $currentWeight;
        $weightChange = round($latestWeight - $initialWeight, 1);

        // Hitung persentase ketercapaian target
        $targetDiff = abs($initialWeight - $targetWeight);
        if ($targetDiff > 0) {
            $achievedDiff = abs($initialWeight - $latestWeight);
            $progressPercent = min(100, round(($achievedDiff / $targetDiff) * 100));
        } else {
            $progressPercent = 100;
        }

        // Format chart data bobot badan 8 minggu terakhir
        $weightChartLabels = [];
        $weightChartData = [];
        foreach ($bodyLogs->take(-8) as $log) {
            $weightChartLabels[] = Carbon::parse($log->log_date)->isoFormat('D MMM');
            $weightChartData[] = $log->weight_kg;
        }

        // 2. Evaluasi status
        $evaluation = $this->evaluateStatus($goal, $bodyLogs, $weightChange);

        // 3. Riwayat latihan & kepatuhan mingguan
        $startOfWeek = Carbon::now()->startOfWeek();
        $endOfWeek = Carbon::now()->endOfWeek();

        $workoutsThisWeek = WorkoutLog::where('user_id', $user->id)
            ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
            ->where('completed', true)
            ->count();

        $plannedDaysCount = count($profile?->user?->workoutPlans?->where('is_active', true)->first()?->days ?? ['mon', 'wed', 'fri']);

        // 4. Data mingguan 8 minggu terakhir untuk bar chart latihan
        $workoutChartLabels = [];
        $workoutChartData = [];
        for ($i = 7; $i >= 0; $i--) {
            $weekStart = Carbon::now()->subWeeks($i)->startOfWeek();
            $weekEnd = Carbon::now()->subWeeks($i)->endOfWeek();

            $count = WorkoutLog::where('user_id', $user->id)
                ->whereBetween('created_at', [$weekStart, $weekEnd])
                ->where('completed', true)
                ->count();

            $workoutChartLabels[] = 'Mgg ' . $weekStart->isoFormat('D/M');
            $workoutChartData[] = $count;
        }

        // 5. Streak perhitungan
        $streak = $profile?->streak_count ?? 0;

        $workoutDaysThisWeek = WorkoutLog::where('user_id', $user->id)
            ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
            ->where('completed', true)
            ->pluck('created_at')
            ->map(fn ($date) => strtolower(\Carbon\Carbon::parse($date)->format('D')))
            ->unique()
            ->values()
            ->all();

        return [
            'current_weight' => $latestWeight,
            'initial_weight' => $initialWeight,
            'target_weight' => $targetWeight,
            'weight_change' => $weightChange,
            'progress_percent' => $progressPercent,
            'streak' => $streak,
            'workouts_this_week' => $workoutsThisWeek,
            'planned_days_count' => $plannedDaysCount ?: 3,
            'workout_days_this_week' => $workoutDaysThisWeek,
            'weight_chart' => [
                'labels' => $weightChartLabels,
                'data' => $weightChartData,
                'target' => $targetWeight,
            ],
            'workout_chart' => [
                'labels' => $workoutChartLabels,
                'data' => $workoutChartData,
            ],
            'evaluation' => $evaluation,
            'recent_logs' => $bodyLogs->sortByDesc('log_date')->take(10),
        ];
    }

    /**
     * Status evaluation logic based on goal and weight history.
     */
    private function evaluateStatus(string $goal, Collection $bodyLogs, float $weightChange): array
    {
        if ($bodyLogs->count() < 2) {
            return [
                'status' => 'Data Belum Cukup',
                'tone' => 'warning',
                'message' => 'Catat berat badan Anda minimal 2 kali dalam beberapa minggu untuk melihat analisis perkembangan dan evaluasi kepatuhan.',
            ];
        }

        if ($goal === 'lose_weight') {
            if ($weightChange < 0) {
                return [
                    'status' => 'Sesuai Target',
                    'tone' => 'success',
                    'message' => 'Luar biasa! Tren berat badan Anda konsisten menurun (' . abs($weightChange) . ' kg). Pertahankan pola latihan dan defisit kalori Anda saat ini.',
                ];
            } else {
                return [
                    'status' => 'Perlu Penyesuaian',
                    'tone' => 'danger',
                    'message' => 'Berat badan belum menunjukkan penurunan. Pertimbangkan untuk mengurangi porsi gula/minyak tersembunyi atau meningkatkan durasi jalan kaki harian.',
                ];
            }
        } elseif ($goal === 'build_muscle') {
            if ($weightChange >= 0) {
                return [
                    'status' => 'Sesuai Target',
                    'tone' => 'success',
                    'message' => 'Bagus! Massa tubuh mengalami kenaikan terukur (' . abs($weightChange) . ' kg) menandakan stimulasi latihan beban dan asupan protein bekerja dengan baik.',
                ];
            } else {
                return [
                    'status' => 'Perlu Penyesuaian',
                    'tone' => 'warning',
                    'message' => 'Berat badan mengalami sedikit penurunan. Pastikan asupan surplus kalori harian dan protein terpenuhi agar otot dapat berkembang.',
                ];
            }
        }

        return [
            'status' => 'Sesuai Target',
            'tone' => 'success',
            'message' => 'Kebugaran dan berat badan Anda terjaga secara stabil sesuai rencana pemeliharaan tubuh sehat.',
        ];
    }
}
