# Plan Implementacji Widoku: Landing Page

## 1. Przegląd

Landing Page to strona powitalna dla niezalogowanych użytkowników. Celem jest prezentacja value proposition aplikacji i zachęcenie do zalogowania się przez Google OAuth. Widok jest w pełni statyczny (SSR), z opcjonalnym interaktywnym FAQ accordion.

**Typ widoku:** Statyczny (Blade SSR) z opcjonalnymi Islands of Interactivity (FAQ)

**Rola w systemie:** Entry point dla nowych użytkowników, prezentacja produktu, konwersja na rejestrację

---

## 2. Routing i Kontroler (Laravel)

### Route
```php
// routes/web.php
Route::get('/', function () {
    return view('welcome', [
        'userCount' => Cache::remember('stats:user_count', 3600, fn() => User::count()),
        'sessionCount' => Cache::remember('stats:session_count', 3600, fn() => PredictionSession::count()),
    ]);
})->name('home')->middleware('guest');
```

**Alternatywnie z kontrolerem:**
```php
Route::get('/', [WelcomeController::class, 'index'])
    ->name('home')
    ->middleware('guest');
```

### Controller
```php
// app/app/Http/Controllers/WelcomeController.php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\PredictionSession;
use Illuminate\Support\Facades\Cache;

class WelcomeController extends Controller
{
    public function index()
    {
        return view('welcome', [
            'userCount' => $this->getCachedUserCount(),
            'sessionCount' => $this->getCachedSessionCount(),
        ]);
    }

    private function getCachedUserCount(): int
    {
        return Cache::remember('stats:user_count', 3600, fn() => User::count());
    }

    private function getCachedSessionCount(): int
    {
        return Cache::remember('stats:session_count', 3600, fn() => PredictionSession::count());
    }
}
```

### View
- **Ścieżka:** `resources/views/welcome.blade.php`
- **Layout:** `layouts.guest`

---

## 3. Struktura Komponentów (Blade & Alpine)

```
└── layouts.guest (Blade Layout)
    └── welcome.blade.php (Main View - SSR)
        ├── Hero Section (Static Blade)
        │   ├── Value Proposition (Text)
        │   ├── CTA Button (Link to OAuth)
        │   └── Social Proof Badge (Dynamic count)
        ├── Features Section (Static Blade)
        │   ├── Feature Card: CORE Strategy
        │   ├── Feature Card: SHADOW Strategy
        │   └── Feature Card: ASTRO Strategy
        ├── FAQ Section (Optional Alpine Island)
        │   └── x-data="faqAccordion" (Alpine component)
        │       └── Multiple Accordion Items
        └── Footer (Static Blade)
            ├── Privacy Policy Link
            ├── Terms of Service Link
            └── Contact Info
```

---

## 4. Szczegóły Implementacji Komponentów

### A. Widoki i Komponenty Blade

#### 1. Layout: `layouts/guest.blade.php`
- **Ścieżka:** `resources/views/layouts/guest.blade.php`
- **Props/Zmienne:** `$title` (opcjonalny)
- **Rola:** Base layout dla niezalogowanych użytkowników, bez nawigacji użytkownika

**Implementacja:**
```blade
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Asystent Gier Liczbowych' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white">
    @yield('content')

    <footer class="bg-gray-900 text-white py-8 mt-16">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <div class="mb-4 md:mb-0">
                    <p class="text-sm text-gray-400">
                        © {{ date('Y') }} Asystent Gier Liczbowych. Wszystkie prawa zastrzeżone.
                    </p>
                </div>
                <div class="flex space-x-6">
                    <a href="/privacy" class="text-sm text-gray-400 hover:text-white transition">
                        Polityka Prywatności
                    </a>
                    <a href="/terms" class="text-sm text-gray-400 hover:text-white transition">
                        Regulamin
                    </a>
                    <a href="/contact" class="text-sm text-gray-400 hover:text-white transition">
                        Kontakt
                    </a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
```

#### 2. Main View: `welcome.blade.php`
- **Ścieżka:** `resources/views/welcome.blade.php`
- **Props/Zmienne:**
  - `$userCount` (int) - liczba użytkowników
  - `$sessionCount` (int) - liczba sesji
- **Rola:** Główna strona landing page

