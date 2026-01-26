<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * DTO reprezentujący wynik interpretacji snu przez Gemini.
 */
readonly class DreamInterpretationResult
{
    /**
     * @param  array<int>  $numbers  5 wybranych liczb
     * @param  string  $explanation  Jednozdaniowe wyjaśnienie
     * @param  bool  $fromCache  Czy wynik pochodzi z cache'u
     */
    public function __construct(
        public array $numbers,
        public string $explanation,
        public bool $fromCache = false,
    ) {}

    /**
     * Tworzy instancję z odpowiedzi Gemini.
     *
     * @param  array{numbers: array<int>, explanation: string}  $response
     */
    public static function fromGeminiResponse(array $response, bool $fromCache = false): self
    {
        return new self(
            numbers: $response['numbers'],
            explanation: $response['explanation'],
            fromCache: $fromCache,
        );
    }

    /**
     * Tworzy fallback - top 5 liczb z ML gdy Gemini jest niedostępny.
     *
     * @param  array<int>  $topMLNumbers
     */
    public static function fallbackFromML(array $topMLNumbers): self
    {
        return new self(
            numbers: array_slice($topMLNumbers, 0, 5),
            explanation: 'Wybrano na podstawie analizy statystycznej (interpretacja AI tymczasowo niedostępna).',
            fromCache: false,
        );
    }
}
