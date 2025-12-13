<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\MLServiceUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StorePredictionRequest;
use App\Http\Requests\Api\UpdatePredictionRequest;
use App\Http\Resources\PredictionSessionCollection;
use App\Http\Resources\PredictionSessionResource;
use App\Models\PredictionSession;
use App\Services\PredictionOrchestrator;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Kontroler obsługujący sesje predykcji.
 *
 * Endpointy:
 * - POST /api/sessions - tworzenie nowej sesji
 * - GET /api/sessions - lista sesji użytkownika
 * - GET /api/sessions/{id} - szczegóły sesji
 * - PUT /api/sessions/{id} - aktualizacja sesji
 * - DELETE /api/sessions/{id} - usunięcie sesji
 */
class PredictionSessionController extends Controller
{
    public function __construct(
        private readonly PredictionOrchestrator $orchestrator,
    ) {}

    /**
     * Pobiera listę sesji predykcji użytkownika.
     *
     * GET /api/sessions
     */
    public function index(Request $request): PredictionSessionCollection
    {
        $perPage = min((int) $request->input('per_page', 10), 50);

        $sessions = PredictionSession::query()
            ->where('user_id', $request->user()->id)
            ->withCount('coupons')
            ->with(['coupons' => fn ($q) => $q->select('id', 'prediction_session_id', 'status')])
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return new PredictionSessionCollection($sessions);
    }

    /**
     * Tworzy nową sesję predykcji z kuponami.
     *
     * POST /api/sessions
     *
     * @throws MLServiceUnavailableException
     */
    public function store(StorePredictionRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $session = $this->orchestrator->generatePrediction(
                user: $request->user(),
                dreamText: $validated['dream_text'] ?? null,
                budget: (float) $validated['budget'],
                targetDate: Carbon::parse($validated['target_draw_date']),
                targetSlot: $validated['target_time_slot']
            );

            // Załaduj relacje dla odpowiedzi
            $session->load('coupons');

            return (new PredictionSessionResource($session))
                ->response()
                ->setStatusCode(201);
        } catch (MLServiceUnavailableException $e) {
            return response()->json([
                'message' => 'Serwis tymczasowo niedostępny. Spróbuj ponownie później.',
                'code' => 'ML_SERVICE_DOWN',
            ], 503);
        }
    }

    /**
     * Pobiera szczegóły sesji predykcji.
     *
     * GET /api/sessions/{session}
     */
    public function show(Request $request, PredictionSession $session): PredictionSessionResource|JsonResponse
    {
        // Sprawdź czy sesja należy do użytkownika
        if ($session->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Sesja nie znaleziona.',
                'code' => 'NOT_FOUND',
            ], 404);
        }

        $session->load('coupons');

        return new PredictionSessionResource($session);
    }

    /**
     * Aktualizuje sesję predykcji.
     *
     * PUT /api/sessions/{session}
     */
    public function update(UpdatePredictionRequest $request, PredictionSession $session): PredictionSessionResource|JsonResponse
    {
        // Autoryzacja jest w FormRequest
        // Sprawdź dodatkowo czy sesja nie została zweryfikowana
        if (! $session->canBeEdited()) {
            return response()->json([
                'message' => 'Sesja została już zweryfikowana i nie może być edytowana.',
                'code' => 'CONFLICT',
            ], 409);
        }

        $session->update($request->validated());
        $session->load('coupons');

        return new PredictionSessionResource($session);
    }

    /**
     * Usuwa sesję predykcji i wszystkie powiązane kupony.
     *
     * DELETE /api/sessions/{session}
     */
    public function destroy(Request $request, PredictionSession $session): Response|JsonResponse
    {
        // Sprawdź czy sesja należy do użytkownika
        if ($session->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Sesja nie znaleziona.',
                'code' => 'NOT_FOUND',
            ], 404);
        }

        // Kupony zostaną usunięte kaskadowo (ON DELETE CASCADE)
        $session->delete();

        return response()->noContent();
    }
}
