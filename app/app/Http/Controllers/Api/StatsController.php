<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Draw;
use App\Models\PredictionSession;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Kontroler obsługujący statystyki.
 *
 * Endpointy:
 * - GET /api/stats - statystyki użytkownika (wymaga auth)
 * - GET /api/stats/global - globalne statystyki systemu (publiczny)
 */
class StatsController extends Controller
{
    /**
     * Pobiera statystyki użytkownika.
     *
     * GET /api/stats
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $sessionIds = PredictionSession::where('user_id', $user->id)->pluck('id');

        $coupons = Coupon::whereIn('prediction_session_id', $sessionIds)->get();

        $byStrategy = $coupons->groupBy('strategy');

        $stats = [
            'total_sessions' => $sessionIds->count(),
            'total_coupons' => $coupons->count(),
            'by_strategy' => [],
        ];

        foreach (['core', 'shadow', 'astro'] as $strategy) {
            $strategyCoupons = $byStrategy->get($strategy, collect());
            $hits = $strategyCoupons->filter(fn (Coupon $c) => $c->isHit());

            $stats['by_strategy'][$strategy] = [
                'coupon_count' => $strategyCoupons->count(),
                'hits' => [
                    'hit_3' => $strategyCoupons->where('status', Coupon::STATUS_HIT_3)->count(),
                    'hit_4' => $strategyCoupons->where('status', Coupon::STATUS_HIT_4)->count(),
                    'hit_5' => $strategyCoupons->where('status', Coupon::STATUS_HIT_5)->count(),
                ],
                'hit_rate' => $strategyCoupons->count() > 0
                    ? round($hits->count() / $strategyCoupons->count(), 4)
                    : 0,
            ];
        }

        // Okres danych
        $firstSession = PredictionSession::where('user_id', $user->id)
            ->orderBy('created_at')
            ->first();

        $stats['period'] = [
            'from' => $firstSession?->created_at?->toDateString(),
            'to' => now()->toDateString(),
        ];

        return response()->json(['data' => $stats]);
    }

    /**
     * Pobiera globalne statystyki systemu.
     *
     * GET /api/stats/global
     */
    public function global(): JsonResponse
    {
        $totalUsers = User::count();
        $totalSessions = PredictionSession::count();
        $totalCoupons = Coupon::count();

        // Oblicz globalny hit rate
        $verifiedCoupons = Coupon::whereNotNull('verified_at')->count();
        $hits3 = Coupon::where('status', Coupon::STATUS_HIT_3)->count();
        $hits4 = Coupon::where('status', Coupon::STATUS_HIT_4)->count();
        $hits5 = Coupon::where('status', Coupon::STATUS_HIT_5)->count();

        $globalHitRate = [
            'hit_3' => $verifiedCoupons > 0 ? round($hits3 / $verifiedCoupons, 4) : 0,
            'hit_4' => $verifiedCoupons > 0 ? round($hits4 / $verifiedCoupons, 4) : 0,
            'hit_5' => $verifiedCoupons > 0 ? round($hits5 / $verifiedCoupons, 6) : 0,
        ];

        // Znajdź najlepszą strategię
        $bestStrategy = $this->findBestStrategy();

        // Ostatnie losowanie
        $lastDraw = Draw::getLatest();

        return response()->json([
            'data' => [
                'total_users' => $totalUsers,
                'total_sessions' => $totalSessions,
                'total_coupons' => $totalCoupons,
                'global_hit_rate' => $globalHitRate,
                'best_strategy' => $bestStrategy,
                'draws_in_database' => Draw::count(),
                'last_draw' => $lastDraw !== null ? [
                    'date' => $lastDraw->draw_date->toDateString(),
                    'time_slot' => $lastDraw->time_slot,
                ] : null,
            ],
        ]);
    }

    /**
     * Znajduje strategię z najlepszym hit rate.
     */
    private function findBestStrategy(): string
    {
        $result = DB::table('coupons')
            ->select('strategy')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status IN (?, ?, ?) THEN 1 ELSE 0 END) as hits', [
                Coupon::STATUS_HIT_3,
                Coupon::STATUS_HIT_4,
                Coupon::STATUS_HIT_5,
            ])
            ->whereNotNull('verified_at')
            ->groupBy('strategy')
            ->get()
            ->map(fn ($row) => [
                'strategy' => $row->strategy,
                'hit_rate' => $row->total > 0 ? $row->hits / $row->total : 0,
            ])
            ->sortByDesc('hit_rate')
            ->first();

        return $result['strategy'] ?? 'core';
    }
}
