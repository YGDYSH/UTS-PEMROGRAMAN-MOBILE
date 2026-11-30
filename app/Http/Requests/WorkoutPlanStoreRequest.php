<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WorkoutPlanStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'goal_type' => ['required', 'string', 'in:lose_weight,build_muscle,stamina,maintain'],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['string', 'in:mon,tue,wed,thu,fri,sat,sun'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.exercise_id' => ['nullable', 'integer'],
            'items.*.sets' => ['required', 'integer', 'min:1', 'max:10'],
            'items.*.reps' => ['required', 'integer', 'min:1', 'max:100'],
            'items.*.rest_seconds' => ['required', 'integer', 'min:0', 'max:300'],
            'items.*.unit' => ['required', 'string', 'in:repetisi,detik'],
            'items.*.sort_order' => ['nullable', 'integer'],
        ];
    }
}
