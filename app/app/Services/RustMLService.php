<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\MLPredictionResult;
use App\Exceptions\MLServiceUnavailableException;
use App\Models\Draw;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Serwis komunikacji z mikroserwisem ML w Rust (Axum).
 *
 * Odpowiedzialność:
 * - Wysyłanie żądań predykcji do serwisu ML
 * - Obsługa błędów i retry z backoff
 * - Formatowanie danych wejściowych
 */
class RustMLService
{
    private const MAX_RETRIES = 2;

    private const RETRY_DELAYS_MS = [100, 500];

    public function __construct(
        private readonly string $baseUrl,
        private readonly int $timeout = 5000,
    ) {}

    /**
     * Wykonuje predykcję dla danego losowania.
     *
     * @param  Collection<int, Draw>  $recentDraws  Ostatnie losowania (domyślnie 30)
     * @param  Carbon  $targetDate  Data docelowego losowania
     * @param  string  $slot  Slot czasowy (afternoon|evening)
     *
     * @throws MLServiceUnavailableException
     */
    public function predict(Collection $recentDraws, Carbon $targetDate, string $slot): MLPredictionResult
    {
        $payload = $this->buildPayload($recentDraws, $targetDate, $slot);

        $lastException = null;

        for ($attempt = 0; $attempt <= self::MAX_RETRIES; $attempt++) {
            try {
                if ($attempt > 0) {
                    usleep(self::RETRY_DELAYS_MS[$attempt - 1] * 1000);
                }

                $response = Http::timeout($this->timeout / 1000)
                    ->connectTimeout(2)
                    ->post("{$this->baseUrl}/predict/smart", $payload);

                if ($response->successful()) {
                    return MLPredictionResult::fromResponse($response->json());
                }

                Log::warning('ML Service returned error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'attempt' => $attempt + 1,
                ]);

                $lastException = new MLServiceUnavailableException(
                    "ML Service returned status {$response->status()}"
                );
            } catch (ConnectionException $e) {
                Log::warning('ML Service connection error', [
                    'message' => $e->getMessage(),
                    'attempt' => $attempt + 1,
                ]);
                $lastException = new MLServiceUnavailableException($e->getMessage());
            } catch (RequestException $e) {
                Log::warning('ML Service request error', [
                    'message' => $e->getMessage(),
                    'attempt' => $attempt + 1,
                ]);
                $lastException = new MLServiceUnavailableException($e->getMessage());
            }
        }

        Log::error('ML Service unavailable after all retries', [
            'base_url' => $this->baseUrl,
            'target_date' => $targetDate->toDateString(),
            'slot' => $slot,
        ]);

        throw $lastException ?? new MLServiceUnavailableException;
    }

    /**
     * Buduje payload dla żądania do serwisu ML.
     *
     * @param  Collection<int, Draw>  $recentDraws
     * @return array<string, mixed>
     */
    private function buildPayload(Collection $recentDraws, Carbon $targetDate, string $slot): array
    {
        return [
            'recent_draws' => $recentDraws->map(fn (Draw $draw) => [
                'date' => $draw->draw_date->toDateString(),
                'slot' => $draw->time_slot,
                'numbers' => $draw->numbers,
            ])->toArray(),
            'target_date' => $targetDate->toDateString(),
            'target_slot' => $slot,
        ];
    }
}
