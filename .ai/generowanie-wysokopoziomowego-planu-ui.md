Jesteś Lead Frontend Architektem specjalizującym się w ekosystemie Laravel 11, Tailwind CSS i Alpine.js. Twoim zadaniem jest stworzenie kompleksowego planu architektury interfejsu użytkownika (UI Architecture Plan) dla aplikacji "Asystent Gier Liczbowych".

Projekt nie jest typowym SPA (Single Page Application), lecz aplikacją hybrydową: główne widoki są renderowane przez serwer (Blade), a interaktywność (formularze, modale, asynchroniczne żądania API) jest obsługiwana przez "wyspy interaktywności" w Alpine.js.

Najpierw dokładnie przejrzyj następujące dokumenty:

Dokument wymagań produktu (PRD): <prd> @.ai/prd.md </prd>

Plan API: <api_plan> @.ai/api-plan.md </api_plan>

Decyzje z sesji planowania UI (Kluczowe wytyczne): <session_notes> @.ai/podsumowanie-architektury-ui.md, .ai/podsumowanie-sesji-planowania-architektury-ui.md </session_notes>

Twoim zadaniem jest przekształcenie tych wymagań i notatek w ustrukturyzowany plan implementacji UI. Plan musi uwzględniać podejście Mobile-First, responsywność (różne układy dla mobile/desktop zgodnie z notatkami) oraz dostępność (WCAG).

Wykonaj następujące kroki:

Analiza Hybrydowa: Przeanalizuj, które elementy będą statycznymi widokami Blade, a które wymagają komponentów x-data w Alpine.js.

Struktura Widoków: Zmapuj widoki zdefiniowane w podsumowanie-architektury-ui.md (np. Dashboard, Onboarding) na konkretne pliki Blade i ścieżki routingu.

Flow Użytkownika: Rozpisz szczegółowo proces generowania strategii (Input -> Loader/Skeleton -> Wyniki 3 koszyków), uwzględniając stany pośrednie i obsługę błędów (Toast Notifications).

Komponenty: Zdefiniuj bibliotekę komponentów UI (Blade Components), które będą reużywalne (np. x-number-ball, x-basket-card).

Stan Aplikacji: Zaplanuj, jak zarządzać stanem formularza (Alpine.js) oraz globalnymi powiadomieniami (Alpine Store).

W bloku myślenia <ui_architecture_planning> przeanalizuj:

Jak połączyć walidację frontendową (Alpine) z backendową (Laravel Form Requests).

Jak obsłużyć responsywną nawigację (Bottom Bar na mobile vs Top Nav na desktop) w strukturze layoutu Blade.

Jak zrealizować wymaganie "Collapsible Content" dla uzasadnień AI w kontekście dostępności.

Przedstaw ostateczną architekturę interfejsu użytkownika w formacie Markdown w języku polskim. Zapisz wynik w pliku .ai/ui-plan.md.

Format wyjściowy:

# UI Architecture Plan - Asystent Gier Liczbowych

## 1. Strategia Architektury Hybrydowej
[Wyjaśnij podział odpowiedzialności między Blade (SSR) a Alpine.js. Opisz podejście do styli Tailwind (Mobile-First) i zarządzania stanem.]

## 2. Mapa Widoków i Routingu (Blade)
[Dla każdego widoku podaj:]
### [Nazwa Widoku] (np. Dashboard)
- **Plik:** `resources/views/....blade.php`
- **Route:** `/...`
- **Typ:** (Statyczny / Interaktywny)
- **Komponenty Alpine:** (np. `sessionGenerator`, `toastListener`)
- **Kluczowe elementy:** (Lista sekcji zgodnie z notatkami)

## 3. Komponenty UI (Blade + Alpine)
[Wymień kluczowe, reużywalne komponenty zdefiniowane w notatkach. Dla każdego określ:]
- **Nazwa:** (np. `<x-number-ball />`)
- **Props/Dane:** (co przyjmuje, np. `number`, `status`)
- **Warianty:** (np. neutral, hit, lost)
- **Interakcje:** (czy posiada logikę JS?)

## 4. User Journey & Interaction Flow
[Szczegółowy opis flow dla głównego procesu: Generowanie Strategii. Uwzględnij:]
1. Stan początkowy formularza (walidacja).
2. Stan Loading (Skeletony + komunikaty tekstowe).
3. Prezentacja wyników (Tabs na Desktop vs Stacked Cards na Mobile).
4. Obsługa błędów (Toast System i Fallback Gemini).

## 5. Zarządzanie Stanem i API
- **Store Globalny:** (Konstrukcja `Alpine.store('toasts')`)
- **Komunikacja z API:** (Obsługa CSRF, Fetch wrapper)
- **Persystencja:** (Wykorzystanie `Alpine.$persist` dla draftów formularzy)

## 6. Wytyczne Dostępności (A11y)
[Konkretne wytyczne dla zdefiniowanych komponentów, np. ARIA labels dla kul z liczbami, obsługa klawiatury dla Tabs/Stacked Cards.]