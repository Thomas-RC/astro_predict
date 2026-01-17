# Plan Implementacji Widoku: Statystyki (Dashboard)

## 1. Przegląd

Widok Statystyk to **dashboard prezentujący zagregowane metryki** skuteczności strategii generowania liczb dla zalogowanego użytkownika. Jest to widok **głównie statyczny** z danymi renderowanymi przez Laravel Blade przy pierwszym załadowaniu strony.

**Rola w systemie hybrydowym:**
- **Server-Side Rendering (SSR):** Wszystkie dane statystyczne są pobierane i renderowane przez kontroler Laravel
- **Brak AJAX:** Dane nie są ładowane asynchronicznie (cache 5 minut w kontrolerze)
- **Minimalna interaktywność:** Alpine.js używany tylko do opcjonalnych animacji wejścia i przyszłych wykresów (P2)

**User Story:** US-014 (PRD linia 293-304)
> "Jako gracz chcę zobaczyć podsumowanie skuteczności moich strategii, aby ocenić które podejście działa najlepiej."

**Priorytety:**
- **P0:** Overview cards, breakdown strategii (tabela/karty)
- **P2:** Wykres trendu skuteczności w czasie

---

## 2. Routing i Kontroler (Laravel)

### Route

**Plik:** `routes/web.php`

```php
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/stats', [StatsController::class, 'index'])
        ->name('stats.index');
});
```

**Middleware:**
- `auth:sanctum` - wymaga zalogowania
- Brak wymogu `verified.birthdate` - statystyki dostępne niezależnie od onboardingu

**Nazwa:** `stats.index`

---

### Controller

**Plik:** `app/app/Http/Controllers/StatsController.php`

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class StatsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Cache statystyk na 5 minut
        $stats = Cache::remember(
            "user_stats_{$user->id}",
            now()->addMinutes(5),
            fn() => $this->calculateUserStats($user)
        );

        return view('stats', [
            'stats' => $stats,
            'user' => $user,
        ]);
    }

    private function calculateUserStats($user): array
    {
        // Pobranie sesji użytkownika
        $sessions = $user->predictionSessions()
            ->with('coupons')
            ->get();

        $totalSessions = $sessions->count();
        $totalCoupons = $sessions->sum(fn($s) => $s->coupons->count());

        // Agregacja per strategia
        $byStrategy = [];
        foreach (['core', 'shadow', 'astro'] as $strategy) {
            $coupons = $sessions->flatMap->coupons
                ->where('strategy', $strategy);

            $couponCount = $coupons->count();
            $hits = [
                'hit_3' => $coupons->where('status', 'hit_3')->count(),
                'hit_4' => $coupons->where('status', 'hit_4')->count(),
                'hit_5' => $coupons->where('status', 'hit_5')->count(),
            ];
            $totalHits = array_sum($hits);
            $hitRate = $couponCount > 0 ? $totalHits / $couponCount : 0;

            $byStrategy[$strategy] = [
                'coupon_count' => $couponCount,
                'hits' => $hits,
                'hit_rate' => $hitRate,
            ];
        }

        // Okres danych
        $firstSession = $sessions->sortBy('created_at')->first();
        $lastSession = $sessions->sortByDesc('created_at')->first();

        return [
            'total_sessions' => $totalSessions,
            'total_coupons' => $totalCoupons,
            'by_strategy' => $byStrategy,
            'period' => [
                'from' => $firstSession?->created_at->toDateString(),
                'to' => $lastSession?->created_at->toDateString(),
            ],
        ];
    }
}
```

**Dane początkowe:**
- `$stats` - tablica zagregowanych statystyk
- `$user` - model użytkownika (dla nawigacji)

---

### View

**Plik:** `resources/views/stats.blade.php`

---

## 3. Struktura Komponentów (Blade & Alpine)

```
Main Layout (layouts.app)
└── Toast Container (x-toast-container) [Alpine Store]
└── Top Navigation (x-navigation.top-nav) [Blade]
└── Main Content Container
    ├── Header Section [Blade - Static]
    │   ├── Page Title
    │   └── Period Badge
    ├── Overview Cards Grid [Blade - Static]
    │   ├── Total Sessions Card (x-stat-card)
    │   ├── Total Coupons Card (x-stat-card)
    │   └── Total Hits Card (x-stat-card)
    └── Strategy Breakdown Section [Blade - Static]
        ├── Section Header
        └── Strategy Cards Grid
            ├── CORE Strategy Card (x-strategy-breakdown)
            ├── SHADOW Strategy Card (x-strategy-breakdown)
            └── ASTRO Strategy Card (x-strategy-breakdown)
