<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exercise;
use App\Models\User;
use App\Models\WorkoutPlan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Admin dashboard: statistik, chart registrasi, dan pengguna terbaru.
     */
    public function index(Request $request): View
    {
        Carbon::setLocale('id');

        // 1. Stat cards
        $totalUsers = 0;
        $activeUsers = 0;
        $totalExercises = 0;
        $totalPlans = 0;

        try {
            $totalUsers = User::count();
            $activeUsers = User::where('is_active', true)->count();
            $totalExercises = Exercise::count();
            $totalPlans = WorkoutPlan::count();
        } catch (\Throwable $e) {
            // Tabel belum di-migrate oleh DBA
        }

        // 2. Chart registrasi 8 minggu terakhir
        $registrationChartLabels = [];
        $registrationChartData = [];
        try {
            for ($i = 7; $i >= 0; $i--) {
                $weekStart = Carbon::now()->subWeeks($i)->startOfWeek();
                $weekEnd = Carbon::now()->subWeeks($i)->endOfWeek();
                $count = User::whereBetween('created_at', [$weekStart, $weekEnd])->count();
                $registrationChartLabels[] = 'Mgg ' . $weekStart->isoFormat('D/M');
                $registrationChartData[] = $count;
            }
        } catch (\Throwable $e) {}

        // 3. Pengguna terbaru (5 terakhir)
        $latestUsers = collect();
        try {
            $latestUsers = User::latest()->take(5)->get();
        } catch (\Throwable $e) {}

        $viewName = view()->exists('admin.dashboard') ? 'admin.dashboard' : 'dashboard';
        return view($viewName, compact(
            'totalUsers',
            'activeUsers',
            'totalExercises',
            'totalPlans',
            'registrationChartLabels',
            'registrationChartData',
            'latestUsers'
        ));
    }
}
