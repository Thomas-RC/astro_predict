# Stack Technologiczny - Asystent Gier Liczbowych

## Przegląd architektury

```
┌─────────────────────────────────────────────────────────────────┐
│                         FRONTEND                                │
│              Blade + Tailwind CSS + Alpine.js                   │
│                    (SSR, bez SPA overhead)                      │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│                    BACKEND (ORKIESTRATOR)                       │
│                     Laravel 11 + PHP 8.3                        │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────────────────┐  │
│  │  Socialite  │  │  Eloquent   │  │  Business Logic         │  │
│  │  (OAuth)    │  │  (ORM)      │  │  (Koszyki, Budżet)      │  │
│  └─────────────┘  └─────────────┘  └─────────────────────────┘  │
└─────────────────────────────────────────────────────────────────┘
          │                                       │
          ▼                                       ▼
┌─────────────────────┐                ┌─────────────────────────┐
│   ML ENGINE (Rust)  │                │   AI / LLM              │
│  ┌───────────────┐  │                │  ┌───────────────────┐  │
│  │    Candle     │  │                │  │  Vertex AI        │  │
│  │    (MLP)      │  │                │  │  Gemini 1.5       │  │
│  └───────────────┘  │                │  └───────────────────┘  │
│  ┌───────────────┐  │                │                         │
│  │     Axum      │  │                │  Interpretacja snów     │
│  │   (HTTP API)  │  │                │  Selekcja liczb CORE    │
│  └───────────────┘  │                │  Generowanie narracji   │
└─────────────────────┘                └─────────────────────────┘
          │
          ▼
┌─────────────────────────────────────────────────────────────────┐
│                        BAZA DANYCH                              │
│                      MySQL / MariaDB                            │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌────────────────┐  │
│  │  users   │  │  draws   │  │ coupons  │  │ pred_sessions  │  │
│  └──────────┘  └──────────┘  └──────────┘  └────────────────┘  │
└─────────────────────────────────────────────────────────────────┘
```

## Komponenty

### Backend (Core)

| Technologia | Wersja | Rola |
|-------------|--------|------|
| Laravel | 11.x | Framework PHP - orkiestrator systemu, routing, middleware, API |
| PHP | 8.3 | Runtime - wymagany dla Laravel 11 |
| Composer | 2.x | Zarządzanie zależnościami PHP |

Odpowiedzialność:
- Obsługa logiki biznesowej (podział budżetu na koszyki, numerologia ASTRO)
- Zarządzanie sesjami użytkowników
- Komunikacja z mikroserwisem Rust (HTTP)
- Komunikacja z Vertex AI (SDK)
- Renderowanie widoków (Blade)
- Cron jobs (aktualizacja losowań, weryfikacja trafień)

### ML Engine

| Technologia | Wersja | Rola |
|-------------|--------|------|
| Rust | 1.75+ | Język programowania |
| Candle | 0.x | Biblioteka ML (tensor operations, neural networks) |
| Axum | 0.7+ | Framework HTTP (REST API) |

Odpowiedzialność:
- Inferencja modelu MLP ("Oracle Brain")
- Input: wektor ~90 cech (one-hot encoding losowań, daty, sloty)
- Output: 80 floatów (prawdopodobieństwo dla liczb 1-80)
- Endpoint REST: `POST /predict` zwracający ranking liczb
- Cel wydajnościowy: <50ms na request

### AI / LLM

| Technologia | Wersja | Rola |
|-------------|--------|------|
| Google Vertex AI | - | Platforma ML Google Cloud |
| Gemini 1.5 | Flash/Pro | Model LLM do interpretacji snów |

Odpowiedzialność:
- Interpretacja opisu snu użytkownika
- Selekcja 5 liczb z top-20 ML pasujących do symboliki snu
- Generowanie jednozdaniowego uzasadnienia wyboru
- Format output: JSON

Limity (darmowy tier):
- 60 requestów/minutę
- Wystarczające dla MVP

### Baza danych

