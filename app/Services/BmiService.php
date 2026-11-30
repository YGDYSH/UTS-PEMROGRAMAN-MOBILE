<?php

namespace App\Services;

class BmiService
{
    /**
     * Calculate BMI, Asia-Pacific category, and ideal weight boundaries.
     *
     * @param float $weightKg
     * @param float $heightCm
     * @return array{
     *     bmi: float,
     *     category: string,
     *     badge_color: string,
     *     badge_tone: string,
     *     min_ideal_weight: float,
     *     max_ideal_weight: float,
     *     gauge_percentage: float,
     *     advice: string
     * }
     */
    public function calculate(float $weightKg, float $heightCm): array
    {
        $heightM = $heightCm / 100;
        $bmi = round($weightKg / ($heightM * $heightM), 1);

        if ($bmi < 18.5) {
            $category = 'Kurus';
            $badgeColor = 'blue';
            $badgeTone = 'bmi-kurus';
            $advice = 'Berat badan Anda berada di bawah rentang sehat. Fokuslah pada asupan nutrisi padat gizi, surplus kalori terukur, serta latihan beban untuk membangun massa otot tanpa membebani tubuh.';
        } elseif ($bmi <= 25.0) {
            $category = 'Normal';
            $badgeColor = 'emerald';
            $badgeTone = 'bmi-normal';
            $advice = 'Selamat! Berat badan Anda berada pada rentang ideal dan sehat. Pertahankan konsistensi latihan rutin dan pola makan seimbang untuk menjaga kebugaran tubuh serta kekuatan sendi.';
        } elseif ($bmi <= 27.0) {
            $category = 'Gemuk';
            $badgeColor = 'amber';
            $badgeTone = 'bmi-gemuk';
            $advice = 'Berat badan Anda sedikit di atas batas normal. Mulailah dengan defisit kalori ringan (~300 kkal/hari) dan olahraga teratur berintensitas rendah hingga sedang yang ramah sendi.';
        } else {
            $category = 'Obesitas';
            $badgeColor = 'rose';
            $badgeTone = 'bmi-obesitas';
            $advice = 'Kategori ini memiliki risiko tekanan lebih besar pada persendian (lutut dan punggung). Sangat disarankan memilih latihan low-impact tanpa lompatan serta menjaga asupan defisit kalori bertahap.';
        }

        $minIdealWeight = round(18.5 * $heightM * $heightM, 1);
        $maxIdealWeight = round(25.0 * $heightM * $heightM, 1);

        // Clamp gauge percentage across BMI scale 14 to 34
        $gaugePercentage = round(max(0, min(100, (($bmi - 14) / (34 - 14)) * 100)), 1);

        return [
            'bmi' => $bmi,
            'category' => $category,
            'badge_color' => $badgeColor,
            'badge_tone' => $badgeTone,
            'min_ideal_weight' => $minIdealWeight,
            'max_ideal_weight' => $maxIdealWeight,
            'gauge_percentage' => $gaugePercentage,
            'advice' => $advice,
        ];
    }
}
