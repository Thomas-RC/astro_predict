<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\PatchProfileRequest;
use App\Http\Requests\Api\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\NumerologyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Kontroler obsługujący profil użytkownika.
 *
 * Endpointy:
 * - GET /api/user - profil aktualnego użytkownika
 * - PUT /api/user - pełna aktualizacja profilu
 * - PATCH /api/user - częściowa aktualizacja profilu
 * - DELETE /api/user - usunięcie konta (RODO)
 */
class UserController extends Controller
{
    public function __construct(
        private readonly NumerologyService $numerologyService
    ) {}

    /**
     * Pobiera profil aktualnego użytkownika.
     *
     * GET /api/user
     */
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /**
     * Pełna aktualizacja profilu użytkownika.
     *
     * PUT /api/user
     */
    public function update(UpdateProfileRequest $request): UserResource
    {
        $user = $request->user();
        $user->update($request->validated());

        return new UserResource($user->fresh());
    }

    /**
     * Częściowa aktualizacja profilu użytkownika.
     *
     * PATCH /api/user
     */
    public function patch(PatchProfileRequest $request): UserResource
    {
        $user = $request->user();
        $validated = $request->validated();

        // If birth_date is being updated, calculate numerology values
        if (isset($validated['birth_date'])) {
            $profile = $this->numerologyService->getProfile($validated['birth_date']);
            $validated['life_path_number'] = $profile['life_path_number'];
            $validated['zodiac_sign'] = $profile['zodiac_sign'];
        }

        $user->update($validated);

        return new UserResource($user->fresh());
    }

    /**
     * Usuwa konto użytkownika (zgodność z RODO).
     *
     * DELETE /api/user
     *
     * Zachowanie:
     * 1. Soft-delete rekordu użytkownika
     * 2. prediction_sessions.user_id ustawione na NULL (FK ON DELETE SET NULL)
     * 3. Kupony zachowane do analizy statystycznej (zanonimizowane)
     * 4. Unieważnienie wszystkich sesji
     */
    public function destroy(Request $request): Response|JsonResponse
    {
        // Walidacja potwierdzenia
        $request->validate([
            'confirmation' => ['required', 'string', 'in:USUŃ,DELETE'],
        ], [
            'confirmation.required' => 'Wymagane potwierdzenie usunięcia konta.',
            'confirmation.in' => 'Aby usunąć konto, wpisz "USUŃ" lub "DELETE".',
        ]);

        $user = $request->user();

        DB::transaction(function () use ($user): void {
            // Anonimizacja sesji predykcji (user_id = NULL przez FK constraint)
            // Soft delete użytkownika
            $user->delete();

            // Unieważnij wszystkie tokeny Sanctum
            $user->tokens()->delete();
        });

        return response()->noContent();
    }
}
