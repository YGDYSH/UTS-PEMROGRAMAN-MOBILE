<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_page_renders_successfully(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_auth_pages_render_hero_image(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('images/auth/auth-hero.jpg', false)
            ->assertDontSee('id="password-error"', false);

        $this->get('/register')
            ->assertStatus(200)
            ->assertSee('images/auth/auth-hero.jpg', false)
            ->assertDontSee('id="password-error"', false);
    }

    public function test_ui_preview_page_renders_in_local_environment(): void
    {
        $this->app['env'] = 'local';

        // routes/preview.php dimuat oleh routes/web.php (dengan middleware 'web') saat APP_ENV=local
        if (! app()->routesAreCached()) {
            \Illuminate\Support\Facades\Route::middleware('web')->group(function () {
                require base_path('routes/preview.php');
            });
        }

        $response = $this->get('/_preview/ui');

        $response->assertStatus(200);
    }

    public function test_inactive_user_cannot_access_authenticated_routes(): void
    {
        $user = User::factory()->create([
            'is_active' => false,
        ]);

        $response = $this->actingAs($user)->get('/profile');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_without_onboarding_is_redirected_from_dashboard_to_onboarding(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertRedirect(route('onboarding.show'));
    }

    public function test_user_with_completed_onboarding_can_render_dashboard(): void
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

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
    }
}
