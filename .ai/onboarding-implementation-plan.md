# Plan Implementacji Widoku: Onboarding (First-Time Setup)

## 1. Przegląd

Widok Onboarding to jednoetapowy formularz zbierający datę urodzenia użytkownika po pierwszym zalogowaniu przez Google OAuth. Data jest wymagana do obliczenia Liczby Drogi Życia i znaku zodiaku dla strategii ASTRO. Widok wykorzystuje Alpine.js do walidacji frontendowej i obsługi AJAX submission.

**Typ widoku:** Hybrydowy (Blade SSR + Alpine.js Interactive Island)

**Rola w systemie:** One-time setup, gateway między OAuth callback a Dashboard

**User Story:** US-002 (Uzupełnienie profilu astrologicznego)

---

## 2. Routing i Kontroler (Laravel)

### Routes
```php
// routes/web.php
Route::middleware(['auth:sanctum'])->group(function () {
    // Widok onboarding (tylko dla użytkowników bez birth_date)
    Route::get('/onboarding', [OnboardingController::class, 'show'])
        ->name('onboarding')
        ->middleware('guest.birthdate'); // Custom middleware

    // Note: Submission odbywa się przez API (PATCH /api/user)
});
```

### Middleware: `guest.birthdate`
```php
// app/app/Http/Middleware/EnsureBirthDateNotSet.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureBirthDateNotSet
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && $request->user()->birth_date !== null) {
            return redirect()->route('dashboard');
        }

        return $next($request);
    }
}
```

**Rejestracja middleware:**
```php
// app/Http/Kernel.php (Laravel 10) lub bootstrap/app.php (Laravel 11)
protected $middlewareAliases = [
    'guest.birthdate' => \App\Http\Middleware\EnsureBirthDateNotSet::class,
];
```

### Controller
```php
// app/app/Http/Controllers/OnboardingController.php
namespace App\Http\Controllers;

use Illuminate\Http\Request;

class OnboardingController extends Controller
{
    public function show(Request $request)
    {
        return view('onboarding', [
            'user' => $request->user(),
            'minDate' => now()->subYears(100)->toDateString(),
            'maxDate' => now()->subYears(18)->toDateString(),
        ]);
    }
}
```

### API Endpoint (Submission)
Submission wykorzystuje istniejący endpoint:
```
PATCH /api/user
Body: { "birth_date": "1990-05-15" }
```

**Controller:** `App\Http\Controllers\Api\UserController@update` (PATCH method)

**FormRequest:** `App\Http\Request\Api\PatchProfileRequest`

---

## 3. Struktura Komponentów (Blade & Alpine)

```
└── layouts.minimal (Blade Layout - bez nawigacji)
    └── onboarding.blade.php (Main View)
        ├── Header Section (Static Blade)
        │   ├── Logo
        │   ├── Title "Kiedy się urodziłeś?"
        │   └── Helper Text (wyjaśnienie celu)
        ├── Form Section (Alpine Island)
        │   └── x-data="onboardingForm" (Alpine component)
        │       ├── Date Input (x-model="birthDate")
        │       ├── Inline Error Message (x-show)
        │       ├── Helper Text (Dynamic - age display)
        │       └── Submit Button (x-bind:disabled)
        └── Footer (Static Blade)
            └── Privacy Reassurance Text
```

---

## 4. Szczegóły Implementacji Komponentów

### A. Widoki i Komponenty Blade

#### 1. Layout: `layouts/minimal.blade.php`
- **Ścieżka:** `resources/views/layouts/minimal.blade.php`
- **Props/Zmienne:** `$title` (opcjonalny)
- **Rola:** Minimalny layout bez nawigacji (onboarding, error pages)

**Implementacja:**
```blade
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Asystent Gier Liczbowych' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center px-4">
    {{-- Toast Container (global) --}}
    <x-toast-container />

    <main class="w-full max-w-md">
        @yield('content')
    </main>
</body>
</html>
```

