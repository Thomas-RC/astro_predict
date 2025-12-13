<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Draw;
use App\Services\StatsEngine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * API Resource dla szczegółów losowania.
 *
 * @mixin Draw
 */
class DrawResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'draw_date' => $this->draw_date->toDateString(),
            'time_slot' => $this->time_slot,
            'numbers' => $this->numbers,
            'created_at' => $this->created_at?->toIso8601String(),
        ];

        // Dodaj statystyki tylko dla endpointu show (szczegóły)
        if ($request->routeIs('api.draws.show')) {
            $statsEngine = app(StatsEngine::class);
            $data['statistics'] = $statsEngine->analyzeDrawNumbers($this->numbers);
        }

        return $data;
    }
}
