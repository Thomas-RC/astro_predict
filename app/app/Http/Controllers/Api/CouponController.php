<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CouponCollection;
use App\Http\Resources\CouponResource;
use App\Models\Coupon;
use App\Models\PredictionSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Kontroler obsługujący kupony.
 *
 * Endpointy:
 * - GET /api/sessions/{sessionId}/coupons - lista kuponów sesji
 * - GET /api/coupons/{id} - szczegóły kuponu
 */
class CouponController extends Controller
{
    /**
     * Pobiera listę kuponów dla danej sesji.
     *
     * GET /api/sessions/{session}/coupons
     */
    public function index(Request $request, PredictionSession $session): CouponCollection|JsonResponse
    {
        // Sprawdź czy sesja należy do użytkownika
        if ($session->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Sesja nie znaleziona.',
                'code' => 'NOT_FOUND',
            ], 404);
        }

        $query = $session->coupons();

        // Filtrowanie po strategii
        if ($request->filled('strategy')) {
            $query->where('strategy', $request->input('strategy'));
        }

        // Filtrowanie po statusie
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return new CouponCollection($query->get());
    }

    /**
     * Pobiera szczegóły pojedynczego kuponu.
     *
     * GET /api/coupons/{coupon}
     */
    public function show(Request $request, Coupon $coupon): CouponResource|JsonResponse
    {
        // Sprawdź czy kupon należy do użytkownika
        $coupon->load('predictionSession');

        if ($coupon->predictionSession->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Kupon nie znaleziony.',
                'code' => 'NOT_FOUND',
            ], 404);
        }

        return new CouponResource($coupon);
    }
}
