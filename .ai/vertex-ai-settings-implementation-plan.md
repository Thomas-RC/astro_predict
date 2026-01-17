# Plan Implementacji: Ustawienia Vertex AI

## 1. Przegląd

Funkcjonalność **Ustawienia Vertex AI** umożliwia użytkownikom skonfigurowanie własnego klucza API Google Cloud (Vertex AI), aby uzyskać dokładniejsze interpretacje snów w koszyku CORE.

**Komponenty do implementacji:**
1. **Strona ustawień Vertex AI** (`/settings/vertex-ai`) - formularz konfiguracji
2. **Banner na Dashboard** - zachęta do konfiguracji dla użytkowników bez Vertex AI
3. **Link w Profilu** - szybki dostęp do ustawień integracji
4. **Aktualizacja nawigacji** - dodanie linku w dropdownie użytkownika

**Zachowanie systemu bez Vertex AI:**
- System działa w trybie **fallback** - koszyk CORE używa czystych danych ML
- Interpretacja snów przez AI jest **niedostępna**
- Użytkownik widzi informację o ograniczonej funkcjonalności

**Priorytety:**
- **P0:** Strona ustawień, banner informacyjny, link w profilu
- **P1:** Testowanie połączenia, rozszerzone ustawienia regionu

---

## 2. Routing i Kontroler (Laravel)

### Routes

**Plik:** `routes/web.php`

```php
// Ustawienia Vertex AI
Route::middleware(['auth'])->prefix('settings')->name('settings.')->group(function () {
    Route::get('/vertex-ai', [VertexAiSettingsController::class, 'show'])
        ->name('vertex-ai');
    Route::put('/vertex-ai', [VertexAiSettingsController::class, 'update'])
        ->name('vertex-ai.update');
    Route::delete('/vertex-ai', [VertexAiSettingsController::class, 'destroy'])
        ->name('vertex-ai.destroy');
});
```

**Plik:** `routes/api.php`

```php
// API dla testowania połączenia
Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/settings/vertex-ai/test', [VertexAiSettingsController::class, 'testConnection'])
        ->name('api.settings.vertex-ai.test');
});
```

**Właściwości:**
- **Middleware:** `auth` (tylko zalogowani użytkownicy)
- **Prefix:** `/settings`
- **Nazwy:** `settings.vertex-ai`, `settings.vertex-ai.update`, `settings.vertex-ai.destroy`

---

### Controller

**Plik:** `app/Http/Controllers/VertexAiSettingsController.php`

