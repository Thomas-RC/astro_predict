# UI Architecture Plan - Asystent Gier Liczbowych

## 1. Strategia Architektury Hybrydowej

### 1.1 Podział Odpowiedzialności

Aplikacja "Asystent Gier Liczbowych" nie jest typowym SPA, lecz **aplikacją hybrydową** wykorzystującą wzorzec **Islands of Interactivity**:

**Laravel Blade (Server-Side Rendering):**
- Renderowanie głównych widoków (strony, layouty, sekcje statyczne)
- Routing i nawigacja między stronami (pełne przeładowania)
- Initial state injection (dane z backendu do Alpine.js przez `@json()`)
- SEO-friendly markup (meta tags, structured data)
- Middleware dla autoryzacji i onboardingu

**Alpine.js 3.x (Client-Side Interactivity):**
- Formularze z walidacją real-time
- Komunikacja asynchroniczna z API (AJAX)
- Komponenty UI wymagające stanu (modale, toasty, accordiony)
- Smooth scrolling i animacje
- Intersection Observer dla lazy loading i sticky headers
- Persist drafts (localStorage)

**Tailwind CSS 3.x (Utility-First Styling):**
- **Mobile-First approach:** bazowe style dla 375px+, breakpointy (`sm:`, `md:`, `lg:`) dla większych ekranów
- Custom theme w `tailwind.config.js`: kolory strategii (Core/Shadow/Astro), spacing, typography
- JIT (Just-In-Time) mode dla szybszego buildu w development
- PurgeCSS w production dla minimalnego bundle size

### 1.2 Przepływ Danych

```
┌─────────────────────────────────────────────────────────────┐
│                    USER ACTION (Click/Submit)               │
└─────────────────────┬───────────────────────────────────────┘
                      │
                      ▼
         ┌────────────────────────┐
         │   Alpine.js Component  │ ← Walidacja frontendowa
         │   (x-data="...")       │   (format, min/max, required)
         └────────────┬───────────┘
                      │
                      ▼
              [Valid?] ──NO──► Display inline error
                      │
                     YES
                      │
                      ▼
         ┌────────────────────────┐
         │  AJAX POST/PUT/DELETE  │
         │  + CSRF Token          │
         └────────────┬───────────┘
                      │
                      ▼
         ┌────────────────────────┐
         │  Laravel Controller    │ ← Walidacja backendowa
         │  + FormRequest         │   (business logic, rate limit)
         └────────────┬───────────┘
                      │
                      ▼
         ┌────────────────────────┐
         │  Service Layer         │
         │  (RustML, Gemini, etc) │
         └────────────┬───────────┘
                      │
                      ▼
         ┌────────────────────────┐
         │  JSON Response         │
         │  (API Resource)        │
         └────────────┬───────────┘
                      │
                      ▼
         ┌────────────────────────┐
         │  Alpine.js Update      │
         │  (this.result = data)  │
         └────────────┬───────────┘
                      │
                      ▼
         ┌────────────────────────┐
         │  Toast Notification    │
         │  (Alpine Store)        │
         └────────────────────────┘
```

### 1.3 Filozofia Mobile-First

**Podejście projektowe:**
1. **Bazowe style:** Projektuj dla iPhone SE (375px × 667px)
2. **Breakpointy:**
   - `sm:640px` - tablet portrait (iPad mini)
   - `md:768px` - tablet landscape
   - `lg:1024px` - desktop
   - `xl:1280px` - large desktop
3. **Progressive Enhancement:** Dodawaj funkcjonalność wraz ze wzrostem rozmiaru ekranu
4. **Touch-First:** Wszystkie interaktywne elementy min. 44×44px
5. **Content Priority:** Najważniejsze treści widoczne bez scrollu na mobile

**Przykład zastosowania:**
```blade
<!-- Nawigacja: Bottom Bar mobile, Top Nav desktop -->
<nav class="fixed bottom-0 left-0 right-0 bg-white shadow-lg md:relative md:shadow-none">
    <!-- Mobile: 4 ikony -->
    <div class="flex justify-around py-2 md:hidden">
        <a href="/dashboard" class="flex flex-col items-center">
            <svg class="w-6 h-6">...</svg>
            <span class="text-xs mt-1">Generator</span>
        </a>
        <!-- ... -->
    </div>

    <!-- Desktop: Horizontal menu -->
    <div class="hidden md:flex items-center justify-between px-8 py-4">
        <div class="flex items-center space-x-8">
            <a href="/dashboard">Generator</a>
            <a href="/history">Historia</a>
            <!-- ... -->
        </div>
    </div>
</nav>
```

### 1.4 Zarządzanie Stanem

**Poziomy stanu w aplikacji:**

1. **Component Local State** (Alpine.js `x-data`)
   - Stan formularzy (inputy, walidacja)
   - UI state (expanded/collapsed, active tab)
   - Loading states

   ```javascript
   Alpine.data('sessionGenerator', () => ({
       dreamText: '',
       budget: 7.50,
       loading: false,
       result: null
   }))
   ```

2. **Global State** (Alpine.js `Alpine.store()`)
   - Toast notifications (wspólny dla całej aplikacji)
   - User context (opcjonalnie, jeśli potrzebny w wielu miejscach)

   ```javascript
   Alpine.store('toasts', {
       items: [],
       add(toast) { /* ... */ },
       remove(id) { /* ... */ }
   })
   ```

3. **Persistent State** (Alpine.js `Alpine.$persist()`)
   - Drafty formularzy (localStorage)
   - User preferences (theme, per_page, etc.)

   ```javascript
   Alpine.data('sessionGenerator', () => ({
       dreamText: Alpine.$persist('').as('draft_dream'),
       budget: Alpine.$persist(7.50).as('draft_budget')
   }))
   ```

4. **Server State** (Laravel Session)
   - Authentication (user_id, email)
   - Flash messages
   - CSRF token

**Nie używamy:**
- Redux/Vuex (overkill dla tego projektu)
- Pinia (Alpine Store wystarczy)
- Cookies dla application state (tylko dla auth)

---

## 2. Mapa Widoków i Routingu (Blade)

### 2.1 Landing Page

- **Plik:** `resources/views/welcome.blade.php`
- **Route:** `GET /` (web.php, guest middleware)
- **Typ:** Statyczny z CTA interaktywnym
- **Komponenty Alpine:** Brak (opcjonalnie FAQ accordion)
- **Kluczowe elementy:**
  - Hero section z value proposition
  - Przycisk "Zaloguj się przez Google" (`/auth/google/redirect`)
  - Feature cards (3 strategie: Core, Shadow, Astro)
  - Social proof: licznik użytkowników (opcjonalnie)
  - Footer z linkami (Privacy Policy, Terms of Service)

**Layout:** `layouts.guest`

**Responsywność:**
- Mobile: Single column, hero na 100% szerokości, CTA full-width
- Desktop: Two-column grid (hero 60%, features 40%)

---

### 2.2 Google OAuth Callback

- **Plik:** Controller only (redirect do onboarding lub dashboard)
- **Route:** `GET /auth/google/callback`
- **Typ:** Middleware/Logic only
- **Flow:**
  1. Laravel Socialite przetwarza callback
  2. Utworzenie/aktualizacja `users` record
  3. Logowanie użytkownika
  4. IF `birth_date IS NULL` → redirect `/onboarding`
  5. ELSE → redirect `/dashboard`

---

### 2.3 Onboarding (First-Time Setup)

- **Plik:** `resources/views/onboarding.blade.php`
- **Route:** `GET /onboarding` (auth + guest.birthdate middleware)
- **Typ:** Interaktywny (formularz)
- **Komponenty Alpine:** `onboardingForm` (walidacja, submit)
- **Kluczowe elementy:**
  - Single-step form
  - Label: "Kiedy się urodziłeś?"
  - Input: `<input type="date" x-model="birthDate">`
  - Helper text: wyjaśnienie celu (numerologia)
  - Submit button: `<button :disabled="!isValid">`
  - Walidacja: Alpine.js (format, 18+) + Laravel (FormRequest)

**Layout:** `layouts.minimal` (bez nawigacji)

**Alpine.js Component:**
```javascript
Alpine.data('onboardingForm', () => ({
    birthDate: '',
    submitting: false,

    get isValid() {
        if (!this.birthDate) return false;
        const age = this.calculateAge(this.birthDate);
        return age >= 18;
    },

    calculateAge(dateString) {
        const today = new Date();
        const birthDate = new Date(dateString);
        let age = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }
        return age;
    },

    async submit() {
        this.submitting = true;

        const response = await fetch('/api/user', {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ birth_date: this.birthDate })
        });

        if (response.ok) {
            const data = await response.json();
            this.$dispatch('toast', {
                type: 'success',
                message: `Witaj! Twoja Liczba Drogi Życia to ${data.data.life_path_number} ✨`
            });
            setTimeout(() => window.location.href = '/dashboard', 1500);
        } else {
            const error = await response.json();
            this.$dispatch('toast', {
                type: 'error',
                message: error.message
            });
        }

        this.submitting = false;
    }
}))
```

---

### 2.4 Dashboard / Generator

- **Plik:** `resources/views/dashboard.blade.php`
- **Route:** `GET /dashboard` (auth + verified.birthdate middleware)
- **Typ:** Interaktywny (formularz + wyniki AJAX)
- **Komponenty Alpine:** `sessionGenerator`, `basketViewer`
- **Kluczowe elementy:**
  1. **Formularz generacji:**
     - Textarea "Opisz swój sen" (10-500 znaków, licznik)
     - Input number "Budżet (PLN)" (min: 7.50)
     - Date picker "Data losowania" (przyszłe daty)
     - Radio buttons "Slot czasowy" (afternoon/evening)
     - Submit button "Generuj strategię"
  2. **Loading state:**
     - Skeleton screens (3 koszyki)
     - Animowane komunikaty ("Analiza symboli...", "Konsultacja z ML...")
  3. **Wyniki:**
     - **Mobile:** Stacked Cards + navigation dots + smooth scroll
     - **Desktop:** Horizontal Tabs (CORE • 20% • 4 kupony)
     - Każdy koszyk: kule z liczbami, confidence badge, collapsible wyjaśnienie
  4. **Akcje:**
     - Przycisk "Zapisz sesję" (AJAX POST `/api/sessions`)
     - Przycisk "Generuj ponownie" (reset formularza)

