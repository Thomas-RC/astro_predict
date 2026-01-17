# Plan Implementacji Widoku: Losowania (Lista)

## 1. Przegląd

Widok **Losowania (draws/index.blade.php)** to publiczna lista historycznych wyników losowań Multi Multi. Jest to widok **read-only** (tylko do odczytu), dostępny zarówno dla użytkowników niezalogowanych, jak i zalogowanych.

**Rola w systemie hybrydowym:**
- **Strategia renderowania:** Server-Side Rendering (SSR) z tradycyjną paginacją Laravel
- **Interaktywność:** Minimalna (MVP) - opcjonalne filtry w fazie P1
- **Layout:** Adaptacyjny - `layouts.app` dla zalogowanych, `layouts.guest` dla gości

**Priorytety:**
- **P0 (MVP):** Lista losowań z paginacją server-side
- **P1 (Future):** Filtry AJAX (data, slot czasowy)

---

## 2. Routing i Kontroler (Laravel)

### Route

**Plik:** `routes/web.php`

```php
Route::get('/draws', [DrawController::class, 'index'])
    ->name('draws.index');
```

**Właściwości:**
- **Middleware:** Brak (widok publiczny)
- **Nazwa:** `draws.index`
- **Metoda HTTP:** GET

---

### Controller

**Plik:** `app/app/Http/Controllers/DrawController.php`

**Metoda:** `index()`

```php
<?php

namespace App\Http\Controllers;

use App\Models\Draw;
use Illuminate\Http\Request;

class DrawController extends Controller
{
    public function index(Request $request)
    {
        // Walidacja parametrów query (opcjonalna dla P1)
        $validated = $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'time_slot' => 'nullable|in:afternoon,evening',
        ]);

        // Query builder
        $query = Draw::query()
            ->orderBy('draw_date', 'desc')
            ->orderBy('draw_time', 'desc');

        // Filtry (P1 - opcjonalne)
        if (!empty($validated['from'])) {
            $query->whereDate('draw_date', '>=', $validated['from']);
        }

        if (!empty($validated['to'])) {
            $query->whereDate('draw_date', '<=', $validated['to']);
        }

        if (!empty($validated['time_slot'])) {
            $query->where('time_slot', $validated['time_slot']);
        }

        // Paginacja (20 na stronę)
        $draws = $query->paginate(20)->withQueryString();

        // Najnowsze losowanie (sticky header)
        $latestDraw = Draw::latest('draw_date')
            ->latest('draw_time')
            ->first();

        return view('draws.index', [
            'draws' => $draws,
            'latestDraw' => $latestDraw,
            'filters' => $validated,
        ]);
    }
}
```

**Dane początkowe pobierane z DB:**
- `$draws` - kolekcja losowań z paginacją (LengthAwarePaginator)
- `$latestDraw` - najnowsze losowanie (Model Draw)
- `$filters` - aktualne parametry filtrów (array)

---

### View

**Plik:** `resources/views/draws/index.blade.php`

---

## 3. Struktura Komponentów (Blade & Alpine)

```
layouts.app / layouts.guest (Blade)
└── draws/index.blade.php (Blade SSR)
    ├── Latest Draw Sticky Banner (Blade Static)
    │   └── x-number-ball × 5 (Blade Component)
    │
    ├── Filters Section (P1 - Alpine.js Island)
    │   └── x-data="drawsFilter" (Alpine)
    │       ├── Date From Input (Blade)
    │       ├── Date To Input (Blade)
    │       └── Time Slot Select (Blade)
    │
    └── Draws List Container (Blade Static)
        ├── Draw Card / Row (Blade Loop @foreach)
        │   ├── Draw Date & Slot (Blade)
        │   └── x-number-ball × 5 (Blade Component)
        │
        └── Pagination Links (Blade)
            └── {{ $draws->links() }}
```

**Uwaga:** W MVP (P0) sekcja filtrów może być pominięta lub zaimplementowana jako tradycyjny formularz z pełnym przeładowaniem strony.

---

## 4. Szczegóły Implementacji Komponentów

### A. Widoki i Komponenty Blade

#### **draws/index.blade.php**

**Ścieżka:** `resources/views/draws/index.blade.php`

