Twoim zadaniem jest zaimplementowanie hybrydowego widoku (Laravel Blade + Alpine.js) w oparciu o dostarczony plan. Twoim celem jest stworzenie kodu, który jest zgodny z architekturą "Islands of Interactivity", wykorzystuje Tailwind CSS (Mobile-First) i poprawnie komunikuje się z API.

Najpierw przejrzyj zatwierdzony plan implementacji: <implementation_plan> {{implementation-plan}} <- wklej zawartość wygenerowanego wcześniej pliku .ai/{view}-implementation-plan.md </implementation_plan>

Przejrzyj standardy architektury UI i komponentów: <ui_architecture> @.ai/ui-plan.md </ui_architecture>

Przejrzyj kontrakty API i strukturę danych: <api_contracts> @.ai/api-plan.md </api_contracts>

Strategia Realizacji (Iteracyjna): <implementation_approach> Realizuj maksymalnie 3 kroki z planu implementacji naraz. Po wykonaniu kodu dla tych kroków, podsumuj krótko co zrobiłeś i opisz plan na 3 kolejne działania. Zatrzymaj się w tym momencie i czekaj na mój feedback/zatwierdzenie ("Kontynuuj"). </implementation_approach>

Dokładnie przeanalizuj plan. Zwróć uwagę na przekazywanie danych z backendu (Blade @json) do frontendu (Alpine x-data) oraz na obsługę stanów ładowania.

Wykonaj implementację zgodnie z następującymi wytycznymi:

Backend (Laravel):

Zdefiniuj Route i metodę w Controllerze.

Przygotuj dane początkowe (Initial State).

Jeśli wymagane, utwórz FormRequest do walidacji danych przychodzących z Alpine.js.

Struktura Widoku (Blade):

Utwórz plik widoku rozszerzający główny layout.

Zdefiniuj statyczną strukturę HTML.

Wykorzystaj zdefiniowane komponenty Blade (np. <x-number-ball>, <x-basket-card>).

Logika Frontend (Alpine.js):

Zdefiniuj obiekt stanu x-data.

Zainicjuj dane przy użyciu dyrektywy @json($data).

Zaimplementuj metody komunikacji z API (Fetch) uwzględniając CSRF token.

Obsłuż walidację frontendową i stany błędów.

Stylowanie (Tailwind CSS):

Stosuj podejście Mobile-First (style bazowe dla mobile, md: dla desktopu).

Używaj kolorów zdefiniowanych w configu (np. bg-core-500, text-shadow-600).

Obsługa Błędów:

Implementuj obsługę błędów sieciowych i walidacji (kod 422).

Wykorzystaj globalny store powiadomień ($dispatch('toast', ...)).

Rozpocznij pracę. Przeanalizuj plan i wykonaj pierwsze 3 kroki implementacji (zazwyczaj: Route/Controller, Struktura Blade, Podstawowy Alpine Component). Pisz kod gotowy do produkcji.