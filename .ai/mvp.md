# MVP - Asystent Gier Liczbowych

## Główny problem

Gracze liczbowi podejmują decyzje oparte na "ślepym trafie" lub tracą czas na manualną analizę statystyk, nie mając narzędzia, które połączyłoby twarde dane historyczne (matematyka) z ich osobistą intuicją (sny) w spójną strategię zarządzania budżetem.

## Najmniejszy zestaw funkcjonalności

- **Logowanie przez Google (OAuth)** - w celu zapisywania historii
- **Generowanie zestawów liczb (kuponów)** - w oparciu o 3 strategie:
  - Core (ML)
  - Shadow (Statystyka/Anomalie)
  - Astro (Numerologia)
- **Moduł "Dream Decoder"** - interpretacja opisu snu przez AI (Gemini) i konwersja na liczby
- **Mikroserwis ML (Rust)** - zwracający probabilistykę dla nadchodzącego losowania
- **Zarządzanie budżetem** - przeliczanie kwoty w PLN na liczbę kuponów w odpowiednich koszykach
- **Historia sesji** - przeglądanie i usuwanie wygenerowanych strategii

## Co NIE wchodzi w zakres MVP

- Automatyczny zakup kuponów przez API loterii (integracja bankowa)
- Aplikacja mobilna (natywna iOS/Android) - startujemy jako Web App
- Społecznościowe funkcje (rankingi trafień, udostępnianie kuponów znajomym)
- Zaawansowane wykresy 3D i wizualizacje trendów w czasie rzeczywistym
- Obsługa wielu gier jednocześnie (skupienie na jednej, np. Mini Lotto lub Lotto)

## Kryteria sukcesu

- Czas generowania pełnej strategii (ML + AI) poniżej 3 sekund
- 80% użytkowników zapisuje wygenerowaną sesję (nie odrzuca wyników od razu)
- Prawidłowa orkiestracja: Input użytkownika → Rust (ML) → Vertex AI (Gemini) → Output na ekranie