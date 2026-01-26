<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Kontroler statystyk użytkownika.
 *
 * Renderuje widok z zagregowanymi metrykami skuteczności strategii.
 * Dane są cache'owane na 5 minut dla wydajności.
 */
class StatsController extends Controller
{
    /**
     * Wyświetla stronę statystyk użytkownika.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        try {
            // Cache statystyk na 5 minut
            $stats = Cache::remember(
                "user_stats_{$user->id}",
                now()->addMinutes(5),
                fn () => $this->calculateUserStats($user)
            );

            return view('stats', [
                'title' => 'Statystyki',
                'stats' => $stats,
                'error' => null,
            ]);
        } catch (\Exception $e) {
            Log::error('Stats calculation failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return view('stats', [
                'title' => 'Statystyki',
                'stats' => $this->getEmptyStats(),
                'error' => 'Nie udało się załadować statystyk. Spróbuj ponownie później.',
            ]);
        }
    }

    /**
     * Oblicza zagregowane statystyki dla użytkownika.
     *
     * @return array{
     *     total_sessions: int,
     *     total_coupons: int,
     *     total_hits: int,
     *     by_strategy: array<string, array{
     *         coupon_count: int,
     *         hits: array{hit_3: int, hit_4: int, hit_5: int},
     *         hit_rate: float
     *     }>,
     *     period: array{from: string|null, to: string|null}
     * }
     */
    private function calculateUserStats(User $user): array
    {
        // Pobranie sesji użytkownika z eager loading
        $sessions = $user->predictionSessions()
            ->with('coupons')
            ->get();

        $totalSessions = $sessions->count();
        $totalCoupons = $sessions->sum(fn ($s) => $s->coupons->count());

        // Agregacja per strategia
        $byStrategy = [];
        $totalHits = 0;

        foreach (['core', 'shadow', 'astro'] as $strategy) {
            $coupons = $sessions->flatMap->coupons
                ->where('strategy', $strategy);

            $couponCount = $coupons->count();
            $hits = [
                'hit_3' => $coupons->where('status', 'hit_3')->count(),
                'hit_4' => $coupons->where('status', 'hit_4')->count(),
                'hit_5' => $coupons->where('status', 'hit_5')->count(),
            ];
            $strategyTotalHits = array_sum($hits);
            $totalHits += $strategyTotalHits;
            $hitRate = $couponCount > 0 ? $strategyTotalHits / $couponCount : 0.0;

            $byStrategy[$strategy] = [
                'coupon_count' => $couponCount,
                'hits' => $hits,
                'hit_rate' => $hitRate,
            ];
        }

        // Okres danych
        $firstSession = $sessions->sortBy('created_at')->first();
        $lastSession = $sessions->sortByDesc('created_at')->first();

        return [
            'total_sessions' => $totalSessions,
            'total_coupons' => $totalCoupons,
            'total_hits' => $totalHits,
            'by_strategy' => $byStrategy,
            'period' => [
                'from' => $firstSession?->created_at?->toDateString(),
                'to' => $lastSession?->created_at?->toDateString(),
            ],
        ];
    }

    /**
     * Zwraca pusty obiekt statystyk (dla obsługi błędów).
     *
     * @return array<string, mixed>
     */
    private function getEmptyStats(): array
    {
        $emptyStrategy = [
            'coupon_count' => 0,
            'hits' => ['hit_3' => 0, 'hit_4' => 0, 'hit_5' => 0],
            'hit_rate' => 0.0,
        ];

        return [
            'total_sessions' => 0,
            'total_coupons' => 0,
            'total_hits' => 0,
            'by_strategy' => [
                'core' => $emptyStrategy,
                'shadow' => $emptyStrategy,
                'astro' => $emptyStrategy,
            ],
            'period' => [
                'from' => null,
                'to' => null,
            ],
        ];
    }
}