**Implementacja:**
```blade
@extends('layouts.guest')

@section('content')
<div class="min-h-screen">
    {{-- Hero Section --}}
    <section class="relative bg-gradient-to-br from-blue-50 via-purple-50 to-amber-50 py-20 md:py-32">
        <div class="container mx-auto px-4 max-w-6xl">
            <div class="grid md:grid-cols-2 gap-12 items-center">
                {{-- Left Column: Text Content --}}
                <div>
                    <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold text-gray-900 mb-6 leading-tight">
                        Inteligentny Asystent<br>
                        <span class="bg-gradient-to-r from-blue-600 via-purple-600 to-amber-600 bg-clip-text text-transparent">
                            Gier Liczbowych
                        </span>
                    </h1>

                    <p class="text-lg md:text-xl text-gray-700 mb-8 leading-relaxed">
                        Łączymy analizę statystyczną z AI, interpretację snów i numerologię,
                        aby pomóc Ci w wyborze liczb do gry Multi Multi.
                    </p>

                    {{-- CTA Button --}}
                    <a href="{{ route('auth.google.redirect') }}"
                       class="inline-flex items-center px-8 py-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg shadow-lg hover:shadow-xl transition-all duration-200 transform hover:-translate-y-1">
                        <svg class="w-6 h-6 mr-3" viewBox="0 0 24 24">
                            <path fill="currentColor" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="currentColor" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="currentColor" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                            <path fill="currentColor" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                        </svg>
                        Zaloguj się przez Google
                    </a>

                    {{-- Social Proof --}}
                    <div class="mt-8 flex items-center text-sm text-gray-600">
                        <div class="flex -space-x-2 mr-3">
                            <div class="w-8 h-8 rounded-full bg-blue-500 border-2 border-white"></div>
                            <div class="w-8 h-8 rounded-full bg-purple-500 border-2 border-white"></div>
                            <div class="w-8 h-8 rounded-full bg-amber-500 border-2 border-white"></div>
                        </div>
                        <span>
                            <strong class="text-gray-900">{{ number_format($userCount) }}+</strong> użytkowników,
                            <strong class="text-gray-900">{{ number_format($sessionCount) }}+</strong> wygenerowanych strategii
                        </span>
                    </div>
                </div>

                {{-- Right Column: Illustration/Demo --}}
                <div class="hidden md:block">
                    <div class="bg-white rounded-2xl shadow-2xl p-8">
                        <div class="space-y-4">
                            <div class="flex items-center space-x-2">
                                <span class="text-2xl">🎯</span>
                                <div class="h-4 bg-blue-100 rounded w-32"></div>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="text-2xl">🌙</span>
                                <div class="h-4 bg-purple-100 rounded w-40"></div>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="text-2xl">✨</span>
                                <div class="h-4 bg-amber-100 rounded w-36"></div>
                            </div>
                            <div class="flex gap-2 mt-6">
                                @for($i = 0; $i < 5; $i++)
                                    <div class="w-12 h-12 rounded-full bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center text-white font-bold shadow-lg">
                                        {{ rand(1, 80) }}
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Features Section --}}
    <section class="py-20 bg-white">
        <div class="container mx-auto px-4 max-w-6xl">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">
                    Trzy Strategie w Jednej Aplikacji
                </h2>
                <p class="text-lg text-gray-600 max-w-2xl mx-auto">
                    Rozłóż ryzyko i zwiększ swoje szanse dzięki zbalansowanemu podejściu
                </p>
            </div>

            <div class="grid md:grid-cols-3 gap-8">
                {{-- CORE Strategy --}}
                <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl p-8 border-2 border-blue-200 hover:border-blue-400 transition-all duration-200 hover:shadow-xl">
                    <div class="text-4xl mb-4">🎯</div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-3">
                        CORE
                        <span class="text-sm font-normal text-blue-600 ml-2">20% budżetu</span>
                    </h3>
                    <p class="text-gray-700 mb-4 leading-relaxed">
                        Połączenie modelu ML (analiza 10 lat historii losowań)
                        z interpretacją snów przez AI (Gemini).
                        Twarde dane + intuicja.
                    </p>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-blue-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>Neural network (MLP) w Rust</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-blue-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>Interpretacja symboli snów</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-blue-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>Confidence score dla każdego kuponu</span>
                        </li>
                    </ul>
                </div>

                {{-- SHADOW Strategy --}}
                <div class="bg-gradient-to-br from-purple-50 to-purple-100 rounded-xl p-8 border-2 border-purple-200 hover:border-purple-400 transition-all duration-200 hover:shadow-xl">
                    <div class="text-4xl mb-4">🌙</div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-3">
                        SHADOW
                        <span class="text-sm font-normal text-purple-600 ml-2">30% budżetu</span>
                    </h3>
                    <p class="text-gray-700 mb-4 leading-relaxed">
                        Strategia kontrariańska oparta na liczbach "zimnych"
                        (rzadko wypadających). Mean reversion i anomalie statystyczne.
                    </p>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-purple-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>Identyfikacja liczb "zapomnnianych"</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-purple-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>Wykrywanie odchyleń od normy</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-purple-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>Strategia długoterminowa</span>
                        </li>
                    </ul>
                </div>

                {{-- ASTRO Strategy --}}
                <div class="bg-gradient-to-br from-amber-50 to-amber-100 rounded-xl p-8 border-2 border-amber-200 hover:border-amber-400 transition-all duration-200 hover:shadow-xl">
                    <div class="text-4xl mb-4">✨</div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-3">
                        ASTRO
                        <span class="text-sm font-normal text-amber-600 ml-2">50% budżetu</span>
                    </h3>
                    <p class="text-gray-700 mb-4 leading-relaxed">
                        Spersonalizowane liczby oparte na Twojej dacie urodzenia.
                        Numerologia, Liczba Drogi Życia i szczęśliwe liczby zodiaku.
                    </p>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-amber-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>Obliczanie Liczby Drogi Życia</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-amber-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>Szczęśliwe liczby znaku zodiaku</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-amber-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>100% deterministyczne (powtarzalne)</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- FAQ Section (Optional Alpine Island) --}}
    <section class="py-20 bg-gray-50">
        <div class="container mx-auto px-4 max-w-4xl">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">
                    Często Zadawane Pytania
                </h2>
            </div>

            <div x-data="faqAccordion" class="space-y-4">
                @foreach([
                    [
                        'q' => 'Czy aplikacja automatycznie kupuje kupony?',
                        'a' => 'Nie. W fazie MVP aplikacja generuje zalecenia liczb, ale nie integruje się z systemem zakupu. Musisz manualnie wpisać liczby na stronie loterii.'
                    ],
                    [
                        'q' => 'Jak działa model ML?',
                        'a' => 'Neural network (MLP) trenowany na 10 latach historii losowań Multi Multi. Model analizuje ~90 cech (one-hot encoding liczb, dzień tygodnia, slot czasowy) i zwraca ranking prawdopodobieństwa dla liczb 1-80.'
                    ],
                    [
                        'q' => 'Czy muszę opisywać sny?',
                        'a' => 'Nie. Opis snu jest opcjonalny. Jeśli go podasz, AI (Gemini) zinterpretuje symbolikę i wybierze liczby pasujące do Twojego snu. Bez opisu snu strategia CORE bazuje wyłącznie na wynikach ML.'
                    ],
                    [
                        'q' => 'Czy mogę usunąć swoje dane?',
                        'a' => 'Tak. W ustawieniach profilu możesz usunąć konto (zgodnie z RODO). Wszystkie Twoje dane osobowe zostaną zanonimizowane.'
                    ],
                    [
                        'q' => 'Jaki jest minimalny budżet?',
                        'a' => '7.50 PLN (3 kupony × 2.50 PLN). System automatycznie rozdziela budżet na trzy koszyki: CORE (20%), SHADOW (30%), ASTRO (50%).'
                    ]
                ] as $index => $faq)
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                        <button @click="toggle({{ $index }})"
                                class="w-full px-6 py-4 flex items-center justify-between text-left hover:bg-gray-50 transition">
                            <span class="font-medium text-gray-900">{{ $faq['q'] }}</span>
                            <svg :class="{ 'rotate-180': activeIndex === {{ $index }} }"
                                 class="w-5 h-5 text-gray-500 transition-transform"
                                 fill="currentColor"
                                 viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"/>
                            </svg>
                        </button>
                        <div x-show="activeIndex === {{ $index }}"
                             x-collapse
                             class="px-6 py-4 bg-gray-50 border-t border-gray-200">
                            <p class="text-gray-700 leading-relaxed">{{ $faq['a'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Final CTA --}}
    <section class="py-20 bg-gradient-to-br from-blue-600 via-purple-600 to-amber-600">
        <div class="container mx-auto px-4 max-w-4xl text-center">
            <h2 class="text-3xl md:text-4xl font-bold text-white mb-6">
                Gotowy na Inteligentną Strategię?
            </h2>
            <p class="text-xl text-blue-100 mb-8">
                Dołącz do {{ number_format($userCount) }}+ użytkowników już dziś
            </p>
            <a href="{{ route('auth.google.redirect') }}"
               class="inline-flex items-center px-8 py-4 bg-white hover:bg-gray-100 text-blue-600 font-semibold rounded-lg shadow-xl hover:shadow-2xl transition-all duration-200 transform hover:-translate-y-1">
                <svg class="w-6 h-6 mr-3" viewBox="0 0 24 24">
                    <path fill="currentColor" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                    <path fill="currentColor" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="currentColor" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                    <path fill="currentColor" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                </svg>
                Zaloguj się przez Google
            </a>
        </div>
    </section>
</div>
@endsection
```

