<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class SocialAuthTest extends TestCase
{
    use RefreshDatabase;

    private function configureGoogle(): void
    {
        config([
            'services.google.client_id' => 'test-google-client-id',
            'services.google.client_secret' => 'test-google-client-secret',
            'services.google.redirect' => 'http://localhost:8000/auth/google/callback',
        ]);
    }

    private function fakeGoogleUser(array $overrides = []): void
    {
        Socialite::fake('google', SocialiteUser::fake(array_merge([
            'id' => 'google-user-123',
            'nickname' => 'siti',
            'name' => 'Siti Aminah',
            'email' => 'siti.aminah@example.com',
        ], $overrides)));
    }

    public function test_google_redirect_sends_user_to_google_with_configured_callback(): void
    {
        $this->configureGoogle();

        $response = $this->get(route('social.redirect', ['provider' => 'google']));

        $response->assertRedirect();

        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/auth?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertSame('test-google-client-id', $query['client_id'] ?? null);
        $this->assertSame('http://localhost:8000/auth/google/callback', $query['redirect_uri'] ?? null);
        $this->assertSame('openid profile email', $query['scope'] ?? null);
        $this->assertNotEmpty($query['state'] ?? null);
        $response->assertSessionHas('state', $query['state']);
    }

    public function test_new_google_user_is_created_logged_in_and_redirected_to_dashboard(): void
    {
        $this->configureGoogle();
        $this->fakeGoogleUser([
            'email' => 'Siti.Aminah@Example.COM',
        ]);

        $response = $this->get(route('social.callback', ['provider' => 'google']));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'siti.aminah@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('Siti Aminah', $user->name);
        $this->assertNull($user->password);
        $this->assertSame('user', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => 'google-user-123',
        ]);
    }

    public function test_existing_google_account_logs_in_without_creating_duplicate_user(): void
    {
        $this->configureGoogle();

        $user = User::factory()->create([
            'name' => 'Siti Lama',
            'email' => 'siti.lama@example.com',
            'password' => null,
        ]);

        SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => 'google-user-123',
        ]);

        $this->fakeGoogleUser([
            'email' => 'email.baru@example.com',
            'name' => 'Siti Baru',
        ]);

        $response = $this->get(route('social.callback', ['provider' => 'google']));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user->fresh());
        $this->assertSame(1, User::count());
        $this->assertSame(1, SocialAccount::count());
        $this->assertDatabaseMissing('users', [
            'email' => 'email.baru@example.com',
        ]);
    }

    public function test_existing_email_is_not_auto_linked_and_requires_password_login(): void
    {
        $this->configureGoogle();

        $existingUser = User::factory()->create([
            'email' => 'Siti.Aminah@Example.com',
        ]);

        $this->fakeGoogleUser([
            'email' => 'siti.aminah@example.com',
        ]);

        $response = $this->get(route('social.callback', ['provider' => 'google']));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $response->assertSessionHas('error');
        $this->assertStringContainsString('sudah terdaftar', (string) session('error'));

        $this->assertSame(1, User::count());
        $this->assertSame(0, SocialAccount::where('user_id', $existingUser->id)->count());
    }

    public function test_inactive_linked_user_cannot_login_with_google(): void
    {
        $this->configureGoogle();

        $user = User::factory()->create([
            'is_active' => false,
            'password' => null,
        ]);

        SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => 'google-user-123',
        ]);

        $this->fakeGoogleUser(['email' => $user->email]);

        $response = $this->get(route('social.callback', ['provider' => 'google']));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $response->assertSessionHas('error');
        $this->assertStringContainsString('dinonaktifkan', (string) session('error'));
    }

    public function test_google_callback_rejects_missing_email(): void
    {
        $this->configureGoogle();
        $this->fakeGoogleUser(['email' => null]);

        $response = $this->get(route('social.callback', ['provider' => 'google']));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Email', (string) session('error'));
        $this->assertSame(0, User::count());
        $this->assertSame(0, SocialAccount::count());
    }

    public function test_google_callback_rejects_blank_provider_id(): void
    {
        $this->configureGoogle();
        $this->fakeGoogleUser(['id' => '']);

        $response = $this->get(route('social.callback', ['provider' => 'google']));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $response->assertSessionHas('error');
        $this->assertSame(0, User::count());
    }

    public function test_google_callback_handles_access_denied(): void
    {
        $response = $this->get(route('social.callback', [
            'provider' => 'google',
            'error' => 'access_denied',
        ]));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $response->assertSessionHas('error');
        $this->assertStringContainsString('dibatalkan', (string) session('error'));
    }

    public function test_google_callback_handles_invalid_state(): void
    {
        $this->configureGoogle();

        Socialite::fake('google', function () {
            throw new InvalidStateException;
        });

        $response = $this->get(route('social.callback', ['provider' => 'google']));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $response->assertSessionHas('error');
        $this->assertStringContainsString('tidak valid atau kedaluwarsa', (string) session('error'));
    }

    public function test_google_login_is_rejected_when_configuration_is_missing(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
            'services.google.redirect' => null,
        ]);

        $this->get(route('social.redirect', ['provider' => 'google']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->get(route('social.callback', ['provider' => 'google']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_only_enabled_providers_are_accepted(): void
    {
        $this->get('/auth/github/redirect')->assertNotFound();
        $this->get('/auth/github/callback')->assertNotFound();
        $this->get('/auth/facebook/redirect')->assertNotFound();
        $this->get('/auth/facebook/callback')->assertNotFound();
    }

    public function test_social_only_user_profile_shows_password_help_and_hides_password_forms(): void
    {
        $user = User::factory()->create([
            'email' => 'siti.google@example.com',
            'password' => null,
        ]);

        SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => 'google-user-123',
        ]);

        $this->actingAs($user)
            ->get('/profile?tab=akun')
            ->assertOk()
            ->assertSee('Akun ini masuk lewat Google')
            ->assertSee('belum memiliki kata sandi')
            ->assertSee('Atur kata sandi lewat Lupa Password')
            ->assertDontSee('/profile/password', false)
            ->assertDontSee('Perbarui Kata Sandi')
            ->assertDontSee('Hapus Akun Saya');
    }

    public function test_forgot_password_page_prefills_email_from_query_string(): void
    {
        $this->get('/forgot-password?email=siti.google@example.com')
            ->assertOk()
            ->assertSee('value="siti.google@example.com"', false);
    }

    public function test_social_only_user_cannot_update_password_directly(): void
    {
        $user = User::factory()->create(['password' => null]);

        SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => 'google-user-123',
        ]);

        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile/password', [
                'current_password' => '',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors('current_password');

        $this->assertNull($user->fresh()->password);
    }

    public function test_social_only_user_cannot_delete_account_directly(): void
    {
        $user = User::factory()->create(['password' => null]);

        SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => 'google-user-123',
        ]);

        $this->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'any-password',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertNotNull($user->fresh());
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
        ]);
    }

    public function test_social_only_user_can_set_password_via_password_reset(): void
    {
        $user = User::factory()->create([
            'email' => 'siti.google@example.com',
            'password' => null,
        ]);

        SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => 'google-user-123',
        ]);

        $token = Password::broker()->createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));

        $this->actingAs($user->fresh())
            ->get('/profile?tab=akun')
            ->assertOk()
            ->assertSee('Perbarui Kata Sandi')
            ->assertDontSee('Atur kata sandi lewat Lupa Password');
    }
}