#### 2. Main View: `onboarding.blade.php`
- **Ścieżka:** `resources/views/onboarding.blade.php`
- **Props/Zmienne:**
  - `$user` (User model) - aktualny użytkownik
  - `$minDate` (string) - minimalna data (100 lat wstecz)
  - `$maxDate` (string) - maksymalna data (18 lat wstecz)
- **Rola:** Formularz wprowadzania daty urodzenia

**Implementacja:**
```blade
@extends('layouts.minimal', ['title' => 'Uzupełnij Profil'])

@section('content')
<div class="bg-white rounded-2xl shadow-xl p-8">
    {{-- Header --}}
    <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full mb-4">
            <svg class="w-8 h-8 text-white" fill="currentColor" viewBox="0 0 20 20">
                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
            </svg>
        </div>
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2">
            Witaj, {{ $user->name }}!
        </h1>
        <p class="text-gray-600">
            Uzupełnij datę urodzenia, aby odblokować strategię <span class="font-semibold text-amber-600">ASTRO</span>
        </p>
    </div>

    {{-- Form (Alpine Island) --}}
    <div x-data="onboardingForm(@json(['minDate' => $minDate, 'maxDate' => $maxDate]))"
         @submit.prevent="submit">
        <form>
            {{-- Date Input --}}
            <div class="mb-6">
                <label for="birth-date" class="block text-sm font-medium text-gray-700 mb-2">
                    Kiedy się urodziłeś?
                    <span class="text-red-500" aria-label="pole wymagane">*</span>
                </label>

                <input type="date"
                       id="birth-date"
                       x-model="birthDate"
                       :min="config.minDate"
                       :max="config.maxDate"
                       required
                       aria-required="true"
                       aria-describedby="birth-date-help birth-date-error"
                       class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                       :class="{
                           'border-red-500 bg-red-50': error,
                           'border-gray-300': !error
                       }">

                {{-- Helper Text (Dynamic) --}}
                <p id="birth-date-help"
                   x-show="!error && birthDate"
                   class="mt-2 text-sm text-gray-600">
                    <span x-text="ageText"></span>
                    <span x-show="age >= 18" class="text-green-600 ml-2">✓</span>
                </p>

                {{-- Inline Error --}}
                <p id="birth-date-error"
                   x-show="error"
                   x-text="error"
                   role="alert"
                   class="mt-2 text-sm text-red-600">
                </p>
            </div>

            {{-- Info Box --}}
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                <div class="flex items-start">
                    <svg class="w-5 h-5 text-blue-600 mr-3 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"/>
                    </svg>
                    <div class="text-sm text-blue-800">
                        <p class="font-medium mb-1">Po co potrzebujemy Twojej daty urodzenia?</p>
                        <p class="text-blue-700">
                            Używamy jej do obliczenia <strong>Liczby Drogi Życia</strong> i określenia
                            <strong>znaku zodiaku</strong>, które są podstawą strategii ASTRO.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Submit Button --}}
            <button type="submit"
                    :disabled="!isValid || submitting"
                    class="w-full px-6 py-3 bg-blue-600 hover:bg-blue-700 disabled:bg-gray-300 disabled:cursor-not-allowed text-white font-semibold rounded-lg shadow-md hover:shadow-lg transition-all duration-200 transform hover:-translate-y-0.5 disabled:transform-none focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                <span x-show="!submitting">Kontynuuj</span>
                <span x-show="submitting" class="flex items-center justify-center">
                    <svg class="animate-spin h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Zapisuję...
                </span>
            </button>
        </form>
    </div>

    {{-- Footer --}}
    <div class="mt-6 text-center">
        <p class="text-xs text-gray-500">
            🔒 Twoje dane są bezpieczne i nie będą udostępniane osobom trzecim
        </p>
    </div>
</div>
@endsection
```

---

### B. Komponenty Alpine.js (Logic)

