# Instrukcje implementacji testów E2E - Playwright

**Dla programisty:** Szczegółowe kroki wdrożenia 3 testów E2E UI

---

## Faza 1: Setup środowiska

### Krok 1: Instalacja Playwright
```bash
# W głównym katalogu projektu
npm init -y  # jeśli nie ma package.json
npm install -D @playwright/test
npx playwright install chromium
```

**Co się stanie:**
- Zostanie utworzony/zaktualizowany `package.json`
- Playwright zostanie dodany do devDependencies
- Chromium browser zostanie pobrany (~180MB)

### Krok 2: Struktura katalogów
```bash
mkdir -p e2e/{tests,fixtures,utils}
```

Utwórz następujące pliki (puste na razie):
- `playwright.config.ts` (root projektu)
- `e2e/tests/01-login-onboarding.spec.ts`
- `e2e/tests/02-create-prediction.spec.ts`
- `e2e/tests/03-view-history.spec.ts`
- `e2e/fixtures/auth.setup.ts`
- `e2e/utils/mock-oauth.ts`

### Krok 3: Konfiguracja Playwright
Skopiuj do `playwright.config.ts`:

```typescript
import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
  testDir: './e2e/tests',
  fullyParallel: true,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 0,
  workers: process.env.CI ? 1 : undefined,

  reporter: [
    ['html'],
    ['list']
  ],

  use: {
    baseURL: 'http://localhost',
    trace: 'on-first-retry',
    screenshot: 'only-on-failure',
    video: 'retain-on-failure',
  },

  projects: [
    {
      name: 'chromium',
      use: { ...devices['Desktop Chrome'] },
    },
  ],

  webServer: {
    command: 'docker compose up -d && make dev',
    url: 'http://localhost',
    reuseExistingServer: !process.env.CI,
    timeout: 120000,
  },
});
```

**✅ Podsumowanie Fazy 1:**
- Playwright zainstalowany + browser Chromium
- Struktura katalogów `e2e/` utworzona
- Konfiguracja `playwright.config.ts` gotowa (auto-start dev servera)

---

## Faza 2: Helpery i mocki

### Krok 4: Mock OAuth (`e2e/utils/mock-oauth.ts`)
```typescript
import { Page } from '@playwright/test';

export async function mockGoogleOAuth(page: Page) {
  // Intercept Google OAuth redirect
  await page.route('**/auth/google/redirect', async route => {
    await route.fulfill({
      status: 302,
      headers: {
        'Location': '/auth/google/callback?code=mock_code_12345'
      }
    });
  });

  // Mock OAuth callback
  await page.route('**/auth/google/callback*', async route => {
    await route.fulfill({
      status: 302,
      headers: {
        'Location': '/onboarding',
        'Set-Cookie': 'laravel_session=mock_session_token; Path=/; HttpOnly'
      }
    });
  });
}
```

**Co robi:** Symuluje logowanie Google bez prawdziwego OAuth flow.

### Krok 5: Helper autoryzacji (`e2e/fixtures/auth.setup.ts`)
```typescript
import { Page } from '@playwright/test';

export async function loginAsUser(page: Page) {
  // Utwórz użytkownika testowego przez API
  const response = await page.request.post('/api/test/create-user', {
    data: {
      email: 'test@playwright.com',
      name: 'E2E Test User',
      birth_date: '1990-05-15'
    }
  });

  const { token } = await response.json();

  // Ustaw cookie z sesją
  await page.context().addCookies([{
    name: 'laravel_session',
    value: token,
    domain: 'localhost',
    path: '/',
  }]);
}
```

**Co robi:** Tworzy zalogowanego użytkownika dla testów (bez UI).

### Krok 6: API endpoints dla testów (Laravel)
Utwórz `routes/test.php` (ładowany tylko w `APP_ENV=testing`):

