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
});
