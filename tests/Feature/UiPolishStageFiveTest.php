<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\WorkoutPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiPolishStageFiveTest extends TestCase
{
    use RefreshDatabase;

    private function makeUserAndExercise(): array
    {
        $user = User::factory()->create([
            'role' => 'user',
            'is_active' => true,
        ]);

        UserProfile::create([
            'user_id' => $user->id,
            'gender' => 'pria',
            'birth_date' => '2000-01-01',
            'height_cm' => 170,
            'current_weight_kg' => 68,
            'target_weight_kg' => 64,
            'fitness_level' => 'beginner',
            'activity_level' => 'light',
            'goal_type' => 'lose_weight',
            'target_weeks' => 8,
            'equipped_tools' => ['Tanpa Alat (Bodyweight)'],
            'joint_conditions' => [],
        ]);

        $exercise = Exercise::create([
            'name' => 'Push-up & Plank',
            'description' => 'Deskripsi gerakan',
            'instructions' => '1. Lakukan gerakan dengan benar.',
            'primary_muscle' => 'Full Body',
            'difficulty' => 'beginner',
            'category' => 'Kekuatan',
            'required_tools' => ['Tanpa Alat (Bodyweight)'],
            'contraindicated' => [],
            'duration_seconds' => 45,
            'reps_default' => 12,
            'sets_default' => 3,
            'is_active' => true,
        ]);

        return [$user, $exercise];
    }

    public function test_dynamic_titles_with_ampersand_are_not_double_escaped(): void
    {
        [$user, $exercise] = $this->makeUserAndExercise();

        $plan = WorkoutPlan::create([
            'user_id' => $user->id,
            'name' => 'Program Kuat & Sehat',
            'goal_type' => 'lose_weight',
            'days' => ['mon', 'wed'],
            'is_active' => true,
        ]);
        $plan->items()->create([
            'exercise_id' => $exercise->id,
            'sets' => 3,
            'reps' => 10,
            'rest_seconds' => 45,
            'unit' => 'repetisi',
            'sort_order' => 1,
        ]);

        $this->actingAs($user)->get(route('programs.show', $plan))
            ->assertOk()
            ->assertSee('<title>Program Kuat &amp; Sehat — BugarKu</title>', false)
            ->assertSee('<p class="font-headline font-bold text-navy text-base sm:text-lg truncate">Program Kuat &amp; Sehat</p>', false)
            ->assertDontSee('&amp;amp;', false)
            ->assertSee('Cara melakukan');

        $this->actingAs($user)->get(route('exercises.show', $exercise))
            ->assertOk()
            ->assertSee('<h1 class="font-headline text-xl sm:text-2xl font-bold text-navy tracking-tight">Push-up &amp; Plank</h1>', false)
            ->assertSee('<title>Detail Gerakan: Push-up &amp; Plank — BugarKu</title>', false)
            ->assertDontSee('&amp;amp;', false);
    }

    public function test_workout_logs_month_filter_is_a_readable_month_select(): void
    {
        [$user] = $this->makeUserAndExercise();
        $currentMonth = now()->format('Y-m');

        $this->actingAs($user)->get(route('workout-logs.index', ['month' => $currentMonth]))
            ->assertOk()
            ->assertSee('<select id="month" name="month"', false)
            ->assertDontSee('type="month"', false)
            ->assertSee('Semua bulan')
            ->assertSee('value="' . $currentMonth . '" selected', false)
            ->assertSee('Menampilkan catatan latihan untuk bulan')
            ->assertSee('Reset filter bulan');
    }
}
