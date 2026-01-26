<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\StatsEngine;
use App\Models\Draw;
use Illuminate\Support\Collection;
use Mockery;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Unit tests for StatsEngine
 *
 * Tests coverage:
 * - Cold/Hot numbers retrieval (2 tests)
 * - Shadow sets generation (3 tests)
 * - Hot number identification (1 test)
 * - Number frequency calculation (3 tests)
 * - Draw analysis (2 tests)
 * - Sorted sets validation (1 test)
 *
 * Total: 12 tests
 */
class StatsEngineTest extends TestCase
{
    private StatsEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new StatsEngine();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    // ========================================
    // Cold/Hot Numbers Tests
    // ========================================

    #[Test]
    public function it_returns_cold_numbers_in_correct_count(): void
    {
        // Mock Draw model as alias
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
            (object)['numbers' => [1, 2, 3, 6, 7]],
        ]);

        $this->mock('alias:' . Draw::class, function ($mock) use ($draws) {
            $mock->shouldReceive('query')->andReturnSelf();
            $mock->shouldReceive('where')->andReturnSelf();
            $mock->shouldReceive('get')->andReturn($draws);
        });

        $coldNumbers = $this->engine->getColdNumbers(20);

        $this->assertCount(20, $coldNumbers);
    }

    #[Test]
    public function it_returns_hot_numbers_in_correct_count(): void
    {
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
            (object)['numbers' => [1, 2, 3, 6, 7]],
        ]);

        $this->mock('alias:' . Draw::class, function ($mock) use ($draws) {
            $mock->shouldReceive('query')->andReturnSelf();
            $mock->shouldReceive('where')->andReturnSelf();
            $mock->shouldReceive('get')->andReturn($draws);
        });

        $hotNumbers = $this->engine->getHotNumbers(20);

        $this->assertCount(20, $hotNumbers);
    }

    // ========================================
    // Shadow Sets Tests
    // ========================================

    #[Test]
    public function it_generates_shadow_sets_with_correct_count(): void
    {
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
        ]);

        $this->mock('alias:' . Draw::class, function ($mock) use ($draws) {
            $mock->shouldReceive('query')->andReturnSelf();
            $mock->shouldReceive('where')->andReturnSelf();
            $mock->shouldReceive('get')->andReturn($draws);
        });

        $sets = $this->engine->generateShadowSets(5);

        $this->assertCount(5, $sets);
    }

    #[Test]
    public function it_generates_shadow_sets_with_5_numbers_each(): void
    {
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
        ]);

        $this->mock('alias:' . Draw::class, function ($mock) use ($draws) {
            $mock->shouldReceive('query')->andReturnSelf();
            $mock->shouldReceive('where')->andReturnSelf();
            $mock->shouldReceive('get')->andReturn($draws);
        });

        $sets = $this->engine->generateShadowSets(3);

        foreach ($sets as $set) {
            $this->assertCount(5, $set);
        }
    }

    #[Test]
    public function it_returns_numbers_in_valid_range(): void
    {
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
        ]);

        $this->mock('alias:' . Draw::class, function ($mock) use ($draws) {
            $mock->shouldReceive('query')->andReturnSelf();
            $mock->shouldReceive('where')->andReturnSelf();
            $mock->shouldReceive('get')->andReturn($draws);
        });

        $coldNumbers = $this->engine->getColdNumbers(20);

        foreach ($coldNumbers as $number) {
            $this->assertGreaterThanOrEqual(1, $number);
            $this->assertLessThanOrEqual(80, $number);
        }
    }

    #[Test]
    public function it_identifies_hot_numbers_as_most_frequent(): void
    {
        // Number 1 appears 3 times (hottest)
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
            (object)['numbers' => [1, 6, 7, 8, 9]],
            (object)['numbers' => [1, 10, 11, 12, 13]],
        ]);

        $this->mock('alias:' . Draw::class, function ($mock) use ($draws) {
            $mock->shouldReceive('query')->andReturnSelf();
            $mock->shouldReceive('where')->andReturnSelf();
            $mock->shouldReceive('get')->andReturn($draws);
        });

        $hotNumbers = $this->engine->getHotNumbers(5);

        // Number 1 should be in hot numbers
        $this->assertContains(1, $hotNumbers);
    }

    // ========================================
    // Frequency Tests
    // ========================================

    #[Test]
    public function it_initializes_all_80_numbers_in_frequency(): void
    {
        $draws = collect([]);

        $this->mock('alias:' . Draw::class, function ($mock) use ($draws) {
            $mock->shouldReceive('query')->andReturnSelf();
            $mock->shouldReceive('where')->andReturnSelf();
            $mock->shouldReceive('get')->andReturn($draws);
        });

        $frequency = $this->engine->getNumberFrequency();

        $this->assertCount(80, $frequency);

        for ($i = 1; $i <= 80; $i++) {
            $this->assertArrayHasKey($i, $frequency);
        }
    }

    #[Test]
    public function it_calculates_frequency_correctly(): void
    {
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
            (object)['numbers' => [1, 2, 6, 7, 8]],
        ]);

        $this->mock('alias:' . Draw::class, function ($mock) use ($draws) {
            $mock->shouldReceive('query')->andReturnSelf();
            $mock->shouldReceive('where')->andReturnSelf();
            $mock->shouldReceive('get')->andReturn($draws);
        });

        $frequency = $this->engine->getNumberFrequency();

        $this->assertEquals(2, $frequency[1]); // Appears 2 times
        $this->assertEquals(2, $frequency[2]); // Appears 2 times
        $this->assertEquals(1, $frequency[3]); // Appears 1 time
        $this->assertEquals(0, $frequency[80]); // Never appears
    }

    #[Test]
    public function it_handles_empty_draws_gracefully(): void
    {
        $draws = collect([]);

        $this->mock('alias:' . Draw::class, function ($mock) use ($draws) {
            $mock->shouldReceive('query')->andReturnSelf();
            $mock->shouldReceive('where')->andReturnSelf();
            $mock->shouldReceive('get')->andReturn($draws);
        });

        $frequency = $this->engine->getNumberFrequency();

        // All frequencies should be 0
        foreach ($frequency as $freq) {
            $this->assertEquals(0, $freq);
        }
    }

    // ========================================
    // Analysis Tests
    // ========================================

    #[Test]
    public function it_analyzes_draw_numbers_correctly(): void
    {
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
            (object)['numbers' => [1, 2, 3, 4, 5]],
        ]);

        $this->mock('alias:' . Draw::class, function ($mock) use ($draws) {
            $mock->shouldReceive('query')->andReturnSelf();
            $mock->shouldReceive('where')->andReturnSelf();
            $mock->shouldReceive('get')->andReturn($draws);
        });

        // Mock DB facade for getAverageSum (used in analyzeDrawNumbers)
        \DB::shouldReceive('table')->with('draws')->andReturnSelf();
        \DB::shouldReceive('where')->andReturnSelf();
        \DB::shouldReceive('selectRaw')->andReturnSelf();
        \DB::shouldReceive('first')->andReturn((object)['avg_sum' => 200.0]);

        $analysis = $this->engine->analyzeDrawNumbers([1, 2, 3, 4, 5]);

        $this->assertArrayHasKey('hot_numbers', $analysis);
        $this->assertArrayHasKey('cold_numbers', $analysis);
        $this->assertArrayHasKey('avg_sum', $analysis);
        $this->assertArrayHasKey('actual_sum', $analysis);

        $this->assertEquals(15, $analysis['actual_sum']); // 1+2+3+4+5
    }

    #[Test]
    public function it_returns_sorted_sets(): void
    {
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
        ]);

        $this->mock('alias:' . Draw::class, function ($mock) use ($draws) {
            $mock->shouldReceive('query')->andReturnSelf();
            $mock->shouldReceive('where')->andReturnSelf();
            $mock->shouldReceive('get')->andReturn($draws);
        });

        $sets = $this->engine->generateShadowSets(3);

        foreach ($sets as $set) {
            $sorted = $set;
            sort($sorted);
            $this->assertEquals($sorted, $set);
        }
    }
}
