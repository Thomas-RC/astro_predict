# Plan testów E2E UI - Playwright

**Cel:** 3 krytyczne flow użytkownika w przeglądarce
**Narzędzie:** Playwright (TypeScript)
**Przeglądarka:** Chromium (headless)
**Czas wykonania:** ~30-45s dla 3 testów

---

## 🎯 3 Krytyczne Flow Użytkownika

### Test 1: **Login & Onboarding Flow** 🔐
**Co testujemy:** Pełny proces od logowania do dostępu do dashboardu

**User Story:**
> Jako nowy użytkownik, loguję się przez Google OAuth, uzupełniam datę urodzenia w onboardingu, i widzę dashboard z generatorem predykcji.

**Kroki:**
1. Otwórz stronę główną `/`
2. Kliknij przycisk "Zaloguj przez Google"
3. **Mock Google OAuth** (bypass prawdziwego logowania)
4. Zostań przekierowany na `/onboarding`
5. Wypełnij formularz:
   - Data urodzenia: 1990-05-15
6. Kliknij "Dalej" / "Zapisz"
7. Zostań przekierowany na `/dashboard`
8. **Asercje:**
   - URL = `/dashboard`
   - Widzisz tekst "Generator predykcji" lub podobny
   - Widzisz formularz generowania (budżet, data losowania)
   - Widzisz swój zodiak: "Byk" (dla 1990-05-15)

**Dlaczego krytyczny:**
- Pierwszy kontakt użytkownika z aplikacją
- Bez tego nie ma dostępu do głównych funkcji

---

### Test 2: **Create Prediction Flow** 🎲
**Co testujemy:** Generowanie sesji predykcji i wyświetlenie kuponów

**User Story:**
> Jako zalogowany użytkownik, generuję predykcję z budżetem 25 PLN, widzę wygenerowane kupony dla strategii CORE, SHADOW i ASTRO.

**Kroki:**
1. **Przygotowanie:** Zaloguj użytkownika (helper function)
2. Otwórz dashboard `/dashboard`
3. Wypełnij formularz generatora:
   - Budżet: 25.00 PLN
   - Data losowania: 2024-06-15
   - Slot: wieczorny (evening)
   - Sen (opcjonalnie): "Śniły mi się liczby"
4. Kliknij "Generuj kupony" / "Utwórz predykcję"
5. **Poczekaj na:**
   - Komunikat sukcesu (toast/modal)
   - Przekierowanie na `/history/{id}` lub wyświetlenie kuponów
6. **Asercje:**
   - Widzisz nagłówek sesji z datą i budżetem
   - Widzisz 3 sekcje strategii: CORE, SHADOW, ASTRO
   - Każda sekcja ma kupony z 5 liczbami (1-80)
   - Liczby są wyświetlone jako "kule" (number-ball component)
   - Status kuponów: "Oczekujący" (pending)

