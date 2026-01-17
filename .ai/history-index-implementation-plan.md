# Plan Implementacji Widoku: Historia Sesji (Lista)

## 1. Przegląd

Widok **Historia Sesji** (`history/index.blade.php`) prezentuje użytkownikowi paginowaną listę wszystkich jego wygenerowanych sesji predykcji liczb loteryjnych. Widok wykorzystuje wzorzec **Islands of Interactivity** - strukturę renderuje Blade (SSR), ale dane są ładowane asynchronicznie przez Alpine.js (AJAX).

**Kluczowe cechy:**
- **Pełne ładowanie klienta (Client-Side Data Fetching):** Blade renderuje pustą strukturę, Alpine.js ładuje dane przez API w `init()`
- **Lazy Loading:** Użytkownik może ładować kolejne strony (infinite scroll lub przycisk "Załaduj więcej")
- **Interaktywne usuwanie:** Modal potwierdzenia + AJAX DELETE + animowane usunięcie z listy
- **Responsywność:** Karty układają się w grid (1 kolumna mobile, 2-3 desktop)

**Rola w systemie:**
- Punkt wejścia do przeglądania historii strategii
- Link do szczegółów sesji (`/history/{id}`)
- Możliwość usuwania niechcianych sesji

---

## 2. Routing i Kontroler (Laravel)

### Route

**Plik:** `routes/web.php`

```php
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/history', [HistoryController::class, 'index'])->name('history.index');
});
```

**Middleware:**
- `auth:sanctum` - Wymaga zalogowania (sesja Sanctum)
- BRAK `verified.birthdate` - nie jest wymagane dla przeglądania historii

**Nazwa:** `history.index` (do użycia w linkach: `route('history.index')`)

---

### Controller

**Plik:** `app/app/Http/Controllers/HistoryController.php`

```php
<?php

namespace App\Http\Controllers;

class HistoryController extends Controller
{
    public function index()
    {
        // BRAK pobierania danych z DB - wszystko przez AJAX w Alpine.js
        return view('history.index', [
            'title' => 'Historia Sesji',
        ]);
    }
}
```

**Logika:**
- **Minimalistyczna:** Kontroler tylko renderuje pusty widok
- **Dane:** Pobierane przez Alpine.js z API endpoint `GET /api/sessions`
- **SEO:** Tytuł strony przekazany do layoutu

**Powód takiego podejścia:**
- Paginacja po stronie klienta (łatwiejszy lazy load)
- Unikanie duplikacji logiki (API już zwraca paginowane dane)
- Lepsza responsywność (brak pełnego przeładowania przy zmianie strony)

---

### View

**Plik:** `resources/views/history/index.blade.php`

---

## 3. Struktura Komponentów (Blade & Alpine)

```
layouts.app (Blade SSR)
└── history/index.blade.php (Blade Container)
    ├── Page Header (Blade Static)
    │   ├── Tytuł "Historia Sesji"
    │   └── Link do generatora (opcjonalnie)
    │
    └── History Container (Alpine x-data="sessionHistory")
        ├── Loading State (x-show="loading && sessions.length === 0")
        │   └── <x-loading-skeleton type="card" /> × 3
        │
        ├── Empty State (x-show="!loading && sessions.length === 0")
        │   ├── Icon
        │   ├── Komunikat "Brak sesji"
        │   └── CTA Link do /dashboard
        │
        ├── Sessions Grid (x-show="sessions.length > 0")
        │   └── Session Cards (x-for="session in sessions")
        │       ├── Data utworzenia
        │       ├── Budżet
        │       ├── Liczba kuponów
        │       ├── Badge statusu trafień
        │       ├── Przycisk "Szczegóły" (link do /history/{id})
        │       └── Przycisk "Usuń" (@click="openDeleteModal(session)")
        │
        ├── Pagination Controls (x-show="currentPage < lastPage")
        │   ├── Przycisk "Załaduj więcej" (@click="loadMore()")
        │   └── Loading Spinner (x-show="loading")
        │
        └── Delete Modal (<x-modal>)
            ├── Nagłówek "Potwierdź usunięcie"
            ├── Treść "Czy na pewno chcesz usunąć tę sesję?"
            ├── Przycisk "Anuluj" (@click="closeDeleteModal()")
            └── Przycisk "Usuń" (@click="confirmDelete()")
```