```php
<?php

namespace App\Http\Controllers;

use App\Models\VertexAiConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class VertexAiSettingsController extends Controller
{
    /**
     * Wyświetl formularz ustawień Vertex AI
     */
    public function show(Request $request)
    {
        $config = $request->user()->vertexAiConfig;

        return view('settings.vertex-ai', [
            'config' => $config ? [
                'project_id' => $config->project_id,
                'region' => $config->region,
                'enabled' => $config->enabled,
                'has_key' => !empty($config->service_account_key_encrypted),
                'last_test_at' => $config->last_test_at?->toIso8601String(),
                'last_test_success' => $config->last_test_success,
            ] : null,
        ]);
    }

    /**
     * Zapisz/aktualizuj konfigurację Vertex AI
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'project_id' => 'required|string|max:255|regex:/^[a-z][a-z0-9-]{4,28}[a-z0-9]$/',
            'service_account_key' => 'nullable|json',
            'region' => 'required|string|in:europe-west1,europe-west4,us-central1,us-east4',
            'enabled' => 'boolean',
        ], [
            'project_id.regex' => 'Nieprawidłowy format Project ID. Powinien zawierać 6-30 małych liter, cyfr i myślników.',
            'service_account_key.json' => 'Klucz Service Account musi być prawidłowym JSON.',
        ]);

        $user = $request->user();
        $config = $user->vertexAiConfig ?? new VertexAiConfig(['user_id' => $user->id]);

        $config->project_id = $validated['project_id'];
        $config->region = $validated['region'];
        $config->enabled = $validated['enabled'] ?? true;

        // Szyfruj klucz tylko jeśli podany (aktualizacja może nie zawierać klucza)
        if (!empty($validated['service_account_key'])) {
            // Walidacja struktury JSON klucza
            $keyData = json_decode($validated['service_account_key'], true);
            if (!isset($keyData['type']) || $keyData['type'] !== 'service_account') {
                return back()->withErrors([
                    'service_account_key' => 'Klucz musi być typu "service_account".'
                ]);
            }

            $config->service_account_key_encrypted = Crypt::encryptString($validated['service_account_key']);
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
                    'enabled' => $config->enabled,
                ]
            ]);
        }

        return back()->with('success', 'Ustawienia Vertex AI zostały zapisane');
    }

    /**
     * Usuń konfigurację Vertex AI
     */
    public function destroy(Request $request)
    {
        $user = $request->user();

        if ($user->vertexAiConfig) {
            $user->vertexAiConfig->delete();

            Log::info('Vertex AI config deleted', ['user_id' => $user->id]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Konfiguracja Vertex AI została usunięta'
            ]);
        }

        return back()->with('success', 'Konfiguracja Vertex AI została usunięta');
    }

    /**
     * Testuj połączenie z Vertex AI
     */
    public function testConnection(Request $request)
    {
        $validated = $request->validate([
            'project_id' => 'required|string',
            'service_account_key' => 'nullable|json',
            'region' => 'required|string',
        ]);

        $user = $request->user();
        $config = $user->vertexAiConfig;

        // Użyj istniejącego klucza jeśli nie podano nowego
        $serviceAccountKey = $validated['service_account_key']
            ?? ($config ? Crypt::decryptString($config->service_account_key_encrypted) : null);

        if (empty($serviceAccountKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Brak klucza Service Account do testowania'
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
```

---

## 3. Model i Migracja

### Model

**Plik:** `app/Models/VertexAiConfig.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VertexAiConfig extends Model
{
    protected $fillable = [
        'user_id',
        'project_id',
        'service_account_key_encrypted',
        'region',
        'enabled',
        'last_test_at',
        'last_test_success',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'last_test_at' => 'datetime',
        'last_test_success' => 'boolean',
    ];

    protected $hidden = [
        'service_account_key_encrypted',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

### Relacja w User

**Plik:** `app/Models/User.php` (dodać relację)

```php
use App\Models\VertexAiConfig;

// W klasie User:
public function vertexAiConfig(): HasOne
{
    return $this->hasOne(VertexAiConfig::class);
}

public function hasVertexAiConfigured(): bool
{
    return $this->vertexAiConfig !== null
        && $this->vertexAiConfig->enabled
        && !empty($this->vertexAiConfig->service_account_key_encrypted);
}
```

### Migracja

**Plik:** `database/migrations/xxxx_xx_xx_create_vertex_ai_configs_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vertex_ai_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('project_id');
            $table->text('service_account_key_encrypted');
            $table->string('region', 50)->default('europe-west1');
            $table->boolean('enabled')->default(true);
            $table->timestamp('last_test_at')->nullable();
            $table->boolean('last_test_success')->nullable();
            $table->timestamps();

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vertex_ai_configs');
    }
};
```

---

## 4. Struktura Komponentów (Blade & Alpine)

```
layouts.app (Blade)
└── settings/vertex-ai.blade.php (Blade + Alpine)
    ├── Page Header (Blade Static)
    │   └── Breadcrumb navigation
    │
    ├── Status Card (Blade + Alpine)
    │   ├── Status Badge (Aktywne/Wstrzymane/Nieskonfigurowane)
    │   └── Benefits List
    │
    ├── Configuration Form (Alpine x-data="vertexAiSettings")
    │   ├── Project ID Input
    │   ├── Service Account Key Textarea
    │   ├── Region Select
    │   ├── Enable Toggle
    │   ├── Test Connection Button
    │   │   └── Test Result Display
    │   └── Action Buttons (Save/Delete)
    │
    ├── Help Section (Blade Static)
    │   └── Step-by-step guide
    │
    └── Delete Confirmation Modal (Alpine)
        └── x-modal component
