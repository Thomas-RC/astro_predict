# Dokument wymagań produktu (PRD) - Asystent Gier Liczbowych

## 1. Przegląd produktu

Asystent Gier Liczbowych to aplikacja webowa pomagająca graczom Multi Multi w podejmowaniu decyzji o wyborze liczb poprzez połączenie analizy statystycznej (ML), interpretacji snów (AI) oraz numerologii. System generuje zestawy kuponów podzielone na trzy strategie (Core, Shadow, Astro) i automatycznie śledzi trafienia.

Kluczowe założenia techniczne:
- Gra: Multi Multi (5 liczb z puli 1-80, szansa 1:1551)
- Losowania: główne o 14:00 i 22:00
- Stack: Laravel 11 + PHP 8.3, Blade + Tailwind + Alpine.js, Rust + Candle + Axum
- Deployment: Docker na pojedynczym VPS z MySQL/MariaDB
- Model biznesowy: bezpłatny w fazie MVP

## 2. Problem użytkownika

Gracze liczbowi podejmują decyzje oparte na "ślepym trafie" lub tracą czas na manualną analizę statystyk. Brakuje narzędzia, które:

1. Łączy twarde dane historyczne (matematyka/ML) z osobistą intuicją (sny, numerologia)
2. Automatycznie zarządza budżetem, rozkładając ryzyko na wiele kuponów
3. Śledzi skuteczność strategii bez konieczności ręcznego sprawdzania wyników
4. Prezentuje wyniki w przystępny sposób z wyjaśnieniem "dlaczego te liczby"

Główna wartość: Przejście z gry "jednym strzałem" na strategię budżetową pokrywającą szersze spektrum statystyczne przy zachowaniu elementu personalizacji (sny, astrologia).

## 3. Wymagania funkcjonalne

### 3.1 Autentykacja i profil użytkownika

| ID | Wymaganie | Priorytet |
|----|-----------|-----------|
| F-001 | Logowanie przez Google OAuth 2.0 | P0 |
| F-002 | Zapis profilu: email, google_id, data urodzenia | P0 |
| F-003 | Możliwość usunięcia konta i wszystkich danych (RODO) | P1 |

### 3.2 Generator kuponów

| ID | Wymaganie | Priorytet |
|----|-----------|-----------|
| F-010 | Formularz: pole tekstowe na opis snu + pole numeryczne na budżet (PLN) | P0 |
| F-011 | Przeliczanie budżetu na liczbę kuponów w trzech koszykach | P0 |
| F-012 | Podział budżetu: CORE 20%, SHADOW 30%, ASTRO 50% | P0 |
| F-013 | Generacja kuponów 5-liczbowych (format Multi Multi) | P0 |
| F-014 | Wyświetlenie wyników z podziałem na 3 sekcje (Core/Shadow/Astro) | P0 |
| F-015 | Wyświetlenie wyjaśnienia "dlaczego te liczby" dla każdego koszyka | P0 |
| F-016 | Wskaźnik pewności (confidence score) z modelu ML | P1 |

### 3.3 Mikroserwis ML (Rust)

| ID | Wymaganie | Priorytet |
|----|-----------|-----------|
| F-020 | Model MLP w Candle, input ~90 cech, output 80 floatów | P0 |
| F-021 | Endpoint REST zwracający ranking prawdopodobieństwa dla liczb 1-80 | P0 |
| F-022 | Czas inferencji poniżej 50ms | P0 |
| F-023 | Selekcja top-k liczb dla strategii CORE | P0 |

### 3.4 Dream Decoder (Gemini)

| ID | Wymaganie | Priorytet |
|----|-----------|-----------|
| F-030 | Integracja z Vertex AI (Gemini 1.5) | P0 |
| F-031 | Prompt: wybór 5 liczb z top-20 ML pasujących do symboliki snu | P0 |
| F-032 | Zwrot JSON z wybranymi liczbami i jednozdaniowym uzasadnieniem | P0 |
| F-033 | Obsługa błędów API (fallback na czyste wyniki ML bez interpretacji) | P1 |

### 3.5 Strategia ASTRO (numerologia)

| ID | Wymaganie | Priorytet |
|----|-----------|-----------|
| F-040 | Obliczanie Liczby Drogi Życia z daty urodzenia | P0 |
| F-041 | Mapowanie znaku zodiaku na szczęśliwe liczby | P0 |
| F-042 | Deterministyczny algorytm (te same dane wejściowe = te same wyniki) | P0 |

