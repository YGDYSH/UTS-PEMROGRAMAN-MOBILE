<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\WorkoutPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OptionalBackendFeaturesTest extends TestCase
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
            'height_cm' => 170,
            'current_weight_kg' => 68,
            'target_weight_kg' => 64,
            'fitness_level' => 'beginner',
            'activity_level' => 'light',
            'goal_type' => 'lose_weight',
            'equipped_tools' => ['Tanpa Alat (Bodyweight)'],
            'joint_conditions' => [],
        ]);

        return $user;
    }

    private function createExercise(array $overrides = []): Exercise
    {
        return Exercise::create(array_merge([
            'name' => 'Wall Push-up',
            'primary_muscle' => 'Dada',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat (Bodyweight)'],
            'contraindicated' => [],
            'sets_default' => 3,
            'reps_default' => 12,
            'duration_seconds' => 40,
            'is_active' => true,
        ], $overrides));
    }

    private function createPlan(User $user, array $overrides = []): WorkoutPlan
    {
        return WorkoutPlan::create(array_merge([
            'user_id' => $user->id,
            'name' => 'Program Pagi',
            'goal_type' => 'lose_weight',
            'days' => ['mon', 'wed', 'fri'],
            'notes' => null,
            'is_active' => true,
        ], $overrides));
    }

    public function test_evaluation_decision_apply_dismiss_and_clear_are_persisted(): void
    {
        $user = $this->createOnboardedUser();
        $profile = $user->profile;

        $this->actingAs($user)
            ->from(route('progress'))
            ->post(route('progress.evaluation'), ['action' => 'apply'])
            ->assertRedirect(route('progress'))
            ->assertSessionHas('success');

        $profile->refresh();
        $this->assertSame('apply', $profile->evaluation_decision);
        $this->assertNotNull($profile->evaluation_decided_at);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Saran diterapkan')
            ->assertSee('Ubah Keputusan');

        $this->actingAs($user)
            ->post(route('progress.evaluation'), ['action' => 'dismiss'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('dismiss', $profile->fresh()->evaluation_decision);

        $this->actingAs($user)
            ->get(route('progress'))
            ->assertOk()
            ->assertSee('Saran ini diabaikan')
            ->assertSee('Tampilkan lagi');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Saran ini diabaikan dan disimpan ke profilmu')
            ->assertSee('Tampilkan Lagi');

        $this->actingAs($user)
            ->post(route('progress.evaluation'), ['action' => 'clear'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $profile->refresh();
        $this->assertNull($profile->evaluation_decision);
        $this->assertNull($profile->evaluation_decided_at);
    }

    public function test_evaluation_decision_requires_valid_action_and_authentication(): void
    {
        $user = $this->createOnboardedUser();

        $this->post(route('progress.evaluation'), ['action' => 'apply'])
            ->assertRedirect(route('login'));

        $this->actingAs($user)
            ->post(route('progress.evaluation'), ['action' => 'invalid'])
            ->assertSessionHasErrors('action');

        $this->assertNull($user->profile->fresh()->evaluation_decision);

        $this->actingAs($user)
            ->post(route('progress.evaluation'), [])
            ->assertSessionHasErrors('action');
    }

    public function test_user_can_add_single_exercise_to_program_and_existing_items_remain(): void
    {
        $user = $this->createOnboardedUser();
        $first = $this->createExercise(['name' => 'Glute Bridge']);
        $second = $this->createExercise([
            'name' => 'Plank',
            'sets_default' => 4,
            'reps_default' => 30,
        ]);

        $plan = $this->createPlan($user);
        $plan->items()->create([
            'exercise_id' => $first->id,
            'sets' => 2,
            'reps' => 10,
            'rest_seconds' => 30,
            'unit' => 'repetisi',
            'sort_order' => 3,
        ]);

        $this->actingAs($user)
            ->post(route('programs.items.store', $plan), [
                'exercise_id' => $second->id,
            ])
            ->assertRedirect(route('programs.show', $plan))
            ->assertSessionHas('success');

        $items = $plan->items()->orderBy('sort_order')->get();
        $this->assertCount(2, $items);

        $this->assertSame($first->id, $items[0]->exercise_id);
        $this->assertSame(3, $items[0]->sort_order);

        $added = $items[1];
        $this->assertSame($second->id, $added->exercise_id);
        $this->assertSame(4, $added->sort_order);
        $this->assertSame(4, $added->sets);
        $this->assertSame(30, $added->reps);
        $this->assertSame(45, $added->rest_seconds);
        $this->assertSame('repetisi', $added->unit);
    }

    public function test_add_single_exercise_accepts_custom_values_and_json_response(): void
    {
        $user = $this->createOnboardedUser();
        $exercise = $this->createExercise();
        $plan = $this->createPlan($user);

        $this->actingAs($user)
            ->postJson(route('programs.items.store', $plan), [
                'exercise_id' => $exercise->id,
                'sets' => 5,
                'reps' => 20,
                'rest_seconds' => 60,
                'unit' => 'detik',
            ])
            ->assertCreated()
            ->assertJsonPath('item.exercise_id', $exercise->id)
            ->assertJsonPath('item.sets', 5)
            ->assertJsonPath('item.reps', 20)
            ->assertJsonPath('item.rest_seconds', 60)
            ->assertJsonPath('item.unit', 'detik')
            ->assertJsonPath('item.exercise.id', $exercise->id)
            ->assertJsonStructure(['message', 'item' => ['id', 'exercise_id', 'sort_order', 'exercise']]);

        $this->assertDatabaseHas('workout_plan_items', [
            'workout_plan_id' => $plan->id,
            'exercise_id' => $exercise->id,
            'sets' => 5,
            'reps' => 20,
            'rest_seconds' => 60,
            'unit' => 'detik',
        ]);
    }

    public function test_add_single_exercise_validates_payload(): void
    {
        $user = $this->createOnboardedUser();
        $plan = $this->createPlan($user);

        $this->actingAs($user)
            ->postJson(route('programs.items.store', $plan), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('exercise_id');

        $this->actingAs($user)
            ->postJson(route('programs.items.store', $plan), [
                'exercise_id' => 99999,
                'sets' => 0,
                'reps' => 0,
                'rest_seconds' => 999,
                'unit' => 'menit',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['exercise_id', 'sets', 'reps', 'rest_seconds', 'unit']);

        $this->assertSame(0, $plan->items()->count());
    }

    public function test_add_single_exercise_rejects_non_owner_but_allows_admin(): void
    {
        $owner = $this->createOnboardedUser();
        $other = $this->createOnboardedUser();
        $admin = $this->createOnboardedUser('admin');
        $exercise = $this->createExercise();
        $plan = $this->createPlan($owner);

        $this->actingAs($other)
            ->post(route('programs.items.store', $plan), ['exercise_id' => $exercise->id])
            ->assertForbidden();

        $this->assertSame(0, $plan->items()->count());

        $this->actingAs($admin)
            ->post(route('programs.items.store', $plan), ['exercise_id' => $exercise->id])
            ->assertRedirect(route('programs.show', $plan));

        $this->assertSame(1, $plan->items()->count());
    }
}
