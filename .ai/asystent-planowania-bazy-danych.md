Jesteś asystentem AI, którego zadaniem jest pomoc w zaplanowaniu schematu bazy danych w MariaDB (lub MySQL) dla MVP (Minimum Viable Product) na podstawie dostarczonych informacji. Twoim celem jest wygenerowanie listy pytań i zaleceń, które zostaną wykorzystane w kolejnym kroku do utworzenia migracji Laravel i schematu bazy danych.

Prosimy o uważne zapoznanie się z poniższymi informacjami:

<product_requirements>
@.ai/prd.md
</product_requirements>

<tech_stack>
@.ai/tech-stack.md
</tech_stack>

Przeanalizuj dostarczone informacje, koncentrując się na aspektach istotnych dla projektowania bazy danych w środowisku Laravel 11 + MariaDB. Rozważ następujące kwestie:

Zidentyfikuj kluczowe encje: Skup się na użytkownikach (Google OAuth, dane urodzenia dla Astro), sesjach generowania (sny, budżet), kuponach (z podziałem na strategie Core/Shadow/Astro) oraz wynikach losowań (Multi Multi).

Określ relacje: Zdefiniuj powiązania między użytkownikiem, jego sesjami predykcji a wygenerowanymi kuponami (One-to-Many).

Typy danych i formaty: Rozważ, jak przechowywać zestawy liczb (np. JSON vs relacje), wyniki interpretacji snów oraz statusy trafień.

Wydajność: Pomyśl o indeksowaniu tabeli draws (częste wyszukiwania przez mikroserwis ML) oraz tabeli coupons (masowe sprawdzanie trafień przez Cron).

Konwencje Laravel: Upewnij się, że zalecenia są zgodne z konwencją Eloquent (nazwy tabel w liczbie mnogiej, klucze obce model_id, timestamps).

Specyfika MySQL/MariaDB: Rozważ użycie odpowiednich typów kolumn (np. TINYINT dla statusów, JSON dla metadanych z API Gemini).

Na podstawie analizy wygeneruj listę 10 pytań i zaleceń w formie łączonej (pytanie + zalecenie). Powinny one dotyczyć wszelkich niejasności, potencjalnych problemów lub obszarów, w których potrzeba więcej informacji, aby stworzyć optymalny schemat. Rozważ pytania dotyczące:

Przechowywania wylosowanych/wytypowanych liczb (kolumny proste, JSON, czy tabela łącząca).

Obsługi statusów kuponów (oczekujący, przegrany, trafienie 3/4/5).

Strategii indeksowania dla szybkiego wyszukiwania historycznych losowań.

Przechowywania danych z zewnętrznych API (Gemini response, ML score).

Integralności danych przy usuwaniu konta (kaskadowe usuwanie vs soft deletes - RODO).

Obsługi dat i stref czasowych dla losowań (głównych i wieczornych).

Dane wyjściowe powinny mieć następującą strukturę:

<pytania> Wymień tutaj swoje pytania i zalecenia, ponumerowane dla przejrzystości:

Na przykład:

Jak powinniśmy przechowywać 5 wytypowanych liczb w tabeli coupons?

Rekomendacja: Zalecam użycie kolumny typu JSON (lub TEXT w starszych wersjach), aby przechowywać tablicę liczb [12, 45, 7, 23, 80]. Jest to wydajniejsze w zapisie i odczycie w Laravel (castowanie atrybutów) niż tworzenie osobnej tabeli łączącej, ponieważ liczby na kuponie są niezmienne po wygenerowaniu. </pytania>

Pamiętaj, że Twoim celem jest dostarczenie kompleksowej listy pytań i zaleceń, które pomogą w stworzeniu solidnego schematu bazy danych MariaDB dla aplikacji typu Lottery Assistant. Skoncentruj się na jasności, trafności i dokładności swoich wyników. Nie dołączaj żadnych dodatkowych komentarzy ani wyjaśnień poza określonym formatem wyjściowym.

Kontynuuj ten proces, generując nowe pytania i rekomendacje w oparciu o przekazany kontekst i odpowiedzi użytkownika, dopóki użytkownik wyraźnie nie poprosi o podsumowanie.