```php
<?php

use Illuminate\Support\Facades\Route;
use App\Models\User;
use App\Models\PredictionSession;
use App\Models\Coupon;

// Tylko w środowisku testowym
if (app()->environment('testing')) {

    Route::post('/api/test/create-user', function (Request $request) {
        $user = User::factory()->create([
            'email' => $request->email,
            'name' => $request->name,
            'birth_date' => $request->birth_date,
        ]);

        $token = $user->createToken('e2e-test')->plainTextToken;

        return response()->json(['token' => $token]);
    });

    Route::post('/api/test/seed-sessions', function (Request $request) {
        $user = auth()->user();
        $count = $request->get('count', 3);
        $verifiedCount = $request->get('verified', 1);

        // Utwórz sesje
        $sessions = PredictionSession::factory()
            ->count($count)
            ->for($user)
            ->create();

        // Zweryfikuj pierwszą sesję
        if ($verifiedCount > 0) {
            $session = $sessions->first();
            $session->coupons()->each(function ($coupon) {
                $coupon->update([
                    'result_type' => fake()->randomElement(['hit_3', 'hit_4', 'lost']),
                    'verified_at' => now(),
                ]);
            });
        }

        return response()->json(['success' => true]);
    });
}
```

Dodaj do `bootstrap/app.php`:
```php
if (app()->environment('testing')) {
    require __DIR__.'/../routes/test.php';
}
```

**✅ Podsumowanie Fazy 2:**
- Mock OAuth gotowy (bypass Google login)
- Helper `loginAsUser()` do szybkiego logowania
- API endpoints `/api/test/*` do seedowania danych testowych

---

## Faza 3: Test 1 - Login & Onboarding

### Krok 7: Implementacja testu (`e2e/tests/01-login-onboarding.spec.ts`)
```typescript
import { test, expect } from '@playwright/test';
import { mockGoogleOAuth } from '../utils/mock-oauth';

test.describe('Login & Onboarding Flow', () => {
  test('user can login via Google and complete onboarding', async ({ page }) => {
    // Setup OAuth mock
    await mockGoogleOAuth(page);

    // 1. Odwiedź stronę główną
    await page.goto('/');
    await expect(page).toHaveTitle(/Asystent Gier Liczbowych/);

    // 2. Kliknij przycisk logowania
    await page.click('text=Zaloguj przez Google');

    // 3. Sprawdź przekierowanie na onboarding
    await expect(page).toHaveURL('/onboarding');
    await expect(page.locator('h1')).toContainText('Witaj');

    // 4. Wypełnij formularz onboarding
    await page.fill('input[name="birth_date"]', '1990-05-15');
    await page.click('button:has-text("Dalej")');

    // 5. Sprawdź przekierowanie na dashboard
    await expect(page).toHaveURL('/dashboard');
    await expect(page.locator('text=Generator predykcji')).toBeVisible();
    await expect(page.locator('text=Byk')).toBeVisible(); // Zodiak dla 1990-05-15
  });
});
```

### Krok 8: Dostosuj selektory do UI
**WAŻNE:** Powyższy kod używa tekstów i nazw inputów. Sprawdź w kodzie UI:
- Czy przycisk logowania ma tekst "Zaloguj przez Google"?
- Czy input daty ma `name="birth_date"`?
- Czy przycisk ma tekst "Dalej"?

Jeśli nie, dodaj `data-testid` w komponentach React/Blade:
```jsx
<button data-testid="google-login-btn">...</button>
<input data-testid="birth-date-input" name="birth_date" />
<button data-testid="onboarding-submit">Dalej</button>
```

Wtedy użyj:
```typescript
await page.click('[data-testid="google-login-btn"]');
await page.fill('[data-testid="birth-date-input"]', '1990-05-15');
```

### Krok 9: Uruchom pierwszy test
```bash
npx playwright test 01-login-onboarding --headed
```

**Debugowanie:**
- Jeśli test failuje, użyj `--debug` do step-by-step
- Sprawdź screenshoty w `test-results/`
- Sprawdź czy mock OAuth działa (console logs)

**✅ Podsumowanie Fazy 3:**
- Test 1 zaimplementowany (Login & Onboarding)
- Selektory dostosowane do UI (data-testid)
- Test uruchomiony i zweryfikowany lokalnie

---

## Faza 4: Test 2 - Generowanie predykcji