**Layout:** `layouts.app` (z nawigacją)

**Alpine.js Component (szkielet):**
```javascript
Alpine.data('sessionGenerator', () => ({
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
        'Przygotowywanie strategii...'
    ],

    // Mobile basket viewer
    activeBasketIndex: 0,

    init() {
        // Rotate loading messages co 800ms
        setInterval(() => {
            if (this.loading) {
                this.loadingMessageIndex = (this.loadingMessageIndex + 1) % this.loadingMessages.length;
            }
        }, 800);
    },

    get currentLoadingMessage() {
        return this.loadingMessages[this.loadingMessageIndex];
    },

    get isFormValid() {
        return this.dreamText.length >= 10
            && this.dreamText.length <= 500
            && this.budget >= 7.50
            && this.targetDate !== '';
    },

    async generateSession() {
        if (!this.isFormValid) return;

        this.loading = true;
        this.error = null;
        this.loadingMessageIndex = 0;

        try {
            const response = await fetch('/api/sessions', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    dream_text: this.dreamText,
                    budget: this.budget,
                    target_draw_date: this.targetDate,
                    target_time_slot: this.timeSlot
                })
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Wystąpił błąd');
            }

            this.result = data.data;

            // Clear draft on success
            localStorage.removeItem('draft_dream');
            localStorage.removeItem('draft_budget');

            // Success toast
            this.$dispatch('toast', {
                type: 'success',
                message: 'Strategia wygenerowana!'
            });

            // Warning if Gemini fallback
            if (!data.data.ai_available) {
                this.$dispatch('toast', {
                    type: 'warning',
                    message: 'Interpretacja snu tymczasowo niedostępna. Używam analizy statystycznej.'
                });
            }

            // Smooth scroll to results
            this.$nextTick(() => {
                document.getElementById('results').scrollIntoView({ behavior: 'smooth' });
            });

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

    async saveSession() {
        // Session już zapisana po wygenerowaniu (POST /api/sessions)
        // Ten przycisk opcjonalnie do explicit save lub share
    },

    resetForm() {
        if (confirm('Czy na pewno chcesz zresetować formularz?')) {
            this.dreamText = '';
            this.budget = 7.50;
            this.targetDate = '';
            this.timeSlot = 'evening';
            this.result = null;
            this.error = null;
        }
    },

    scrollToBasket(index) {
        this.activeBasketIndex = index;
        const basketId = ['core', 'shadow', 'astro'][index];
        document.getElementById(`basket-${basketId}`).scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }
}))
```

---

### 2.5 Historia Sesji

- **Plik:** `resources/views/history/index.blade.php`
- **Route:** `GET /history` (auth middleware)
- **Typ:** Dynamiczny (paginacja AJAX)
- **Komponenty Alpine:** `sessionHistory` (lazy load, delete modal)
- **Kluczowe elementy:**
  - Lista kart sesji (10/stronę)
  - Każda karta: data, liczba kuponów, badge trafień, przyciski (Szczegóły/Usuń)
  - Paginacja (Alpine.js lazy load on scroll lub tradycyjna Laravel pagination)
  - Filtry (opcjonalnie P1): data od-do, status trafień

**Layout:** `layouts.app`

**Alpine.js Component:**
```javascript
Alpine.data('sessionHistory', () => ({
    sessions: [],
    currentPage: 1,
    lastPage: 1,
    loading: false,
    deleteModalOpen: false,
    sessionToDelete: null,

    async init() {
        await this.loadSessions();
    },

    async loadSessions(page = 1) {
        this.loading = true;

        try {
            const response = await fetch(`/api/sessions?page=${page}&per_page=10`);
            const data = await response.json();

            if (page === 1) {
                this.sessions = data.data;
            } else {
                this.sessions = [...this.sessions, ...data.data];
            }

            this.currentPage = data.meta.current_page;
            this.lastPage = data.meta.last_page;

        } catch (e) {
            this.$dispatch('toast', {
                type: 'error',
                message: 'Nie udało się załadować historii'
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
        this.deleteModalOpen = true;
    },

    closeDeleteModal() {
        this.deleteModalOpen = false;
        this.sessionToDelete = null;
    },

    async confirmDelete() {
        if (!this.sessionToDelete) return;

        try {
            const response = await fetch(`/api/sessions/${this.sessionToDelete.id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            if (response.ok) {
                this.sessions = this.sessions.filter(s => s.id !== this.sessionToDelete.id);
                this.$dispatch('toast', {
                    type: 'success',
                    message: 'Sesja została usunięta'
                });
            } else {
                throw new Error('Nie udało się usunąć sesji');
            }

        } catch (e) {
            this.$dispatch('toast', {
                type: 'error',
                message: e.message
            });
        } finally {
            this.closeDeleteModal();
        }
    }
}))
```

---

### 2.6 Szczegóły Sesji

- **Plik:** `resources/views/history/show.blade.php`
- **Route:** `GET /history/{id}` (auth + ownership check middleware)
- **Typ:** Statyczny z interaktywnymi elementami (tabs, collapsible)
- **Komponenty Alpine:** `sessionDetail` (tabs, delete)
- **Kluczowe elementy:**
  - Header: data, opis snu, status weryfikacji
  - Kupony podzielone na koszyki (tabs desktop / stacked mobile)
  - Każdy kupon: kule (kolorowane wg stanu), badge wyniku, porównanie z losowaniem
  - Akcja: Przycisk "Usuń sesję" (modal + AJAX DELETE)

**Layout:** `layouts.app`

**Dane z backendu:**
```blade
<div x-data="sessionDetail(@json($session))">
    <!-- Session data injected via @json() -->
</div>
```

---

### 2.7 Statystyki

- **Plik:** `resources/views/stats.blade.php`
- **Route:** `GET /stats` (auth middleware)
- **Typ:** Statyczny (dane renderowane przez Blade)
- **Komponenty Alpine:** Opcjonalnie dla wykresów (Chart.js)
- **Kluczowe elementy:**
  - Overview cards: total sesji, kupony, trafienia
  - Per-strategy breakdown (tabela lub karty)
  - Timeline (opcjonalnie P2): wykres trendu

**Layout:** `layouts.app`

**Note:** Dane statystyk ładowane przy renderowaniu Blade (brak AJAX), opcjonalnie cache 5 minut.

---

### 2.8 Profil

- **Plik:** `resources/views/profile.blade.php`
- **Route:** `GET /profile` (auth middleware)
- **Typ:** Interaktywny (edycja danych)
- **Komponenty Alpine:** `profileEditor`, `deleteAccountModal`
- **Kluczowe elementy:**
  - Formularz: imię, data urodzenia (edytowalne)
  - Read-only: email, znak zodiaku, Liczba Drogi Życia
  - Przyciski: "Zapisz zmiany", "Usuń konto", "Wyloguj"

**Layout:** `layouts.app`

**Alpine.js Component:**
```javascript
Alpine.data('profileEditor', (user) => ({
    name: user.name,
    birthDate: user.birth_date,
    saving: false,

    get hasChanges() {
        return this.name !== user.name || this.birthDate !== user.birth_date;
    },

    async save() {
        this.saving = true;

        try {
            const response = await fetch('/api/user', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    name: this.name,
                    birth_date: this.birthDate
                })
            });

            const data = await response.json();

            if (response.ok) {
                this.$dispatch('toast', {
                    type: 'success',
                    message: 'Profil zaktualizowany'
                });
                // Update local user object
                Object.assign(user, data.data);
            } else {
                throw new Error(data.message);
            }

        } catch (e) {
            this.$dispatch('toast', {
                type: 'error',
                message: e.message
            });
        } finally {
            this.saving = false;
        }
    }
}))
```

---

### 2.9 Losowania (Publiczne)

- **Plik:** `resources/views/draws/index.blade.php`
- **Route:** `GET /draws` (public, no auth required)
- **Typ:** Statyczny z paginacją
- **Komponenty Alpine:** Opcjonalnie filtry (data, slot)
- **Kluczowe elementy:**
  - Lista losowań (20/stronę)
  - Każdy rekord: data, slot, 5 liczb
  - Paginacja Laravel (tradycyjna, server-side)

**Layout:** `layouts.app` (z nawigacją dla zalogowanych) lub `layouts.guest`

---

## 3. Komponenty UI (Blade + Alpine)

### 3.1 Layout Components

#### `layouts.app.blade.php`
**Opis:** Główny layout dla zalogowanych użytkowników

**Struktura:**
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
<body class="bg-gray-50 pb-16 md:pb-0">
    <!-- Toast Container (global) -->
    <x-toast-container />

    <!-- Top Navigation (desktop) -->
    <x-navigation.top-nav class="hidden md:block" />

    <!-- Main Content -->
    <main class="container mx-auto px-4 py-6 max-w-7xl">
        @yield('content')
    </main>

    <!-- Bottom Navigation (mobile) -->
    <x-navigation.bottom-nav class="md:hidden" />
</body>
</html>
```

---

#### `layouts.guest.blade.php`
**Opis:** Layout dla niezalogowanych (landing page)

**Struktura:**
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
        <!-- Footer content -->
    </footer>
