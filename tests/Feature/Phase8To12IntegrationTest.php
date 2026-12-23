<?php

namespace Tests\Feature;

use App\Models\BodyLog;
use App\Models\Exercise;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase8To12IntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function createOnboardedUser(string $role = 'user'): User
    {
        $user = User::factory()->create([
            'role' => $role,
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

        return $user;
    }

    public function test_phase8_workout_session_and_workout_logs_crud(): void
    {
        $user = $this->createOnboardedUser();
        $other = $this->createOnboardedUser();

        $exercise = Exercise::create([
            'name' => 'Wall Push-up',
            'primary_muscle' => 'Dada',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat (Bodyweight)'],
            'contraindicated' => [],
            'is_active' => true,
        ]);

        $plan = WorkoutPlan::create([
            'user_id' => $user->id,
            'name' => 'Sesi Pagi',
            'goal_type' => 'lose_weight',
            'days' => ['mon', 'wed', 'fri'],
            'is_active' => true,
        ]);
        $plan->items()->create([
            'exercise_id' => $exercise->id,
            'sets' => 3,
            'reps' => 10,
            'rest_seconds' => 30,
            'unit' => 'repetisi',
            'sort_order' => 1,
        ]);

        $this->actingAs($user)->get(route('programs.session', $plan))->assertStatus(200);
        $this->actingAs($other)->get(route('programs.session', $plan))->assertStatus(403);

        // Store log
        $this->actingAs($user)->post(route('workout-logs.store'), [
            'workout_plan_id' => $plan->id,
            'duration_minutes' => 20,
            'notes' => 'Lancar',
            'completed' => 1,
        ])->assertRedirect(route('progress'));

        $log = WorkoutLog::where('user_id', $user->id)->firstOrFail();

        // Reject other user's workout_plan_id
        $this->actingAs($other)->post(route('workout-logs.store'), [
            'workout_plan_id' => $plan->id,
            'duration_minutes' => 15,
        ])->assertSessionHasErrors('workout_plan_id');

        // Index
        $this->actingAs($user)->get(route('workout-logs.index'))->assertStatus(200);
        $this->actingAs($user)->get(route('workout-logs.index', ['month' => now()->format('Y-m')]))->assertStatus(200);

        // Update
        $this->actingAs($other)->put(route('workout-logs.update', $log), [
            'duration_minutes' => 30,
        ])->assertStatus(403);

        $this->actingAs($user)->put(route('workout-logs.update', $log), [
            'workout_plan_id' => $plan->id,
            'duration_minutes' => 25,
            'notes' => 'Diperbarui',
            'completed' => 1,
        ])->assertRedirect(route('workout-logs.index'));

        $this->assertSame(25, $log->fresh()->duration_minutes);
        $this->assertSame('Diperbarui', $log->fresh()->notes);

        // Destroy
        $this->actingAs($user)->delete(route('workout-logs.destroy', $log))->assertRedirect();
        $this->assertDatabaseMissing('workout_logs', ['id' => $log->id]);
    }

    public function test_phase9_progress_and_body_logs_update(): void
    {
        $user = $this->createOnboardedUser();
        $other = $this->createOnboardedUser();

        $this->actingAs($user)->post(route('body-logs.store'), [
            'weight_kg' => 67.0,
            'log_date' => '2026-12-10',
            'notes' => 'Awal minggu',
        ])->assertRedirect();

        $log = BodyLog::where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)->get(route('progress'))->assertStatus(200);

        // Update by non-owner forbidden
        $this->actingAs($other)->put(route('body-logs.update', $log), [
            'weight_kg' => 65.0,
            'log_date' => '2026-12-10',
        ])->assertStatus(403);

        // Update by owner recalculates BMI & syncs profile
        $this->actingAs($user)->put(route('body-logs.update', $log), [
            'weight_kg' => 65.0,
            'log_date' => '2026-12-11',
            'notes' => 'Revisi berat',
        ])->assertRedirect();

        $this->assertSame(65.0, $log->fresh()->weight_kg);
        $this->assertSame(22.5, $log->fresh()->bmi_value);
        $this->assertSame(65.0, $user->fresh()->profile->current_weight_kg);

        // Destroy
        $this->actingAs($user)->delete(route('body-logs.destroy', $log))->assertRedirect();
        $this->assertDatabaseMissing('body_logs', ['id' => $log->id]);
    }

    public function test_phase10_and_11_dashboard_recommendations_with_duration_and_nutrition(): void
    {
        $user = $this->createOnboardedUser();

        // Gerakan cepat (~3 menit: 2 set * (45 + 45) / 60 = 3 menit)
        Exercise::create([
            'name' => 'Latihan Cepat',
            'primary_muscle' => 'Core',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat (Bodyweight)'],
            'contraindicated' => [],
            'sets_default' => 2,
            'duration_seconds' => 45,
            'is_active' => true,
        ]);

        // Gerakan lama (~8 menit: 5 set * (45 + 45) / 60 = 8 menit)
        Exercise::create([
            'name' => 'Latihan Lama',
            'primary_muscle' => 'Kaki',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat (Bodyweight)'],
            'contraindicated' => [],
            'sets_default' => 5,
            'duration_seconds' => 45,
            'is_active' => true,
        ]);

        $this->actingAs($user)->get(route('dashboard'))->assertStatus(200);
        $this->actingAs($user)->get(route('nutrition'))->assertStatus(200);

        $response = $this->actingAs($user)->get(route('recommendations', ['duration' => 5]));
        $response->assertStatus(200);
        $response->assertViewHas('safeExercises', function ($safe) {
            return $safe->pluck('name')->contains('Latihan Cepat')
                && !$safe->pluck('name')->contains('Latihan Lama');
        });
    }

    public function test_recommendation_service_matches_tool_naming_variants(): void
    {
        $service = new \App\Services\RecommendationService();
        $exercises = collect([
            new Exercise([
                'name' => 'Curl Ringan',
                'primary_muscle' => 'Lengan',
                'required_tools' => ['Dumbbell Ringan'],
                'contraindicated' => [],
            ]),
            new Exercise([
                'name' => 'Plank Matras',
                'primary_muscle' => 'Core',
                'required_tools' => ['Matras'],
                'contraindicated' => [],
            ]),
        ]);

        $filtered = $service->filterSafeExercises(
            $exercises,
            ['Dumbbell Ringan (1-3 kg)', 'Matras Olahraga'],
            []
        );

        $this->assertCount(2, $filtered['safe']);
        $this->assertCount(0, $filtered['excluded']);
    }

    public function test_phase12_admin_panel_access_and_crud(): void
    {
        $user = $this->createOnboardedUser('user');
        $admin = $this->createOnboardedUser('admin');

        $this->actingAs($user)->get(route('admin.dashboard'))->assertStatus(403);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.exercises.index', ['search' => 'Push']))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.equipment.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.conditions.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.quotes.index', ['search' => 'Bugar']))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.users.index'))->assertStatus(200);

        // Admin cannot deactivate self
        $this->actingAs($admin)->patch(route('admin.users.toggle', $admin))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_active);

        // Admin can toggle other user
        $this->actingAs($admin)->patch(route('admin.users.toggle', $user))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertFalse($user->fresh()->is_active);
    }
}