---

## 4. Szczegóły Implementacji Komponentów

### A. Widoki i Komponenty Blade

#### **1. Główny Widok: `history/index.blade.php`**

**Ścieżka:** `resources/views/history/index.blade.php`

**Props/Zmienne:**
- `$title` (string) - Tytuł strony przekazany z kontrolera

**Rola:**
- Renderuje strukturę kontenera
- Definiuje Alpine.js component przez `x-data="sessionHistory"`
- Zawiera wszystkie stany UI (loading, empty, grid, modal)

**Szkielet:**

```blade
@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    {{-- Page Header --}}
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Historia Sesji</h1>
        <p class="mt-2 text-sm text-gray-600">
            Przeglądaj swoje wygenerowane strategie i sprawdzaj trafienia.
        </p>
    </div>

    {{-- History Container (Alpine Component) --}}
    <div x-data="sessionHistory">
        {{-- Loading State (Initial) --}}
        <div x-show="loading && sessions.length === 0" class="space-y-4">
            <x-loading-skeleton type="card" />
            <x-loading-skeleton type="card" />
            <x-loading-skeleton type="card" />
        </div>

        {{-- Empty State --}}
        <div x-show="!loading && sessions.length === 0"
             x-transition
             class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900">Brak sesji</h3>
            <p class="mt-1 text-sm text-gray-500">Rozpocznij od wygenerowania swojej pierwszej strategii.</p>
            <div class="mt-6">
                <a href="{{ route('dashboard') }}"
                   class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                    Generuj strategię
                </a>
            </div>
        </div>

        {{-- Sessions Grid --}}
        <div x-show="sessions.length > 0"
             x-transition
             class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

            <template x-for="session in sessions" :key="session.id">
                {{-- Session Card (inline component) --}}
                <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition-shadow">
                    {{-- Header --}}
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <p class="text-xs text-gray-500" x-text="formatDate(session.created_at)"></p>
                            <p class="text-lg font-semibold text-gray-900 mt-1" x-text="`${session.budget} PLN`"></p>
                        </div>
                        <span class="px-2 py-1 text-xs font-medium rounded"
                              :class="{
                                  'bg-gray-100 text-gray-700': session.status === 'pending',
                                  'bg-green-100 text-green-700': session.status === 'verified' && session.hit_summary.total_hits > 0,
                                  'bg-red-100 text-red-700': session.status === 'verified' && session.hit_summary.total_hits === 0
                              }"
                              x-text="getStatusLabel(session)">
                        </span>
                    </div>

                    {{-- Stats --}}
                    <div class="space-y-2 mb-4">
                        <div class="flex items-center text-sm text-gray-600">
                            <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/>
                                <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z"/>
                            </svg>
                            <span x-text="`${session.coupon_count} kuponów`"></span>
                        </div>

                        <div x-show="session.status === 'verified'" class="flex items-center text-sm text-gray-600">
                            <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span x-text="`${session.hit_summary.total_hits} trafień`"></span>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="flex items-center space-x-2">
                        <a :href="`/history/${session.id}`"
                           class="flex-1 text-center px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-md hover:bg-blue-700">
                            Szczegóły
                        </a>
                        <button @click="openDeleteModal(session)"
                                class="px-4 py-2 bg-red-100 text-red-700 text-sm font-medium rounded-md hover:bg-red-200">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </template>
        </div>

        {{-- Pagination --}}
        <div x-show="sessions.length > 0 && currentPage < lastPage"
             class="mt-8 text-center">
            <button @click="loadMore()"
                    :disabled="loading"
                    class="inline-flex items-center px-6 py-3 border border-transparent text-base font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">
                <span x-show="!loading">Załaduj więcej</span>
                <span x-show="loading" class="flex items-center">
                    <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Ładowanie...
                </span>
            </button>
        </div>

        {{-- Delete Modal --}}
        <x-modal name="delete-session" title="Potwierdź usunięcie" max-width="md">
            <p class="text-sm text-gray-600">
                Czy na pewno chcesz usunąć tę sesję? Ta operacja jest nieodwracalna.
            </p>

            <x-slot:footer>
                <button @click="closeDeleteModal()"
                        type="button"
                        class="px-4 py-2 bg-white border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Anuluj
                </button>
                <button @click="confirmDelete()"
                        :disabled="deleting"
                        type="button"
                        class="ml-3 px-4 py-2 bg-red-600 border border-transparent rounded-md text-sm font-medium text-white hover:bg-red-700 disabled:opacity-50">
                    <span x-show="!deleting">Usuń</span>
                    <span x-show="deleting">Usuwanie...</span>
                </button>
            </x-slot:footer>
        </x-modal>
    </div>
</div>
@endsection
```