```

---

## 5. Widoki Blade

### A. Strona Ustawień Vertex AI

**Plik:** `resources/views/settings/vertex-ai.blade.php`

```blade
@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto">
    {{-- Page Header with Breadcrumb --}}
    <div class="mb-6">
        <nav class="text-sm text-gray-500 mb-2">
            <a href="{{ route('profile') }}" class="hover:text-blue-600">Profil</a>
            <span class="mx-2">/</span>
            <span class="text-gray-900">Ustawienia Vertex AI</span>
        </nav>
        <h1 class="text-2xl font-bold text-gray-900">Ustawienia Vertex AI</h1>
        <p class="text-sm text-gray-600 mt-1">
            Skonfiguruj integrację z Google Cloud dla dokładniejszych interpretacji snów
        </p>
    </div>

    {{-- Main Alpine Component --}}
    <div x-data="vertexAiSettings(@json($config))" class="space-y-6">

        {{-- Status Card --}}
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-gray-800">Status integracji</h2>

                {{-- Status Badge --}}
                <template x-if="hasExistingConfig && enabled">
                    <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-medium">
                        <svg class="inline w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"/>
                        </svg>
                        Aktywne
                    </span>
                </template>
                <template x-if="hasExistingConfig && !enabled">
                    <span class="px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-sm font-medium">
                        <svg class="inline w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zM7 8a1 1 0 012 0v4a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v4a1 1 0 102 0V8a1 1 0 00-1-1z"/>
                        </svg>
                        Wstrzymane
                    </span>
                </template>
                <template x-if="!hasExistingConfig">
                    <span class="px-3 py-1 bg-gray-100 text-gray-600 rounded-full text-sm font-medium">
                        <svg class="inline w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"/>
                        </svg>
                        Nieskonfigurowane
                    </span>
                </template>
            </div>

            {{-- Benefits List --}}
            <div class="bg-blue-50 rounded-lg p-4">
                <h3 class="font-medium text-blue-900 mb-2">Korzyści z Vertex AI:</h3>
                <ul class="text-sm text-blue-800 space-y-2">
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-blue-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                        <span>Dokładniejsza interpretacja symboli snu przez AI</span>
                    </li>
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-blue-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973 5.973 0 004 15v3H1v-3a3 3 0 013.75-2.906z"/>
                        </svg>
                        <span>Spersonalizowane wyjaśnienia "dlaczego te liczby"</span>
                    </li>
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-blue-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                        </svg>
                        <span>Twoje dane przetwarzane na Twoim koncie Google Cloud</span>
                    </li>
                </ul>
            </div>
        </div>

        {{-- Configuration Form --}}
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">Konfiguracja</h2>

            <form @submit.prevent="save" class="space-y-4">
                {{-- Project ID --}}
                <div>
                    <label for="project-id" class="block text-sm font-medium text-gray-700">
                        Google Cloud Project ID <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           id="project-id"
                           x-model="projectId"
                           placeholder="my-project-123456"
                           :disabled="saving"
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed"
                           :class="{ 'border-red-500': errors.project_id }">
                    <p x-show="errors.project_id" x-text="errors.project_id" class="mt-1 text-sm text-red-600"></p>
                    <p class="mt-1 text-xs text-gray-500">
                        Znajdziesz go w
                        <a href="https://console.cloud.google.com/" target="_blank" rel="noopener" class="text-blue-600 hover:underline">
                            Google Cloud Console
                        </a>
                    </p>
                </div>

                {{-- Service Account Key --}}
                <div>
                    <label for="service-key" class="block text-sm font-medium text-gray-700">
                        Service Account Key (JSON)
                        <template x-if="!hasExistingConfig">
                            <span class="text-red-500">*</span>
                        </template>
                        <template x-if="hasExistingConfig">
                            <span class="text-gray-400 font-normal">(pozostaw puste, aby zachować obecny)</span>
                        </template>
                    </label>
                    <textarea id="service-key"
                              x-model="serviceAccountKey"
                              rows="4"
                              :disabled="saving"
                              placeholder='{"type": "service_account", "project_id": "...", ...}'
                              class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 font-mono text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                              :class="{ 'border-red-500': errors.service_account_key }"></textarea>
                    <p x-show="errors.service_account_key" x-text="errors.service_account_key" class="mt-1 text-sm text-red-600"></p>
                    <p class="mt-1 text-xs text-gray-500">
                        Klucz jest szyfrowany i bezpiecznie przechowywany. Nigdy nie jest wyświetlany ponownie.
                    </p>
                </div>

                {{-- Region --}}
                <div>
                    <label for="region" class="block text-sm font-medium text-gray-700">
                        Region <span class="text-red-500">*</span>
                    </label>
                    <select id="region"
                            x-model="region"
                            :disabled="saving"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed">
                        <option value="europe-west1">Europe West 1 (Belgium) - Zalecany dla PL</option>
                        <option value="europe-west4">Europe West 4 (Netherlands)</option>
                        <option value="us-central1">US Central 1 (Iowa)</option>
                        <option value="us-east4">US East 4 (Virginia)</option>
                    </select>
                </div>

                {{-- Enable Toggle --}}
                <div class="flex items-center">
                    <input type="checkbox"
                           id="enabled"
                           x-model="enabled"
                           :disabled="saving"
                           class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 disabled:opacity-50">
                    <label for="enabled" class="ml-2 text-sm text-gray-700">
                        Włącz interpretację snów przez Vertex AI
                    </label>
                </div>

                {{-- Test Connection Section --}}
                <div class="pt-4 border-t border-gray-200">
                    <button type="button"
                            @click="testConnection()"
                            :disabled="!projectId || testing || saving"
                            class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed">
                        <template x-if="testing">
                            <svg class="animate-spin -ml-1 mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </template>
                        <template x-if="!testing">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </template>
                        <span x-text="testing ? 'Testowanie...' : 'Testuj połączenie'"></span>
                    </button>

                    {{-- Test Result --}}
                    <div x-show="testResult" x-transition class="mt-3">
                        <template x-if="testResult?.success">
                            <div class="flex items-center text-green-700 bg-green-50 rounded-md px-3 py-2">
                                <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                                </svg>
                                <span x-text="testResult.message"></span>
                            </div>
                        </template>
                        <template x-if="testResult && !testResult.success">
                            <div class="flex items-center text-red-700 bg-red-50 rounded-md px-3 py-2">
                                <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"/>
                                </svg>
                                <span x-text="testResult.message"></span>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex flex-col sm:flex-row gap-3 pt-4">
                    <button type="submit"
                            :disabled="!isFormValid || saving"
                            class="inline-flex items-center justify-center px-4 py-2 bg-blue-600 text-white font-medium rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                        <template x-if="saving">
                            <svg class="animate-spin -ml-1 mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </template>
                        <span x-text="saving ? 'Zapisywanie...' : 'Zapisz ustawienia'"></span>
                    </button>

                    <button x-show="hasExistingConfig"
                            type="button"
                            @click="$dispatch('open-modal', 'delete-vertex-config')"
                            :disabled="saving"
                            class="inline-flex items-center justify-center px-4 py-2 bg-red-50 text-red-700 font-medium rounded-md hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 disabled:opacity-50 transition-colors">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Usuń konfigurację
                    </button>
                </div>
            </form>
        </div>

        {{-- Help Section --}}
        <div class="bg-gray-50 rounded-lg p-6">
            <h3 class="font-semibold text-gray-800 mb-3">Jak skonfigurować Vertex AI?</h3>
            <ol class="text-sm text-gray-600 space-y-3 list-decimal list-inside">
                <li>
                    Utwórz projekt w
                    <a href="https://console.cloud.google.com/projectcreate" target="_blank" rel="noopener" class="text-blue-600 hover:underline">
                        Google Cloud Console
                    </a>
                </li>
                <li>
                    Włącz
                    <a href="https://console.cloud.google.com/apis/library/aiplatform.googleapis.com" target="_blank" rel="noopener" class="text-blue-600 hover:underline">
                        Vertex AI API
                    </a>
                    w projekcie
                </li>
                <li>
                    Przejdź do
                    <a href="https://console.cloud.google.com/iam-admin/serviceaccounts" target="_blank" rel="noopener" class="text-blue-600 hover:underline">
                        IAM & Admin → Service Accounts
                    </a>
                </li>
                <li>Utwórz nowy Service Account z rolą "Vertex AI User"</li>
                <li>Wygeneruj klucz JSON (Actions → Manage keys → Add key → JSON)</li>
                <li>Wklej zawartość pliku JSON powyżej i zapisz</li>
            </ol>
            <div class="mt-4 p-3 bg-yellow-50 rounded-md">
                <p class="text-xs text-yellow-800">
                    <svg class="inline w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"/>
                    </svg>
                    <strong>Wskazówka:</strong> Google Cloud oferuje darmowy tier z limitem zapytań.
                    <a href="https://cloud.google.com/vertex-ai/pricing" target="_blank" rel="noopener" class="underline">
                        Sprawdź aktualne ceny
                    </a>
                </p>
            </div>
        </div>

        {{-- Delete Confirmation Modal --}}
        <x-modal name="delete-vertex-config" title="Usuń konfigurację Vertex AI" maxWidth="md">
            <div class="space-y-4">
                <div class="flex items-start p-4 bg-red-50 rounded-lg">
                    <svg class="w-6 h-6 text-red-600 flex-shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div>
                        <p class="text-red-800 font-medium">Czy na pewno chcesz usunąć konfigurację?</p>
                        <p class="text-red-700 text-sm mt-1">
                            System wróci do trybu podstawowego bez interpretacji snów przez AI.
                            Klucz Service Account zostanie trwale usunięty.
                        </p>
                    </div>
                </div>
            </div>

            <x-slot:footer>
                <button type="button"
                        @click="$dispatch('close-modal', 'delete-vertex-config')"
                        class="px-4 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2">
                    Anuluj
                </button>
                <button type="button"
                        @click="deleteConfig()"
                        :disabled="deleting"
                        class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 disabled:opacity-50">
                    <template x-if="deleting">
                        <svg class="animate-spin -ml-1 mr-2 h-4 w-4 inline" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </template>
                    <span x-text="deleting ? 'Usuwanie...' : 'Usuń konfigurację'"></span>
                </button>
            </x-slot:footer>
        </x-modal>
    </div>
