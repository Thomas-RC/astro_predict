<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\DashboardController;

Route::get('/', [WelcomeController::class, 'index'])
    ->name('home')
    ->middleware('guest');

// Google OAuth routes
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
    ->name('auth.google.redirect')
    ->middleware('guest');

Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
    ->name('auth.google.callback')
    ->middleware('guest');

// Authenticated routes
Route::middleware(['auth:sanctum'])->group(function () {
    // Onboarding - first-time setup (only for users without birth_date)
    Route::get('/onboarding', [OnboardingController::class, 'show'])
        ->name('onboarding')
        ->middleware('guest.birthdate');

    // Dashboard - Generator (requires birth_date for ASTRO strategy)
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard')
        ->middleware('verified.birthdate');
});

// DEBUG: Check auth status
Route::get('/debug/auth', function () {
    return response()->json([
        'authenticated_web' => Auth::guard('web')->check(),
        'user_web' => Auth::guard('web')->user(),
        'authenticated_default' => Auth::check(),
        'user_default' => Auth::user(),
        'session_id' => session()->getId(),
        'session_data' => session()->all(),
    ]);
})->name('debug.auth');
