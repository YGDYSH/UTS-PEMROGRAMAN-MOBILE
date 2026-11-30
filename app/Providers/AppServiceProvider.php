<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Set locale Indonesia untuk Carbon (format tanggal)
        Carbon::setLocale('id');

        // Gunakan Bootstrap untuk pagination styling (konsisten dengan Tailwind via class overrides)
        // Frontend bisa override dengan Tailwind pagination views
        Paginator::defaultView('pagination::tailwind');
        Paginator::defaultSimpleView('pagination::simple-tailwind');
    }
}
