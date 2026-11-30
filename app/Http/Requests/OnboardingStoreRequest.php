<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OnboardingStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'gender' => ['required', 'string', 'in:pria,wanita,male,female'],
            'birth_date' => ['nullable', 'date'],
            'age' => ['nullable', 'integer', 'min:18', 'max:100'],
            'height_cm' => ['required', 'numeric', 'min:100', 'max:250'],
            'current_weight_kg' => ['required', 'numeric', 'min:20', 'max:300'],
            'activity_level' => ['required', 'string', 'in:sedentary,light,moderate,active'],
            'fitness_level' => ['required', 'string', 'in:beginner,intermediate,advanced'],
            'goal_type' => ['required', 'string', 'in:lose_weight,build_muscle,stamina,maintain'],
            'target_weight_kg' => ['nullable', 'numeric', 'min:20', 'max:300'],
            'target_weeks' => ['nullable', 'integer', 'min:1', 'max:52'],
            'equipped_tools' => ['nullable', 'array'],
            'joint_conditions' => ['nullable', 'array'],
        ];
    }
}
