# Podsumowanie Sesji Planowania Architektury UI

## Decyzje

1. **Loader podczas analizy snu** - Zaakceptowano użycie komponentu Alpine.js z animowanym loaderem i zmieniającymi się komunikatami tekstowymi (np. "Analiza symboli...", "Konsultacja z modelem ML...", "Interpretacja snu..."). Loader będzie umieszczony inline (w miejscu gdzie pojawią się wyniki) wraz ze skeleton screens dla trzech koszyków (Core/Shadow/Astro).

2. **Pole tekstowe "Opisz swój sen"** - Zaakceptowano textarea o wysokości 4-5 linii na mobile i 6-8 na desktop z dynamicznym licznikiem znaków (45/500). Walidacja frontendowa Alpine.js on-blur z helper text pod polem. Placeholder: "Przykład: Śniłem, że latałem nad górami i widziałem złote liczby na niebie...". Brak auto-resize dla stabilnego layoutu.

3. **Hierarchia informacji na Karcie Wyniku** - Zaakceptowano priorytet wizualny: (1) Liczby w formie dużych "kul" podobnych do totolotka, (2) Confidence score dla CORE (badge z ikoną %), (3) Uzasadnienie jako collapsible section "Dlaczego te liczby?" z ikoną chevron-down. Na mobile kule min. 44px średnicy, ułożone w 2 rzędach (3+2). Uzasadnienie domyślnie zwinięte.

4. **Prezentacja trzech koszyków** - Zaakceptowano różne podejścia dla mobile i desktop:
   - **Mobile:** Stacked Cards z sticky header pokazującym aktualnie widoczny koszyk (Alpine.js Intersection Observer), kolorowe akcenty (Core-niebieski, Shadow-fioletowy, Astro-złoty), smooth scroll z navigation dots
   - **Desktop:** Horizontal Tabs z Tailwind, każda zakładka pokazuje % budżetu i liczbę kuponów

5. **Nawigacja mobilna** - Zaakceptowano Bottom Navigation Bar (fixed position) z 4 ikonami: Home/Generator (gwiazda), Historia (lista), Statystyki (wykres), Profil (avatar). Piąty widok "Losowania" jako link w sekcji Statystyki lub FAB. Na desktop: Top Navigation z poziomym menu.

6. **Wizualizacja danych astrologicznych** - Zaakceptowano minimalistyczny badge nad pierwszym kuponem ASTRO: "✨ Twoja Liczba: 7 • ♉ Byk". Tooltip/popover (Alpine.js x-show) po kliknięciu z krótkim wyjaśnieniem. Brak skomplikowanych wykresów czy diagramów.

7. **Walidacja formularza** - Zaakceptowano strategię hybrydową: Alpine.js dla instant feedback (format, zakresy, puste pole), Laravel dla walidacji biznesowej (data losowania, rate limiting, sesja). Formularz Alpine.js blokuje submit do spełnienia wymogów (disabled button). Errory z Laravel 422 mapowane na pola z czerwonym borderem i helper text.

8. **Wyświetlanie historycznych trafień** - Zaakceptowano 3 stany kul: (1) Neutralne (szare, pending), (2) Nietrafione (czerwone, lost), (3) Trafione (zielone z checkmark, hit_3/4/5). Badge w nagłówku: "🎯 3/5" (złoty), "🎯 4/5" (pomarańczowy), "💎 5/5" (tęczowy gradient). Pod kuponem rząd z wynikami losowania dla porównania, trafione liczby pogrubione i zielone.

9. **UX logowania i onboarding** - Zaakceptowano Landing page z hero section i dużym przyciskiem "Zaloguj się przez Google" (oficjalne style). Po OAuth callback redirect do `/onboarding` jeśli `birth_date IS NULL`. Single-step form z date pickerem i podpisem wyjaśniającym cel (obliczenia numerologiczne). Toast notification po submit: "Witaj, [Imię]! Twoja Liczba Drogi Życia to 7 ✨".