#### Alpine Component: `onboardingForm`

**Lokalizacja:** `resources/js/components/onboardingForm.js`

**Struktura Danych (`x-data`):**
```javascript
// resources/js/components/onboardingForm.js
import Alpine from 'alpinejs';

Alpine.data('onboardingForm', (config) => ({
    // Configuration
    config: config, // { minDate, maxDate }

    // Form data
    birthDate: '',

    // UI state
    submitting: false,
    error: null,

    // Computed: Age calculation
    get age() {
        if (!this.birthDate) return null;
        return this.calculateAge(this.birthDate);
    },

    // Computed: Age text for display
    get ageText() {
        const age = this.age;
        if (age === null) return '';
        return `Masz ${age} ${this.pluralize(age, 'rok', 'lata', 'lat')}`;
    },

    // Computed: Form validation
    get isValid() {
        if (!this.birthDate) return false;
        const age = this.age;
        return age !== null && age >= 18 && age <= 100;
    },

    // Method: Calculate age from date string
    calculateAge(dateString) {
        const today = new Date();
        const birthDate = new Date(dateString);

        if (isNaN(birthDate.getTime())) return null;

        let age = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();

        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }

        return age;
    },

    // Method: Polish pluralization
    pluralize(count, one, few, many) {
        if (count === 1) return one;
        const mod10 = count % 10;
        const mod100 = count % 100;
        if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) return few;
        return many;
    },

    // Method: Submit form
    async submit() {
        // Reset error
        this.error = null;

        // Frontend validation
        if (!this.isValid) {
            this.error = 'Musisz mieć ukończone 18 lat.';
            return;
        }

        this.submitting = true;

        try {
            const response = await fetch('/api/user', {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    birth_date: this.birthDate
                })
            });

            const data = await response.json();

            if (!response.ok) {
                // Handle validation errors (422)
                if (response.status === 422 && data.errors?.birth_date) {
                    this.error = data.errors.birth_date[0];
                } else {
                    throw new Error(data.message || 'Wystąpił błąd');
                }
                return;
            }

            // Success
            const lifePathNumber = data.data.life_path_number;
            const zodiacSign = data.data.zodiac_sign;

            this.$dispatch('toast', {
                type: 'success',
                message: `Witaj! Twoja Liczba Drogi Życia to ${lifePathNumber} (${zodiacSign}) ✨`
            });

            // Redirect to dashboard after 1.5s
            setTimeout(() => {
                window.location.href = '/dashboard';
            }, 1500);

        } catch (e) {
            this.error = e.message;
            this.$dispatch('toast', {
                type: 'error',
                message: 'Nie udało się zapisać daty urodzenia'
            });
        } finally {
            this.submitting = false;
        }
    }
}));
```

**Rejestracja w app.js:**
```javascript
// resources/js/app.js
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import './components/onboardingForm.js';
import './stores/toasts.js';

Alpine.plugin(collapse);
Alpine.start();

window.Alpine = Alpine;
```

---

## 5. Przepływ Danych i Walidacja

### Initial State
Dane wstrzykiwane przez Blade:
```javascript
x-data="onboardingForm(@json(['minDate' => $minDate, 'maxDate' => $maxDate]))"
```

**Struktura:**
```json
{
  "minDate": "1926-01-17",
  "maxDate": "2008-01-17"
}
```

### Walidacja Frontend (Alpine.js)
| Reguła | Sprawdzenie | Komunikat |
|--------|-------------|-----------|
| Required | `birthDate !== ''` | "Pole wymagane" (HTML5) |
| Min Age | `age >= 18` | "Musisz mieć ukończone 18 lat." |
| Max Age | `age <= 100` | "Nieprawidłowa data" |
| Valid Date | `!isNaN(birthDate.getTime())` | "Nieprawidłowy format daty" |

### Walidacja Backend (Laravel FormRequest)

**FormRequest:** `App\Http\Requests\Api\PatchProfileRequest`