### 3.6 Strategia SHADOW (anomalie)

| ID | Wymaganie | Priorytet |
|----|-----------|-----------|
| F-050 | Identyfikacja liczb "zimnych" (rzadko wypadających) | P0 |
| F-051 | Wykrywanie anomalii statystycznych (mean reversion) | P0 |
| F-052 | Generacja kuponów z liczb o potencjale odwrócenia trendu | P0 |

### 3.7 Baza danych losowań

| ID | Wymaganie | Priorytet |
|----|-----------|-----------|
| F-060 | Parser plików mbnet (import historyczny) | P0 |
| F-061 | Cron job: codzienna aktualizacja o 22:15 | P0 |
| F-062 | Tabela draws: data, czas, time_slot, wylosowane liczby | P0 |

### 3.8 Historia i weryfikacja trafień

| ID | Wymaganie | Priorytet |
|----|-----------|-----------|
| F-070 | Zapis wygenerowanych kuponów w tabeli coupons | P0 |
| F-071 | Przeglądanie historii sesji użytkownika | P1 |
| F-072 | Usuwanie sesji z historii | P1 |
| F-073 | Automatyczne sprawdzanie trafień po losowaniu (cron) | P1 |
| F-074 | Oznaczanie kuponów: trafienie 3/5, 4/5, 5/5 | P1 |
| F-075 | Wyświetlanie statystyk skuteczności na dashboardzie | P2 |

## 4. Granice produktu

### Co wchodzi w zakres MVP

- Aplikacja webowa (responsywna, Blade + Tailwind + Alpine.js)
- Obsługa jednej gry: Multi Multi (format 5 liczb)
- Trzy strategie generowania: Core (ML), Shadow (statystyka), Astro (numerologia)
- Interpretacja snów przez Gemini
- Logowanie przez Google OAuth
- Historia sesji z automatycznym śledzeniem trafień
- Deployment: Docker na pojedynczym VPS

### Co NIE wchodzi w zakres MVP

- Automatyczny zakup kuponów przez API loterii
- Aplikacja mobilna (natywna iOS/Android)
- Funkcje społecznościowe (rankingi, udostępnianie kuponów)
- Zaawansowane wizualizacje i wykresy 3D
- Obsługa innych gier (Lotto, Eurojackpot, etc.)
- Monetyzacja i płatności
- Tryb demo bez logowania (rozważany na przyszłość)

## 5. Historyjki użytkowników

### US-001: Rejestracja i logowanie przez Google

Tytuł: Logowanie przez Google OAuth

Opis: Jako nowy użytkownik chcę zalogować się przez konto Google, aby szybko rozpocząć korzystanie z aplikacji bez tworzenia osobnego hasła.

Kryteria akceptacji:
- Przycisk "Zaloguj przez Google" na stronie głównej
- Po kliknięciu przekierowanie do Google OAuth
- Po autoryzacji utworzenie rekordu w tabeli users (email, google_id)
- Przekierowanie do formularza uzupełnienia profilu (data urodzenia)
- Przy kolejnych logowaniach pomijanie formularza daty urodzenia

### US-002: Uzupełnienie profilu astrologicznego

Tytuł: Podanie daty urodzenia

Opis: Jako zalogowany użytkownik chcę podać datę urodzenia, aby system mógł generować spersonalizowane liczby numerologiczne.

Kryteria akceptacji:
- Formularz z polem daty (date picker)
- Walidacja: data nie może być w przyszłości
- Walidacja: użytkownik musi mieć minimum 18 lat
- Zapis daty w tabeli users
- Możliwość edycji daty w ustawieniach profilu

### US-003: Generowanie strategii kuponów

Tytuł: Generowanie kuponów na podstawie snu i budżetu

Opis: Jako gracz chcę podać opis snu i budżet w PLN, aby otrzymać zestaw kuponów Multi Multi podzielonych na trzy strategie.

Kryteria akceptacji:
- Formularz z polem tekstowym na opis snu (min. 10 znaków, max 500)
- Pole numeryczne na budżet (min. wartość pozwalająca na 3 kupony)
- Przycisk "Generuj strategię"
- Loader/spinner podczas przetwarzania
- Wyświetlenie wyników w czasie poniżej 3 sekund
- Wyniki podzielone na 3 sekcje: CORE, SHADOW, ASTRO