</body>
</html>
```

---

### 3.2 Navigation Components

#### `components.navigation.top-nav.blade.php`
**Props:** Brak (używa `auth()->user()`)

**Struktura:**
```blade
<nav class="bg-white shadow-sm">
    <div class="container mx-auto px-4 py-4 flex items-center justify-between max-w-7xl">
        <!-- Logo -->
        <a href="/dashboard" class="flex items-center space-x-2">
            <svg class="w-8 h-8 text-blue-600"><!-- Logo icon --></svg>
            <span class="text-xl font-bold text-gray-900">LotteryAI</span>
        </a>

        <!-- Main Navigation -->
        <div class="flex items-center space-x-6">
            <a href="/dashboard" class="text-gray-700 hover:text-blue-600 {{ request()->is('dashboard') ? 'font-semibold text-blue-600' : '' }}">
                Generator
            </a>
            <a href="/history" class="text-gray-700 hover:text-blue-600 {{ request()->is('history*') ? 'font-semibold text-blue-600' : '' }}">
                Historia
            </a>
            <a href="/stats" class="text-gray-700 hover:text-blue-600 {{ request()->is('stats') ? 'font-semibold text-blue-600' : '' }}">
                Statystyki
            </a>
            <a href="/draws" class="text-gray-700 hover:text-blue-600 {{ request()->is('draws') ? 'font-semibold text-blue-600' : '' }}">
                Losowania
            </a>
        </div>

        <!-- User Menu -->
        <div x-data="{ open: false }" class="relative">
            <button @click="open = !open" class="flex items-center space-x-2">
                <img src="{{ auth()->user()->avatar ?? '/default-avatar.png' }}"
                     alt="Avatar"
                     class="w-8 h-8 rounded-full">
                <span class="text-sm font-medium text-gray-700">{{ auth()->user()->name }}</span>
            </button>

            <!-- Dropdown -->
            <div x-show="open"
                 @click.away="open = false"
                 x-transition
                 class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2">
                <a href="/profile" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    Profil
                </a>
                <form action="/logout" method="POST">
                    @csrf
                    <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                        Wyloguj
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>
```

---

#### `components.navigation.bottom-nav.blade.php`
**Props:** Brak

**Struktura:**
```blade
<nav class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 pb-safe">
    <div class="flex justify-around items-center py-2">
        <!-- Generator -->
        <a href="/dashboard"
           class="flex flex-col items-center space-y-1 {{ request()->is('dashboard') ? 'text-blue-600' : 'text-gray-500' }}">
            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
            </svg>
            <span class="text-xs font-medium">Generator</span>
        </a>

        <!-- Historia -->
        <a href="/history"
           class="flex flex-col items-center space-y-1 {{ request()->is('history*') ? 'text-blue-600' : 'text-gray-500' }}">
            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/>
                <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z"/>
            </svg>
            <span class="text-xs font-medium">Historia</span>
        </a>

        <!-- Statystyki -->
        <a href="/stats"
           class="flex flex-col items-center space-y-1 {{ request()->is('stats') ? 'text-blue-600' : 'text-gray-500' }}">
            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                <path d="M2 11a1 1 0 011-1h2a1 1 0 011 1v5a1 1 0 01-1 1H3a1 1 0 01-1-1v-5zM8 7a1 1 0 011-1h2a1 1 0 011 1v9a1 1 0 01-1 1H9a1 1 0 01-1-1V7zM14 4a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1h-2a1 1 0 01-1-1V4z"/>
            </svg>
            <span class="text-xs font-medium">Statystyki</span>
        </a>

        <!-- Profil -->
        <a href="/profile"
           class="flex flex-col items-center space-y-1 {{ request()->is('profile') ? 'text-blue-600' : 'text-gray-500' }}">
            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z"/>
            </svg>
            <span class="text-xs font-medium">Profil</span>
        </a>
    </div>
</nav>
```

---

### 3.3 Core UI Components

#### `components.number-ball.blade.php`
**Props:**
- `number` (int) - liczba do wyświetlenia (1-80)
- `status` (string) - stan: 'neutral' | 'hit' | 'lost'
- `size` (string) - rozmiar: 'sm' | 'md' | 'lg'

**Warianty:**
- **neutral** - szare tło (pending coupon)
- **hit** - zielone tło + checkmark (trafiona liczba)
- **lost** - czerwone tło (nietrafiona liczba)

**Interakcje:** Brak (statyczny komponent)

**Przykład użycia:**
```blade
<x-number-ball :number="12" status="hit" size="md" />
```

**Implementacja:**
```blade
@props([
    'number',
    'status' => 'neutral',
    'size' => 'md'
])

@php
$sizeClasses = [
    'sm' => 'w-10 h-10 text-sm',
    'md' => 'w-12 h-12 text-base',
    'lg' => 'w-16 h-16 text-lg'
];

$statusClasses = [
    'neutral' => 'bg-gray-200 text-gray-700 border-gray-300',
    'hit' => 'bg-green-500 text-white border-green-600',
    'lost' => 'bg-red-100 text-red-600 border-red-300'
];
@endphp

<div class="relative inline-flex items-center justify-center rounded-full border-2 font-bold {{ $sizeClasses[$size] }} {{ $statusClasses[$status] }}">
    {{ $number }}

    @if($status === 'hit')
        <svg class="absolute -top-1 -right-1 w-4 h-4 text-green-600 bg-white rounded-full"
             fill="currentColor"
             viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"/>
        </svg>
    @endif
</div>
```

---

#### `components.basket-card.blade.php`
**Props:**
- `strategy` (string) - 'core' | 'shadow' | 'astro'
- `allocation` (int) - procent budżetu (20, 30, 50)
- `couponCount` (int) - liczba kuponów
- `coupons` (array) - tablica obiektów kuponów
- `explanation` (string) - wyjaśnienie strategii

**Warianty:** Różne kolory dla strategii (border-left accent)

**Interakcje:** Collapsible explanation (Alpine.js)

**Przykład użycia:**
```blade
<x-basket-card
    strategy="core"
    :allocation="20"
    :coupon-count="4"
    :coupons="$coreBasket"
    :explanation="$coreExplanation"
/>
```

**Implementacja:**
```blade
@props([
    'strategy',
    'allocation',
    'couponCount',
    'coupons',
    'explanation'
])

@php
$strategyConfig = [
    'core' => [
        'name' => 'CORE',
        'color' => 'blue',
        'icon' => '🎯',
        'borderClass' => 'border-l-blue-600'
    ],
    'shadow' => [
        'name' => 'SHADOW',
        'color' => 'purple',
        'icon' => '🌙',
        'borderClass' => 'border-l-purple-600'
    ],
    'astro' => [
        'name' => 'ASTRO',
        'color' => 'amber',
        'icon' => '✨',
        'borderClass' => 'border-l-amber-500'
    ]
];

$config = $strategyConfig[$strategy];
@endphp

<div class="bg-white rounded-lg shadow-md border-l-4 {{ $config['borderClass'] }} p-6">
    <!-- Header -->
    <div class="flex items-center justify-between mb-4">
        <div class="flex items-center space-x-2">
            <span class="text-2xl">{{ $config['icon'] }}</span>
            <h3 class="text-lg font-bold text-gray-900">{{ $config['name'] }}</h3>
        </div>
        <div class="flex items-center space-x-2">
            <span class="px-2 py-1 bg-{{ $config['color'] }}-100 text-{{ $config['color'] }}-700 rounded text-sm font-medium">
                {{ $allocation }}%
            </span>
            <span class="px-2 py-1 bg-gray-100 text-gray-700 rounded text-sm font-medium">
                {{ $couponCount }} {{ Str::plural('kupon', $couponCount) }}
            </span>
        </div>
    </div>

    <!-- Coupons -->
    <div class="space-y-4">
        @foreach($coupons as $coupon)
            <div class="border border-gray-200 rounded-lg p-4">
                <div class="flex flex-wrap gap-2 mb-2">
                    @foreach($coupon->numbers as $number)
                        <x-number-ball :number="$number" :status="$coupon->status ?? 'neutral'" size="md" />
                    @endforeach
                </div>

                @if($strategy === 'core' && isset($coupon->confidence))
                    <div class="flex items-center space-x-1 text-sm text-gray-600">
                        <span>Confidence:</span>
                        <span class="font-semibold text-{{ $config['color'] }}-600">
                            {{ number_format($coupon->confidence * 100, 1) }}%
                        </span>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <!-- Collapsible Explanation -->
    <div x-data="{ expanded: false }" class="mt-4">
        <button @click="expanded = !expanded"
                class="flex items-center justify-between w-full text-left text-sm font-medium text-gray-700 hover:text-gray-900">
            <span>Dlaczego te liczby?</span>
            <svg :class="{ 'rotate-180': expanded }"
                 class="w-5 h-5 transition-transform"
                 fill="currentColor"
                 viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"/>
            </svg>
        </button>

        <div x-show="expanded"
             x-collapse
             class="mt-2 text-sm text-gray-600">
            {{ $explanation }}
        </div>
    </div>
</div>
```

---

#### `components.toast-container.blade.php`
**Props:** Brak (używa Alpine Store)

**Interakcje:** Alpine.js store (global state)

**Implementacja:**
```blade
<div x-data
     class="fixed top-4 right-4 z-50 space-y-2 max-w-sm"
     aria-live="polite">
    <template x-for="toast in $store.toasts.items" :key="toast.id">
        <div x-show="true"
             x-transition:enter="transform transition ease-out duration-300"
             x-transition:enter-start="translate-x-full opacity-0"
             x-transition:enter-end="translate-x-0 opacity-100"
             x-transition:leave="transform transition ease-in duration-200"
             x-transition:leave-start="translate-x-0 opacity-100"
             x-transition:leave-end="translate-x-full opacity-0"
             :class="{
                 'bg-green-500': toast.type === 'success',
                 'bg-yellow-500': toast.type === 'warning',
                 'bg-red-500': toast.type === 'error'
             }"
             class="relative px-6 py-4 rounded-lg shadow-xl text-white">

            <div class="flex items-start gap-3">
                <!-- Icon -->
                <svg class="w-6 h-6 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <template x-if="toast.type === 'success'">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                    </template>
                    <template x-if="toast.type === 'warning'">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"/>
                    </template>
                    <template x-if="toast.type === 'error'">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"/>
                    </template>
                </svg>

                <!-- Message -->
                <p class="text-sm font-medium flex-1" x-text="toast.message"></p>

                <!-- Close Button -->
                <button @click="$store.toasts.remove(toast.id)"
                        class="flex-shrink-0 hover:opacity-75 transition">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"/>
                    </svg>
                </button>
            </div>
        </div>
    </template>