**Props/Zmienne:**
- `$draws` (LengthAwarePaginator) - kolekcja losowań
- `$latestDraw` (Draw|null) - najnowsze losowanie
- `$filters` (array) - parametry filtrów

**Rola:** Główny kontener widoku, renderowanie listy losowań i paginacji.

**Struktura (szkielet):**

```blade
@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-7xl">
    <!-- Page Header -->
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Historia Losowań</h1>
        <p class="text-gray-600 mt-2">
            Pełna historia losowań Multi Multi z wynikami.
        </p>
    </div>

    <!-- Latest Draw Banner (Sticky) -->
    @if($latestDraw)
        <x-latest-draw-banner :draw="$latestDraw" />
    @endif

    <!-- Filters Section (P1 - Opcjonalne) -->
    @include('draws.partials.filters')

    <!-- Draws List -->
    <div class="space-y-4 mt-6">
        @forelse($draws as $draw)
            <x-draw-card :draw="$draw" />
        @empty
            <div class="text-center py-12">
                <p class="text-gray-500 text-lg">Brak losowań spełniających kryteria.</p>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="mt-8">
        {{ $draws->links() }}
    </div>
</div>
@endsection
```

---

#### **x-draw-card** (Komponencik do reużycia)

**Ścieżka:** `resources/views/components/draw-card.blade.php`

**Props:**
- `$draw` (Draw) - model losowania

**Rola:** Karta pojedynczego losowania z datą, slotem i liczbami.

**Implementacja:**

```blade
@props(['draw'])

<div class="bg-white rounded-lg shadow-md border border-gray-200 p-6 hover:shadow-lg transition-shadow">
    <!-- Header: Date & Time Slot -->
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="text-lg font-semibold text-gray-900">
                {{ $draw->draw_date->format('d.m.Y') }}
            </h3>
            <p class="text-sm text-gray-600">
                @if($draw->time_slot === 'afternoon')
                    Popołudnie (14:00)
                @else
                    Wieczór (22:00)
                @endif
            </p>
        </div>

        <!-- Badge: Slot -->
        <span class="px-3 py-1 rounded-full text-sm font-medium
            {{ $draw->time_slot === 'afternoon' ? 'bg-yellow-100 text-yellow-700' : 'bg-indigo-100 text-indigo-700' }}">
            {{ $draw->time_slot === 'afternoon' ? '☀️ Popołudnie' : '🌙 Wieczór' }}
        </span>
    </div>

    <!-- Numbers -->
    <div class="flex flex-wrap gap-2">
        @foreach($draw->numbers as $number)
            <x-number-ball :number="$number" status="neutral" size="lg" />
        @endforeach
    </div>

    <!-- Metadata (Optional) -->
    <div class="mt-4 pt-4 border-t border-gray-200 text-xs text-gray-500">
        <span>Dodano: {{ $draw->created_at->diffForHumans() }}</span>
    </div>
</div>
```

---

#### **x-latest-draw-banner** (Sticky Banner)

**Ścieżka:** `resources/views/components/latest-draw-banner.blade.php`

**Props:**
- `$draw` (Draw) - najnowsze losowanie

**Rola:** Sticky banner z najnowszym losowaniem na górze strony.

**Implementacja:**

```blade
@props(['draw'])

<div class="sticky top-0 z-10 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-lg shadow-xl p-4 mb-6">
    <div class="flex items-center justify-between flex-wrap gap-4">
        <!-- Label -->
        <div>
            <p class="text-sm font-medium opacity-90">Najnowsze Losowanie</p>
            <p class="text-lg font-bold">
                {{ $draw->draw_date->format('d.m.Y') }}
                • {{ $draw->time_slot === 'afternoon' ? '14:00' : '22:00' }}
            </p>
        </div>

        <!-- Numbers -->
        <div class="flex gap-2">
            @foreach($draw->numbers as $number)
                <div class="w-12 h-12 bg-white text-blue-600 rounded-full flex items-center justify-center font-bold text-lg shadow-md">
                    {{ $number }}
                </div>
            @endforeach
        </div>
    </div>
</div>
```

---

#### **draws/partials/filters.blade.php** (P1 - Opcjonalne)

**Ścieżka:** `resources/views/draws/partials/filters.blade.php`

**Rola:** Formularz filtrów (tradycyjny submit lub AJAX w P1).

