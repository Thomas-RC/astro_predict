<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\DreamInterpretationResult;
use App\Exceptions\GeminiUnavailableException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Serwis integracji z Google Vertex AI (Gemini 1.5).
 *
 * Odpowiedzialność:
 * - Interpretacja snów użytkowników
 * - Wybór 5 liczb z top-20 ML pasujących do symboliki snu
 * - Cache'owanie odpowiedzi po prompt_hash
 */
class VertexAIService
{
    private const TIMEOUT_SECONDS = 10;

    private const CACHE_TTL_DAYS = 7;

    public function __construct(
        private readonly string $projectId,
        private readonly string $location = 'us-central1',
        private readonly string $model = 'gemini-1.5-flash',
    ) {}

    /**
     * Interpretuje sen i wybiera liczby loteryjne.
     *
     * @param string $dreamText Opis snu użytkownika
     * @param array<int> $topMLNumbers Top 20 liczb z ML
     * @param string $promptHash Hash do cache'owania
     *
     * @throws GeminiUnavailableException
     */
    public function interpretDream(string $dreamText, array $topMLNumbers, string $promptHash): DreamInterpretationResult
    {
        // Sprawdź cache
        $cacheKey = "gemini:{$promptHash}";
        $cached = Cache::get($cacheKey);

        if ($cached !== null) {
            Log::debug('Gemini response from cache', ['hash' => $promptHash]);

            return DreamInterpretationResult::fromGeminiResponse($cached, fromCache: true);
        }

        try {
            $response = $this->callGeminiAPI($dreamText, $topMLNumbers);

            // Zapisz do cache
            Cache::put($cacheKey, $response, now()->addDays(self::CACHE_TTL_DAYS));

            return DreamInterpretationResult::fromGeminiResponse($response);
        } catch (\Exception $e) {
            Log::warning('Gemini API error', [
                'message' => $e->getMessage(),
                'dream_text_length' => strlen($dreamText),
            ]);

            throw new GeminiUnavailableException($e->getMessage());
        }
    }

    /**
     * Wywołuje API Gemini.
     *
     * @param array<int> $topMLNumbers
     * @return array{numbers: array<int>, explanation: string}
     */
    private function callGeminiAPI(string $dreamText, array $topMLNumbers): array
    {
        $prompt = $this->buildPrompt($dreamText, $topMLNumbers);

        $endpoint = sprintf(
            'https://%s-aiplatform.googleapis.com/v1/projects/%s/locations/%s/publishers/google/models/%s:generateContent',
            $this->location,
            $this->projectId,
            $this->location,
            $this->model
        );

        $response = Http::timeout(self::TIMEOUT_SECONDS)
            ->withToken($this->getAccessToken())
            ->post($endpoint, [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => $prompt]],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.7,
                    'maxOutputTokens' => 256,
                    'responseMimeType' => 'application/json',
                ],
            ]);

        if ($response->failed()) {
            throw new \RuntimeException("Gemini API error: {$response->status()}");
        }

        $content = $response->json('candidates.0.content.parts.0.text');

        if ($content === null) {
            throw new \RuntimeException('Invalid Gemini response structure');
        }

        $parsed = json_decode($content, true);

        if (! isset($parsed['numbers']) || ! is_array($parsed['numbers']) || count($parsed['numbers']) !== 5) {
            throw new \RuntimeException('Invalid Gemini response: expected 5 numbers');
        }

        return [
            'numbers' => array_map('intval', $parsed['numbers']),
            'explanation' => $parsed['explanation'] ?? 'Wybrano na podstawie symboliki snu.',
        ];
    }

    /**
     * Buduje prompt dla Gemini.
     *
     * @param array<int> $topMLNumbers
     */
    private function buildPrompt(string $dreamText, array $topMLNumbers): string
    {
        $numbersString = implode(', ', $topMLNumbers);

        return <<<PROMPT
Jesteś interpretatorem snów dla systemu wyboru liczb loteryjnych.

Sen użytkownika: "{$dreamText}"

Dostępne liczby (uporządkowane wg prawdopodobieństwa statystycznego):
{$numbersString}

Wybierz dokładnie 5 liczb z powyższej listy, które najlepiej pasują do symboliki snu.
Podaj jednozdaniowe wyjaśnienie.

Odpowiedz w formacie JSON:
{
  "numbers": [n1, n2, n3, n4, n5],
  "explanation": "..."
}
PROMPT;
    }

    /**
     * Pobiera token dostępu do Vertex AI.
     */
    private function getAccessToken(): string
    {
        // W produkcji: użyj google/cloud-core lub ADC (Application Default Credentials)
        // Tutaj zakładamy, że credentials są skonfigurowane przez GOOGLE_APPLICATION_CREDENTIALS
        $credentialsPath = config('services.vertex_ai.credentials_path');

        if ($credentialsPath && file_exists($credentialsPath)) {
            // Implementacja odczytu service account i generowania JWT
            // W uproszczeniu - w produkcji użyj biblioteki google/auth
            return $this->generateServiceAccountToken($credentialsPath);
        }

        // Fallback dla lokalnego developmentu z gcloud auth
        $token = shell_exec('gcloud auth print-access-token 2>/dev/null');

        return trim($token ?? '');
    }

    /**
     * Generuje token z service account credentials.
     */
    private function generateServiceAccountToken(string $credentialsPath): string
    {
        // W produkcji zalecane jest użycie google/auth library
        // To jest uproszczona implementacja
        $credentials = json_decode(file_get_contents($credentialsPath), true);

        // JWT generation logic here
        // Dla MVP można użyć: composer require google/auth

        return '';
    }
}
