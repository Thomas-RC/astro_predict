<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

/**
 * Kontroler obsługujący Google OAuth 2.0 flow.
 */
class GoogleAuthController extends Controller
{
    /**
     * Przekierowanie użytkownika do strony autoryzacji Google.
     */
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Obsługa callbacku z Google po autoryzacji.
     */
    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            // Znajdź lub utwórz użytkownika
            $user = User::firstOrCreate(
                ['email' => $googleUser->getEmail()],
                [
                    'name' => $googleUser->getName(),
                    'google_id' => $googleUser->getId(),
                ]
            );

            // Zaktualizuj Google ID jeśli nie był wcześniej ustawiony
            if (empty($user->google_id)) {
                $user->update(['google_id' => $googleUser->getId()]);
            }

            // Zaloguj użytkownika
            Auth::login($user, remember: true);

            // Przekieruj do onboardingu jeśli brakuje daty urodzenia
            if ($user->birth_date === null) {
                return redirect()->route('onboarding');
            }

            // Przekieruj do dashboard
            return redirect()->intended('/dashboard');
        } catch (\Exception $e) {
            // W przypadku błędu OAuth, przekieruj z powrotem do landing page
            return redirect()
                ->route('home')
                ->with('error', 'Wystąpił błąd podczas logowania przez Google. Spróbuj ponownie.');
        }
    }
}
