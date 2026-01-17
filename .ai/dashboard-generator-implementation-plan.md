# Plan Implementacji Widoku: Dashboard / Generator

## 1. Przegląd

Dashboard to główny widok aplikacji zawierający formularz generacji strategii kuponów. Użytkownik podaje opis snu, budżet, datę i slot czasowy losowania, a system generuje trzy koszyki kuponów (CORE, SHADOW, ASTRO) wykorzystując ML, AI i numerologię. Widok jest najbardziej złożonym elementem aplikacji, łączącym SSR (Blade) z intensywną interaktywnością (Alpine.js).

**Typ widoku:** Hybrydowy (Blade SSR + Multiple Alpine Islands)

**Rola w systemie:** Core feature - główny punkt generacji wartości dla użytkownika

**User Stories:** US-003 (Generowanie strategii kuponów), US-004 (Przeglądanie wyników)

---

## 2. Routing i Kontroler (Laravel)

### Routes
```php
// routes/web.php
Route::middleware(['auth:sanctum', 'verified.birthdate'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');
});
```

### Middleware: `verified.birthdate`
```php
// app/app/Http/Middleware/EnsureBirthDateSet.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureBirthDateSet
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && $request->user()->birth_date === null) {
            return redirect()->route('onboarding');
        }

        return $next($request);
    }
}
```

### Controller
```php
// app/app/Http/Controllers/DashboardController.php
namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        return view('dashboard', [
            'user' => $request->user(),
            'minBudget' => 7.50, // 3 kupony × 2.50 PLN
            'couponPrice' => 2.50,
            'today' => now()->toDateString(),
            'maxDate' => now()->addDays(7)->toDateString(),
        ]);
    }
}
```

### API Endpoint (Submission)
**Endpoint:** `POST /api/sessions`

**Controller:** `App\Http\Controllers\Api\PredictionSessionController@store`

**FormRequest:** `App\Http\Requests\Api\StorePredictionRequest`

---

## 3. Struktura Komponentów (Blade & Alpine)

```
└── layouts.app (Blade Layout)
    └── dashboard.blade.php (Main View)
        ├── Page Header (Static Blade)
        │   ├── Title "Generator Strategii"
        │   └── Breadcrumb (opcjonalnie)
        ├── Form Section (Alpine Island #1)
        │   └── x-data="sessionGenerator" (Main component)
        │       ├── Textarea: Dream Description (x-model, character counter)
        │       ├── Input: Budget (x-model, validation)
        │       ├── Date Picker: Target Draw Date (x-model)
        │       ├── Radio Group: Time Slot (x-model)
        │       └── Submit Button (x-bind:disabled, loading state)
        ├── Loading State (x-show="loading")
        │   ├── <x-loading-skeleton type="basket" /> × 3
        │   └── Rotating Messages (x-text)
        ├── Results Section (x-show="result !== null")
        │   ├── Desktop: Horizontal Tabs (Alpine Island #2)
        │   │   └── x-data="{ activeTab: 'core' }"
        │   │       ├── Tab Navigation (CORE • SHADOW • ASTRO)
        │   │       └── Tab Panels (x-show per tab)
        │   │           └── <x-basket-card /> (Blade component)
        │   └── Mobile: Stacked Cards + Navigation Dots (Alpine Island #3)
        │       └── x-data="basketScroller"
        │           ├── Sticky Navigation Dots (Intersection Observer)
        │           └── Vertical Stack of <x-basket-card />
        └── Empty State (x-show="!loading && result === null")
            └── Illustration + Helper Text
```

---

## 4. Szczegóły Implementacji Komponentów

### A. Widoki i Komponenty Blade

#### 1. Main View: `dashboard.blade.php`
- **Ścieżka:** `resources/views/dashboard.blade.php`
- **Props/Zmienne:**
  - `$user` (User model)
  - `$minBudget` (float) - minimalny budżet
  - `$couponPrice` (float) - cena kuponu
  - `$today` (string) - dzisiejsza data
  - `$maxDate` (string) - maksymalna data (dziś + 7 dni)
- **Rola:** Główny widok generatora strategii

