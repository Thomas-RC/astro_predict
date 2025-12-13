Twoim zadaniem jest wdrożenie endpointa interfejsu API REST w oparciu o podany plan wdrożenia dla aplikacji "Asystent Gier Liczbowych". Twoim celem jest stworzenie solidnej i dobrze zorganizowanej implementacji w Laravel 11, która zawiera odpowiednią walidację (FormRequest), obsługę błędów i podąża za wszystkimi logicznymi krokami opisanymi w planie.

Najpierw dokładnie przejrzyj dostarczony plan wdrożenia:

<implementation_plan> @.ai/api-plan.md, @.ai/plan-implementacji-endpointa-rest-api.md <- Szczegółowy plan endpointów, walidacji i kodów błędów </implementation_plan>

<database_schema> @.ai/db-plan.md <- Schemat bazy danych, relacje i typy danych </database_schema>

<tech_stack> @.ai/tech-stack.md <- Wersje PHP/Laravel, architektura i zewnętrzne serwisy </tech_stack>

<implementation_approach> Realizuj maksymalnie 3 kroki planu implementacji, podsumuj krótko co zrobiłeś i opisz plan na 3 kolejne działania - zatrzymaj w tym momencie pracę i czekaj na mój feedback. </implementation_approach>

Teraz wykonaj następujące kroki, aby zaimplementować punkt końcowy interfejsu API REST:

Przeanalizuj plan wdrożenia:

Określ metodę HTTP (GET, POST, PUT, DELETE itp.) dla punktu końcowego zgodnie z api-plan.md.

Określenie struktury adresu URL punktu końcowego.

Lista wszystkich oczekiwanych parametrów wejściowych.

Zrozumienie wymaganej logiki biznesowej i etapów przetwarzania danych (np. integracja z ML/Gemini).

Zwróć uwagę na wszelkie szczególne wymagania dotyczące walidacji lub obsługi błędów (zgodnie z sekcją "Obsługa błędów i fallbacki").

Rozpocznij implementację:

Rozpocznij od zdefiniowania trasy w routes/api.php i metody w odpowiednim kontrolerze.

Skonfiguruj parametry metody w oparciu o oczekiwane dane wejściowe.

Wdrożenie walidacji danych wejściowych poprzez dedykowaną klasę FormRequest (zgodnie z przykładami w api-plan.md).

Postępuj zgodnie z logicznymi krokami opisanymi w planie wdrożenia.

Wdrożenie obsługi błędów dla każdego etapu procesu (z uwzględnieniem wyjątków specyficznych dla Laravel).

Zapewnienie właściwego przetwarzania i transformacji danych zgodnie z wymaganiami.

Przygotowanie struktury danych odpowiedzi przy użyciu API Resource (ukrywanie pól wrażliwych jak prompt_hash).

Walidacja i obsługa błędów:

Wdrożenie dokładnej walidacji danych wejściowych dla wszystkich parametrów w FormRequest.

Używanie odpowiednich kodów statusu HTTP dla różnych scenariuszy (np. 422 dla błędów walidacji, 404 dla nie znaleziono, 503 dla niedostępności serwisu ML).

Dostarczanie jasnych i informacyjnych komunikatów o błędach w standardowym formacie JSON zdefiniowanym w api-plan.md.

Obsługa potencjalnych wyjątków, które mogą wystąpić podczas przetwarzania (np. timeouty usług zewnętrznych).

Rozważania dotyczące testowania:

Należy rozważyć edge case'y i potencjalne problemy, które powinny zostać przetestowane (np. brak dostępności serwisu Rust ML).

Upewnienie się, że wdrożenie obejmuje wszystkie scenariusze wymienione w planie.

Dokumentacja:

Dodaj jasne komentarze (PHP DocBlock), aby wyjaśnić złożoną logikę lub ważne decyzje.

Dołącz dokumentację dla głównej metody kontrolera i wszelkich funkcji pomocniczych.

Po zakończeniu implementacji upewnij się, że zawiera wszystkie niezbędne importy (use), definicje metod i wszelkie dodatkowe funkcje pomocnicze lub klasy wymagane do implementacji, zgodne ze standardem PHP 8.3.

Jeśli musisz przyjąć jakieś założenia lub masz jakiekolwiek pytania dotyczące planu implementacji, przedstaw je przed pisaniem kodu.

Pamiętaj, aby przestrzegać najlepszych praktyk projektowania REST API w Laravel, stosować się do wytycznych dotyczących stylu języka PHP (PSR-12/Pint) i upewnić się, że kod jest czysty, czytelny i dobrze zorganizowany.