10. **Obsługa błędów API** - Zaakceptowano Toast notification system (Alpine.js, fixed top-right, auto-dismiss 5s) z 3 poziomami: Success (zielony), Warning (żółty) z linkiem "Dowiedz się więcej", Error (czerwony) z przyciskiem "Spróbuj ponownie". Przy fallbacku Gemini system generuje wyniki bez przerywania flow - kupony CORE z top-5 ML, w sekcji "Dlaczego te liczby?" komunikat o analizie opartej na danych statystycznych.

## Dopasowane Rekomendacje

1. **Skeleton Screens i Progressive Loading** - Użycie szkieletowych layoutów zamiast spinnerów poprawia postrzegany czas ładowania i daje użytkownikowi kontekst tego, co się załaduje.

2. **Mobile-First Design** - Priorytetowe projektowanie dla urządzeń mobilnych (min. 375px szerokości), z breakpointami Tailwind (sm:640px, md:768px, lg:1024px).

3. **Touch-Friendly UI** - Wszystkie interaktywne elementy min. 44x44px (Apple HIG), font-size min. 16px (unika zoom na iOS przy focus).

4. **Collapsible Content Pattern** - Ukrywanie mniej krytycznych informacji (uzasadnienia) domyślnie, z łatwym dostępem przez kliknięcie, redukuje cognitive load.

5. **Color Coding Strategies** - Konsekwentne użycie kolorów dla strategii (Core-niebieski, Shadow-fioletowy, Astro-złoty) ułatwia nawigację i rozpoznawanie.

6. **Inline Validation** - Walidacja on-blur z natychmiastowym feedbackiem redukuje frustrację użytkownika i błędy submitu formularza.

7. **Graceful Degradation** - System działa nawet przy niedostępności zewnętrznych serwisów (Gemini), używając fallbacków bez blokowania użytkownika.

8. **Visual Hierarchy** - Jasny priorytet informacji: liczby > metadata > wyjaśnienia, co odpowiada rzeczywistym potrzebom użytkowników (przychodzą po liczby, nie po teorię).

9. **Contextual Onboarding** - Wyjaśnienie użytkownikowi DLACZEGO potrzebujemy danych (data urodzenia → numerologia) zwiększa trust i compliance.

10. **Multi-Level Feedback System** - Toast notifications z różnymi poziomami (success/warning/error) i odpowiednimi call-to-action (linki, przyciski) dają użytkownikowi kontrolę i informację zwrotną.

## Szczegółowe Podsumowanie Architektury UI

### 1. Główne Wymagania Architektury UI

Aplikacja wykorzystuje **architekturę hybrydową** łączącą:
- **Laravel 11 Blade** (Server-Side Rendering) dla głównych widoków i routingu
- **Alpine.js 3.x** dla interaktywnych "wysp" (Islands of Interactivity)
- **Tailwind CSS 3.x** dla stylizacji (utility-first approach)

**Filozofia projektowa:**
- **Mobile-First:** Projektowanie od najmniejszych ekranów (375px+) w górę
- **Progressive Enhancement:** Podstawowa funkcjonalność działa bez JavaScript, Alpine.js dodaje interaktywność
- **Accessibility-First:** WCAG 2.1 Level AA (kontrast 4.5:1, keyboard navigation, semantic HTML)

**Kluczowe założenia techniczne:**
- Brak SPA overhead - pełne ładowanie stron dla głównej nawigacji
- AJAX tylko dla kosztownych operacji (generowanie strategii, zapisywanie sesji)
- SSR dla SEO i szybkiego First Contentful Paint
- Alpine.js dla formularzy, modali, toastów, collapsible sections

### 2. Kluczowe Widoki, Ekrany i Przepływy Użytkownika

#### 2.1 Landing Page (Niezalogowany)
**Plik:** `resources/views/welcome.blade.php`

**Struktura:**
- Hero section z wartością propozycji ("Inteligentny asystent liczb loteryjnych")
- Call-to-action: przycisk "Zaloguj się przez Google" (oficjalne Google style)
- Krótkie wyjaśnienie trzech strategii (Core/Shadow/Astro) z ikonami
- Social proof (opcjonalnie): liczba użytkowników, statystyki trafień

