<?php

namespace App\Services;

use App\Models\UserProfile;

class NutritionService
{
    /**
     * Calculate comprehensive daily nutrition plan and meal ideas for user profile.
     *
     * @param UserProfile|null $profile
     * @return array
     */
    public function calculatePlan(?UserProfile $profile): array
    {
        $weight = (float) ($profile?->current_weight_kg ?? 60.0);
        $height = (float) ($profile?->height_cm ?? 165.0);
        $age = (int) ($profile?->age ?? 25);
        $gender = strtolower((string) ($profile?->gender ?? 'pria'));
        $activity = strtolower((string) ($profile?->activity_level ?? 'light'));
        $goal = strtolower((string) ($profile?->goal_type ?? 'lose_weight'));

        // 1. Rumus Mifflin-St Jeor untuk BMR
        if (in_array($gender, ['wanita', 'female', 'perempuan'])) {
            $bmr = (10 * $weight) + (6.25 * $height) - (5 * $age) - 161;
        } else {
            $bmr = (10 * $weight) + (6.25 * $height) - (5 * $age) + 5;
        }

        // 2. Faktor Pengali Aktivitas Fisik (TDEE)
        $activityMultipliers = [
            'sedentary' => 1.2,
            'light' => 1.375,
            'moderate' => 1.55,
            'active' => 1.725,
        ];
        $multiplier = $activityMultipliers[$activity] ?? 1.375;
        $tdee = $bmr * $multiplier;

        // 3. Penyesuaian Kalori Target sesuai Tujuan
        $calorieTarget = match ($goal) {
            'lose_weight' => round($tdee - 300),
            'build_muscle' => round($tdee + 300),
            'stamina', 'maintain' => round($tdee),
            default => round($tdee - 300),
        };

        // Pastikan tidak di bawah batas minimum kesehatan (1200 kkal wanita, 1500 kkal pria)
        $floorLimit = in_array($gender, ['wanita', 'female', 'perempuan']) ? 1200 : 1400;
        $calorieTarget = max($floorLimit, $calorieTarget);

        // 4. Pembagian Makronutrisi (Gram & Persentase)
        $proteinGramsPerKg = match ($goal) {
            'build_muscle' => 2.0,
            'lose_weight' => 1.8,
            default => 1.6,
        };
        $proteinGrams = round($weight * $proteinGramsPerKg);
        $proteinCalories = $proteinGrams * 4;

        // Lemak sehat: ~25% dari total kalori harian
        $fatCalories = $calorieTarget * 0.25;
        $fatGrams = round($fatCalories / 9);

        // Karbohidrat: sisa kalori harian
        $carbCalories = max(0, $calorieTarget - ($proteinCalories + $fatCalories));
        $carbGrams = round($carbCalories / 4);

        // Strategi penjelasan bahasa ramah pemula
        $strategy = match ($goal) {
            'lose_weight' => [
                'title' => 'Defisit Kalori Ringan Fleksibel (~300 kkal/hari)',
                'summary' => 'Penurunan berat badan berkelanjutan tanpa kelaparan ekstrem. Tubuh tetap mendapatkan tenaga optimal untuk berolahraga dengan membakar simpanan lemak secara bertahap.',
                'water_target_liters' => 2.5,
            ],
            'build_muscle' => [
                'title' => 'Surplus Kalori Terarah (+300 kkal/hari)',
                'summary' => 'Menyediakan energi dan asam amino esensial yang cukup bagi jaringan otot untuk pulih dan berkembang setelah stimulasi latihan beban.',
                'water_target_liters' => 3.0,
            ],
            default => [
                'title' => 'Keseimbangan Energi Pemeliharaan Tubuh',
                'summary' => 'Menjaga berat badan tetap stabil seraya meningkatkan stamina, kebugaran kardiovaskular, dan fleksibilitas gerak harian.',
                'water_target_liters' => 2.5,
            ],
        };

        // Menu lokal ramah pemula Indonesia
        $meals = [
            'sarapan' => [
                'title' => 'Sarapan Berenergi (07:00 - 09:00)',
                'calories' => round($calorieTarget * 0.25),
                'menu' => 'Oatmeal hangat dengan irisan 1 buah pisang ambon, 2 butir telur rebus (1 utuh + 1 putih saja), dan 1 gelas air putih hangat.',
                'protein' => 18,
                'carbs' => 45,
                'fat' => 8,
            ],
            'makan_siang' => [
                'title' => 'Makan Siang Formula Piring T (12:00 - 13:30)',
                'calories' => round($calorieTarget * 0.45),
                'menu' => 'Nasi merah 1 kepalan tangan (100g), dada ayam panggang suwir bumbu kunyit (120g), 1 potong tempe bacem panggang, tumis buncis wortel minim minyak.',
                'protein' => 42,
                'carbs' => 60,
                'fat' => 14,
            ],
            'makan_malam' => [
                'title' => 'Makan Malam Ringan Ramah Pencernaan (18:30 - 20:00)',
                'calories' => round($calorieTarget * 0.30),
                'menu' => 'Pepes ikan kembung / mas dengan daun kemangi, tahu kukus rempah, semangkuk sayur bening bayam jagung manis.',
                'protein' => 30,
                'carbs' => 35,
                'fat' => 10,
            ],
        ];

        return [
            'bmr' => round($bmr),
            'tdee' => round($tdee),
            'calorie_target' => $calorieTarget,
            'protein_grams' => $proteinGrams,
            'fat_grams' => $fatGrams,
            'carb_grams' => $carbGrams,
            'strategy' => $strategy,
            'meals' => $meals,
            'formula_piring_t' => [
                'sayur_buah' => '1/2 Piring: Aneka sayur bening, lalapan, atau buah potong kaya serat.',
                'protein' => '1/4 Piring: Sumber protein lokal minim minyak (ikan, ayam, tempe, tahu, telur).',
                'karbo' => '1/4 Piring: Karbohidrat kompleks (nasi merah, kentang kukus, ubi jalar).',
            ],
        ];
    }
}