---

#### **2. Komponent: `<x-loading-skeleton>`**

**Ścieżka:** `resources/views/components/loading-skeleton.blade.php`

**Props:**
- `$type` (string) - Typ skeletona: 'card', 'basket', 'list' (default: 'card')

**Implementacja (wariant 'card'):**

```blade
@props(['type' => 'card'])

@if($type === 'card')
    <div class="bg-white rounded-lg shadow-md p-6 animate-pulse">
        <div class="flex items-start justify-between mb-4">
            <div class="space-y-2">
                <div class="h-3 bg-gray-300 rounded w-20"></div>
                <div class="h-5 bg-gray-300 rounded w-24"></div>
            </div>
            <div class="h-6 bg-gray-300 rounded w-16"></div>
        </div>
        <div class="space-y-2 mb-4">
            <div class="h-4 bg-gray-300 rounded w-32"></div>
            <div class="h-4 bg-gray-300 rounded w-28"></div>
        </div>
        <div class="flex space-x-2">
            <div class="flex-1 h-10 bg-gray-300 rounded"></div>
            <div class="h-10 w-10 bg-gray-300 rounded"></div>
        </div>
    </div>
@endif
```

---

#### **3. Komponent: `<x-modal>`**

**Implementacja:** Zgodnie z ui-plan.md (sekcja 3.3, linie 1122-1200)

**Reużywalny modal** z Alpine.js, obsługujący eventy `@open-modal.window` i `@close-modal.window`.

---

### B. Komponenty Alpine.js (Logic)

#### **sessionHistory Component**

**Plik:** `resources/js/components/sessionHistory.js`

---

##### **Struktura Danych (`x-data`)**