**Responsywność:**
- Mobile: Single column, hero na pełną szerokość
- Desktop: Two-column layout, hero po lewej, feature list po prawej

#### 2.2 Onboarding (Po pierwszym logowaniu)
**Plik:** `resources/views/onboarding.blade.php`

**Flow:**
1. Middleware sprawdza `auth()->user()->birth_date === null`
2. Redirect do `/onboarding` jeśli brak daty
3. Single-step form:
   - Label: "Kiedy się urodziłeś?"
   - Input: `<input type="date">` lub Tailwind Datepicker
   - Helper text: "Potrzebujemy tej daty do obliczeń numerologicznych (strategia ASTRO)"
   - Walidacja: Laravel (min. 18 lat, data w przeszłości)
4. Submit → obliczenie `life_path_number` i `zodiac_sign`
5. Toast notification: "Witaj, [Imię]! Twoja Liczba Drogi Życia to 7 ✨"
6. Redirect do `/dashboard`

#### 2.3 Dashboard / Generator (Zalogowany)
**Plik:** `resources/views/dashboard.blade.php`

**Sekcje:**
1. **Formularz generacji** (Alpine.js component: `x-data="sessionGenerator"`)
   - Textarea: "Opisz swój sen" (10-500 znaków, licznik dynamiczny)
   - Input number: "Budżet (PLN)" (min: 7.50, step: 0.50)
   - Date picker: "Data losowania" (tylko przyszłe daty)
   - Radio buttons: "Slot czasowy" (Popołudnie 14:00 / Wieczór 22:00)
   - Submit button: "Generuj strategię" (disabled podczas ładowania)

2. **Loading state** (Alpine.js `x-show="loading"`)
   - Skeleton screens dla 3 koszyków
   - Animowany loader z rotującymi komunikatami:
     - "Analiza symboli snu..." (0-1s)
     - "Konsultacja z modelem ML..." (1-2s)
     - "Przygotowywanie strategii..." (2-3s)

3. **Wyniki** (Alpine.js `x-show="result !== null"`)
   - **Mobile:** Stacked Cards (scroll pionowy)
     - Sticky header z nazwą koszyka i navigation dots
     - Smooth scroll między koszykami
   - **Desktop:** Horizontal Tabs
     - Każda zakładka: nazwa + % budżetu + liczba kuponów
     - Przykład: "CORE • 20% • 4 kupony"

**Struktura pojedynczego koszyka:**
```
┌─────────────────────────────────────┐
│ CORE STRATEGY            [20%] [4]  │ ← Header z badge
├─────────────────────────────────────┤
│ ┌───┐ ┌───┐ ┌───┐ ┌───┐ ┌───┐      │
│ │12 │ │23 │ │45 │ │67 │ │78 │      │ ← Kule (44x44px mobile)
│ └───┘ └───┘ └───┘ └───┘ └───┘      │
│ Confidence: 78.2% [i]               │ ← Tylko dla CORE
│                                     │
│ [▼] Dlaczego te liczby?             │ ← Collapsible
│     (domyślnie zwinięte)            │
├─────────────────────────────────────┤
│ [Następny kupon...]                 │
└─────────────────────────────────────┘
```

4. **Akcje po wygenerowaniu:**
   - Przycisk "Zapisz sesję" (AJAX POST `/api/sessions`, toast success)
   - Przycisk "Generuj ponownie" (reset formularza)

#### 2.4 Historia Sesji
**Plik:** `resources/views/history.blade.php`

**Layout:**
- Lista sesji (paginacja 10/stronę, Alpine.js lazy loading)
- Każda karta sesji zawiera:
  - Data i godzina generacji
  - Liczba kuponów (total)
  - Status trafień: badge z "2 trafienia 🎯" (kolor złoty jeśli > 0)
  - Przycisk "Szczegóły" (link do `/sessions/{id}`)
  - Przycisk "Usuń" (modal potwierdzenia Alpine.js)

**Filtry** (opcjonalnie P1):
- Data od-do
- Status (wszystkie / z trafieniami / bez trafień)

