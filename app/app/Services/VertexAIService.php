<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\DreamInterpretationResult;
use App\Exceptions\GeminiUnavailableException;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Auth\HttpHandler\HttpHandlerFactory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Serwis integracji z Google Vertex AI (Gemini 1.5).
 *
 * Odpowiedzialność:
 * - Interpretacja snów użytkowników
 * - Wybór 5 liczb z top-20 ML pasujących do symboliki snu
 * - Generowanie kombinacji CORE bez snu (analiza statystyczna)
 * - Cache'owanie odpowiedzi po prompt_hash
 */
class VertexAIService
{
    private const TIMEOUT_SECONDS = 10;

    private const CACHE_TTL_DAYS = 7;

    private ?ServiceAccountCredentials $credentials = null;

    public function __construct(
        private readonly string $projectId,
        private readonly string $location = 'us-central1',
        private readonly string $model = 'gemini-1.5-flash',
        private readonly ?string $serviceAccountKeyJson = null,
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
        } catch (\RuntimeException $e) {
            Log::warning('Gemini API error', [
                'message' => $e->getMessage(),
                'dream_text_length' => strlen($dreamText),
                'project_id' => $this->projectId,
                'model' => $this->model,
                'location' => $this->location,
            ]);

            throw new GeminiUnavailableException($e->getMessage());
        } catch (\Exception $e) {
            Log::error('Unexpected error in VertexAI interpretDream', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'dream_text_length' => strlen($dreamText),
                'project_id' => $this->projectId,
            ]);

            throw new GeminiUnavailableException('Wystąpił nieoczekiwany błąd podczas interpretacji snu.');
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

