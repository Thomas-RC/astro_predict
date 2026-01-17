<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Kontroler widoku profilu użytkownika.
 *
 * Odpowiada za renderowanie strony profilu z danymi użytkownika,
 * które następnie są edytowane przez Alpine.js + API.
 */
class ProfileController extends Controller
{
    /**
     * Wyświetla stronę profilu użytkownika.
     *
     * GET /profile
     */
    public function show(Request $request): View
    {
        $user = $request->user();

        // Przygotuj dane użytkownika dla widoku Blade
        // Dane te zostaną wstrzyknięte do Alpine.js przez @json()
        $userData = [
            'id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'birth_date' => $user->birth_date?->toDateString(),
            'zodiac_sign' => $user->zodiac_sign,
            'life_path_number' => $user->life_path_number,
            'created_at' => $user->created_at?->toIso8601String(),
        ];

        // Przygotuj dane konfiguracji Vertex AI
        $vertexAiConfig = $user->vertexAiConfig;

        return view('profile', [
            'user' => $userData,
            'title' => 'Profil użytkownika',
            'vertexAi' => $vertexAiConfig ? [
                'enabled' => $vertexAiConfig->enabled,
                'project_id' => $vertexAiConfig->project_id,
                'last_test_success' => $vertexAiConfig->last_test_success,
            ] : null,
        ]);
    }
}