#### 2.5 Szczegóły Sesji
**Plik:** `resources/views/sessions/show.blade.php`

**Struktura:**
1. **Header:**
   - Data i godzina generacji
   - Oryginalny opis snu (read-only textarea)
   - Badge: status weryfikacji (Oczekujące / Zweryfikowane)

2. **Kupony podzielone na koszyki:**
   - Tabs (desktop) / Stacked cards (mobile)
   - Każdy kupon:
     - Kule z liczbami (kolorowanie wg stanu: szare/czerwone/zielone)
     - Badge z wynikiem: "🎯 3/5", "🎯 4/5", "💎 5/5"
     - Porównanie z wynikiem losowania:
       ```
       Twoje liczby: [12] [23] [45] [67] [78]
       Losowanie:    [12] [23] [33] [67] [80]
                      ✓    ✓    ✗    ✓    ✗
       ```

3. **Akcje:**
   - Przycisk "Usuń sesję" (modal + AJAX DELETE)

#### 2.6 Statystyki
**Plik:** `resources/views/stats.blade.php`

**Sekcje:**
1. **Overview Cards:**
   - Total sesji
   - Total kuponów
   - Łączne trafienia (suma 3/5, 4/5, 5/5)

2. **Per-Strategy Breakdown:**
   - Tabela lub karty:
     - Strategia | Kupony | Trafienia | Hit Rate %
     - Core      | 192    | 17        | 8.85%
     - Shadow    | 288    | 13        | 4.51%
     - Astro     | 480    | 20        | 4.17%

3. **Timeline** (opcjonalnie P2):
   - Wykres trendu trafień w czasie (Chart.js lub ApexCharts)

#### 2.7 Profil
**Plik:** `resources/views/profile.blade.php`

**Sekcje:**
1. **Dane osobowe:**
   - Email (read-only, z Google)
   - Imię (edytowalne)
   - Data urodzenia (edytowalne, walidacja 18+)
   - Computed fields (read-only):
     - Znak zodiaku: ♉ Byk
     - Liczba Drogi Życia: 7

2. **Akcje:**
   - Przycisk "Zapisz zmiany" (AJAX PUT `/api/user`)
   - Przycisk "Usuń konto" (modal z potwierdzeniem "USUŃ", DELETE `/api/user`)
   - Przycisk "Wyloguj" (POST `/logout`)

### 3. Strategia Integracji z API i Zarządzania Stanem

#### 3.1 Komunikacja Alpine.js ↔ Laravel API

**Pattern:** Fetch API + CSRF Token

**Przykład komponentu Alpine.js:**
```javascript
Alpine.data('sessionGenerator', () => ({
    // Stan
    loading: false,
    result: null,
    error: null,
    dreamText: '',
    budget: 7.50,
    targetDate: '',
    timeSlot: 'evening',

    // Walidacja frontendowa
    get isValid() {
        return this.dreamText.length >= 10
            && this.budget >= 7.50
            && this.targetDate !== '';
    },

    // Generowanie sesji
    async generateSession() {
        this.loading = true;
        this.error = null;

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
                // Obsługa błędów Laravel (422, 503, etc.)
                this.error = data.message || 'Wystąpił błąd';
                this.$dispatch('toast', {
                    type: 'error',
                    message: this.error
                });
                return;
            }

            // Sukces
            this.result = data.data;
            this.$dispatch('toast', {
                type: 'success',
                message: 'Strategia wygenerowana!'
            });

            // Sprawdź czy Gemini był niedostępny (fallback)
            if (!data.data.ai_available) {
                this.$dispatch('toast', {
                    type: 'warning',
                    message: 'Interpretacja snu tymczasowo niedostępna. Używam analizy statystycznej.'
                });
            }

        } catch (e) {
            this.error = 'Błąd połączenia. Sprawdź internet i spróbuj ponownie.';
            this.$dispatch('toast', {
                type: 'error',
                message: this.error
            });
        } finally {
            this.loading = false;
        }
    }
}));
```

#### 3.2 Zarządzanie Stanem Globalnym (Toast Notifications)

