<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Coupon;
use App\Models\PredictionSession;
use Carbon\Carbon;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Unit tests for Coupon model
 *
 * Tests coverage:
 * - Status checks: isPending (2 tests)
 * - Status checks: isHit (2 tests)
 * - Verify with 5 matches (1 test)
 * - Verify with 4 matches (1 test)
 * - Verify with 3 matches (1 test)
 * - Verify with less than 3 matches (2 tests)
 * - Verified timestamp (1 test)
 *
 * Total: 10 tests
 */
class CouponTest extends TestCase
{
    // ========================================
    // isPending Tests
    // ========================================

    #[Test]
    public function it_returns_true_when_coupon_is_pending(): void
    {
        $coupon = new Coupon(['status' => Coupon::STATUS_PENDING]);

        $this->assertTrue($coupon->isPending());
    }

    #[Test]
    public function it_returns_false_when_coupon_is_not_pending(): void
    {
        $coupon = new Coupon(['status' => Coupon::STATUS_HIT_3]);

        $this->assertFalse($coupon->isPending());
    }

    // ========================================
    // isHit Tests
    // ========================================

    #[Test]
    public function it_returns_true_when_coupon_is_hit(): void
    {
        $hit3 = new Coupon(['status' => Coupon::STATUS_HIT_3]);
        $hit4 = new Coupon(['status' => Coupon::STATUS_HIT_4]);
        $hit5 = new Coupon(['status' => Coupon::STATUS_HIT_5]);

        $this->assertTrue($hit3->isHit());
        $this->assertTrue($hit4->isHit());
        $this->assertTrue($hit5->isHit());
    }

    #[Test]
    public function it_returns_false_when_coupon_is_not_hit(): void
    {
        $pending = new Coupon(['status' => Coupon::STATUS_PENDING]);
        $lost = new Coupon(['status' => Coupon::STATUS_LOST]);

        $this->assertFalse($pending->isHit());
        $this->assertFalse($lost->isHit());
    }

    // ========================================
    // Verify Tests
    // ========================================

    #[Test]
    public function it_verifies_coupon_with_5_matches(): void
    {
        $coupon = Coupon::factory()->make([
            'numbers' => [1, 2, 3, 4, 5],
            'status' => Coupon::STATUS_PENDING,
        ]);

        $drawnNumbers = [1, 2, 3, 4, 5];
        $coupon->verify($drawnNumbers);

        $this->assertEquals(Coupon::STATUS_HIT_5, $coupon->status);
        $this->assertNotNull($coupon->verified_at);
    }

    #[Test]
    public function it_verifies_coupon_with_4_matches(): void
    {
        $coupon = Coupon::factory()->make([
            'numbers' => [1, 2, 3, 4, 5],
            'status' => Coupon::STATUS_PENDING,
        ]);

        $drawnNumbers = [1, 2, 3, 4, 80]; // 4 matches
        $coupon->verify($drawnNumbers);

        $this->assertEquals(Coupon::STATUS_HIT_4, $coupon->status);
    }

    #[Test]
    public function it_verifies_coupon_with_3_matches(): void
    {
        $coupon = Coupon::factory()->make([
            'numbers' => [1, 2, 3, 4, 5],
            'status' => Coupon::STATUS_PENDING,
        ]);

        $drawnNumbers = [1, 2, 3, 79, 80]; // 3 matches
        $coupon->verify($drawnNumbers);

        $this->assertEquals(Coupon::STATUS_HIT_3, $coupon->status);
    }

    #[Test]
    public function it_verifies_coupon_as_lost_with_less_than_3_matches(): void
    {
        $coupon = Coupon::factory()->make([
            'numbers' => [1, 2, 3, 4, 5],
            'status' => Coupon::STATUS_PENDING,
        ]);

        $drawnNumbers = [1, 2, 78, 79, 80]; // 2 matches
        $coupon->verify($drawnNumbers);

        $this->assertEquals(Coupon::STATUS_LOST, $coupon->status);
    }

    #[Test]
    public function it_verifies_coupon_as_lost_with_zero_matches(): void
    {
        $coupon = Coupon::factory()->make([
            'numbers' => [1, 2, 3, 4, 5],
            'status' => Coupon::STATUS_PENDING,
        ]);

        $drawnNumbers = [76, 77, 78, 79, 80]; // 0 matches
        $coupon->verify($drawnNumbers);

        $this->assertEquals(Coupon::STATUS_LOST, $coupon->status);
    }

    #[Test]
    public function it_sets_verified_at_timestamp_when_verifying(): void
    {
        $coupon = Coupon::factory()->make([
            'numbers' => [1, 2, 3, 4, 5],
            'status' => Coupon::STATUS_PENDING,
            'verified_at' => null,
        ]);

        $drawnNumbers = [1, 2, 3, 4, 5];
        $coupon->verify($drawnNumbers);

        $this->assertInstanceOf(Carbon::class, $coupon->verified_at);
    }
}
