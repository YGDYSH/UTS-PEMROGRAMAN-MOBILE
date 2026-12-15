<?php

// FRONTEND-PREVIEW — Hanya berjalan saat APP_ENV=local (lihat routes/web.php).
// Route di sini memakai prefix /_preview jadi tidak akan pernah bentrok dengan
// route asli dari backend. Data dummy diisi langsung di file view masing-masing.

use Illuminate\Support\Facades\Route;

Route::prefix('_preview')->group(function () {
    // Papan tinjau: semua komponen & varian design system Phase 1.
    Route::view('/ui', 'ui-preview')->name('preview.ui');

    // FRONTEND-PREVIEW — Phase 4: landing page dengan kutipan dummy.
    Route::get('/landing', function () {
        $quote = (object) [
            'quote_text' => 'Satu langkah kecil hari ini lebih baik daripada seratus rencana besok.',
            'author' => 'Coach BugarKu',
        ];

        return view('landing', compact('quote'));
    })->name('preview.landing');

    // FRONTEND-PREVIEW — Phase 4: kalkulator BMI beserta contoh hasil server.
    Route::get('/bmi', function () {
        $inputs = ['gender' => 'pria', 'age' => 25, 'height' => 165, 'weight' => 60];
        $result = [
            'bmi' => 22.0,
            'category' => 'Normal',
            'badge_color' => 'emerald',
            'badge_tone' => 'bmi-normal',
            'min_ideal_weight' => 50.4,
            'max_ideal_weight' => 68.1,
            'gauge_percentage' => 40.0,
            'advice' => 'Selamat! Berat badan Anda berada pada rentang ideal dan sehat. Pertahankan konsistensi latihan rutin dan pola makan seimbang untuk menjaga kebugaran tubuh serta kekuatan sendi.',
        ];

        return view('bmi', compact('inputs', 'result'));
    })->name('preview.bmi');

    // FRONTEND-PREVIEW — Phase 5: wizard onboarding dengan daftar alat & kondisi dummy.
    Route::get('/onboarding', function () {
        $equipment = [
            'Tanpa Alat (Bodyweight)',
            'Dumbbell Ringan (1-3 kg)',
            'Matras Olahraga',
            'Resistance Band',
            'Kursi Kokoh',
            'Gym Lengkap',
        ];

        $conditions = [
            'Bebas Tekanan Lutut (Knee-Friendly)',
            'Ramah Punggung Bawah (Lower Back Safe)',
            'Ramah Pergelangan Tangan (Wrist Safe)',
            'Bebas Hentakan Tinggi (Low Impact)',
        ];

        return view('onboarding', compact('equipment', 'conditions'));
    })->name('preview.onboarding');

    // FRONTEND-PREVIEW — Phase 5: halaman profil dengan user, profil, BMI, dan riwayat dummy.
    Route::get('/profile', function () {
        $user = new \App\Models\User();
        $user->forceFill([
            'name' => 'Rina Pratiwi',
            'email' => 'rina.pratiwi@example.com',
        ]);
        $user->id = 1;
        \Illuminate\Support\Facades\Auth::setUser($user);

        $profile = new \App\Models\UserProfile();
        $profile->forceFill([
            'gender' => 'wanita',
            'birth_date' => '1998-05-12',
            'height_cm' => 160,
            'current_weight_kg' => 58.5,
            'target_weight_kg' => 54,
            'target_weeks' => 8,
            'activity_level' => 'light',
            'fitness_level' => 'beginner',
            'goal_type' => 'lose_weight',
            'equipped_tools' => ['Matras Olahraga', 'Dumbbell Ringan (1-3 kg)'],
            'joint_conditions' => ['Bebas Tekanan Lutut (Knee-Friendly)'],
            'streak_count' => 5,
            'last_active_at' => now(),
        ]);

        $bmiData = [
            'bmi' => 22.9,
            'category' => 'Normal',
            'badge_color' => 'emerald',
            'badge_tone' => 'bmi-normal',
            'min_ideal_weight' => 47.4,
            'max_ideal_weight' => 64.0,
            'gauge_percentage' => 44.5,
            'advice' => 'Selamat! Berat badan Anda berada pada rentang ideal dan sehat. Pertahankan konsistensi latihan rutin dan pola makan seimbang untuk menjaga kebugaran tubuh serta kekuatan sendi.',
        ];

        $bodyLogs = collect([
            new \App\Models\BodyLog([
                'weight_kg' => 58.5,
                'bmi_value' => 22.9,
                'log_date' => '2026-12-14',
                'notes' => 'Penimbangan pagi setelah jalan santai 20 menit.',
            ]),
            new \App\Models\BodyLog([
                'weight_kg' => 59.2,
                'bmi_value' => 23.1,
                'log_date' => '2026-12-07',
                'notes' => 'Mulai rutin minum air 2 liter sehari.',
            ]),
            new \App\Models\BodyLog([
                'weight_kg' => 60.0,
                'bmi_value' => 23.4,
                'log_date' => '2026-11-30',
                'notes' => 'Penimbangan awal bulan.',
            ]),
            new \App\Models\BodyLog([
                'weight_kg' => 60.8,
                'bmi_value' => 23.8,
                'log_date' => '2026-11-23',
                'notes' => 'Catatan awal dari onboarding.',
            ]),
        ]);

        $equipmentList = [
            'Tanpa Alat (Bodyweight)',
            'Dumbbell Ringan (1-3 kg)',
            'Matras Olahraga',
            'Resistance Band',
            'Kursi Kokoh',
            'Gym Lengkap',
        ];

        $conditionsList = [
            'Bebas Tekanan Lutut (Knee-Friendly)',
            'Ramah Punggung Bawah (Lower Back Safe)',
            'Ramah Pergelangan Tangan (Wrist Safe)',
            'Bebas Hentakan Tinggi (Low Impact)',
        ];

        return view('profile.edit', compact(
            'user', 'profile', 'bmiData', 'bodyLogs', 'equipmentList', 'conditionsList'
        ));
    })->name('preview.profile');
});