### Krok 10: Implementacja testu (`e2e/tests/02-create-prediction.spec.ts`)
```typescript
import { test, expect } from '@playwright/test';
import { loginAsUser } from '../fixtures/auth.setup';

test.describe('Create Prediction Flow', () => {
  test.beforeEach(async ({ page }) => {
    await loginAsUser(page);
  });

  test('user can generate prediction with coupons', async ({ page }) => {
    // 1. Przejdź na dashboard
    await page.goto('/dashboard');

    // 2. Wypełnij formularz generatora
    await page.fill('input[name="budget"]', '25.00');
    await page.fill('input[name="target_draw_date"]', '2024-06-15');
    await page.selectOption('select[name="target_time_slot"]', 'evening');
    await page.fill('textarea[name="dream_text"]', 'Śniły mi się liczby');

    // 3. Wyślij formularz
    await page.click('button:has-text("Generuj kupony")');

    // 4. Poczekaj na komunikat sukcesu
    await expect(page.locator('text=Wygenerowano kupony')).toBeVisible({ timeout: 10000 });

    // 5. Sprawdź przekierowanie lub wyświetlenie kuponów
    const url = page.url();
    expect(url).toMatch(/\/(dashboard|history\/\d+)/);

    // 6. Zweryfikuj sekcje strategii
    await expect(page.locator('text=CORE')).toBeVisible();
    await expect(page.locator('text=SHADOW')).toBeVisible();
    await expect(page.locator('text=ASTRO')).toBeVisible();

    // 7. Zweryfikuj kulki z liczbami
    const numberBalls = page.locator('.number-ball');
    expect(await numberBalls.count()).toBeGreaterThan(0);

    // 8. Zweryfikuj status
    await expect(page.locator('text=Oczekujący')).toBeVisible();
  });
});
```

### Krok 11: Dodaj data-testid do komponentów
W komponencie generatora (`resources/js/Pages/Dashboard.tsx` lub podobny):
```jsx
<input
  data-testid="budget-input"
  name="budget"
  type="number"
/>
<input
  data-testid="draw-date-input"
  name="target_draw_date"
  type="date"
/>
<select
  data-testid="time-slot-select"
  name="target_time_slot"
>
  <option value="evening">Wieczorny</option>
</select>
<button data-testid="generate-btn">Generuj kupony</button>
```

W komponencie kuponów:
```jsx
<div className="number-ball" data-testid="number-ball">
  {number}
</div>
```

### Krok 12: Uruchom test
```bash
npx playwright test 02-create-prediction --headed
```

**Uwaga:** Ten test może trwać dłużej (~15-20s) bo wywołuje VertexAI API. W mocku można skrócić czas.

**✅ Podsumowanie Fazy 4:**
- Test 2 zaimplementowany (Create Prediction)
- Formularz generatora ma data-testid
- Test przechodzi przez pełny flow generowania kuponów

---

## Faza 5: Test 3 - Historia predykcji

### Krok 13: Implementacja testu (`e2e/tests/03-view-history.spec.ts`)
```typescript
import { test, expect } from '@playwright/test';
import { loginAsUser } from '../fixtures/auth.setup';

test.describe('View History Flow', () => {
  test.beforeEach(async ({ page }) => {
    await loginAsUser(page);

    // Seed bazy danych
    await page.request.post('/api/test/seed-sessions', {
      data: {
        count: 3,
        verified: 1
      }
    });
  });

  test('user can view prediction history and coupon details', async ({ page }) => {
    // 1. Przejdź na historię
    await page.goto('/history');

    // 2. Zweryfikuj listę sesji
    await expect(page.locator('h1')).toContainText('Historia');
    const sessionCards = page.locator('[data-testid="session-card"]');
    expect(await sessionCards.count()).toBe(3);

    // 3. Znajdź zweryfikowaną sesję
    const verifiedSession = page.locator('text=Zweryfikowana').first();
    await expect(verifiedSession).toBeVisible();

    // 4. Kliknij na pierwszą sesję
    await sessionCards.first().click();

    // 5. Zweryfikuj stronę szczegółów
    await expect(page).toHaveURL(/\/history\/\d+/);

    // 6. Zweryfikuj nagłówek sesji
    await expect(page.locator('text=2024-06-15')).toBeVisible();
    await expect(page.locator('text=25,00 PLN')).toBeVisible();

    // 7. Zweryfikuj sekcje strategii
    await expect(page.locator('text=CORE')).toBeVisible();
    await expect(page.locator('text=SHADOW')).toBeVisible();
    await expect(page.locator('text=ASTRO')).toBeVisible();

    // 8. Zweryfikuj badge'e wyników
    await expect(page.locator('text=TRAFIENIE 3')).toBeVisible();
    await expect(page.locator('text=TRAFIENIE 4')).toBeVisible();
    await expect(page.locator('text=PUDŁO')).toBeVisible();

    // 9. Zweryfikuj podświetlone liczby
    const highlightedNumbers = page.locator('.number-ball.hit');
    expect(await highlightedNumbers.count()).toBeGreaterThan(0);
  });
});
```