</div>
```

---

#### `components.loading-skeleton.blade.php`
**Props:**
- `type` (string) - 'basket' | 'card' | 'list'

**Implementacja (basket variant):**
```blade
@props(['type' => 'basket'])

@if($type === 'basket')
    <div class="bg-white rounded-lg shadow-md p-6 animate-pulse">
        <!-- Header skeleton -->
        <div class="flex items-center justify-between mb-4">
            <div class="h-6 bg-gray-300 rounded w-32"></div>
            <div class="flex space-x-2">
                <div class="h-6 bg-gray-300 rounded w-12"></div>
                <div class="h-6 bg-gray-300 rounded w-16"></div>
            </div>
        </div>

        <!-- Coupons skeleton -->
        <div class="space-y-4">
            @for($i = 0; $i < 3; $i++)
                <div class="border border-gray-200 rounded-lg p-4">
                    <div class="flex gap-2">
                        @for($j = 0; $j < 5; $j++)
                            <div class="w-12 h-12 bg-gray-300 rounded-full"></div>
                        @endfor
                    </div>
                </div>
            @endfor
        </div>
    </div>
@endif
```

---

#### `components.modal.blade.php`
**Props:**
- `name` (string) - unique identifier
- `title` (string)
- `maxWidth` (string) - 'sm' | 'md' | 'lg'

**Interakcje:** Alpine.js (x-show, x-trap)

**Przykład użycia:**
```blade
<x-modal name="delete-session" title="Potwierdź usunięcie" max-width="md">
    <p>Czy na pewno chcesz usunąć tę sesję?</p>

    <x-slot:footer>
        <button @click="$dispatch('close-modal', 'delete-session')">Anuluj</button>
        <button @click="confirmDelete()">Usuń</button>
    </x-slot:footer>
</x-modal>
```

**Implementacja:**
```blade
@props([
    'name',
    'title',
    'maxWidth' => 'md'
])

@php
$maxWidthClasses = [
    'sm' => 'max-w-sm',
    'md' => 'max-w-md',
    'lg' => 'max-w-lg',
    'xl' => 'max-w-xl'
];
@endphp

<div x-data="{ show: false }"
     x-show="show"
     @open-modal.window="if ($event.detail === '{{ $name }}') show = true"
     @close-modal.window="if ($event.detail === '{{ $name }}') show = false"
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 overflow-y-auto"
     style="display: none;">

    <!-- Backdrop -->
    <div class="fixed inset-0 bg-black bg-opacity-50" @click="show = false"></div>

    <!-- Modal -->
    <div class="flex items-center justify-center min-h-screen p-4">
        <div x-trap.noscroll="show"
             class="relative bg-white rounded-lg shadow-xl {{ $maxWidthClasses[$maxWidth] }} w-full"
             @click.away="show = false">

            <!-- Header -->
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">{{ $title }}</h3>
            </div>

            <!-- Body -->
            <div class="px-6 py-4">
                {{ $slot }}
            </div>

            <!-- Footer -->
            @isset($footer)
                <div class="px-6 py-4 border-t border-gray-200 flex justify-end space-x-2">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
```

---

## 4. User Journey & Interaction Flow

### 4.1 Główny Proces: Generowanie Strategii

#### Krok 1: Stan Początkowy Formularza

**Lokalizacja:** `/dashboard`

**Elementy formularza:**
1. **Textarea "Opisz swój sen"**
   - Alpine model: `x-model="dreamText"`
   - Licznik znaków: `<span x-text="dreamText.length"></span> / 500`
   - Walidacja: 10-500 znaków
   - Helper text: Dynamiczny (neutral → error → success)

2. **Input "Budżet"**
   - Alpine model: `x-model.number="budget"`
   - Type: number, step: 0.50, min: 7.50
   - Walidacja: >= 7.50 PLN (minimum 3 kupony × 2.50 PLN)

3. **Date picker "Data losowania"**
   - Alpine model: `x-model="targetDate"`
   - Input type="date", min="today"
   - Walidacja: tylko przyszłe daty

4. **Radio "Slot czasowy"**
   - Alpine model: `x-model="timeSlot"`
   - Opcje: afternoon (14:00) | evening (22:00)

5. **Submit button**
   - Disabled gdy: `!isFormValid` (computed property)
   - Loading state: spinner + tekst "Generuję..."

**Walidacja frontendowa (Alpine.js):**
```javascript
get isFormValid() {
    return this.dreamText.length >= 10
        && this.dreamText.length <= 500
        && this.budget >= 7.50
        && this.targetDate !== ''
        && this.isDateInFuture(this.targetDate);
},

isDateInFuture(dateString) {
    const selected = new Date(dateString);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    return selected >= today;
}
```

**UI State:**
- Submit button disabled z opacity-50 gdy invalid
- Helper text pod textarea:
  - Default (szary): "Min. 10 znaków, max. 500"
  - Error (czerwony): "Zbyt krótki opis" (< 10)
  - Success (zielony): "✓" (>= 10)

---

#### Krok 2: Stan Loading

**Trigger:** Click na "Generuj strategię" → `generateSession()`

**Akcje:**
1. Set `this.loading = true`
2. Reset `this.error = null`, `this.loadingMessageIndex = 0`
3. AJAX POST `/api/sessions` z payload
4. Formularz disabled (wszystkie inputy + button)
5. Scroll do sekcji wyników (smooth)

**UI Loading State:**

**A. Skeleton Screens (3 koszyki):**
```blade
<div x-show="loading" class="space-y-6">
    <x-loading-skeleton type="basket" />
    <x-loading-skeleton type="basket" />
    <x-loading-skeleton type="basket" />
</div>
```

**B. Rotujące komunikaty tekstowe:**
```blade
<div x-show="loading" class="text-center py-8">
    <svg class="animate-spin h-12 w-12 mx-auto text-blue-600" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
    </svg>
    <p class="mt-4 text-lg font-medium text-gray-700" x-text="currentLoadingMessage"></p>
</div>
```

**Komunikaty (rotacja co 800ms):**
- "Analiza symboli snu..."
- "Konsultacja z modelem ML..."
- "Obliczanie prawdopodobieństw..."
- "Przygotowywanie strategii..."

**Implementacja rotacji:**
```javascript
init() {
    setInterval(() => {
        if (this.loading) {
            this.loadingMessageIndex = (this.loadingMessageIndex + 1) % this.loadingMessages.length;
        }
    }, 800);
}
```

---

#### Krok 3: Prezentacja Wyników

**Trigger:** Sukces AJAX → `this.result = data.data`

**Struktura danych (response):**
```json
{
  "data": {
    "id": 123,
    "created_at": "2024-01-15T14:30:00Z",
    "baskets": {
      "core": {
        "allocation_percent": 20,
        "coupon_count": 4,
        "coupons": [
          {
            "id": 456,
            "numbers": [12, 23, 45, 67, 78],
            "confidence": 0.7823
          }
        ],
        "explanation": "..."
      },
      "shadow": { /* ... */ },
      "astro": { /* ... */ }
    },
    "ai_available": true
  }
}
```

**UI Wyników:**

**Desktop: Horizontal Tabs**
```blade
<div x-show="result !== null" class="hidden md:block">
    <div x-data="{ activeTab: 'core' }">
        <!-- Tab Navigation -->
        <div class="border-b border-gray-200">
            <nav class="flex space-x-8">
                <button @click="activeTab = 'core'"
                        :class="activeTab === 'core' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500'"
                        class="py-4 px-1 border-b-2 font-medium text-sm">
                    <span class="flex items-center space-x-2">
                        <span>🎯 CORE</span>
                        <span class="text-xs opacity-75">• 20% • 4 kupony</span>
                    </span>
                </button>

                <button @click="activeTab = 'shadow'"
                        :class="activeTab === 'shadow' ? 'border-purple-600 text-purple-600' : 'border-transparent text-gray-500'"
                        class="py-4 px-1 border-b-2 font-medium text-sm">
                    <span class="flex items-center space-x-2">
                        <span>🌙 SHADOW</span>
                        <span class="text-xs opacity-75">• 30% • 6 kuponów</span>
                    </span>
                </button>

                <button @click="activeTab = 'astro'"
                        :class="activeTab === 'astro' ? 'border-amber-500 text-amber-600' : 'border-transparent text-gray-500'"
                        class="py-4 px-1 border-b-2 font-medium text-sm">
                    <span class="flex items-center space-x-2">
                        <span>✨ ASTRO</span>
                        <span class="text-xs opacity-75">• 50% • 10 kuponów</span>
                    </span>
                </button>
            </nav>
        </div>

        <!-- Tab Content -->
        <div class="mt-6">
            <div x-show="activeTab === 'core'">
                <x-basket-card
                    strategy="core"
                    :allocation="result.baskets.core.allocation_percent"
                    :coupon-count="result.baskets.core.coupon_count"
                    :coupons="result.baskets.core.coupons"
                    :explanation="result.baskets.core.explanation"
                />
            </div>

            <div x-show="activeTab === 'shadow'" style="display: none;">
                <!-- Shadow basket -->
            </div>

            <div x-show="activeTab === 'astro'" style="display: none;">
                <!-- Astro basket -->
            </div>
        </div>
    </div>