**Implementacja (Tradycyjna - P0):**

```blade
<div class="bg-white rounded-lg shadow-md p-4 mb-6">
    <form method="GET" action="{{ route('draws.index') }}" class="flex flex-wrap gap-4 items-end">
        <!-- Date From -->
        <div class="flex-1 min-w-[200px]">
            <label for="from" class="block text-sm font-medium text-gray-700 mb-1">
                Data od
            </label>
            <input type="date"
                   id="from"
                   name="from"
                   value="{{ request('from') }}"
                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>

        <!-- Date To -->
        <div class="flex-1 min-w-[200px]">
            <label for="to" class="block text-sm font-medium text-gray-700 mb-1">
                Data do
            </label>
            <input type="date"
                   id="to"
                   name="to"
                   value="{{ request('to') }}"
                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>

        <!-- Time Slot -->
        <div class="flex-1 min-w-[200px]">
            <label for="time_slot" class="block text-sm font-medium text-gray-700 mb-1">
                Slot czasowy
            </label>
            <select id="time_slot"
                    name="time_slot"
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">Wszystkie</option>
                <option value="afternoon" {{ request('time_slot') === 'afternoon' ? 'selected' : '' }}>
                    Popołudnie (14:00)
                </option>
                <option value="evening" {{ request('time_slot') === 'evening' ? 'selected' : '' }}>
                    Wieczór (22:00)
                </option>
            </select>
        </div>

        <!-- Actions -->
        <div class="flex gap-2">
            <button type="submit"
                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                Filtruj
            </button>

            @if(request()->anyFilled(['from', 'to', 'time_slot']))
                <a href="{{ route('draws.index') }}"
                   class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300">
                    Wyczyść
                </a>
            @endif
        </div>
    </form>
</div>
```

---

### B. Komponenty Alpine.js (Logic)

#### **P0 (MVP): BRAK**

W MVP (P0) widok działa w pełni na SSR bez Alpine.js. Paginacja i filtry są tradycyjne (full page reload).

---

#### **P1 (Future): drawsFilter** - AJAX Filters

**Plik:** `resources/js/components/drawsFilter.js`

**Struktura Danych (`x-data`):**

```javascript
Alpine.data('drawsFilter', () => ({
    // State
    from: '',
    to: '',
    timeSlot: '',
    loading: false,
    draws: [],
    pagination: {
        currentPage: 1,
        lastPage: 1,
        perPage: 20,
        total: 0
    },

    // Init
    init() {
        // Load initial state from URL params
        const params = new URLSearchParams(window.location.search);
        this.from = params.get('from') || '';
        this.to = params.get('to') || '';
        this.timeSlot = params.get('time_slot') || '';
    },

    // Computed
    get hasActiveFilters() {
        return this.from !== '' || this.to !== '' || this.timeSlot !== '';
    },

    // Methods
    async applyFilters() {
        this.loading = true;
        this.pagination.currentPage = 1; // Reset to page 1

        try {
            const params = new URLSearchParams();
            if (this.from) params.append('from', this.from);
            if (this.to) params.append('to', this.to);
            if (this.timeSlot) params.append('time_slot', this.timeSlot);
            params.append('page', this.pagination.currentPage);
            params.append('per_page', this.pagination.perPage);

            const response = await fetch(`/api/draws?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });

            if (!response.ok) {
                throw new Error('Nie udało się pobrać danych');
            }

            const data = await response.json();

            this.draws = data.data;
            this.pagination = data.meta;

            // Update URL without reload
            window.history.pushState({}, '', `?${params.toString()}`);

            // Success toast
            this.$dispatch('toast', {
                type: 'success',
                message: 'Filtry zastosowane'
            });

        } catch (error) {
            this.$dispatch('toast', {
                type: 'error',
                message: error.message
            });
        } finally {
            this.loading = false;
        }
    },

    clearFilters() {
        this.from = '';
        this.to = '';
        this.timeSlot = '';
        this.applyFilters();
    },

    async loadPage(page) {
        this.pagination.currentPage = page;
        await this.applyFilters();
    }
}));
```

**Interakcje API:**
- **Endpoint:** `GET /api/draws`
- **Query Params:** `from`, `to`, `time_slot`, `page`, `per_page`
- **Odpowiedź:** `DrawCollection` (zgodnie z API Plan sekcja 2.6)

**Persistence:** Brak (parametry przechowywane w URL query string).

---

## 5. Przepływ Danych i Walidacja

### Initial State

**P0 (MVP):**
- **Brak `@json()` injection** - wszystkie dane renderowane przez Blade
- Kontroler przekazuje `$draws`, `$latestDraw`, `$filters` bezpośrednio do widoku

**P1 (AJAX Filters):**
```blade
<div x-data="drawsFilter" x-init="draws = @json($draws->items()); pagination = @json($draws->toArray()['meta'])">
    <!-- Content -->
