<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Coupon;
use App\Models\PredictionSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * API Resource Collection dla listy sesji predykcji.
 */
class PredictionSessionCollection extends ResourceCollection
{
    /**
     * Specify the resource that this collection collects.
     *
     * @var string
     */
    public $collects = null; // Disable auto-wrapping with PredictionSessionResource

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'data' => $this->collection->map(function ($item) {
                // Handle both raw models and resources
                $session = $item instanceof PredictionSession ? $item : $item->resource;

                return [
                    'id' => $session->id,
                    'created_at' => $session->created_at?->toIso8601String(),
                    'target_draw' => [
                        'date' => $session->target_draw_date->toDateString(),
                        'time_slot' => $session->target_time_slot,
                    ],
                    'budget' => (float) $session->budget,
                    'coupon_count' => $session->coupons_count ?? $session->coupons->count(),
                    'hit_summary' => $this->getHitSummary($session),
                    'status' => $this->getStatus($session),
                ];
            }),
            'meta' => [
                'current_page' => $this->currentPage(),
                'last_page' => $this->lastPage(),
                'per_page' => $this->perPage(),
                'total' => $this->total(),
            ],
        ];
    }

    /**
     * Oblicza podsumowanie trafień dla sesji.
     *
     * @return array<string, int>
     */
    private function getHitSummary(PredictionSession $session): array
    {
        $coupons = $session->coupons;

        return [
            'total_hits' => $coupons->filter(fn (Coupon $c) => $c->isHit())->count(),
            'hit_3' => $coupons->where('status', Coupon::STATUS_HIT_3)->count(),
            'hit_4' => $coupons->where('status', Coupon::STATUS_HIT_4)->count(),
            'hit_5' => $coupons->where('status', Coupon::STATUS_HIT_5)->count(),
        ];
    }

    /**
     * Określa status sesji.
     */
    private function getStatus(PredictionSession $session): string
    {
        $coupons = $session->coupons;

        if ($coupons->isEmpty()) {
            return 'pending';
        }

        $verified = $coupons->whereNotNull('verified_at');

        if ($verified->isEmpty()) {
            return 'pending';
        }

        if ($verified->count() < $coupons->count()) {
            return 'partial';
        }

        return 'verified';
    }
}
