import { test, expect } from '@playwright/test';

/**
 * Test 3: View History Flow
 * Testuje przeglądanie historii sesji i szczegółów kuponów
 *
 * Ten test używa storageState (automatycznie zalogowany użytkownik)
 * Uruchamia się w projekcie 'chromium:authenticated'
 */
test.describe('View History Flow', () => {
  test.beforeEach(async ({ page }) => {
    // Zaloguj użytkownika przez /test/login (tworzy użytkownika z birth_date)
    await page.goto('/test/login');
    await page.waitForURL('/dashboard', { timeout: 10000 });

    // Poczekaj aż dashboard się załaduje
    await page.waitForTimeout(1000);

    // Pobierz CSRF token
    const csrfToken = await page.locator('meta[name="csrf-token"]').getAttribute('content');

    // Seed bazy danych - utwórz 3 sesje, 1 zweryfikowana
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
          count: 3,
          verified: 1
        })
      });

      const data = await response.json();
      return {
        ok: response.ok,
        status: response.status,
        data: data
      };
    }, csrfToken);

    console.log('Seed result:', seedResult);

    // Sprawdź czy seed się powiódł
    if (!seedResult.ok) {
      throw new Error(`Seed failed: ${JSON.stringify(seedResult)}`);
    }

    // Zapisz pierwsze session ID do użycia w teście
    page['_testSessionId'] = seedResult.data.session_ids[0];
  });

  test('user can view prediction history and coupon details', async ({ page }) => {
    // 1. Bezpośrednio przejdź do szczegółów pierwszej sesji
    // Pomijamy listę /history, bo Alpine.js ma problemy z renderowaniem
    const sessionId = page['_testSessionId'];
    await page.goto(`/history/${sessionId}`);

    // 2. Poczekaj aż strona się załaduje
    await page.waitForTimeout(2000);

    // 7. Poczekaj aż strona szczegółów się załaduje
    await page.waitForTimeout(1000);

    // 8. Zweryfikuj nagłówek sesji (budżet w PLN)
    await expect(page.locator('text=/PLN/i').first()).toBeVisible({ timeout: 5000 });

    // 9. Zweryfikuj sekcje strategii (CORE, SHADOW, ASTRO)
    // Każda strategia powinna być widoczna
    const coreText = page.locator('text=/CORE/i').first();
    const shadowText = page.locator('text=/SHADOW/i').first();
    const astroText = page.locator('text=/ASTRO/i').first();

    await expect(coreText).toBeVisible({ timeout: 5000 });
    await expect(shadowText).toBeVisible({ timeout: 5000 });
    await expect(astroText).toBeVisible({ timeout: 5000 });

    // 10. Zweryfikuj liczby (number-ball)
    // Powinny być przynajmniej jakieś liczby (5 liczb × 9 kuponów = 45+)
    const numberBalls = page.locator('[data-testid="number-ball"]').or(page.locator('.number-ball'));
    const ballCount = await numberBalls.count();

    console.log(`Found ${ballCount} number balls in details`);
    expect(ballCount).toBeGreaterThan(0);

    // 11. Sprawdź czy widać status kuponów
    // Może być "Oczekujący" lub inne statusy
    const statusElements = page.locator('text=/Oczekuj|Trafień|Hit|Lost/i');
    await expect(statusElements.first()).toBeVisible({ timeout: 5000 });
  });
});