```php
// app/app/Http/Requests/Api/PatchProfileRequest.php
namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class PatchProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'birth_date' => [
                'sometimes',
                'date',
                'before:-18 years', // Minimum 18 lat
                'after:-100 years', // Maximum 100 lat
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'birth_date.date' => 'Nieprawidłowy format daty.',
            'birth_date.before' => 'Musisz mieć ukończone 18 lat.',
            'birth_date.after' => 'Nieprawidłowa data urodzenia.',
        ];
    }
}
```

**Mapowanie błędów:**
```javascript
// W Alpine component
if (response.status === 422 && data.errors?.birth_date) {
    this.error = data.errors.birth_date[0]; // Pierwszy błąd
}
```

---

## 6. Obsługa Błędów i UI States

### Loading
**Stan:** `submitting = true`

**UI:**
- Button disabled
- Spinner + tekst "Zapisuję..."
- Input disabled (przez `x-bind:disabled="submitting"`)

### Success
**Warunek:** `response.status === 200`

**Akcje:**
1. Toast notification (success)
   ```javascript
   this.$dispatch('toast', {
       type: 'success',
       message: `Witaj! Twoja Liczba Drogi Życia to ${lifePathNumber} ✨`
   });
   ```
2. Delay 1.5s
3. Redirect do `/dashboard`

### Error States

#### 1. Błąd Walidacji (422)
**UI:**
- Inline error message (czerwony tekst pod inputem)
- Border input zmienia się na `border-red-500`
- Background input: `bg-red-50`

**Przykład:**
```
Musisz mieć ukończone 18 lat.
```

#### 2. Network Error
**UI:**
- Toast notification (error)
- Error message: "Nie udało się zapisać daty urodzenia"

#### 3. Server Error (500)
**UI:**
- Toast notification (error)
- Error message z response body lub fallback

---

## 7. Kroki Implementacji (Checklista)

### Krok 1: Backend (Routing i Middleware)
- [ ] Utworzenie `OnboardingController.php`
- [ ] Implementacja metody `show()` zwracającej widok z `$minDate`, `$maxDate`
- [ ] Utworzenie middleware `EnsureBirthDateNotSet.php`
- [ ] Rejestracja middleware alias `guest.birthdate`
- [ ] Dodanie route GET `/onboarding` z middleware `auth:sanctum` i `guest.birthdate`
- [ ] Testowanie redirectu: użytkownik z `birth_date` → przekierowany do `/dashboard`

### Krok 2: API Endpoint Verification
- [ ] Weryfikacja istnienia `PATCH /api/user` w `routes/api.php`
- [ ] Weryfikacja `PatchProfileRequest` obsługuje `birth_date`
- [ ] Weryfikacja `UserController@update` oblicza `life_path_number` i `zodiac_sign`
- [ ] Testowanie przez Postman/Insomnia:
  ```bash
  curl -X PATCH http://localhost/api/user \
    -H "Accept: application/json" \
    -H "Content-Type: application/json" \
    -H "Authorization: Bearer <token>" \
    -d '{"birth_date":"1990-05-15"}'
  ```

### Krok 3: Layout Minimal
- [ ] Utworzenie `resources/views/layouts/minimal.blade.php`
- [ ] Dodanie CSRF meta tag
- [ ] Integracja `<x-toast-container />`
- [ ] Weryfikacja centring (flexbox, `items-center justify-center`)
- [ ] Testowanie responsywności (mobile vs desktop)

### Krok 4: Main View (onboarding.blade.php)
- [ ] Utworzenie `resources/views/onboarding.blade.php`
- [ ] Implementacja Header Section (powitanie użytkownika)
- [ ] Implementacja Form Section (date input + helper text)
- [ ] Implementacja Info Box (wyjaśnienie "po co data urodzenia")
- [ ] Implementacja Submit Button z loading state
- [ ] Weryfikacja HTML5 validation (`required`, `min`, `max`)

