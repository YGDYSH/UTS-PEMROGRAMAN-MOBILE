<?php

namespace App\Http\Controllers;

use App\Models\IntakeLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IntakeLogController extends Controller
{
    /**
     * Simpan catatan makanan atau air minum untuk hari ini.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $type = (string) $request->input('type', 'food');

        if ($type === 'water') {
            $validated = $request->validate([
                'type' => ['required', Rule::in(['food', 'water'])],
                'amount_ml' => ['required', 'integer', 'min:50', 'max:3000'],
            ], [
                'amount_ml.required' => 'Pilih jumlah air minum terlebih dahulu.',
                'amount_ml.min' => 'Jumlah air minum minimal 50 ml.',
                'amount_ml.max' => 'Jumlah air minum maksimal 3000 ml sekali catat.',
            ]);

            $user->intakeLogs()->create([
                'log_date' => today()->toDateString(),
                'type' => 'water',
                'meal_type' => null,
                'label' => 'Air putih',
                'calories' => null,
                'amount_ml' => (int) $validated['amount_ml'],
            ]);

            return redirect()->to(route('nutrition') . '#catatan-makan')
                ->with('success', 'Catatan air minum ditambahkan.');
        }

        $validated = $request->validate([
            'type' => ['required', Rule::in(['food', 'water'])],
            'meal_type' => ['required', Rule::in(array_keys(IntakeLog::MEAL_LABELS))],
            'label' => ['required', 'string', 'max:120'],
            'calories' => ['nullable', 'integer', 'min:0', 'max:5000'],
        ], [
            'meal_type.required' => 'Pilih waktu makan terlebih dahulu.',
            'label.required' => 'Tulis nama makanan atau minuman yang dicatat.',
            'label.max' => 'Nama makanan maksimal 120 karakter.',
            'calories.integer' => 'Kalori harus berupa angka.',
            'calories.max' => 'Kalori maksimal 5000 kkal sekali catat.',
        ]);

        $user->intakeLogs()->create([
            'log_date' => today()->toDateString(),
            'type' => 'food',
            'meal_type' => $validated['meal_type'],
            'label' => trim($validated['label']),
            'calories' => isset($validated['calories']) ? (int) $validated['calories'] : null,
            'amount_ml' => null,
        ]);

        return redirect()->to(route('nutrition') . '#catatan-makan')
            ->with('success', 'Catatan makanan ditambahkan.');
    }

    /**
     * Hapus catatan milik pengguna sendiri.
     */
    public function destroy(Request $request, IntakeLog $intakeLog): RedirectResponse
    {
        if ($intakeLog->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak berhak menghapus catatan ini.');
        }

        $intakeLog->delete();

        return redirect()->to(route('nutrition') . '#catatan-makan')
            ->with('success', 'Catatan makan/minum dihapus.');
    }
}
