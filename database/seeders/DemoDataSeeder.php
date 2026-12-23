<?php

namespace Database\Seeders;

use App\Models\BodyLog;
use App\Models\Exercise;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Lengkapi akun Rina Pratiwi dengan profil, catatan berat,
     * program latihan, dan riwayat latihan agar dashboard/progres terlihat hidup.
     */
    public function run(): void
    {
        $user = User::where('email', 'rina.pratiwi@example.com')->first();

        if (! $user) {
            return;
        }

        $profile = UserProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'gender' => 'wanita',
                'birth_date' => '1998-05-12',
                'height_cm' => 160,
                'current_weight_kg' => 58.5,
                'target_weight_kg' => 54,
                'target_weeks' => 8,
                'activity_level' => 'light',
                'fitness_level' => 'beginner',
                'goal_type' => 'lose_weight',
                'equipped_tools' => ['Matras Olahraga', 'Dumbbell Ringan (1-3 kg)'],
                'joint_conditions' => ['Bebas Tekanan Lutut (Knee-Friendly)'],
                'streak_count' => 5,
                'last_active_at' => now(),
            ]
        );

        $bodyLogSeeds = [
            ['days_ago' => 21, 'weight_kg' => 60.8, 'bmi_value' => 23.8, 'notes' => 'Catatan awal dari onboarding.'],
            ['days_ago' => 14, 'weight_kg' => 60.0, 'bmi_value' => 23.4, 'notes' => 'Penimbangan awal bulan.'],
            ['days_ago' => 7, 'weight_kg' => 59.2, 'bmi_value' => 23.1, 'notes' => 'Mulai rutin minum air 2 liter sehari.'],
            ['days_ago' => 2, 'weight_kg' => 58.5, 'bmi_value' => 22.9, 'notes' => 'Penimbangan pagi setelah jalan santai 20 menit.'],
        ];

        foreach ($bodyLogSeeds as $seed) {
            $date = Carbon::now()->subDays($seed['days_ago'])->toDateString();
            $log = BodyLog::where('user_id', $user->id)
                ->whereDate('log_date', $date)
                ->first();

            if (! $log) {
                $log = new BodyLog([
                    'user_id' => $user->id,
                    'log_date' => $date,
                ]);
            }

            $log->weight_kg = $seed['weight_kg'];
            $log->bmi_value = $seed['bmi_value'];
            $log->notes = $seed['notes'];
            $log->save();
        }

        $plan = WorkoutPlan::updateOrCreate(
            [
                'user_id' => $user->id,
                'name' => 'Program Bakar Lemak & Ramah Sendi',
            ],
            [
                'goal_type' => 'lose_weight',
                'days' => ['mon', 'wed', 'fri'],
                'notes' => 'Program pemula untuk membakar lemak dengan gerakan rendah dampak.',
                'is_active' => true,
            ]
        );

        $plan->items()->delete();

        $planItems = [
            ['exercise' => 'Wall Push-up', 'sets' => 3, 'reps' => 12, 'rest_seconds' => 45, 'unit' => 'repetisi', 'sort_order' => 1],
            ['exercise' => 'Glute Bridge', 'sets' => 3, 'reps' => 15, 'rest_seconds' => 45, 'unit' => 'repetisi', 'sort_order' => 2],
            ['exercise' => 'Bird-Dog', 'sets' => 3, 'reps' => 10, 'rest_seconds' => 45, 'unit' => 'repetisi', 'sort_order' => 3],
            ['exercise' => 'Standing Knee Raises', 'sets' => 3, 'reps' => 15, 'rest_seconds' => 30, 'unit' => 'repetisi', 'sort_order' => 4],
        ];

        foreach ($planItems as $item) {
            $exercise = Exercise::where('name', $item['exercise'])->first();

            $plan->items()->create([
                'exercise_id' => $exercise?->id,
                'sets' => $item['sets'],
                'reps' => $item['reps'],
                'rest_seconds' => $item['rest_seconds'],
                'unit' => $item['unit'],
                'sort_order' => $item['sort_order'],
            ]);
        }

        if ($user->workoutLogs()->count() === 0) {
            $workoutLogSeeds = [
                ['days_ago' => 22, 'duration_minutes' => 18, 'notes' => 'Sesi pertama, fokus teknik gerakan.'],
                ['days_ago' => 15, 'duration_minutes' => 20, 'notes' => 'Mulai terasa lebih ringan dan bugar.'],
                ['days_ago' => 8, 'duration_minutes' => 22, 'notes' => 'Push-up dinding lebih stabil.'],
                ['days_ago' => 1, 'duration_minutes' => 25, 'notes' => 'Sesi lancar, istirahat cukup.'],
            ];

            foreach ($workoutLogSeeds as $seed) {
                $log = new WorkoutLog([
                    'user_id' => $user->id,
                    'workout_plan_id' => $plan->id,
                    'exercise_id' => null,
                    'duration_minutes' => $seed['duration_minutes'],
                    'notes' => $seed['notes'],
                    'completed' => true,
                    'completed_at' => Carbon::now()->subDays($seed['days_ago']),
                ]);

                $log->created_at = Carbon::now()->subDays($seed['days_ago']);
                $log->updated_at = Carbon::now()->subDays($seed['days_ago']);
                $log->save();
            }
        }

        $profile->update(['last_active_at' => now()]);
    }
}
