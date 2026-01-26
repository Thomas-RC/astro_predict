<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\PredictionOrchestrator;
use App\Services\RustMLService;
use App\Services\StatsEngine;
use App\Services\NumerologyService;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use PHPUnit\Framework\Attributes\Test;

/**
 * Unit tests for PredictionOrchestrator
 *
 * Tests coverage:
 * - Budget allocation with VertexAI enabled (3 tests)
 * - Budget allocation without VertexAI (2 tests)
 * - Edge cases (minimal budget, rounding) (3 tests)
 *
 * Total: 8 tests
 */
class PredictionOrchestratorTest extends TestCase
{
    private PredictionOrchestrator $orchestrator;

    protected function setUp(): void
    {
        parent::setUp();

        // Create mocks for dependencies
        $mlService = $this->createMock(RustMLService::class);
        $statsEngine = $this->createMock(StatsEngine::class);
        $numerologyService = $this->createMock(NumerologyService::class);

        $this->orchestrator = new PredictionOrchestrator(
            $mlService,
            $statsEngine,
            $numerologyService
        );
    }

    /**
     * Helper method to invoke private calculateAllocation method using Reflection.
     *
     * @param float $budget
     * @param bool $hasVertexAi
     * @return array{core: int, shadow: int, astro: int}
     */
    private function invokeCalculateAllocation(float $budget, bool $hasVertexAi): array
    {
        $reflection = new ReflectionClass($this->orchestrator);
        $method = $reflection->getMethod('calculateAllocation');
        $method->setAccessible(true);

        return $method->invoke($this->orchestrator, $budget, $hasVertexAi);
    }

    // ========================================
    // Tests with VertexAI Enabled
    // ========================================

    #[Test]
    public function it_allocates_coupons_with_vertex_ai_enabled(): void
    {
        $budget = 25.0; // 10 coupons at 2.50 PLN each
        $allocation = $this->invokeCalculateAllocation($budget, true);

        $this->assertArrayHasKey('core', $allocation);
        $this->assertArrayHasKey('shadow', $allocation);
        $this->assertArrayHasKey('astro', $allocation);

        // Core should have coupons when VertexAI is enabled
        $this->assertGreaterThan(0, $allocation['core']);
        $this->assertGreaterThan(0, $allocation['shadow']);
        $this->assertGreaterThan(0, $allocation['astro']);
    }

    #[Test]
    public function it_allocates_coupons_without_vertex_ai(): void
    {
        $budget = 25.0; // 10 coupons
        $allocation = $this->invokeCalculateAllocation($budget, false);

        // Core should be 0 without VertexAI
        $this->assertEquals(0, $allocation['core']);

        // Shadow and Astro should split the budget
        $this->assertGreaterThan(0, $allocation['shadow']);
        $this->assertGreaterThan(0, $allocation['astro']);
    }

    #[Test]
    public function it_allocates_correct_total_coupons(): void
    {
        $budget = 25.0; // 10 coupons (25.0 / 2.50 = 10)
        $expectedTotal = 10;

        $allocation = $this->invokeCalculateAllocation($budget, true);
        $actualTotal = array_sum($allocation);

        $this->assertEquals($expectedTotal, $actualTotal);
    }

    // ========================================
    // Edge Cases Tests
    // ========================================

    #[Test]
    public function it_handles_minimal_budget(): void
    {
        $budget = 2.50; // 1 coupon by budget, but implementation returns minimum 3 (1 per strategy)
        $allocation = $this->invokeCalculateAllocation($budget, true);

        // Due to max(1, ...) in implementation, minimum is always 3 coupons
        $this->assertEquals(3, array_sum($allocation));

        // Each strategy gets at least 1 coupon
        $this->assertEquals(1, $allocation['core']);
        $this->assertEquals(1, $allocation['shadow']);
        $this->assertEquals(1, $allocation['astro']);
    }

    #[Test]
    public function it_rounds_down_partial_coupons(): void
    {
        $budget = 6.0; // 2.4 coupons -> floor to 2, but minimum is 3 (1 per strategy)
        $allocation = $this->invokeCalculateAllocation($budget, true);

        // Due to max(1, ...) in implementation, minimum is always 3 coupons
        $this->assertEquals(3, array_sum($allocation));
    }

    #[Test]
    public function it_never_returns_zero_for_available_strategies_with_vertex(): void
    {
        $budget = 10.0; // 4 coupons
        $allocation = $this->invokeCalculateAllocation($budget, true);

        // All strategies should have at least 1 coupon
        $this->assertGreaterThan(0, $allocation['core']);
        $this->assertGreaterThan(0, $allocation['shadow']);
        $this->assertGreaterThan(0, $allocation['astro']);
    }

    #[Test]
    public function it_never_returns_zero_for_shadow_and_astro_without_vertex(): void
    {
        $budget = 10.0; // 4 coupons
        $allocation = $this->invokeCalculateAllocation($budget, false);

        $this->assertEquals(0, $allocation['core']);
        $this->assertGreaterThan(0, $allocation['shadow']);
        $this->assertGreaterThan(0, $allocation['astro']);
    }

    #[Test]
    public function it_maintains_approximate_ratio_with_vertex_ai(): void
    {
        $budget = 50.0; // 20 coupons
        $allocation = $this->invokeCalculateAllocation($budget, true);

        $total = array_sum($allocation);

        // Core should be ~20% (±5%)
        $corePercentage = $allocation['core'] / $total;
        $this->assertGreaterThanOrEqual(0.15, $corePercentage);
        $this->assertLessThanOrEqual(0.25, $corePercentage);

        // Shadow should be ~30% (±5%)
        $shadowPercentage = $allocation['shadow'] / $total;
        $this->assertGreaterThanOrEqual(0.25, $shadowPercentage);
        $this->assertLessThanOrEqual(0.35, $shadowPercentage);

        // Astro should be ~50% (±5%)
        $astroPercentage = $allocation['astro'] / $total;
        $this->assertGreaterThanOrEqual(0.45, $astroPercentage);
        $this->assertLessThanOrEqual(0.55, $astroPercentage);
    }
}
