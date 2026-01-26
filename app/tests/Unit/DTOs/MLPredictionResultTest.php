<?php

declare(strict_types=1);

namespace Tests\Unit\DTOs;

use App\DTOs\MLPredictionResult;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for MLPredictionResult DTO
 *
 * Tests coverage:
 * - Instance creation from response (1 test)
 * - Top numbers retrieval (4 tests)
 * - Confidence calculation (3 tests)
 * - Readonly properties (2 tests)
 *
 * Total: 10 tests
 */
class MLPredictionResultTest extends TestCase
{
    #[Test]
    public function it_creates_instance_from_response(): void
    {
        $response = [
            'scores' => array_fill(0, 80, 0.5),
            'inference_time_ms' => 123.45,
        ];

        $result = MLPredictionResult::fromResponse($response);

        $this->assertInstanceOf(MLPredictionResult::class, $result);
        $this->assertEquals(123.45, $result->inferenceTimeMs);
        $this->assertCount(80, $result->scores);
    }

    #[Test]
    public function it_returns_top_numbers_in_correct_count(): void
    {
        $scores = array_fill(0, 80, 0.1);
        $scores[0] = 0.9;  // Number 1
        $scores[4] = 0.8;  // Number 5
        $scores[9] = 0.7;  // Number 10

        $result = new MLPredictionResult($scores, 100.0);

        $topNumbers = $result->getTopNumbers(3);

        $this->assertCount(3, $topNumbers);
        $this->assertEquals([1, 5, 10], $topNumbers);
    }

    #[Test]
    public function it_returns_top_20_numbers_by_default(): void
    {
        $scores = array_fill(0, 80, 0.1);
        $result = new MLPredictionResult($scores, 100.0);

        $topNumbers = $result->getTopNumbers();

        $this->assertCount(20, $topNumbers);
    }

    #[Test]
    public function it_sorts_top_numbers_by_highest_score(): void
    {
        $scores = array_fill(0, 80, 0.1);
        $scores[79] = 0.95; // Number 80 - highest
        $scores[0] = 0.90;  // Number 1 - second
        $scores[39] = 0.85; // Number 40 - third

        $result = new MLPredictionResult($scores, 100.0);

        $topNumbers = $result->getTopNumbers(3);

        $this->assertEquals(80, $topNumbers[0]);
        $this->assertEquals(1, $topNumbers[1]);
        $this->assertEquals(40, $topNumbers[2]);
    }

    #[Test]
    public function it_handles_all_80_numbers(): void
    {
        $scores = array_fill(0, 80, 0.5);
        $result = new MLPredictionResult($scores, 100.0);

        $allNumbers = $result->getTopNumbers(80);

        $this->assertCount(80, $allNumbers);
        $this->assertEquals(1, min($allNumbers));
        $this->assertEquals(80, max($allNumbers));
    }

    #[Test]
    public function it_calculates_average_confidence_correctly(): void
    {
        $scores = array_fill(0, 80, 0.0);
        $scores[0] = 0.5;  // Number 1
        $scores[1] = 0.7;  // Number 2
        $scores[2] = 0.9;  // Number 3

        $result = new MLPredictionResult($scores, 100.0);

        $avgConfidence = $result->getAverageConfidence([1, 2, 3]);

        // (0.5 + 0.7 + 0.9) / 3 = 0.7 (with floating point tolerance)
        $this->assertEqualsWithDelta(0.7, $avgConfidence, 0.0001);
    }

    #[Test]
    public function it_returns_zero_confidence_for_empty_array(): void
    {
        $scores = array_fill(0, 80, 0.5);
        $result = new MLPredictionResult($scores, 100.0);

        $avgConfidence = $result->getAverageConfidence([]);

        $this->assertEquals(0.0, $avgConfidence);
    }

    #[Test]
    public function it_handles_missing_numbers_in_confidence_calculation(): void
    {
        $scores = array_fill(0, 80, 0.5);
        $result = new MLPredictionResult($scores, 100.0);

        // Number 100 doesn't exist (1-80 range)
        $avgConfidence = $result->getAverageConfidence([1, 100]);

        // Should only count valid numbers
        $this->assertIsFloat($avgConfidence);
    }

    #[Test]
    public function it_stores_scores_as_readonly(): void
    {
        $scores = array_fill(0, 80, 0.5);
        $result = new MLPredictionResult($scores, 100.0);

        $this->expectException(\Error::class);
        $result->scores = []; // Readonly property
    }

    #[Test]
    public function it_stores_inference_time_as_readonly(): void
    {
        $scores = array_fill(0, 80, 0.5);
        $result = new MLPredictionResult($scores, 100.0);

        $this->expectException(\Error::class);
        $result->inferenceTimeMs = 200.0; // Readonly property
    }
}