---

### B. Komponenty Alpine.js (Logic)

#### Alpine Component: `faqAccordion`

**Lokalizacja:** `resources/js/components/faqAccordion.js` lub inline w `resources/js/app.js`

**Struktura Danych (`x-data`):**
```javascript
Alpine.data('faqAccordion', () => ({
    activeIndex: null,

    toggle(index) {
        this.activeIndex = this.activeIndex === index ? null : index;
    }
}))
```

**Metody:**
- `toggle(index)` - Przełącza stan accordion item (zamyka jeśli otwarty, otwiera jeśli zamknięty)

**Interakcje:** Brak komunikacji z API (w pełni klient-side)

**Persistence:** Brak (stan nie jest zapisywany)

---

## 5. Przepływ Danych i Walidacja

### Initial State
Dane wstrzykiwane przez Blade przy renderowaniu:
- `$userCount` - liczba użytkowników (cache 1h)
- `$sessionCount` - liczba sesji (cache 1h)

Brak złożonego stanu Alpine.js - widok jest w 99% statyczny.

### Walidacja
**Brak walidacji** - widok nie zawiera formularzy (tylko linki do OAuth).

---

## 6. Obsługa Błędów i UI States

### Loading
Brak stanów ładowania (statyczny widok SSR).

### Error
Brak obsługi błędów API (brak żądań AJAX).