```javascript
Alpine.data('sessionHistory', () => ({
    // === STATE ===
    sessions: [],           // Tablica obiektów sesji
    currentPage: 1,         // Aktualna strona paginacji
    lastPage: 1,            // Ostatnia strona (z API meta)
    loading: false,         // Czy trwa ładowanie
    deleting: false,        // Czy trwa usuwanie

    // Modal state
    deleteModalOpen: false,
    sessionToDelete: null,

    // === LIFECYCLE ===
    async init() {
        await this.loadSessions();
    },

    // === COMPUTED (brak - proste gettery w metodach) ===

    // === METHODS ===

    async loadSessions(page = 1) {
        this.loading = true;

        try {
            const response = await fetch(`/api/sessions?page=${page}&per_page=10`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            if (!response.ok) {
                throw new Error('Nie udało się załadować historii');
            }

            const data = await response.json();

            // Append do istniejącej listy (lazy load)
            if (page === 1) {
                this.sessions = data.data;
            } else {
                this.sessions = [...this.sessions, ...data.data];
            }

            this.currentPage = data.meta.current_page;
            this.lastPage = data.meta.last_page;

        } catch (error) {
            this.$dispatch('toast', {
                type: 'error',
                message: error.message || 'Wystąpił błąd podczas ładowania historii'
            });
        } finally {
            this.loading = false;
        }
    },

    async loadMore() {
        if (this.currentPage < this.lastPage && !this.loading) {
            await this.loadSessions(this.currentPage + 1);
        }
    },

    openDeleteModal(session) {
        this.sessionToDelete = session;
        this.$dispatch('open-modal', 'delete-session');
    },

    closeDeleteModal() {
        this.$dispatch('close-modal', 'delete-session');
        this.sessionToDelete = null;
    },

    async confirmDelete() {
        if (!this.sessionToDelete) return;

        this.deleting = true;

        try {
            const response = await fetch(`/api/sessions/${this.sessionToDelete.id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                const data = await response.json();
                throw new Error(data.message || 'Nie udało się usunąć sesji');
            }

            // Usuń z lokalnej listy (animacja przez x-transition)
            this.sessions = this.sessions.filter(s => s.id !== this.sessionToDelete.id);

            this.$dispatch('toast', {
                type: 'success',
                message: 'Sesja została usunięta'
            });

            this.closeDeleteModal();

        } catch (error) {
            this.$dispatch('toast', {
                type: 'error',
                message: error.message
            });
        } finally {
            this.deleting = false;
        }
    },

    // === HELPERS ===

    formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('pl-PL', {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    },

    getStatusLabel(session) {
        if (session.status === 'pending') {
            return 'Oczekuje';
        }

        if (session.status === 'verified') {
            const hits = session.hit_summary.total_hits;
            if (hits === 0) return 'Brak trafień';
            if (hits === 1) return '1 trafienie';
            if (hits < 5) return `${hits} trafienia`;
            return `${hits} trafień`;
        }

        return 'Nieznany';
    }
}))
```

---

##### **Rejestracja Komponentu**

**Plik:** `resources/js/app.js`

```javascript
import Alpine from 'alpinejs';
import persist from '@alpinejs/persist';
import collapse from '@alpinejs/collapse';

// Import stores
import './stores/toasts';

// Import components
import './components/sessionHistory';

// Plugins
Alpine.plugin(persist);
Alpine.plugin(collapse);

// Start Alpine
window.Alpine = Alpine;
Alpine.start();
```

---

##### **Interakcje API**

| Metoda | Endpoint | Trigger | Response | Success Action | Error Action |
|--------|----------|---------|----------|----------------|--------------|
| GET | `/api/sessions?page={n}&per_page=10` | `init()`, `loadMore()` | `{ data: [...], meta: {...} }` | Append do `sessions[]`, update `currentPage`, `lastPage` | Toast error |
| DELETE | `/api/sessions/{id}` | `confirmDelete()` | `204 No Content` | Filter out z `sessions[]`, toast success | Toast error |

**Obsługa Błędów:**
- **404:** "Sesja nie została znaleziona"
- **403:** "Brak uprawnień do usunięcia tej sesji"
- **500:** "Wystąpił błąd serwera. Spróbuj ponownie."

---

##### **Persistence**

**BRAK** - widok historii nie wymaga zapisywania stanu w localStorage. Dane są zawsze świeże z API.

---

## 5. Przepływ Danych i Walidacja

### Initial State

**BRAK danych z serwera (`@json()`)** - wszystkie dane ładowane przez AJAX w `init()`.

**Powód:**
- Unikanie duplikacji danych (SSR + API response)
- Łatwiejsza paginacja po stronie klienta
- Spójność z resztą systemu (API-first approach)

---

### Walidacja Frontend

**BRAK walidacji formularzy** - widok nie zawiera inputów.

**Jedyne sprawdzenie UX:**
- Modal potwierdzenia przed DELETE (safety net dla użytkownika)

---

### Walidacja Backend

**Endpoint:** `DELETE /api/sessions/{id}`

**Middleware:**
- `auth:sanctum` - Czy użytkownik jest zalogowany
- Ownership check w kontrolerze - Czy sesja należy do użytkownika

**Kody błędów:**
| Kod | Scenariusz | Frontend Handling |
|-----|------------|-------------------|
| 404 | Sesja nie istnieje lub należy do innego użytkownika | Toast: "Sesja nie została znaleziona" |
| 403 | Brak uprawnień | Toast: "Brak uprawnień do usunięcia tej sesji" |
| 500 | Błąd serwera | Toast: "Wystąpił błąd. Spróbuj ponownie." |

---

## 6. Obsługa Błędów i UI States

### Loading States

#### **Initial Loading (pierwsza strona)**

**UI:**
- 3 skeleton cards (`<x-loading-skeleton type="card" />`)
- Wyświetlane gdy: `loading && sessions.length === 0`

**Implementacja:**
```blade
<div x-show="loading && sessions.length === 0" class="space-y-4">
    <x-loading-skeleton type="card" />
    <x-loading-skeleton type="card" />
    <x-loading-skeleton type="card" />
