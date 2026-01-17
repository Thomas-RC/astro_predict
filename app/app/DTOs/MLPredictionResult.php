<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * DTO reprezentujący wynik predykcji z serwisu ML.
 */
readonly class MLPredictionResult
{
    /**
     * @param array<int, float> $scores Tablica 80 floatów (prawdopodobieństwa dla liczb 1-80)
     * @param float $inferenceTimeMs Czas inferencji w milisekundach
     */
    public function __construct(
        public array $scores,
        public float $inferenceTimeMs,
    ) {}

    /**
     * Tworzy instancję z odpowiedzi JSON serwisu ML.
     *
     * @param array{scores: array<int, float>, inference_time_ms: float} $response
     */
    public static function fromResponse(array $response): self
    {
        return new self(
            scores: $response['scores'],
            inferenceTimeMs: $response['inference_time_ms'],
        );
    }

    /**
     * Pobiera top N liczb z najwyższym prawdopodobieństwem.
     *
     * @param int $count
     * @return array<int> Tablica numerów (1-80)
     */
    public function getTopNumbers(int $count = 20): array
    {
        $indexed = [];
        foreach ($this->scores as $index => $score) {
            $indexed[$index + 1] = $score; // Numery 1-80
        }

        arsort($indexed);

        return array_slice(array_keys($indexed), 0, $count);
    }

    /**
     * Pobiera średnie prawdopodobieństwo dla zestawu liczb.
     *
     * @param array<int> $numbers
     */
    public function getAverageConfidence(array $numbers): float
    {
        $sum = 0.0;
        foreach ($numbers as $number) {
            $sum += $this->scores[$number - 1] ?? 0.0;
        }

        return count($numbers) > 0 ? $sum / count($numbers) : 0.0;
    }
}