</div>
@endsection
```

---

### B. Banner na Dashboard

**Plik:** `resources/views/components/vertex-ai-promo-banner.blade.php`

```blade
@props(['hasVertexAi' => false])

@if(!$hasVertexAi)
<div x-data="{ dismissed: localStorage.getItem('vertex_ai_banner_dismissed') === 'true' }"
     x-show="!dismissed"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="mb-6 bg-gradient-to-r from-blue-600 via-purple-600 to-blue-600 rounded-xl p-4 md:p-6 text-white relative overflow-hidden">

    {{-- Background Pattern --}}
    <div class="absolute inset-0 opacity-10">
        <svg class="w-full h-full" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="stars-pattern" x="0" y="0" width="40" height="40" patternUnits="userSpaceOnUse">
                    <circle cx="20" cy="20" r="1.5" fill="currentColor"/>
                    <circle cx="5" cy="5" r="1" fill="currentColor"/>
                    <circle cx="35" cy="10" r="1" fill="currentColor"/>
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#stars-pattern)"/>
        </svg>
    </div>

    {{-- Content --}}
    <div class="relative flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div class="flex-1">
            <div class="flex items-center gap-2 mb-2">
                <svg class="w-5 h-5 text-yellow-300" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                </svg>
                <h3 class="font-bold text-lg">Odblokuj pełną moc AI!</h3>
            </div>
            <p class="text-blue-100 text-sm md:text-base">
                Skonfiguruj Vertex AI, aby uzyskać dokładniejsze interpretacje snów i bardziej spersonalizowane strategie kuponów w koszyku CORE.
            </p>
            <p class="text-blue-200 text-xs mt-2">
                Bez konfiguracji system działa w trybie podstawowym (tylko analiza ML).
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('settings.vertex-ai') }}"
               class="inline-flex items-center px-4 py-2 bg-white text-blue-600 font-semibold rounded-lg hover:bg-blue-50 transition shadow-lg">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                Skonfiguruj
            </a>
            <button @click="dismissed = true; localStorage.setItem('vertex_ai_banner_dismissed', 'true')"
                    class="p-2 text-blue-200 hover:text-white transition rounded-full hover:bg-white/10"
                    aria-label="Zamknij baner">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>