### Krok 5: Alpine Component (onboardingForm)
- [ ] Utworzenie `resources/js/components/onboardingForm.js`
- [ ] Implementacja metody `calculateAge(dateString)`
- [ ] Implementacja computed `age` i `ageText`
- [ ] Implementacja computed `isValid` (frontend validation)
- [ ] Implementacja metody `pluralize()` dla polskich końcówek
- [ ] Implementacja metody `submit()` z AJAX PATCH
- [ ] Obsługa error 422 (mapowanie na `this.error`)
- [ ] Dispatch toast notification na success
- [ ] Redirect do `/dashboard` po 1.5s

### Krok 6: Stylowanie Tailwind
- [ ] Weryfikacja kontrastu kolorów (WCAG AA)
- [ ] Hover states dla button
- [ ] Disabled states (opacity, cursor-not-allowed)
- [ ] Error states (border-red-500, bg-red-50)
- [ ] Success states (text-green-600, checkmark)
- [ ] Responsive padding/margin (mobile vs desktop)

### Krok 7: User Service (Numerologia)

**Implementacja obliczeń:**
```php
// app/app/Services/NumerologyService.php
namespace App\Services;

use Carbon\Carbon;

class NumerologyService
{
    public function calculateLifePathNumber(Carbon $birthDate): int
    {
        $day = $birthDate->day;
        $month = $birthDate->month;
        $year = $birthDate->year;

        $sum = $this->reduceToSingleDigit($day)
             + $this->reduceToSingleDigit($month)
             + $this->reduceToSingleDigit($year);

        return $this->reduceToSingleDigit($sum);
    }

    private function reduceToSingleDigit(int $number): int
    {
        while ($number > 9 && !in_array($number, [11, 22, 33])) {
            $number = array_sum(str_split($number));
        }
        return $number;
    }

    public function getZodiacSign(Carbon $birthDate): string
    {
        $month = $birthDate->month;
        $day = $birthDate->day;

        $signs = [
            ['Koziorożec', 1, 1, 1, 19],
            ['Wodnik', 1, 20, 2, 18],
            ['Ryby', 2, 19, 3, 20],
            ['Baran', 3, 21, 4, 19],
            ['Byk', 4, 20, 5, 20],
            ['Bliźnięta', 5, 21, 6, 20],
            ['Rak', 6, 21, 7, 22],
            ['Lew', 7, 23, 8, 22],
            ['Panna', 8, 23, 9, 22],
            ['Waga', 9, 23, 10, 22],
            ['Skorpion', 10, 23, 11, 21],
            ['Strzelec', 11, 22, 12, 21],
            ['Koziorożec', 12, 22, 12, 31],
        ];

        foreach ($signs as [$sign, $startMonth, $startDay, $endMonth, $endDay]) {
            if (
                ($month == $startMonth && $day >= $startDay) ||
                ($month == $endMonth && $day <= $endDay)
            ) {
                return $sign;
            }
        }

        return 'Nieznany';
    }
}
```

**Integracja w UserController:**
```php
// app/app/Http/Controllers/Api/UserController.php
public function update(PatchProfileRequest $request)
{
    $user = $request->user();

    if ($request->has('birth_date')) {
        $birthDate = Carbon::parse($request->birth_date);

        $user->birth_date = $birthDate;
        $user->life_path_number = app(NumerologyService::class)
            ->calculateLifePathNumber($birthDate);
        $user->zodiac_sign = app(NumerologyService::class)
            ->getZodiacSign($birthDate);
    }

    $user->save();

    return new UserResource($user);
}
```

**Checklist:**
- [ ] Utworzenie `NumerologyService.php`
- [ ] Implementacja `calculateLifePathNumber()`
- [ ] Implementacja `getZodiacSign()`
- [ ] Testowanie kalkulacji (unit tests)
- [ ] Integracja w `UserController@update`

