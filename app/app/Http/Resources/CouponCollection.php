<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * API Resource Collection dla listy kuponów.
 */
class CouponCollection extends ResourceCollection
{
    /**
     * @var string
     */
    public $collects = CouponResource::class;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $byStrategy = $this->collection->groupBy('strategy');

        return [
            'data' => $this->collection,
            'meta' => [
                'total' => $this->collection->count(),
                'by_strategy' => [
                    'core' => $byStrategy->get('core')?->count() ?? 0,
                    'shadow' => $byStrategy->get('shadow')?->count() ?? 0,
                    'astro' => $byStrategy->get('astro')?->count() ?? 0,
                ],
            ],
        ];
    }
}
