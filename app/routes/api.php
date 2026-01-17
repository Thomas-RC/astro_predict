<?php

declare(strict_types=1);

use App\Http\Controllers\Api\CouponController;
use App\Http\Controllers\Api\DrawController;
use App\Http\Controllers\Api\PredictionSessionController;
use App\Http\Controllers\Api\StatsController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\VertexAiSettingsController;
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

// Publiczne endpointy - losowania i globalne statystyki (z rate limiting)
Route::middleware(['throttle:api'])->group(
    function (): void {
        Route::prefix('draws')->group(
            function (): void {
                Route::get('/', [DrawController::class, 'index'])->name('api.draws.index');
                Route::get('/latest', [DrawController::class, 'latest'])->name('api.draws.latest');
                Route::get('/{draw}', [DrawController::class, 'show'])->name('api.draws.show');
            }
        );

        Route::get('/stats/global', [StatsController::class, 'global'])->name('api.stats.global');
    }
);

// Chronione endpointy - wymagają autentykacji Sanctum
Route::middleware(['auth:sanctum', 'throttle:api'])->group(
    function (): void {
        // Sesje predykcji - index, show, update, destroy
        Route::get('/sessions', [PredictionSessionController::class, 'index'])
            ->name('api.sessions.index');
        Route::get('/sessions/{session}', [PredictionSessionController::class, 'show'])
            ->name('api.sessions.show');
        Route::put('/sessions/{session}', [PredictionSessionController::class, 'update'])
            ->name('api.sessions.update');
        Route::delete('/sessions/{session}', [PredictionSessionController::class, 'destroy'])
            ->name('api.sessions.destroy');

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

        // Statystyki użytkownika
        Route::get('/stats', [StatsController::class, 'index'])->name('api.stats.index');
    }
);

// Endpoint tworzenia sesji - osobny rate limit (kosztowne operacje AI/ML)
Route::middleware(['auth:sanctum', 'throttle:predict'])->group(
    function (): void {
        Route::post('/sessions', [PredictionSessionController::class, 'store'])
            ->name('api.sessions.store');
    }
);

// Usuwanie konta - bardzo restrykcyjny rate limit (1/godz)
Route::middleware(['auth:sanctum', 'throttle:delete-account'])->group(
    function (): void {
        Route::delete('/user', [UserController::class, 'destroy'])->name('api.user.destroy');
    }
);

// Vertex AI - testowanie połączenia (ograniczony rate limit: 5 req/min)
Route::middleware(['auth:sanctum', 'throttle:5,1'])->group(
    function (): void {
        Route::post('/settings/vertex-ai/test', [VertexAiSettingsController::class, 'testConnection'])
            ->name('api.settings.vertex-ai.test');
    }
);
