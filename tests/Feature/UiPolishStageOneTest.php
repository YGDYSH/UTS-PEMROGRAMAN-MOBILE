<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\WorkoutPlan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiPolishStageOneTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_explore_page(): void
    {
        $this->get('/jelajahi')->assertRedirect(route('login'));
    }

    public function test_active_user_can_open_explore_hub_with_shortcut_links(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->actingAs($user)->get(route('explore'))
            ->assertOk()
            ->assertSee('Jelajahi')
            ->assertSee('Rekomendasi Latihan')
            ->assertSee('Semua Gerakan')
            ->assertSee('Panduan Nutrisi')
            ->assertSee('Riwayat Latihan')
            ->assertSee(route('recommendations'), false)
            ->assertSee(route('exercises.index'), false)
            ->assertSee(route('nutrition'), false)
            ->assertSee(route('workout-logs.index'), false);
    }

    public function test_dashboard_shows_continue_training_card_with_one_primary_start_button(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'is_active' => true,
        ]);

        UserProfile::create([
            'user_id' => $user->id,
            'gender' => 'pria',
            'height_cm' => 170,
            'current_weight_kg' => 65,
            'target_weight_kg' => 62,
            'fitness_level' => 'beginner',
            'activity_level' => 'light',
            'goal_type' => 'lose_weight',
        ]);

        $todayKey = strtolower(Carbon::now()->format('D'));

        $plan = WorkoutPlan::create([
            'user_id' => $user->id,
            'name' => 'Program QA Lanjutkan',
            'goal_type' => 'lose_weight',
            'days' => [$todayKey],
            'is_active' => true,
        ]);

        $exercise = Exercise::create([
            'name' => 'Wall Push-up QA',
            'primary_muscle' => 'Dada & Lengan',
            'category' => 'Kekuatan',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat (Bodyweight)'],
            'contraindicated' => [],
            'duration_seconds' => 45,
            'reps_default' => 12,
            'sets_default' => 3,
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

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Lanjutkan Latihan')
            ->assertSee('Program QA Lanjutkan')
            ->assertSee('Minggu ini')
            ->assertSee(route('programs.session', $plan), false);

        $this->assertSame(1, substr_count($response->getContent(), 'Mulai Latihan'));
    }

    public function test_exercise_without_image_shows_neutral_placeholder_on_catalog(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'is_active' => true,
        ]);

        Exercise::create([
            'name' => 'Wall Push-up Placeholder',
            'primary_muscle' => 'Dada & Lengan',
            'category' => 'Kekuatan',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat (Bodyweight)'],
            'contraindicated' => [],
            'duration_seconds' => 45,
            'reps_default' => 12,
            'sets_default' => 3,
            'is_active' => true,
        ]);

        $this->actingAs($user)->get(route('exercises.index'))
            ->assertOk()
            ->assertSee('data-exercise-fallback', false)
            ->assertSee('data-exercise-placeholder', false)
            ->assertDontSee('Ilustrasi Kekuatan');
    }

    public function test_explore_preview_route_renders_in_local_environment(): void
    {
        $this->app['env'] = 'local';

        if (! app()->routesAreCached()) {
            \Illuminate\Support\Facades\Route::middleware('web')->group(function () {
                require base_path('routes/preview.php');
            });
        }

        $this->get('/_preview/explore')
            ->assertOk()
            ->assertSee('Jelajahi')
            ->assertSee('Semua Gerakan');
    }
}
