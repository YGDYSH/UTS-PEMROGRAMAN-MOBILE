<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\IntakeLog;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\WorkoutPlan;
use App\Models\WorkoutReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class StageFourFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function createOnboardedUser(): User
    {
        $user = User::factory()->create([
            'role' => 'user',
            'is_active' => true,
        ]);

        UserProfile::create([
            'user_id' => $user->id,
            'gender' => 'pria',
            'birth_date' => '2000-01-01',
            'height_cm' => 170,
            'current_weight_kg' => 68,
            'target_weight_kg' => 64,
            'fitness_level' => 'beginner',
            'activity_level' => 'light',
            'goal_type' => 'lose_weight',
            'target_weeks' => 8,
            'equipped_tools' => ['Tanpa Alat (Bodyweight)'],
            'joint_conditions' => [],
        ]);

        return $user;
    }

    private function makeExercise(string $name, array $tools = ['Tanpa Alat (Bodyweight)']): Exercise
    {
        return Exercise::create([
            'name' => $name,
            'description' => 'Deskripsi ' . $name,
            'instructions' => '1. Lakukan gerakan dengan benar.',
            'primary_muscle' => 'Full Body',
            'difficulty' => 'beginner',
            'category' => 'Kekuatan',
            'required_tools' => $tools,
            'contraindicated' => [],
            'duration_seconds' => 45,
            'reps_default' => 12,
            'sets_default' => 3,
            'is_active' => true,
        ]);
    }

    private function makePlan(User $user, array $days = ['mon', 'wed', 'fri'], ?Exercise $exercise = null): WorkoutPlan
    {
        $plan = WorkoutPlan::create([
            'user_id' => $user->id,
            'name' => 'Program QA Pengingat',
            'goal_type' => 'lose_weight',
            'days' => $days,
            'notes' => 'Catatan program',
            'is_active' => true,
        ]);

        if ($exercise) {
            $plan->items()->create([
                'exercise_id' => $exercise->id,
                'sets' => 3,
                'reps' => 10,
                'rest_seconds' => 45,
                'unit' => 'repetisi',
                'sort_order' => 1,
            ]);
        }

        return $plan;
    }

    public function test_program_templates_are_listed_and_prefill_create_form(): void
    {
        $user = $this->createOnboardedUser();
        foreach (['Wall Push-up', 'Chair Squat', 'Glute Bridge', 'Bird-Dog'] as $name) {
            $this->makeExercise($name);
        }

        $this->actingAs($user)->get(route('programs.index'))
            ->assertOk()
            ->assertSee('Mulai dari Template Siap Pakai')
            ->assertSee('Latihan Rumah Pemula')
            ->assertSee('Bentuk Otot Ringan')
            ->assertSee('template=rumah-pemula', false);

        $this->actingAs($user)->get(route('programs.create', ['template' => 'rumah-pemula']))
            ->assertOk()
            ->assertSee('Latihan Rumah Pemula')
            ->assertSee('sudah dimuat', false)
            ->assertSee('"name":"Latihan Rumah Pemula"', false)
            ->assertSee('"goal_type":"lose_weight"', false)
            ->assertSee('data-template-notice', false);

        $this->actingAs($user)->get(route('programs.create', ['template' => 'tidak-ada']))
            ->assertOk()
            ->assertDontSee('data-template-notice', false);
    }

    public function test_user_can_manage_program_reminder_and_see_it_on_dashboard(): void
    {
        $user = $this->createOnboardedUser();
        $exercise = $this->makeExercise('Wall Push-up');
        $todayKey = strtolower(now()->format('D'));
        $plan = $this->makePlan($user, [$todayKey], $exercise);

        $this->actingAs($user)->put(route('programs.reminder.update', $plan), [
            'reminder_time' => '00:00',
            'is_active' => '1',
        ])->assertRedirect(route('programs.show', $plan))
            ->assertSessionHas('success', 'Pengingat jadwal berhasil disimpan.');

        $this->assertDatabaseHas('workout_reminders', [
            'user_id' => $user->id,
            'workout_plan_id' => $plan->id,
            'reminder_time' => '00:00',
            'is_active' => 1,
        ]);

        $this->actingAs($user)->get(route('programs.show', $plan))
            ->assertOk()
            ->assertSee('Pengingat Jadwal')
            ->assertSee('Aktif pukul 00:00')
            ->assertSee('Hapus Pengingat');

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Waktunya latihan!')
            ->assertSee('Program QA Pengingat');

        // Nonaktifkan pengingat: tidak tampil lagi di dashboard.
        $this->actingAs($user)->put(route('programs.reminder.update', $plan), [
            'reminder_time' => '18:30',
            'is_active' => '0',
        ])->assertRedirect(route('programs.show', $plan));

        $this->assertDatabaseHas('workout_reminders', [
            'workout_plan_id' => $plan->id,
            'reminder_time' => '18:30',
            'is_active' => 0,
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Waktunya latihan!');

        $this->actingAs($user)->get(route('programs.show', $plan))
            ->assertOk()
            ->assertSee('Pengingat nonaktif');

        // Validasi jam tidak valid.
        $this->actingAs($user)->put(route('programs.reminder.update', $plan), [
            'reminder_time' => '25:99',
            'is_active' => '1',
        ])->assertSessionHasErrors('reminder_time');

        // Pengguna lain tidak boleh mengubah pengingat program orang lain.
        $other = $this->createOnboardedUser();
        $this->actingAs($other)->put(route('programs.reminder.update', $plan), [
            'reminder_time' => '08:00',
            'is_active' => '1',
        ])->assertForbidden();

        // Hapus pengingat.
        $this->actingAs($user)->delete(route('programs.reminder.destroy', $plan))
            ->assertRedirect(route('programs.show', $plan))
            ->assertSessionHas('success', 'Pengingat jadwal dihapus.');

        $this->assertDatabaseMissing('workout_reminders', ['workout_plan_id' => $plan->id]);
    }

    public function test_reminder_only_shows_on_scheduled_day(): void
    {
        $user = $this->createOnboardedUser();
        $todayKey = strtolower(now()->format('D'));
        $otherDay = $todayKey === 'mon' ? 'tue' : 'mon';
        $plan = $this->makePlan($user, [$otherDay]);

        WorkoutReminder::create([
            'user_id' => $user->id,
            'workout_plan_id' => $plan->id,
            'reminder_time' => '00:00',
            'is_active' => true,
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Waktunya latihan!');
    }

    public function test_user_can_add_and_delete_food_and_water_intake_logs(): void
    {
        $user = $this->createOnboardedUser();

        $this->actingAs($user)->post(route('intake.store'), [
            'type' => 'food',
            'meal_type' => 'sarapan',
            'label' => 'Oatmeal pisang',
            'calories' => 320,
        ])->assertRedirect(route('nutrition') . '#catatan-makan')
            ->assertSessionHas('success', 'Catatan makanan ditambahkan.');

        $this->actingAs($user)->post(route('intake.store'), [
            'type' => 'water',
            'amount_ml' => 250,
        ])->assertRedirect(route('nutrition') . '#catatan-makan')
            ->assertSessionHas('success', 'Catatan air minum ditambahkan.');

        $this->assertDatabaseHas('intake_logs', [
            'user_id' => $user->id,
            'type' => 'food',
            'meal_type' => 'sarapan',
            'label' => 'Oatmeal pisang',
            'calories' => 320,
        ]);
        $this->assertDatabaseHas('intake_logs', [
            'user_id' => $user->id,
            'type' => 'water',
            'label' => 'Air putih',
            'amount_ml' => 250,
        ]);

        $this->actingAs($user)->get(route('nutrition'))
            ->assertOk()
            ->assertSee('Catatan Makan', false)
            ->assertSee('Oatmeal pisang')
            ->assertSee('Sarapan')
            ->assertSee('Air putih')
            ->assertSee('Tambah Makanan')
            ->assertViewHas('intakeTotals', function ($totals) {
                return $totals['food_calories'] === 320 && $totals['water_ml'] === 250;
            });

        // Validasi isian makanan & air.
        $this->actingAs($user)->post(route('intake.store'), [
            'type' => 'food',
            'meal_type' => 'tidur',
            'label' => '',
            'calories' => 9000,
        ])->assertSessionHasErrors(['meal_type', 'label', 'calories']);

        $this->actingAs($user)->post(route('intake.store'), [
            'type' => 'water',
            'amount_ml' => 10,
        ])->assertSessionHasErrors('amount_ml');

        $this->assertSame(2, IntakeLog::count());

        // Pengguna lain tidak boleh menghapus catatan.
        $foodLog = IntakeLog::where('type', 'food')->firstOrFail();
        $other = $this->createOnboardedUser();
        $this->actingAs($other)->delete(route('intake.destroy', $foodLog))->assertForbidden();
        $this->assertDatabaseHas('intake_logs', ['id' => $foodLog->id]);

        // Pemilik bisa menghapus catatan.
        $this->actingAs($user)->delete(route('intake.destroy', $foodLog))
            ->assertRedirect(route('nutrition') . '#catatan-makan')
            ->assertSessionHas('success', 'Catatan makan/minum dihapus.');
        $this->assertDatabaseMissing('intake_logs', ['id' => $foodLog->id]);

        $this->actingAs($user)->get(route('nutrition'))
            ->assertOk()
            ->assertDontSee('Oatmeal pisang');
    }

    public function test_program_form_shows_all_safe_recommendations_and_allows_any_active_exercise(): void
    {
        $user = $this->createOnboardedUser();

        $safeNames = [];
        for ($i = 1; $i <= 8; $i++) {
            $name = "Gerakan Aman {$i}";
            $safeNames[] = $name;
            $this->makeExercise($name);
        }
        $otherExercise = $this->makeExercise('Dumbbell Shoulder Press', ['Dumbbell Ringan (1-3 kg)']);

        $plan = $this->makePlan($user, ['mon'], Exercise::first());

        foreach ([route('programs.edit', $plan), route('programs.create')] as $url) {
            $response = $this->actingAs($user)->get($url);

            $response->assertOk()
                ->assertViewHas('safeExercises', fn ($safe) => $safe->count() === 8)
                ->assertSee('8 gerakan aman')
                ->assertDontSee('Tampilkan semua gerakan aktif')
                ->assertSee('exerciseGroups(item)', false)
                ->assertSee('<optgroup', false)
                ->assertSee($otherExercise->name, false);

            foreach ($safeNames as $name) {
                $response->assertSee($name);
            }
        }
    }

    public function test_preview_pages_expose_stage_four_features(): void
    {
        $this->app['env'] = 'local';

        if (! app()->routesAreCached()) {
            Route::middleware('web')->group(function () {
                require base_path('routes/preview.php');
            });
        }

        $this->get('/_preview/programs')
            ->assertOk()
            ->assertSee('Latihan Rumah Pemula')
            ->assertSee('template=rumah-pemula', false);

        $this->get('/_preview/programs/create?template=rumah-pemula')
            ->assertOk()
            ->assertSee('Latihan Rumah Pemula')
            ->assertSee('sudah dimuat', false)
            ->assertSee('data-template-notice', false);

        $previewEdit = $this->get('/_preview/programs/edit');
        $previewEdit->assertOk()
            ->assertSee('exerciseGroups(item)', false)
            ->assertSee('<optgroup', false);
        $previewSafeNames = collect($previewEdit->viewData('safeExercises'))->pluck('name')->all();
        $this->assertNotEmpty($previewSafeNames);
        foreach ($previewSafeNames as $name) {
            $previewEdit->assertSee($name);
        }

        $this->get('/_preview/programs/show')
            ->assertOk()
            ->assertSee('Pengingat Jadwal')
            ->assertSee('Aktif pukul 17:00');

        $expectedReminderText = now()->format('H:i') >= '17:00' ? 'Waktunya latihan!' : 'Pengingat jadwal hari ini';
        $this->get('/_preview/dashboard')
            ->assertOk()
            ->assertSee($expectedReminderText);

        $this->get('/_preview/nutrition')
            ->assertOk()
            ->assertSee('Catatan Makan', false)
            ->assertSee('Oatmeal pisang & telur rebus')
            ->assertSee('Air putih');

        $this->get('/_preview/nutrition?empty=1')
            ->assertOk()
            ->assertSee('Belum ada catatan makanan atau minuman hari ini');
    }
}
