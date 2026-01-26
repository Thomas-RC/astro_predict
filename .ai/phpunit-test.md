# Plan Testów Unit - PHPUnit dla Laravel

## 📋 Spis Treści
1. [Informacje Ogólne](#informacje-ogólne)
2. [Środowisko Testowe](#środowisko-testowe)
3. [Struktura Testów](#struktura-testów)
4. [Plan Implementacji](#plan-implementacji)
5. [Szczegółowe Specyfikacje Testów](#szczegółowe-specyfikacje-testów)
6. [Dobre Praktyki](#dobre-praktyki)

---

## Informacje Ogólne

### Technologie
- **Framework testowy:** PHPUnit 11.5.3
- **Framework aplikacji:** Laravel 12
- **PHP:** 8.2+
- **Baza danych testowa:** SQLite in-memory (`:memory:`)

### Cel
Pokrycie testami unit 70%+ krytycznej logiki biznesowej aplikacji "Asystent Gier Liczbowych".

### Zakres
- ✅ **Unit Tests:** Izolowane testy logiki biznesowej (bez DB, bez HTTP)
- ✅ **Mocki:** Używamy dla zewnętrznych zależności
- ❌ **Feature Tests:** Nie objęte tym planem (osobny dokument)
- ❌ **Integration Tests:** Nie objęte tym planem

### Szacowany czas realizacji
- **Łącznie:** ~31 godzin pracy
- **Faza 1 (Priorytet 1):** ~20h
- **Faza 2 (Priorytet 2):** ~11h

---

## Środowisko Testowe

### Konfiguracja PHPUnit

Plik `phpunit.xml` jest już skonfigurowany:
```xml
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
<env name="CACHE_STORE" value="array"/>
```

### Uruchamianie testów

```bash
# Wszystkie testy
php artisan test

# Tylko Unit tests
php artisan test --testsuite=Unit

# Konkretny test
php artisan test --filter=NumerologyServiceTest

# Z pokryciem kodu (wymaga Xdebug)
php artisan test --coverage

# Z szczegółowym outputem
php artisan test --verbose
```

### Struktura katalogów

```
tests/
├── Unit/
│   ├── Services/
│   │   ├── NumerologyServiceTest.php
│   │   ├── StatsEngineTest.php
│   │   └── PredictionOrchestratorTest.php
│   ├── DTOs/
│   │   └── MLPredictionResultTest.php
│   └── Models/
│       ├── UserTest.php
│       ├── PredictionSessionTest.php
│       └── CouponTest.php
└── Feature/
    └── (osobny plan)
```

---

## Plan Implementacji

### 🎯 FAZA 1: PRIORYTET KRYTYCZNY (Tydzień 1-2)

**Cel:** Pokryć krytyczną logikę biznesową wpływającą na generowanie kuponów.

| # | Moduł | Pliki | Testy | Czas | Status |
|---|-------|-------|-------|------|--------|
| 1 | NumerologyService | 1 | 30 | 8h | ⏳ TODO |
| 2 | MLPredictionResult | 1 | 10 | 3h | ⏳ TODO |
| 3 | PredictionOrchestrator::calculateAllocation | 1 | 8 | 4h | ⏳ TODO |
| 4 | StatsEngine | 1 | 12 | 5h | ⏳ TODO |

**Razem:** 60 testów, ~20h

---

### 🎯 FAZA 2: PRIORYTET WAŻNY (Tydzień 2)

**Cel:** Pokryć modele i metody biznesowe.

| # | Moduł | Pliki | Testy | Czas | Status |
|---|-------|-------|-------|------|--------|
| 5 | User Model | 1 | 8 | 4h | ⏳ TODO |
| 6 | PredictionSession Model | 1 | 8 | 4h | ⏳ TODO |
| 7 | Coupon Model | 1 | 10 | 3h | ⏳ TODO |

**Razem:** 26 testów, ~11h

---

## Szczegółowe Specyfikacje Testów

---

## 1️⃣ NumerologyServiceTest (PRIORYTET 1)

**Plik:** `tests/Unit/Services/NumerologyServiceTest.php`
**Testuje:** `app/Services/NumerologyService.php`
**Liczba testów:** 30
**Czas:** ~8h

### Setup

```php
<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Services\NumerologyService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class NumerologyServiceTest extends TestCase
{
    private NumerologyService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new NumerologyService();
    }
}
```

### Testy do implementacji

#### A. Life Path Number (10 testów)

```php
/** @test */
public function it_calculates_life_path_number_for_simple_date(): void
{
    // Arrange
    $birthDate = Carbon::parse('1990-05-15');

    // Act
    $result = $this->service->calculateLifePathNumber($birthDate);

    // Assert
    // 1+9+9+0 = 19 -> 1+9 = 10 -> 1+0 = 1 (day)
    // 0+5 = 5 (month)
    // 1+5 = 6 (day)
    // Sum: 1+5+6 = 12 -> 1+2 = 3
    $this->assertEquals(3, $result);
}

/** @test */
public function it_preserves_master_number_11(): void
{
    $birthDate = Carbon::parse('1992-11-29');
    $result = $this->service->calculateLifePathNumber($birthDate);
    $this->assertEquals(11, $result);
}

/** @test */
public function it_preserves_master_number_22(): void
{
    $birthDate = Carbon::parse('1984-07-22');
    $result = $this->service->calculateLifePathNumber($birthDate);
    $this->assertEquals(22, $result);
}

/** @test */
public function it_preserves_master_number_33(): void
{
    $birthDate = Carbon::parse('1987-09-15');
    $result = $this->service->calculateLifePathNumber($birthDate);
    $this->assertEquals(33, $result);
}

/** @test */
public function it_accepts_string_date_format(): void
{
    $result = $this->service->calculateLifePathNumber('1990-05-15');
    $this->assertIsInt($result);
    $this->assertGreaterThanOrEqual(1, $result);
}

/** @test */
public function it_returns_number_between_1_and_33(): void
{
    $dates = [
        '1980-01-01', '1995-12-31', '2000-06-15', '1975-03-20'
    ];

    foreach ($dates as $date) {
        $result = $this->service->calculateLifePathNumber($date);
        $this->assertGreaterThanOrEqual(1, $result);
        $this->assertLessThanOrEqual(33, $result);
    }
}

/** @test */
public function it_calculates_life_path_number_1(): void
{
    // Specific date that results in 1
    $birthDate = Carbon::parse('1990-01-10');
    $result = $this->service->calculateLifePathNumber($birthDate);
    $this->assertEquals(1, $result);
}

/** @test */
public function it_calculates_life_path_number_9(): void
{
    // Specific date that results in 9
    $birthDate = Carbon::parse('1989-09-18');
    $result = $this->service->calculateLifePathNumber($birthDate);
    $this->assertEquals(9, $result);
}

/** @test */
public function it_handles_leap_year_dates(): void
{
    $birthDate = Carbon::parse('2000-02-29');
    $result = $this->service->calculateLifePathNumber($birthDate);
    $this->assertIsInt($result);
}

/** @test */
public function it_is_deterministic_for_same_date(): void
{
    $date = '1990-05-15';
    $result1 = $this->service->calculateLifePathNumber($date);
    $result2 = $this->service->calculateLifePathNumber($date);

    $this->assertEquals($result1, $result2);
}
```

#### B. Zodiac Sign (13 testów)

```php
/** @test */
public function it_calculates_zodiac_sign_aries(): void
{
    $this->assertEquals('Baran', $this->service->getZodiacSign('1990-03-21'));
    $this->assertEquals('Baran', $this->service->getZodiacSign('1990-04-19'));
}

/** @test */
public function it_calculates_zodiac_sign_taurus(): void
{
    $this->assertEquals('Byk', $this->service->getZodiacSign('1990-04-20'));
    $this->assertEquals('Byk', $this->service->getZodiacSign('1990-05-20'));
}

/** @test */
public function it_calculates_zodiac_sign_gemini(): void
{
    $this->assertEquals('Bliźnięta', $this->service->getZodiacSign('1990-05-21'));
    $this->assertEquals('Bliźnięta', $this->service->getZodiacSign('1990-06-20'));
}

/** @test */
public function it_calculates_zodiac_sign_cancer(): void
{
    $this->assertEquals('Rak', $this->service->getZodiacSign('1990-06-21'));
    $this->assertEquals('Rak', $this->service->getZodiacSign('1990-07-22'));
}

/** @test */
public function it_calculates_zodiac_sign_leo(): void
{
    $this->assertEquals('Lew', $this->service->getZodiacSign('1990-07-23'));
    $this->assertEquals('Lew', $this->service->getZodiacSign('1990-08-22'));
}

/** @test */
public function it_calculates_zodiac_sign_virgo(): void
{
    $this->assertEquals('Panna', $this->service->getZodiacSign('1990-08-23'));
    $this->assertEquals('Panna', $this->service->getZodiacSign('1990-09-22'));
}

/** @test */
public function it_calculates_zodiac_sign_libra(): void
{
    $this->assertEquals('Waga', $this->service->getZodiacSign('1990-09-23'));
    $this->assertEquals('Waga', $this->service->getZodiacSign('1990-10-22'));
}

/** @test */
public function it_calculates_zodiac_sign_scorpio(): void
{
    $this->assertEquals('Skorpion', $this->service->getZodiacSign('1990-10-23'));
    $this->assertEquals('Skorpion', $this->service->getZodiacSign('1990-11-21'));
}

/** @test */
public function it_calculates_zodiac_sign_sagittarius(): void
{
    $this->assertEquals('Strzelec', $this->service->getZodiacSign('1990-11-22'));
    $this->assertEquals('Strzelec', $this->service->getZodiacSign('1990-12-21'));
}

/** @test */
public function it_calculates_zodiac_sign_capricorn(): void
{
    $this->assertEquals('Koziorożec', $this->service->getZodiacSign('1990-12-22'));
    $this->assertEquals('Koziorożec', $this->service->getZodiacSign('1991-01-19'));
}

/** @test */
public function it_calculates_zodiac_sign_aquarius(): void
{
    $this->assertEquals('Wodnik', $this->service->getZodiacSign('1990-01-20'));
    $this->assertEquals('Wodnik', $this->service->getZodiacSign('1990-02-18'));
}

/** @test */
public function it_calculates_zodiac_sign_pisces(): void
{
    $this->assertEquals('Ryby', $this->service->getZodiacSign('1990-02-19'));
    $this->assertEquals('Ryby', $this->service->getZodiacSign('1990-03-20'));
}

/** @test */
public function it_accepts_string_date_for_zodiac_sign(): void
{
    $result = $this->service->getZodiacSign('1990-05-15');
    $this->assertIsString($result);
    $this->assertNotEmpty($result);
}
```

#### C. Lucky Numbers (4 testy)

```php
/** @test */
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

/** @test */
public function it_returns_lucky_numbers_with_only_zodiac(): void
{
    $numbers = $this->service->getLuckyNumbers('Lew', null);

    $this->assertIsArray($numbers);
    $this->assertGreaterThanOrEqual(10, count($numbers));
}

/** @test */
public function it_returns_minimum_20_numbers_when_not_enough(): void
{
    $numbers = $this->service->getLuckyNumbers(null, null);

    $this->assertGreaterThanOrEqual(20, count($numbers));
}

/** @test */
public function it_returns_unique_lucky_numbers(): void
{
    $numbers = $this->service->getLuckyNumbers('Wodnik', 7);

    $unique = array_unique($numbers);
    $this->assertEquals(count($numbers), count($unique));
}
```

#### D. Generate Astro Sets (3 testy)

```php
/** @test */
public function it_generates_correct_count_of_astro_sets(): void
{
    $user = new User([
        'birth_date' => Carbon::parse('1990-05-15')
    ]);

    $sets = $this->service->generateAstroSets($user, 5);

    $this->assertCount(5, $sets);
}

/** @test */
public function it_generates_sets_with_5_numbers_each(): void
{
    $user = new User([
        'birth_date' => Carbon::parse('1990-05-15')
    ]);

    $sets = $this->service->generateAstroSets($user, 3);

    foreach ($sets as $set) {
        $this->assertCount(5, $set);
        $this->assertTrue(is_array($set));
    }
}

/** @test */
public function it_includes_life_path_number_in_sets_when_valid(): void
{
    $user = new User([
        'birth_date' => Carbon::parse('1990-05-15')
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
```

---

## 2️⃣ MLPredictionResultTest (PRIORYTET 1)

**Plik:** `tests/Unit/DTOs/MLPredictionResultTest.php`
**Testuje:** `app/DTOs/MLPredictionResult.php`
**Liczba testów:** 10
**Czas:** ~3h

```php
<?php

namespace Tests\Unit\DTOs;

use App\DTOs\MLPredictionResult;
use PHPUnit\Framework\TestCase;

class MLPredictionResultTest extends TestCase
{
    /** @test */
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

    /** @test */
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

    /** @test */
    public function it_returns_top_20_numbers_by_default(): void
    {
        $scores = array_fill(0, 80, 0.1);
        $result = new MLPredictionResult($scores, 100.0);

        $topNumbers = $result->getTopNumbers();

        $this->assertCount(20, $topNumbers);
    }

    /** @test */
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

    /** @test */
    public function it_calculates_average_confidence_correctly(): void
    {
        $scores = array_fill(0, 80, 0.0);
        $scores[0] = 0.5;  // Number 1
        $scores[1] = 0.7;  // Number 2
        $scores[2] = 0.9;  // Number 3

        $result = new MLPredictionResult($scores, 100.0);

        $avgConfidence = $result->getAverageConfidence([1, 2, 3]);

        $this->assertEquals(0.7, $avgConfidence); // (0.5 + 0.7 + 0.9) / 3
    }

    /** @test */
    public function it_returns_zero_confidence_for_empty_array(): void
    {
        $scores = array_fill(0, 80, 0.5);
        $result = new MLPredictionResult($scores, 100.0);

        $avgConfidence = $result->getAverageConfidence([]);

        $this->assertEquals(0.0, $avgConfidence);
    }

    /** @test */
    public function it_handles_missing_numbers_in_confidence_calculation(): void
    {
        $scores = array_fill(0, 80, 0.5);
        $result = new MLPredictionResult($scores, 100.0);

        // Number 100 doesn't exist (1-80 range)
        $avgConfidence = $result->getAverageConfidence([1, 100]);

        // Should only count valid numbers
        $this->assertIsFloat($avgConfidence);
    }

    /** @test */
    public function it_stores_scores_as_readonly(): void
    {
        $scores = array_fill(0, 80, 0.5);
        $result = new MLPredictionResult($scores, 100.0);

        $this->expectException(\Error::class);
        $result->scores = []; // Readonly property
    }

    /** @test */
    public function it_stores_inference_time_as_readonly(): void
    {
        $scores = array_fill(0, 80, 0.5);
        $result = new MLPredictionResult($scores, 100.0);

        $this->expectException(\Error::class);
        $result->inferenceTimeMs = 200.0; // Readonly property
    }

    /** @test */
    public function it_handles_all_80_numbers(): void
    {
        $scores = array_fill(0, 80, 0.5);
        $result = new MLPredictionResult($scores, 100.0);

        $allNumbers = $result->getTopNumbers(80);

        $this->assertCount(80, $allNumbers);
        $this->assertEquals(1, min($allNumbers));
        $this->assertEquals(80, max($allNumbers));
    }
}
```

---

## 3️⃣ PredictionOrchestratorTest (PRIORYTET 1)

**Plik:** `tests/Unit/Services/PredictionOrchestratorTest.php`
**Testuje:** `app/Services/PredictionOrchestrator.php::calculateAllocation()`
**Liczba testów:** 8
**Czas:** ~4h

**UWAGA:** To testowanie metody prywatnej - użyj ReflectionClass.

```php
<?php

namespace Tests\Unit\Services;

use App\Services\PredictionOrchestrator;
use App\Services\RustMLService;
use App\Services\StatsEngine;
use App\Services\NumerologyService;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class PredictionOrchestratorTest extends TestCase
{
    private PredictionOrchestrator $orchestrator;

    protected function setUp(): void
    {
        parent::setUp();

        $mlService = $this->createMock(RustMLService::class);
        $statsEngine = $this->createMock(StatsEngine::class);
        $numerologyService = $this->createMock(NumerologyService::class);

        $this->orchestrator = new PredictionOrchestrator(
            $mlService,
            $statsEngine,
            $numerologyService
        );
    }

    private function invokeCalculateAllocation(float $budget, bool $hasVertexAi): array
    {
        $reflection = new ReflectionClass($this->orchestrator);
        $method = $reflection->getMethod('calculateAllocation');
        $method->setAccessible(true);

        return $method->invoke($this->orchestrator, $budget, $hasVertexAi);
    }

    /** @test */
    public function it_allocates_coupons_with_vertex_ai_enabled(): void
    {
        $budget = 25.0; // 10 coupons at 2.50 PLN each
        $allocation = $this->invokeCalculateAllocation($budget, true);

        $this->assertArrayHasKey('core', $allocation);
        $this->assertArrayHasKey('shadow', $allocation);
        $this->assertArrayHasKey('astro', $allocation);

        // Core should have coupons
        $this->assertGreaterThan(0, $allocation['core']);
        $this->assertGreaterThan(0, $allocation['shadow']);
        $this->assertGreaterThan(0, $allocation['astro']);
    }

    /** @test */
    public function it_allocates_coupons_without_vertex_ai(): void
    {
        $budget = 25.0;
        $allocation = $this->invokeCalculateAllocation($budget, false);

        // Core should be 0 without VertexAI
        $this->assertEquals(0, $allocation['core']);

        // Shadow and Astro should split the budget
        $this->assertGreaterThan(0, $allocation['shadow']);
        $this->assertGreaterThan(0, $allocation['astro']);
    }

    /** @test */
    public function it_allocates_correct_total_coupons(): void
    {
        $budget = 25.0; // 10 coupons
        $expectedTotal = 10;

        $allocation = $this->invokeCalculateAllocation($budget, true);
        $actualTotal = array_sum($allocation);

        $this->assertEquals($expectedTotal, $actualTotal);
    }

    /** @test */
    public function it_handles_minimal_budget(): void
    {
        $budget = 2.50; // 1 coupon
        $allocation = $this->invokeCalculateAllocation($budget, true);

        $this->assertEquals(1, array_sum($allocation));

        // At least one strategy should have 1 coupon
        $this->assertContains(1, $allocation);
    }

    /** @test */
    public function it_rounds_down_partial_coupons(): void
    {
        $budget = 6.0; // 2.4 coupons -> floor to 2
        $allocation = $this->invokeCalculateAllocation($budget, true);

        $this->assertEquals(2, array_sum($allocation));
    }

    /** @test */
    public function it_never_returns_zero_for_available_strategies_with_vertex(): void
    {
        $budget = 10.0; // 4 coupons
        $allocation = $this->invokeCalculateAllocation($budget, true);

        $this->assertGreaterThan(0, $allocation['core']);
        $this->assertGreaterThan(0, $allocation['shadow']);
        $this->assertGreaterThan(0, $allocation['astro']);
    }

    /** @test */
    public function it_never_returns_zero_for_shadow_and_astro_without_vertex(): void
    {
        $budget = 10.0; // 4 coupons
        $allocation = $this->invokeCalculateAllocation($budget, false);

        $this->assertEquals(0, $allocation['core']);
        $this->assertGreaterThan(0, $allocation['shadow']);
        $this->assertGreaterThan(0, $allocation['astro']);
    }

    /** @test */
    public function it_maintains_approximate_ratio_with_vertex_ai(): void
    {
        $budget = 50.0; // 20 coupons
        $allocation = $this->invokeCalculateAllocation($budget, true);

        $total = array_sum($allocation);

        // Core should be ~20% (±2)
        $corePercentage = $allocation['core'] / $total;
        $this->assertGreaterThanOrEqual(0.15, $corePercentage);
        $this->assertLessThanOrEqual(0.25, $corePercentage);

        // Shadow should be ~30% (±3)
        $shadowPercentage = $allocation['shadow'] / $total;
        $this->assertGreaterThanOrEqual(0.25, $shadowPercentage);
        $this->assertLessThanOrEqual(0.35, $shadowPercentage);

        // Astro should be ~50% (±5)
        $astroPercentage = $allocation['astro'] / $total;
        $this->assertGreaterThanOrEqual(0.45, $astroPercentage);
        $this->assertLessThanOrEqual(0.55, $astroPercentage);
    }
}
```

---

## 4️⃣ StatsEngineTest (PRIORYTET 1)

**Plik:** `tests/Unit/Services/StatsEngineTest.php`
**Testuje:** `app/Services/StatsEngine.php`
**Liczba testów:** 12
**Czas:** ~5h

**UWAGA:** Wymaga mockowania DB dla metod używających Draw model.

```php
<?php

namespace Tests\Unit\Services;

use App\Services\StatsEngine;
use App\Models\Draw;
use Illuminate\Support\Collection;
use Mockery;
use Tests\TestCase;

class StatsEngineTest extends TestCase
{
    private StatsEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new StatsEngine();
    }

    /** @test */
    public function it_returns_cold_numbers_in_correct_count(): void
    {
        // Mock Draw model
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
            (object)['numbers' => [1, 2, 3, 6, 7]],
        ]);

        Draw::shouldReceive('query')->andReturnSelf();
        Draw::shouldReceive('where')->andReturnSelf();
        Draw::shouldReceive('get')->andReturn($draws);

        $coldNumbers = $this->engine->getColdNumbers(20);

        $this->assertCount(20, $coldNumbers);
    }

    /** @test */
    public function it_returns_hot_numbers_in_correct_count(): void
    {
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
            (object)['numbers' => [1, 2, 3, 6, 7]],
        ]);

        Draw::shouldReceive('query')->andReturnSelf();
        Draw::shouldReceive('where')->andReturnSelf();
        Draw::shouldReceive('get')->andReturn($draws);

        $hotNumbers = $this->engine->getHotNumbers(20);

        $this->assertCount(20, $hotNumbers);
    }

    /** @test */
    public function it_generates_shadow_sets_with_correct_count(): void
    {
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
        ]);

        Draw::shouldReceive('query')->andReturnSelf();
        Draw::shouldReceive('where')->andReturnSelf();
        Draw::shouldReceive('get')->andReturn($draws);

        $sets = $this->engine->generateShadowSets(5);

        $this->assertCount(5, $sets);
    }

    /** @test */
    public function it_generates_shadow_sets_with_5_numbers_each(): void
    {
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
        ]);

        Draw::shouldReceive('query')->andReturnSelf();
        Draw::shouldReceive('where')->andReturnSelf();
        Draw::shouldReceive('get')->andReturn($draws);

        $sets = $this->engine->generateShadowSets(3);

        foreach ($sets as $set) {
            $this->assertCount(5, $set);
        }
    }

    /** @test */
    public function it_returns_numbers_in_valid_range(): void
    {
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
        ]);

        Draw::shouldReceive('query')->andReturnSelf();
        Draw::shouldReceive('where')->andReturnSelf();
        Draw::shouldReceive('get')->andReturn($draws);

        $coldNumbers = $this->engine->getColdNumbers(20);

        foreach ($coldNumbers as $number) {
            $this->assertGreaterThanOrEqual(1, $number);
            $this->assertLessThanOrEqual(80, $number);
        }
    }

    /** @test */
    public function it_identifies_hot_numbers_as_most_frequent(): void
    {
        // Number 1 appears 3 times (hottest)
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
            (object)['numbers' => [1, 6, 7, 8, 9]],
            (object)['numbers' => [1, 10, 11, 12, 13]],
        ]);

        Draw::shouldReceive('query')->andReturnSelf();
        Draw::shouldReceive('where')->andReturnSelf();
        Draw::shouldReceive('get')->andReturn($draws);

        $hotNumbers = $this->engine->getHotNumbers(5);

        // Number 1 should be in hot numbers
        $this->assertContains(1, $hotNumbers);
    }

    /** @test */
    public function it_initializes_all_80_numbers_in_frequency(): void
    {
        $draws = collect([]);

        Draw::shouldReceive('query')->andReturnSelf();
        Draw::shouldReceive('where')->andReturnSelf();
        Draw::shouldReceive('get')->andReturn($draws);

        $frequency = $this->engine->getNumberFrequency();

        $this->assertCount(80, $frequency);

        for ($i = 1; $i <= 80; $i++) {
            $this->assertArrayHasKey($i, $frequency);
        }
    }

    /** @test */
    public function it_calculates_frequency_correctly(): void
    {
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
            (object)['numbers' => [1, 2, 6, 7, 8]],
        ]);

        Draw::shouldReceive('query')->andReturnSelf();
        Draw::shouldReceive('where')->andReturnSelf();
        Draw::shouldReceive('get')->andReturn($draws);

        $frequency = $this->engine->getNumberFrequency();

        $this->assertEquals(2, $frequency[1]); // Appears 2 times
        $this->assertEquals(2, $frequency[2]); // Appears 2 times
        $this->assertEquals(1, $frequency[3]); // Appears 1 time
        $this->assertEquals(0, $frequency[80]); // Never appears
    }

    /** @test */
    public function it_analyzes_draw_numbers_correctly(): void
    {
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
            (object)['numbers' => [1, 2, 3, 4, 5]],
        ]);

        Draw::shouldReceive('query')->andReturnSelf();
        Draw::shouldReceive('where')->andReturnSelf();
        Draw::shouldReceive('get')->andReturn($draws);

        $analysis = $this->engine->analyzeDrawNumbers([1, 2, 3, 4, 5]);

        $this->assertArrayHasKey('hot_numbers', $analysis);
        $this->assertArrayHasKey('cold_numbers', $analysis);
        $this->assertArrayHasKey('avg_sum', $analysis);
        $this->assertArrayHasKey('actual_sum', $analysis);

        $this->assertEquals(15, $analysis['actual_sum']); // 1+2+3+4+5
    }

    /** @test */
    public function it_returns_sorted_sets(): void
    {
        $draws = collect([
            (object)['numbers' => [1, 2, 3, 4, 5]],
        ]);

        Draw::shouldReceive('query')->andReturnSelf();
        Draw::shouldReceive('where')->andReturnSelf();
        Draw::shouldReceive('get')->andReturn($draws);

        $sets = $this->engine->generateShadowSets(3);

        foreach ($sets as $set) {
            $sorted = $set;
            sort($sorted);
            $this->assertEquals($sorted, $set);
        }
    }

    /** @test */
    public function it_handles_empty_draws_gracefully(): void
    {
        $draws = collect([]);

        Draw::shouldReceive('query')->andReturnSelf();
        Draw::shouldReceive('where')->andReturnSelf();
        Draw::shouldReceive('get')->andReturn($draws);

        $frequency = $this->engine->getNumberFrequency();

        // All frequencies should be 0
        foreach ($frequency as $freq) {
            $this->assertEquals(0, $freq);
        }
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
```

---

## 5️⃣ UserTest (PRIORYTET 2)

**Plik:** `tests/Unit/Models/UserTest.php`
**Testuje:** `app/Models/User.php`
**Liczba testów:** 8
**Czas:** ~4h

```php
<?php

namespace Tests\Unit\Models;

use App\Models\User;
use App\Models\VertexAiConfig;
use App\Services\NumerologyService;
use Carbon\Carbon;
use Tests\TestCase;

class UserTest extends TestCase
{
    /** @test */
    public function it_calculates_zodiac_sign_from_birth_date(): void
    {
        $user = new User(['birth_date' => Carbon::parse('1990-05-15')]);

        $this->assertEquals('Byk', $user->zodiac_sign);
    }

    /** @test */
    public function it_returns_null_zodiac_sign_when_birth_date_is_null(): void
    {
        $user = new User(['birth_date' => null]);

        $this->assertNull($user->zodiac_sign);
    }

    /** @test */
    public function it_calculates_life_path_number_from_birth_date(): void
    {
        $user = new User(['birth_date' => Carbon::parse('1990-05-15')]);

        $lifePathNumber = $user->life_path_number;

        $this->assertIsInt($lifePathNumber);
        $this->assertGreaterThanOrEqual(1, $lifePathNumber);
        $this->assertLessThanOrEqual(33, $lifePathNumber);
    }

    /** @test */
    public function it_returns_null_life_path_number_when_birth_date_is_null(): void
    {
        $user = new User(['birth_date' => null]);

        $this->assertNull($user->life_path_number);
    }

    /** @test */
    public function zodiac_sign_matches_numerology_service(): void
    {
        $birthDate = Carbon::parse('1990-05-15');
        $user = new User(['birth_date' => $birthDate]);

        $service = new NumerologyService();
        $expected = $service->getZodiacSign($birthDate);

        $this->assertEquals($expected, $user->zodiac_sign);
    }

    /** @test */
    public function life_path_number_matches_numerology_service(): void
    {
        $birthDate = Carbon::parse('1990-05-15');
        $user = new User(['birth_date' => $birthDate]);

        $service = new NumerologyService();
        $expected = $service->calculateLifePathNumber($birthDate);

        $this->assertEquals($expected, $user->life_path_number);
    }

    /** @test */
    public function it_returns_true_when_vertex_ai_is_configured(): void
    {
        $user = new User();
        $user->setRelation('vertexAiConfig', new VertexAiConfig([
            'enabled' => true,
            'service_account_key_encrypted' => 'encrypted_key'
        ]));

        $this->assertTrue($user->hasVertexAiConfigured());
    }

    /** @test */
    public function it_returns_false_when_vertex_ai_is_not_configured(): void
    {
        $user = new User();
        $user->setRelation('vertexAiConfig', null);

        $this->assertFalse($user->hasVertexAiConfigured());
    }
}
```

---

## 6️⃣ PredictionSessionTest (PRIORYTET 2)

**Plik:** `tests/Unit/Models/PredictionSessionTest.php`
**Testuje:** `app/Models/PredictionSession.php`
**Liczba testów:** 8
**Czas:** ~4h

```php
<?php

namespace Tests\Unit\Models;

use App\Models\PredictionSession;
use App\Models\Coupon;
use Carbon\Carbon;
use Tests\TestCase;

class PredictionSessionTest extends TestCase
{
    /** @test */
    public function it_generates_consistent_prompt_hash(): void
    {
        $session = new PredictionSession([
            'dream_text' => 'Test dream',
            'target_draw_date' => Carbon::parse('2024-01-01'),
            'target_time_slot' => 'afternoon'
        ]);

        $hash1 = $session->generatePromptHash();
        $hash2 = $session->generatePromptHash();

        $this->assertEquals($hash1, $hash2);
    }

    /** @test */
    public function it_generates_different_hash_for_different_dream_text(): void
    {
        $session1 = new PredictionSession([
            'dream_text' => 'Dream A',
            'target_draw_date' => Carbon::parse('2024-01-01'),
            'target_time_slot' => 'afternoon'
        ]);

        $session2 = new PredictionSession([
            'dream_text' => 'Dream B',
            'target_draw_date' => Carbon::parse('2024-01-01'),
            'target_time_slot' => 'afternoon'
        ]);

        $this->assertNotEquals(
            $session1->generatePromptHash(),
            $session2->generatePromptHash()
        );
    }

    /** @test */
    public function it_generates_different_hash_for_different_date(): void
    {
        $session1 = new PredictionSession([
            'dream_text' => 'Test dream',
            'target_draw_date' => Carbon::parse('2024-01-01'),
            'target_time_slot' => 'afternoon'
        ]);

        $session2 = new PredictionSession([
            'dream_text' => 'Test dream',
            'target_draw_date' => Carbon::parse('2024-01-02'),
            'target_time_slot' => 'afternoon'
        ]);

        $this->assertNotEquals(
            $session1->generatePromptHash(),
            $session2->generatePromptHash()
        );
    }

    /** @test */
    public function it_generates_different_hash_for_different_time_slot(): void
    {
        $session1 = new PredictionSession([
            'dream_text' => 'Test dream',
            'target_draw_date' => Carbon::parse('2024-01-01'),
            'target_time_slot' => 'afternoon'
        ]);

        $session2 = new PredictionSession([
            'dream_text' => 'Test dream',
            'target_draw_date' => Carbon::parse('2024-01-01'),
            'target_time_slot' => 'evening'
        ]);

        $this->assertNotEquals(
            $session1->generatePromptHash(),
            $session2->generatePromptHash()
        );
    }

    /** @test */
    public function it_returns_false_for_is_verified_when_no_coupons_verified(): void
    {
        $session = PredictionSession::factory()->create();

        $this->assertFalse($session->isVerified());
    }

    /** @test */
    public function it_returns_true_for_is_verified_when_coupons_verified(): void
    {
        $session = PredictionSession::factory()->create();
        Coupon::factory()->create([
            'prediction_session_id' => $session->id,
            'verified_at' => now()
        ]);

        $this->assertTrue($session->isVerified());
    }

    /** @test */
    public function it_can_be_edited_before_verification(): void
    {
        $session = PredictionSession::factory()->create();

        $this->assertTrue($session->canBeEdited());
    }

    /** @test */
    public function it_cannot_be_edited_after_verification(): void
    {
        $session = PredictionSession::factory()->create();
        Coupon::factory()->create([
            'prediction_session_id' => $session->id,
            'verified_at' => now()
        ]);

        $this->assertFalse($session->canBeEdited());
    }
}
```

---

## 7️⃣ CouponTest (PRIORYTET 2)

**Plik:** `tests/Unit/Models/CouponTest.php`
**Testuje:** `app/Models/Coupon.php`
**Liczba testów:** 10
**Czas:** ~3h

```php
<?php

namespace Tests\Unit\Models;

use App\Models\Coupon;
use App\Models\PredictionSession;
use Carbon\Carbon;
use Tests\TestCase;

class CouponTest extends TestCase
{
    /** @test */
    public function it_returns_true_when_coupon_is_pending(): void
    {
        $coupon = new Coupon(['status' => Coupon::STATUS_PENDING]);

        $this->assertTrue($coupon->isPending());
    }

    /** @test */
    public function it_returns_false_when_coupon_is_not_pending(): void
    {
        $coupon = new Coupon(['status' => Coupon::STATUS_HIT_3]);

        $this->assertFalse($coupon->isPending());
    }

    /** @test */
    public function it_returns_true_when_coupon_is_hit(): void
    {
        $hit3 = new Coupon(['status' => Coupon::STATUS_HIT_3]);
        $hit4 = new Coupon(['status' => Coupon::STATUS_HIT_4]);
        $hit5 = new Coupon(['status' => Coupon::STATUS_HIT_5]);

        $this->assertTrue($hit3->isHit());
        $this->assertTrue($hit4->isHit());
        $this->assertTrue($hit5->isHit());
    }

    /** @test */
    public function it_returns_false_when_coupon_is_not_hit(): void
    {
        $pending = new Coupon(['status' => Coupon::STATUS_PENDING]);
        $lost = new Coupon(['status' => Coupon::STATUS_LOST]);

        $this->assertFalse($pending->isHit());
        $this->assertFalse($lost->isHit());
    }

    /** @test */
    public function it_verifies_coupon_with_5_matches(): void
    {
        $coupon = Coupon::factory()->make([
            'numbers' => [1, 2, 3, 4, 5],
            'status' => Coupon::STATUS_PENDING
        ]);

        $drawnNumbers = [1, 2, 3, 4, 5];
        $coupon->verify($drawnNumbers);

        $this->assertEquals(Coupon::STATUS_HIT_5, $coupon->status);
        $this->assertNotNull($coupon->verified_at);
    }

    /** @test */
    public function it_verifies_coupon_with_4_matches(): void
    {
        $coupon = Coupon::factory()->make([
            'numbers' => [1, 2, 3, 4, 5],
            'status' => Coupon::STATUS_PENDING
        ]);

        $drawnNumbers = [1, 2, 3, 4, 80]; // 4 matches
        $coupon->verify($drawnNumbers);

        $this->assertEquals(Coupon::STATUS_HIT_4, $coupon->status);
    }

    /** @test */
    public function it_verifies_coupon_with_3_matches(): void
    {
        $coupon = Coupon::factory()->make([
            'numbers' => [1, 2, 3, 4, 5],
            'status' => Coupon::STATUS_PENDING
        ]);

        $drawnNumbers = [1, 2, 3, 79, 80]; // 3 matches
        $coupon->verify($drawnNumbers);

        $this->assertEquals(Coupon::STATUS_HIT_3, $coupon->status);
    }

    /** @test */
    public function it_verifies_coupon_as_lost_with_less_than_3_matches(): void
    {
        $coupon = Coupon::factory()->make([
            'numbers' => [1, 2, 3, 4, 5],
            'status' => Coupon::STATUS_PENDING
        ]);

        $drawnNumbers = [1, 2, 78, 79, 80]; // 2 matches
        $coupon->verify($drawnNumbers);

        $this->assertEquals(Coupon::STATUS_LOST, $coupon->status);
    }

    /** @test */
    public function it_verifies_coupon_as_lost_with_zero_matches(): void
    {
        $coupon = Coupon::factory()->make([
            'numbers' => [1, 2, 3, 4, 5],
            'status' => Coupon::STATUS_PENDING
        ]);

        $drawnNumbers = [76, 77, 78, 79, 80]; // 0 matches
        $coupon->verify($drawnNumbers);

        $this->assertEquals(Coupon::STATUS_LOST, $coupon->status);
    }

    /** @test */
    public function it_sets_verified_at_timestamp_when_verifying(): void
    {
        $coupon = Coupon::factory()->make([
            'numbers' => [1, 2, 3, 4, 5],
            'status' => Coupon::STATUS_PENDING,
            'verified_at' => null
        ]);

        $drawnNumbers = [1, 2, 3, 4, 5];
        $coupon->verify($drawnNumbers);

        $this->assertInstanceOf(Carbon::class, $coupon->verified_at);
    }
}
```

---

## Dobre Praktyki

### 1. Nazewnictwo Testów

✅ **DOBRZE:**
```php
/** @test */
public function it_calculates_life_path_number_for_simple_date(): void
```

❌ **ŹLE:**
```php
public function testLifePathNumber(): void
```

### 2. Arrange-Act-Assert Pattern

```php
/** @test */
public function it_returns_top_numbers(): void
{
    // Arrange
    $scores = array_fill(0, 80, 0.1);
    $result = new MLPredictionResult($scores, 100.0);

    // Act
    $topNumbers = $result->getTopNumbers(5);

    // Assert
    $this->assertCount(5, $topNumbers);
}
```

### 3. Izolacja Testów

- Każdy test musi być niezależny
- Używaj `setUp()` do inicjalizacji
- Używaj `tearDown()` do cleanup (zwłaszcza Mockery)

### 4. Mockowanie

```php
// Mock zewnętrznych serwisów
$mlService = $this->createMock(RustMLService::class);
$mlService->method('predict')->willReturn($mockResult);
```

### 5. Data Providers (opcjonalnie)

```php
/**
 * @test
 * @dataProvider zodiacSignProvider
 */
public function it_calculates_zodiac_signs(string $date, string $expected): void
{
    $result = $this->service->getZodiacSign($date);
    $this->assertEquals($expected, $result);
}

public function zodiacSignProvider(): array
{
    return [
        ['1990-03-21', 'Baran'],
        ['1990-04-20', 'Byk'],
        // ... więcej przypadków
    ];
}
```

### 6. Coverage

Uruchom testy z coverage po każdej fazie:

```bash
php artisan test --coverage --min=70
```

---

## Checkista dla Testera

### Przed rozpoczęciem
- [ ] Zapoznaj się z kodem produkcyjnym
- [ ] Zrozum business logic każdego modułu
- [ ] Skonfiguruj środowisko testowe
- [ ] Uruchom istniejące testy (jeśli są)

### Podczas implementacji
- [ ] Każdy test ma jasną nazwę opisującą zachowanie
- [ ] Testy są izolowane (nie zależą od siebie)
- [ ] Używasz mocków dla zależności zewnętrznych
- [ ] Testujesz edge cases (null, empty, granice)
- [ ] Kod testowy jest czytelny

### Po implementacji fazy
- [ ] Wszystkie testy przechodzą (green)
- [ ] Coverage dla modułu ≥80%
- [ ] Dokumentacja testów aktualna
- [ ] Code review z zespołem
- [ ] Commit z opisem "test: add unit tests for [module]"

---

## Harmonogram (2 tygodnie)

### Tydzień 1 - FAZA 1 (Priorytet Krytyczny)
- **Dzień 1-2:** NumerologyServiceTest (30 testów) - ~8h
- **Dzień 3:** MLPredictionResultTest (10 testów) - ~3h
- **Dzień 4:** PredictionOrchestratorTest (8 testów) - ~4h
- **Dzień 5:** StatsEngineTest część 1 (6 testów) - ~2.5h

### Tydzień 2 - FAZA 1 dokończenie + FAZA 2
- **Dzień 1:** StatsEngineTest część 2 (6 testów) - ~2.5h
- **Dzień 2:** UserTest (8 testów) - ~4h
- **Dzień 3:** PredictionSessionTest (8 testów) - ~4h
- **Dzień 4:** CouponTest (10 testów) - ~3h
- **Dzień 5:** Review + Coverage Report + Dokumentacja

---

## Metryki Sukcesu

- ✅ **86 unit testów** zaimplementowanych (60 Faza 1 + 26 Faza 2)
- ✅ **Coverage ≥70%** dla krytycznej logiki biznesowej
- ✅ **0 flaky tests** (niestabilnych testów)
- ✅ **Czas wykonania <20s** dla wszystkich unit testów
- ✅ **100% testów green** w CI/CD

---

## Kontakt i Support

W razie pytań lub problemów:
1. Sprawdź dokumentację PHPUnit: https://phpunit.de
2. Sprawdź dokumentację Laravel Testing: https://laravel.com/docs/testing
3. Skonsultuj z team lead

---

**Data utworzenia:** 2026-01-26
**Wersja:** 1.0
**Autor:** Plan przygotowany dla zespołu 10xdevs