### Empty
Jeśli `$userCount` lub `$sessionCount` jest 0, wyświetl placeholder:
```blade
<span>
    <strong class="text-gray-900">{{ $userCount > 0 ? number_format($userCount) : 'Wielu' }}+</strong> użytkowników
</span>
```

---

## 7. Kroki Implementacji (Checklista)

### Krok 1: Backend (Routing i Kontroler)
- [ ] Utworzenie `WelcomeController.php` lub closure route w `web.php`
- [ ] Implementacja cache'owania statystyk (`stats:user_count`, `stats:session_count`)
- [ ] Konfiguracja middleware `guest` (redirect zalogowanych do `/dashboard`)
- [ ] Testowanie route: `php artisan route:list | grep home`

### Krok 2: Layout Guest
- [ ] Utworzenie `resources/views/layouts/guest.blade.php`
- [ ] Dodanie footer z linkami (Privacy Policy, Terms, Contact)
- [ ] Integracja Vite (`@vite(['resources/css/app.css', 'resources/js/app.js'])`)
- [ ] Weryfikacja responsywności footer (mobile vs desktop)

### Krok 3: Main View (welcome.blade.php)
- [ ] Utworzenie `resources/views/welcome.blade.php`
- [ ] Implementacja Hero Section z CTA button
- [ ] Implementacja Features Section (3 karty strategii)
- [ ] Implementacja FAQ Section z accordion
- [ ] Implementacja Final CTA Section
- [ ] Dodanie social proof badge z dynamicznymi licznikami