**Global Alpine Store** dla notyfikacji:

```javascript
// resources/js/app.js
Alpine.store('toasts', {
    items: [],

    add(toast) {
        const id = Date.now();
        this.items.push({ id, ...toast });

        // Auto-dismiss po 5s
        setTimeout(() => this.remove(id), 5000);
    },

    remove(id) {
        this.items = this.items.filter(t => t.id !== id);
    }
});

// Listener globalny
document.addEventListener('toast', (e) => {
    Alpine.store('toasts').add(e.detail);
});
```

**Komponent Toast w layout:**
```blade
<!-- resources/views/components/toast-container.blade.php -->
<div x-data class="fixed top-4 right-4 z-50 space-y-2">
    <template x-for="toast in $store.toasts.items" :key="toast.id">
        <div
            x-show="true"
            x-transition:enter="transform ease-out duration-300 transition"
            x-transition:enter-start="translate-y-2 opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            :class="{
                'bg-green-500': toast.type === 'success',
                'bg-yellow-500': toast.type === 'warning',
                'bg-red-500': toast.type === 'error'
            }"
            class="px-6 py-4 rounded-lg shadow-lg text-white max-w-sm"
        >
            <div class="flex items-start gap-3">
                <span x-text="toast.message"></span>
                <button @click="$store.toasts.remove(toast.id)" class="ml-auto">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"/>
                    </svg>
                </button>
            </div>
        </div>
    </template>
</div>
```

#### 3.3 Session Storage dla Draft Forms

**Problem:** Użytkownik wpisuje długi sen, następuje timeout/błąd - dane przepadają.

**Rozwiązanie:** Alpine.js persist plugin (localStorage)

```javascript
Alpine.data('sessionGenerator', () => ({
    dreamText: Alpine.$persist('').as('draft_dream'),
    budget: Alpine.$persist(7.50).as('draft_budget'),

    clearDraft() {
        localStorage.removeItem('draft_dream');
        localStorage.removeItem('draft_budget');
    }
}));
```

### 4. Responsywność, Dostępność i Bezpieczeństwo

#### 4.1 Responsywność (Mobile-First)

**Breakpointy Tailwind:**
```javascript
// tailwind.config.js
module.exports = {
    theme: {
        screens: {
            'sm': '640px',   // tablet portrait
            'md': '768px',   // tablet landscape
            'lg': '1024px',  // desktop
            'xl': '1280px',  // large desktop
        }
    }
}
```

**Strategia:**
- **Bazowy CSS:** Mobile (375px-639px)
- **Modyfikatory:** `sm:`, `md:`, `lg:` dla większych ekranów
- **Container:** `max-w-7xl mx-auto px-4 sm:px-6 lg:px-8`

**Krytyczne punkty:**
- **Touch targets:** min 44x44px (Apple HIG, WCAG 2.1)
- **Font sizes:** min 16px na input (unika auto-zoom iOS)
- **Bottom nav:** `pb-safe` dla iOS notch
- **Cards:** single column mobile, grid na desktop

**Przykład responsive component:**
```blade
<!-- Koszyki: Stacked mobile, Tabs desktop -->
<div class="w-full">
    <!-- Mobile: Navigation Dots -->
    <div class="flex justify-center gap-2 mb-4 md:hidden">
        <button
            @click="scrollToBasket(0)"
            :class="activeBasket === 0 ? 'bg-blue-600' : 'bg-gray-300'"
            class="w-2 h-2 rounded-full"
        ></button>
        <button
            @click="scrollToBasket(1)"
            :class="activeBasket === 1 ? 'bg-purple-600' : 'bg-gray-300'"
            class="w-2 h-2 rounded-full"
        ></button>
        <button
            @click="scrollToBasket(2)"
            :class="activeBasket === 2 ? 'bg-amber-600' : 'bg-gray-300'"
            class="w-2 h-2 rounded-full"
        ></button>
    </div>

    <!-- Mobile: Stacked Cards -->
    <div class="space-y-6 md:hidden">
        <div class="basket-card"><!-- CORE --></div>
        <div class="basket-card"><!-- SHADOW --></div>
        <div class="basket-card"><!-- ASTRO --></div>
    </div>

    <!-- Desktop: Tabs -->
    <div class="hidden md:block">
        <div class="border-b border-gray-200">
            <nav class="flex space-x-8">
                <button @click="activeTab = 'core'" :class="activeTab === 'core' ? 'border-blue-600 text-blue-600' : 'border-transparent'" class="py-4 px-1 border-b-2">
                    CORE • 20% • 4 kupony
                </button>
                <!-- ... -->
            </nav>
        </div>
        <div x-show="activeTab === 'core'"><!-- CORE content --></div>
        <!-- ... -->
    </div>
</div>
```

