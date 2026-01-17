<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the dashboard / generator view.
     *
     * This is the main view for generating prediction strategies.
     * User inputs dream description, budget, target date, and time slot.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'user' => $user,
            'minBudget' => 7.50, // Minimum 3 coupons × 2.50 PLN
            'couponPrice' => 2.50,
            'today' => now()->toDateString(),
            'maxDate' => now()->addDays(7)->toDateString(),
            'hasVertexAi' => $user ? $user->hasVertexAiConfigured() : false,
        ]);
    }
}