</div>
```

---

### Walidacja Frontend

**P0:** Brak (widok read-only)

**P1 (Filtry):**
- Walidacja formatów dat (HTML5 `type="date"`)
- Sprawdzenie: `to >= from` w Alpine.js przed wysłaniem

```javascript
get isDateRangeValid() {
    if (!this.from || !this.to) return true;
    return new Date(this.to) >= new Date(this.from);
}
```

---

### Walidacja Backend

**Kontroler (DrawController::index):**
```php
$validated = $request->validate([
    'from' => 'nullable|date',
    'to' => 'nullable|date|after_or_equal:from',
    'time_slot' => 'nullable|in:afternoon,evening',
]);
```

**Kod błędu:** 422 (jeśli walidacja nie przejdzie)

**Mapowanie na UI (P1):**
```javascript
if (response.status === 422) {
    const errors = await response.json();
    this.$dispatch('toast', {
        type: 'error',
        message: errors.message || 'Nieprawidłowe parametry filtrów'
    });
}
```

---

## 6. Obsługa Błędów i UI States

### Loading State

**P0 (MVP):** Brak (pełne przeładowanie strony - standardowy loader przeglądarki)

**P1 (AJAX):**
```blade
<div x-show="loading" class="space-y-4">
    <x-loading-skeleton type="card" />
    <x-loading-skeleton type="card" />
    <x-loading-skeleton type="card" />
