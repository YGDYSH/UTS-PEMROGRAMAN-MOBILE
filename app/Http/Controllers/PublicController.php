<?php

namespace App\Http\Controllers;

use App\Http\Requests\BmiCalculateRequest;
use App\Models\Quote;
use App\Services\BmiService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicController extends Controller
{
    /**
     * Display the public landing page.
     */
    public function landing(): View
    {
        $quote = null;
        try {
            $quote = Quote::active()->inRandomOrder()->first();
        } catch (\Throwable $e) {
            // Jika tabel database belum di-migrate oleh DBA
        }

        if (!$quote) {
            $quote = (object) [
                'quote_text' => 'Konsistensi 15 menit hari ini jauh lebih berharga daripada 2 jam seminggu sekali.',
                'author' => 'BugarKu Pemula',
            ];
        }

        $viewName = view()->exists('landing') ? 'landing' : 'welcome';
        return view($viewName, compact('quote'));
    }

    /**
     * Show public BMI calculator page.
     */
    public function bmi(): View
    {
        $result = null;
        $inputs = [
            'gender' => 'pria',
            'age' => 25,
            'height' => 165,
            'weight' => 60,
        ];

        $viewName = view()->exists('bmi') ? 'bmi' : 'welcome';
        return view($viewName, compact('result', 'inputs'));
    }

    /**
     * Process BMI calculation and return view with Asia-Pacific result.
     */
    public function calculateBmi(BmiCalculateRequest $request, BmiService $bmiService): View
    {
        $inputs = $request->validated();
        $result = $bmiService->calculate((float) $inputs['weight'], (float) $inputs['height']);

        $viewName = view()->exists('bmi') ? 'bmi' : 'welcome';
        return view($viewName, compact('result', 'inputs'));
    }
}