</div>
```

---

#### **Pagination Loading (kolejne strony)**

**UI:**
- Spinner w przycisku "Załaduj więcej"
- Przycisk disabled podczas ładowania

**Implementacja:**
```blade
<button @click="loadMore()"
        :disabled="loading"
        class="... disabled:opacity-50 disabled:cursor-not-allowed">
    <span x-show="!loading">Załaduj więcej</span>
    <span x-show="loading" class="flex items-center">
        <svg class="animate-spin ...">...</svg>
        Ładowanie...
    </span>
</button>
```

---

### Error States

**Strategia:** Toast notifications (globalny store `$store.toasts`)

**Przykłady:**
- Błąd ładowania: "Nie udało się załadować historii"
- Błąd usuwania: "Nie udało się usunąć sesji"
- Błąd sieciowy: "Sprawdź połączenie z internetem"

**Implementacja:**
```javascript
this.$dispatch('toast', {
    type: 'error',
    message: 'Nie udało się załadować historii'
});
```

---

### Empty State

**Trigger:** `!loading && sessions.length === 0`

**UI:**
- Ikona dokumentu (SVG)
- Nagłówek: "Brak sesji"
- Opis: "Rozpocznij od wygenerowania swojej pierwszej strategii."
- CTA: Przycisk "Generuj strategię" → link do `/dashboard`

**Implementacja:**
```blade
<div x-show="!loading && sessions.length === 0"
     x-transition
     class="text-center py-12">
    <svg class="mx-auto h-12 w-12 text-gray-400">...</svg>
    <h3 class="mt-2 text-sm font-medium text-gray-900">Brak sesji</h3>
    <p class="mt-1 text-sm text-gray-500">
        Rozpocznij od wygenerowania swojej pierwszej strategii.
    </p>
    <div class="mt-6">
        <a href="{{ route('dashboard') }}" class="...">
            Generuj strategię
        </a>
    </div>
</div>
```

---

### Success States

#### **Successful Delete**

**Akcje:**
1. Usunięcie sesji z lokalnej tablicy `sessions[]`
2. Toast notification: "Sesja została usunięta"
3. Zamknięcie modala
4. Animacja znikania karty (x-transition)

**Implementacja:**
```javascript
// W confirmDelete():
this.sessions = this.sessions.filter(s => s.id !== this.sessionToDelete.id);

