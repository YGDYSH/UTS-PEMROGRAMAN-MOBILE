<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\WorkoutLog;
use App\Models\WorkoutPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class WorkoutSetLogsTest extends TestCase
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

    private function createExercise(string $name = 'Wall Push-up'): Exercise
    {
        return Exercise::create([
            'name' => $name,
            'primary_muscle' => 'Dada',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat (Bodyweight)'],
            'contraindicated' => [],
            'is_active' => true,
        ]);
    }

    private function createPlan(User $user, Exercise $exercise): WorkoutPlan
    {
        $plan = WorkoutPlan::create([
            'user_id' => $user->id,
            'name' => 'Sesi Pagi',
            'goal_type' => 'lose_weight',
            'days' => ['mon', 'wed', 'fri'],
            'is_active' => true,
        ]);

        $plan->items()->create([
            'exercise_id' => $exercise->id,
            'sets' => 3,
            'reps' => 10,
            'rest_seconds' => 30,
            'unit' => 'repetisi',
            'sort_order' => 1,
        ]);

        return $plan;
    }

    public function test_session_page_shows_optional_set_log_controls(): void
    {
        $user = $this->createOnboardedUser();
        $exercise = $this->createExercise();
        $plan = $this->createPlan($user, $exercise);

        $this->actingAs($user)->get(route('programs.session', $plan))
            ->assertOk()
            ->assertSee('Catat beban', false)
            ->assertSee('(opsional)', false)
            ->assertSee('Beban (kg)', false)
            ->assertSee('name="set_logs"', false);
    }

    public function test_store_persists_optional_set_logs_from_session_form(): void
    {
        $user = $this->createOnboardedUser();
        $exercise = $this->createExercise();
        $plan = $this->createPlan($user, $exercise);

        $payload = [
            [
                'exercise_id' => $exercise->id,
                'name' => 'Wall Push-up',
                'unit' => 'repetisi',
                'sets' => [
                    ['set' => 1, 'weight_kg' => 5, 'reps' => 12],
                    ['set' => 2, 'weight_kg' => 5.5, 'reps' => 10],
                    ['set' => 3, 'weight_kg' => null, 'reps' => null],
                ],
            ],
            [
                'exercise_id' => null,
                'name' => 'Bird-Dog',
                'unit' => 'detik',
                'sets' => [
                    ['set' => 1, 'weight_kg' => null, 'reps' => 30],
                ],
            ],
        ];

        $this->actingAs($user)->post(route('workout-logs.store'), [
            'workout_plan_id' => $plan->id,
            'duration_minutes' => 20,
            'notes' => 'Lancar',
            'completed' => 1,
            'set_logs' => json_encode($payload),
        ])->assertRedirect(route('progress'));

        $log = WorkoutLog::where('user_id', $user->id)->firstOrFail();
        $setLogs = $log->set_logs;

        $this->assertIsArray($setLogs);
        $this->assertCount(2, $setLogs);

        $this->assertSame('Wall Push-up', $setLogs[0]['name']);
        $this->assertSame('repetisi', $setLogs[0]['unit']);
        $this->assertCount(2, $setLogs[0]['sets']);
        $this->assertEquals(5.0, $setLogs[0]['sets'][0]['weight_kg']);
        $this->assertSame(12, $setLogs[0]['sets'][0]['reps']);
        $this->assertEquals(5.5, $setLogs[0]['sets'][1]['weight_kg']);
        $this->assertSame(10, $setLogs[0]['sets'][1]['reps']);

        $this->assertSame('Bird-Dog', $setLogs[1]['name']);
        $this->assertSame('detik', $setLogs[1]['unit']);
        $this->assertSame(30, $setLogs[1]['sets'][0]['reps']);
    }

    public function test_store_works_without_set_logs(): void
    {
        $user = $this->createOnboardedUser();
        $exercise = $this->createExercise();
        $plan = $this->createPlan($user, $exercise);

        $this->actingAs($user)->post(route('workout-logs.store'), [
            'workout_plan_id' => $plan->id,
            'duration_minutes' => 20,
            'notes' => 'Tanpa catatan beban',
            'completed' => 1,
        ])->assertRedirect(route('progress'));

        $log = WorkoutLog::where('user_id', $user->id)->firstOrFail();
        $this->assertNull($log->set_logs);
    }

    public function test_store_ignores_malformed_set_logs_json_and_still_saves_log(): void
    {
        $user = $this->createOnboardedUser();
        $exercise = $this->createExercise();
        $plan = $this->createPlan($user, $exercise);

        $this->actingAs($user)->post(route('workout-logs.store'), [
            'workout_plan_id' => $plan->id,
            'duration_minutes' => 20,
            'completed' => 1,
            'set_logs' => '{bukan json',
        ])->assertRedirect(route('progress'));

        $log = WorkoutLog::where('user_id', $user->id)->firstOrFail();
        $this->assertNull($log->set_logs);
    }

    public function test_set_logs_are_sanitized_to_safe_ranges(): void
    {
        $user = $this->createOnboardedUser();
        $exercise = $this->createExercise();
        $plan = $this->createPlan($user, $exercise);

        $payload = [
            [
                'exercise_id' => $exercise->id,
                'name' => str_repeat('A', 150),
                'unit' => 'aneh',
                'sets' => [
                    ['set' => 2, 'weight_kg' => 9999, 'reps' => 500],
                    ['set' => 3, 'weight_kg' => 'abc', 'reps' => -5],
                    ['set' => 4, 'weight_kg' => null, 'reps' => '12'],
                ],
            ],
        ];

        $this->actingAs($user)->post(route('workout-logs.store'), [
            'workout_plan_id' => $plan->id,
            'duration_minutes' => 20,
            'completed' => 1,
            'set_logs' => json_encode($payload),
        ])->assertRedirect(route('progress'));

        $log = WorkoutLog::where('user_id', $user->id)->firstOrFail();
        $group = $log->set_logs[0];

        $this->assertSame(120, strlen($group['name']));
        $this->assertSame('repetisi', $group['unit']);
        $this->assertCount(2, $group['sets']);

        $this->assertSame(2, $group['sets'][0]['set']);
        $this->assertEquals(500.0, $group['sets'][0]['weight_kg']);
        $this->assertSame(100, $group['sets'][0]['reps']);

        $this->assertSame(4, $group['sets'][1]['set']);
        $this->assertNull($group['sets'][1]['weight_kg']);
        $this->assertSame(12, $group['sets'][1]['reps']);
    }

    public function test_updating_manual_fields_keeps_existing_set_logs(): void
    {
        $user = $this->createOnboardedUser();
        $exercise = $this->createExercise();
        $plan = $this->createPlan($user, $exercise);

        $setLogs = [
            [
                'exercise_id' => $exercise->id,
                'name' => 'Wall Push-up',
                'unit' => 'repetisi',
                'sets' => [
                    ['set' => 1, 'weight_kg' => 5.0, 'reps' => 12],
                ],
            ],
        ];

        $log = WorkoutLog::create([
            'user_id' => $user->id,
            'workout_plan_id' => $plan->id,
            'duration_minutes' => 20,
            'notes' => 'Awal',
            'set_logs' => $setLogs,
            'completed' => true,
            'completed_at' => now(),
        ]);

        $this->actingAs($user)->put(route('workout-logs.update', $log), [
            'workout_plan_id' => $plan->id,
            'duration_minutes' => 25,
            'notes' => 'Diperbarui',
            'completed' => 1,
        ])->assertRedirect(route('workout-logs.index'));

        $fresh = $log->fresh();
        $this->assertSame(25, $fresh->duration_minutes);
        $this->assertSame('Diperbarui', $fresh->notes);
        $this->assertEquals($setLogs, $fresh->set_logs);
    }

    public function test_history_shows_set_logs_summary(): void
    {
        $user = $this->createOnboardedUser();
        $exercise = $this->createExercise();

        WorkoutLog::create([
            'user_id' => $user->id,
            'duration_minutes' => 20,
            'notes' => 'Sesi dengan catatan beban.',
            'completed' => true,
            'completed_at' => now(),
            'set_logs' => [
                [
                    'exercise_id' => $exercise->id,
                    'name' => 'Wall Push-up',
                    'unit' => 'repetisi',
                    'sets' => [
                        ['set' => 1, 'weight_kg' => 5.0, 'reps' => 12],
                        ['set' => 2, 'weight_kg' => 0, 'reps' => 15],
                    ],
                ],
                [
                    'exercise_id' => null,
                    'name' => 'Bird-Dog',
                    'unit' => 'detik',
                    'sets' => [
                        ['set' => 1, 'weight_kg' => null, 'reps' => 30],
                    ],
                ],
            ],
        ]);

        $this->actingAs($user)->get(route('workout-logs.index'))
            ->assertOk()
            ->assertSee('Catatan beban')
            ->assertSee('3 set', false)
            ->assertSee('5 kg × 12 rep', false)
            ->assertSee('15 rep', false)
            ->assertSee('30 dtk', false)
            ->assertSee('Set 1:', false);
    }

    public function test_set_entry_formatting_variants(): void
    {
        $this->assertSame('5 kg × 12 rep', WorkoutLog::formatSetEntry(['weight_kg' => 5, 'reps' => 12], 'repetisi'));
        $this->assertSame('2.5 kg', WorkoutLog::formatSetEntry(['weight_kg' => 2.5, 'reps' => null], 'repetisi'));
        $this->assertSame('30 dtk', WorkoutLog::formatSetEntry(['weight_kg' => null, 'reps' => 30], 'detik'));
        $this->assertSame('10 kg × 8 dtk', WorkoutLog::formatSetEntry(['weight_kg' => 10, 'reps' => 8], 'detik'));
        $this->assertSame('Tanpa beban', WorkoutLog::formatSetEntry(['weight_kg' => 0, 'reps' => null], 'repetisi'));
        $this->assertSame('Tanpa beban', WorkoutLog::formatSetEntry(['weight_kg' => null, 'reps' => null], 'repetisi'));
    }

    public function test_preview_workout_logs_and_session_include_set_logs_ui(): void
    {
        $this->app['env'] = 'local';

        if (! app()->routesAreCached()) {
            Route::middleware('web')->group(function () {
                require base_path('routes/preview.php');
            });
        }

        $this->get('/_preview/workout-logs')
            ->assertOk()
            ->assertSee('Catatan beban')
            ->assertSee('2 kg × 10 rep', false)
            ->assertSee('12 rep', false)
            ->assertSee('30 dtk', false)
            ->assertSee('2.5 kg × 8 rep', false);

        $this->get('/_preview/programs/session')
            ->assertOk()
            ->assertSee('Catat beban', false)
            ->assertSee('Beban (kg)', false)
            ->assertSee('set_logs', false);
    }
}
