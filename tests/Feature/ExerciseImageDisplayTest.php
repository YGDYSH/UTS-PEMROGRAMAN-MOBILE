<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\WorkoutPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExerciseImageDisplayTest extends TestCase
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

    public function test_exercise_image_is_rendered_on_admin_and_user_pages(): void
    {
        $admin = $this->createOnboardedUser('admin');
        $user = $this->createOnboardedUser();

        $exercise = Exercise::create([
            'name' => 'Cable Tricep Pushdown',
            'primary_muscle' => 'Trisep',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat (Bodyweight)'],
            'contraindicated' => [],
            'is_active' => true,
            'image_path' => 'exercises/contoh-gerakan.jpg',
        ]);

        $imageUrl = asset('storage/exercises/contoh-gerakan.jpg');
        $this->assertSame($imageUrl, $exercise->image_url);

        $this->actingAs($admin)->get(route('admin.exercises.index'))
            ->assertOk()
            ->assertSee($imageUrl, false);
        $this->actingAs($admin)->get(route('admin.exercises.show', $exercise))
            ->assertOk()
            ->assertSee($imageUrl, false);
        $this->actingAs($admin)->get(route('admin.exercises.edit', $exercise))
            ->assertOk()
            ->assertSee($imageUrl, false);

        $plan = WorkoutPlan::create([
            'user_id' => $user->id,
            'name' => 'Program Gambar',
            'goal_type' => 'lose_weight',
            'days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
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

        $detailUrl = route('exercises.show', $exercise);

        $this->actingAs($user)->get(route('recommendations'))
            ->assertOk()
            ->assertSee($imageUrl, false)
            ->assertSee($detailUrl, false);
        $this->actingAs($user)->get(route('programs.show', $plan))
            ->assertOk()
            ->assertSee($imageUrl, false)
            ->assertSee($detailUrl, false);
        $this->actingAs($user)->get(route('programs.edit', $plan))
            ->assertOk()
            ->assertSee('contoh-gerakan.jpg', false)
            ->assertSee($detailUrl, false);
        $this->actingAs($user)->get(route('programs.session', $plan))
            ->assertOk()
            ->assertSee('image_url', false)
            ->assertSee('detail_url', false)
            ->assertSee('contoh-gerakan.jpg', false);
        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee($imageUrl, false)
            ->assertSee($detailUrl, false);

        $this->actingAs($user)->get(route('exercises.index'))
            ->assertOk()
            ->assertSee($imageUrl, false)
            ->assertSee($detailUrl, false);
        $this->actingAs($user)->get($detailUrl)
            ->assertOk()
            ->assertSee($imageUrl, false)
            ->assertSee('Cable Tricep Pushdown');
    }

    public function test_exercise_without_image_has_null_image_url(): void
    {
        $exercise = Exercise::create([
            'name' => 'Wall Sit',
            'primary_muscle' => 'Kaki',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat (Bodyweight)'],
            'contraindicated' => [],
            'is_active' => true,
        ]);

        $this->assertNull($exercise->image_url);
    }
}