**Implementacja (skrócona):**
```blade
@extends('layouts.app', ['title' => 'Generator Strategii'])

@section('content')
<div class="max-w-7xl mx-auto">
    {{-- Page Header --}}
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Generator Strategii</h1>
        <p class="text-gray-600 mt-2">
            Stwórz spersonalizowaną strategię kuponów Multi Multi
        </p>
    </div>

    {{-- Form Section (Alpine Island) --}}
    <div x-data="sessionGenerator(@json([
            'minBudget' => $minBudget,
            'couponPrice' => $couponPrice,
            'today' => $today,
            'maxDate' => $maxDate
        ]))">

        {{-- Form Card --}}
        <div x-show="result === null" class="bg-white rounded-xl shadow-md p-6 md:p-8 mb-8">
            <form @submit.prevent="generateSession">
                {{-- Dream Text --}}
                <div class="mb-6">
                    <label for="dream-text" class="block text-sm font-medium text-gray-700 mb-2">
                        Opisz swój sen (opcjonalnie)
                    </label>
                    <textarea
                        id="dream-text"
                        x-model="dreamText"
                        rows="4"
                        maxlength="500"
                        placeholder="Przykład: Śniłem, że latałem nad górami..."
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        :class="{
                            'border-red-500': dreamTextError,
                            'border-green-500': dreamText.length >= 10 && !dreamTextError
                        }"></textarea>

                    {{-- Character Counter --}}
                    <div class="flex justify-between items-center mt-2">
                        <p x-show="dreamTextError"
                           x-text="dreamTextError"
                           class="text-sm text-red-600"></p>
                        <p x-show="!dreamTextError"
                           class="text-sm text-gray-500">
                            <span x-text="dreamText.length"></span> / 500 znaków
                            <span x-show="dreamText.length >= 10" class="text-green-600 ml-1">✓</span>
                        </p>
                    </div>
                </div>

                {{-- Budget --}}
                <div class="grid md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label for="budget" class="block text-sm font-medium text-gray-700 mb-2">
                            Budżet (PLN) <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="number"
                            id="budget"
                            x-model.number="budget"
                            :min="config.minBudget"
                            max="1000"
                            step="0.50"
                            required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                            :class="{ 'border-red-500': budgetError }">
                        <p x-show="budgetError"
                           x-text="budgetError"
                           class="text-sm text-red-600 mt-1"></p>
                        <p x-show="!budgetError && budget >= config.minBudget"
                           class="text-sm text-gray-600 mt-1">
                            <span x-text="estimatedCouponCount"></span> kuponów
                        </p>
                    </div>

                    {{-- Target Draw Date --}}
                    <div>
                        <label for="target-date" class="block text-sm font-medium text-gray-700 mb-2">
                            Data losowania <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="date"
                            id="target-date"
                            x-model="targetDate"
                            :min="config.today"
                            :max="config.maxDate"
                            required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                {{-- Time Slot --}}
                <div class="mb-6">
                    <fieldset>
                        <legend class="block text-sm font-medium text-gray-700 mb-2">
                            Slot czasowy <span class="text-red-500">*</span>
                        </legend>
                        <div class="grid grid-cols-2 gap-4">
                            <label class="flex items-center p-4 border-2 rounded-lg cursor-pointer transition"
                                   :class="timeSlot === 'afternoon' ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:border-gray-300'">
                                <input type="radio" name="time_slot" value="afternoon" x-model="timeSlot" class="mr-3">
                                <div>
                                    <div class="font-medium text-gray-900">Popołudnie</div>
                                    <div class="text-sm text-gray-600">14:00</div>
                                </div>
                            </label>
                            <label class="flex items-center p-4 border-2 rounded-lg cursor-pointer transition"
                                   :class="timeSlot === 'evening' ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:border-gray-300'">
                                <input type="radio" name="time_slot" value="evening" x-model="timeSlot" class="mr-3">
                                <div>
                                    <div class="font-medium text-gray-900">Wieczór</div>
                                    <div class="text-sm text-gray-600">22:00</div>
                                </div>
                            </label>
                        </div>
                    </fieldset>
                </div>

                {{-- Submit Button --}}
                <button
                    type="submit"
                    :disabled="!isFormValid || loading"
                    class="w-full px-6 py-4 bg-gradient-to-r from-blue-600 via-purple-600 to-amber-600 hover:from-blue-700 hover:via-purple-700 hover:to-amber-700 disabled:from-gray-300 disabled:via-gray-300 disabled:to-gray-300 disabled:cursor-not-allowed text-white font-bold text-lg rounded-lg shadow-lg hover:shadow-xl transition-all duration-200">
                    <span x-show="!loading">🎯 Generuj Strategię</span>
                    <span x-show="loading">Generuję...</span>
                </button>
            </form>
        </div>

        {{-- Loading State --}}
        <div x-show="loading" class="space-y-6" style="display: none;">
            {{-- Rotating Messages --}}
            <div class="bg-white rounded-xl shadow-md p-8 text-center">
                <svg class="animate-spin h-12 w-12 mx-auto text-blue-600 mb-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <p class="text-lg font-medium text-gray-700" x-text="currentLoadingMessage"></p>
            </div>

            {{-- Skeleton Screens --}}
            <x-loading-skeleton type="basket" />
            <x-loading-skeleton type="basket" />
            <x-loading-skeleton type="basket" />
        </div>

        {{-- Results Section (Desktop: Tabs, Mobile: Stacked) --}}
        <div x-show="result !== null" x-cloak id="results">
            {{-- Desktop: Horizontal Tabs --}}
            <div class="hidden md:block" x-data="{ activeTab: 'core' }">
                {{-- Tab Navigation --}}
                <div class="border-b border-gray-200 mb-6">
                    <nav class="flex space-x-8">
                        <button @click="activeTab = 'core'"
                                :class="activeTab === 'core' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="py-4 px-1 border-b-2 font-medium text-sm transition">
                            <span class="flex items-center space-x-2">
                                <span>🎯 CORE</span>
                                <span x-show="result" class="text-xs opacity-75">
                                    • <span x-text="result?.baskets?.core?.allocation_percent">20</span>%
                                    • <span x-text="result?.baskets?.core?.coupon_count">4</span> kupony
                                </span>
                            </span>
                        </button>

                        <button @click="activeTab = 'shadow'"
                                :class="activeTab === 'shadow' ? 'border-purple-600 text-purple-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="py-4 px-1 border-b-2 font-medium text-sm transition">
                            <span class="flex items-center space-x-2">
                                <span>🌙 SHADOW</span>
                                <span x-show="result" class="text-xs opacity-75">
                                    • <span x-text="result?.baskets?.shadow?.allocation_percent">30</span>%
                                    • <span x-text="result?.baskets?.shadow?.coupon_count">6</span> kuponów
                                </span>
                            </span>
                        </button>

                        <button @click="activeTab = 'astro'"
                                :class="activeTab === 'astro' ? 'border-amber-500 text-amber-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="py-4 px-1 border-b-2 font-medium text-sm transition">
                            <span class="flex items-center space-x-2">
                                <span>✨ ASTRO</span>
                                <span x-show="result" class="text-xs opacity-75">
                                    • <span x-text="result?.baskets?.astro?.allocation_percent">50</span>%
                                    • <span x-text="result?.baskets?.astro?.coupon_count">10</span> kuponów
                                </span>
                            </span>
                        </button>
                    </nav>
                </div>

                {{-- Tab Panels --}}
                <div class="space-y-6">
                    <template x-if="result && activeTab === 'core'">
                        <div>
                            <x-basket-card
                                strategy="core"
                                :allocation="result?.baskets?.core?.allocation_percent"
                                :coupon-count="result?.baskets?.core?.coupon_count"
                                :coupons="result?.baskets?.core?.coupons"
                                :explanation="result?.baskets?.core?.explanation" />
                        </div>
                    </template>

                    <template x-if="result && activeTab === 'shadow'">
                        <div>
                            <x-basket-card strategy="shadow" ... />
                        </div>
                    </template>

                    <template x-if="result && activeTab === 'astro'">
                        <div>
                            <x-basket-card strategy="astro" ... />
                        </div>
                    </template>
                </div>
            </div>

            {{-- Mobile: Stacked Cards + Navigation Dots --}}
            <div class="md:hidden" x-data="basketScroller">
                {{-- Sticky Navigation Dots --}}
                <div class="flex justify-center gap-2 mb-4 sticky top-0 bg-gray-50 py-3 z-10">
                    <button @click="scrollToBasket(0)"
                            :class="activeBasketIndex === 0 ? 'bg-blue-600 w-8' : 'bg-gray-300 w-2'"
                            class="h-2 rounded-full transition-all"
                            aria-label="Przejdź do CORE"></button>
                    <button @click="scrollToBasket(1)"
                            :class="activeBasketIndex === 1 ? 'bg-purple-600 w-8' : 'bg-gray-300 w-2'"
                            class="h-2 rounded-full transition-all"
                            aria-label="Przejdź do SHADOW"></button>
                    <button @click="scrollToBasket(2)"
                            :class="activeBasketIndex === 2 ? 'bg-amber-500 w-8' : 'bg-gray-300 w-2'"
                            class="h-2 rounded-full transition-all"
                            aria-label="Przejdź do ASTRO"></button>
                </div>

                {{-- Stacked Cards --}}
                <div class="space-y-6">
                    <div id="basket-core">
                        <x-basket-card strategy="core" ... />
                    </div>
                    <div id="basket-shadow">
                        <x-basket-card strategy="shadow" ... />
                    </div>
                    <div id="basket-astro">
                        <x-basket-card strategy="astro" ... />
                    </div>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="mt-8 flex flex-col md:flex-row gap-4 justify-center">
                <button @click="resetForm"
                        class="px-6 py-3 bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 rounded-lg font-medium transition">
                    🔄 Generuj Ponownie
                </button>
                <a :href="`/history/${result?.id}`"
                   class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium text-center transition">
                    📋 Zobacz Szczegóły Sesji
                </a>
            </div>
        </div>

        {{-- Empty State --}}
        <div x-show="!loading && result === null && !isFirstLoad" class="bg-white rounded-xl shadow-md p-12 text-center">
            <div class="text-6xl mb-4">🎲</div>
            <h3 class="text-xl font-bold text-gray-900 mb-2">Wypełnij formularz, aby rozpocząć</h3>
            <p class="text-gray-600">
                System wygeneruje dla Ciebie strategię kuponów w 3 koszykach
            </p>
        </div>
    </div>
</div>
@endsection
```

