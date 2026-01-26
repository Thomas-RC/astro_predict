<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DrawController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\VertexAiSettingsController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Public routes (no auth required)
Route::get('/draws', [DrawController::class, 'index'])
    ->name('draws.index');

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

    // History - list of prediction sessions (no birth_date required)
    Route::get('/history', [HistoryController::class, 'index'])
        ->name('history.index');

    // History - show single session details
    Route::get('/history/{session}', [HistoryController::class, 'show'])
        ->name('history.show');

    // Profile - user profile management
    Route::get('/profile', [ProfileController::class, 'show'])
        ->name('profile.show');

    // Stats - user statistics dashboard
    Route::get('/stats', [StatsController::class, 'index'])
        ->name('stats.index');

    // Vertex AI Settings
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/vertex-ai', [VertexAiSettingsController::class, 'show'])
            ->name('vertex-ai');
        Route::put('/vertex-ai', [VertexAiSettingsController::class, 'update'])
            ->name('vertex-ai.update');
        Route::delete('/vertex-ai', [VertexAiSettingsController::class, 'destroy'])
            ->name('vertex-ai.destroy');
    });

    // Logout
    Route::post('/logout', function () {
        Auth::guard('web')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect('/');
    })->name('logout');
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
