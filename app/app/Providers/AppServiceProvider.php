<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\NumerologyService;
use App\Services\PredictionOrchestrator;
use App\Services\RustMLService;
use App\Services\StatsEngine;
use App\Services\VertexAIService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Rejestracja RustMLService
        $this->app->singleton(RustMLService::class, function ($app) {
            return new RustMLService(
                baseUrl: config('services.ml.url', 'http://ml:3000'),
                timeout: (int) config('services.ml.timeout', 5000),
            );
        });

        // Rejestracja VertexAIService
        $this->app->singleton(VertexAIService::class, function ($app) {
            return new VertexAIService(
                projectId: config('services.vertex_ai.project_id', ''),
                location: config('services.vertex_ai.location', 'us-central1'),
                model: config('services.vertex_ai.model', 'gemini-1.5-flash'),
            );
        });

        // Rejestracja StatsEngine
        $this->app->singleton(StatsEngine::class);

        // Rejestracja NumerologyService
        $this->app->singleton(NumerologyService::class);

        // Rejestracja PredictionOrchestrator
        $this->app->singleton(PredictionOrchestrator::class, function ($app) {
            return new PredictionOrchestrator(
                mlService: $app->make(RustMLService::class),
                vertexAI: $app->make(VertexAIService::class),
                statsEngine: $app->make(StatsEngine::class),
                numerologyService: $app->make(NumerologyService::class),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();
    }

    /**
     * Konfiguracja limitów żądań (Rate Limiting).
     */
    private function configureRateLimiting(): void
    {
        // Limit dla endpointu tworzenia predykcji (kosztowne operacje AI/ML)
        RateLimiter::for('predict', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        // Standardowy limit dla API
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Limit dla usuwania konta (1 żądanie na godzinę)
        RateLimiter::for('delete-account', function (Request $request) {
            return Limit::perHour(1)->by($request->user()?->id ?: $request->ip());
        });
    }
}
