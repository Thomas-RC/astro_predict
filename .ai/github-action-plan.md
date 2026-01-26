
**Jesteś specjalistą GitHub Actions dla projektu Laravel + Playwright + Rust ML**

Stwórz scenariusz `pull-request.yml` na podstawie reguł z `.cursor/rules/github-actions.mdc`.

## Stack technologiczny (z `.ai/tech-stack.md`)

**Backend:**
- Laravel 12.x + PHP 8.2
- Composer 2.x
- PHPUnit 11.5.3 (86 Unit testów w `tests/Unit/`)

**Frontend:**
- Blade + Tailwind CSS 4.0 + Alpine.js
- Vite 7.0.7

**Testing:**
- PHPUnit: SQLite in-memory (z `phpunit.xml`)
- Playwright 1.58.0 (z `app/playwright.config.ts`)

**External Services:**
- ML Service: Rust/Axum (HTTP API)
- Vertex AI: Google Gemini 1.5 Flash

## Struktura workflow

```
pull-request.yml:
├── Job 1: lint (PHP Pint + opcjonalnie Prettier)
├── Job 2-3 (parallel, depends_on: lint):
│   ├── unit-test (PHPUnit, SQLite in-memory)
│   └── e2e-test (Playwright, MySQL service container)
└── Job 4: status-comment (depends_on: [unit-test, e2e-test])
```

## Wymagania specyficzne

### Wspólne dla wszystkich jobów:
- `working-directory: ./app` dla Laravel/PHP komend
- PHP 8.2, extensions: `mbstring, sqlite` (unit), `mbstring, pdo_mysql` (e2e)
- Node.js 20 z cache: `npm`, `cache-dependency-path: app/package-lock.json`

### Job: lint
- PHP Pint: `./vendor/bin/pint --test` (tylko sprawdzenie, bez zmian)
- Opcjonalnie: `npx prettier --check "resources/**/*.{js,css}"`

### Job: unit-test
- **Baza danych:** SQLite in-memory (z `phpunit.xml`) - **NIE** potrzebuje MySQL service container
- **Instalacja:**
  - `composer install --prefer-dist --no-interaction --no-progress`
- **Konfiguracja:**
  - `php artisan config:clear --ansi`
- **Wykonanie:**
  - `php artisan test --testsuite=Unit` (lub `composer test`)
- **Coverage:**
  - Setup PHP z `coverage: xdebug`
  - `php artisan test --testsuite=Unit --coverage --min=70`
  - Upload coverage report jako artifact

### Job: e2e-test
- **Środowisko:** `APP_ENV=testing` (NIE "integration" - Laravel wymaga "testing" dla test routes)
- **Baza danych:** MySQL 8.0 service container z health check:
  ```yaml
  services:
    mysql:
      image: mysql:8.0
      env:
        MYSQL_ROOT_PASSWORD: password
        MYSQL_DATABASE: testing
      ports:
        - 3306:3306
      options: --health-cmd="mysqladmin ping" --health-interval=10s --health-timeout=5s --health-retries=3
  ```
- **Zmienne środowiskowe z secrets** (na podstawie `.env.example`):
  ```yaml
  env:
    APP_ENV: testing
    APP_URL: http://127.0.0.1:8000
    DB_CONNECTION: mysql
    DB_HOST: 127.0.0.1
    DB_PORT: 3306
    DB_DATABASE: testing
    DB_USERNAME: root
    DB_PASSWORD: password
    GOOGLE_CLIENT_ID: ${{ secrets.GOOGLE_CLIENT_ID }}
    GOOGLE_CLIENT_SECRET: ${{ secrets.GOOGLE_CLIENT_SECRET }}
    GOOGLE_REDIRECT_URI: http://127.0.0.1:8000/auth/google/callback
    ML_SERVICE_URL: ${{ secrets.ML_SERVICE_URL }}
    ML_SERVICE_TIMEOUT: 5000
    GOOGLE_CLOUD_PROJECT: ${{ secrets.GOOGLE_CLOUD_PROJECT }}
    VERTEX_AI_LOCATION: us-central1
    VERTEX_AI_MODEL: gemini-1.5-flash
    INTERNAL_API_SECRET: ${{ secrets.INTERNAL_API_SECRET }}
  ```
- **Instalacja:**
  - `composer install --prefer-dist --no-interaction --no-progress`
  - `npm ci`
  - `npm run build`
  - Playwright browsers wg `playwright.config.ts`: `npx playwright install --with-deps chromium` (tylko chromium dla szybkości)
- **Konfiguracja Laravel:**
  - `cp .env.example .env`
  - `php artisan key:generate`
  - `php artisan migrate --force`
- **Start serwera:**
  ```bash
  php artisan serve --host=127.0.0.1 --port=8000 &
  sleep 5
  curl -f http://127.0.0.1:8000 || exit 1
  ```
- **Wykonanie:**
  - `npx playwright test`
- **Artifacts:**
  - Playwright HTML report (`if: always()`, 30 dni)
  - Test results: screenshots, videos (`if: failure()`, 7 dni)

### Job: status-comment
- **Triggers:** `if: always() && (needs.unit-test.result == 'success' && needs.e2e-test.result == 'success')`
- Używa `actions/github-script@v7` lub `peter-evans/create-or-update-comment@v4`
- Komentarz zawiera:
  - ✅ Status testów (unit + e2e)
  - 📊 Liczba testów (86 Unit, X E2E)
  - 🔗 Link do artifacts (coverage, playwright report)

## Dodatkowe uwagi
- Workflow uruchamia się na: `pull_request` (branches: `master`, `develop`)
- Używaj najnowszych wersji actions (weryfikuj w pre-flight checks z `.cursor/rules/github-actions.mdc`)
- Timeout: 15 minut dla e2e-test, 5 minut dla unit-test
- Retry: 2 dla Playwright (flaky tests)