</div>
```

**Mobile: Stacked Cards + Navigation Dots**
```blade
<div x-show="result !== null" class="md:hidden">
    <!-- Navigation Dots -->
    <div class="flex justify-center gap-2 mb-4 sticky top-0 bg-gray-50 py-3 z-10">
        <button @click="scrollToBasket(0)"
                :class="activeBasketIndex === 0 ? 'bg-blue-600 w-8' : 'bg-gray-300 w-2'"
                class="h-2 rounded-full transition-all"></button>
        <button @click="scrollToBasket(1)"
                :class="activeBasketIndex === 1 ? 'bg-purple-600 w-8' : 'bg-gray-300 w-2'"
                class="h-2 rounded-full transition-all"></button>
        <button @click="scrollToBasket(2)"
                :class="activeBasketIndex === 2 ? 'bg-amber-500 w-8' : 'bg-gray-300 w-2'"
                class="h-2 rounded-full transition-all"></button>
    </div>

    <!-- Stacked Cards -->
    <div class="space-y-6">
        <div id="basket-core">
            <x-basket-card strategy="core" /* ... */ />
        </div>
        <div id="basket-shadow">
            <x-basket-card strategy="shadow" /* ... */ />
        </div>
        <div id="basket-astro">
            <x-basket-card strategy="astro" /* ... */ />
        </div>
    </div>
</div>
```

**Intersection Observer dla sticky header (mobile):**
```javascript
init() {
    // Track which basket is in viewport
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const index = ['core', 'shadow', 'astro'].indexOf(
                    entry.target.id.replace('basket-', '')
                );
                this.activeBasketIndex = index;
            }
        });
    }, { threshold: 0.5 });

    document.querySelectorAll('[id^="basket-"]').forEach(el => {
        observer.observe(el);
    });
}
```

---

#### Krok 4: Obsługa Błędów

**Scenariusze:**

**A. Błąd walidacji backendowej (422)**
```javascript
if (response.status === 422) {
    const errors = data.errors; // { dream_text: ["..."], budget: ["..."] }

    // Mapowanie na pola formularza
    this.fieldErrors = errors;

    // Toast
    this.$dispatch('toast', {
        type: 'error',
        message: 'Popraw błędy w formularzu'
    });
}
```

**UI:**
- Pola z errorami: border-red-500
- Helper text (czerwony) pod każdym polem: `errors.dream_text[0]`

**B. Serwis ML niedostępny (503)**
```javascript
if (response.status === 503) {
    this.$dispatch('toast', {
        type: 'error',
        message: data.message || 'Serwis tymczasowo niedostępny. Spróbuj ponownie za chwilę.'
    });

    // Opcjonalnie: przycisk "Spróbuj ponownie"
    this.showRetryButton = true;
}
```

**C. Fallback Gemini (200 + ai_available: false)**
```javascript
if (response.ok && !data.data.ai_available) {
    // Wyniki dostarczone, ale bez interpretacji snu
    this.result = data.data;

    // Warning toast
    this.$dispatch('toast', {
        type: 'warning',
        message: 'Interpretacja snu tymczasowo niedostępna. Używam analizy statystycznej.'
    });
}
```

**UI:**
- Koszyk CORE: kupony z top-5 ML (zamiast Gemini-selected)
- W sekcji "Dlaczego te liczby?": komunikat "Analiza oparta na czystych danych statystycznych (interpretacja snu chwilowo niedostępna)"

**D. Rate Limit (429)**
```javascript
if (response.status === 429) {
    const retryAfter = response.headers.get('Retry-After') || 60;

    this.$dispatch('toast', {
        type: 'warning',
        message: `Zbyt wiele żądań. Spróbuj ponownie za ${retryAfter} sekund.`
    });

    // Disable submit na retryAfter sekund
    this.submitDisabledUntil = Date.now() + (retryAfter * 1000);
}
```

**E. Network Error**
```javascript
catch (e) {
    this.$dispatch('toast', {
        type: 'error',
        message: 'Błąd połączenia. Sprawdź internet i spróbuj ponownie.'
    });
}
```

---

### 4.2 Proces: Przeglądanie Historii

**Flow:**
1. User klika "Historia" w nawigacji
2. Redirect `/history` → Blade renderuje layout + inject initial data
3. Alpine.js `sessionHistory` component inicjalizuje
4. Lazy load pierwszych 10 sesji (AJAX GET `/api/sessions?page=1`)
5. User scrolluje do dołu → lazy load next page
6. User klika "Usuń" → modal potwierdzenia → AJAX DELETE → update local state

---

### 4.3 Proces: Edycja Profilu

**Flow:**
1. User klika "Profil" w nawigacji
2. Blade renderuje formularz z current data (`@json($user)`)
3. User edytuje pola (Alpine.js `x-model`)
4. Computed property `hasChanges` active przycisk "Zapisz"
5. User klika "Zapisz" → AJAX PUT `/api/user` → toast success → update UI

---

## 5. Zarządzanie Stanem i API

### 5.1 Store Globalny (Toast Notifications)

**Plik:** `resources/js/stores/toasts.js`

```javascript
import Alpine from 'alpinejs';

Alpine.store('toasts', {
    items: [],
    nextId: 1,

    add(toast) {
        const id = this.nextId++;
        const item = {
            id,
            type: toast.type || 'info',
            message: toast.message,
            duration: toast.duration || 5000
        };

        this.items.push(item);

        // Auto-dismiss
        if (item.duration > 0) {
            setTimeout(() => this.remove(id), item.duration);
        }
    },

    remove(id) {
        this.items = this.items.filter(t => t.id !== id);
    },

    clear() {
        this.items = [];
    }
});

// Global event listener
document.addEventListener('toast', (e) => {
    Alpine.store('toasts').add(e.detail);
});
```

**Użycie:**
```javascript
// Z Alpine component
this.$dispatch('toast', {
    type: 'success',
    message: 'Operacja zakończona sukcesem'
});

// Z vanilla JS
window.dispatchEvent(new CustomEvent('toast', {
    detail: {
        type: 'error',
        message: 'Wystąpił błąd'
    }
}));
```

---

### 5.2 Komunikacja z API (Fetch Wrapper)

**Plik:** `resources/js/utils/api.js`

```javascript
class API {
    constructor() {
        this.baseUrl = '/api';
        this.csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    }

    async request(endpoint, options = {}) {
        const url = endpoint.startsWith('http') ? endpoint : `${this.baseUrl}${endpoint}`;

        const config = {
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': this.csrfToken,
                ...options.headers
            },
            ...options
        };

        try {
            const response = await fetch(url, config);
            const data = await response.json();

            if (!response.ok) {
                throw new APIError(data.message || 'Request failed', response.status, data);
            }

            return { data, response };

        } catch (error) {
            if (error instanceof APIError) {
                throw error;
            }
            throw new APIError('Network error', 0, { originalError: error });
        }
    }

    get(endpoint, params = {}) {
        const query = new URLSearchParams(params).toString();
        const url = query ? `${endpoint}?${query}` : endpoint;
        return this.request(url, { method: 'GET' });
    }

    post(endpoint, body) {
        return this.request(endpoint, {
            method: 'POST',
            body: JSON.stringify(body)
        });
    }

    put(endpoint, body) {
        return this.request(endpoint, {
            method: 'PUT',
            body: JSON.stringify(body)
        });
    }

    patch(endpoint, body) {
        return this.request(endpoint, {
            method: 'PATCH',
            body: JSON.stringify(body)
        });
    }

    delete(endpoint) {
        return this.request(endpoint, { method: 'DELETE' });
    }
}

class APIError extends Error {
    constructor(message, status, data) {
        super(message);
        this.name = 'APIError';
        this.status = status;
        this.data = data;
    }
}

export const api = new API();
```

**Użycie:**
```javascript
import { api } from './utils/api.js';

// GET
const { data } = await api.get('/sessions', { page: 1, per_page: 10 });

// POST
const { data } = await api.post('/sessions', {
    dream_text: 'My dream...',
    budget: 50.00
});

// Error handling
try {
    const { data } = await api.post('/sessions', payload);
} catch (error) {
    if (error.status === 422) {
        // Validation errors
        console.error(error.data.errors);
    } else if (error.status === 503) {
        // Service unavailable
        this.$dispatch('toast', { type: 'error', message: error.message });
    }
}
```

---

### 5.3 Persystencja (Alpine.$persist)

**Setup:** Plugin `@alpinejs/persist`

**Instalacja:**
```javascript
// resources/js/app.js
import Alpine from 'alpinejs';
import persist from '@alpinejs/persist';

Alpine.plugin(persist);
Alpine.start();
```

**Użycie:**
```javascript
Alpine.data('sessionGenerator', () => ({
    // Persisted fields (localStorage)
    dreamText: Alpine.$persist('').as('draft_dream'),
    budget: Alpine.$persist(7.50).as('draft_budget'),

    // Non-persisted
    loading: false,
    result: null,

    clearDrafts() {
        localStorage.removeItem('draft_dream');
        localStorage.removeItem('draft_budget');
        this.dreamText = '';
        this.budget = 7.50;
    }
}))
```

**Zachowanie:**
- Drafty zapisywane automatycznie przy każdej zmianie
- Przywracane po refresh strony
- Usuwane po successful submit

---

## 6. Wytyczne Dostępności (A11y)

### 6.1 Semantic HTML

**✓ DO:**
```blade
<main role="main">
    <h1>Generator Strategii</h1>

    <form aria-labelledby="form-heading">
        <h2 id="form-heading" class="sr-only">Formularz generacji kuponów</h2>

        <label for="dream-input">Opisz swój sen</label>
        <textarea id="dream-input" aria-describedby="dream-help"></textarea>
        <p id="dream-help" class="text-sm text-gray-600">Min. 10 znaków</p>
    </form>
</main>
```

**✗ AVOID:**
```blade
<div class="main">
    <div class="title">Generator Strategii</div>

    <div>
        <span>Opisz swój sen</span>
        <textarea></textarea>
        <span>Min. 10 znaków</span>
    </div>
</div>
```

---

### 6.2 Keyboard Navigation

**Focus Management:**
```blade
<!-- Skip link (hidden, visible on focus) -->
<a href="#main-content"
   class="sr-only focus:not-sr-only focus:absolute focus:top-0 focus:left-0 focus:z-50 focus:px-4 focus:py-2 focus:bg-blue-600 focus:text-white">
    Przejdź do treści
</a>

<!-- Interactive elements z focus ring -->
<button class="focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:outline-none">
    Kliknij
</button>

