Jesteś ekspertem Laravel 11 i architektem baz danych MariaDB/MySQL, który dba o czystość kodu i wydajność zapytań.

Ten projekt używa standardowych migracji frameworka Laravel.

Utwórz pliki migracji (PHP) dla następującego db-plan: <db-plan> {{db-plan}} <- tutaj wklej zawartość pliku db-plan.md </db-plan>

Tworzenie pliku migracji
Biorąc pod uwagę kontekst zadania, utwórz plik migracji wewnątrz folderu database/migrations/.

Plik MUSI przestrzegać konwencji nazewnictwa Laravel: YYYY_MM_DD_HHmmss_create_[table_name]_table.php

Gdzie:

YYYY_MM_DD_HHmmss to bieżący timestamp.

[table_name] to nazwa tabeli w liczbie mnogiej (np. create_prediction_sessions_table.php).

Wytyczne Techniczne (Laravel Schema Builder)
Napisz kod PHP wykorzystujący Illuminate\Database\Schema\Blueprint, który:

Struktura: Używa anonimowych klas (return new class extends Migration).

Komentarze: Zawiera komentarze wyjaśniające niestandardową logikę (szczególnie przy kolumnach wirtualnych i indeksach).

Typy danych:

Dla kolumn JSON użyj $table->json('column_name').

Dla kolumn ENUM użyj $table->enum('column_name', ['val1', 'val2']).

Dla kluczy obcych zawsze definiuj constrained() z odpowiednim onDelete (zgodnie z db-plan).

Specyficzne wymagania projektu (KRYTYCZNE):

Tabela draws: Kolumny n1 do n5 MUSZĄ być zdefiniowane jako kolumny wirtualne (Generated Columns) dla optymalizacji StatsEngine. Użyj składni: $table->unsignedTinyInteger('n1')->virtualAs("JSON_EXTRACT(numbers, '$[0]')")->index();

Tabela users: Pamiętaj o softDeletes().

Tabela prediction_sessions: Relacja do users musi mieć onDelete('set null') (wymóg RODO/anonimizacji).

Indeksy: Zdefiniuj wszystkie indeksy opisane w sekcji "3. Indeksy" planu bazy danych, w tym indeksy złożone (np. $table->index(['draw_date', 'time_slot']);).

Bezpieczeństwo: Nie używaj Row Level Security (RLS), ponieważ logikę dostępu obsługuje warstwa aplikacji Laravel (Policies/Gates), ale zadbaj o poprawne unique constraints.

Wygenerowany kod powinien być zgodny ze standardem PSR-12 i gotowy do uruchomienia polecenia php artisan migrate.