#### 4.2 Dostępność (WCAG 2.1 Level AA)

**1. Semantic HTML:**
```blade
<main role="main">
    <h1>Generator Strategii</h1>
    <form aria-labelledby="form-heading">
        <h2 id="form-heading" class="sr-only">Formularz generacji kuponów</h2>

        <label for="dream-input">Opisz swój sen</label>
        <textarea
            id="dream-input"
            aria-describedby="dream-help"
            aria-required="true"
        ></textarea>
        <p id="dream-help" class="text-sm text-gray-600">
            Minimum 10 znaków
        </p>
    </form>
</main>
```

**2. Keyboard Navigation:**
- Wszystkie interaktywne elementy dostępne przez Tab
- Skip links: `<a href="#main-content" class="sr-only focus:not-sr-only">Przejdź do treści</a>`
- Focus visible: Tailwind `focus:ring-2 focus:ring-blue-500 focus:outline-none`

**3. Color Contrast:**
- Teksty: min 4.5:1 (WCAG AA)
- UI components: min 3:1
- Nie poleganie tylko na kolorze (ikony + text labels)

**Przykład sprawdzenia kontrastu:**
```
Tło: #FFFFFF (white)
Tekst: #1F2937 (gray-800) → Kontrast: 14.7:1 ✓

Core niebieski: #2563EB na białym → Kontrast: 7.4:1 ✓
Shadow fioletowy: #9333EA na białym → Kontrast: 5.2:1 ✓
Astro złoty: #F59E0B na białym → Kontrast: 2.8:1 ✗ (zmienić na #D97706)
```

**4. Screen Readers:**
```blade
<!-- Licznik znaków -->
<div aria-live="polite" aria-atomic="true" class="text-sm text-gray-500">
    <span x-text="dreamText.length"></span> / 500 znaków
</div>

<!-- Loading state -->
<div x-show="loading" role="status" aria-live="polite">
    <span x-text="loadingMessage"></span>
    <span class="sr-only">Trwa generowanie strategii...</span>
</div>

<!-- Ikony z tekstem dla SR -->
<button aria-label="Usuń sesję">
    <svg aria-hidden="true"><path d="..."/></svg>
    <span class="sr-only">Usuń</span>
</button>
```

#### 4.3 Bezpieczeństwo Frontend

**1. CSRF Protection:**
```blade
<!-- W layout head -->
<meta name="csrf-token" content="{{ csrf_token() }}">

<!-- W każdym AJAX request -->
headers: {
    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
}
```

**2. XSS Prevention:**
- Blade automatycznie escapuje: `{{ $user->name }}`
- Raw HTML tylko gdy zaufane: `{!! $trustedHtml !!}`
- Alpine.js: używać `x-text` zamiast `x-html` gdy możliwe

**3. Content Security Policy:**
```php
// app/Http/Middleware/SetSecurityHeaders.php
$response->headers->set('Content-Security-Policy',
    "default-src 'self'; " .
    "script-src 'self' 'unsafe-inline' cdn.jsdelivr.net; " .
    "style-src 'self' 'unsafe-inline' cdn.jsdelivr.net; " .
    "img-src 'self' data: https:; " .
    "connect-src 'self' https://accounts.google.com"
);
```

**4. Rate Limiting na Frontend:**
```javascript
// Debounce dla kosztownych operacji
Alpine.data('sessionGenerator', () => ({
    generateSessionDebounced: Alpine.debounce(function() {
        this.generateSession();
    }, 2000), // Max 1 request na 2s
}));
```

