<?php

namespace App\Services;

use App\Models\Exercise;
use App\Models\User;
use Illuminate\Support\Collection;

class RecommendationService
{
    /**
     * Filter exercises into safe and excluded sets according to equipment & joint conditions.
     *
     * @param iterable<Exercise>|Collection $exercises
     * @param array<string> $userTools
     * @param array<string> $userConditions
     * @return array{
     *     safe: Collection,
     *     excluded: Collection
     * }
     */
    public function filterSafeExercises(iterable|Collection $exercises, array $userTools = [], array $userConditions = []): array
    {
        $exercisesCollection = $exercises instanceof Collection ? $exercises : collect($exercises);

        $normalizedTools = collect($userTools)->map(fn($t) => strtolower(trim($t)))->all();
        $normalizedConditions = collect($userConditions)->map(fn($c) => strtolower(trim($c)))->all();

        $safe = collect();
        $excluded = collect();

        foreach ($exercisesCollection as $exercise) {
            $contraindications = collect($exercise->contraindicated ?? [])->map(fn($c) => strtolower(trim($c)));
            $requiredTools = collect($exercise->required_tools ?? [])->map(fn($t) => strtolower(trim($t)));

            // 1. Cek benturan kondisi sendi / cedera
            $conflictingConditions = $contraindications->filter(function ($cond) use ($normalizedConditions) {
                return in_array($cond, $normalizedConditions);
            });

            if ($conflictingConditions->isNotEmpty()) {
                $excludedItem = clone $exercise;
                $excludedItem->exclude_reason = 'Hindari: ' . ucfirst($conflictingConditions->first());
                $excludedItem->is_conflict = true;
                $excluded->push($excludedItem);
                continue;
            }

            // 2. Cek ketersediaan alat
            $missingTools = $requiredTools->reject(function ($tool) use ($normalizedTools) {
                // Alat 'tanpa alat' atau 'bodyweight' selalu terpenuhi
                if (in_array($tool, ['tanpa alat', 'bodyweight', 'none', ''])) {
                    return true;
                }
                return in_array($tool, $normalizedTools);
            });

            if ($missingTools->isNotEmpty()) {
                $excludedItem = clone $exercise;
                $excludedItem->exclude_reason = 'Butuh: ' . ucfirst($missingTools->first());
                $excludedItem->is_conflict = false;
                $excluded->push($excludedItem);
                continue;
            }

            $safeItem = clone $exercise;
            $safeItem->is_conflict = false;
            $safe->push($safeItem);
        }

        return [
            'safe' => $safe,
            'excluded' => $excluded,
        ];
    }

