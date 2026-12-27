<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PasswordResetCode;
use App\Models\User;
use App\Notifications\PasswordResetCodeNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PasswordResetLinkController extends Controller
{
    private const OTP_EXPIRES_MINUTES = 10;

    private const OTP_MAX_ATTEMPTS = 5;

    private const OTP_COOLDOWN_SECONDS = 60;

    /**
     * Tampilkan formulir permintaan kode verifikasi reset password.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Validasi email terdaftar lalu kirim kode verifikasi OTP 6 digit.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = Str::lower(trim($validated['email']));
        $user = $this->findUserByEmail($email);

        if (! $user) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Email tersebut tidak terdaftar di BugarKu. Periksa kembali atau daftar terlebih dahulu.',
                ]);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Akun dengan email ini sedang dinonaktifkan. Hubungi admin BugarKu untuk bantuan.',
                ]);
        }

        $cooldownKey = 'password-reset-otp:cooldown:'.$user->id;
        $sentAt = Cache::get($cooldownKey);

        if ($sentAt !== null) {
            $remaining = (int) $sentAt + self::OTP_COOLDOWN_SECONDS - now()->timestamp;

            if ($remaining > 0) {
                return back()
                    ->withInput($request->only('email'))
                    ->withErrors([
                        'email' => 'Kode baru bisa diminta lagi dalam '.$remaining.' detik.',
                    ]);
            }

            Cache::forget($cooldownKey);
        }

        // Kode lama yang belum terpakai tidak berlaku lagi setelah kode baru diminta.
        PasswordResetCode::where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $resetCode = PasswordResetCode::create([
            'user_id' => $user->id,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::OTP_EXPIRES_MINUTES),
        ]);

        try {
            $user->notify(new PasswordResetCodeNotification($code, self::OTP_EXPIRES_MINUTES));
        } catch (Throwable $e) {
            Log::error('Gagal mengirim kode verifikasi reset password.', [
                'user_id' => $user->id,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            $resetCode->delete();

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Gagal mengirim email kode verifikasi. Coba lagi beberapa saat lagi.',
                ]);
        }

        Cache::put(
            $cooldownKey,
            now()->timestamp,
            now()->addSeconds(self::OTP_COOLDOWN_SECONDS)
        );

        return redirect()
            ->route('password.verify', ['email' => $user->email])
            ->with('status', 'Kode verifikasi 6 digit sudah dikirim ke '.$user->email.'. Periksa inbox atau folder spam.');
    }

    /**
     * Tampilkan halaman input kode verifikasi.
     */
    public function showVerify(Request $request): View|RedirectResponse
    {
        $email = trim((string) $request->query('email', ''));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->route('password.request');
        }

        return view('auth.verify-reset-code', [
            'email' => $email,
        ]);
    }

    /**
     * Cocokkan kode verifikasi lalu arahkan ke formulir password baru.
     *
     * @throws ValidationException
     */
    public function verify(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'digits:6'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'code.required' => 'Kode verifikasi wajib diisi.',
            'code.digits' => 'Kode verifikasi harus terdiri dari 6 digit angka.',
        ]);

        $email = Str::lower(trim($validated['email']));
        $user = $this->findUserByEmail($email);

        if (! $user || ! $user->is_active) {
            return redirect()
                ->route('password.request')
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Email tidak ditemukan atau akun sedang dinonaktifkan. Minta kode verifikasi baru.',
                ]);
        }

        $record = PasswordResetCode::where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if (! $record) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'code' => 'Kode verifikasi tidak ditemukan atau sudah digunakan. Minta kode verifikasi baru.',
                ]);
        }

        if ($record->expires_at->isPast()) {
            $record->update(['consumed_at' => now()]);

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'code' => 'Kode verifikasi sudah kedaluwarsa. Minta kode verifikasi baru.',
                ]);
        }

        if ($record->attempts >= self::OTP_MAX_ATTEMPTS) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'code' => 'Terlalu banyak percobaan. Minta kode verifikasi baru.',
                ]);
        }

        if (! Hash::check($validated['code'], $record->code_hash)) {
            $record->forceFill(['attempts' => $record->attempts + 1])->save();
            $remaining = self::OTP_MAX_ATTEMPTS - $record->attempts;

            $message = $remaining > 0
                ? 'Kode verifikasi salah. Sisa percobaan: '.$remaining.'.'
                : 'Terlalu banyak percobaan. Minta kode verifikasi baru.';

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['code' => $message]);
        }

        PasswordResetCode::where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $token = Password::broker()->createToken($user);

        return redirect()->route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]);
    }

    private function findUserByEmail(string $email): ?User
    {
        return User::query()
            ->whereRaw('LOWER(email) = ?', [Str::lower($email)])
            ->first();
    }
}
