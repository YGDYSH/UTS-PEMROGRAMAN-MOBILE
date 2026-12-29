<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    /**
     * Tandai / lepas gerakan dari favorit pengguna yang sedang login.
     */
    public function toggle(Request $request, Exercise $exercise): RedirectResponse
    {
        $changes = $request->user()->favoriteExercises()->toggle($exercise->getKey());
        $added = count($changes['attached'] ?? []) > 0;

        return redirect()
            ->back(302, [], route('exercises.index'))
            ->with('success', $added
                ? 'Gerakan ditambahkan ke favorit.'
                : 'Gerakan dihapus dari favorit.');
    }
}
