<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\User;
use App\Models\VertexAiConfig;
use App\Services\NumerologyService;
use Carbon\Carbon;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Unit tests for User model
 *
 * Tests coverage:
 * - Zodiac sign calculation (2 tests)
 * - Life path number calculation (2 tests)
 * - Compatibility with NumerologyService (2 tests)
 * - VertexAI configuration check (2 tests)
 *
 * Total: 8 tests
 */
class UserTest extends TestCase
{
    // ========================================
    // Zodiac Sign Tests
    // ========================================

    #[Test]
    public function it_calculates_zodiac_sign_from_birth_date(): void
    {
        $user = new User(['birth_date' => Carbon::parse('1990-05-15')]);

        $this->assertEquals('Byk', $user->zodiac_sign);
    }

    #[Test]
    public function it_returns_null_zodiac_sign_when_birth_date_is_null(): void
    {
        $user = new User(['birth_date' => null]);

        $this->assertNull($user->zodiac_sign);
    }

    // ========================================
    // Life Path Number Tests
    // ========================================

    #[Test]
    public function it_calculates_life_path_number_from_birth_date(): void
    {
        $user = new User(['birth_date' => Carbon::parse('1990-05-15')]);

        $lifePathNumber = $user->life_path_number;

        $this->assertIsInt($lifePathNumber);
        $this->assertGreaterThanOrEqual(1, $lifePathNumber);
        $this->assertLessThanOrEqual(33, $lifePathNumber);
    }

    #[Test]
    public function it_returns_null_life_path_number_when_birth_date_is_null(): void
    {
        $user = new User(['birth_date' => null]);

        $this->assertNull($user->life_path_number);
    }

    // ========================================
    // Compatibility with NumerologyService Tests
    // ========================================

    #[Test]
    public function zodiac_sign_matches_numerology_service(): void
    {
        $birthDate = Carbon::parse('1990-05-15');
        $user = new User(['birth_date' => $birthDate]);

        $service = new NumerologyService();
        $expected = $service->getZodiacSign($birthDate);

        $this->assertEquals($expected, $user->zodiac_sign);
    }

    #[Test]
    public function life_path_number_matches_numerology_service(): void
    {
        $birthDate = Carbon::parse('1990-05-15');
        $user = new User(['birth_date' => $birthDate]);

        $service = new NumerologyService();
        $expected = $service->calculateLifePathNumber($birthDate);

        $this->assertEquals($expected, $user->life_path_number);
    }

    // ========================================
    // VertexAI Configuration Tests
    // ========================================

    #[Test]
    public function it_returns_true_when_vertex_ai_is_configured(): void
    {
        $user = new User();
        $user->setRelation('vertexAiConfig', new VertexAiConfig([
            'enabled' => true,
            'service_account_key_encrypted' => 'encrypted_key',
        ]));

        $this->assertTrue($user->hasVertexAiConfigured());
    }

    #[Test]
    public function it_returns_false_when_vertex_ai_is_not_configured(): void
    {
        $user = new User();
        $user->setRelation('vertexAiConfig', null);

        $this->assertFalse($user->hasVertexAiConfigured());
    }
}
