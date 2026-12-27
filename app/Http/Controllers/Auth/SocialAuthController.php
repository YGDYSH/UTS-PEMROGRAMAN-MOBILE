<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Exceptions\DriverMissingConfigurationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Throwable;

class SocialAuthController extends Controller
{
    /**
     * Provider yang diaktifkan. Tambahkan 'github' di sini (beserta config
     * services.github dan tombol UI) untuk mengaktifkan provider berikutnya.
     *
     * @var list<string>
     */
    public const PROVIDERS = ['google'];

    /**
     * @var array<string, string>
     */
    private const PROVIDER_LABELS = [
        'google' => 'Google',
        'github' => 'GitHub',
    ];

    /**
     * Redirect ke halaman login provider OAuth.
     */
    public function redirect(string $provider): RedirectResponse
    {
        $this->ensureProviderIsAllowed($provider);

        if (! $this->isConfigured($provider)) {
            return $this->failed(
                'Login dengan '.$this->label($provider).' belum dikonfigurasi. Hubungi pengelola aplikasi.'
            );
        }

        try {
            return Socialite::driver($provider)->redirect();
        } catch (DriverMissingConfigurationException) {
            return $this->failed(
                'Login dengan '.$this->label($provider).' belum dikonfigurasi. Hubungi pengelola aplikasi.'
            );
        } catch (Throwable $e) {
            Log::error('Gagal memulai login sosial.', [
                'provider' => $provider,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return $this->failed($this->genericFailureMessage($provider));
        }
    }

    /**
     * Tangani callback dari provider OAuth.
     */
    public function callback(Request $request, string $provider): RedirectResponse
    {
        $this->ensureProviderIsAllowed($provider);

        if ($request->filled('error')) {
            $message = $request->query('error') === 'access_denied'
                ? 'Login dengan '.$this->label($provider).' dibatalkan.'
                : 'Login dengan '.$this->label($provider).' gagal. Silakan coba lagi.';

            return $this->failed($message);
        }

        if (! $this->isConfigured($provider)) {
            return $this->failed(
                'Login dengan '.$this->label($provider).' belum dikonfigurasi. Hubungi pengelola aplikasi.'
            );
        }

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (InvalidStateException) {
            return $this->failed(
                'Sesi login '.$this->label($provider).' sudah tidak valid atau kedaluwarsa. Silakan coba lagi.'
            );
        } catch (DriverMissingConfigurationException) {
            return $this->failed(
                'Login dengan '.$this->label($provider).' belum dikonfigurasi. Hubungi pengelola aplikasi.'
            );
        } catch (Throwable $e) {
            Log::error('Callback login sosial gagal.', [
                'provider' => $provider,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return $this->failed($this->genericFailureMessage($provider));
        }

        $providerId = trim((string) $socialUser->getId());
        $email = Str::lower(trim((string) $socialUser->getEmail()));

        if ($providerId === '') {
            return $this->failed($this->genericFailureMessage($provider));
        }

        if ($email === '') {
            return $this->failed(
                'Email dari akun '.$this->label($provider).' tidak tersedia. Pastikan izin email diberikan, lalu coba lagi.'
            );
        }

        $socialAccount = SocialAccount::with('user')
            ->where('provider', $provider)
            ->where('provider_id', $providerId)
            ->first();

        if ($socialAccount) {
            $user = $socialAccount->user;

            if (! $user) {
                return $this->failed($this->genericFailureMessage($provider));
            }
        } else {
            // Jangan menautkan akun berdasarkan email saja. Minta user masuk
            // dengan password terlebih dahulu.
            $existingUser = User::whereRaw('LOWER(email) = ?', [$email])->first();

            if ($existingUser) {
                return $this->failed(
                    'Email ini sudah terdaftar. Silakan masuk menggunakan email dan kata sandi terlebih dahulu; login '.$this->label($provider).' tidak ditautkan otomatis.',
                    $email
                );
            }

            $name = trim((string) ($socialUser->getName() ?: $socialUser->getNickname()));

            try {
                $user = DB::transaction(function () use ($provider, $providerId, $email, $name) {
                    $user = User::create([
                        'name' => $name !== '' ? $name : 'Pengguna '.$this->label($provider),
                        'email' => $email,
                        'password' => null,
                        'role' => 'user',
                        'is_active' => true,
                    ]);

                    $user->forceFill([
                        'email_verified_at' => now(),
                    ])->save();

                    $user->socialAccounts()->create([
                        'provider' => $provider,
                        'provider_id' => $providerId,
                    ]);

                    return $user;
                });
            } catch (QueryException $e) {
                // Tangani dua callback bersamaan atau unique constraint.
                $socialAccount = SocialAccount::with('user')
                    ->where('provider', $provider)
                    ->where('provider_id', $providerId)
                    ->first();

                if ($socialAccount && $socialAccount->user) {
                    $user = $socialAccount->user;
                } elseif (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                    return $this->failed(
                        'Email ini sudah terdaftar. Silakan masuk menggunakan email dan kata sandi terlebih dahulu; login '.$this->label($provider).' tidak ditautkan otomatis.',
                        $email
                    );
                } else {
                    Log::error('Gagal membuat akun dari login sosial.', [
                        'provider' => $provider,
                        'exception' => $e::class,
                        'message' => $e->getMessage(),
                    ]);

                    return $this->failed($this->genericFailureMessage($provider));
                }
            }
        }

        if (! $user->is_active) {
            return $this->failed('Akun kamu sedang dinonaktifkan. Hubungi admin BugarKu untuk bantuan.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        $redirectTo = $user->isAdmin()
            ? route('admin.dashboard', absolute: false)
            : route('dashboard', absolute: false);

        return redirect()->intended($redirectTo);
    }

    private function ensureProviderIsAllowed(string $provider): void
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);
    }

    private function isConfigured(string $provider): bool
    {
        return filled(config("services.{$provider}.client_id"))
            && filled(config("services.{$provider}.client_secret"))
            && filled(config("services.{$provider}.redirect"));
    }

    private function label(string $provider): string
    {
        return self::PROVIDER_LABELS[$provider] ?? Str::headline($provider);
    }

    private function genericFailureMessage(string $provider): string
    {
        return 'Gagal masuk dengan '.$this->label($provider).'. Silakan coba lagi atau gunakan email dan kata sandi.';
    }

    private function failed(string $message, ?string $email = null): RedirectResponse
    {
        $response = redirect()->route('login')->with('error', $message);

        if ($email !== null) {
            $response->withInput(['email' => $email]);
        }

        return $response;
    }
}