<!-- Tabs z keyboard support -->
<div role="tablist" aria-label="Koszyki strategii">
    <button role="tab"
            :aria-selected="activeTab === 'core'"
            :tabindex="activeTab === 'core' ? 0 : -1"
            @keydown.arrow-right="nextTab()"
            @keydown.arrow-left="prevTab()">
        CORE
    </button>
</div>
```

**Keyboard Shortcuts:**
- Tab: Next focusable element
- Shift+Tab: Previous focusable element
- Enter/Space: Activate button/link
- Arrow keys: Navigate tabs/radio buttons
- Escape: Close modal/dropdown

---

### 6.3 ARIA Labels i Live Regions

**Loading States:**
```blade
<div x-show="loading"
     role="status"
     aria-live="polite"
     aria-atomic="true">
    <span class="sr-only">Trwa generowanie strategii...</span>
    <span aria-hidden="true" x-text="currentLoadingMessage"></span>
</div>
```

**Error Messages:**
```blade
<div x-show="error"
     role="alert"
     aria-live="assertive"
     class="text-red-600">
    <span x-text="error"></span>
</div>
```

**Number Balls:**
```blade
<div role="group" aria-label="Kupon 1">
    @foreach($numbers as $number)
        <span role="text"
              aria-label="Liczba {{ $number }}"
              class="number-ball {{ $status }}">
            {{ $number }}
        </span>
    @endforeach
</div>
```

**Collapsible Sections:**
```blade
<button @click="expanded = !expanded"
        :aria-expanded="expanded"
        aria-controls="explanation-1">
    Dlaczego te liczby?
</button>

<div id="explanation-1"
     x-show="expanded"
     x-collapse
     role="region"
     aria-labelledby="explanation-btn-1">
    {{ $explanation }}
</div>
```

---

### 6.4 Color Contrast (WCAG AA)

**Sprawdzane kombinacje:**

| Element | Tło | Tekst | Kontrast | Status |
|---------|-----|-------|----------|--------|
| Body text | #FFFFFF | #1F2937 (gray-800) | 14.7:1 | ✓ AAA |
| Button primary | #2563EB (blue-600) | #FFFFFF | 7.4:1 | ✓ AAA |
| CORE accent | #2563EB | #FFFFFF | 7.4:1 | ✓ AAA |
| SHADOW accent | #9333EA (purple-600) | #FFFFFF | 5.2:1 | ✓ AA |
| ASTRO accent | #D97706 (amber-600) | #FFFFFF | 4.6:1 | ✓ AA |
| Success | #22C55E (green-500) | #FFFFFF | 3.4:1 | ⚠ Use darker |
| Error | #EF4444 (red-500) | #FFFFFF | 3.9:1 | ⚠ Use darker |

**Fixed:**
- Success: #16A34A (green-600) → 4.5:1 ✓
- Error: #DC2626 (red-600) → 4.5:1 ✓

---

### 6.5 Screen Reader Support

**sr-only Utility:**
```css
.sr-only {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    border-width: 0;
}

.focus\:not-sr-only:focus {
    position: static;
    width: auto;
    height: auto;
    padding: inherit;
    margin: inherit;
    overflow: visible;
    clip: auto;
    white-space: normal;
}
```

**Przykłady użycia:**
```blade
<!-- Icon-only button -->
<button aria-label="Usuń sesję">
    <svg aria-hidden="true"><!-- trash icon --></svg>
    <span class="sr-only">Usuń</span>
</button>

<!-- Decorative images -->
<img src="logo.png" alt="" role="presentation">

<!-- Loading spinner -->
<div class="spinner" aria-hidden="true"></div>
<span class="sr-only">Ładowanie...</span>
```

---

### 6.6 Form Accessibility

**Required Fields:**
```blade
<label for="dream-input">
    Opisz swój sen
    <span class="text-red-500" aria-label="pole wymagane">*</span>
</label>
<textarea id="dream-input"
          name="dream_text"
          aria-required="true"
          aria-describedby="dream-help dream-error"></textarea>
<p id="dream-help" class="text-sm text-gray-600">Min. 10 znaków</p>
<p id="dream-error"
   x-show="errors.dream_text"
   class="text-sm text-red-600"
   role="alert"
   x-text="errors.dream_text"></p>
```

**Fieldset dla Radio Groups:**
```blade
<fieldset>
    <legend class="text-sm font-medium text-gray-700 mb-2">Slot czasowy</legend>
    <div class="space-y-2">
        <label class="flex items-center">
            <input type="radio" name="time_slot" value="afternoon" x-model="timeSlot">
            <span class="ml-2">Popołudnie (14:00)</span>
        </label>
        <label class="flex items-center">
            <input type="radio" name="time_slot" value="evening" x-model="timeSlot">
            <span class="ml-2">Wieczór (22:00)</span>
        </label>
    </div>
</fieldset>
```

---

## 7. Tailwind Config i Design Tokens

### 7.1 tailwind.config.js

```javascript
/** @type {import('tailwindcss').Config} */
export default {
    content: [
        "./resources/**/*.blade.php",
        "./resources/**/*.js",
    ],

    theme: {
        extend: {
            colors: {
                // Strategy colors
                'core': {
                    50: '#eff6ff',
                    100: '#dbeafe',
                    200: '#bfdbfe',
                    300: '#93c5fd',
                    400: '#60a5fa',
                    500: '#3b82f6',
                    600: '#2563eb', // Primary
                    700: '#1d4ed8',
                    800: '#1e40af',
                    900: '#1e3a8a',
                },
                'shadow': {
                    50: '#faf5ff',
                    100: '#f3e8ff',
                    200: '#e9d5ff',
                    300: '#d8b4fe',
                    400: '#c084fc',
                    500: '#a855f7',
                    600: '#9333ea', // Primary
                    700: '#7e22ce',
                    800: '#6b21a8',
                    900: '#581c87',
                },
                'astro': {
                    50: '#fffbeb',
                    100: '#fef3c7',
                    200: '#fde68a',
                    300: '#fcd34d',
                    400: '#fbbf24',
                    500: '#f59e0b',
                    600: '#d97706', // Primary (accessible)
                    700: '#b45309',
                    800: '#92400e',
                    900: '#78350f',
                },
            },

            fontFamily: {
                sans: ['Inter', 'system-ui', 'sans-serif'],
            },

            fontSize: {
                'xs': ['0.75rem', { lineHeight: '1rem' }],
                'sm': ['0.875rem', { lineHeight: '1.25rem' }],
                'base': ['1rem', { lineHeight: '1.5rem' }],
                'lg': ['1.125rem', { lineHeight: '1.75rem' }],
                'xl': ['1.25rem', { lineHeight: '1.75rem' }],
                '2xl': ['1.5rem', { lineHeight: '2rem' }],
            },

            spacing: {
                'safe': 'env(safe-area-inset-bottom)', // iOS notch
            },

            boxShadow: {
                'glow-blue': '0 0 20px rgba(37, 99, 235, 0.5)',
                'glow-purple': '0 0 20px rgba(147, 51, 234, 0.5)',
                'glow-amber': '0 0 20px rgba(217, 119, 6, 0.5)',
            },

            animation: {
                'fade-in': 'fadeIn 0.3s ease-in',
                'slide-up': 'slideUp 0.3s ease-out',
                'pulse-slow': 'pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite',
            },

            keyframes: {
                fadeIn: {
                    '0%': { opacity: '0' },
                    '100%': { opacity: '1' },
                },
                slideUp: {
                    '0%': { transform: 'translateY(10px)', opacity: '0' },
                    '100%': { transform: 'translateY(0)', opacity: '1' },
                },
            },
        },
    },

    plugins: [
        require('@tailwindcss/forms'),
        require('@tailwindcss/typography'),
    ],
}
```

---

## 8. Podsumowanie i Następne Kroki

### 8.1 Kluczowe Decyzje Architektoniczne

| Aspekt | Decyzja |
|--------|---------|
| **Model Renderowania** | Hybrydowy SSR (Blade) + Islands of Interactivity (Alpine.js) |
| **Styling** | Tailwind CSS utility-first, Mobile-First approach |
| **Stan Aplikacji** | Component local (Alpine x-data) + Global store (toasts) |
| **Routing** | Server-side (Laravel routes) z pełnymi przeładowaniami |
| **API Communication** | Fetch API + CSRF token, custom wrapper dla error handling |
| **Form Validation** | Hybrydowa: Alpine.js (UX) + Laravel FormRequest (security) |
| **Loading States** | Skeleton screens + rotating messages (perceived performance) |
| **Error Handling** | Multi-level: inline errors + toast notifications + graceful degradation |
| **Responsywność** | Breakpointy Tailwind, różne layouty mobile/desktop |
| **Accessibility** | WCAG 2.1 Level AA, semantic HTML, ARIA labels, keyboard navigation |

---

### 8.2 Struktura Katalogów

```
resources/
├── views/
│   ├── layouts/
│   │   ├── app.blade.php (główny layout dla zalogowanych)
│   │   ├── guest.blade.php (landing page)
│   │   └── minimal.blade.php (onboarding, bez nav)
│   ├── components/
│   │   ├── navigation/
│   │   │   ├── top-nav.blade.php
│   │   │   └── bottom-nav.blade.php
│   │   ├── number-ball.blade.php
│   │   ├── basket-card.blade.php
│   │   ├── loading-skeleton.blade.php
│   │   ├── toast-container.blade.php
│   │   └── modal.blade.php
│   ├── welcome.blade.php (landing page)
│   ├── onboarding.blade.php
│   ├── dashboard.blade.php (generator)
│   ├── history/
│   │   ├── index.blade.php (lista sesji)
│   │   └── show.blade.php (szczegóły sesji)
│   ├── stats.blade.php
│   ├── profile.blade.php
│   └── draws/
│       └── index.blade.php
├── js/
│   ├── app.js (Alpine.js bootstrap)
│   ├── components/
│   │   ├── sessionGenerator.js
│   │   ├── sessionHistory.js
│   │   └── profileEditor.js
│   ├── stores/
│   │   └── toasts.js
│   └── utils/
│       └── api.js
└── css/
    └── app.css (Tailwind imports)
