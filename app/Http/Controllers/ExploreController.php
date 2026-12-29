<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ExploreController extends Controller
{
    /**
     * Halaman pusat navigasi mobile untuk menjelajah fitur pendukung.
     */
    public function index(): View
    {
        return view('explore');
    }
}