### Krok 14: Dodaj data-testid w historii
W komponencie listy sesji:
```jsx
{sessions.map(session => (
  <div
    key={session.id}
    data-testid="session-card"
    onClick={() => navigate(`/history/${session.id}`)}
  >
    <p>{session.target_draw_date}</p>
    <p>{session.budget} PLN</p>
    <span>{session.status}</span>
  </div>
))}
```

W komponencie szczegółów kuponu:
```jsx
<div className={`number-ball ${isHit ? 'hit' : ''}`}>
  {number}
</div>

<span className="result-badge">
  {result === 'hit_3' ? 'TRAFIENIE 3' :
   result === 'hit_4' ? 'TRAFIENIE 4' :
   'PUDŁO'}
</span>
```

### Krok 15: Uruchom wszystkie testy
```bash
# Wszystkie testy sekwencyjnie
npx playwright test

# Wyświetl raport HTML
npx playwright show-report
```

**✅ Podsumowanie Fazy 5:**
- Test 3 zaimplementowany (View History)
- Wszystkie 3 testy E2E działają
- Raport HTML pokazuje wyniki

---

## Faza 6: Integracja z projektem

### Krok 16: Aktualizuj Makefile
Dodaj na końcu `Makefile`:
```makefile
# E2E Tests
test-e2e:
	@echo "Running E2E Tests (Playwright)..."
	npx playwright test

test-e2e-headed:
	@echo "Running E2E Tests (headed mode)..."
	npx playwright test --headed

test-e2e-debug:
	@echo "Running E2E Tests (debug mode)..."
	npx playwright test --debug

test-e2e-report:
	@echo "Opening Playwright HTML report..."
	npx playwright show-report
```

Teraz możesz używać:
```bash
make test-e2e
make test-e2e-headed
```

### Krok 17: Dodaj do CI/CD (GitHub Actions)
Utwórz `.github/workflows/e2e-tests.yml`:
```yaml
name: E2E Tests

on:
  push:
    branches: [main, develop]
  pull_request:
    branches: [main, develop]

jobs:
  e2e:
    runs-on: ubuntu-latest

    steps:
    - uses: actions/checkout@v3

    - name: Setup Node.js
      uses: actions/setup-node@v3
      with:
        node-version: '18'

    - name: Install dependencies
      run: npm ci

    - name: Install Playwright browsers
      run: npx playwright install --with-deps chromium

    - name: Start services
      run: docker compose up -d

    - name: Run E2E tests
      run: npx playwright test

    - name: Upload test results
      if: always()
      uses: actions/upload-artifact@v3
      with:
        name: playwright-report
        path: playwright-report/
        retention-days: 30
```

### Krok 18: Dokumentacja w README
Dodaj sekcję do `README.md`:
```markdown
## E2E Tests (Playwright)

### Lokalne uruchomienie
```bash
# Uruchom wszystkie testy
make test-e2e

# Tryb headed (widzisz przeglądarkę)
make test-e2e-headed

# Tryb debug (step-by-step)
make test-e2e-debug