```

---

### 8.3 Następne Kroki Implementacji

**Faza 1: Foundation (Priorytet P0)**
1. ✅ Setup Tailwind config z custom kolorami
2. ✅ Utworzenie base layouts (app, guest, minimal)
3. ✅ Implementacja navigation components (top + bottom)
4. ✅ Setup Alpine.js + plugins (persist, collapse)
5. ✅ Utworzenie toast system (store + container component)

**Faza 2: Core Components (Priorytet P0)**
6. ✅ Implementacja `number-ball.blade.php`
7. ✅ Implementacja `basket-card.blade.php`
8. ✅ Implementacja `loading-skeleton.blade.php`
9. ✅ Implementacja `modal.blade.php`
10. ✅ Utworzenie API wrapper (`utils/api.js`)

**Faza 3: Główne Widoki (Priorytet P0)**
11. Implementacja `welcome.blade.php` (landing)
12. Implementacja `onboarding.blade.php` + Alpine component
13. Implementacja `dashboard.blade.php` + `sessionGenerator.js`
14. Implementacja `history/index.blade.php` + `sessionHistory.js`
15. Implementacja `history/show.blade.php`

**Faza 4: Pozostałe Widoki (Priorytet P1)**
16. Implementacja `profile.blade.php` + `profileEditor.js`
17. Implementacja `stats.blade.php`
18. Implementacja `draws/index.blade.php`

**Faza 5: Testing & Optimization (Priorytet P1)**
19. Testy responsywności (Chrome DevTools + rzeczywiste urządzenia)
20. Accessibility audit (Lighthouse + axe DevTools)
21. Performance optimization (lazy loading, code splitting)
22. Cross-browser testing (BrowserStack)

**Faza 6: Polish & Documentation (Priorytet P2)**
23. A/B testing kluczowych decyzji UI
24. Dokumentacja komponentów (Storybook?)
25. Style guide dla zespołu
26. User testing i iteracje

---

## 9. Ustawienia Vertex AI (Integracja Google AI)

### 9.1 Przegląd Funkcjonalności

Użytkownicy mogą opcjonalnie skonfigurować własny klucz API Vertex AI (Google Cloud), aby uzyskać:
- Dokładniejsze interpretacje snów
- Bardziej spersonalizowane wyniki w koszyku CORE
- Wyższy priorytet przetwarzania

Bez konfiguracji Vertex AI system działa w trybie podstawowym (fallback na ML bez interpretacji snów).

### 9.2 Widok: Ustawienia Vertex AI

- **Plik:** `resources/views/settings/vertex-ai.blade.php`
- **Route:** `GET /settings/vertex-ai` (auth middleware)
- **Typ:** Interaktywny (formularz konfiguracji)
- **Komponenty Alpine:** `vertexAiSettings`

**Kluczowe elementy:**

1. **Status Section:**
   - Badge: "Skonfigurowane" (zielony) / "Nieskonfigurowane" (szary)
   - Informacja o korzyściach z Vertex AI

2. **Formularz konfiguracji:**
   - Input: Google Cloud Project ID
   - Textarea: Service Account JSON Key (encrypted storage)
   - Select: Region (us-central1, europe-west1, etc.)
   - Checkbox: "Włącz interpretację snów przez AI"

3. **Sekcja testowa:**
   - Przycisk "Testuj połączenie"
   - Status testu (success/error)

4. **Akcje:**
   - "Zapisz ustawienia"
   - "Usuń konfigurację" (z potwierdzeniem)

**Layout:** `layouts.app`

**Alpine.js Component:**
```javascript
Alpine.data('vertexAiSettings', (config) => ({
    // Form data
    projectId: config?.project_id || '',
    serviceAccountKey: '', // Never pre-filled for security
    region: config?.region || 'europe-west1',
    enabled: config?.enabled ?? false,

    // UI state
    saving: false,
    testing: false,
    testResult: null,
    showDeleteModal: false,
    hasExistingConfig: !!config?.project_id,

    // Validation
    get isFormValid() {
        return this.projectId.trim().length > 0
            && (this.hasExistingConfig || this.serviceAccountKey.trim().length > 0)
            && this.region.length > 0;
    },

    async testConnection() {
        this.testing = true;
        this.testResult = null;

        try {
            const response = await fetch('/api/settings/vertex-ai/test', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    project_id: this.projectId,
                    service_account_key: this.serviceAccountKey || undefined,
                    region: this.region
                })
            });

            const data = await response.json();

            this.testResult = {
                success: response.ok,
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

        try {
            const response = await fetch('/api/settings/vertex-ai', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    project_id: this.projectId,
                    service_account_key: this.serviceAccountKey || undefined,
                    region: this.region,
                    enabled: this.enabled
                })
            });

            if (response.ok) {
                this.hasExistingConfig = true;
                this.serviceAccountKey = ''; // Clear for security
                this.$dispatch('toast', {
                    type: 'success',
                    message: 'Ustawienia Vertex AI zostały zapisane'
                });
            } else {
                const data = await response.json();
                throw new Error(data.message);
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
        try {
            const response = await fetch('/api/settings/vertex-ai', {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            if (response.ok) {
                this.projectId = '';
                this.serviceAccountKey = '';
                this.region = 'europe-west1';
                this.enabled = false;
                this.hasExistingConfig = false;
                this.showDeleteModal = false;

                this.$dispatch('toast', {
                    type: 'success',
                    message: 'Konfiguracja Vertex AI została usunięta'
                });
            }

        } catch (e) {
            this.$dispatch('toast', {
                type: 'error',
                message: 'Nie udało się usunąć konfiguracji'
            });
        }
    }
}))
```

**Blade Template Structure:**
```blade
@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto">
    {{-- Page Header --}}
    <div class="mb-6">
        <nav class="text-sm text-gray-500 mb-2">
            <a href="/profile" class="hover:text-blue-600">Profil</a>
            <span class="mx-2">/</span>
            <span class="text-gray-900">Ustawienia Vertex AI</span>
        </nav>
        <h1 class="text-2xl font-bold text-gray-900">Ustawienia Vertex AI</h1>
        <p class="text-sm text-gray-600 mt-1">
            Skonfiguruj integrację z Google Cloud dla dokładniejszych interpretacji snów
        </p>
    </div>

    <div x-data="vertexAiSettings(@json($vertexAiConfig))" class="space-y-6">
        {{-- Status Card --}}
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-gray-800">Status integracji</h2>
                <span x-show="hasExistingConfig && enabled"
                      class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-medium">
                    <i class="fa-solid fa-check mr-1"></i> Aktywne
                </span>
                <span x-show="hasExistingConfig && !enabled"
                      class="px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-sm font-medium">
                    <i class="fa-solid fa-pause mr-1"></i> Wstrzymane
                </span>
                <span x-show="!hasExistingConfig"
                      class="px-3 py-1 bg-gray-100 text-gray-600 rounded-full text-sm font-medium">
                    <i class="fa-solid fa-xmark mr-1"></i> Nieskonfigurowane
                </span>
            </div>

            {{-- Benefits List --}}
            <div class="bg-blue-50 rounded-lg p-4">
                <h3 class="font-medium text-blue-900 mb-2">Korzyści z Vertex AI:</h3>
                <ul class="text-sm text-blue-800 space-y-1">
                    <li><i class="fa-solid fa-sparkles mr-2"></i>Dokładniejsza interpretacja symboli snu</li>
                    <li><i class="fa-solid fa-brain mr-2"></i>Spersonalizowane wyjaśnienia "dlaczego te liczby"</li>
                    <li><i class="fa-solid fa-gauge-high mr-2"></i>Wyższy priorytet przetwarzania</li>
                    <li><i class="fa-solid fa-shield-halved mr-2"></i>Twoje dane przetwarzane na Twoim koncie Google Cloud</li>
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
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <p class="mt-1 text-xs text-gray-500">
                        Znajdziesz go w <a href="https://console.cloud.google.com/" target="_blank" class="text-blue-600 hover:underline">Google Cloud Console</a>
                    </p>
                </div>

                {{-- Service Account Key --}}
                <div>
                    <label for="service-key" class="block text-sm font-medium text-gray-700">
                        Service Account Key (JSON)
                        <span x-show="!hasExistingConfig" class="text-red-500">*</span>
                        <span x-show="hasExistingConfig" class="text-gray-400 font-normal">(pozostaw puste, aby zachować obecny)</span>
                    </label>
                    <textarea id="service-key"
                              x-model="serviceAccountKey"
                              rows="4"
                              placeholder='{"type": "service_account", "project_id": "...", ...}'
                              class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 font-mono text-sm"></textarea>
                    <p class="mt-1 text-xs text-gray-500">
                        Klucz jest szyfrowany i bezpiecznie przechowywany
                    </p>
                </div>

                {{-- Region --}}
                <div>
                    <label for="region" class="block text-sm font-medium text-gray-700">
                        Region <span class="text-red-500">*</span>
                    </label>
                    <select id="region"
                            x-model="region"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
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
                           class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    <label for="enabled" class="ml-2 text-sm text-gray-700">
                        Włącz interpretację snów przez Vertex AI
                    </label>
                </div>

                {{-- Test Connection --}}
                <div class="pt-4 border-t border-gray-200">
                    <button type="button"
                            @click="testConnection()"
                            :disabled="!projectId || testing"
                            class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50">
                        <svg x-show="testing" class="animate-spin -ml-1 mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <i x-show="!testing" class="fa-solid fa-plug mr-2"></i>
                        <span x-text="testing ? 'Testowanie...' : 'Testuj połączenie'"></span>
                    </button>

                    {{-- Test Result --}}
                    <div x-show="testResult" x-transition class="mt-3">
                        <div x-show="testResult?.success" class="flex items-center text-green-700 bg-green-50 rounded-md px-3 py-2">
                            <i class="fa-solid fa-check-circle mr-2"></i>
                            <span x-text="testResult?.message"></span>
                        </div>
                        <div x-show="!testResult?.success" class="flex items-center text-red-700 bg-red-50 rounded-md px-3 py-2">
                            <i class="fa-solid fa-times-circle mr-2"></i>
                            <span x-text="testResult?.message"></span>
                        </div>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex flex-col sm:flex-row gap-3 pt-4">
                    <button type="submit"
                            :disabled="!isFormValid || saving"
                            class="inline-flex items-center justify-center px-4 py-2 bg-blue-600 text-white font-medium rounded-md hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg x-show="saving" class="animate-spin -ml-1 mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span x-text="saving ? 'Zapisywanie...' : 'Zapisz ustawienia'"></span>
                    </button>

                    <button x-show="hasExistingConfig"
                            type="button"
                            @click="showDeleteModal = true"
                            class="inline-flex items-center justify-center px-4 py-2 bg-red-50 text-red-700 font-medium rounded-md hover:bg-red-100">
                        <i class="fa-solid fa-trash mr-2"></i>
                        Usuń konfigurację
                    </button>
                </div>
            </form>
        </div>

        {{-- Help Section --}}
        <div class="bg-gray-50 rounded-lg p-6">
            <h3 class="font-semibold text-gray-800 mb-3">Jak skonfigurować Vertex AI?</h3>
            <ol class="text-sm text-gray-600 space-y-2 list-decimal list-inside">
                <li>Utwórz projekt w <a href="https://console.cloud.google.com/" target="_blank" class="text-blue-600 hover:underline">Google Cloud Console</a></li>
                <li>Włącz Vertex AI API w projekcie</li>
                <li>Utwórz Service Account z rolą "Vertex AI User"</li>
                <li>Wygeneruj klucz JSON dla Service Account</li>
                <li>Wklej dane powyżej i zapisz</li>
            </ol>
            <p class="mt-3 text-xs text-gray-500">
                <i class="fa-solid fa-info-circle mr-1"></i>
                Google Cloud oferuje darmowy tier - sprawdź aktualne limity na stronie Google.
            </p>
        </div>

        {{-- Delete Confirmation Modal --}}
        <x-modal name="delete-vertex-config" title="Usuń konfigurację Vertex AI" maxWidth="md">
            <p class="text-gray-600">
                Czy na pewno chcesz usunąć konfigurację Vertex AI? System wróci do trybu podstawowego bez interpretacji snów.
            </p>

            <x-slot:footer>
                <button @click="showDeleteModal = false"
                        class="px-4 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200">
                    Anuluj
                </button>
                <button @click="deleteConfig()"
                        class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">
                    Usuń konfigurację
                </button>
            </x-slot:footer>
        </x-modal>
    </div>
