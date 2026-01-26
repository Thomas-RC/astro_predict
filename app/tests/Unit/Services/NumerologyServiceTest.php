<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\NumerologyService;
use Carbon\Carbon;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Unit tests for NumerologyService
 *
 * Tests coverage:
 * - Life Path Number calculation (10 tests)
 * - Zodiac Sign calculation (13 tests)
 * - Lucky Numbers generation (4 tests)
 * - Astro Sets generation (3 tests)
 *
 * Total: 30 tests
 */
class NumerologyServiceTest extends TestCase
{
    private NumerologyService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new NumerologyService();
    }

    #[Test]
    public function it_calculates_life_path_number_for_simple_date(): void
    {
        $birthDate = Carbon::parse('1990-05-15');
        $result = $this->service->calculateLifePathNumber($birthDate);
        $this->assertEquals(3, $result);
    }

    #[Test]
    public function it_preserves_master_number_11(): void
    {
        // 1980-11-09: day=9, month=11, year=1980→9, sum=29→11
        $birthDate = Carbon::parse('1980-11-09');
        $result = $this->service->calculateLifePathNumber($birthDate);
        $this->assertEquals(11, $result);
    }

    #[Test]
    public function it_preserves_master_number_22(): void
    {
        // 1987-11-04: day=4, month=11, year=1987→7, sum=22
        $birthDate = Carbon::parse('1987-11-04');
        $result = $this->service->calculateLifePathNumber($birthDate);
        $this->assertEquals(22, $result);
    }

    #[Test]
    public function it_preserves_master_number_33(): void
    {
        // 1910-11-29: day=29→11, month=11, year=1910→11, sum=33
        $birthDate = Carbon::parse('1910-11-29');
        $result = $this->service->calculateLifePathNumber($birthDate);
        $this->assertEquals(33, $result);
    }

    #[Test]
    public function it_accepts_string_date_format(): void
    {
        $result = $this->service->calculateLifePathNumber('1990-05-15');
        $this->assertIsInt($result);
        $this->assertGreaterThanOrEqual(1, $result);
    }

    #[Test]
    public function it_returns_number_between_1_and_33(): void
    {
        $dates = ['1980-01-01', '1995-12-31', '2000-06-15', '1975-03-20'];

        foreach ($dates as $date) {
            $result = $this->service->calculateLifePathNumber($date);
            $this->assertGreaterThanOrEqual(1, $result);
            $this->assertLessThanOrEqual(33, $result);
        }
    }

    #[Test]
    public function it_calculates_life_path_number_1(): void
    {
        // 1998-09-10: day=10→1, month=9, year=1998→27→9, sum=1+9+9=19→10→1
        $birthDate = Carbon::parse('1998-09-10');
        $result = $this->service->calculateLifePathNumber($birthDate);
        $this->assertEquals(1, $result);
    }

    #[Test]
    public function it_calculates_life_path_number_9(): void
    {
        // 1989-09-18: day=18→9, month=9, year=1989→27→9, sum=9+9+9=27→9
        $birthDate = Carbon::parse('1989-09-18');
        $result = $this->service->calculateLifePathNumber($birthDate);
        $this->assertEquals(9, $result);
    }

    #[Test]
    public function it_handles_leap_year_dates(): void
    {
        $birthDate = Carbon::parse('2000-02-29');
        $result = $this->service->calculateLifePathNumber($birthDate);
        $this->assertIsInt($result);
    }

    #[Test]
    public function it_is_deterministic_for_same_date(): void
    {
        $date = '1990-05-15';
        $result1 = $this->service->calculateLifePathNumber($date);
        $result2 = $this->service->calculateLifePathNumber($date);
        $this->assertEquals($result1, $result2);
    }

    // ========================================
    // Zodiac Sign Tests
    // ========================================

    #[Test]
    public function it_calculates_zodiac_sign_aries(): void
    {
        $this->assertEquals('Baran', $this->service->getZodiacSign('1990-03-21'));
        $this->assertEquals('Baran', $this->service->getZodiacSign('1990-04-19'));
    }

    #[Test]
    public function it_calculates_zodiac_sign_taurus(): void
    {
        $this->assertEquals('Byk', $this->service->getZodiacSign('1990-04-20'));
        $this->assertEquals('Byk', $this->service->getZodiacSign('1990-05-20'));
    }

    #[Test]
    public function it_calculates_zodiac_sign_gemini(): void
    {
        $this->assertEquals('Bliźnięta', $this->service->getZodiacSign('1990-05-21'));
        $this->assertEquals('Bliźnięta', $this->service->getZodiacSign('1990-06-20'));
    }

    #[Test]
    public function it_calculates_zodiac_sign_cancer(): void
    {
        $this->assertEquals('Rak', $this->service->getZodiacSign('1990-06-21'));
        $this->assertEquals('Rak', $this->service->getZodiacSign('1990-07-22'));
    }

    #[Test]
    public function it_calculates_zodiac_sign_leo(): void
    {
        $this->assertEquals('Lew', $this->service->getZodiacSign('1990-07-23'));
        $this->assertEquals('Lew', $this->service->getZodiacSign('1990-08-22'));
    }

    #[Test]
    public function it_calculates_zodiac_sign_virgo(): void
    {
        $this->assertEquals('Panna', $this->service->getZodiacSign('1990-08-23'));
        $this->assertEquals('Panna', $this->service->getZodiacSign('1990-09-22'));
    }

    #[Test]
    public function it_calculates_zodiac_sign_libra(): void
    {
        $this->assertEquals('Waga', $this->service->getZodiacSign('1990-09-23'));
        $this->assertEquals('Waga', $this->service->getZodiacSign('1990-10-22'));
    }

    #[Test]
    public function it_calculates_zodiac_sign_scorpio(): void
    {
        $this->assertEquals('Skorpion', $this->service->getZodiacSign('1990-10-23'));
        $this->assertEquals('Skorpion', $this->service->getZodiacSign('1990-11-21'));
    }

    #[Test]
    public function it_calculates_zodiac_sign_sagittarius(): void
    {
        $this->assertEquals('Strzelec', $this->service->getZodiacSign('1990-11-22'));
        $this->assertEquals('Strzelec', $this->service->getZodiacSign('1990-12-21'));
    }

    #[Test]
    public function it_calculates_zodiac_sign_capricorn(): void
    {
        $this->assertEquals('Koziorożec', $this->service->getZodiacSign('1990-12-22'));
        $this->assertEquals('Koziorożec', $this->service->getZodiacSign('1991-01-19'));
    }

    #[Test]
    public function it_calculates_zodiac_sign_aquarius(): void
    {
        $this->assertEquals('Wodnik', $this->service->getZodiacSign('1990-01-20'));
        $this->assertEquals('Wodnik', $this->service->getZodiacSign('1990-02-18'));
    }

    #[Test]
    public function it_calculates_zodiac_sign_pisces(): void
    {
        $this->assertEquals('Ryby', $this->service->getZodiacSign('1990-02-19'));
        $this->assertEquals('Ryby', $this->service->getZodiacSign('1990-03-20'));
    }

    #[Test]
    public function it_accepts_string_date_for_zodiac_sign(): void
    {
        $result = $this->service->getZodiacSign('1990-05-15');
        $this->assertIsString($result);
        $this->assertNotEmpty($result);
    }

    // ========================================
    // Lucky Numbers Tests
    // ========================================

    #[Test]
    public function it_returns_lucky_numbers_with_both_zodiac_and_life_path(): void
    {
        $numbers = $this->service->getLuckyNumbers('Baran', 5);

        $this->assertIsArray($numbers);
        $this->assertGreaterThanOrEqual(20, count($numbers));

        foreach ($numbers as $number) {
            $this->assertGreaterThanOrEqual(1, $number);
            $this->assertLessThanOrEqual(80, $number);
        }
    }

    #[Test]
    public function it_returns_lucky_numbers_with_only_zodiac(): void
    {
        $numbers = $this->service->getLuckyNumbers('Lew', null);

        $this->assertIsArray($numbers);
        $this->assertGreaterThanOrEqual(10, count($numbers));
    }

    #[Test]
    public function it_returns_minimum_20_numbers_when_not_enough(): void
    {
        $numbers = $this->service->getLuckyNumbers(null, null);
        $this->assertGreaterThanOrEqual(20, count($numbers));
    }

    #[Test]
    public function it_returns_unique_lucky_numbers(): void
    {
        $numbers = $this->service->getLuckyNumbers('Wodnik', 7);

        $unique = array_unique($numbers);
        $this->assertEquals(count($numbers), count($unique));
    }

    // ========================================
    // Astro Sets Tests
    // ========================================

    #[Test]
    public function it_generates_correct_count_of_astro_sets(): void
    {
        $user = new \App\Models\User([
            'birth_date' => Carbon::parse('1990-05-15'),
        ]);

        $sets = $this->service->generateAstroSets($user, 5);

        $this->assertCount(5, $sets);
    }

    #[Test]
    public function it_generates_sets_with_5_numbers_each(): void
    {
        $user = new \App\Models\User([
            'birth_date' => Carbon::parse('1990-05-15'),
        ]);

        $sets = $this->service->generateAstroSets($user, 3);

        foreach ($sets as $set) {
            $this->assertCount(5, $set);
            $this->assertTrue(is_array($set));
        }
    }

    #[Test]
    public function it_includes_life_path_number_in_sets_when_valid(): void
    {
        $user = new \App\Models\User([
            'birth_date' => Carbon::parse('1990-05-15'),
        ]);

        $lifePathNumber = $this->service->calculateLifePathNumber($user->birth_date);
        $sets = $this->service->generateAstroSets($user, 10);

        if ($lifePathNumber >= 1 && $lifePathNumber <= 80) {
            $foundInAtLeastOne = false;
            foreach ($sets as $set) {
                if (in_array($lifePathNumber, $set)) {
                    $foundInAtLeastOne = true;
                    break;
                }
            }
            $this->assertTrue($foundInAtLeastOne);
        }
    }
}
