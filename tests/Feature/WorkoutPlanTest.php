<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\WorkoutPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkoutPlanTest extends TestCase
{
    use RefreshDatabase;

    private function createOnboardedUser(): User
    {
        $user = User::factory()->create(['is_active' => true]);

        UserProfile::create([
            'user_id' => $user->id,
            'gender' => 'pria',
            'height_cm' => 170,
            'current_weight_kg' => 65,
            'target_weight_kg' => 62,
            'fitness_level' => 'beginner',
            'activity_level' => 'light',
            'goal_type' => 'lose_weight',
            'equipped_tools' => ['Tanpa Alat (Bodyweight)'],
            'joint_conditions' => [],
        ]);

        return $user;
    }

    public function test_programs_index_create_show_edit_pages_render(): void
    {
        $user = $this->createOnboardedUser();
        $exercise = Exercise::create([
            'name' => 'Wall Push-up',
            'primary_muscle' => 'Dada & Lengan',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat (Bodyweight)'],
            'contraindicated' => [],
            'is_active' => true,
        ]);

        $plan = WorkoutPlan::create([
            'user_id' => $user->id,
            'name' => 'Program Pemula',
            'goal_type' => 'lose_weight',
            'days' => ['mon', 'wed', 'fri'],
            'notes' => 'Catatan awal',
            'is_active' => true,
        ]);
        $plan->items()->create([
            'exercise_id' => $exercise->id,
            'sets' => 3,
            'reps' => 12,
            'rest_seconds' => 45,
            'unit' => 'repetisi',
            'sort_order' => 1,
        ]);

        $this->actingAs($user)->get(route('programs.index'))->assertStatus(200);
        $this->actingAs($user)->get(route('programs.index', ['search' => 'Pemula', 'goal' => 'lose_weight']))->assertStatus(200);
        $this->actingAs($user)->get(route('programs.create'))->assertStatus(200);
        $this->actingAs($user)->get(route('programs.show', $plan))->assertStatus(200);
        $this->actingAs($user)->get(route('programs.edit', $plan))->assertStatus(200);
    }

    public function test_user_can_create_update_and_delete_workout_plan_including_null_exercise_id(): void
    {
        $user = $this->createOnboardedUser();
        $exercise = Exercise::create([
            'name' => 'Glute Bridge',
            'primary_muscle' => 'Panggul',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat (Bodyweight)'],
            'contraindicated' => [],
            'is_active' => true,
        ]);

        // Store dengan item valid + item tanpa exercise_id (direct payload safety)
        $this->actingAs($user)->post(route('programs.store'), [
            'name' => 'Program Pagi',
            'goal_type' => 'stamina',
            'days' => ['mon', 'thu'],
            'notes' => 'Latihan ringan',
            'items' => [
                [
                    'exercise_id' => $exercise->id,
                    'sets' => 3,
                    'reps' => 15,
                    'rest_seconds' => 30,
                    'unit' => 'repetisi',
                    'sort_order' => 1,
                ],
                [
                    'exercise_id' => null,
                    'sets' => 2,
                    'reps' => 30,
                    'rest_seconds' => 20,
                    'unit' => 'detik',
                    'sort_order' => 2,
                ],
            ],
        ])->assertRedirect(route('programs.index'));

        $plan = WorkoutPlan::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Program Pagi', $plan->name);
        $this->assertCount(2, $plan->items);

        // Render show/edit juga aman meski ada item dengan exercise_id null
        $this->actingAs($user)->get(route('programs.show', $plan))->assertStatus(200);
        $this->actingAs($user)->get(route('programs.edit', $plan))->assertStatus(200);

        // Update
        $this->actingAs($user)->put(route('programs.update', $plan), [
            'name' => 'Program Pagi Revisi',
            'goal_type' => 'maintain',
            'days' => ['tue', 'sat'],
            'notes' => 'Diperbarui',
            'items' => [
                [
                    'exercise_id' => $exercise->id,
                    'sets' => 4,
                    'reps' => 12,
                    'rest_seconds' => 45,
                    'unit' => 'repetisi',
                    'sort_order' => 1,
                ],
            ],
        ])->assertRedirect(route('programs.index'));

        $this->assertSame('Program Pagi Revisi', $plan->fresh()->name);
        $this->assertCount(1, $plan->fresh()->items);

        // Delete
        $this->actingAs($user)->delete(route('programs.destroy', $plan))
            ->assertRedirect(route('programs.index'));
        $this->assertDatabaseMissing('workout_plans', ['id' => $plan->id]);
    }

    public function test_auto_program_endpoint_returns_expected_json_structure(): void
    {
        $user = $this->createOnboardedUser();
        Exercise::create([
            'name' => 'Wall Push-up',
            'primary_muscle' => 'Dada',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat (Bodyweight)'],
            'contraindicated' => [],
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->postJson(route('programs.auto'), [
            'goal_type' => 'build_muscle',
            'days_per_week' => 4,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'name',
                'goal_type',
                'days',
                'notes',
                'items' => [
                    '*' => ['exercise_id', 'sets', 'reps', 'rest_seconds', 'unit'],
                ],
            ]);
    }

    public function test_user_cannot_access_other_users_workout_plan(): void
    {
        $owner = $this->createOnboardedUser();
        $other = $this->createOnboardedUser();

        $plan = WorkoutPlan::create([
            'user_id' => $owner->id,
            'name' => 'Privat',
            'goal_type' => 'lose_weight',
            'days' => ['mon'],
            'is_active' => true,
        ]);

        $this->actingAs($other)->get(route('programs.show', $plan))->assertStatus(403);
        $this->actingAs($other)->get(route('programs.edit', $plan))->assertStatus(403);
        $this->actingAs($other)->delete(route('programs.destroy', $plan))->assertStatus(403);
    }
}
