<?php

namespace Tests\Feature\Auth;

use App\Models\PasswordResetCode;
use App\Models\SocialAccount;
use App\Models\User;
use App\Notifications\PasswordResetCodeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_page_renders_three_step_otp_flow(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Pemulihan Akun')
            ->assertSee('Kirim Kode Verifikasi')
            ->assertSee('Langkah reset kata sandi')
            ->assertSeeInOrder(['Email', 'Kode', 'Password']);
    }

    public function test_otp_code_is_sent_for_registered_email(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'siti@example.com']);
        $code = $this->requestOtpCode($user);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertDatabaseCount('password_reset_codes', 1);
        $this->assertDatabaseMissing('password_reset_codes', ['code_hash' => $code]);
        $this->assertDatabaseCount('password_reset_tokens', 0);
        Notification::assertSentToTimes($user, PasswordResetCodeNotification::class, 1);
    }

    public function test_unknown_email_is_rejected_without_sending_code(): void
    {
        Notification::fake();

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'tidak-ada@example.com'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHasErrors([
                'email' => 'Email tersebut tidak terdaftar di BugarKu. Periksa kembali atau daftar terlebih dahulu.',
            ]);

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_codes', 0);
    }

    public function test_inactive_user_cannot_request_reset_code(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'nonaktif@example.com',
            'is_active' => false,
        ]);

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect('/forgot-password')
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_codes', 0);
    }

    public function test_verify_screen_requires_valid_email_query(): void
    {
        $this->get('/forgot-password/verify')
            ->assertRedirect(route('password.request'));

        $this->get('/forgot-password/verify?email=bukan-email')
            ->assertRedirect(route('password.request'));
    }

    public function test_verify_screen_renders_email_and_code_input(): void
    {
        $this->get('/forgot-password/verify?email=siti@example.com')
            ->assertOk()
            ->assertSee('Cek Emailmu')
            ->assertSee('siti@example.com')
            ->assertSee('Kode Verifikasi')
            ->assertSee('Verifikasi Kode')
            ->assertSee('Kirim Ulang Kode');
    }

    public function test_social_only_user_can_set_password_after_valid_otp(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'siti.google@example.com',
            'password' => null,
        ]);

        SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => 'google-user-123',
        ]);

        $code = $this->requestOtpCode($user);

        $verifyResponse = $this->post('/forgot-password/verify', [
            'email' => $user->email,
            'code' => $code,
        ]);

        $verifyResponse
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $location = (string) $verifyResponse->headers->get('Location');
        $this->assertStringContainsString('/reset-password/', $location);

        $token = basename((string) parse_url($location, PHP_URL_PATH));
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame($user->email, $query['email'] ?? null);

        $this->get($location)
            ->assertOk()
            ->assertSee('Buat Password Baru')
            ->assertSee('id="password-strength"', false)
            ->assertSee($user->email);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $query['email'],
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Password berhasil diperbarui. Silakan masuk dengan password baru.');

        $this->assertTrue(Hash::check('PasswordBaru123', $user->fresh()->password));
        $this->assertNotNull(PasswordResetCode::first()->consumed_at);
    }

    public function test_invalid_reset_token_shows_indonesian_error(): void
    {
        $user = User::factory()->create(['email' => 'siti@example.com']);

        $this->from('/reset-password/token-tidak-valid')
            ->post('/reset-password', [
                'token' => 'token-tidak-valid',
                'email' => $user->email,
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ])
            ->assertSessionHasErrors([
                'email' => 'Tautan reset password sudah tidak valid atau kedaluwarsa. Silakan minta kode verifikasi baru.',
            ]);
    }

    public function test_used_otp_cannot_be_reused(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'siti@example.com']);
        $code = $this->requestOtpCode($user);

        $this->post('/forgot-password/verify', [
            'email' => $user->email,
            'code' => $code,
        ])->assertSessionHasNoErrors();

        $this->from('/forgot-password/verify?email='.$user->email)
            ->post('/forgot-password/verify', [
                'email' => $user->email,
                'code' => $code,
            ])
            ->assertRedirect('/forgot-password/verify?email='.$user->email)
            ->assertSessionHasErrors([
                'code' => 'Kode verifikasi tidak ditemukan atau sudah digunakan. Minta kode verifikasi baru.',
            ]);
    }

    public function test_incorrect_otp_is_counted_and_limited_to_five_attempts(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'siti@example.com']);
        $code = $this->requestOtpCode($user);
        $wrongCode = $code === '000000' ? '111111' : '000000';

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $remaining = 5 - $attempt;

            $this->from('/forgot-password/verify?email='.$user->email)
                ->post('/forgot-password/verify', [
                    'email' => $user->email,
                    'code' => $wrongCode,
                ])
                ->assertSessionHasErrors([
                    'code' => 'Kode verifikasi salah. Sisa percobaan: '.$remaining.'.',
                ]);

            $this->assertSame($attempt, PasswordResetCode::first()->attempts);
        }

        $this->from('/forgot-password/verify?email='.$user->email)
            ->post('/forgot-password/verify', [
                'email' => $user->email,
                'code' => $wrongCode,
            ])
            ->assertSessionHasErrors([
                'code' => 'Terlalu banyak percobaan. Minta kode verifikasi baru.',
            ]);

        $this->assertSame(5, PasswordResetCode::first()->attempts);

        $this->from('/forgot-password/verify?email='.$user->email)
            ->post('/forgot-password/verify', [
                'email' => $user->email,
                'code' => $code,
            ])
            ->assertSessionHasErrors([
                'code' => 'Terlalu banyak percobaan. Minta kode verifikasi baru.',
            ]);

        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_expired_otp_is_rejected(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'siti@example.com']);
        $code = $this->requestOtpCode($user);

        $this->travel(11)->minutes();

        $this->from('/forgot-password/verify?email='.$user->email)
            ->post('/forgot-password/verify', [
                'email' => $user->email,
                'code' => $code,
            ])
            ->assertSessionHasErrors([
                'code' => 'Kode verifikasi sudah kedaluwarsa. Minta kode verifikasi baru.',
            ]);

        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_resend_is_throttled_then_invalidates_previous_otp(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'siti@example.com']);
        $firstCode = $this->requestOtpCode($user);

        $this->from('/forgot-password/verify?email='.$user->email)
            ->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasErrors('email');

        Notification::assertSentToTimes($user, PasswordResetCodeNotification::class, 1);

        $this->travel(61)->seconds();

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('password.verify', ['email' => $user->email]));

        Notification::assertSentToTimes($user, PasswordResetCodeNotification::class, 2);

        $secondCode = Notification::sent($user, PasswordResetCodeNotification::class)->last()->code;
        $this->assertNotSame($firstCode, $secondCode);

        $this->from('/forgot-password/verify?email='.$user->email)
            ->post('/forgot-password/verify', [
                'email' => $user->email,
                'code' => $firstCode,
            ])
            ->assertSessionHasErrors('code');

        $this->post('/forgot-password/verify', [
            'email' => $user->email,
            'code' => $secondCode,
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }

    public function test_verify_requires_six_digit_numeric_code(): void
    {
        $user = User::factory()->create(['email' => 'siti@example.com']);

        $this->from('/forgot-password/verify?email='.$user->email)
            ->post('/forgot-password/verify', [
                'email' => $user->email,
                'code' => '12ab',
            ])
            ->assertSessionHasErrors([
                'code' => 'Kode verifikasi harus terdiri dari 6 digit angka.',
            ]);
    }

    private function requestOtpCode(User $user): string
    {
        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('password.verify', ['email' => $user->email]));

        $notification = Notification::sent($user, PasswordResetCodeNotification::class)->last();

        $this->assertNotNull($notification);

        return $notification->code;
    }
}
