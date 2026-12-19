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
        ];
    }
}
