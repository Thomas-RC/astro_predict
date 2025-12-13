<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Draw;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * API Resource Collection dla listy losowań.
 */
class DrawCollection extends ResourceCollection
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'data' => $this->collection->map(fn (Draw $draw) => [
                'id' => $draw->id,
                'draw_date' => $draw->draw_date->toDateString(),
                'time_slot' => $draw->time_slot,
                'numbers' => $draw->numbers,
                'created_at' => $draw->created_at?->toIso8601String(),
            ]),
            'meta' => [
                'current_page' => $this->currentPage(),
                'last_page' => $this->lastPage(),
                'per_page' => $this->perPage(),
                'total' => $this->total(),
            ],
        ];
    }
}
