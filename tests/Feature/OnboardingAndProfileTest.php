<?php

namespace Tests\Feature;

use App\Models\BodyLog;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OnboardingAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_onboarding_show_provides_equipment_including_gym_lengkap_and_conditions(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $response = $this->actingAs($user)->get(route('onboarding.show'));

        $response->assertStatus(200);
        $response->assertViewHas('equipment', function (array $equipment) {
            return in_array('Gym Lengkap', $equipment, true);
        });
        $response->assertViewHas('conditions');
    }

    public function test_onboarding_store_creates_profile_and_allows_same_day_update(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $payload = [
            'gender' => 'pria',
            'birth_date' => '2000-05-10',
            'height_cm' => 172,
            'current_weight_kg' => 68,
            'activity_level' => 'moderate',
            'fitness_level' => 'beginner',
            'goal_type' => 'lose_weight',
            'target_weight_kg' => 64,
            'target_weeks' => 8,
            'equipped_tools' => ['Tanpa Alat (Bodyweight)', 'Gym Lengkap'],
            'joint_conditions' => [],
        ];

        // Submit pertama
        $this->actingAs($user)
            ->post(route('onboarding.store'), $payload)
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('user_profiles', [
            'user_id' => $user->id,
            'height_cm' => 172,
            'current_weight_kg' => 68,
        ]);
        $this->assertSame(1, BodyLog::where('user_id', $user->id)->count());

        // Submit ulang di hari yang sama (mis. lewat tombol "Perbarui Data" di profil)
        $payload['current_weight_kg'] = 67.5;
        $this->actingAs($user)
            ->post(route('onboarding.store'), $payload)
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('user_profiles', [
            'user_id' => $user->id,
            'current_weight_kg' => 67.5,
        ]);
        $this->assertSame(1, BodyLog::where('user_id', $user->id)->count());
    }

    public function test_profile_tabs_can_update_goal_equipment_conditions_and_password(): void
    {
        $user = User::factory()->create([
            'is_active' => true,
            'password' => Hash::make('old-password-123'),
        ]);

        UserProfile::create([
            'user_id' => $user->id,
            'gender' => 'wanita',
            'height_cm' => 160,
            'current_weight_kg' => 58,
            'goal_type' => 'maintain',
        ]);

        $this->actingAs($user)->patch(route('profile.goal.update'), [
            'goal_type' => 'build_muscle',
            'target_weight_kg' => 60,
            'target_weeks' => 12,
            'activity_level' => 'active',
            'fitness_level' => 'intermediate',
        ])->assertRedirect(route('profile.edit'));

        $this->actingAs($user)->patch(route('profile.equipment.update'), [
            'equipped_tools' => ['Dumbbell Ringan (1-3 kg)', 'Gym Lengkap'],
        ])->assertRedirect(route('profile.edit'));

        $this->actingAs($user)->patch(route('profile.conditions.update'), [
            'joint_conditions' => ['Bebas Tekanan Lutut (Knee-Friendly)'],
        ])->assertRedirect(route('profile.edit'));

        $this->actingAs($user)->patch(route('profile.password.update'), [
            'current_password' => 'old-password-123',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('profile.edit'));

        $profile = $user->fresh()->profile;
        $this->assertSame('build_muscle', $profile->goal_type);
        $this->assertSame(['Dumbbell Ringan (1-3 kg)', 'Gym Lengkap'], $profile->equipped_tools);
        $this->assertSame(['Bebas Tekanan Lutut (Knee-Friendly)'], $profile->joint_conditions);
        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }
}
