import { test as setup, expect } from '@playwright/test';

/**
 * Auth Setup - wykonywany RAZ przed wszystkimi testami
 * Loguje użytkownika i zapisuje stan sesji do pliku
 *
 * Zgodnie z dokumentacją Playwright:
 * https://playwright.dev/docs/auth
 */

const authFile = 'playwright/.auth/user.json';

setup('authenticate', async ({ page }) => {
  // 1. Użyj testowego endpointu do logowania
  // Endpoint /test/login tworzy użytkownika testowego z birth_date
  // i loguje go przez prawdziwy mechanizm Laravel auth
  await page.goto('/test/login');

  // 2. Poczekaj na przekierowanie na dashboard
  // To potwierdza że logowanie się powiodło
  await page.waitForURL('/dashboard', { timeout: 10000 });

  // 3. Zweryfikuj że użytkownik jest zalogowany
  // Sprawdź czy widzimy elementy zalogowanego użytkownika
  await expect(page.locator('h1')).toBeVisible();

  // 4. Zapisz stan autentykacji (cookies, localStorage, sessionStorage)
  // Ten plik będzie używany przez wszystkie testy
  await page.context().storageState({ path: authFile });

  console.log('✓ Authentication setup completed - session saved to:', authFile);
});
