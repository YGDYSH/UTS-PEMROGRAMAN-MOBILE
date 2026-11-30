<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdminExerciseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'instructions' => ['nullable', 'string'],
            'primary_muscle' => ['required', 'string', 'max:100'],
            'difficulty' => ['required', 'string', 'in:beginner,intermediate,advanced'],
            'category' => ['nullable', 'string', 'max:100'],
            'required_tools' => ['nullable', 'array'],
            'contraindicated' => ['nullable', 'array'],
            'duration_seconds' => ['nullable', 'integer', 'min:5', 'max:600'],
            'reps_default' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sets_default' => ['nullable', 'integer', 'min:1', 'max:10'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