**5. Sensitive Data:**
- NIE przechowywać tokenów w localStorage (używać httpOnly cookies)
- NIE logować wrażliwych danych w console.log w production
- Używać `.env` dla API keys, NIGDY w kodzie JS

### 5. Nierozwiązane Kwestie i Następne Kroki

**Nierozwiązane kwestie:** Brak - wszystkie rekomendacje zostały zaakceptowane.

**Następne kroki implementacji:**

1. **Setup Design System** (Priorytet: P0)
   - Konfiguracja `tailwind.config.js` z custom kolorami (Core/Shadow/Astro)
   - Definicja custom spacing, typography, shadows
   - Utworzenie `.editorconfig` dla spójności formatowania

2. **Base Layout Structure** (Priorytet: P0)
   - `resources/views/layouts/app.blade.php` - główny layout
   - `resources/views/components/navigation/` - top nav i bottom nav
   - `resources/views/components/toast-container.blade.php`
   - Setup Alpine.js + Alpine Persist plugin

3. **Reusable Blade Components** (Priorytet: P0)
   - `components/number-ball.blade.php` - kula z liczbą (3 stany)
   - `components/basket-card.blade.php` - karta koszyka
   - `components/coupon-card.blade.php` - karta kuponu
   - `components/skeleton-loader.blade.php` - loading state
   - `components/modal.blade.php` - modal potwierdzenia (Alpine.js)

4. **Widoki Główne** (Priorytet: P0)
   - `views/welcome.blade.php` - landing page
   - `views/onboarding.blade.php` - formularz daty urodzenia
   - `views/dashboard.blade.php` - generator + wyniki
   - `views/history.blade.php` - lista sesji
   - `views/sessions/show.blade.php` - szczegóły sesji
   - `views/profile.blade.php` - profil użytkownika

5. **Alpine.js Components** (Priorytet: P0)
   - `resources/js/components/sessionGenerator.js`
   - `resources/js/components/sessionHistory.js`
   - `resources/js/components/profileEditor.js`
   - `resources/js/stores/toastStore.js`

6. **Testy Responsywności** (Priorytet: P1)
   - Chrome DevTools device simulation (iPhone SE, iPad, Desktop)
   - Testy na rzeczywistych urządzeniach
   - BrowserStack dla cross-browser testing

7. **Accessibility Audit** (Priorytet: P1)
   - Lighthouse CI w pipeline
   - axe DevTools dla testów WCAG
   - Testy z screen readerem (NVDA/VoiceOver)

8. **Performance Optimization** (Priorytet: P2)
   - Lazy loading obrazów (`loading="lazy"`)
   - Code splitting dla Alpine.js components
   - Asset minification (Vite production build)
   - Critical CSS inline dla First Paint

9. **A/B Testing Considerations** (Priorytet: P2)
   - Tabs vs Accordion dla koszyków na desktop
   - Pozycja CTA "Zapisz sesję" (sticky footer vs inline)
   - Długość domyślna textarea (4 vs 6 linii)

10. **Documentation** (Priorytet: P2)
    - Component library (Storybook lub podobne)
    - Style guide dla developerów
    - Accessibility checklist dla nowych features

## Komponenty UI do Implementacji

### Lista 8 kluczowych komponentów Blade + Alpine.js:

1. **DreamForm.blade.php**
   - Textarea z walidacją Alpine.js (10-500 znaków)
   - Dynamiczny licznik znaków
   - Input budżetu z walidacją min/max
   - Date picker i radio buttons (time slot)
   - Submit z disabled state podczas loading

2. **LoadingAnimation.blade.php**
   - Skeleton screens dla 3 koszyków
   - Rotujące komunikaty tekstowe
   - Animacja fade-in/fade-out

3. **BasketCard.blade.php**
   - Header z nazwą strategii + badge (% + count)
   - Grid kuponów
   - Kolorowy akcent (border-left-4)
   - Collapsible section "Dlaczego te liczby?"