**Dlaczego krytyczny:**
- Główna funkcjonalność aplikacji (raison d'être)
- Integracja ML Service + VertexAI + NumerologyService
- Najczęściej używany flow

---

### Test 3: **View History Flow** 📊
**Co testujemy:** Przeglądanie historii sesji i szczegółów kuponów

**User Story:**
> Jako użytkownik z historią predykcji, otwieram listę sesji, klikam na jedną, i widzę wszystkie kupony z wynikami.

**Kroki:**
1. **Przygotowanie:**
   - Zaloguj użytkownika
   - Utwórz 3 sesje predykcji w bazie (seed/factory)
   - Jedna sesja ma kupony zweryfikowane (hit_3, hit_4, lost)
2. Otwórz `/history`
3. **Asercje na liście:**
   - Widzisz 3 sesje na liście
   - Każda sesja pokazuje: datę, budżet, liczbę kuponów
   - Jedna sesja ma status "Zweryfikowana" (verified)
4. Kliknij na zweryfikowaną sesję
5. Zostań przekierowany na `/history/{id}`
6. **Asercje na szczegółach:**
   - Nagłówek z datą i budżetem
   - 3 sekcje: CORE, SHADOW, ASTRO
   - Kupony pokazują wyniki:
     - Zielony badge "TRAFIENIE 3" (hit_3)
     - Zielony badge "TRAFIENIE 4" (hit_4)
     - Czerwony badge "PUDŁO" (lost)
   - Dla trafień: podświetlone liczby (które trafiły)
   - Data weryfikacji (verified_at)

**Dlaczego krytyczny:**
- Główna wartość dla użytkownika (czy trafił?)
- Pokazuje działanie systemu weryfikacji
- Motywuje do dalszego używania

---

## 📁 Struktura plików

```
e2e/
├── playwright.config.ts          # Konfiguracja Playwright
├── tests/
│   ├── 01-login-onboarding.spec.ts
│   ├── 02-create-prediction.spec.ts
│   └── 03-view-history.spec.ts
├── fixtures/
│   ├── auth.setup.ts             # Helper: logowanie użytkownika
│   └── database.setup.ts         # Helper: seedowanie bazy
├── utils/
│   └── mock-oauth.ts             # Mock Google OAuth
└── package.json
```

---

## 🛠️ Instalacja i Konfiguracja

### 1. Instalacja Playwright

```bash
# W katalogu projektu (root)
npm init -y
npm install -D @playwright/test
npx playwright install chromium
```

### 2. Konfiguracja (`playwright.config.ts`)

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

### 3. Helper: Mock OAuth (`utils/mock-oauth.ts`)

```typescript
import { Page } from '@playwright/test';

export async function mockGoogleOAuth(page: Page) {
  // Intercept Google OAuth redirect
  await page.route('**/auth/google/redirect', async route => {
    // Mock successful OAuth response
    await route.fulfill({
      status: 302,
      headers: {
        'Location': '/auth/google/callback?code=mock_code_12345'
      }
    });
  });

  // Mock OAuth callback
  await page.route('**/auth/google/callback*', async route => {
    // Simulate successful login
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

### 4. Helper: Auth Setup (`fixtures/auth.setup.ts`)

```typescript
import { Page } from '@playwright/test';

export async function loginAsUser(page: Page) {
  // Create test user via API
  const response = await page.request.post('/api/test/create-user', {
    data: {
      email: 'test@playwright.com',
      name: 'E2E Test User',
      birth_date: '1990-05-15'
    }
  });

  const { token } = await response.json();

  // Set auth cookie
  await page.context().addCookies([{
    name: 'laravel_session',
    value: token,
    domain: 'localhost',
    path: '/',
  }]);
}
```

---

## 📝 Implementacja testów

### Test 1: Login & Onboarding (`01-login-onboarding.spec.ts`)

```typescript
import { test, expect } from '@playwright/test';
import { mockGoogleOAuth } from '../utils/mock-oauth';

test.describe('Login & Onboarding Flow', () => {
  test('user can login via Google and complete onboarding', async ({ page }) => {
    // Setup OAuth mock
    await mockGoogleOAuth(page);

    // 1. Visit homepage
    await page.goto('/');
    await expect(page).toHaveTitle(/Asystent Gier Liczbowych/);

    // 2. Click login button
    await page.click('text=Zaloguj przez Google');

    // 3. Should be redirected to onboarding
    await expect(page).toHaveURL('/onboarding');
    await expect(page.locator('h1')).toContainText('Witaj');

    // 4. Fill onboarding form
    await page.fill('input[name="birth_date"]', '1990-05-15');
    await page.click('button:has-text("Dalej")');

    // 5. Should be redirected to dashboard
    await expect(page).toHaveURL('/dashboard');
    await expect(page.locator('text=Generator predykcji')).toBeVisible();
    await expect(page.locator('text=Byk')).toBeVisible(); // Zodiac sign
  });
});
```

### Test 2: Create Prediction (`02-create-prediction.spec.ts`)

```typescript
import { test, expect } from '@playwright/test';
import { loginAsUser } from '../fixtures/auth.setup';

test.describe('Create Prediction Flow', () => {
  test.beforeEach(async ({ page }) => {
    await loginAsUser(page);
  });

  test('user can generate prediction with coupons', async ({ page }) => {
    // 1. Go to dashboard
    await page.goto('/dashboard');

    // 2. Fill prediction form
    await page.fill('input[name="budget"]', '25.00');
    await page.fill('input[name="target_draw_date"]', '2024-06-15');
    await page.selectOption('select[name="target_time_slot"]', 'evening');
    await page.fill('textarea[name="dream_text"]', 'Śniły mi się liczby');

    // 3. Submit form
    await page.click('button:has-text("Generuj kupony")');

    // 4. Wait for success (toast or redirect)
    await expect(page.locator('text=Wygenerowano kupony')).toBeVisible();

    // 5. Should show coupons or redirect to history
    const url = page.url();
    expect(url).toMatch(/\/(dashboard|history\/\d+)/);

    // 6. Verify coupons sections
    await expect(page.locator('text=CORE')).toBeVisible();
    await expect(page.locator('text=SHADOW')).toBeVisible();
    await expect(page.locator('text=ASTRO')).toBeVisible();

    // 7. Verify number balls (each coupon has 5 numbers)
    const numberBalls = page.locator('.number-ball');
    expect(await numberBalls.count()).toBeGreaterThan(0);

    // 8. Verify status
    await expect(page.locator('text=Oczekujący')).toBeVisible();
  });
});
```

### Test 3: View History (`03-view-history.spec.ts`)

```typescript
import { test, expect } from '@playwright/test';
import { loginAsUser } from '../fixtures/auth.setup';

test.describe('View History Flow', () => {
  test.beforeEach(async ({ page }) => {
    await loginAsUser(page);

    // Seed database with test sessions
    await page.request.post('/api/test/seed-sessions', {
      data: {
        count: 3,
        verified: 1 // One session with verified coupons
      }
    });
  });

  test('user can view prediction history and coupon details', async ({ page }) => {
    // 1. Go to history
    await page.goto('/history');

    // 2. Verify session list
    await expect(page.locator('h1')).toContainText('Historia');
    const sessionCards = page.locator('[data-testid="session-card"]');
    expect(await sessionCards.count()).toBe(3);

    // 3. Find verified session
    const verifiedSession = page.locator('text=Zweryfikowana').first();
    await expect(verifiedSession).toBeVisible();

    // 4. Click on verified session
    await sessionCards.first().click();

    // 5. Verify session details page
    await expect(page).toHaveURL(/\/history\/\d+/);

    // 6. Verify session header
    await expect(page.locator('text=2024-06-15')).toBeVisible();
    await expect(page.locator('text=25,00 PLN')).toBeVisible();

    // 7. Verify strategy sections
    await expect(page.locator('text=CORE')).toBeVisible();
    await expect(page.locator('text=SHADOW')).toBeVisible();
    await expect(page.locator('text=ASTRO')).toBeVisible();

    // 8. Verify result badges
    await expect(page.locator('text=TRAFIENIE 3')).toBeVisible();
    await expect(page.locator('text=TRAFIENIE 4')).toBeVisible();
    await expect(page.locator('text=PUDŁO')).toBeVisible();

    // 9. Verify highlighted numbers (winning numbers)
    const highlightedNumbers = page.locator('.number-ball.hit');
    expect(await highlightedNumbers.count()).toBeGreaterThan(0);
  });
});
```

---

## 🚀 Uruchomienie testów

### Komendy

```bash
# Uruchom wszystkie testy E2E
npx playwright test

# Uruchom konkretny test
npx playwright test 01-login-onboarding

# Tryb headful (widzisz przeglądarkę)
npx playwright test --headed

# Tryb debug
npx playwright test --debug

# Pokaż raport HTML
npx playwright show-report
```

### Dodaj do Makefile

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
```

---

## 📊 Struktura finalna

```
┌──────────────────────┐
│   E2E UI (3 tests)   │  ← Playwright: krytyczne flow użytkownika ✅ TEN PLAN
├──────────────────────┤
│ Feature (30-40)      │  ← Laravel HTTP: wszystkie API endpoints (TODO)
├──────────────────────┤
│  Unit (86) ✅        │  ← PHPUnit: logika biznesowa (DONE!)
└──────────────────────┘
```

---

## ✅ Checklist implementacji

- [ ] Zainstaluj Playwright (`npm install -D @playwright/test`)
- [ ] Stwórz strukturę katalogów `e2e/`
- [ ] Skonfiguruj `playwright.config.ts`
- [ ] Stwórz helper do mockowania OAuth
- [ ] Stwórz helper do logowania użytkownika
- [ ] Zaimplementuj Test 1: Login & Onboarding
- [ ] Zaimplementuj Test 2: Create Prediction
- [ ] Zaimplementuj Test 3: View History
- [ ] Dodaj API endpoint `/api/test/create-user` (tylko env=testing)
- [ ] Dodaj API endpoint `/api/test/seed-sessions` (tylko env=testing)
- [ ] Dodaj komendy do Makefile
- [ ] Uruchom testy i napraw błędy
- [ ] Dodaj do CI/CD pipeline (GitHub Actions)

---

## 🎬 Kolejne kroki

1. **Najpierw:** Zaimplementuj te 3 testy E2E
2. **Potem:** Feature Tests (Laravel HTTP) - 30-40 testów API
3. **Na koniec:** Więcej testów E2E dla edge cases

---

## 📝 Notatki

- Testy E2E są wolniejsze (~10-15s każdy) ale testują całą aplikację
- Używaj mocków dla zewnętrznych API (Google OAuth, VertexAI)
- Dla testów lokalnych: `--headed` żeby widzieć co się dzieje
- W CI/CD: zawsze `--headless` + retry na błędy sieciowe
- Screenshots i video automatycznie przy błędach
