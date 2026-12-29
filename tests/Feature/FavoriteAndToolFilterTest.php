<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class FavoriteAndToolFilterTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveUser(array $tools = ['Tanpa Alat (Bodyweight)'], bool $withProfile = true): User
    {
        $user = User::factory()->create([
            'role' => 'user',
            'is_active' => true,
        ]);

        if ($withProfile) {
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
                'equipped_tools' => $tools,
                'joint_conditions' => [],
            ]);
        }

        return $user;
    }

    private function makeExercise(string $name, array $tools, array $overrides = []): Exercise
    {
        return Exercise::create(array_merge([
            'name' => $name,
            'description' => 'Deskripsi ' . $name,
            'instructions' => '1. Lakukan gerakan dengan benar.',
            'primary_muscle' => 'Full Body',
            'difficulty' => 'beginner',
            'category' => 'Kekuatan',
            'required_tools' => $tools,
            'contraindicated' => [],
            'duration_seconds' => 45,
            'reps_default' => 12,
            'sets_default' => 3,
            'is_active' => true,
        ], $overrides));
    }

    public function test_guest_cannot_toggle_favorite(): void
    {
        $exercise = $this->makeExercise('Wall Push-up', ['Tanpa Alat (Bodyweight)']);

        $this->post(route('exercises.favorite', $exercise))->assertRedirect(route('login'));
        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_user_can_toggle_favorite_and_see_state_in_catalog_and_detail(): void
    {
        $user = $this->createActiveUser();
        $favoriteExercise = $this->makeExercise('Wall Push-up', ['Tanpa Alat (Bodyweight)']);
        $otherExercise = $this->makeExercise('Glute Bridge', ['Tanpa Alat (Bodyweight)']);

        $this->actingAs($user)
            ->from(route('exercises.index'))
            ->post(route('exercises.favorite', $favoriteExercise))
            ->assertRedirect(route('exercises.index'))
            ->assertSessionHas('success', 'Gerakan ditambahkan ke favorit.');

        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'exercise_id' => $favoriteExercise->id,
        ]);

        $this->actingAs($user)->get(route('exercises.index'))
            ->assertOk()
            ->assertSee('Sesuai Alat Saya')
            ->assertSee('Favorit Saya')
            ->assertSee('Hapus dari favorit: Wall Push-up', false)
            ->assertSee('Tambahkan ke favorit: Glute Bridge', false)
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('aria-pressed="false"', false);

        $this->actingAs($user)->get(route('exercises.show', $favoriteExercise))
            ->assertOk()
            ->assertSee('Tersimpan di Favorit')
            ->assertSee('aria-pressed="true"', false);

        $this->actingAs($user)->get(route('exercises.show', $otherExercise))
            ->assertOk()
            ->assertSee('aria-pressed="false"', false);

        $this->actingAs($user)
            ->from(route('exercises.show', $favoriteExercise))
            ->post(route('exercises.favorite', $favoriteExercise))
            ->assertRedirect(route('exercises.show', $favoriteExercise))
            ->assertSessionHas('success', 'Gerakan dihapus dari favorit.');

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'exercise_id' => $favoriteExercise->id,
        ]);
    }

    public function test_favorite_filter_only_shows_favorited_exercises_and_has_empty_state(): void
    {
        $user = $this->createActiveUser();
        $favoriteExercise = $this->makeExercise('Wall Push-up', ['Tanpa Alat (Bodyweight)']);
        $this->makeExercise('Glute Bridge', ['Tanpa Alat (Bodyweight)']);

        $user->favoriteExercises()->attach($favoriteExercise->id);

        $this->actingAs($user)->get(route('exercises.index', ['favorite' => 1]))
            ->assertOk()
            ->assertSee('Wall Push-up')
            ->assertDontSee('Glute Bridge')
            ->assertSee('Favorit Saya');

        $newUser = $this->createActiveUser();

        $this->actingAs($newUser)->get(route('exercises.index', ['favorite' => 1]))
            ->assertOk()
            ->assertSee('Belum ada gerakan favorit')
            ->assertDontSee('Wall Push-up');
    }

    public function test_suitable_filter_only_shows_exercises_matching_user_tools(): void
    {
        $user = $this->createActiveUser(['Dumbbell Ringan (1-3 kg)', 'Matras Olahraga']);

        $this->makeExercise('Wall Push-up', ['Tanpa Alat (Bodyweight)']);
        $this->makeExercise('Dumbbell Shoulder Press', ['Dumbbell Ringan (1-3 kg)'], ['primary_muscle' => 'Bahu & Lengan']);
        $this->makeExercise('Plank Matras', ['Matras Olahraga'], ['primary_muscle' => 'Perut & Core']);
        $this->makeExercise('Resistance Band Row', ['Resistance Band']);
        $this->makeExercise('Pull-up', ['Gym Lengkap']);

        $this->actingAs($user)->get(route('exercises.index', ['suitable' => 1]))
            ->assertOk()
            ->assertSee('Wall Push-up')
            ->assertSee('Dumbbell Shoulder Press')
            ->assertSee('Plank Matras')
            ->assertDontSee('Resistance Band Row')
            ->assertDontSee('Pull-up')
            ->assertSee('Alat saya:', false);

        // Filter alat tetap bisa digabung dengan filter lain.
        $this->actingAs($user)->get(route('exercises.index', ['suitable' => 1, 'muscle' => 'Bahu & Lengan']))
            ->assertOk()
            ->assertSee('Dumbbell Shoulder Press')
            ->assertDontSee('Wall Push-up')
            ->assertDontSee('Plank Matras');

        // Pengguna dengan gym lengkap bisa melihat semua gerakan.
        $gymUser = $this->createActiveUser(['Gym Lengkap']);

        $this->actingAs($gymUser)->get(route('exercises.index', ['suitable' => 1]))
            ->assertOk()
            ->assertSee('Wall Push-up')
            ->assertSee('Dumbbell Shoulder Press')
            ->assertSee('Plank Matras')
            ->assertSee('Resistance Band Row')
            ->assertSee('Pull-up');

        // Pengguna aktif tanpa profil dianggap bertubuh bodyweight.
        $plainUser = $this->createActiveUser([], false);

        $this->actingAs($plainUser)->get(route('exercises.index', ['suitable' => 1]))
            ->assertOk()
            ->assertSee('Wall Push-up')
            ->assertDontSee('Dumbbell Shoulder Press')
            ->assertDontSee('Resistance Band Row');
    }

    public function test_suitable_filter_empty_state_offers_profile_link(): void
    {
        $user = $this->createActiveUser(['Kursi Kokoh']);
        $this->makeExercise('Pull-up', ['Gym Lengkap']);

        $this->actingAs($user)->get(route('exercises.index', ['suitable' => 1]))
            ->assertOk()
            ->assertSee('Gerakan tidak ditemukan')
            ->assertSee('Atur Alat di Profil');
    }

    public function test_recommendations_page_shows_favorite_button_for_safe_exercises(): void
    {
        $user = $this->createActiveUser();
        $exercise = $this->makeExercise('Wall Push-up', ['Tanpa Alat (Bodyweight)']);

        $this->actingAs($user)->get(route('recommendations'))
            ->assertOk()
            ->assertSee('Tambahkan ke favorit: Wall Push-up', false)
            ->assertSee(route('exercises.favorite', $exercise), false);

        $user->favoriteExercises()->attach($exercise->id);

        $this->actingAs($user)->get(route('recommendations'))
            ->assertOk()
            ->assertSee('Hapus dari favorit: Wall Push-up', false)
            ->assertSee('aria-pressed="true"', false);
    }

    public function test_preview_pages_show_favorite_and_suitable_filters(): void
    {
        $this->app['env'] = 'local';

        if (! app()->routesAreCached()) {
            Route::middleware('web')->group(function () {
                require base_path('routes/preview.php');
            });
        }

        $this->get('/_preview/exercises')
            ->assertOk()
            ->assertSee('Sesuai Alat Saya')
            ->assertSee('Favorit Saya')
            ->assertSee('Hapus dari favorit: Wall Push-up', false)
            ->assertSee('Tambahkan ke favorit: Glute Bridge', false);

        $this->get('/_preview/exercises?favorite=1')
            ->assertOk()
            ->assertSee('Wall Push-up')
            ->assertDontSee('Glute Bridge');

        $this->get('/_preview/exercises?suitable=1')
            ->assertOk()
            ->assertSee('Wall Push-up')
            ->assertSee('Dumbbell Shoulder Press')
            ->assertSee('Plank Matras')
            ->assertDontSee('Pull-up')
            ->assertDontSee('Resistance Band Row');

        $this->get('/_preview/exercises/show')
            ->assertOk()
            ->assertSee('Tersimpan di Favorit')
            ->assertSee('aria-pressed="true"', false);

        $this->get('/_preview/recommendations')
            ->assertOk()
            ->assertSee('Hapus dari favorit: Wall Push-up', false);
    }
}
