<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WorkoutLogStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Normalisasi catatan beban/reps per set yang dikirim sebagai JSON opsional.
     * Nilai di luar batas aman dirapikan agar fitur opsional ini tidak menghalangi simpan sesi.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->exists('set_logs')) {
            return;
        }

        $raw = $this->input('set_logs');

        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : null;
        }

        if (! is_array($raw)) {
            $this->merge(['set_logs' => null]);

            return;
        }

        $cleanGroups = [];

        foreach (array_slice($raw, 0, 20) as $group) {
            if (! is_array($group)) {
                continue;
            }

            $cleanSets = [];

            foreach (array_slice((array) ($group['sets'] ?? []), 0, 10) as $index => $set) {
                if (! is_array($set)) {
                    continue;
                }

                $weight = $set['weight_kg'] ?? null;
                $reps = $set['reps'] ?? null;

                $weight = is_numeric($weight) && (float) $weight >= 0
                    ? round(min(500.0, (float) $weight), 2)
                    : null;

                $reps = is_numeric($reps) && (float) $reps >= 0
                    ? (int) min(100, round((float) $reps))
                    : null;

                if ($weight === null && $reps === null) {
                    continue;
                }

                $setNumber = isset($set['set']) && is_numeric($set['set'])
                    ? (int) $set['set']
                    : $index + 1;

                $cleanSets[] = [
                    'set' => min(10, max(1, $setNumber)),
                    'weight_kg' => $weight,
                    'reps' => $reps,
                ];
            }

            if (empty($cleanSets)) {
                continue;
            }

            $cleanGroups[] = [
                'exercise_id' => isset($group['exercise_id']) && is_numeric($group['exercise_id'])
                    ? (int) $group['exercise_id']
                    : null,
                'name' => isset($group['name'])
                    ? mb_substr(trim((string) $group['name']), 0, 120)
                    : 'Latihan',
                'unit' => ($group['unit'] ?? 'repetisi') === 'detik' ? 'detik' : 'repetisi',
                'sets' => $cleanSets,
            ];
        }

        $this->merge(['set_logs' => $cleanGroups ?: null]);
    }

    public function rules(): array
    {
        return [
            'workout_plan_id' => [
                'nullable',
                'integer',
                Rule::exists('workout_plans', 'id')->where('user_id', $this->user()->id),
            ],
            'exercise_id' => ['nullable', 'integer', Rule::exists('exercises', 'id')],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:360'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'completed' => ['nullable', 'boolean'],
            'set_logs' => ['nullable', 'array', 'max:20'],
            'set_logs.*.exercise_id' => ['nullable', 'integer', Rule::exists('exercises', 'id')],
            'set_logs.*.name' => ['required', 'string', 'max:120'],
            'set_logs.*.unit' => ['required', Rule::in(['repetisi', 'detik'])],
            'set_logs.*.sets' => ['required', 'array', 'min:1', 'max:10'],
            'set_logs.*.sets.*.set' => ['required', 'integer', 'min:1', 'max:10'],
            'set_logs.*.sets.*.weight_kg' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'set_logs.*.sets.*.reps' => ['nullable', 'integer', 'min:0', 'max:100'],
        ];
    }
}