---

### B. Komponenty Alpine.js (Logic)

#### Alpine Component: `sessionGenerator`

**Lokalizacja:** `resources/js/components/sessionGenerator.js`

**Struktura Danych (`x-data`):**
```javascript
// resources/js/components/sessionGenerator.js
import Alpine from 'alpinejs';

Alpine.data('sessionGenerator', (config) => ({
    // Configuration
    config: config, // { minBudget, couponPrice, today, maxDate }

    // Form data
    dreamText: Alpine.$persist('').as('draft_dream'),
    budget: Alpine.$persist(7.50).as('draft_budget'),
    targetDate: '',
    timeSlot: 'evening',

    // UI state
    loading: false,
    result: null,
    error: null,
    loadingMessageIndex: 0,
    loadingMessages: [
        'Analiza symboli snu...',
        'Konsultacja z modelem ML...',
        'Obliczanie prawdopodobieństw...',
        'Przygotowywanie strategii CORE...',
        'Identyfikacja zimnych liczb...',
        'Obliczanie numerologii ASTRO...',
        'Finalizacja kuponów...'
    ],

    // Field-level errors
    dreamTextError: null,
    budgetError: null,

    // Flag for empty state
    isFirstLoad: true,

    // Initialization
    init() {
        // Set default target date (tomorrow)
        if (!this.targetDate) {
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            this.targetDate = tomorrow.toISOString().split('T')[0];
        }

        // Rotate loading messages
        setInterval(() => {
            if (this.loading) {
                this.loadingMessageIndex = (this.loadingMessageIndex + 1) % this.loadingMessages.length;
            }
        }, 800);
    },

    // Computed: Current loading message
    get currentLoadingMessage() {
        return this.loadingMessages[this.loadingMessageIndex];
    },

    // Computed: Estimated coupon count
    get estimatedCouponCount() {
        if (this.budget < this.config.minBudget) return 0;
        return Math.floor(this.budget / this.config.couponPrice);
    },

    // Computed: Form validation
    get isFormValid() {
        // Dream text (optional, but if provided must be 10-500 chars)
        if (this.dreamText.length > 0 && this.dreamText.length < 10) {
            return false;
        }
        if (this.dreamText.length > 500) {
            return false;
        }

        // Budget
        if (this.budget < this.config.minBudget || this.budget > 1000) {
            return false;
        }

        // Target date
        if (!this.targetDate) {
            return false;
        }

        // Time slot
        if (!['afternoon', 'evening'].includes(this.timeSlot)) {
            return false;
        }

        return true;
    },

    // Watch: Dream text validation
    '$watch': {
        'dreamText'(value) {
            if (value.length === 0) {
                this.dreamTextError = null;
            } else if (value.length < 10) {
                this.dreamTextError = 'Opis snu musi mieć minimum 10 znaków';
            } else if (value.length > 500) {
                this.dreamTextError = 'Opis snu może mieć maksymalnie 500 znaków';
            } else {
                this.dreamTextError = null;
            }
        },

        'budget'(value) {
            if (value < this.config.minBudget) {
                this.budgetError = `Minimalny budżet to ${this.config.minBudget} PLN`;
            } else if (value > 1000) {
                this.budgetError = 'Maksymalny budżet to 1000 PLN';
            } else {
                this.budgetError = null;
            }
        }
    },

    // Method: Generate session
    async generateSession() {
        if (!this.isFormValid) return;

        this.loading = true;
        this.error = null;
        this.loadingMessageIndex = 0;
        this.isFirstLoad = false;

        // Smooth scroll to results placeholder
        this.$nextTick(() => {
            const resultsEl = document.getElementById('results');
            if (resultsEl) {
                resultsEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });

        try {
            const response = await fetch('/api/sessions', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    dream_text: this.dreamText || null,
                    budget: this.budget,
                    target_draw_date: this.targetDate,
                    target_time_slot: this.timeSlot
                })
            });

            const data = await response.json();

            if (!response.ok) {
                // Handle errors
                if (response.status === 422) {
                    // Validation errors
                    this.handleValidationErrors(data.errors);
                } else if (response.status === 503) {
                    throw new Error('Serwis tymczasowo niedostępny. Spróbuj ponownie za chwilę.');
                } else if (response.status === 429) {
                    const retryAfter = response.headers.get('Retry-After') || 60;
                    throw new Error(`Zbyt wiele żądań. Spróbuj ponownie za ${retryAfter} sekund.`);
                } else {
                    throw new Error(data.message || 'Wystąpił błąd');
                }
                return;
            }

            // Success
            this.result = data.data;

            // Clear drafts
            localStorage.removeItem('draft_dream');
            localStorage.removeItem('draft_budget');

            // Success toast
            this.$dispatch('toast', {
                type: 'success',
                message: 'Strategia wygenerowana pomyślnie! 🎉'
            });

            // Warning if Gemini fallback
            if (!data.data.ai_available) {
                this.$dispatch('toast', {
                    type: 'warning',
                    message: 'Interpretacja snu tymczasowo niedostępna. Używam analizy statystycznej.'
                });
            }

        } catch (e) {
            this.error = e.message;
            this.$dispatch('toast', {
                type: 'error',
                message: this.error
            });
        } finally {
            this.loading = false;
        }
    },

    // Method: Handle validation errors (422)
    handleValidationErrors(errors) {
        if (errors.dream_text) {
            this.dreamTextError = errors.dream_text[0];
        }
        if (errors.budget) {
            this.budgetError = errors.budget[0];
        }
        // targetDate and timeSlot errors can be shown in toast
        if (errors.target_draw_date || errors.target_time_slot) {
            const errorMsg = errors.target_draw_date?.[0] || errors.target_time_slot?.[0];
            this.$dispatch('toast', {
                type: 'error',
                message: errorMsg
            });
        }
    },

    // Method: Reset form
    resetForm() {
        if (confirm('Czy na pewno chcesz zresetować formularz i wygenerować nową strategię?')) {
            this.dreamText = '';
            this.budget = 7.50;
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            this.targetDate = tomorrow.toISOString().split('T')[0];
            this.timeSlot = 'evening';
            this.result = null;
            this.error = null;
            this.dreamTextError = null;
            this.budgetError = null;

            // Scroll to top
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }
}));
```