        try {
            $accessToken = $this->getAccessToken();
        } catch (\RuntimeException $e) {
            Log::error('Failed to get Vertex AI access token', [
                'project_id' => $this->projectId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }

        $response = Http::timeout(self::TIMEOUT_SECONDS)
            ->withToken($accessToken)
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
            $errorBody = $response->json();
            Log::warning('Gemini API request failed', [
                'status' => $response->status(),
                'error' => $errorBody,
                'endpoint' => $endpoint,
                'project_id' => $this->projectId,
            ]);

            $errorMessage = $errorBody['error']['message'] ?? "Gemini API error: {$response->status()}";
            throw new \RuntimeException($errorMessage);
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
     * Generuje kombinacje CORE bez tekstu snu - AI analizuje top-20 ML.
     *
     * @param array<int> $topMLNumbers Top 20 liczb z ML
     * @param int $count Ile kombinacji wygenerować
     * @param string $sessionHash Hash sesji do cache'owania
     * @return array<DreamInterpretationResult>
     * @throws GeminiUnavailableException
     */
    public function generateCoreCombinations(array $topMLNumbers, int $count, string $sessionHash): array
    {
        $results = [];
        
        for ($i = 0; $i < $count; $i++) {
            $cacheKey = "gemini:core:{$sessionHash}:{$i}";
            $cached = Cache::get($cacheKey);

            if ($cached !== null) {
                Log::debug('Gemini core combination from cache', ['hash' => $sessionHash, 'index' => $i]);
                $results[] = DreamInterpretationResult::fromGeminiResponse($cached, fromCache: true);
                continue;
            }

            try {
                $response = $this->callGeminiAPICore($topMLNumbers, $i);
                
                // Zapisz do cache
                Cache::put($cacheKey, $response, now()->addDays(self::CACHE_TTL_DAYS));
                
                $results[] = DreamInterpretationResult::fromGeminiResponse($response);
            } catch (\Exception $e) {
                Log::warning('Failed to generate core combination', [
                    'index' => $i,
                    'error' => $e->getMessage(),
                ]);
                // Fallback do ML dla tego kuponu
                $results[] = DreamInterpretationResult::fallbackFromML($topMLNumbers);
            }
        }

        return $results;
    }

    /**
     * Wywołuje API Gemini dla kombinacji CORE (bez snu).
     *
     * @param array<int> $topMLNumbers
     * @param int $variationIndex Indeks wariacji (dla różnorodności)
     * @return array{numbers: array<int>, explanation: string}
     */
    private function callGeminiAPICore(array $topMLNumbers, int $variationIndex): array
    {
        $prompt = $this->buildCorePrompt($topMLNumbers, $variationIndex);

        $endpoint = sprintf(
            'https://%s-aiplatform.googleapis.com/v1/projects/%s/locations/%s/publishers/google/models/%s:generateContent',
            $this->location,
            $this->projectId,
            $this->location,
            $this->model
        );

        try {
            $accessToken = $this->getAccessToken();
        } catch (\RuntimeException $e) {
            Log::error('Failed to get Vertex AI access token for core combination', [
                'project_id' => $this->projectId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }

        $response = Http::timeout(self::TIMEOUT_SECONDS)
            ->withToken($accessToken)
            ->post($endpoint, [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => $prompt]],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.8, // Wyższa temperatura dla większej różnorodności
                    'maxOutputTokens' => 256,
                    'responseMimeType' => 'application/json',
                ],
            ]);

        if ($response->failed()) {
            $errorBody = $response->json();
            Log::warning('Gemini API request failed for core combination', [
                'status' => $response->status(),
                'error' => $errorBody,
                'project_id' => $this->projectId,
            ]);

            $errorMessage = $errorBody['error']['message'] ?? "Gemini API error: {$response->status()}";
            throw new \RuntimeException($errorMessage);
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
            'explanation' => $parsed['explanation'] ?? 'Wybrano na podstawie analizy statystycznej i wzorców.',
        ];
    }

    /**
     * Buduje prompt dla Gemini (kombinacje CORE bez snu).
     *
     * @param array<int> $topMLNumbers
     * @param int $variationIndex Indeks wariacji
     */
    private function buildCorePrompt(array $topMLNumbers, int $variationIndex): string
    {
        $numbersString = implode(', ', $topMLNumbers);

        return <<<PROMPT
Jesteś ekspertem analizy statystycznej dla systemu wyboru liczb loteryjnych.

Dostępne liczby (uporządkowane wg prawdopodobieństwa statystycznego z modelu ML):
{$numbersString}

Wybierz dokładnie 5 liczb z powyższej listy, tworząc zbalansowaną i optymalną kombinację.
Uwzględnij różnorodność zakresów wartości, rozkład parzystych/nieparzystych oraz wzorce statystyczne.
Wygeneruj kombinację różną od poprzednich (to jest wariacja #{$variationIndex}).

Podaj krótkie, jednozdaniowe wyjaśnienie dlaczego ta kombinacja jest optymalna.

Odpowiedz w formacie JSON:
{
  "numbers": [n1, n2, n3, n4, n5],
  "explanation": "..."
}
PROMPT;
    }

    /**
     * Buduje prompt dla Gemini (z tekstem snu).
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
     *
     * @throws \RuntimeException
     */
    private function getAccessToken(): string
    {
        // Jeśli mamy service account key JSON, użyj go
        if ($this->serviceAccountKeyJson !== null) {
            return $this->getAccessTokenFromServiceAccount();
        }

        // Fallback: spróbuj użyć pliku z konfiguracji (dla developmentu)
        $credentialsPath = config('services.vertex_ai.credentials_path');
        if ($credentialsPath && file_exists($credentialsPath)) {
            $keyJson = file_get_contents($credentialsPath);
            if ($keyJson !== false) {
                $this->credentials = $this->createCredentialsFromJson($keyJson);
                $httpHandler = HttpHandlerFactory::build();
                $token = $this->credentials->fetchAuthToken($httpHandler);
                return $token['access_token'];
            }
        }

        // Ostatni fallback: gcloud auth (tylko dla lokalnego developmentu)
        $token = shell_exec('gcloud auth print-access-token 2>/dev/null');
        $token = trim($token ?? '');

        if (empty($token)) {
            throw new \RuntimeException('Brak credentials do autentykacji Vertex AI. Skonfiguruj Service Account Key w ustawieniach.');
        }

        return $token;
    }

    /**
     * Pobiera token z service account JSON przekazanego w konstruktorze.
     *
     * @throws \RuntimeException
     */
    private function getAccessTokenFromServiceAccount(): string
    {
        if ($this->credentials === null) {
            $this->credentials = $this->createCredentialsFromJson($this->serviceAccountKeyJson);
        }

        try {
            $httpHandler = HttpHandlerFactory::build();
            $token = $this->credentials->fetchAuthToken($httpHandler);
            
            if (! isset($token['access_token'])) {
                throw new \RuntimeException('Brak access_token w odpowiedzi z Google OAuth2');
            }

            return $token['access_token'];
        } catch (\Exception $e) {
            Log::error('Failed to fetch Vertex AI access token', [
                'error' => $e->getMessage(),
                'project_id' => $this->projectId,
            ]);
            throw new \RuntimeException('Nie udało się uzyskać tokenu dostępu do Vertex AI: ' . $e->getMessage());
        }
    }

    /**
     * Tworzy instancję ServiceAccountCredentials z JSON credentials.
     *
     * @throws \RuntimeException
     */
    private function createCredentialsFromJson(string $keyJson): ServiceAccountCredentials
    {
        $credentials = json_decode($keyJson, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException('Nieprawidłowy format JSON credentials: ' . json_last_error_msg());
        }

        if (! isset($credentials['type']) || $credentials['type'] !== 'service_account') {
            throw new \RuntimeException('Credentials muszą być typu service_account');
        }

        if (! isset($credentials['client_email']) || ! isset($credentials['private_key'])) {
            throw new \RuntimeException('Brak wymaganych pól w credentials: client_email lub private_key');
        }

        // Scope dla Vertex AI
        $scopes = ['https://www.googleapis.com/auth/cloud-platform'];

        return new ServiceAccountCredentials(
            $scopes,
            $credentials
        );
    }
}
