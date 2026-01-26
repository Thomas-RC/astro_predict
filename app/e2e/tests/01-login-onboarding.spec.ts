import { test, expect } from '@playwright/test';

/**
 * Test 1: Google OAuth Login Flow
 * Testuje logowanie przez Google OAuth i dostęp do dashboardu
 *
 * Ten test NIE używa storageState (działa jako niezalogowany użytkownik)
 * Uruchamia się w projekcie 'chromium:unauthenticated'
 */
test.describe('Google OAuth Login Flow', () => {
  test('user can login via Google OAuth', async ({ page }) => {
    // 1. Odwiedź stronę główną
    await page.goto('/');
    await expect(page).toHaveTitle(/Asystent Gier Liczbowych/);

    // 2. Bezpośrednie przejście do testowej trasy OAuth
    // To symuluje kliknięcie przycisku "Zaloguj przez Google"
    await page.goto('/test/auth/google/redirect');

    // 3. Poczekaj na przekierowanie na dashboard
    // Testowy użytkownik ma już ustawiony birth_date, więc idzie od razu na dashboard
    await page.waitForURL('/dashboard', { timeout: 10000 });

    // 4. Asercje na dashboardzie
    // Sprawdź czy widać nagłówek generatora
    await expect(page.locator('h1')).toBeVisible({ timeout: 5000 });

    // Sprawdź czy formularz generowania jest widoczny
    await expect(page.locator('input[name="budget"]')).toBeVisible({ timeout: 5000 });
  });
});