└── Bottom Navigation (x-navigation.bottom-nav) [Blade - Mobile]
```

**Brak głównego komponentu Alpine.js** - widok jest statyczny. Opcjonalnie w przyszłości (P2) może zostać dodany komponent `statsChart` dla wykresu trendu.

---

## 4. Szczegóły Implementacji Komponentów

### A. Widoki i Komponenty Blade

#### **stats.blade.php**

**Ścieżka:** `resources/views/stats.blade.php`

**Props/Zmienne:**
- `$stats` (array) - zagregowane statystyki z kontrolera
- `$user` (User) - model użytkownika

**Rola:** Główny kontener widoku, renderowanie struktury strony z sekcjami Overview i Strategy Breakdown.

**Implementacja:**

```blade
@extends('layouts.app')

@section('content')
<div class="space-y-8">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Statystyki</h1>
            <p class="mt-1 text-sm text-gray-600">
                Podsumowanie skuteczności Twoich strategii
            </p>
        </div>

        @if($stats['period']['from'])
            <div class="px-3 py-1 bg-blue-100 text-blue-700 rounded-lg text-sm font-medium">
                {{ \Carbon\Carbon::parse($stats['period']['from'])->format('d.m.Y') }}
                -
                {{ \Carbon\Carbon::parse($stats['period']['to'])->format('d.m.Y') }}
            </div>
        @endif
    </div>

    {{-- Overview Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <x-stat-card
            label="Sesje"
            :value="$stats['total_sessions']"
            icon="📊"
            color="blue"
        />

        <x-stat-card
            label="Kupony"
            :value="$stats['total_coupons']"
            icon="🎫"
            color="purple"
        />

        <x-stat-card
            label="Trafienia"
            :value="array_sum(array_column($stats['by_strategy'], 'hits')) ?? 0"
            icon="🎯"
            color="green"
        />
    </div>

    {{-- Strategy Breakdown --}}
    <div class="space-y-4">
        <h2 class="text-xl font-bold text-gray-900">
            Skuteczność per strategia
        </h2>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <x-strategy-breakdown
                strategy="core"
                :data="$stats['by_strategy']['core']"
            />

            <x-strategy-breakdown
                strategy="shadow"
                :data="$stats['by_strategy']['shadow']"
            />

            <x-strategy-breakdown
                strategy="astro"
                :data="$stats['by_strategy']['astro']"
            />
        </div>
    </div>

    {{-- Empty State --}}
    @if($stats['total_sessions'] === 0)
        <div class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900">Brak statystyk</h3>
            <p class="mt-1 text-sm text-gray-500">
                Wygeneruj swoją pierwszą strategię, aby zobaczyć statystyki.
            </p>
            <div class="mt-6">
                <a href="{{ route('dashboard') }}"
                   class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    Generuj strategię
                </a>
            </div>
        </div>
    @endif
</div>
@endsection
```

---

#### **components/stat-card.blade.php**

**Ścieżka:** `resources/views/components/stat-card.blade.php`

**Props:**
- `label` (string) - etykieta metryki (np. "Sesje")
- `value` (int) - wartość liczbowa
- `icon` (string) - emoji/ikona
- `color` (string) - kolor akcentu: 'blue', 'purple', 'green', 'amber'

**Rola:** Reużywalny komponent karty statystyki (overview card).

**Implementacja:**

```blade
@props([
    'label',
    'value',
    'icon' => '📊',
    'color' => 'blue'
])

@php
$colorClasses = [
    'blue' => 'bg-blue-50 text-blue-600',
    'purple' => 'bg-purple-50 text-purple-600',
    'green' => 'bg-green-50 text-green-600',
    'amber' => 'bg-amber-50 text-amber-600',
];
@endphp

<div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-{{ $color }}-500">
    <div class="flex items-center justify-between">
        <div>
            <p class="text-sm font-medium text-gray-600">{{ $label }}</p>
            <p class="mt-2 text-3xl font-bold text-gray-900">
                {{ number_format($value, 0, ',', ' ') }}
            </p>
        </div>
        <div class="flex-shrink-0">
            <span class="inline-flex items-center justify-center w-12 h-12 rounded-full {{ $colorClasses[$color] }} text-2xl">
                {{ $icon }}
            </span>
        </div>
    </div>
</div>
```

---

#### **components/strategy-breakdown.blade.php**

**Ścieżka:** `resources/views/components/strategy-breakdown.blade.php`

**Props:**
- `strategy` (string) - 'core', 'shadow', 'astro'
- `data` (array) - tablica z kluczami: `coupon_count`, `hits`, `hit_rate`

**Rola:** Komponent karty z breakdown statystyk dla konkretnej strategii.

**Implementacja:**

```blade
@props([
    'strategy',
    'data'
])

@php
$strategyConfig = [
    'core' => [
        'name' => 'CORE',
        'color' => 'blue',
        'icon' => '🎯',
        'borderClass' => 'border-l-blue-600',
        'bgClass' => 'bg-blue-50',
        'textClass' => 'text-blue-600',
    ],
    'shadow' => [
        'name' => 'SHADOW',
        'color' => 'purple',
        'icon' => '🌙',
        'borderClass' => 'border-l-purple-600',
        'bgClass' => 'bg-purple-50',
        'textClass' => 'text-purple-600',
    ],
    'astro' => [
        'name' => 'ASTRO',
        'color' => 'amber',
        'icon' => '✨',
        'borderClass' => 'border-l-amber-500',
        'bgClass' => 'bg-amber-50',
        'textClass' => 'text-amber-600',
    ],
];

$config = $strategyConfig[$strategy];
$hitRatePercent = number_format($data['hit_rate'] * 100, 2);
@endphp

<div class="bg-white rounded-lg shadow-md border-l-4 {{ $config['borderClass'] }} p-6">
    {{-- Header --}}
    <div class="flex items-center space-x-2 mb-4">
        <span class="text-2xl">{{ $config['icon'] }}</span>
        <h3 class="text-lg font-bold text-gray-900">{{ $config['name'] }}</h3>
    </div>

    {{-- Stats Grid --}}
    <div class="space-y-3">
        {{-- Total Coupons --}}
        <div class="flex items-center justify-between">
            <span class="text-sm text-gray-600">Kupony:</span>
            <span class="text-sm font-semibold text-gray-900">
                {{ number_format($data['coupon_count'], 0, ',', ' ') }}
            </span>
        </div>

        {{-- Hit Rate --}}
        <div class="flex items-center justify-between">
            <span class="text-sm text-gray-600">Skuteczność:</span>
            <span class="text-sm font-semibold {{ $config['textClass'] }}">
                {{ $hitRatePercent }}%
            </span>
        </div>

        {{-- Hits Breakdown --}}
        <div class="pt-3 border-t border-gray-200 space-y-2">
            <div class="flex items-center justify-between text-xs">
                <span class="text-gray-500">Trafienia 3/5:</span>
                <span class="font-medium text-gray-700">{{ $data['hits']['hit_3'] }}</span>
            </div>
            <div class="flex items-center justify-between text-xs">
                <span class="text-gray-500">Trafienia 4/5:</span>
                <span class="font-medium text-gray-700">{{ $data['hits']['hit_4'] }}</span>
            </div>
            <div class="flex items-center justify-between text-xs">
                <span class="text-gray-500">Trafienia 5/5:</span>
                <span class="font-medium text-green-600 font-bold">{{ $data['hits']['hit_5'] }}</span>
            </div>
        </div>
    </div>

    {{-- Progress Bar (Visual Hit Rate) --}}
    <div class="mt-4">
        <div class="w-full bg-gray-200 rounded-full h-2">
            <div class="h-2 rounded-full {{ $config['bgClass'] }} transition-all duration-500"
                 style="width: {{ min($hitRatePercent, 100) }}%"></div>
        </div>
    </div>
</div>
```

---

### B. Komponenty Alpine.js (Logic)

**Brak dedykowanego komponentu Alpine.js dla widoku statystyk w fazie MVP (P0).**

Widok jest całkowicie statyczny z danymi renderowanymi przez Blade.

**Opcjonalnie (P2) - Komponent dla wykresów:**

**Nazwa:** `statsChart`

**Plik:** `resources/js/components/statsChart.js`

**Struktura Danych (`x-data`):**
```javascript
Alpine.data('statsChart', (chartData) => ({
    chart: null,

    init() {
        // Inicjalizacja Chart.js lub innej biblioteki wykresów
        this.renderChart();
    },

    renderChart() {
        const ctx = this.$refs.canvas.getContext('2d');
        this.chart = new Chart(ctx, {
            type: 'line',
            data: chartData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
            }
        });
    },

    destroy() {
        if (this.chart) {
            this.chart.destroy();
        }
    }
}))
```

**Użycie w Blade (przyszłość P2):**
```blade
<div x-data="statsChart(@json($chartData))" x-init="init()">
    <canvas x-ref="canvas" class="w-full h-64"></canvas>
</div>
```

---

## 5. Przepływ Danych i Walidacja

### Initial State

**Dane wstrzykiwane przez Blade:**

Wszystkie dane są renderowane bezpośrednio w szablonie Blade, **bez użycia `@json()`** dla Alpine.js (widok statyczny).

```blade
{{-- Przykład dostępu do danych w Blade --}}
{{ $stats['total_sessions'] }}
{{ $stats['by_strategy']['core']['hit_rate'] }}
```

**Dane z kontrolera:**
- `$stats['total_sessions']` (int)
- `$stats['total_coupons']` (int)
- `$stats['by_strategy']` (array) - struktura:
  ```php
  [
      'core' => [
          'coupon_count' => 192,
          'hits' => ['hit_3' => 15, 'hit_4' => 2, 'hit_5' => 0],
          'hit_rate' => 0.0885
      ],
      // ... shadow, astro
  ]
  ```
- `$stats['period']['from']` (string|null) - data początku
- `$stats['period']['to']` (string|null) - data końca

---

### Walidacja Frontend

**Brak walidacji** - widok tylko do odczytu.

Opcjonalnie w przyszłości (P2) dla filtrów czasowych:
- Daty "od" i "do" - walidacja formatu i relacji (od <= do)
- Implementacja w Alpine.js

---

### Walidacja Backend

**Brak walidacji** - brak formularzy i żądań modyfikujących dane.

---

## 6. Obsługa Błędów i UI States

### Loading

**Brak stanu ładowania** - dane są renderowane synchronicznie przez kontroler przy pierwszym załadowaniu strony.

Opcjonalnie w przyszłości (P2) dla AJAX reload:
- Skeleton screens dla kart statystyk
- Spinner w prawym górnym rogu

---

### Error

**Scenariusz 1: Błąd cache/bazy danych**

Obsługa w kontrolerze:
```php
try {
    $stats = $this->calculateUserStats($user);
} catch (\Exception $e) {
    Log::error('Stats calculation failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);

    return view('stats', [
        'stats' => $this->getEmptyStats(),
        'error' => 'Nie udało się załadować statystyk. Spróbuj ponownie później.',
    ]);
}
```

Wyświetlenie w Blade:
```blade
@if(isset($error))
    <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6" role="alert">
        <div class="flex">
            <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" />
                </svg>
            </div>
            <div class="ml-3">
                <p class="text-sm text-red-700">{{ $error }}</p>
            </div>
        </div>
    </div>
@endif
```

---

### Empty State

**Scenariusz: Użytkownik nie ma jeszcze żadnych sesji**

Renderowane w sekcji głównej widoku (już pokazane w `stats.blade.php` powyżej):

```blade
@if($stats['total_sessions'] === 0)
    <div class="text-center py-12">
        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
        </svg>
        <h3 class="mt-2 text-sm font-medium text-gray-900">Brak statystyk</h3>
        <p class="mt-1 text-sm text-gray-500">
            Wygeneruj swoją pierwszą strategię, aby zobaczyć statystyki.
        </p>
        <div class="mt-6">
            <a href="{{ route('dashboard') }}"
               class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                Generuj strategię
            </a>
        </div>
    </div>
@endif
```

---

### Success State

**Stan domyślny** - dane wyświetlone poprawnie w kartach i breakdown strategii.

---

## 7. Kroki Implementacji (Checklista)

### Faza 1: Backend Foundation

- [ ] **1.1** Utworzenie kontrolera `StatsController.php`
  - Metoda `index()`
  - Prywatna metoda `calculateUserStats($user)`
  - Cache 5 minut (`Cache::remember()`)

- [ ] **1.2** Definicja route w `web.php`
  - `GET /stats` → `StatsController@index`
  - Middleware: `auth:sanctum`
  - Nazwa: `stats.index`

- [ ] **1.3** Testowanie logiki agregacji
  - Unit test dla `calculateUserStats()`
  - Testowanie cache'owania
  - Edge case: użytkownik bez sesji

---

### Faza 2: Komponenty Blade

- [ ] **2.1** Utworzenie głównego widoku `stats.blade.php`
  - Extends `layouts.app`
  - Header z tytułem i okresem
  - Sekcja Overview Cards
  - Sekcja Strategy Breakdown
  - Empty state

- [ ] **2.2** Komponent `stat-card.blade.php`
  - Props: `label`, `value`, `icon`, `color`
  - Responsive design (mobile-first)
  - Animacja wejścia (opcjonalnie)

- [ ] **2.3** Komponent `strategy-breakdown.blade.php`
  - Props: `strategy`, `data`
  - Mapowanie kolorów strategii
  - Progress bar skuteczności
  - Breakdown trafień (3/5, 4/5, 5/5)

---

### Faza 3: Stylowanie Tailwind

- [ ] **3.1** Responsywność mobile-first
  - Grid 1 kolumna (mobile)
  - Grid 3 kolumny (desktop)
  - Padding i spacing

- [ ] **3.2** Kolory i border
  - Border-left dla kart strategii
  - Progress bar kolorystyka
  - Hover states (opcjonalnie)

- [ ] **3.3** Typography
  - Hierarchia nagłówków
  - Rozmiary czcionek
  - Line-height dla czytelności

---

### Faza 4: Integracja i Testowanie

- [ ] **4.1** Test integracyjny kontroler + widok
  - Dane renderowane poprawnie
  - Cache działa
  - Empty state wyświetla się

- [ ] **4.2** Test responsywności
  - Chrome DevTools (375px - 1920px)
  - Rzeczywiste urządzenia mobilne
  - Tablet landscape/portrait

- [ ] **4.3** Accessibility audit
  - Kontrast kolorów (WCAG AA)
  - Semantic HTML
  - Screen reader compatibility

- [ ] **4.4** Performance check
  - Lighthouse score
  - Czas renderowania Blade
  - Cache hit rate

---

### Faza 5: Dokumentacja i Cleanup

- [ ] **5.1** Komentarze w kontrolerze
  - PHPDoc dla metod
  - Wyjaśnienie logiki agregacji

- [ ] **5.2** Dokumentacja komponentów
  - Props w komentarzach Blade
  - Przykłady użycia

- [ ] **5.3** Aktualizacja nawigacji
  - Link "Statystyki" aktywny w menu
  - Bottom nav (mobile) highlight

---

## 8. Optymalizacje i Uwagi

### Cache Strategy

**Unieważnienie cache:**
- Automatycznie po 5 minutach (TTL)
- Manualnie przy utworzeniu nowej sesji:
  ```php
  // W PredictionSessionController@store
  Cache::forget("user_stats_{$user->id}");
  ```

**Cache warming (opcjonalnie):**
```php
// W cron job
$schedule->call(function () {
    User::chunk(100, function ($users) {
        foreach ($users as $user) {
            Cache::put(
                "user_stats_{$user->id}",
                app(StatsController::class)->calculateUserStats($user),
                now()->addMinutes(5)
            );
        }
    });
})->daily();
```

---

### Database Query Optimization

**N+1 Problem Prevention:**
```php
$sessions = $user->predictionSessions()
    ->with('coupons') // Eager loading
    ->get();
```

**Opcjonalna agregacja w DB (zamiast PHP):**
```php
$byStrategy = DB::table('coupons')
    ->join('prediction_sessions', 'coupons.session_id', '=', 'prediction_sessions.id')
    ->where('prediction_sessions.user_id', $user->id)
    ->select('coupons.strategy', DB::raw('COUNT(*) as count'))
    ->groupBy('coupons.strategy')
    ->get();
```

---

### Przyszłe Rozszerzenia (P2)

**Wykres trendu skuteczności:**
- Biblioteka: Chart.js lub ApexCharts
- Dane: skuteczność per tydzień/miesiąc
- Komponent Alpine: `statsChart`

**Filtry czasowe:**
- Dropdown: "Ostatni tydzień", "Ostatni miesiąc", "Cały czas"
- AJAX reload danych
- Query params dla deep linking

**Porównanie z globalną średnią:**
- Endpoint: `GET /api/stats/global`
- Wyświetlenie badge "Lepszy niż 68% użytkowników"

---

## 9. Zgodność z Architekturą

### UI Plan (sekcja 2.7)

✅ Typ: Statyczny (dane renderowane przez Blade)
✅ Komponenty Alpine: Minimalne (brak dla MVP)
✅ Kluczowe elementy: Overview cards, per-strategy breakdown
✅ Layout: `layouts.app`
✅ Note: Cache 5 minut

---

### API Plan (sekcja 2.4)

✅ Endpoint: `GET /api/stats` używany przez kontroler (nie AJAX)
✅ Struktura odpowiedzi: Zgodna z Resource
✅ Autentykacja: Wymagana

---

### Tech Stack

✅ Laravel 11 + PHP 8.3
✅ Blade + Tailwind CSS
✅ Alpine.js (minimalne użycie w MVP)
✅ MySQL cache strategy

---

## 10. Metryki Sukcesu

| Metryka | Cel | Sposób pomiaru |
|---------|-----|----------------|
| Czas renderowania | < 500ms | Laravel Debugbar |
| Cache hit rate | > 90% | Monitoring cache |
| Lighthouse Performance | > 90 | Chrome DevTools |
| Mobile usability | 100% | Lighthouse Mobile |
| WCAG Contrast | Level AA | axe DevTools |

---

**Status Dokumentu:** ✅ Kompletny - Gotowy do implementacji
**Priorytet:** P0 (MVP)
**Szacowany czas implementacji:** 6-8 godzin
**Zależności:** Komponenty base (layouts, navigation, stat-card)
**Data utworzenia:** 2026-01-17
**Autor:** Senior Fullstack Developer (TALL Stack)