4. **NumberBall.blade.php**
   - Komponent "kuli" z liczbą (reusable)
   - 3 stany kolorystyczne (neutral/lost/hit)
   - Responsywny rozmiar (44px mobile, 56px desktop)
   - Opcjonalny checkmark dla trafień

5. **ToastNotification.blade.php**
   - System powiadomień (Alpine.js x-show)
   - 3 typy (success/warning/error)
   - Auto-dismiss po 5s
   - Animacje transition (slide-in-right)

6. **BottomNav.blade.php**
   - Fixed bottom navigation (mobile only)
   - 4 ikony + labels
   - Active state z kolorem accent
   - Safe area padding dla iOS

7. **SessionHistoryCard.blade.php**
   - Kompaktowa karta w liście historii
   - Data, liczba kuponów, badge trafień
   - Akcje: Szczegóły / Usuń
   - Hover state na desktop

8. **CouponDetail.blade.php**
   - Widok szczegółowy kuponu
   - Kule z liczbami (kolorowane wg stanu)
   - Badge wyniku (🎯 3/5, 💎 5/5)
   - Porównanie z wynikami losowania
   - Wizualne zaznaczenie trafień (checkmark, bold)

## Paleta Kolorów (Tailwind Config)

```javascript
// tailwind.config.js
module.exports = {
    theme: {
        extend: {
            colors: {
                'core': {
                    50: '#eff6ff',
                    500: '#3b82f6',
                    600: '#2563eb', // Primary
                    700: '#1d4ed8',
                },
                'shadow': {
                    50: '#faf5ff',
                    500: '#a855f7',
                    600: '#9333ea', // Primary
                    700: '#7e22ce',
                },
                'astro': {
                    50: '#fffbeb',
                    500: '#f59e0b', // Primary
                    600: '#d97706', // Accessible variant
                    700: '#b45309',
                },
            }
        }
    }
}
```

## Decyzje Architektoniczne - Podsumowanie

| Aspekt | Decyzja | Uzasadnienie |
|--------|---------|--------------|
| **Stack frontend** | Blade + Alpine.js + Tailwind | Hybrydowe SSR + interaktywność bez SPA overhead |
| **Mobile navigation** | Bottom Bar (4 ikony) | Ergonomia, łatwy dostęp kciukiem, standard mobile apps |
| **Desktop navigation** | Top Horizontal Menu | Wzrokowa ekonomia, wszystkie opcje widoczne |
| **Koszyki mobile** | Stacked Cards + smooth scroll | Naturalne dla scroll-first mobile UX |
| **Koszyki desktop** | Horizontal Tabs | Efektywne wykorzystanie przestrzeni, mniej scrollu |
| **Loader generacji** | Skeleton + rotating messages | Postrzegany czas ładowania krótszy, kontekst |
| **Pole snu** | Textarea 4-6 linii, no auto-resize | Stabilny layout, predictable UI |
| **Hierarchia wyniku** | Liczby > Confidence > Wyjaśnienie | Użytkownik przychodzi po liczby, nie teorię |
| **Walidacja** | Hybrydowa (Alpine.js + Laravel) | Instant feedback + business logic security |
| **Trafienia** | 3 stany kolorystyczne + badges | Natychmiastowa rozpoznawalność wyniku |
| **Onboarding** | Single-step, kontekstowe wyjaśnienie | Minimalna bariera wejścia, zrozumienie celu |
| **Error handling** | Toast 3-poziomowy + graceful degradation | Użytkownik zawsze wie co się dzieje, flow nie przerywa |
| **Accessibility** | WCAG 2.1 AA, semantic HTML, keyboard nav | Zgodność z regulacjami, większy reach |
| **Responsywność** | Mobile-first, breakpoints Tailwind | Większość graczy na mobile, progressive enhancement |
| **State management** | Alpine.js local + global store | Prostota, brak overhead Redux/Vuex |

---

**Data utworzenia:** 2026-01-17
**Status:** ✅ Zatwierdzone - Gotowe do implementacji
**Następny krok:** Setup Design System + Base Layout Structure