    /**
     * Generate an automated workout plan matching user goals and constraints.
     */
    public function generateAutoPlan(User $user, ?string $goalType = null, ?int $daysPerWeek = null): array
    {
        $profile = $user->profile;
        $goal = $goalType ?? $profile?->goal_type ?? 'lose_weight';
        $userTools = $profile?->equipped_tools ?? ['Tanpa Alat'];
        $userConditions = $profile?->joint_conditions ?? [];

        // Ambil latihan aktif dari database jika ada, atau fallback daftar standar
        $exercises = Exercise::active()->get();

        if ($exercises->isEmpty()) {
            $exercises = $this->getDefaultExerciseCollection();
        }

        $filtered = $this->filterSafeExercises($exercises, $userTools, $userConditions);
        $safeExercises = $filtered['safe'];

        // Jika latihan aman sedikit, gunakan fallback
        if ($safeExercises->isEmpty()) {
            $safeExercises = $this->getDefaultExerciseCollection();
        }

        $selectedExercises = $safeExercises->take(5);

        // Skema sets & reps sesuai tujuan
        $scheme = match ($goal) {
            'build_muscle' => ['sets' => 4, 'reps' => 10, 'rest' => 60, 'unit' => 'repetisi'],
            'stamina' => ['sets' => 3, 'reps' => 15, 'rest' => 30, 'unit' => 'repetisi'],
            'maintain' => ['sets' => 3, 'reps' => 12, 'rest' => 45, 'unit' => 'repetisi'],
            default => ['sets' => 3, 'reps' => 12, 'rest' => 45, 'unit' => 'repetisi'],
        };

        $goalNames = [
            'lose_weight' => 'Program Bakar Lemak & Ramah Sendi',
            'build_muscle' => 'Program Penguatan Otot Pemula',
            'stamina' => 'Program Kebugaran & Stamina Aktif',
            'maintain' => 'Program Pemeliharaan Tubuh Bugar',
        ];

        $planDays = match ($daysPerWeek ?? 3) {
            2 => ['tue', 'thu'],
            4 => ['mon', 'tue', 'thu', 'fri'],
            5 => ['mon', 'tue', 'wed', 'fri', 'sat'],
            default => ['mon', 'wed', 'fri'],
        };

        $items = [];
        $order = 0;
        foreach ($selectedExercises as $exercise) {
            $items[] = [
                'exercise_id' => $exercise->id ?? null,
                'name' => $exercise->name ?? 'Latihan',
                'primary_muscle' => $exercise->primary_muscle ?? 'Full Body',
                'sets' => $scheme['sets'],
                'reps' => $scheme['reps'],
                'rest_seconds' => $scheme['rest'],
                'unit' => $scheme['unit'],
                'sort_order' => ++$order,
            ];
        }

        return [
            'name' => $goalNames[$goal] ?? 'Program Latihan Personal BugarKu',
            'goal_type' => $goal,
            'days' => $planDays,
            'notes' => 'Dibuat otomatis oleh algoritma BugarKu berdasarkan profil alat dan kondisi fisik Anda.',
            'items' => $items,
        ];
    }

    /**
     * Fallback collection of standard beginner-friendly exercises.
     */
    public function getDefaultExerciseCollection(): Collection
    {
        return collect([
            new Exercise([
                'id' => 1,
                'name' => 'Wall Push-up',
                'primary_muscle' => 'Dada & Lengan',
                'difficulty' => 'beginner',
                'required_tools' => ['Tanpa Alat'],
                'contraindicated' => [],
                'duration_seconds' => 45,
                'reps_default' => 12,
                'sets_default' => 3,
                'is_active' => true,
            ]),
            new Exercise([
                'id' => 2,
                'name' => 'Glute Bridge',
                'primary_muscle' => 'Panggul & Paha Belakang',
                'difficulty' => 'beginner',
                'required_tools' => ['Tanpa Alat'],
                'contraindicated' => [],
                'duration_seconds' => 45,
                'reps_default' => 15,
                'sets_default' => 3,
                'is_active' => true,
            ]),
            new Exercise([
                'id' => 3,
                'name' => 'Bird-Dog',
                'primary_muscle' => 'Punggung Bawah & Core',
                'difficulty' => 'beginner',
                'required_tools' => ['Tanpa Alat'],
                'contraindicated' => [],
                'duration_seconds' => 45,
                'reps_default' => 10,
                'sets_default' => 3,
                'is_active' => true,
            ]),
            new Exercise([
                'id' => 4,
                'name' => 'Standing Knee Raises',
                'primary_muscle' => 'Perut & Kardio Rendah Dampak',
                'difficulty' => 'beginner',
                'required_tools' => ['Tanpa Alat'],
                'contraindicated' => [],
                'duration_seconds' => 45,
                'reps_default' => 15,
                'sets_default' => 3,
                'is_active' => true,
            ]),
            new Exercise([
                'id' => 5,
                'name' => 'Chair Squat',
                'primary_muscle' => 'Kaki & Paha',
                'difficulty' => 'beginner',
                'required_tools' => ['Tanpa Alat'],
                'contraindicated' => ['nyeri lutut parah'],
                'duration_seconds' => 45,
                'reps_default' => 10,
                'sets_default' => 3,
                'is_active' => true,
            ]),
        ]);
    }
}