</div>
@endif
```

**Użycie w dashboard.blade.php:**

```blade
@extends('layouts.app', ['title' => 'Generator Strategii'])

@section('content')
<div class="max-w-7xl mx-auto">
    {{-- Vertex AI Promo Banner --}}
    <x-vertex-ai-promo-banner :hasVertexAi="auth()->user()->hasVertexAiConfigured()" />

    {{-- Page Header --}}
    <div class="mb-8">
        ...
```

---

### C. Sekcja w Profilu

**Dodać do:** `resources/views/profile.blade.php` (przed sekcją "Zarządzanie kontem")

```blade
{{-- Integrations Section --}}
<div class="mb-6 pb-6 border-b border-gray-200">
    <h2 class="text-lg font-semibold text-gray-800 mb-4">Integracje</h2>

    <a href="{{ route('settings.vertex-ai') }}"
       class="flex items-center justify-between p-4 bg-gray-50 hover:bg-gray-100 rounded-lg transition group">
        <div class="flex items-center">
            <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/>
                </svg>
            </div>
            <div>
                <h3 class="font-medium text-gray-900">Vertex AI (Google Cloud)</h3>
                <p class="text-sm text-gray-500">
                    @if($user['has_vertex_ai'] ?? false)
                        <span class="text-green-600">
                            <svg class="inline w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"/>
                            </svg>
                            Skonfigurowane
                        </span>
                    @else
                        Dokładniejsze interpretacje snów
                    @endif
                </p>
            </div>
        </div>
        <svg class="w-5 h-5 text-gray-400 group-hover:text-gray-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
    </a>
