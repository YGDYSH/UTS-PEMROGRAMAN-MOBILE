<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminExerciseController;
use App\Http\Controllers\Admin\AdminEquipmentController;
use App\Http\Controllers\Admin\AdminConditionController;
use App\Http\Controllers\Admin\AdminQuoteController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\BodyLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\ExploreController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\IntakeLogController;
use App\Http\Controllers\NutritionController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\WorkoutLogController;
use App\Http\Controllers\WorkoutPlanController;
use App\Http\Controllers\WorkoutReminderController;
use App\Http\Controllers\WorkoutSessionController;
use Illuminate\Support\Facades\Route;

// ─────────────────────────────────────────────
// PUBLIC — semua orang bisa akses
// ─────────────────────────────────────────────
Route::get('/', [PublicController::class, 'landing'])->name('home');
Route::get('/kalkulator-bmi', [PublicController::class, 'bmi'])->name('bmi');
Route::post('/kalkulator-bmi', [PublicController::class, 'calculateBmi'])->name('bmi.calculate');

// ─────────────────────────────────────────────
// AUTH — Breeze authentication routes
// ─────────────────────────────────────────────
require __DIR__ . '/auth.php';

// ─────────────────────────────────────────────
// ONBOARDING & PROFILE — auth required, tanpa cek onboarding
// ─────────────────────────────────────────────
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');

    // Profil Pengguna
    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'edit'])->name('edit');
        Route::patch('/', [ProfileController::class, 'update'])->name('update');
        Route::delete('/', [ProfileController::class, 'destroy'])->name('destroy');
        Route::patch('/goal', [ProfileController::class, 'updateGoal'])->name('goal.update');
        Route::patch('/equipment', [ProfileController::class, 'updateEquipment'])->name('equipment.update');
        Route::patch('/conditions', [ProfileController::class, 'updateConditions'])->name('conditions.update');
        Route::patch('/password', [ProfileController::class, 'updatePassword'])->name('password.update');
    });

    // Katalog & Detail Gerakan (bisa diakses semua pengguna aktif)
    Route::get('/exercises', [ExerciseController::class, 'index'])->name('exercises.index');
    Route::get('/exercises/{exercise}', [ExerciseController::class, 'show'])->name('exercises.show');
    Route::post('/exercises/{exercise}/favorite', [FavoriteController::class, 'toggle'])->name('exercises.favorite');

    // Pusat navigasi "Jelajahi" untuk akses cepat fitur pendukung di mobile
    Route::get('/jelajahi', [ExploreController::class, 'index'])->name('explore');
});

// ─────────────────────────────────────────────
// USER AREA — auth + user aktif + onboarding selesai
// ─────────────────────────────────────────────
Route::middleware(['auth', 'active', 'onboarding'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Program Latihan (resource CRUD)
    Route::resource('programs', WorkoutPlanController::class);
    Route::post('/programs/auto', [WorkoutPlanController::class, 'auto'])->name('programs.auto');
    Route::post('/programs/{program}/items', [WorkoutPlanController::class, 'addItem'])->name('programs.items.store');

    // Pengingat jadwal program
    Route::put('/programs/{program}/reminder', [WorkoutReminderController::class, 'update'])->name('programs.reminder.update');
    Route::delete('/programs/{program}/reminder', [WorkoutReminderController::class, 'destroy'])->name('programs.reminder.destroy');

    // Sesi Latihan Interaktif
    Route::get('/programs/{plan}/session', [WorkoutSessionController::class, 'session'])->name('programs.session');

    // Riwayat Latihan
    Route::resource('workout-logs', WorkoutLogController::class)->only(['index', 'store', 'update', 'destroy']);

    // Catatan Berat Badan
    Route::resource('body-logs', BodyLogController::class)->only(['store', 'update', 'destroy']);

    // Progres & Evaluasi
    Route::get('/progress', [ProgressController::class, 'index'])->name('progress');
    Route::post('/progress/evaluation', [ProgressController::class, 'updateEvaluation'])->name('progress.evaluation');

    // Rekomendasi Latihan
    Route::get('/recommendations', [RecommendationController::class, 'index'])->name('recommendations');

    // Panduan Nutrisi
    Route::get('/nutrition', [NutritionController::class, 'index'])->name('nutrition');
    Route::post('/nutrition/intake', [IntakeLogController::class, 'store'])->name('intake.store');
    Route::delete('/nutrition/intake/{intakeLog}', [IntakeLogController::class, 'destroy'])->name('intake.destroy');
});

// ─────────────────────────────────────────────
// ADMIN PANEL — auth + admin role
// ─────────────────────────────────────────────
Route::middleware(['auth', 'active', 'admin'])->prefix('admin')->name('admin.')->group(function () {

    // Dashboard Admin
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // CRUD Gerakan Latihan
    Route::resource('exercises', AdminExerciseController::class);
    Route::patch('/exercises/{exercise}/toggle', [AdminExerciseController::class, 'toggleActive'])->name('exercises.toggle');

    // CRUD Peralatan
    Route::resource('equipment', AdminEquipmentController::class);

    // CRUD Kondisi Tubuh
    Route::resource('conditions', AdminConditionController::class);

    // CRUD Kutipan Motivasi
    Route::resource('quotes', AdminQuoteController::class);

    // Manajemen Pengguna
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}/toggle', [AdminUserController::class, 'toggleStatus'])->name('users.toggle');
    Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role');
});

// ─────────────────────────────────────────────
// PREVIEW — Hanya aktif di lingkungan local (frontend developer)
// ─────────────────────────────────────────────
if (app()->environment('local')) {
    require __DIR__ . '/preview.php';
}
