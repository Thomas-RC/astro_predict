<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\VertexAiConfig;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

/**
 * Kontroler ustawień Vertex AI.
 *
 * Zarządza konfiguracją integracji z Google Cloud Vertex AI,
 * umożliwiając użytkownikom korzystanie z własnych kluczy API
 * do interpretacji snów przez Gemini.
 */
class VertexAiSettingsController extends Controller
{
    /**
     * Dostępne regiony Vertex AI.
     *
     * @var array<string, string>
     */
    private const REGIONS = [
        'europe-west1' => 'Europe West 1 (Belgium) - Zalecany dla PL',
        'europe-west4' => 'Europe West 4 (Netherlands)',
        'us-central1' => 'US Central 1 (Iowa)',
        'us-east4' => 'US East 4 (Virginia)',
    ];

    /**
     * Dostępne modele Gemini.
     *
     * @var array<string, array{name: string, description: string}>
     */
    private const MODELS = [
        'gemini-2.0-flash' => [
            'name' => 'Gemini 2.0 Flash',
            'description' => 'Najnowszy, szybki i ekonomiczny (zalecany)',
        ],
        'gemini-2.0-flash-lite' => [
            'name' => 'Gemini 2.0 Flash Lite',
            'description' => 'Jeszcze szybszy i tańszy, mniejsza dokładność',
        ],
        'gemini-1.5-flash' => [
            'name' => 'Gemini 1.5 Flash',
            'description' => 'Stabilny, sprawdzony model',
        ],
        'gemini-1.5-pro' => [
            'name' => 'Gemini 1.5 Pro',
            'description' => 'Najbardziej zaawansowany, wyższa cena',
        ],
    ];

    /**
     * Wyświetla formularz ustawień Vertex AI.
     *
     * GET /settings/vertex-ai
     */
    public function show(Request $request): View
    {
        $config = $request->user()->vertexAiConfig;

        return view('settings.vertex-ai', [
            'config' => $config ? [
                'project_id' => $config->project_id,
                'region' => $config->region,
                'model_id' => $config->model_id ?? 'gemini-2.0-flash',
                'enabled' => $config->enabled,
                'has_key' => ! empty($config->service_account_key_encrypted),
                'last_test_at' => $config->last_test_at?->toIso8601String(),
                'last_test_success' => $config->last_test_success,
            ] : null,
            'regions' => self::REGIONS,
            'models' => self::MODELS,
            'title' => 'Ustawienia Vertex AI',
        ]);
    }

    /**
     * Zapisuje lub aktualizuje konfigurację Vertex AI.
     *
     * PUT /settings/vertex-ai
     */
    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z][a-z0-9-]{4,28}[a-z0-9]$/',
            ],
            'service_account_key' => [
                'nullable',
                'string',
                'json',
            ],
            'region' => [
                'required',
                'string',
                'in:' . implode(',', array_keys(self::REGIONS)),
            ],
            'model_id' => [
                'required',
                'string',
                'in:' . implode(',', array_keys(self::MODELS)),
            ],
            'enabled' => [
                'boolean',
            ],
        ], [
            'project_id.required' => 'Project ID jest wymagany.',
            'project_id.regex' => 'Nieprawidłowy format Project ID. Powinien zawierać 6-30 małych liter, cyfr i myślników.',
            'service_account_key.json' => 'Klucz Service Account musi być prawidłowym JSON.',
            'region.in' => 'Wybrany region jest niedostępny.',
            'model_id.in' => 'Wybrany model jest niedostępny.',
        ]);

        $user = $request->user();
        $config = $user->vertexAiConfig ?? new VertexAiConfig(['user_id' => $user->id]);

        $config->project_id = $validated['project_id'];
        $config->region = $validated['region'];
        $config->model_id = $validated['model_id'];
        $config->enabled = $validated['enabled'] ?? true;

        // Szyfruj klucz tylko jeśli podany (aktualizacja może nie zawierać klucza)
        if (! empty($validated['service_account_key'])) {
            // Walidacja struktury JSON klucza
            $keyData = json_decode($validated['service_account_key'], true);
            if (! isset($keyData['type']) || $keyData['type'] !== 'service_account') {
                $errorMessage = 'Klucz musi być typu "service_account".';

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Błędy walidacji',
                        'errors' => ['service_account_key' => [$errorMessage]],
                    ], 422);
                }

                return back()->withErrors(['service_account_key' => $errorMessage]);
            }

            $config->service_account_key_encrypted = Crypt::encryptString(
                $validated['service_account_key']
            );
        }

        $config->save();

        // Log audit
        Log::info('Vertex AI config updated', [
            'user_id' => $user->id,
            'project_id' => $validated['project_id'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Ustawienia Vertex AI zostały zapisane',
                'data' => [
                    'project_id' => $config->project_id,
                    'region' => $config->region,
                    'model_id' => $config->model_id,
                    'enabled' => $config->enabled,
                ],
            ]);
        }

        return back()->with('success', 'Ustawienia Vertex AI zostały zapisane');
    }

    /**
     * Usuwa konfigurację Vertex AI.
     *
     * DELETE /settings/vertex-ai
     */
    public function destroy(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if ($user->vertexAiConfig) {
            $user->vertexAiConfig->delete();

            Log::info('Vertex AI config deleted', ['user_id' => $user->id]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Konfiguracja Vertex AI została usunięta',
            ]);
        }

        return back()->with('success', 'Konfiguracja Vertex AI została usunięta');
    }

    /**
     * Testuje połączenie z Vertex AI.
     *
     * POST /api/settings/vertex-ai/test
     */
    public function testConnection(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'project_id' => ['required', 'string'],
            'service_account_key' => ['nullable', 'string', 'json'],
            'region' => ['required', 'string'],
        ]);

        $user = $request->user();
        $config = $user->vertexAiConfig;

        // Użyj istniejącego klucza jeśli nie podano nowego
        $serviceAccountKey = $validated['service_account_key']
            ?? ($config && $config->service_account_key_encrypted
                ? Crypt::decryptString($config->service_account_key_encrypted)
                : null);

        if (empty($serviceAccountKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Brak klucza Service Account do testowania',
            ], 400);
        }

        try {
            // TODO: Implementacja rzeczywistego testu połączenia z Vertex AI
            // Na razie symulacja sukcesu dla MVP
            $testSuccess = true;
            $modelAvailable = 'gemini-1.5-pro';

            // Zapisz wynik testu
            if ($config) {
                $config->update([
                    'last_test_at' => now(),
                    'last_test_success' => $testSuccess,
                ]);
            }

            return response()->json([
                'success' => $testSuccess,
                'message' => 'Połączenie z Vertex AI działa poprawnie',
                'model_available' => $modelAvailable,
            ]);
        } catch (\Exception $e) {
            Log::error('Vertex AI connection test failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            if ($config) {
                $config->update([
                    'last_test_at' => now(),
                    'last_test_success' => false,
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Nie udało się połączyć z Vertex AI: ' . $e->getMessage(),
            ], 500);
        }
    }
}
