<?php

namespace Tests\Feature;

use App\Models\BodyLog;
use App\Models\Equipment;
use App\Models\Exercise;
use App\Models\JointCondition;
use App\Models\Quote;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    public function test_recommendations_filter_accepts_empty_hidden_marker_and_ignores_null_values(): void
    {
        $user = $this->createOnboardedUser();

        Exercise::create([
            'name' => 'Curl Dumbbell',
            'primary_muscle' => 'Lengan',
            'difficulty' => 'beginner',
            'required_tools' => ['Dumbbell Ringan'],
            'contraindicated' => [],
            'sets_default' => 2,
            'duration_seconds' => 45,
            'is_active' => true,
        ]);

        // Simulasi form filter: hidden marker kosong berubah menjadi null oleh middleware.
        $query = http_build_query([
            'tools' => ['', 'Dumbbell Ringan (1-3 kg)'],
            'conditions' => [''],
            'muscle' => '',
            'level' => '',
            'duration' => '',
        ], '', '&', PHP_QUERY_RFC3986);

        $response = $this->actingAs($user)->get(route('recommendations') . '?' . $query);

        $response->assertStatus(200);
        $response->assertViewHas('userTools', fn ($tools) => $tools === ['Dumbbell Ringan (1-3 kg)']);
        $response->assertViewHas('userConditions', fn ($conditions) => $conditions === []);
        $response->assertViewHas('safeExercises', fn ($safe) => $safe->pluck('name')->contains('Curl Dumbbell'));

        $service = new \App\Services\RecommendationService();
        $filtered = $service->filterSafeExercises(
            collect([new Exercise([
                'name' => 'Push-up',
                'primary_muscle' => 'Dada',
                'required_tools' => ['Tanpa Alat'],
                'contraindicated' => [],
            ])]),
            [null, '', 'Tanpa Alat'],
            [null, '']
        );

        $this->assertCount(1, $filtered['safe']);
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

        // Exercises CRUD + image upload + toggle + soft-fail destroy when used
        Storage::fake('public');
        $this->actingAs($admin)->get(route('admin.exercises.create'))->assertStatus(200);
        $this->actingAs($admin)->post(route('admin.exercises.store'), [
            'name' => 'Wall Push-up Admin',
            'primary_muscle' => 'Dada',
            'difficulty' => 'beginner',
            'category' => 'Kekuatan',
            'required_tools' => ['Tanpa Alat (Bodyweight)'],
            'contraindicated' => [],
            'duration_seconds' => 45,
            'reps_default' => 12,
            'sets_default' => 3,
            'image' => UploadedFile::fake()->image('pushup.jpg'),
            'is_active' => 1,
        ])->assertRedirect(route('admin.exercises.index'));

        $exercise = Exercise::where('name', 'Wall Push-up Admin')->firstOrFail();
        $this->assertNotNull($exercise->image_path);
        Storage::disk('public')->assertExists($exercise->image_path);

        $this->actingAs($admin)->get(route('admin.exercises.show', $exercise))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.exercises.edit', $exercise))->assertStatus(200);
        $this->actingAs($admin)->put(route('admin.exercises.update', $exercise), [
            'name' => 'Wall Push-up Revisi',
            'primary_muscle' => 'Dada',
            'difficulty' => 'beginner',
            'is_active' => 1,
        ])->assertRedirect(route('admin.exercises.index'));
        $this->assertSame('Wall Push-up Revisi', $exercise->fresh()->name);

        // Toggle active
        $this->actingAs($admin)->patch(route('admin.exercises.toggle', $exercise))->assertRedirect();
        $this->assertFalse($exercise->fresh()->is_active);

        // Destroy when used in a plan soft-fails with expected message format
        $plan = WorkoutPlan::create([
            'user_id' => $user->id,
            'name' => 'Plan Pakai Gerakan',
            'goal_type' => 'lose_weight',
            'days' => ['mon'],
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

        $this->actingAs($admin)->delete(route('admin.exercises.destroy', $exercise))
            ->assertRedirect()
            ->assertSessionHas('error', function (string $msg) {
                return str_contains($msg, 'Gerakan "Wall Push-up Revisi" masih digunakan');
            });
        $this->assertDatabaseHas('exercises', ['id' => $exercise->id]);

        // Destroy when unused succeeds
        $plan->items()->delete();
        $this->actingAs($admin)->delete(route('admin.exercises.destroy', $exercise))
            ->assertRedirect(route('admin.exercises.index'));
        $this->assertDatabaseMissing('exercises', ['id' => $exercise->id]);

        // Equipment CRUD
        $this->actingAs($admin)->get(route('admin.equipment.create'))->assertStatus(200);
        $this->actingAs($admin)->post(route('admin.equipment.store'), ['name' => 'Kettlebell'])->assertRedirect(route('admin.equipment.index'));
        $equipment = Equipment::where('name', 'Kettlebell')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.equipment.edit', $equipment))->assertStatus(200);
        $this->actingAs($admin)->put(route('admin.equipment.update', $equipment), ['name' => 'Kettlebell 4kg'])->assertRedirect(route('admin.equipment.index'));
        $this->actingAs($admin)->delete(route('admin.equipment.destroy', $equipment))->assertRedirect(route('admin.equipment.index'));

        // Conditions CRUD
        $this->actingAs($admin)->get(route('admin.conditions.create'))->assertStatus(200);
        $this->actingAs($admin)->post(route('admin.conditions.store'), ['name' => 'Nyeri Pergelangan'])->assertRedirect(route('admin.conditions.index'));
        $condition = JointCondition::where('name', 'Nyeri Pergelangan')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.conditions.edit', $condition))->assertStatus(200);
        $this->actingAs($admin)->put(route('admin.conditions.update', $condition), ['name' => 'Nyeri Pergelangan Ringan'])->assertRedirect(route('admin.conditions.index'));
        $this->actingAs($admin)->delete(route('admin.conditions.destroy', $condition))->assertRedirect(route('admin.conditions.index'));

        // Quotes CRUD
        $this->actingAs($admin)->get(route('admin.quotes.create'))->assertStatus(200);
        $this->actingAs($admin)->post(route('admin.quotes.store'), ['quote_text' => 'Tetap semangat!', 'author' => 'Admin', 'is_active' => 1])->assertRedirect(route('admin.quotes.index'));
        $quote = Quote::where('quote_text', 'Tetap semangat!')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.quotes.edit', $quote))->assertStatus(200);
        $this->actingAs($admin)->put(route('admin.quotes.update', $quote), ['quote_text' => 'Tetap konsisten!', 'author' => 'Admin', 'is_active' => 1])->assertRedirect(route('admin.quotes.index'));
        $this->actingAs($admin)->delete(route('admin.quotes.destroy', $quote))->assertRedirect(route('admin.quotes.index'));
    }
}
