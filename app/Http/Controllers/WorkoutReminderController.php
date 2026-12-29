<?php

namespace App\Http\Controllers;

use App\Models\WorkoutPlan;
use App\Models\WorkoutReminder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkoutReminderController extends Controller
{
    /**
     * Simpan atau perbarui pengingat jadwal untuk satu program latihan.
     */
    public function update(Request $request, WorkoutPlan $program): RedirectResponse
    {
        $this->authorizePlan($request->user(), $program);

        $validated = $request->validate([
            'reminder_time' => ['required', 'date_format:H:i'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'reminder_time.required' => 'Pilih jam pengingat terlebih dahulu.',
            'reminder_time.date_format' => 'Format jam tidak valid. Gunakan format 24 jam, misalnya 17:00.',
        ]);

        WorkoutReminder::updateOrCreate(
            ['workout_plan_id' => $program->id],
            [
                'user_id' => $request->user()->id,
                'reminder_time' => $validated['reminder_time'],
                'is_active' => $request->boolean('is_active'),
            ]
        );

        return redirect()->route('programs.show', $program)
            ->with('success', 'Pengingat jadwal berhasil disimpan.');
    }

    /**
     * Hapus pengingat jadwal program.
     */
    public function destroy(Request $request, WorkoutPlan $program): RedirectResponse
    {
        $this->authorizePlan($request->user(), $program);

        $program->reminder?->delete();

        return redirect()->route('programs.show', $program)
            ->with('success', 'Pengingat jadwal dihapus.');
    }

    private function authorizePlan($user, WorkoutPlan $plan): void
    {
        if ($plan->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403, 'Anda tidak berhak mengakses program ini.');
        }
    }
}