### Krok 8: OAuth Callback Integration
- [ ] Weryfikacja route `/auth/google/callback`
- [ ] Po utworzeniu użytkownika: redirect do `/onboarding` jeśli `birth_date === null`
- [ ] Po utworzeniu użytkownika: redirect do `/dashboard` jeśli `birth_date !== null`

**Przykład:**
```php
// app/app/Http/Controllers/Auth/GoogleCallbackController.php
public function handleCallback()
{
    $googleUser = Socialite::driver('google')->user();

    $user = User::updateOrCreate(
        ['email' => $googleUser->email],
        [
            'name' => $googleUser->name,
            'google_id' => $googleUser->id,
            'avatar' => $googleUser->avatar,
        ]
    );

    Auth::login($user);

    // Redirect based on birth_date
    if ($user->birth_date === null) {
        return redirect()->route('onboarding');
    }

    return redirect()->route('dashboard');
}
```

### Krok 9: Testing
- [ ] Test jednostkowy: `NumerologyService::calculateLifePathNumber()`
  - Przykład: `1990-05-15` → Life Path Number = 3
- [ ] Test jednostkowy: `NumerologyService::getZodiacSign()`
  - Przykład: `1990-05-15` → "Byk"
- [ ] Test funkcjonalny: GET `/onboarding` zwraca status 200 (bez birth_date)
- [ ] Test funkcjonalny: GET `/onboarding` redirect 302 do `/dashboard` (z birth_date)
- [ ] Test funkcjonalny: PATCH `/api/user` z `birth_date` aktualizuje model
- [ ] Test E2E: Wypełnienie formularza i weryfikacja redirectu do `/dashboard`

### Krok 10: Accessibility Audit
- [ ] Weryfikacja semantic HTML (`<main>`, `<form>`, `<label>`)
- [ ] Weryfikacja ARIA labels (`aria-required`, `aria-describedby`)
- [ ] Testowanie keyboard navigation (Tab, Enter)
- [ ] Weryfikacja focus states (ring-2 ring-blue-500)
- [ ] Testowanie screen reader (NVDA/VoiceOver)
- [ ] Uruchomienie axe DevTools (0 critical issues)

---

## 8. Zależności i Integracje

### Pakiety PHP
- `laravel/sanctum` - Session authentication
- `nesbot/carbon` - Data/time manipulation

### Pakiety JavaScript
- `alpinejs` (core)
- Brak zewnętrznych dependencji

### Serwisy Wewnętrzne
- `NumerologyService` - Obliczanie Life Path Number i Zodiac Sign
- `UserController@update` - API endpoint dla PATCH /api/user

---

## 9. Kwestie Bezpieczeństwa

### CSRF Protection
- Wszystkie żądania PATCH zawierają token CSRF z meta tag:
  ```javascript
  'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
  ```

### Walidacja Backend
- **Nigdy nie ufaj walidacji frontendowej** - backend zawsze waliduje `birth_date`
- Reguły: `date`, `before:-18 years`, `after:-100 years`

### Rate Limiting
Opcjonalnie: Throttle na `/api/user` (60 req/min) przez middleware `throttle:api`

---

## 10. Metryki Sukcesu

| Metryka | Cel | Sposób Mierzenia |
|---------|-----|------------------|
| Completion Rate | > 95% | Google Analytics Funnel (OAuth → Onboarding → Dashboard) |
| Time to Complete | < 30 sekund | Google Analytics Event Duration |
| Validation Errors | < 5% sessions | Backend logs (422 responses) |
| Abandonment Rate | < 5% | Google Analytics Funnel Drop-off |

---

**Status Dokumentu:** ✅ Gotowy do Implementacji
**Data Utworzenia:** 2026-01-17
**Priorytet:** P0 (Foundation - Gateway)
**Szacowany Czas Implementacji:** 6-8 godzin
**Zależności:** Google OAuth Callback, UserController@update, NumerologyService
