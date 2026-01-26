<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\PredictionSession;
use App\Models\Coupon;
use Carbon\Carbon;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Unit tests for PredictionSession model
 *
 * Tests coverage:
 * - Prompt hash generation (4 tests)
 * - Verification status (2 tests)
 * - Edit permissions (2 tests)
 *
 * Total: 8 tests
 */
class PredictionSessionTest extends TestCase
{
    // ========================================
    // Prompt Hash Tests
    // ========================================

    #[Test]
    public function it_generates_consistent_prompt_hash(): void
    {
        $session = new PredictionSession([
            'dream_text' => 'Test dream',
            'target_draw_date' => Carbon::parse('2024-01-01'),
            'target_time_slot' => 'afternoon',
        ]);

        $hash1 = $session->generatePromptHash();
        $hash2 = $session->generatePromptHash();

        $this->assertEquals($hash1, $hash2);
    }

    #[Test]
    public function it_generates_different_hash_for_different_dream_text(): void
    {
        $session1 = new PredictionSession([
            'dream_text' => 'Dream A',
            'target_draw_date' => Carbon::parse('2024-01-01'),
            'target_time_slot' => 'afternoon',
        ]);

        $session2 = new PredictionSession([
            'dream_text' => 'Dream B',
            'target_draw_date' => Carbon::parse('2024-01-01'),
            'target_time_slot' => 'afternoon',
        ]);

        $this->assertNotEquals(
            $session1->generatePromptHash(),
            $session2->generatePromptHash()
        );
    }

    #[Test]
    public function it_generates_different_hash_for_different_date(): void
    {
        $session1 = new PredictionSession([
            'dream_text' => 'Test dream',
            'target_draw_date' => Carbon::parse('2024-01-01'),
            'target_time_slot' => 'afternoon',
        ]);

        $session2 = new PredictionSession([
            'dream_text' => 'Test dream',
            'target_draw_date' => Carbon::parse('2024-01-02'),
            'target_time_slot' => 'afternoon',
        ]);

        $this->assertNotEquals(
            $session1->generatePromptHash(),
            $session2->generatePromptHash()
        );
    }

    #[Test]
    public function it_generates_different_hash_for_different_time_slot(): void
    {
        $session1 = new PredictionSession([
            'dream_text' => 'Test dream',
            'target_draw_date' => Carbon::parse('2024-01-01'),
            'target_time_slot' => 'afternoon',
        ]);

        $session2 = new PredictionSession([
            'dream_text' => 'Test dream',
            'target_draw_date' => Carbon::parse('2024-01-01'),
            'target_time_slot' => 'evening',
        ]);

        $this->assertNotEquals(
            $session1->generatePromptHash(),
            $session2->generatePromptHash()
        );
    }

    // ========================================
    // Verification Tests
    // ========================================

    #[Test]
    public function it_returns_false_for_is_verified_when_no_coupons_verified(): void
    {
        $session = PredictionSession::factory()->create();

        $this->assertFalse($session->isVerified());
    }

    #[Test]
    public function it_returns_true_for_is_verified_when_coupons_verified(): void
    {
        $session = PredictionSession::factory()->create();
        Coupon::factory()->create([
            'prediction_session_id' => $session->id,
            'verified_at' => now(),
        ]);

        $this->assertTrue($session->isVerified());
    }

    // ========================================
    // Edit Permission Tests
    // ========================================

    #[Test]
    public function it_can_be_edited_before_verification(): void
    {
        $session = PredictionSession::factory()->create();

        $this->assertTrue($session->canBeEdited());
    }

    #[Test]
    public function it_cannot_be_edited_after_verification(): void
    {
        $session = PredictionSession::factory()->create();
        Coupon::factory()->create([
            'prediction_session_id' => $session->id,
            'verified_at' => now(),
        ]);

        $this->assertFalse($session->canBeEdited());
    }
}
