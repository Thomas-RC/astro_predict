Jesteś Senior Backend Developerem i Architektem Baz Danych specjalizującym się w ekosystemie Laravel 11 oraz MariaDB/MySQL.

Twoim zadaniem jest zaprojektowanie schematu bazy danych dla aplikacji "Asystent Gier Liczbowych" na podstawie dostarczonych poniżej dokumentów. Twoim celem jest stworzenie struktury, która jest wydajna, skalowalna i ściśle przestrzega konwencji frameworka Laravel.

Oto kontekst projektu:

<prd>
@.ai/prd.md
</prd>

2. NOTATKI Z SESJI PLANOWANIA I KONCEPCJA 
<session_notes>
juz znasz
</session_notes>

3. STACK TECHNOLOGICZNY 
<tech_stack>
@.ai/tech-stack.md
</tech_stack>

INSTRUKCJE WYKONANIA:

Wykonaj następujące kroki, aby utworzyć schemat bazy danych:

Analiza: Przeanalizuj dostarczone dokumenty pod kątem encji i relacji. Zwróć uwagę na wymóg przechowywania tablic liczb oraz rozróżnianie slotów czasowych losowań.

Konwencja Laravel: Zaprojektuj schemat ściśle według konwencji Laravel:

Nazwy tabel w liczbie mnogiej (np. users, draws).

Klucze główne jako id (BigInteger Auto Increment).

Klucze obce jako nazwatabeli_id (np. user_id).

Znaczniki czasowe created_at i updated_at w każdej tabeli.

Typy danych:

Użyj typu JSON do przechowywania zestawów wylosowanych/wygenerowanych liczb.

Użyj ENUM lub VARCHAR dla statusów i strategii (zdefiniuj dozwolone wartości).

Zadbaj o odpowiednie typy dla dat i walut.

OCZEKIWANY WYNIK:

Wygeneruj odpowiedź w formacie Markdown zawierającą:

Szczegółowy diagram ERD (opis tekstowy): Lista tabel wraz z kolumnami, typami danych (kompatybilnymi z MariaDB) i atrybutami (Primary Key, Foreign Key, Nullable, Unique).

Relacje: Jasny opis powiązań między tabelami (1:1, 1:N).

Indeksy: Propozycja indeksów dla optymalizacji wydajności (szczególnie dla wyszukiwania losowań i historii użytkownika).

Kod migracji SQL lub Schema Definition: Czysty kod CREATE TABLE, który można uruchomić bezpośrednio w bazie MariaDB.

Nie generuj kodu PHP migracji Laravela, lecz czysty SQL (DDL), który posłuży jako plan dla programisty. Zapisz wynik w bloku kodu.