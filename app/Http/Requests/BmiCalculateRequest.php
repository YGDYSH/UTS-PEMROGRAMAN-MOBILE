<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BmiCalculateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gender' => ['required', 'string', 'in:pria,wanita,male,female'],
            'age' => ['required', 'integer', 'min:18', 'max:100'],
            'height' => ['required', 'numeric', 'min:100', 'max:250'],
            'weight' => ['required', 'numeric', 'min:20', 'max:300'],
        ];
    }

    public function messages(): array
    {
        return [
            'gender.required' => 'Pilih jenis kelamin Anda.',
            'age.required' => 'Usia wajib diisi.',
            'age.min' => 'Kalkulator ini diperuntukkan bagi dewasa (minimal 18 tahun).',
            'age.max' => 'Usia maksimal 100 tahun.',
            'height.required' => 'Tinggi badan wajib diisi.',
            'height.min' => 'Tinggi badan minimal 100 cm.',
            'height.max' => 'Tinggi badan maksimal 250 cm.',
            'weight.required' => 'Berat badan wajib diisi.',
            'weight.min' => 'Berat badan minimal 20 kg.',
            'weight.max' => 'Berat badan maksimal 300 kg.',
        ];
    }
}
