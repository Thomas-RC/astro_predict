<?php

declare(strict_types=1);

use App\Http\Controllers\Api\CouponController;
use App\Http\Controllers\Api\DrawController;
use App\Http\Controllers\Api\PredictionSessionController;
use App\Http\Controllers\Api\StatsController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Endpointy REST API dla aplikacji "Asystent Gier Liczbowych".
| Wszystkie trasy są poprzedzone prefiksem /api.
|
*/

// Publiczne endpointy - losowania i globalne statystyki
Route::prefix('draws')->group(function (): void {
    Route::get('/', [DrawController::class, 'index'])->name('api.draws.index');
    Route::get('/latest', [DrawController::class, 'latest'])->name('api.draws.latest');
    Route::get('/{draw}', [DrawController::class, 'show'])->name('api.draws.show');
});

Route::get('/stats/global', [StatsController::class, 'global'])->name('api.stats.global');

// Chronione endpointy - wymagają autentykacji Sanctum
Route::middleware(['auth:sanctum'])->group(function (): void {
    // Sesje predykcji
    Route::apiResource('sessions', PredictionSessionController::class)->names([
        'index' => 'api.sessions.index',
        'store' => 'api.sessions.store',
        'show' => 'api.sessions.show',
        'update' => 'api.sessions.update',
        'destroy' => 'api.sessions.destroy',
    ]);

    // Kupony w kontekście sesji
    Route::get('/sessions/{session}/coupons', [CouponController::class, 'index'])
        ->name('api.sessions.coupons.index');

    // Pojedynczy kupon
    Route::get('/coupons/{coupon}', [CouponController::class, 'show'])
        ->name('api.coupons.show');

    // Profil użytkownika
    Route::get('/user', [UserController::class, 'show'])->name('api.user.show');
    Route::put('/user', [UserController::class, 'update'])->name('api.user.update');
    Route::patch('/user', [UserController::class, 'patch'])->name('api.user.patch');
    Route::delete('/user', [UserController::class, 'destroy'])->name('api.user.destroy');

    // Statystyki użytkownika
    Route::get('/stats', [StatsController::class, 'index'])->name('api.stats.index');
});
