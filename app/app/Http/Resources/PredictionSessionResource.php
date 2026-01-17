<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Coupon;
use App\Models\PredictionSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * API Resource dla szczegółów sesji predykcji.
 *
 * @mixin PredictionSession
 */
class PredictionSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Grupuj kupony wg strategii
        $coupons = $this->whenLoaded('coupons', fn () => $this->coupons->groupBy('strategy'));

        return [
            'id' => $this->id,
            'created_at' => $this->created_at?->toIso8601String(),
            'dream_text' => $this->dream_text,
            'target_draw' => [
                'date' => $this->target_draw_date->toDateString(),
                'time_slot' => $this->target_time_slot,
            ],
            'budget' => [
                'total' => (float) $this->budget,
                'currency' => 'PLN',
            ],
            'baskets' => $this->when($coupons !== null, fn () => [
                'core' => $this->formatBasket($coupons['core'] ?? collect(), 'core'),
                'shadow' => $this->formatBasket($coupons['shadow'] ?? collect(), 'shadow'),
                'astro' => $this->formatBasket($coupons['astro'] ?? collect(), 'astro'),
            ]),
            'ai_available' => $this->resource->ai_available ?? $this->gemini_response !== null,
            'draw_result' => $this->when(
                $this->isVerified(),
                fn () => $this->getDrawResult()
            ),
        ];
    }

    /**
     * Formatuje koszyk strategii.
     *
     * @param \Illuminate\Support\Collection<int, Coupon> $coupons
     * @return array<string, mixed>
     */
    private function formatBasket($coupons, string $strategy): array
    {
        $totalCoupons = $this->coupons->count();
        $strategyCount = $coupons->count();
        $allocationPercent = $totalCoupons > 0
            ? (int) round(($strategyCount / $totalCoupons) * 100)
            : 0;

        return [
            'allocation_percent' => $allocationPercent,
            'coupon_count' => $strategyCount,
            'coupons' => $coupons->map(fn (Coupon $coupon) => [
                'id' => $coupon->id,
                'numbers' => $coupon->numbers,
                'confidence' => $coupon->ml_confidence !== null
                    ? round((float) $coupon->ml_confidence, 4)
                    : null,
                'status' => $coupon->status,
                'verified_at' => $coupon->verified_at?->toIso8601String(),
            ])->values(),
            'explanation' => $this->getExplanation($strategy),
        ];
    }

    /**
     * Pobiera wyjaśnienie dla strategii.
     */
    private function getExplanation(string $strategy): string
    {
        return match ($strategy) {
            'core' => $this->getCoreExplanation(),
            'shadow' => 'Zimne liczby wykazujące potencjał powrotu do średniej.',
            'astro' => 'Liczby dobrane na podstawie numerologii i astrologii.',
            default => '',
        };
    }

    /**
     * Pobiera wyjaśnienie dla strategii CORE.
     */
    private function getCoreExplanation(): string
    {
        // Jeśli jest wyjaśnienie z interpretacji snu
        if (isset($this->gemini_response['explanation'])) {
            $dreamExplanation = $this->gemini_response['explanation'];
            
            // Sprawdź ile kuponów CORE zostało wygenerowanych przez AI
            $coreCoupons = $this->coupons->where('strategy', 'core');
            $totalCore = $coreCoupons->count();
            
            if ($totalCore > 1) {
                return "{$dreamExplanation} Dodatkowo wygenerowano kombinacje AI na podstawie analizy statystycznej top-20 liczb ML oraz kombinacje czysto statystyczne.";
            }
            
            return $dreamExplanation;
        }
        
        // Sprawdź czy są kupony CORE (mogą być z AI bez snu)
        $coreCoupons = $this->coupons->where('strategy', 'core');
        if ($coreCoupons->isNotEmpty()) {
            return 'Kombinacje wygenerowane przez AI na podstawie analizy statystycznej top-20 liczb ML oraz kombinacje czysto statystyczne.';
        }
        
        return 'Na podstawie analizy ML.';
    }

    /**
     * Sprawdza czy sesja została zweryfikowana.
     */
    private function isVerified(): bool
    {
        if (! $this->relationLoaded('coupons')) {
            return false;
        }

        return $this->coupons->whereNotNull('verified_at')->isNotEmpty();
    }

    /**
     * Pobiera wynik losowania (jeśli zweryfikowany).
     *
     * @return array<string, mixed>|null
     */
    private function getDrawResult(): ?array
    {
        // Pobierz losowanie dla tej daty/slotu
        $draw = \App\Models\Draw::findByDateAndSlot(
            $this->target_draw_date,
            $this->target_time_slot
        );

        if ($draw === null) {
            return null;
        }

        return [
            'numbers' => $draw->numbers,
            'drawn_at' => $draw->created_at?->toIso8601String(),
        ];
    }
}