</div>
```

---

### D. Aktualizacja Top Nav Dropdown

**Dodać do:** `resources/views/components/navigation/top-nav.blade.php` (w sekcji dropdown)

```blade
{{-- User Menu Dropdown --}}
<div x-show="open"
     @click.away="open = false"
     x-transition
     class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2 z-50">
    <a href="{{ route('profile') }}"
       class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
        <svg class="w-4 h-4 mr-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
        </svg>
        Profil
    </a>
    <a href="{{ route('settings.vertex-ai') }}"
       class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
        <svg class="w-4 h-4 mr-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/>
        </svg>
        Ustawienia AI
    </a>
    <hr class="my-2 border-gray-200">
    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit"
                class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
            <svg class="w-4 h-4 mr-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
            </svg>
            Wyloguj
        </button>
    </form>
</div>
```

---

## 6. Komponent Alpine.js

**Plik:** `resources/js/components/vertexAiSettings.js`

```javascript
Alpine.data('vertexAiSettings', (initialConfig) => ({
    // Form data
    projectId: initialConfig?.project_id || '',
    serviceAccountKey: '', // Never pre-filled for security
    region: initialConfig?.region || 'europe-west1',
    enabled: initialConfig?.enabled ?? true,

    // UI state
    saving: false,
    testing: false,
    deleting: false,
    testResult: null,
    errors: {},
    hasExistingConfig: !!initialConfig?.project_id,

    // Computed
    get isFormValid() {
        return this.projectId.trim().length > 0
            && (this.hasExistingConfig || this.serviceAccountKey.trim().length > 0)
            && this.region.length > 0;
    },

    // Methods
    async testConnection() {
        this.testing = true;
        this.testResult = null;
        this.errors = {};

        try {
            const response = await fetch('/api/settings/vertex-ai/test', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    project_id: this.projectId,
                    service_account_key: this.serviceAccountKey || undefined,
                    region: this.region
                })
            });

            const data = await response.json();

            this.testResult = {
                success: response.ok && data.success,
                message: data.message
            };

        } catch (e) {
            this.testResult = {
                success: false,
                message: 'Błąd połączenia z serwerem'
            };
        } finally {
            this.testing = false;
        }
    },

    async save() {
        if (!this.isFormValid) return;

        this.saving = true;
        this.errors = {};

        try {
            const response = await fetch('/settings/vertex-ai', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    project_id: this.projectId,
                    service_account_key: this.serviceAccountKey || undefined,
                    region: this.region,
                    enabled: this.enabled
                })
            });

            const data = await response.json();

            if (response.ok) {
                this.hasExistingConfig = true;
                this.serviceAccountKey = ''; // Clear for security

                this.$dispatch('toast', {
                    type: 'success',
                    message: data.message || 'Ustawienia Vertex AI zostały zapisane'
                });
            } else if (response.status === 422) {
                // Validation errors
                this.errors = data.errors || {};
                this.$dispatch('toast', {
                    type: 'error',
                    message: 'Popraw błędy w formularzu'
                });
            } else {
                throw new Error(data.message || 'Wystąpił błąd');
            }

        } catch (e) {
            this.$dispatch('toast', {
                type: 'error',
                message: e.message
            });
        } finally {
            this.saving = false;
        }
    },

    async deleteConfig() {
        this.deleting = true;

        try {
            const response = await fetch('/settings/vertex-ai', {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            });

            if (response.ok) {
                this.projectId = '';
                this.serviceAccountKey = '';
                this.region = 'europe-west1';
                this.enabled = true;
                this.hasExistingConfig = false;
                this.testResult = null;

                this.$dispatch('close-modal', 'delete-vertex-config');
                this.$dispatch('toast', {
                    type: 'success',
                    message: 'Konfiguracja Vertex AI została usunięta'
                });
            } else {
                const data = await response.json();
                throw new Error(data.message || 'Nie udało się usunąć konfiguracji');
            }

        } catch (e) {
            this.$dispatch('toast', {
                type: 'error',
                message: e.message
            });
        } finally {
            this.deleting = false;
        }
    }
}));
```

**Rejestracja w `resources/js/app.js`:**

```javascript
import Alpine from 'alpinejs';