</div>
@endsection
```

---

### 9.3 Banner na Dashboard - Zachęta do Vertex AI

**Lokalizacja:** `resources/views/dashboard.blade.php` - na górze strony (przed formularzem)

**Widoczność:** Tylko dla użytkowników bez skonfigurowanego Vertex AI

**Warianty:**
1. **Info Banner** - pierwszy raz / neutralny
2. **Dismissible** - użytkownik może ukryć (zapisane w localStorage)

**Blade Component:** `components/vertex-ai-promo-banner.blade.php`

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
        <svg class="w-full h-full" viewBox="0 0 100 100" preserveAspectRatio="none">
            <pattern id="stars" x="0" y="0" width="20" height="20" patternUnits="userSpaceOnUse">
                <circle cx="10" cy="10" r="1" fill="currentColor"/>
            </pattern>
            <rect width="100%" height="100%" fill="url(#stars)"/>
        </svg>
    </div>

    {{-- Content --}}
    <div class="relative flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div class="flex-1">
            <div class="flex items-center gap-2 mb-2">
                <i class="fa-solid fa-sparkles text-yellow-300"></i>
                <h3 class="font-bold text-lg">Odblokuj pełną moc AI!</h3>
            </div>
            <p class="text-blue-100 text-sm md:text-base">
                Skonfiguruj Vertex AI, aby uzyskać dokładniejsze interpretacje snów i bardziej spersonalizowane strategie kuponów.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="/settings/vertex-ai"
               class="inline-flex items-center px-4 py-2 bg-white text-blue-600 font-semibold rounded-lg hover:bg-blue-50 transition shadow-lg">
                <i class="fa-solid fa-cog mr-2"></i>
                Skonfiguruj
            </a>
            <button @click="dismissed = true; localStorage.setItem('vertex_ai_banner_dismissed', 'true')"
                    class="p-2 text-blue-200 hover:text-white transition"
                    aria-label="Zamknij baner">
                <i class="fa-solid fa-times"></i>
            </button>
        </div>
    </div>
</div>
@endif
```

**Użycie w Dashboard:**
```blade
@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    {{-- Vertex AI Promo Banner --}}
    <x-vertex-ai-promo-banner :hasVertexAi="$user->hasVertexAiConfig()" />

    {{-- Page Header --}}
    <div class="mb-8">
        ...
    </div>
    ...
</div>
@endsection
```

---

### 9.4 Link w Profilu do Ustawień Vertex AI

**Lokalizacja:** `resources/views/profile.blade.php` - nowa sekcja przed "Zarządzanie kontem"

```blade
{{-- Vertex AI Settings Link --}}
<div class="mb-6 pb-6 border-b border-gray-200">
    <h2 class="text-lg font-semibold text-gray-800 mb-4">Integracje</h2>

    <a href="/settings/vertex-ai"
       class="flex items-center justify-between p-4 bg-gray-50 hover:bg-gray-100 rounded-lg transition group">
        <div class="flex items-center">
            <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                <i class="fa-solid fa-cloud text-blue-600"></i>
            </div>
            <div>
                <h3 class="font-medium text-gray-900">Vertex AI (Google Cloud)</h3>
                <p class="text-sm text-gray-500">
                    @if($user['has_vertex_ai'])
                        <span class="text-green-600"><i class="fa-solid fa-check mr-1"></i>Skonfigurowane</span>
                    @else
                        Dokładniejsze interpretacje snów
                    @endif
                </p>
            </div>
        </div>
        <i class="fa-solid fa-chevron-right text-gray-400 group-hover:text-gray-600"></i>
    </a>
</div>
```

---

### 9.5 Aktualizacja Nawigacji

**Bottom Nav** - Dodanie ikony ustawień (opcjonalnie, jeśli jest miejsce):
- Można dodać "Ustawienia" jako 5. element lub zastąpić "Profil" dropdownem z opcjami

**Top Nav** - Dropdown użytkownika:
```blade
<div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2">
    <a href="/profile" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
        <i class="fa-solid fa-user mr-2 w-4"></i>Profil
    </a>
    <a href="/settings/vertex-ai" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
        <i class="fa-solid fa-cloud mr-2 w-4"></i>Ustawienia AI
    </a>
    <hr class="my-2">
    <form action="/logout" method="POST">
        @csrf
        <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
            <i class="fa-solid fa-sign-out-alt mr-2 w-4"></i>Wyloguj
        </button>
    </form>
</div>
```

---

### 9.6 API Endpoints dla Vertex AI Settings

| Method | Endpoint | Opis |
|--------|----------|------|
| GET | `/api/settings/vertex-ai` | Pobierz aktualną konfigurację (bez klucza) |
| PUT | `/api/settings/vertex-ai` | Zapisz/aktualizuj konfigurację |
| DELETE | `/api/settings/vertex-ai` | Usuń konfigurację |
| POST | `/api/settings/vertex-ai/test` | Testuj połączenie |

**Response GET:**
```json
{
  "data": {
    "project_id": "my-project-123",
    "region": "europe-west1",
    "enabled": true,
    "has_key": true,
    "last_test_at": "2026-01-17T10:30:00Z",
    "last_test_success": true
  }
}
```

**Request PUT:**
```json
{
  "project_id": "my-project-123",
  "service_account_key": "{...}", // opcjonalne przy aktualizacji
  "region": "europe-west1",
  "enabled": true
}
```

**Response POST (test):**
```json
{
  "success": true,
  "message": "Połączenie z Vertex AI działa poprawnie",
  "model_available": "gemini-1.5-pro"
}
```

---

### 9.7 Migracja Bazy Danych

Tabela `user_settings` lub rozszerzenie `users`:

```sql
-- Opcja 1: Nowa tabela
CREATE TABLE vertex_ai_configs (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT UNSIGNED UNIQUE NOT NULL,
    project_id VARCHAR(255) NOT NULL,
    service_account_key_encrypted TEXT NOT NULL,
    region VARCHAR(50) DEFAULT 'europe-west1',
    enabled BOOLEAN DEFAULT TRUE,
    last_test_at TIMESTAMP NULL,
    last_test_success BOOLEAN NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Opcja 2: Kolumny w users (jeśli preferujesz)
ALTER TABLE users ADD COLUMN vertex_ai_project_id VARCHAR(255) NULL;
ALTER TABLE users ADD COLUMN vertex_ai_key_encrypted TEXT NULL;
ALTER TABLE users ADD COLUMN vertex_ai_region VARCHAR(50) DEFAULT 'europe-west1';
ALTER TABLE users ADD COLUMN vertex_ai_enabled BOOLEAN DEFAULT FALSE;
```

---

### 9.8 Bezpieczeństwo

1. **Szyfrowanie klucza:** Service Account Key musi być szyfrowany (Laravel Crypt)
2. **Brak ekspozycji:** Klucz nigdy nie jest zwracany w GET response
3. **Walidacja JSON:** Sprawdzenie poprawności struktury JSON klucza
4. **Rate limiting:** Endpoint testowania połączenia: max 5 req/min
5. **Audit log:** Logowanie zmian konfiguracji

---

**Status Dokumentu:** ✅ Kompletny - Gotowy do implementacji
**Data Utworzenia:** 2026-01-17
**Data Aktualizacji:** 2026-01-17
**Wersja:** 1.1
**Autor:** Lead Frontend Architect