| Technologia | Wersja | Rola |
|-------------|--------|------|
| MySQL | 8.0+ | Relacyjna baza danych |
| MariaDB | 10.6+ | Alternatywa dla MySQL (kompatybilna) |

Tabele:
- `users` - profile użytkowników (email, google_id, birth_date)
- `draws` - historia losowań Multi Multi (data, czas, slot, liczby)
- `coupons` - wygenerowane kupony (session_id, strategia, liczby, status)
- `prediction_sessions` - sesje generacji (user_id, timestamp, parametry)

### Frontend

| Technologia | Wersja | Rola |
|-------------|--------|------|
| Blade | (Laravel) | Silnik szablonów PHP |
| Tailwind CSS | 3.x | Framework CSS (utility-first) |
| Alpine.js | 3.x | Lekki framework JS (reaktywność bez SPA) |

Odpowiedzialność:
- Server-Side Rendering (SSR)
- Responsywny interfejs (mobile-first)
- Interaktywne elementy (formularze, modals, toasts)
- Brak build step dla JS (CDN lub asset bundling przez Vite)

### Autentykacja

| Technologia | Wersja | Rola |
|-------------|--------|------|
| Laravel Socialite | 5.x | Pakiet OAuth dla Laravel |
| Google OAuth 2.0 | - | Provider autentykacji |

Flow:
1. Użytkownik klika "Zaloguj przez Google"
2. Redirect do Google OAuth consent screen
3. Callback z tokenem do Laravel
4. Utworzenie/aktualizacja rekordu w `users`
5. Sesja Laravel

### Infrastruktura

| Technologia | Wersja | Rola |
|-------------|--------|------|
| Docker | 24+ | Konteneryzacja aplikacji |
| Docker Compose | 2.x | Orkiestracja kontenerów lokalnie |
| Nginx | 1.24+ | Reverse proxy, serwowanie statycznych plików |

Kontenery:
- `app` - Laravel + PHP-FPM
- `ml` - Rust binary (~50MB image)
- `db` - MySQL/MariaDB
- `nginx` - Reverse proxy

### Narzędzia developerskie

| Technologia | Rola |
|-------------|------|
| Git | Kontrola wersji |
| PHPStan | Statyczna analiza PHP |
| Pint | Code style PHP (Laravel) |
| Clippy | Linter Rust |
| Pest | Testy PHP |

## Wymagania środowiskowe

### Produkcja (VPS)

- CPU: 2 vCPU (współdzielone OK)
- RAM: 4 GB minimum
- Dysk: 20 GB SSD
- OS: Ubuntu 22.04 LTS / Debian 12
- Szacowany koszt: ~5-10 EUR/miesiąc (Hetzner, OVH)

### Development (lokalne)

- Docker Desktop lub Docker Engine
- PHP 8.3 + Composer (opcjonalnie, dla IDE)
- Rust toolchain (dla pracy nad mikroserwisem ML)
- Node.js 20+ (dla Vite/asset bundling)

## Komunikacja między komponentami

```
Laravel ──HTTP POST /predict──► Rust/Axum
         ◄──JSON {scores: [...]}──

Laravel ──HTTP POST (Vertex AI SDK)──► Gemini
         ◄──JSON {numbers: [...], explanation: "..."}──

Laravel ──Eloquent──► MySQL
         ◄──Models──
```

## Zmienne środowiskowe

```env
# Laravel
APP_ENV=production
APP_KEY=base64:...
DB_CONNECTION=mysql
DB_HOST=db
DB_DATABASE=lottery_assistant
DB_USERNAME=app
DB_PASSWORD=secret

# Google OAuth
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=https://example.com/auth/google/callback

# Vertex AI
GOOGLE_CLOUD_PROJECT=...
GOOGLE_APPLICATION_CREDENTIALS=/path/to/service-account.json

# ML Service
ML_SERVICE_URL=http://ml:3000
ML_SERVICE_TIMEOUT=5000

# Security
SESSION_DRIVER=database
SESSION_ENCRYPT=true
```