this.$dispatch('toast', {
    type: 'success',
    message: 'Sesja została usunięta'
});
```

---

## 7. Kroki Implementacji (Checklista)

### Faza 1: Backend Setup

- [ ] **1.1** Utworzyć `HistoryController.php`
  - Metoda `index()` zwracająca view `history.index`

- [ ] **1.2** Dodać route w `routes/web.php`
  - `Route::get('/history', [HistoryController::class, 'index'])->name('history.index')`
  - Middleware: `auth:sanctum`

- [ ] **1.3** Sprawdzić API endpoint `GET /api/sessions`
  - Czy zwraca poprawną strukturę: `{ data: [...], meta: {...} }`
  - Czy paginacja działa (parametry `page`, `per_page`)

- [ ] **1.4** Sprawdzić API endpoint `DELETE /api/sessions/{id}`
  - Czy ownership check jest zaimplementowany
  - Czy zwraca `204 No Content` przy sukcesie

---

### Faza 2: Frontend Blade Structure

- [ ] **2.1** Utworzyć `resources/views/history/index.blade.php`
  - Struktura kontenera
  - Nagłówek strony
  - Placeholder dla Alpine component (`x-data="sessionHistory"`)

- [ ] **2.2** Zaimplementować Loading State (skeleton)
  - 3× `<x-loading-skeleton type="card" />`
  - `x-show="loading && sessions.length === 0"`

- [ ] **2.3** Zaimplementować Empty State
  - Ikona, tekst, CTA do generatora
  - `x-show="!loading && sessions.length === 0"`

- [ ] **2.4** Zaimplementować Sessions Grid
  - Template `x-for="session in sessions"`
  - Struktura karty sesji (data, budżet, liczba kuponów, badge, przyciski)

- [ ] **2.5** Dodać Pagination Controls
  - Przycisk "Załaduj więcej"
  - Conditional: `x-show="currentPage < lastPage"`

- [ ] **2.6** Dodać Delete Modal
  - Reużywalny komponent `<x-modal name="delete-session">`
  - Przyciski: Anuluj, Usuń

---

### Faza 3: Alpine.js Logic

- [ ] **3.1** Utworzyć `resources/js/components/sessionHistory.js`
  - Zdefiniować komponent: `Alpine.data('sessionHistory', () => ({ ... }))`

- [ ] **3.2** Zaimplementować `init()` lifecycle
  - Wywołanie `loadSessions(1)` przy inicjalizacji

- [ ] **3.3** Zaimplementować `loadSessions(page)`
  - AJAX GET `/api/sessions?page=${page}&per_page=10`
  - Append do `sessions[]` (lazy load pattern)
  - Update `currentPage`, `lastPage`

- [ ] **3.4** Zaimplementować `loadMore()`
  - Guard: `currentPage < lastPage && !loading`
  - Wywołanie `loadSessions(currentPage + 1)`

- [ ] **3.5** Zaimplementować `openDeleteModal(session)`
  - Zapis `sessionToDelete`
  - Dispatch `@open-modal` event

- [ ] **3.6** Zaimplementować `confirmDelete()`
  - AJAX DELETE `/api/sessions/${sessionToDelete.id}`
  - Filter out z `sessions[]` przy sukcesie
  - Toast notifications (success/error)

- [ ] **3.7** Zaimplementować helper methods
  - `formatDate(dateString)` - formatowanie daty
  - `getStatusLabel(session)` - etykieta statusu

- [ ] **3.8** Zarejestrować komponent w `resources/js/app.js`
  - Import: `import './components/sessionHistory';`

---

### Faza 4: Styling & Polish (Tailwind)

- [ ] **4.1** Zaimplementować responsive grid
  - Mobile: `grid-cols-1`
  - Tablet: `md:grid-cols-2`
  - Desktop: `lg:grid-cols-3`

- [ ] **4.2** Stylować Session Card
  - Hover effect: `hover:shadow-lg`
  - Conditional badge colors (pending, verified, hits)

- [ ] **4.3** Stylować przyciski
  - Primary (Szczegóły): `bg-blue-600 hover:bg-blue-700`
  - Danger (Usuń): `bg-red-100 text-red-700 hover:bg-red-200`
  - Disabled state: `disabled:opacity-50 disabled:cursor-not-allowed`

- [ ] **4.4** Dodać transitions
  - Empty State: `x-transition`
  - Session Cards: Smooth fade-out przy usuwaniu

- [ ] **4.5** Optymalizacja mobile
  - Padding kontenerów: `px-4 md:px-6`
  - Font sizes: `text-sm md:text-base`

---

### Faza 5: Testing & Optimization

- [ ] **5.1** Przetestować Loading States
  - Initial load (skeleton)
  - Pagination load (spinner w przycisku)

- [ ] **5.2** Przetestować Empty State
  - Nowy użytkownik bez sesji
  - Link do generatora działa

- [ ] **5.3** Przetestować Pagination
  - "Załaduj więcej" append dane (nie zastępuje)
  - Przycisk znika gdy osiągnięto ostatnią stronę

- [ ] **5.4** Przetestować Usuwanie
  - Modal otwiera się i zamyka poprawnie
  - DELETE usuwa sesję z listy (animacja)
  - Toast notifications działają

- [ ] **5.5** Przetestować Error Handling
  - Błąd API (404, 500) - toast error
  - Network error - komunikat

- [ ] **5.6** Przetestować Responsywność
  - Mobile (iPhone SE 375px)
  - Tablet (iPad 768px)
  - Desktop (1920px)

- [ ] **5.7** Accessibility audit
  - Keyboard navigation (Tab, Enter, Escape)
  - Screen reader labels (aria-label)
  - Focus ring na przyciskach

---

### Faza 6: Dokumentacja & Handoff

- [ ] **6.1** Dodać komentarze w kodzie
  - Wyjaśnić kluczowe decyzje (lazy load, no SSR data)

- [ ] **6.2** Zaktualizować dokumentację API
  - Potwierdzić kontrakt `/api/sessions` (request/response)

- [ ] **6.3** Screenshoty do dokumentacji
  - Empty State
  - Grid z sesjami
  - Modal usuwania

---

## 8. Uwagi Techniczne

### Performance Considerations

**Pagination Strategy:**
- **10 sesji/stronę** - optymalny balans między liczbą requestów a wielkością payloadu
- **Lazy Loading** zamiast traditional pagination - lepsza UX, brak "przeskoków" w grid

**Image Optimization:**
- Brak obrazów w tym widoku - tylko SVG ikony (inline)

**Cache Strategy:**
- BRAK cache po stronie frontendu - dane zawsze świeże z API
- Cache po stronie backendu: 5 minut dla listy sesji (zgodnie z api-plan.md)

---

### Security Considerations

**CSRF Protection:**
- Wszystkie żądania AJAX zawierają `X-CSRF-TOKEN` header

**Ownership Check:**
- Backend MUSI sprawdzić `session.user_id === auth()->id()` przed DELETE

**XSS Prevention:**
- Alpine.js automatycznie escape'uje `x-text` bindings
- BRAK `x-html` w tym widoku

---

### Accessibility Checklist

- [ ] Semantic HTML (`<main>`, `<article>`, `<button>`)
- [ ] ARIA labels dla icon-only buttons
- [ ] Keyboard navigation (Tab, Enter, Escape w modalu)
- [ ] Focus trap w modalu (`x-trap`)
- [ ] Color contrast WCAG AA (tekst na tle)
- [ ] Screen reader announcements dla dynamic content (aria-live)

---

## 9. Zależności i Wymagania

### Wymagane Pakiety

**PHP/Laravel:**
- Laravel 11.x
- Laravel Sanctum (auth)

**JavaScript:**
- Alpine.js 3.x
- @alpinejs/collapse (dla modala)

**CSS:**
- Tailwind CSS 3.x

---

### Wymagane API Endpointy

- [x] `GET /api/sessions?page={n}&per_page={x}` (zgodnie z api-plan.md)
- [x] `DELETE /api/sessions/{id}` (zgodnie z api-plan.md)

---

### Wymagane Komponenty UI

- [x] `<x-loading-skeleton type="card">` (z ui-plan.md)
- [x] `<x-modal>` (z ui-plan.md)
- [x] Toast system (`$store.toasts` z ui-plan.md)

---

## 10. Metryki Sukcesu

**Performance:**
- Time to Interactive (TTI): < 2s
- Czas ładowania pierwszej strony: < 500ms
- Czas DELETE + update UI: < 300ms

**UX:**
- Bounce rate na stronie historii: < 30%
- Średnia liczba sesji przeglądanych: > 3
- Wskaźnik użycia "Załaduj więcej": > 60%

**A11y:**
- Lighthouse Accessibility Score: > 95
- Keyboard navigation: 100% coverage

---

**Status Dokumentu:** ✅ Kompletny - Gotowy do implementacji
**Data Utworzenia:** 2026-01-17
**Wersja:** 1.0
**Autor:** Senior Fullstack Developer
