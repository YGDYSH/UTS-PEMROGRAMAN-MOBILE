<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\BodyLog;
use App\Models\Equipment;
use App\Models\JointCondition;
use App\Models\UserProfile;
use App\Services\BmiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile page (tabbed: Data Diri, Tujuan, Alat, Kondisi, Akun).
     */
    public function edit(Request $request, BmiService $bmiService): View
    {
        $user = $request->user();
        $user->load('profile', 'socialAccounts');
        $profile = $user->profile;

        // Data BMI terkini
        $bmiData = null;
        if ($profile && $profile->height_cm && $profile->current_weight_kg) {
            $bmiData = $bmiService->calculate(
                (float) $profile->current_weight_kg,
                (float) $profile->height_cm
            );
        }

        // Mini history BMI (4 catatan terakhir)
        $bodyLogs = collect();
        try {
            $bodyLogs = BodyLog::where('user_id', $user->id)
                ->latest('log_date')
                ->take(4)
                ->get();
        } catch (\Throwable $e) {}

        // Daftar peralatan dan kondisi dari database (atau fallback)
        $equipmentList = $this->getEquipmentList();
        $conditionsList = $this->getConditionsList();

        $viewName = view()->exists('profile.edit') ? 'profile.edit' : 'dashboard';
        return view($viewName, compact(
            'user', 'profile', 'bmiData', 'bodyLogs',
            'equipmentList', 'conditionsList'
        ));
    }

    /**
     * Update the user's basic profile information (name, email).
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')
            ->with('status', 'profile-updated')
            ->with('success', 'Informasi akun berhasil diperbarui.');
    }

    /**
     * Update the user's fitness goal and target.
     */
    public function updateGoal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'goal_type'         => ['required', 'string', 'in:lose_weight,build_muscle,stamina,maintain'],
            'target_weight_kg'  => ['nullable', 'numeric', 'min:20', 'max:300'],
            'target_weeks'      => ['nullable', 'integer', 'min:1', 'max:52'],
            'activity_level'    => ['nullable', 'string', 'in:sedentary,light,moderate,active'],
            'fitness_level'     => ['nullable', 'string', 'in:beginner,intermediate,advanced'],
        ]);

        $profile = UserProfile::updateOrCreate(
            ['user_id' => $request->user()->id],
            $validated
        );

        return Redirect::route('profile.edit')->with('success', 'Tujuan & target kebugaran berhasil diperbarui.');
    }

    /**
     * Update the user's available equipment.
     */
    public function updateEquipment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'equipped_tools'   => ['nullable', 'array'],
            'equipped_tools.*' => ['string'],
        ]);

        $profile = UserProfile::updateOrCreate(
            ['user_id' => $request->user()->id],
            ['equipped_tools' => $validated['equipped_tools'] ?? ['Tanpa Alat']]
        );

        return Redirect::route('profile.edit')->with('success', 'Daftar peralatan berhasil diperbarui.');
    }

    /**
     * Update the user's joint/health conditions.
     */
    public function updateConditions(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'joint_conditions'   => ['nullable', 'array'],
            'joint_conditions.*' => ['string'],
        ]);

        $profile = UserProfile::updateOrCreate(
            ['user_id' => $request->user()->id],
            ['joint_conditions' => $validated['joint_conditions'] ?? []]
        );

        return Redirect::route('profile.edit')->with('success', 'Kondisi tubuh berhasil diperbarui.');
    }

    /**
     * Update the user's password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        if (! $request->user()->hasPassword()) {
            throw ValidationException::withMessages([
                'current_password' => 'Akun ini belum memiliki kata sandi. Gunakan fitur Lupa Password untuk mengaturnya terlebih dahulu.',
            ]);
        }

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return Redirect::route('profile.edit')->with('success', 'Kata sandi berhasil diubah.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        if (! $request->user()->hasPassword()) {
            throw ValidationException::withMessages([
                'password' => 'Akun ini belum memiliki kata sandi. Gunakan fitur Lupa Password untuk mengaturnya sebelum menghapus akun.',
            ])->errorBag('userDeletion');
        }

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        // Hapus data terkait
        try {
            $user->profile()?->delete();
            $user->socialAccounts()->delete();
            $user->bodyLogs()->delete();
            $user->workoutLogs()->delete();
            foreach ($user->workoutPlans as $plan) {
                $plan->items()->delete();
                $plan->delete();
            }
        } catch (\Throwable $e) {
            // Jika tabel relasi belum di-migrate
        }

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    // ─────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────

    private function getEquipmentList(): array
    {
        try {
            $list = Equipment::pluck('name')->all();
            if (!empty($list)) return $list;
        } catch (\Throwable $e) {}

        return [
            'Tanpa Alat (Bodyweight)',
            'Dumbbell Ringan (1-3 kg)',
            'Matras Olahraga',
            'Resistance Band',
            'Kursi Kokoh',
            'Gym Lengkap',
        ];
    }

    private function getConditionsList(): array
    {
        try {
            $list = JointCondition::pluck('name')->all();
            if (!empty($list)) return $list;
        } catch (\Throwable $e) {}

        return [
            'Bebas Tekanan Lutut (Knee-Friendly)',
            'Ramah Punggung Bawah (Lower Back Safe)',
            'Ramah Pergelangan Tangan (Wrist Safe)',
            'Bebas Hentakan Tinggi (Low Impact)',
        ];
    }
}
