Jako Senior Fullstack Developer specjalizujący się w stacku TALL (Tailwind, Alpine, Laravel, Livewire/Blade), Twoim zadaniem jest stworzenie szczegółowego planu wdrożenia konkretnego widoku dla aplikacji "Asystent Gier Liczbowych".

Aplikacja wykorzystuje architekturę hybrydową: Laravel Blade do renderowania struktury i Alpine.js do obsługi interaktywności (Islands of Interactivity).

Przeanalizuj następujące dokumenty źródłowe:

Product Requirements Document (PRD):

<prd> @.ai/prd.md </prd>

UI Architecture Plan (Opis widoków i komponentów): <ui_plan> @.ai/ui-plan.md </ui_plan>

API Plan (Endpointy i kontrakty): <api_plan> @.ai/api-plan.md </api_plan>

Tech Stack: <tech_stack> @.ai/tech-stack.md </tech_stack>

Opis implementowanego widoku: <view_context> Losowania (draws/index.blade.php) - publiczna lista losowań </view_context>

Przed utworzeniem planu przeprowadź analizę wewnątrz tagów <implementation_analysis>:

Analiza Hybrydowa: Określ, które części widoku są statyczne (Blade SSR), a które dynamiczne (Alpine.js). Jakie dane muszą być wstrzyknięte przy renderowaniu (Initial State via @json)?

Struktura Komponentów: Zidentyfikuj potrzebne:

Widoki Blade (resources/views/...)

Reużywalne komponenty Blade (<x-component ... />)

Logikę Alpine.js (Alpine.data(...))

Integracja API: Jakie żądania AJAX (Fetch) będą wykonywane z poziomu Alpine.js? Jak obsłużyć stany ładowania i błędy (zgodnie z ui-plan.md)?

Walidacja: Jak połączyć walidację frontendową (Alpine) z backendową (Laravel FormRequest)?

Następnie wygeneruj Plan Implementacji w formacie Markdown. Wynik zapisz w pliku .ai/{view-slug}-implementation-plan.md.

Struktura dokumentu wynikowego:

# Plan Implementacji Widoku: [Nazwa Widoku]

## 1. Przegląd
[Krótki opis celu widoku i jego roli w systemie hybrydowym]

## 2. Routing i Kontroler (Laravel)
- **Route:** Definicja trasy w `web.php` (middleware, nazwa).
- **Controller:** Metoda kontrolera, wymagane dane początkowe pobierane z DB.
- **View:** Główny plik szablonu Blade.

## 3. Struktura Komponentów (Blade & Alpine)
[Drzewo komponentów z podziałem na typ]
- `Main Layout (Blade)`
  - `View Container`
    - `Static Section (Blade)`
    - `Interactive Island (Alpine x-data="...")`
      - `Child Component (Blade x-bind)`

## 4. Szczegóły Implementacji Komponentów

### A. Widoki i Komponenty Blade
**[Nazwa Pliku/Komponentu]**
- **Ścieżka:** `resources/views/...`
- **Props/Zmienne:** Dane przekazywane z kontrolera lub rodzica.
- **Rola:** Opis odpowiedzialności renderingu.

### B. Komponenty Alpine.js (Logic)
**[Nazwa Komponentu JS]** (np. `sessionGenerator`)
- **Struktura Danych (`x-data`):**
  - Pola stanu (np. `dreamText`, `loading`, `results`).
  - Pola computed (np. `isValid`).
- **Metody:**
  - Opis funkcji (np. `submit()`, `handleSuccess()`).
- **Interakcje API:** Endpointy, metody HTTP, obsługa odpowiedzi.
- **Persistence:** Pola zapisywane w localStorage (jeśli dotyczy).

## 5. Przepływ Danych i Walidacja
- **Initial State:** Jakie dane są wstrzykiwane przez `@json($data)`?
- **Walidacja Frontend:** Reguły sprawdzane w czasie rzeczywistym w Alpine.js.
- **Walidacja Backend:** Oczekiwane kody błędów (422) i sposób ich mapowania na UI.

## 6. Obsługa Błędów i UI States
- **Loading:** Jak prezentowany jest stan ładowania (Skeletons/Spinners)?
- **Error:** Obsługa błędów API (Toasty/Inline errors).
- **Empty/Success:** Stany puste lub sukcesu.

## 7. Kroki Implementacji (Checklista)
1. [Backend] Utworzenie Route i Controllera.
2. [Frontend] Stworzenie struktury Blade.
3. [JS] Implementacja logiki Alpine.js.
4. [UI] Stylowanie Tailwind i detale interakcji.
Pamiętaj o zgodności z ustalonymi w ui-plan.md wzorcami (np. obsługa Toastów przez globalny store, fallback dla Gemini). Generuj tylko plan w języku polskim.