#### Alpine Component: `basketScroller` (Mobile Navigation)

**Lokalizacja:** Inline w `dashboard.blade.php` lub `resources/js/components/basketScroller.js`

```javascript
Alpine.data('basketScroller', () => ({
    activeBasketIndex: 0,

    init() {
        // Intersection Observer dla sticky header
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const basketId = entry.target.id.replace('basket-', '');
                    const index = ['core', 'shadow', 'astro'].indexOf(basketId);
                    if (index !== -1) {
                        this.activeBasketIndex = index;
                    }
                }
            });
        }, {
            threshold: 0.5,
            rootMargin: '-50px 0px -50px 0px'
        });

        // Observe basket elements
        this.$nextTick(() => {
            document.querySelectorAll('[id^="basket-"]').forEach(el => {
                observer.observe(el);
            });
        });
    },

    scrollToBasket(index) {
        const basketIds = ['basket-core', 'basket-shadow', 'basket-astro'];
        const element = document.getElementById(basketIds[index]);
        if (element) {
            element.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    }
}));
```

---

## 5. Przepływ Danych i Walidacja

### Initial State
Dane wstrzykiwane przez Blade:
```javascript
x-data="sessionGenerator(@json([
    'minBudget' => 7.50,
    'couponPrice' => 2.50,
    'today' => '2026-01-17',
    'maxDate' => '2026-01-24'
]))"
```

