Jesteś doświadczonym architektem oprogramowania i ekspertem Laravel, którego zadaniem jest stworzenie szczegółowego planu wdrożenia punktu końcowego REST API (lub wewnętrznego endpointu dla Alpine.js). Twój plan poprowadzi zespół programistów w skutecznym i poprawnym wdrożeniu tego punktu końcowego w architekturze hybrydowej.

Zanim zaczniemy, zapoznaj się z poniższymi informacjami:

1. Route API specification:
<route_api_specification>
{{route-api-specification}} <- przekopiuj opis konkretnego endpointa z pliku .ai/api-plan.md (np. POST /predict)
</route_api_specification>

2. Related database resources:
<related_db_resources>
{{db-resources}} <- przekopiuj odpowiednie tabele (np. prediction_sessions, coupons, draws) z pliku db-plan.md
</related_db_resources>

3. Definicje typów i struktur danych:
<type_definitions>
{{types}} <- tutaj wklej definicje JSON response lub struktur danych (np. struktura requestu do ML Engine lub Vertex AI)
</type_definitions>

4. Tech stack:
<tech_stack>
{{tech-stack}} <- zamień na referencję do pliku @tech-stack.md
</tech_stack>

5. Implementation rules:
<implementation_rules>
- Framework: Laravel 11 (użycie Form Requests, API Resources, Service Pattern).
- Baza danych: MariaDB (uwaga na kolumny JSON i Virtual Columns).
- Frontend: Endpoint obsługuje żądania AJAX z Alpine.js lub komunikację serwer-serwer.
- Integracje: Obsługa zewnętrznych serwisów (Rust ML, Google Vertex AI) musi zawierać timeouty i try-catch (fallback logic).
</implementation_rules>

Twoim zadaniem jest stworzenie kompleksowego planu wdrożenia endpointu. Przed dostarczeniem ostatecznego planu użyj znaczników <analysis>, aby przeanalizować informacje i nakreślić swoje podejście. W tej analizie upewnij się, że:

1. Podsumuj kluczowe punkty specyfikacji endpointa (czy jest publiczny, czy wymaga autoryzacji Sanctum/Session).
2. Wymień wymagane i opcjonalne parametry ze specyfikacji (walidacja w Laravel FormRequest).
3. Wymień niezbędne klasy PHP: DTO (Data Transfer Objects), Resource Classes oraz Modele Eloquent.
4. Zastanów się, jak wyodrębnić logikę do serwisu (np. `PredictionService` lub `LotteryOrchestrator`), szczególnie jeśli endpoint wymaga komunikacji z Rust lub Vertex AI.
5. Zaplanuj walidację danych wejściowych zgodnie ze specyfikacją, zasobami bazy danych i limitami biznesowymi (np. budżet).
6. Określenie sposobu rejestrowania błędów (Log::error) oraz obsługi sytuacji awaryjnych (np. gdy mikroserwis ML nie odpowiada).
7. Identyfikacja potencjalnych zagrożeń bezpieczeństwa (Rate Limiting, poprawność danych sesji użytkownika).
8. Nakreśl potencjalne scenariusze błędów i odpowiadające im kody stanu HTTP (w tym błędy walidacji 422, błędy zewnętrzne 503).

Po przeprowadzeniu analizy utwórz szczegółowy plan wdrożenia w formacie markdown. Plan powinien zawierać następujące sekcje:

1. Przegląd punktu końcowego
2. Szczegóły żądania (Laravel Form Request)
3. Wykorzystywane typy i klasy (DTO, Services, Resources)
4. Szczegóły odpowiedzi (JSON Resource)
5. Przepływ danych (Orkiestracja: Controller -> Service -> External API -> DB)
6. Względy bezpieczeństwa i limity
7. Obsługa błędów i Fallbacki
8. Etapy wdrożenia (Krok po kroku)

W całym planie upewnij się, że:
- Używasz prawidłowych kodów stanu API (200, 201, 422, 503 itp.).
- Dostosowujesz się do stacku Laravel 11 + PHP 8.3 (typownie, readonly properties).
- Uwzględniasz specyfikę komunikacji z mikroserwisami (Rust/AI) jeśli dotyczy tego endpointu.

Końcowym wynikiem powinien być dobrze zorganizowany plan wdrożenia w formacie markdown. Oto przykład tego, jak powinny wyglądać dane wyjściowe:

```markdown
# Endpoint Implementation Plan: [METODA] [URI]

## 1. Przegląd punktu końcowego
[Krótki opis celu, np. obsługa formularza generacji strategii z Alpine.js]

## 2. Szczegóły żądania
- Metoda HTTP: [GET/POST/PUT/DELETE]
- Route Name: [np. api.predictions.store]
- Walidacja (FormRequest rules):
  - [Pole]: [Reguły, np. required, numeric, min:10]

## 3. Wykorzystywane klasy
- FormRequest: [Nazwa klasy]
- API Resource: [Nazwa klasy]
- Service/Action: [Nazwa klasy odpowiedzialnej za logikę]
- DTOs: [Jeśli potrzebne do przekazania danych do Rusta/AI]

## 4. Szczegóły odpowiedzi
[Oczekiwana struktura JSON zwracana do frontendu]

## 5. Przepływ danych
[Opis przepływu: Walidacja -> Pobranie danych z ML -> Pobranie interpretacji Gemini -> Zapis sesji w DB -> Zwrot JSON]

## 6. Względy bezpieczeństwa
[Auth middleware, Rate Limiting, sanityzacja inputu]

## 7. Obsługa błędów
[Specyficzne zachowanie przy błędach zewnętrznych API - np. fallback do strategii bez AI]

## 8. Etapy wdrożenia
1. Utworzenie testu funkcjonalnego (Pest/PHPUnit).
2. Utworzenie FormRequest z walidacją.
3. Implementacja logiki w serwisie (integracja zewnętrzna).
4. Utworzenie kontrolera i definicja routingu.
5. Mapowanie odpowiedzi w API Resource.
