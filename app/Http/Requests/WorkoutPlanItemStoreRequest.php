<?php

namespace App\Http\Requests;

use App\Models\WorkoutPlan;
use Illuminate\Foundation\Http\FormRequest;

class WorkoutPlanItemStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $program = $this->route('program');

        if (! $user || ! $program instanceof WorkoutPlan) {
            return false;
        }

        return $program->user_id === $user->id || $user->isAdmin();
    }

    public function rules(): array
    {
        return [
            'exercise_id' => ['required', 'integer', 'exists:exercises,id'],
            'sets' => ['nullable', 'integer', 'min:1', 'max:10'],
            'reps' => ['nullable', 'integer', 'min:1', 'max:100'],
            'rest_seconds' => ['nullable', 'integer', 'min:0', 'max:300'],
            'unit' => ['nullable', 'string', 'in:repetisi,detik'],
        ];
    }
}