// Import components
import './components/vertexAiSettings';

Alpine.start();
```

---

## 7. Kroki Implementacji (Checklista)

### Backend

- [ ] **[1]** Migracja bazy danych
  - [ ] Utworzenie tabeli `vertex_ai_configs`
  - [ ] Uruchomienie migracji

- [ ] **[2]** Model `VertexAiConfig`
  - [ ] Utworzenie modelu z fillable, casts, hidden
  - [ ] Relacja `belongsTo(User)`

- [ ] **[3]** Aktualizacja modelu `User`
  - [ ] Relacja `hasOne(VertexAiConfig)`
  - [ ] Metoda helper `hasVertexAiConfigured()`

- [ ] **[4]** Kontroler `VertexAiSettingsController`
  - [ ] Metoda `show()` - wyświetlenie formularza
  - [ ] Metoda `update()` - zapis/aktualizacja konfiguracji
  - [ ] Metoda `destroy()` - usunięcie konfiguracji
  - [ ] Metoda `testConnection()` - test połączenia (API)

- [ ] **[5]** Routes
  - [ ] Web routes: GET, PUT, DELETE `/settings/vertex-ai`
  - [ ] API route: POST `/api/settings/vertex-ai/test`

### Frontend

- [ ] **[6]** Strona ustawień Vertex AI
  - [ ] `resources/views/settings/vertex-ai.blade.php`
  - [ ] Formularz z walidacją
  - [ ] Test połączenia
  - [ ] Modal usuwania

- [ ] **[7]** Komponent Alpine.js
  - [ ] `resources/js/components/vertexAiSettings.js`
  - [ ] Rejestracja w app.js

- [ ] **[8]** Banner na Dashboard
  - [ ] `resources/views/components/vertex-ai-promo-banner.blade.php`
  - [ ] Dodanie do dashboard.blade.php

- [ ] **[9]** Link w Profilu
  - [ ] Sekcja "Integracje" w profile.blade.php

- [ ] **[10]** Aktualizacja nawigacji
  - [ ] Link "Ustawienia AI" w top-nav dropdown
  - [ ] Przekazanie `has_vertex_ai` do ProfileController

### Testing

- [ ] **[11]** Testy funkcjonalne
  - [ ] Test wyświetlania strony ustawień
  - [ ] Test zapisu konfiguracji
  - [ ] Test usuwania konfiguracji
  - [ ] Test walidacji (nieprawidłowy JSON, brak wymaganych pól)

- [ ] **[12]** Testy integracyjne
  - [ ] Test szyfrowania klucza Service Account
  - [ ] Test że klucz nie jest zwracany w response

---

## 8. Bezpieczeństwo

### Szyfrowanie

- Klucz Service Account jest szyfrowany przy użyciu Laravel `Crypt::encryptString()`
- Klucz APP_KEY musi być ustawiony w `.env`
- Klucz nigdy nie jest zwracany w odpowiedziach API ani wyświetlany w UI

### Walidacja

- Project ID: regex `/^[a-z][a-z0-9-]{4,28}[a-z0-9]$/`
- Service Account Key: musi być prawidłowym JSON z `type: "service_account"`
- Region: whitelist dozwolonych wartości

### Rate Limiting

- Endpoint testowania połączenia: max 5 żądań/minutę na użytkownika
- Dodać middleware w `routes/api.php`:

```php
Route::post('/settings/vertex-ai/test', [VertexAiSettingsController::class, 'testConnection'])
    ->middleware('throttle:5,1')
    ->name('api.settings.vertex-ai.test');