</div>
```

---

### Error State

**P0:** Standardowe błędy Laravel (404, 500) - renderowane przez `resources/views/errors/*.blade.php`

**P1:** Toast notifications przez globalny store:
```javascript
this.$dispatch('toast', {
    type: 'error',
    message: 'Nie udało się załadować losowań'
});
```

---

### Empty State

```blade
@forelse($draws as $draw)
    <x-draw-card :draw="$draw" />
@empty
    <div class="text-center py-12">
        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
        <h3 class="mt-2 text-sm font-medium text-gray-900">Brak losowań</h3>
        <p class="mt-1 text-sm text-gray-500">
            @if(request()->anyFilled(['from', 'to', 'time_slot']))
                Nie znaleziono losowań spełniających podane kryteria.
            @else
                Historia losowań jest pusta.
            @endif
        </p>
    </div>
@endforelse
```

---

### Success State

**P1 (Po zastosowaniu filtrów):**
```javascript
this.$dispatch('toast', {
    type: 'success',
    message: `Znaleziono ${this.draws.length} losowań`
});
```

---

## 7. Kroki Implementacji (Checklista)

### Faza P0 (MVP) - SSR Only

#### Backend
- [ ] **[1]** Utworzenie modelu `Draw` (jeśli jeszcze nie istnieje)
  - [ ] Migracja tabeli `draws`
  - [ ] Definicja casts (`numbers` jako array/JSON)
  - [ ] Accessor dla `draw_date` (Carbon)

- [ ] **[2]** Utworzenie `DrawController`
  - [ ] Metoda `index()` z query builderem
  - [ ] Obsługa filtrów (walidacja)
  - [ ] Paginacja (20/strona)

- [ ] **[3]** Definicja route w `web.php`
  - [ ] `GET /draws` → `DrawController@index`
  - [ ] Nazwa: `draws.index`

#### Frontend
- [ ] **[4]** Utworzenie głównego widoku
  - [ ] `resources/views/draws/index.blade.php`
  - [ ] Wybór layoutu (`layouts.app` lub `layouts.guest`)
  - [ ] Sekcja header z tytułem

- [ ] **[5]** Implementacja komponentu `x-draw-card`
  - [ ] `resources/views/components/draw-card.blade.php`
  - [ ] Integracja z `x-number-ball`
  - [ ] Responsywność (mobile/desktop)

- [ ] **[6]** Implementacja `x-latest-draw-banner`
  - [ ] `resources/views/components/latest-draw-banner.blade.php`
  - [ ] Sticky positioning
  - [ ] Gradient styling

- [ ] **[7]** Implementacja sekcji filtrów (tradycyjny formularz)
  - [ ] `resources/views/draws/partials/filters.blade.php`
  - [ ] Formularz GET z parametrami
  - [ ] Przycisk "Wyczyść"

#### Styling & UI
- [ ] **[8]** Stylowanie Tailwind
  - [ ] Responsive grid/layout
  - [ ] Hover states
  - [ ] Focus states (accessibility)

- [ ] **[9]** Empty state
  - [ ] SVG icon
  - [ ] Komunikat z kontekstem (filtry vs brak danych)

- [ ] **[10]** Paginacja
  - [ ] Custom pagination view (opcjonalnie)
  - [ ] Stylowanie linków

#### Testing
- [ ] **[11]** Testy funkcjonalne
  - [ ] Test wyświetlania listy losowań
  - [ ] Test filtrów (query params)
  - [ ] Test paginacji
  - [ ] Test empty state

- [ ] **[12]** Accessibility audit
  - [ ] Semantic HTML
  - [ ] Keyboard navigation
  - [ ] Screen reader labels

---

### Faza P1 (Future) - AJAX Filters

#### Backend
- [ ] **[13]** API Resource dla losowań
  - [ ] `DrawResource`
  - [ ] `DrawCollection`
  - [ ] Dodanie endpoint `GET /api/draws` do `api.php`

- [ ] **[14]** Rate limiting
  - [ ] Throttle middleware (60/min)

#### Frontend
- [ ] **[15]** Alpine.js component
  - [ ] `resources/js/components/drawsFilter.js`
  - [ ] Metody: `applyFilters()`, `clearFilters()`, `loadPage()`
  - [ ] Rejestracja w `app.js`

- [ ] **[16]** Refaktoring widoku Blade
  - [ ] Dodanie `x-data="drawsFilter"`
  - [ ] Template dla wyników AJAX (loop w Alpine)
  - [ ] Loading skeletons

- [ ] **[17]** Integracja API
  - [ ] Fetch wrapper
  - [ ] Obsługa błędów (toasty)
  - [ ] Update URL (history.pushState)

#### Testing
- [ ] **[18]** Testy E2E
  - [ ] Test filtrów AJAX
  - [ ] Test paginacji AJAX
  - [ ] Test error handling

---

## 8. Notatki Implementacyjne

### Responsywność

**Mobile (< 640px):**
- Stack cards (1 kolumna)
- Sticky banner zoptymalizowany (mniejsze liczby)
- Filtry full-width

**Tablet (640px - 1024px):**
- 2 kolumny grid (opcjonalnie)
- Horizontal filters layout

**Desktop (> 1024px):**
- 2-3 kolumny grid (opcjonalnie)
- Sticky sidebar z filtrami (P1)

---

### Accessibility

- [ ] ARIA labels dla liczb (`aria-label="Liczba 12"`)
- [ ] Role dla paginacji (`role="navigation"`)
- [ ] Focus indicators (Tailwind `focus:ring`)
- [ ] Skip links (jeśli brak nawigacji)

---

### Performance

- [ ] Eager loading relacji (jeśli dodamy)
- [ ] Cache najnowszego losowania (5 min)
- [ ] Lazy loading obrazów (jeśli dodamy grafikę)
- [ ] Pagination query optimization (index na `draw_date`, `draw_time`)

---

### SEO (dla widoku publicznego)

```blade
@section('meta')
    <meta name="description" content="Historia losowań Multi Multi - wyniki, statystyki i analiza.">
    <meta name="keywords" content="multi multi, losowania, wyniki, loteria">
    <link rel="canonical" href="{{ route('draws.index') }}">
@endsection
```

---

**Status Dokumentu:** ✅ Gotowy do implementacji
**Priorytet:** P0 (MVP) - podstawowa wersja SSR
**Data Utworzenia:** 2026-01-17
**Wersja:** 1.0