### US-004: Przeglądanie wyników generacji

Tytuł: Wyświetlenie wygenerowanych kuponów

Opis: Jako gracz chcę zobaczyć wygenerowane kupony z wyjaśnieniem, dlaczego system wybrał te liczby.

Kryteria akceptacji:
- Sekcja CORE: kupony z liczbami ML + confidence score
- Sekcja SHADOW: kupony z liczbami "zimnymi" + wyjaśnienie strategii
- Sekcja ASTRO: kupony numerologiczne + Liczba Drogi Życia
- Każda sekcja pokazuje: listę kuponów, ilość kuponów, % budżetu
- Wyjaśnienie od Gemini dotyczące interpretacji snu (dla CORE)
- Możliwość zapisania sesji

### US-005: Zapisanie sesji

Tytuł: Zapisanie wygenerowanej strategii

Opis: Jako gracz chcę zapisać wygenerowaną strategię, aby móc do niej wrócić i sprawdzić trafienia.

Kryteria akceptacji:
- Przycisk "Zapisz sesję" na ekranie wyników
- Zapis w tabeli prediction_sessions: user_id, timestamp, parametry wejściowe
- Zapis kuponów w tabeli coupons: session_id, strategia, liczby
- Potwierdzenie zapisania (toast notification)
- Przekierowanie do historii sesji

### US-006: Przeglądanie historii sesji

Tytuł: Lista zapisanych sesji

Opis: Jako gracz chcę przeglądać historię moich wygenerowanych strategii, aby śledzić swoje wybory w czasie.

Kryteria akceptacji:
- Lista sesji posortowana od najnowszej
- Każda pozycja: data, budżet, liczba kuponów, status trafień
- Paginacja (10 sesji na stronę)
- Możliwość kliknięcia w sesję, aby zobaczyć szczegóły

### US-007: Szczegóły sesji historycznej

Tytuł: Podgląd szczegółów zapisanej sesji

Opis: Jako gracz chcę zobaczyć szczegóły konkretnej sesji, w tym wszystkie kupony i ich status trafień.

Kryteria akceptacji:
- Wyświetlenie daty i godziny generacji
- Wyświetlenie oryginalnego opisu snu
- Lista kuponów z podziałem na strategie
- Status każdego kuponu: oczekujący / przegrany / trafienie 3/5 / trafienie 4/5 / trafienie 5/5
- Wyróżnienie wizualne kuponów z trafieniami

### US-008: Usunięcie sesji

Tytuł: Usuwanie sesji z historii

Opis: Jako gracz chcę usunąć wybraną sesję z historii, aby oczyścić nieistotne rekordy.

Kryteria akceptacji:
- Przycisk "Usuń" przy każdej sesji
- Modal potwierdzenia "Czy na pewno chcesz usunąć?"
- Usunięcie rekordu z prediction_sessions i powiązanych coupons
- Toast notification o powodzeniu
- Odświeżenie listy sesji

### US-009: Automatyczna weryfikacja trafień

Tytuł: Automatyczne sprawdzanie wyników losowań

Opis: Jako gracz chcę, aby system automatycznie sprawdzał moje kupony po każdym losowaniu, bez konieczności ręcznego wprowadzania wyników.

Kryteria akceptacji:
- Cron job uruchamiany po 14:15 i 22:15
- Pobranie wyników losowania z bazy draws
- Porównanie z kuponami w tabeli coupons (status: pending)
- Aktualizacja statusu: lost / hit_3 / hit_4 / hit_5
- Zapis daty weryfikacji

### US-010: Usunięcie konta

Tytuł: Usuwanie konta i danych osobowych

Opis: Jako użytkownik chcę móc usunąć swoje konto i wszystkie powiązane dane zgodnie z RODO.

Kryteria akceptacji:
- Przycisk "Usuń konto" w ustawieniach profilu
- Modal z ostrzeżeniem o nieodwracalności
- Wymaganie potwierdzenia (wpisanie "USUŃ")
- Usunięcie rekordów: users, prediction_sessions, coupons
- Wylogowanie i przekierowanie na stronę główną
- Email potwierdzający usunięcie danych