### Krok 4: Alpine Component (FAQ Accordion)
- [ ] Utworzenie `Alpine.data('faqAccordion')` w `app.js`
- [ ] Implementacja metody `toggle(index)`
- [ ] Testowanie animacji `x-collapse` (wymaga `@alpinejs/collapse` plugin)
- [ ] Weryfikacja dostępności (ARIA labels, keyboard navigation)

### Krok 5: Stylowanie Tailwind
- [ ] Weryfikacja kolorów gradientów (blue, purple, amber)
- [ ] Dostosowanie break-pointów (mobile-first)
- [ ] Hover states dla kart (transform, shadow)
- [ ] Weryfikacja kontrastu tekstu (WCAG AA)
- [ ] Testowanie na urządzeniach mobilnych (375px+)

### Krok 6: Google OAuth Integration
- [ ] Konfiguracja Laravel Socialite w `config/services.php`
- [ ] Utworzenie route `auth.google.redirect` → `Socialite::driver('google')->redirect()`
- [ ] Utworzenie route `auth.google.callback` → obsługa callback
- [ ] Testowanie flow OAuth (sandbox Google Cloud Console)

### Krok 7: SEO i Meta Tags
- [ ] Dodanie `<meta name="description">` (120-160 znaków)
- [ ] Dodanie Open Graph tags (og:title, og:description, og:image)
- [ ] Dodanie Twitter Card tags
- [ ] Weryfikacja structured data (JSON-LD dla Organization)
- [ ] Testowanie przez Google Rich Results Test

### Krok 8: Performance Optimization
- [ ] Lazy loading obrazów/ilustracji (jeśli dodane)
- [ ] Minifikacja CSS/JS przez Vite (production build)
- [ ] Testowanie Lighthouse Score (cel: 90+ Performance)
- [ ] Weryfikacja cache headers dla statycznych zasobów

### Krok 9: Testing
- [ ] Test jednostkowy: `WelcomeController::index()` zwraca view z danymi
- [ ] Test funkcjonalny: GET `/` zwraca status 200
- [ ] Test funkcjonalny: Zalogowany user przekierowany do `/dashboard`
- [ ] Test E2E: Kliknięcie CTA button przekierowuje do Google OAuth

### Krok 10: Accessibility Audit
- [ ] Weryfikacja semantic HTML (`<main>`, `<section>`, `<nav>`)
- [ ] Testowanie keyboard navigation (Tab, Enter)
- [ ] Weryfikacja ARIA labels dla accordion
- [ ] Testowanie przez screen reader (NVDA/VoiceOver)
- [ ] Uruchomienie axe DevTools (0 critical issues)

---

## 8. Zależności i Integracje

### Pakiety PHP
- `laravel/socialite` - Google OAuth integration

### Pakiety JavaScript
- `alpinejs` (core)
- `@alpinejs/collapse` - dla FAQ accordion

### Zewnętrzne Serwisy
- Google OAuth 2.0 (credentials z Google Cloud Console)

---

## 9. Kwestie Bezpieczeństwa

### CSRF Protection
Brak formularzy POST na landing page - nie dotyczy.

### Rate Limiting
Opcjonalnie: Throttle na route `/` (60 req/min) aby zapobiec scrapingowi statystyk.

### Content Security Policy
Dodać CSP header dla inline scripts (Vite nonce):
```php
// app/app/Http/Middleware/AddContentSecurityPolicy.php
$response->headers->set('Content-Security-Policy', "script-src 'self' 'nonce-{$nonce}'");
```

---

## 10. Metryki Sukcesu

| Metryka | Cel | Sposób Mierzenia |
|---------|-----|------------------|
| Conversion Rate (CTA Click) | > 15% | Google Analytics Event Tracking |
| Time on Page | > 45 sekund | Google Analytics |
| Bounce Rate | < 60% | Google Analytics |
| Mobile Traffic | > 50% | Google Analytics |
| Lighthouse Performance Score | > 90 | Chrome DevTools |
| Lighthouse Accessibility Score | 100 | Chrome DevTools |

---

**Status Dokumentu:** ✅ Gotowy do Implementacji
**Data Utworzenia:** 2026-01-17
**Priorytet:** P0 (Foundation)
**Szacowany Czas Implementacji:** 8-12 godzin
