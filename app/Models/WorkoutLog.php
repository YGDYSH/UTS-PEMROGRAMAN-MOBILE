<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkoutLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'workout_plan_id',
        'exercise_id',
        'duration_minutes',
        'notes',
        'set_logs',
        'completed',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'set_logs' => 'array',
            'completed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Kelompok catatan beban/reps per set yang siap ditampilkan (defensif terhadap data lama).
     */
    public function setLogGroups(): array
    {
        $groups = $this->set_logs;

        if (is_string($groups)) {
            $groups = json_decode($groups, true);
        }

        if (! is_array($groups)) {
            return [];
        }

        return collect($groups)
            ->filter(fn ($group) => is_array($group) && ! empty($group['sets']) && is_array($group['sets']))
            ->map(function (array $group) {
                $sets = collect($group['sets'])
                    ->filter(fn ($set) => is_array($set) && (
                        array_key_exists('weight_kg', $set) || array_key_exists('reps', $set)
                    ))
                    ->map(fn ($set) => [
                        'set' => isset($set['set']) ? (int) $set['set'] : null,
                        'weight_kg' => $set['weight_kg'] ?? null,
                        'reps' => $set['reps'] ?? null,
                    ])
                    ->values()
                    ->all();

                return [
                    'name' => (string) ($group['name'] ?? 'Latihan'),
                    'unit' => ($group['unit'] ?? 'repetisi') === 'detik' ? 'detik' : 'repetisi',
                    'sets' => $sets,
                ];
            })
            ->filter(fn ($group) => count($group['sets']) > 0)
            ->values()
            ->all();
    }

    /**
     * Format satu set menjadi teks ringkas, mis. "5 kg × 12 rep" atau "30 dtk".
     */
    public static function formatSetEntry(array $set, string $unit = 'repetisi'): string
    {
        $weight = $set['weight_kg'] ?? null;
        $reps = $set['reps'] ?? null;

        $parts = [];

        if (is_numeric($weight) && (float) $weight > 0) {
            $value = (float) $weight;
            $label = floor($value) == $value
                ? (string) (int) $value
                : rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
            $parts[] = $label . ' kg';
        }

        if (is_numeric($reps)) {
            $parts[] = (int) $reps . ($unit === 'detik' ? ' dtk' : ' rep');
        }

        if (empty($parts)) {
            return 'Tanpa beban';
        }

        return implode(' × ', $parts);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function workoutPlan(): BelongsTo
    {
        return $this->belongsTo(WorkoutPlan::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }
}