# Zobacz raport HTML
make test-e2e-report
```

### Testy obejmują
- **Login & Onboarding**: Google OAuth + uzupełnienie profilu
- **Create Prediction**: Generowanie kuponów z 3 strategiami
- **View History**: Przeglądanie sesji i weryfikacja wyników

### Troubleshooting
- Jeśli test failuje, sprawdź `test-results/` dla screenshotów
- Użyj `--debug` do interaktywnego debugowania
- Sprawdź czy dev server działa (`docker compose ps`)
```

**✅ Podsumowanie Fazy 6:**
- Komendy Makefile dodane (`make test-e2e`)
- CI/CD workflow utworzony (GitHub Actions)
- Dokumentacja w README zaktualizowana

---

## 🎯 Checklist końcowy

### Setup
- [ ] Playwright zainstalowany (`npm install -D @playwright/test`)
- [ ] Chromium browser pobrany (`npx playwright install chromium`)
- [ ] Struktura katalogów `e2e/` utworzona
- [ ] Plik `playwright.config.ts` skonfigurowany

### Helpery
- [ ] Mock OAuth w `e2e/utils/mock-oauth.ts`
- [ ] Helper autoryzacji w `e2e/fixtures/auth.setup.ts`
- [ ] API endpoints `/api/test/*` w `routes/test.php`
- [ ] Test routes załadowane w `bootstrap/app.php`

### Testy
- [ ] Test 1: Login & Onboarding (`01-login-onboarding.spec.ts`)
- [ ] Test 2: Create Prediction (`02-create-prediction.spec.ts`)
- [ ] Test 3: View History (`03-view-history.spec.ts`)
- [ ] Wszystkie testy przechodzą lokalnie (`npx playwright test`)

### Komponenty UI
- [ ] Przyciski mają `data-testid` (login, generate, etc.)
- [ ] Inputy mają `name` lub `data-testid`
- [ ] Karty sesji mają `data-testid="session-card"`
- [ ] Kulki z liczbami mają klasę `.number-ball`

### Integracja
- [ ] Komendy dodane do `Makefile`
- [ ] GitHub Actions workflow utworzony
- [ ] Dokumentacja w README
- [ ] Pierwszy run w CI/CD przeszedł pomyślnie

---

## 📊 Oczekiwane wyniki

Po implementacji:
```bash
$ make test-e2e

Running 3 tests using 1 worker

  ✓ 01-login-onboarding.spec.ts:5:3 › user can login via Google and complete onboarding (8.2s)
  ✓ 02-create-prediction.spec.ts:5:3 › user can generate prediction with coupons (14.5s)
  ✓ 03-view-history.spec.ts:5:3 › user can view prediction history and coupon details (6.1s)

  3 passed (29.1s)
```

**Coverage:**
- 🔐 Login flow + OAuth
- 📝 Onboarding form
- 🎲 Prediction generation (3 strategies)
- 📊 History view + coupon details
- ✅ Result verification badges

---

## 🚀 Kolejne kroki (po E2E)

1. **Feature Tests (Laravel)**: 30-40 testów API endpoints
2. **Performance**: Lighthouse CI dla metryk wydajności
3. **Accessibility**: Axe-core dla WCAG compliance
4. **More E2E**: Edge cases, error handling, mobile viewport

---

## 📝 Wskazówki

### Debugging testów
```bash
# Step-by-step z UI Playwright
npx playwright test --debug

# Tylko jeden test
npx playwright test 01-login-onboarding

# Z logami przeglądarki
DEBUG=pw:api npx playwright test
```

### Aktualizacja selektorów
Jeśli UI się zmienia, użyj Playwright Codegen do generowania nowych selektorów:
```bash
npx playwright codegen http://localhost
```

### Performance
- Testy E2E są wolniejsze (10-15s każdy)
- Mockuj zewnętrzne API (VertexAI, Google)
- Używaj `loginAsUser()` zamiast pełnego login flow
- W CI: uruchamiaj równolegle z `fullyParallel: true`

### Maintenance
- Regularnie aktualizuj Playwright: `npm update @playwright/test`
- Sprawdzaj deprecation warnings
- Dodaj nowe `data-testid` przy nowych features
- Keep tests DRY - wyciągaj wspólne funkcje do fixtures

---

**Powodzenia! 🎉**
