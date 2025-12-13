<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * API Resource dla pojedynczego kuponu.
 *
 * @mixin Coupon
 */
class CouponResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'strategy' => $this->strategy,
            'numbers' => $this->numbers,
            'ml_confidence' => $this->ml_confidence !== null
                ? round((float) $this->ml_confidence, 4)
                : null,
            'status' => $this->status,
            'target_draw' => [
                'date' => $this->target_draw_date->toDateString(),
                'time_slot' => $this->target_time_slot,
            ],
            'verified_at' => $this->verified_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
