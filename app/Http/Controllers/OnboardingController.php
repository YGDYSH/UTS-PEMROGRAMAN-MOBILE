<?php

namespace App\Http\Controllers;

use App\Http\Requests\OnboardingStoreRequest;
use App\Models\BodyLog;
use App\Models\Equipment;
use App\Models\JointCondition;
use App\Models\UserProfile;
use App\Services\BmiService;
use App\Services\RecommendationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    /**
     * Display the 4-step onboarding wizard.
     */
    public function show(): View
    {
        $equipment = [];
        $conditions = [];

        try {
            $equipment = Equipment::all()->pluck('name')->all();
            $conditions = JointCondition::all()->pluck('name')->all();
        } catch (\Throwable $e) {
            // DB fallback jika migrasi belum dijalankan
        }

        if (empty($equipment)) {
            $equipment = [
                'Tanpa Alat (Bodyweight)',
                'Dumbbell Ringan (1-3 kg)',
                'Matras Olahraga',
                'Resistance Band',
                'Kursi Kokoh',
                'Gym Lengkap',
            ];
        }

        if (empty($conditions)) {
            $conditions = [
                'Bebas Tekanan Lutut (Knee-Friendly)',
                'Ramah Punggung Bawah (Lower Back Safe)',
                'Ramah Pergelangan Tangan (Wrist Safe)',
                'Bebas Hentakan Tinggi (Low Impact)',
            ];
        }

        $viewName = view()->exists('onboarding') ? 'onboarding' : 'dashboard';
        return view($viewName, compact('equipment', 'conditions'));
    }

    /**
     * Store the completed onboarding data.
     */
    public function store(
        OnboardingStoreRequest $request,
        BmiService $bmiService,
        RecommendationService $recommendationService
    ): RedirectResponse {
        $user = $request->user();
        $validated = $request->validated();

        $birthDate = $validated['birth_date'] ?? null;
        if (!$birthDate && !empty($validated['age'])) {
            $birthDate = Carbon::now()->subYears((int) $validated['age'])->format('Y-m-d');
        }

        $profile = UserProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'gender' => $validated['gender'],
                'birth_date' => $birthDate,
                'height_cm' => $validated['height_cm'],
                'current_weight_kg' => $validated['current_weight_kg'],
                'target_weight_kg' => $validated['target_weight_kg'] ?? $validated['current_weight_kg'],
                'activity_level' => $validated['activity_level'],
                'fitness_level' => $validated['fitness_level'],
                'goal_type' => $validated['goal_type'],
                'target_weeks' => $validated['target_weeks'] ?? 8,
                'equipped_tools' => $validated['equipped_tools'] ?? ['Tanpa Alat'],
                'joint_conditions' => $validated['joint_conditions'] ?? [],
                'streak_count' => 1,
                'last_active_at' => now(),
            ]
        );

        // Catat bobot di riwayat BodyLog (aman jika user memperbarui data di hari yang sama)
        $bmiResult = $bmiService->calculate((float) $validated['current_weight_kg'], (float) $validated['height_cm']);
        $today = now()->toDateString();
        $existingLog = BodyLog::where('user_id', $user->id)
            ->whereDate('log_date', $today)
            ->first();

        if ($existingLog) {
            $existingLog->update([
                'weight_kg' => $validated['current_weight_kg'],
                'bmi_value' => $bmiResult['bmi'],
                'notes' => 'Penimbangan dari Onboarding BugarKu.',
            ]);
        } else {
            BodyLog::create([
                'user_id' => $user->id,
                'weight_kg' => $validated['current_weight_kg'],
                'bmi_value' => $bmiResult['bmi'],
                'log_date' => $today,
                'notes' => 'Penimbangan dari Onboarding BugarKu.',
            ]);
        }

        return redirect()->route('dashboard')->with('success', 'Profil kebugaran Anda berhasil disimpan! Mari mulai langkah sehat pertamamu.');
    }
}
