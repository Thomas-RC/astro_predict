import { defineConfig, devices } from '@playwright/test';

/**
 * Playwright Configuration
 * Dokumentacja: https://playwright.dev/docs/test-configuration
 */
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
    // W CI używaj localhost, lokalnie nginx (Docker)
    baseURL: process.env.CI ? 'http://127.0.0.1:8000' : 'http://nginx',
    trace: 'on-first-retry',
    screenshot: 'only-on-failure',
    video: 'retain-on-failure',
  },

  projects: [
    // Setup project - wykonuje się PRZED testami
    // Loguje użytkownika i zapisuje session do playwright/.auth/user.json
    {
      name: 'setup',
      testMatch: '**/e2e/auth.setup.ts',
      testDir: '.',
    },

    // Testy bez autentykacji (np. test logowania)
    {
      name: 'chromium:unauthenticated',
      testMatch: '**/01-login-onboarding.spec.ts',
      use: { ...devices['Desktop Chrome'] },
      dependencies: ['setup'],
    },

    // Testy z autentykacją (używają zapisanej sesji)
    {
      name: 'chromium:authenticated',
      testIgnore: '**/01-login-onboarding.spec.ts',
      use: {
        ...devices['Desktop Chrome'],
        // Używaj zapisanej sesji z auth.setup.ts
        storageState: 'playwright/.auth/user.json',
      },
      dependencies: ['setup'],
    },
  ],
});
