<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExerciseCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveUserWithProfile(bool $withProfile = true): User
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
                'equipped_tools' => ['Tanpa Alat (Bodyweight)'],
                'joint_conditions' => [],
            ]);
        }

        return $user;
    }

    private function makeExercise(array $overrides = []): Exercise
    {
        return Exercise::create(array_merge([
            'name' => 'Cable Tricep Pushdown',
            'description' => 'Latihan isolasi otot trisep menggunakan mesin kabel.',
            'instructions' => "1. Siapkan alat kabel dengan posisi katrol atas.\n2. Berdiri tegak dan pegang handle.\n3. Dorong ke bawah hingga lengan lurus.",
            'primary_muscle' => 'Otot Trisep',
            'difficulty' => 'beginner',
            'category' => 'Kekuatan',
            'required_tools' => ['Mesin Kabel'],
            'contraindicated' => ['Nyeri Bahu Parah'],
            'duration_seconds' => 45,
            'reps_default' => 12,
            'sets_default' => 3,
            'image_path' => 'exercises/contoh-gerakan.jpg',
            'is_active' => true,
        ], $overrides));
    }

    public function test_guest_cannot_access_exercise_catalog_and_detail(): void
    {
        $exercise = $this->makeExercise();

        $this->get(route('exercises.index'))->assertRedirect(route('login'));
        $this->get(route('exercises.show', $exercise))->assertRedirect(route('login'));
    }

    public function test_every_active_user_can_view_complete_exercise_details(): void
    {
        $exercise = $this->makeExercise();
        $inactiveExercise = $this->makeExercise([
            'name' => 'Gerakan Lama',
            'is_active' => false,
        ]);

        // Pengguna aktif yang belum melengkapi onboarding tetap bisa mengakses detail.
        $user = $this->createActiveUserWithProfile(false);

        $this->actingAs($user)->get(route('exercises.index'))
            ->assertOk()
            ->assertSee('Semua Gerakan')
            ->assertSee('Cable Tricep Pushdown')
            ->assertSee('Gerakan Lama')
            ->assertSee(route('exercises.show', $exercise), false)
            ->assertSee(route('exercises.show', $inactiveExercise), false);

        $this->actingAs($user)->get(route('exercises.show', $exercise))
            ->assertOk()
            ->assertSee('Cable Tricep Pushdown')
            ->assertSee('Otot Trisep')
            ->assertSee('Latihan isolasi otot trisep menggunakan mesin kabel.')
            ->assertSee('Siapkan alat kabel dengan posisi katrol atas.')
            ->assertSee('Dorong ke bawah hingga lengan lurus.')
            ->assertSee('Mesin Kabel')
            ->assertSee('Nyeri Bahu Parah')
            ->assertSee('45 detik')
            ->assertSee('Kekuatan')
            ->assertSee(asset('storage/exercises/contoh-gerakan.jpg'), false);

        $this->actingAs($user)->get(route('exercises.show', $inactiveExercise))
            ->assertOk()
            ->assertSee('Gerakan Lama')
            ->assertSee('Nonaktif')
            ->assertSee('tidak ditampilkan di rekomendasi');
    }

    public function test_catalog_can_be_filtered_by_search_level_and_muscle(): void
    {
        $user = $this->createActiveUserWithProfile();

        $this->makeExercise();
        $this->makeExercise([
            'name' => 'Glute Bridge',
            'primary_muscle' => 'Panggul',
            'difficulty' => 'intermediate',
        ]);
        $this->makeExercise([
            'name' => 'Pull-up',
            'primary_muscle' => 'Punggung',
            'difficulty' => 'advanced',
        ]);

        $this->actingAs($user)->get(route('exercises.index', ['search' => 'Tricep']))
            ->assertOk()
            ->assertSee('Cable Tricep Pushdown')
            ->assertDontSee('Glute Bridge')
            ->assertDontSee('Pull-up');

        $this->actingAs($user)->get(route('exercises.index', ['level' => 'advanced']))
            ->assertOk()
            ->assertSee('Pull-up')
            ->assertDontSee('Cable Tricep Pushdown')
            ->assertDontSee('Glute Bridge');

        $this->actingAs($user)->get(route('exercises.index', ['muscle' => 'Panggul']))
            ->assertOk()
            ->assertSee('Glute Bridge')
            ->assertDontSee('Cable Tricep Pushdown')
            ->assertDontSee('Pull-up');

        $this->actingAs($user)->get(route('exercises.index', ['search' => 'Tidak Ada']))
            ->assertOk()
            ->assertSee('Gerakan tidak ditemukan');
    }
}