### US-011: Obsługa błędu Gemini API

Tytuł: Fallback przy niedostępności Gemini

Opis: Jako gracz chcę otrzymać wyniki nawet gdy API Gemini jest niedostępne, aby nie tracić czasu na powtarzanie procesu.

Kryteria akceptacji:
- Timeout dla Gemini API: 10 sekund
- Przy błędzie/timeout: użycie top-5 liczb z ML bez interpretacji snu
- Informacja dla użytkownika: "Interpretacja snu chwilowo niedostępna"
- Koszyk CORE wypełniony liczbami ML
- Pozostałe koszyki (SHADOW, ASTRO) działają normalnie

### US-012: Walidacja minimalnego budżetu

Tytuł: Sprawdzenie minimalnego budżetu

Opis: Jako system chcę walidować minimalny budżet, aby każdy koszyk miał przynajmniej jeden kupon.

Kryteria akceptacji:
- Obliczenie: cena kuponu Multi Multi × 3 (minimum 1 kupon na koszyk)
- Wyświetlenie komunikatu błędu przy zbyt niskim budżecie
- Podpowiedź minimalnej wymaganej kwoty
- Blokada przycisku "Generuj" przy nieprawidłowym budżecie

### US-013: Wylogowanie

Tytuł: Wylogowanie z aplikacji

Opis: Jako zalogowany użytkownik chcę móc się wylogować, aby zabezpieczyć dostęp do mojego konta.

Kryteria akceptacji:
- Przycisk "Wyloguj" w menu użytkownika
- Usunięcie sesji po stronie serwera
- Przekierowanie na stronę główną
- Brak dostępu do chronionych stron bez ponownego logowania

### US-014: Przeglądanie statystyk skuteczności

Tytuł: Dashboard ze statystykami

Opis: Jako gracz chcę zobaczyć podsumowanie skuteczności moich strategii, aby ocenić które podejście działa najlepiej.

Kryteria akceptacji:
- Liczba wygenerowanych sesji (total)
- Liczba kuponów per strategia (CORE/SHADOW/ASTRO)
- Liczba trafień per poziom (3/5, 4/5, 5/5)
- Procent skuteczności per strategia
- Wykres trendu skuteczności w czasie (opcjonalnie P2)

### US-015: Responsywność interfejsu

Tytuł: Obsługa urządzeń mobilnych

Opis: Jako gracz chcę korzystać z aplikacji na telefonie, aby generować kupony w dowolnym miejscu.

Kryteria akceptacji:
- Layout dostosowuje się do szerokości ekranu (breakpoints: mobile, tablet, desktop)
- Czytelne fonty na małych ekranach (min. 16px)
- Przyciski o odpowiednim rozmiarze do dotykowej obsługi (min. 44x44px)
- Formularz generacji działa poprawnie na mobile
- Karty kuponów układają się w jedną kolumnę na mobile

## 6. Metryki sukcesu

### Metryki techniczne

| Metryka | Cel | Sposób mierzenia |
|---------|-----|------------------|
| Czas generacji strategii | < 3 sekundy | Logi Laravel (różnica timestamp request/response) |
| Czas inferencji ML | < 50 ms | Logi mikroserwisu Rust |
| Dostępność aplikacji | > 99% | Monitoring uptime (np. UptimeRobot) |
| Błędy API Gemini | < 5% requestów | Logi Laravel, zliczanie fallbacków |

### Metryki produktowe

| Metryka | Cel | Sposób mierzenia |
|---------|-----|------------------|
| Retencja sesji | 80% użytkowników zapisuje sesję | Stosunek prediction_sessions do unikalnych user_id |
| Powracający użytkownicy | 40% loguje się ponownie w ciągu 7 dni | Analiza dat logowania w tabeli users |
| Średnia liczba sesji/użytkownika | > 3 w pierwszym miesiącu | COUNT(prediction_sessions) / COUNT(users) |

### Metryki biznesowe

| Metryka | Cel | Sposób mierzenia |
|---------|-----|------------------|
| Koszt infrastruktury | < 10 EUR/miesiąc | Rachunek za VPS + Vertex AI |
| Baza użytkowników (3 miesiące) | 500 zarejestrowanych | COUNT(users) |
| Organiczny wzrost | 20% użytkowników z poleceń | Ankieta "Skąd wiesz o aplikacji?" |
