<?php

/**
 * Test Routes - dostępne TYLKO w środowisku testowym (APP_ENV=testing)
 * Używane przez testy E2E Playwright do tworzenia użytkowników i seedowania danych
 *
 * WAŻNE: Wszystkie trasy używają middleware 'web' aby mieć dostęp do sesji
 */

use App\Models\Coupon;
use App\Models\PredictionSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Zabezpieczenie: tylko w środowisku testowym
if (! app()->environment('testing', 'local')) {
    return;
}

// Trasy web - wymagają sesji i CSRF protection
Route::middleware('web')->group(function () {

    /**
     * GET /test/auth/google/redirect
     * Symuluje przekierowanie do Google OAuth (dla testów E2E)
     * Zastępuje prawdziwy /auth/google/redirect
     */
    Route::get('/test/auth/google/redirect', function () {
        // Symuluj przekierowanie do Google - od razu wracamy do callback
        return redirect('/test/auth/google/callback');
    })->name('test.google.redirect');

    /**
     * GET /test/auth/google/callback
     * Symuluje callback z Google OAuth z prawdziwymi danymi użytkownika
     */
    Route::get('/test/auth/google/callback', function (Request $request) {
        // Symuluj użytkownika z Google (prawdziwe dane)
        $googleUser = [
            'id' => 'google_'.uniqid(),
            'email' => 'test.playwright@gmail.com',
            'name' => 'Playwright Test User',
            'avatar' => 'https://via.placeholder.com/150',
        ];

        // Znajdź lub utwórz użytkownika w bazie (jak prawdziwy OAuth)
        // Dla testów E2E: używamy updateOrCreate aby zawsze ustawić birth_date
        $user = User::updateOrCreate(
            ['email' => $googleUser['email']],
            [
                'name' => $googleUser['name'],
                'google_id' => $googleUser['id'],
                'avatar' => $googleUser['avatar'],
                'birth_date' => '1990-05-15', // Dla testów - bezpośredni dostęp do dashboard
            ]
        );

        // Zaloguj użytkownika
        auth()->login($user);

        // Regeneruj ID sesji dla bezpieczeństwa
        $request->session()->regenerate();

        // Określ docelową stronę
        $redirectUrl = $user->birth_date ? '/dashboard' : '/onboarding';

        // Zwróć HTML z JavaScript redirect (bardziej niezawodne dla Playwright)
        return response()->make("
        <!DOCTYPE html>
        <html>
        <head>
            <title>Redirecting...</title>
            <script>
                window.location.href = '{$redirectUrl}';
            </script>
        </head>
        <body>
            <p>Redirecting to <a href='{$redirectUrl}'>{$redirectUrl}</a>...</p>
        </body>
        </html>
    ");
    })->name('test.google.callback');

    /**
     * GET /test/login
     * Tworzy i loguje użytkownika testowego przez przeglądarkę (z birth_date)
     * Używane przez loginAsUser() helper w testach E2E (testy 02 i 03)
     */
    Route::get('/test/login', function (Request $request) {
        // Znajdź lub utwórz użytkownika testowego z birth_date
        $user = User::firstOrCreate(
            ['email' => 'test@playwright.com'],
            [
                'name' => 'E2E Test User',
                'birth_date' => '1990-05-15',
                'google_id' => 'google_test_'.uniqid(),
            ]
        );

        // Zaloguj użytkownika
        auth()->login($user);

        // Regeneruj ID sesji dla bezpieczeństwa
        $request->session()->regenerate();

        return redirect('/dashboard');
    });

}); // Koniec Route::middleware('web')->group() dla web routes

// API routes - dla requestów z page.request w Playwright
// Te endpointy wymagają sesji (web middleware) ale nie zawsze auth
Route::middleware('web')->group(function () {

    /**
     * POST /api/test/create-user
     * Tworzy użytkownika testowego i zwraca token sesji
     */
    Route::post('/api/test/create-user', function (Request $request) {
        $user = User::factory()->create([
            'email' => $request->email ?? 'test@playwright.com',
            'name' => $request->name ?? 'E2E Test User',
            'birth_date' => $request->birth_date ?? '1990-05-15',
        ]);

        // Zaloguj użytkownika - tworzy sesję
        auth()->login($user);

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'birth_date' => $user->birth_date,
            ],
        ]);
    });

    /**
     * POST /api/test/seed-sessions
     * Tworzy sesje predykcji z kuponami dla zalogowanego użytkownika
     * Wymaga uwierzytelnienia
     */
    Route::post('/api/test/seed-sessions', function (Request $request) {
        // Wymagane uwierzytelnienie
        if (! auth()->check()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $user = auth()->user();
        $count = $request->get('count', 3);
        $verifiedCount = $request->get('verified', 1);

        // Utwórz sesje predykcji
        $sessions = PredictionSession::factory()
            ->count($count)
            ->for($user)
            ->create();

        // Dla każdej sesji utwórz kupony (9 kuponów: 3 x CORE, 3 x SHADOW, 3 x ASTRO)
        foreach ($sessions as $session) {
            // CORE strategy
            Coupon::factory()->count(3)->create([
                'prediction_session_id' => $session->id,
                'strategy' => 'core',
            ]);

            // SHADOW strategy
            Coupon::factory()->count(3)->create([
                'prediction_session_id' => $session->id,
                'strategy' => 'shadow',
            ]);

            // ASTRO strategy
            Coupon::factory()->count(3)->create([
                'prediction_session_id' => $session->id,
                'strategy' => 'astro',
            ]);
        }

        // Zweryfikuj pierwsze N sesji
        $sessionsToVerify = $sessions->take($verifiedCount);

        foreach ($sessionsToVerify as $session) {
            // Dla każdego kuponu w sesji ustaw losowy wynik
            $session->coupons()->each(function ($coupon) {
                $coupon->update([
                    'result_type' => fake()->randomElement(['hit_3', 'hit_4', 'lost']),
                    'verified_at' => now(),
                ]);
            });
        }

        return response()->json([
            'success' => true,
            'sessions_created' => $count,
            'sessions_verified' => $verifiedCount,
            'session_ids' => $sessions->pluck('id')->toArray(),
        ]);
    });

    /**
     * POST /api/test/reset-database
     * Czyści bazę danych testową (opcjonalnie)
     */
    Route::post('/api/test/reset-database', function () {
        // Usuń wszystkie dane testowe
        User::where('email', 'like', '%@playwright.com')->delete();

        return response()->json(['success' => true, 'message' => 'Database reset']);
    });

}); // Koniec Route::middleware('web')->group()
