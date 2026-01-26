import { test, expect } from '@playwright/test';

/**
 * Test 2: Create Prediction Flow
 * Testuje generowanie sesji predykcji i wyświetlenie kuponów
 *
 * Ten test używa storageState (automatycznie zalogowany użytkownik)
 * Uruchamia się w projekcie 'chromium:authenticated'
 */
test.describe('Create Prediction Flow', () => {

  test('user can generate prediction with coupons', async ({ page }) => {
    // 1. Zaloguj użytkownika przez /test/login
    await page.goto('/test/login');
    await page.waitForURL('/dashboard', { timeout: 10000 });

    // Poczekaj aż dashboard się załaduje
    await page.waitForTimeout(1000);

    // 2. Pobierz CSRF token
    const csrfToken = await page.locator('meta[name="csrf-token"]').getAttribute('content');

    // 3. Seed bazy danych - utwórz 1 sesję z kuponami
    // Użyj fetch wewnątrz kontekstu przeglądarki (ma dostęp do cookies)
    const seedResult = await page.evaluate(async (token) => {
      const response = await fetch('/api/test/seed-sessions', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': token || ''
        },
        credentials: 'same-origin',
        body: JSON.stringify({
          count: 1,
          verified: 0
        })
      });

      return {
        ok: response.ok,
        status: response.status,
        data: await response.json()
      };
    }, csrfToken);

    console.log('Seed result:', seedResult);

    if (!seedResult.ok) {
      throw new Error(`Seed failed with status ${seedResult.status}: ${JSON.stringify(seedResult.data)}`);
    }

    const sessionId = seedResult.data.session_ids[0];

    console.log(`Created session ${sessionId} with coupons`);

    // 4. Przejdź do szczegółów sesji
    await page.goto(`/history/${sessionId}`);

    // Poczekaj aż strona się załaduje
    await page.waitForTimeout(2000);

    // 5. Sprawdź nagłówek strony
    await expect(page.locator('h1').or(page.locator('h2'))).toBeVisible({ timeout: 5000 });

    // 6. Zweryfikuj że przynajmniej jedna strategia jest widoczna
    // Strona używa tabów, więc nie wszystkie strategie są od razu widoczne
    const coreVisible = await page.locator('[data-strategy="core"]').first().isVisible();
    const shadowVisible = await page.locator('[data-strategy="shadow"]').first().isVisible();
    const astroVisible = await page.locator('[data-strategy="astro"]').first().isVisible();

    console.log(`Strategies visible: CORE=${coreVisible}, SHADOW=${shadowVisible}, ASTRO=${astroVisible}`);

    // Przynajmniej jedna strategia powinna być widoczna
    expect(coreVisible || shadowVisible || astroVisible).toBeTruthy();

    // 5. Zweryfikuj kulki z liczbami
    // Każdy kupon ma 5 liczb, mamy 9 kuponów (3 x 3 strategie) = minimum 45 liczb
    const numberBalls = page.locator('[data-testid="number-ball"]').or(page.locator('.number-ball'));
    const count = await numberBalls.count();

    console.log(`Found ${count} number balls`);
    expect(count).toBeGreaterThanOrEqual(45);

    // 6. Zweryfikuj status kuponów (powinny być oczekujące)
    // Sprawdź czy widać badge "Oczekujący"
    const statusBadge = page.locator('text=/Oczekuj/i').first();
    await expect(statusBadge).toBeVisible({ timeout: 5000 });
  });
});
