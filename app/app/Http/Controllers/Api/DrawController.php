<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DrawCollection;
use App\Http\Resources\DrawResource;
use App\Models\Draw;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Kontroler obsługujący losowania (publiczny, tylko do odczytu).
 *
 * Endpointy:
 * - GET /api/draws - lista losowań (paginowana)
 * - GET /api/draws/latest - najnowsze losowanie
 * - GET /api/draws/{id} - szczegóły losowania
 */
class DrawController extends Controller
{
    /**
     * Pobiera paginowaną listę losowań.
     *
     * GET /api/draws
     */
    public function index(Request $request): DrawCollection
    {
        $perPage = min((int) $request->input('per_page', 20), 100);

        $query = Draw::query()
            ->orderByDesc('draw_date')
            ->orderByDesc('time_slot');

        // Filtrowanie po dacie
        if ($request->filled('from')) {
            $query->where('draw_date', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->where('draw_date', '<=', $request->input('to'));
        }

        // Filtrowanie po slocie czasowym
        if ($request->filled('time_slot')) {
            $query->where('time_slot', $request->input('time_slot'));
        }

        return new DrawCollection($query->paginate($perPage));
    }

    /**
     * Pobiera najnowsze losowanie.
     *
     * GET /api/draws/latest
     */
    public function latest(): DrawResource|JsonResponse
    {
        $draw = Draw::getLatest();

        if ($draw === null) {
            return response()->json([
                'message' => 'Brak losowań w bazie danych.',
                'code' => 'NOT_FOUND',
            ], 404);
        }

        return new DrawResource($draw);
    }

    /**
     * Pobiera szczegóły konkretnego losowania.
     *
     * GET /api/draws/{draw}
     */
    public function show(Draw $draw): DrawResource
    {
        return new DrawResource($draw);
    }
}
