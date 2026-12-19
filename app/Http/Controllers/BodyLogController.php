<?php

namespace App\Http\Controllers;

use App\Http\Requests\BodyLogStoreRequest;
use App\Models\BodyLog;
use App\Services\BmiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BodyLogController extends Controller
{
    /**
     * Store a newly recorded body weight entry.
     */
    public function store(BodyLogStoreRequest $request, BmiService $bmiService): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $profile = $user->profile;

        $height = $profile?->height_cm ?? 165.0;
        $bmiResult = $bmiService->calculate((float) $validated['weight_kg'], (float) $height);

        $existingLog = BodyLog::where('user_id', $user->id)
            ->whereDate('log_date', $validated['log_date'])
            ->first();

        if ($existingLog) {
            $existingLog->update([
                'weight_kg' => $validated['weight_kg'],
                'bmi_value' => $bmiResult['bmi'],
                'notes' => $validated['notes'] ?? $existingLog->notes,
            ]);
        } else {
            BodyLog::create([
                'user_id' => $user->id,
                'weight_kg' => $validated['weight_kg'],
                'bmi_value' => $bmiResult['bmi'],
                'log_date' => $validated['log_date'],
                'notes' => $validated['notes'] ?? null,
            ]);
        }

        // Perbarui bobot terkini di profil pengguna
        if ($profile) {
            $profile->update([
                'current_weight_kg' => $validated['weight_kg'],
                'last_active_at' => now(),
            ]);
        }

        return back()->with('success', 'Catatan berat badan berhasil ditambahkan! BMI terbaru: ' . $bmiResult['bmi'] . ' (' . $bmiResult['category'] . ').');
    }

    /**
     * Update the specified body weight entry and sync profile weight/BMI.
     */
    public function update(BodyLogStoreRequest $request, BodyLog $bodyLog, BmiService $bmiService): RedirectResponse
    {
        if ($bodyLog->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            abort(403);
        }

        $validated = $request->validated();
        $owner = $bodyLog->user ?? $request->user();
        $profile = $owner->profile;

        // Pastikan tidak bentrok dengan entri lain pada tanggal yang sama
        $duplicate = BodyLog::where('user_id', $bodyLog->user_id)
            ->whereDate('log_date', $validated['log_date'])
            ->where('id', '!=', $bodyLog->id)
            ->exists();

        if ($duplicate) {
            return back()
                ->withErrors(['log_date' => 'Sudah ada catatan berat badan pada tanggal tersebut.'])
                ->withInput();
        }

        $height = $profile?->height_cm ?? 165.0;
        $bmiResult = $bmiService->calculate((float) $validated['weight_kg'], (float) $height);

        $bodyLog->update([
            'weight_kg' => $validated['weight_kg'],
            'bmi_value' => $bmiResult['bmi'],
            'log_date' => $validated['log_date'],
            'notes' => $validated['notes'] ?? null,
        ]);

        // Sinkronkan bobot terkini profil dari log terbaru
        $latestLog = BodyLog::where('user_id', $bodyLog->user_id)->latest('log_date')->first();
        if ($latestLog && $profile) {
            $profile->update([
                'current_weight_kg' => $latestLog->weight_kg,
                'last_active_at' => now(),
            ]);
        }

        return back()->with('success', 'Catatan berat badan berhasil diperbarui! BMI: ' . $bmiResult['bmi'] . ' (' . $bmiResult['category'] . ').');
    }

    /**
     * Remove the specified body weight entry.
     */
    public function destroy(Request $request, BodyLog $bodyLog): RedirectResponse
    {
        if ($bodyLog->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            abort(403);
        }

        $bodyLog->delete();

        // Update profile current weight to latest log
        $latestLog = BodyLog::where('user_id', $request->user()->id)->latest('log_date')->first();
        if ($latestLog && $request->user()->profile) {
            $request->user()->profile->update([
                'current_weight_kg' => $latestLog->weight_kg,
            ]);
        }

        return back()->with('success', 'Catatan bobot telah dihapus.');
    }
}