### Walidacja Frontend (Alpine.js)

| Pole | Reguły | Komunikat |
|------|---------|-----------|
| `dream_text` | nullable, min:10, max:500 | "Opis snu musi mieć minimum 10 znaków" |
| `budget` | required, min:7.50, max:1000 | "Minimalny budżet to 7.50 PLN" |
| `target_draw_date` | required, >= today, <= today+7 | HTML5 validation |
| `target_time_slot` | required, in:[afternoon,evening] | - |

### Walidacja Backend (Laravel FormRequest)

**FormRequest:** `App\Http\Requests\Api\StorePredictionRequest`

```php
public function rules(): array
{
    return [
        'dream_text' => ['nullable', 'string', 'min:10', 'max:500'],
        'budget' => ['required', 'numeric', 'min:7.50', 'max:1000'],
        'target_draw_date' => ['required', 'date', 'after_or_equal:today', 'before:+7 days'],
        'target_time_slot' => ['required', Rule::in(['afternoon', 'evening'])],
    ];
}
```

---

## 6. Obsługa Błędów i UI States

### Loading
- **Skeleton screens** (3× basket)
- **Rotating messages** (co 800ms)
- Button disabled + spinner

### Success
- Toast: "Strategia wygenerowana pomyślnie! 🎉"
- Result section visible
- Form hidden
- Scroll to results

### Error 422 (Validation)
- Inline errors pod polami
- Border-red-500 dla invalid inputs

### Error 503 (ML Service Down)
- Toast: "Serwis tymczasowo niedostępny..."
- Show retry button

### Gemini Fallback (200 + ai_available: false)
- Toast warning: "Interpretacja snu tymczasowo niedostępna..."
- Results displayed normalnie (top-5 ML zamiast Gemini-selected)

---

## 7. Kroki Implementacji (Checklista)

### Krok 1-3: Backend, Layout, View Structure
- [ ] `DashboardController@index`
- [ ] Middleware `verified.birthdate`
- [ ] Main view `dashboard.blade.php` (struktura)

### Krok 4-6: Form Components, Alpine Logic, API Integration
- [ ] Alpine component `sessionGenerator.js`
- [ ] Formularz z walidacją
- [ ] AJAX POST `/api/sessions`

### Krok 7-9: Results Display, Mobile Navigation, Testing
- [ ] Tabs (desktop) i Stacked Cards (mobile)
- [ ] `<x-basket-card />` integration
- [ ] E2E testing

---

**Status Dokumentu:** ✅ Gotowy do Implementacji
**Priorytet:** P0 (Core Feature)
**Szacowany Czas:** 16-24 godziny
