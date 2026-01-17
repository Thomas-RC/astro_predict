Jesteś ekspertem UI/UX i Architektem Frontendowym, którego zadaniem jest zaplanowanie interfejsu użytkownika dla aplikacji "Asystent Gier Liczbowych" (MVP). Twoim celem jest wygenerowanie listy pytań i zaleceń, które posłużą do stworzenia szczegółowych makiet i struktury widoków.

Aplikacja ma architekturę hybrydową: Laravel 11 (Blade/SSR) obsługuje routing i główne widoki, a Alpine.js zarządza interaktywnością (formularze, asynchroniczne żądania API).

Proszę o uważne zapoznanie się z poniższymi informacjami:

<product_requirements> @.ai/prd.md </product_requirements>

<tech_stack> @.ai/tech-stack.md </tech_stack>

<api_plan> @.ai/api-plan.md </api_plan>

Przeanalizuj dostarczone informacje, koncentrując się na aspektach istotnych dla projektowania interfejsu w modelu hybrydowym (SSR + Islands of Interactivity). Rozważ następujące kwestie:

Kluczowe Widoki (Blade): Zidentyfikuj, które ekrany powinny być renderowane po stronie serwera (np. Dashboard, Historia Sesji, Landing Page), a które sekcje wymagają dynamicznych komponentów Alpine.js.

Obsługa Procesu Generacji (Dream Decoder): Zaprojektuj flow użytkownika dla endpointu POST /api/sessions. Jak obsłużyć czas oczekiwania na interpretację snu (Gemini) i predykcję ML? (Loader, skeleton screens, komunikaty).

Wizualizacja Strategii: Jak czytelnie zaprezentować wyniki podzielone na trzy koszyki (Core, Shadow, Astro) na jednym ekranie, szczególnie na urządzeniach mobilnych (Tabs vs Stacked Cards).

Komponenty UI: Zdefiniuj potrzebne "cegiełki" interfejsu (np. "Kula z liczbą", "Karta Kuponu", "Wskaźnik Pewności ML", "Toast Notification" dla statusów API).

Responsywność (Mobile First): Aplikacja jest skierowana do graczy, często korzystających z telefonów. Jak tabele z wynikami i formularze mają skalować się w dół?

Obsługa Błędów i Fallback: Jak interfejs powinien zareagować, gdy API zwróci status o niedostępności Gemini (fallback do czystego ML), aby użytkownik czuł się zaopiekowany?

Interakcja z API: W jaki sposób komponenty Alpine.js będą komunikować się z endpointami (np. zapisywanie sesji, usuwanie historii) bez pełnego przeładowania strony.

Na podstawie analizy wygeneruj listę 10 pytań i zaleceń w formie łączonej (pytanie + zalecenie). Powinny one dotyczyć konkretnych rozwiązań dla Asystenta Gier Liczbowych.

Rozważ pytania dotyczące:

Sposobu prezentacji formularza "Opisz swój sen" (wielkość pola, podpowiedzi/placeholder).

Hierarchii informacji na Karcie Wyniku (co jest ważniejsze: liczby czy uzasadnienie Gemini?).

Nawigacji mobilnej (Bottom Bar vs Hamburger Menu) w kontekście 4-5 głównych widoków.

Wizualizacji "Liczby Drogi Życia" i danych astrologicznych w sekcji Astro.

Zarządzania stanem formularza w Alpine.js (walidacja frontendowa vs backendowa).

Sposobu wyświetlania historycznych trafień (wyróżnienie kolorystyczne trafionych liczb).

UX procesu logowania przez Google i uzupełniania daty urodzenia (onboarding).

Dane wyjściowe powinny mieć następującą strukturę:

<pytania> W tym miejscu proszę wymienić pytania i zalecenia, dla przejrzystości opatrzone numerami. Format: [Numer]. [Pytanie dotyczące konkretnego elementu UI/UX] Rekomendacja: [Konkretna propozycja rozwiązania zgodna ze stackiem Laravel+Alpine i założeniami PRD]

Przykład:

W jaki sposób zaprezentować użytkownikowi, że system "myśli" podczas analizy snu przez AI? Rekomendacja: Należy użyć komponentu Alpine.js z animowanym loaderem i zmieniającymi się komunikatami tekstowymi (np. "Analiza symboli...", "Konsultacja z wyrocznią..."), aby ukryć czas oczekiwania na response z backendu.

</pytania>

Skoncentruj się na dostarczeniu praktycznych wytycznych, które pozwolą bezpośrednio przejść do kodowania widoków Blade i styli Tailwind. Nie dołączaj żadnych dodatkowych komentarzy poza określonym formatem.