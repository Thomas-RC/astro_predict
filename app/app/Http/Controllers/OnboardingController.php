<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    /**
     * Display the onboarding form for first-time setup.
     *
     * This view collects the user's birth date, which is required
     * for calculating the Life Path Number and Zodiac Sign used
     * in the ASTRO strategy.
     */
    public function show(Request $request): View
    {
        return view('onboarding', [
            'user' => $request->user(),
            'minDate' => now()->subYears(100)->toDateString(),
            'maxDate' => now()->subYears(18)->toDateString(),
        ]);
    }
}