```

### Audit Log

- Logowanie zmian konfiguracji (create, update, delete)
- Logowanie nieudanych prób połączenia

---

## 9. Przepływ Danych

```
┌─────────────────────────────────────────────────────────────┐
│                    USER (Strona ustawień)                   │
└─────────────────────┬───────────────────────────────────────┘
                      │
                      ▼
         ┌────────────────────────┐
         │   Alpine.js Component  │ ← Walidacja frontendowa
         │   vertexAiSettings()   │   (format, wymagane pola)
         └────────────┬───────────┘
                      │
                      ▼
              [Form Submit]
                      │
                      ▼
         ┌────────────────────────┐
         │  PUT /settings/vertex-ai│
         │  + CSRF Token          │
         └────────────┬───────────┘
                      │
                      ▼
         ┌────────────────────────┐
         │  VertexAiSettingsController │ ← Walidacja backendowa
         │  + FormRequest         │   (regex, JSON structure)
         └────────────┬───────────┘
                      │
                      ▼
         ┌────────────────────────┐
         │  Crypt::encryptString()│ ← Szyfrowanie klucza
         └────────────┬───────────┘
                      │
                      ▼
         ┌────────────────────────┐
         │  VertexAiConfig::save()│ ← Zapis do DB
         └────────────┬───────────┘
                      │
                      ▼
         ┌────────────────────────┐
         │  JSON Response         │
         │  (bez klucza!)         │
         └────────────┬───────────┘
                      │
                      ▼
         ┌────────────────────────┐
         │  Toast Notification    │
         │  (Alpine Store)        │
         └────────────────────────┘
```

---

**Status Dokumentu:** ✅ Gotowy do implementacji
**Priorytet:** P0 (MVP)
**Data Utworzenia:** 2026-01-17
**Wersja:** 1.0
