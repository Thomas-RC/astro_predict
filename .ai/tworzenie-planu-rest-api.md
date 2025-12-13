<db-plan>
@.ai/db-plan.md
</db-plan>

<prd>
@.ai/prd.md
</prd>

<tech-stack>
@.ai/tech-stack.md
</tech-stack>

Jesteś doświadczonym Architektem Rozwiązań i Ekspertem Laravel 11. Twoim zadaniem jest stworzenie technicznego planu API dla aplikacji "Asystent Gier Liczbowych", opartego na architekturze hybrydowej (Laravel Blade + Alpine.js).

Uważnie przeanalizuj dostarczone pliki kontekstowe i wykonaj następujące kroki:

1. Analiza Schematu Bazy Danych (MariaDB):
   - Zidentyfikuj encje i ich relacje, ze szczególnym uwzględnieniem kolumn JSON (`numbers`, `gemini_response`) oraz kolumn wirtualnych w tabeli `draws` (StatsEngine).
   - Zwróć uwagę na `softDeletes` w tabeli users i wymogi anonimizacji (`ON DELETE SET NULL`).

2. Analiza PRD i Logiki Biznesowej:
   - Zrozum przepływ danych: Input użytkownika -> Laravel -> Mikroserwis ML (Rust) / Vertex AI (Gemini) -> Przetwarzanie strategii (Core/Shadow/Astro) -> Zapis do DB -> Output do Alpine.js.
   - Zidentyfikuj kluczowe operacje: generowanie predykcji (złożony proces), pobieranie historii sesji, sprawdzanie wyników losowań.

3. Analiza Stacku Technologicznego:
   - Aplikacja nie jest pełnym SPA. Routing stron obsługuje Laravel (Web Routes). API (API Routes) służy do:
     - Obsługi żądań AJAX z komponentów Alpine.js (np. formularz "Generuj Strategię").
     - Komunikacji z mikroserwisem Rust (Axum) i Google Vertex AI.
   - Wykorzystaj nowości Laravel 11 (Form Requests, API Resources, Service Classes).

4. Tworzenie Planu API REST (Internal & Service-Oriented):
   - Zaprojektuj endpointy publiczne (dla frontendu Alpine.js) oraz wewnętrzne (dla cron jobs/serwisów).
   - Dla endpointu generowania strategii (`POST /predict`) uwzględnij strukturę requestu (sen, budżet) i złożoną strukturę odpowiedz (podział na 3 koszyki).
   - Uwzględnij obsługę błędów specyficzną dla zewnętrznych API (timeouty Gemini/Rust).
   - Zaplanuj wykorzystanie Laravel API Resources do transformacji danych JSON (np. ukrywanie wrażliwych danych `prompt_hash` czy surowych `ml_scores` przed frontendem).

Przed wygenerowaniem ostatecznego dokumentu, przeprowadź proces myślowy w tagach <api_analysis>:

1.  **Mapowanie Encji:** Wymień główne tabele i kluczowe kolumny (szczególnie JSON i Virtual), cytując `db-plan`.
2.  **Orkiestracja Usług:** Rozpisz, jak endpoint `POST /predict` będzie komunikował się z Rust ML i Vertex AI (na podstawie `tech-stack` i `prd`).
3.  **Endpointy Frontendowe vs Backendowe:** Zdecyduj, które funkcje wymagają endpointu API dla Alpine.js, a które są obsługiwane przez zwykłe kontrolery Blade.
4.  **Bezpieczeństwo i Walidacja:** Zdefiniuj reguły walidacji (np. budżet, długość snu) oraz zabezpieczenia (Throttle, Sanctum dla uwierzytelnionych użytkowników).
5.  **Obsługa Błędów:** Zaplanuj kody błędów dla sytuacji "Gemini niedostępne" (fallback logic z PRD).

Ostateczny plan API powinien być sformatowany w markdown (język polski) i zawierać następujące sekcje:

# REST API & Service Architecture Plan

## 1. Overview
- Krótki opis architektury hybrydowej (Blade + API endpoints for Alpine.js).

## 2. Resources & Endpoints
Dla każdego zasobu (np. PredictionSession, User, Draw) podaj:
- **Endpoint**: Metoda HTTP i URL.
- **Purpose**: Cel endpointu (np. "Used by Alpine.js to submit dream form").
- **Request Body/Params**: Struktura danych wejściowych (z typami danych).
- **Validation Rules**: Kluczowe reguły FormRequest (np. `budget` min/max).
- **Service Integration**: Jeśli dotyczy – informacja, jakie zewnętrzne serwisy są wywoływane (Rust ML, Vertex AI).
- **Response Structure**: Przykład JSON zwracanego do frontendu (użyj API Resources).

## 3. External Services Integration
- Opis kontraktów API dla komunikacji Laravel -> Rust (ML) oraz Laravel -> Vertex AI.

## 4. Error Handling & Fallbacks
- Jak API reaguje na awarię serwisów zewnętrznych (zgodnie z PRD: fallback do czystego ML bez AI).

## 5. Security & Optimization
- Rate limiting (szczególnie dla drogich zapytań AI).
- Middleware (Auth via Session/Sanctum).

Wygeneruj plan w pliku `.ai/api-plan.md`. Nie powielaj analizy w pliku wynikowym.