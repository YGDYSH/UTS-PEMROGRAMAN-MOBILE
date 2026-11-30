<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboardingCompleted
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !$user->isAdmin()) {
            $hasCompleted = $user->hasCompletedOnboarding();

            // Jika belum selesai onboarding dan bukan sedang membuka halaman onboarding atau logout
            if (!$hasCompleted && !$request->is('onboarding*') && !$request->is('logout')) {
                return redirect()->route('onboarding.show');
            }

            // Jika sudah selesai onboarding dan berusaha kembali ke onboarding
            if ($hasCompleted && $request->is('onboarding*')) {
                return redirect()->route('dashboard');
            }
        }

        return $next($request);
    }
}
