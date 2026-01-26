# Plan Wdrożenia Testów Unit - Przewodnik dla Programisty

## Informacje Wstępne

**Cel:** Implementacja 86 testów unit pokrywających krytyczną logikę biznesową aplikacji
**Framework:** PHPUnit 11.5.3 + Laravel 12
**Format pracy:** 3 kroki → podsumowanie
**Czas realizacji:** 2 tygodnie

---

## 🚀 FAZA 1: PRIORYTET KRYTYCZNY

### Blok 1: Przygotowanie środowiska (Dzień 1 - Poranek)

#### Krok 1: Weryfikacja konfiguracji PHPUnit
```bash
# Sprawdź czy phpunit.xml jest poprawnie skonfigurowany
cat phpunit.xml | grep -A 3 "env name"

# Upewnij się że masz:
# - DB_CONNECTION = sqlite
# - DB_DATABASE = :memory:
# - CACHE_STORE = array
```

#### Krok 2: Uruchom istniejące testy (jeśli są)
```bash
# Test czy środowisko działa
php artisan test

# Sprawdź coverage (wymaga Xdebug)
php artisan test --coverage
```

#### Krok 3: Utwórz strukturę katalogów dla testów
```bash
# Utwórz katalogi dla testów Unit
mkdir -p tests/Unit/Services
mkdir -p tests/Unit/DTOs
mkdir -p tests/Unit/Models
```

**📋 Podsumowanie Bloku 1:**
- ✅ PHPUnit skonfigurowany i działający
- ✅ Istniejące testy przechodzą (lub nie ma jeszcze testów)
- ✅ Struktura katalogów gotowa
- ✅ Możesz uruchomić `php artisan test` bez błędów

---

### Blok 2: NumerologyServiceTest - Life Path Number (Dzień 1 - Popołudnie)

#### Krok 4: Utwórz szkielet testu NumerologyService
```bash
# Utwórz plik testowy
touch tests/Unit/Services/NumerologyServiceTest.php
```

```php
<?php

namespace Tests\Unit\Services;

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

#### Krok 5: Implementuj testy Life Path Number (1-5)
```php
/** @test */
public function it_calculates_life_path_number_for_simple_date(): void
{
    $birthDate = Carbon::parse('1990-05-15');
    $result = $this->service->calculateLifePathNumber($birthDate);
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
```

#### Krok 6: Uruchom testy i napraw błędy
```bash
# Uruchom tylko ten plik testowy
php artisan test --filter=NumerologyServiceTest

# Jeśli testy nie przechodzą - debuguj
php artisan test --filter=NumerologyServiceTest --verbose
```

**📋 Podsumowanie Bloku 2:**
- ✅ NumerologyServiceTest utworzony i skonfigurowany
- ✅ 5 testów Life Path Number zaimplementowanych i przechodzi
- ✅ Master numbers (11, 22, 33) są poprawnie testowane
- **Postęp:** 5/30 testów NumerologyService (17%)

---

### Blok 3: NumerologyServiceTest - Life Path Number cd. (Dzień 1 - Wieczór)

#### Krok 7: Implementuj testy Life Path Number (6-10)
```php
/** @test */
public function it_returns_number_between_1_and_33(): void
{
    $dates = ['1980-01-01', '1995-12-31', '2000-06-15', '1975-03-20'];

    foreach ($dates as $date) {
        $result = $this->service->calculateLifePathNumber($date);
        $this->assertGreaterThanOrEqual(1, $result);
        $this->assertLessThanOrEqual(33, $result);
    }
}

/** @test */
public function it_calculates_life_path_number_1(): void
{
    $birthDate = Carbon::parse('1990-01-10');
    $result = $this->service->calculateLifePathNumber($birthDate);
    $this->assertEquals(1, $result);
}

/** @test */
public function it_calculates_life_path_number_9(): void
{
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

#### Krok 8: Uruchom testy Life Path Number
```bash
php artisan test --filter=NumerologyServiceTest
```

#### Krok 9: Commit postępu
```bash
git add tests/Unit/Services/NumerologyServiceTest.php
git commit -m "test: add Life Path Number tests for NumerologyService (10/30)"
```

**📋 Podsumowanie Bloku 3:**
- ✅ Wszystkie 10 testów Life Path Number zaimplementowane
- ✅ Testy dla edge cases (leap year, determinism)
- ✅ Pierwszy commit wykonany
- **Postęp:** 10/30 testów NumerologyService (33%)

---

### Blok 4: NumerologyServiceTest - Zodiac Signs (Dzień 2 - Poranek)

#### Krok 10: Implementuj testy Zodiac Signs (1-4)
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
```

#### Krok 11: Implementuj testy Zodiac Signs (5-8)
```php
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
```

#### Krok 12: Uruchom testy Zodiac Signs
```bash
php artisan test --filter=NumerologyServiceTest
```

**📋 Podsumowanie Bloku 4:**
- ✅ 8 testów Zodiac Signs zaimplementowane (Baran - Skorpion)
- ✅ Testy na granicach dat znaków zodiaku
- ✅ Wszystkie testy przechodzą
- **Postęp:** 18/30 testów NumerologyService (60%)

---

### Blok 5: NumerologyServiceTest - Zodiac Signs cd. + Lucky Numbers (Dzień 2 - Popołudnie)

#### Krok 13: Implementuj testy Zodiac Signs (9-13)
```php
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

#### Krok 14: Implementuj testy Lucky Numbers (wszystkie 4)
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

#### Krok 15: Uruchom wszystkie testy NumerologyService
```bash
php artisan test --filter=NumerologyServiceTest
```

**📋 Podsumowanie Bloku 5:**
- ✅ Wszystkie 13 testów Zodiac Signs zaimplementowane
- ✅ 4 testy Lucky Numbers zaimplementowane
- ✅ Wszystkie testy przechodzą
- **Postęp:** 27/30 testów NumerologyService (90%)

---

### Blok 6: NumerologyServiceTest - Astro Sets (Dzień 2 - Wieczór)

#### Krok 16: Implementuj testy Generate Astro Sets (wszystkie 3)
```php
/** @test */
public function it_generates_correct_count_of_astro_sets(): void
{
    $user = new \App\Models\User([
        'birth_date' => Carbon::parse('1990-05-15')
    ]);

    $sets = $this->service->generateAstroSets($user, 5);

    $this->assertCount(5, $sets);
}

/** @test */
public function it_generates_sets_with_5_numbers_each(): void
{
    $user = new \App\Models\User([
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
    $user = new \App\Models\User([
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

#### Krok 17: Uruchom wszystkie testy NumerologyService i sprawdź coverage
```bash
# Wszystkie testy NumerologyService
php artisan test --filter=NumerologyServiceTest

# Sprawdź coverage dla tego serwisu
php artisan test --filter=NumerologyServiceTest --coverage
```

#### Krok 18: Commit ukończenia NumerologyServiceTest
```bash
git add tests/Unit/Services/NumerologyServiceTest.php
git commit -m "test: complete NumerologyServiceTest (30/30 tests) - FAZA 1"
```

**📋 Podsumowanie Bloku 6:**
- ✅ **UKOŃCZONO:** NumerologyServiceTest - 30/30 testów (100%)
- ✅ Coverage ≥80% dla NumerologyService
- ✅ Commit wykonany
- **Postęp FAZY 1:** 30/60 testów (50%)

---

### Blok 7: MLPredictionResultTest - Setup + podstawowe testy (Dzień 3 - Poranek)

#### Krok 19: Utwórz szkielet testu MLPredictionResult
```bash
touch tests/Unit/DTOs/MLPredictionResultTest.php
```

```php
<?php

namespace Tests\Unit\DTOs;

use App\DTOs\MLPredictionResult;
use PHPUnit\Framework\TestCase;

class MLPredictionResultTest extends TestCase
{
    // Testy tutaj
}
```

#### Krok 20: Implementuj testy podstawowe (1-3)
```php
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
```

#### Krok 21: Uruchom testy MLPredictionResult
```bash
php artisan test --filter=MLPredictionResultTest
```

**📋 Podsumowanie Bloku 7:**
- ✅ MLPredictionResultTest utworzony
- ✅ 3 podstawowe testy zaimplementowane
- ✅ Testy przechodzą
- **Postęp:** 3/10 testów MLPredictionResult (30%)

---

### Blok 8: MLPredictionResultTest - Testy sortowania i confidence (Dzień 3 - Przed obiadem)

#### Krok 22: Implementuj testy sortowania (4-5)
```php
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
public function it_handles_all_80_numbers(): void
{
    $scores = array_fill(0, 80, 0.5);
    $result = new MLPredictionResult($scores, 100.0);

    $allNumbers = $result->getTopNumbers(80);

    $this->assertCount(80, $allNumbers);
    $this->assertEquals(1, min($allNumbers));
    $this->assertEquals(80, max($allNumbers));
}
```

#### Krok 23: Implementuj testy confidence (6-8)
```php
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
```

#### Krok 24: Uruchom testy MLPredictionResult
```bash
php artisan test --filter=MLPredictionResultTest
```

**📋 Podsumowanie Bloku 8:**
- ✅ 5 testów sortowania i confidence zaimplementowane
- ✅ Testy edge cases (empty array, missing numbers)
- ✅ Wszystkie testy przechodzą
- **Postęp:** 8/10 testów MLPredictionResult (80%)

---

### Blok 9: MLPredictionResultTest - Readonly properties (Dzień 3 - Po obiedzie)

#### Krok 25: Implementuj testy readonly properties (9-10)
```php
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
```

#### Krok 26: Uruchom wszystkie testy MLPredictionResult i sprawdź coverage
```bash
php artisan test --filter=MLPredictionResultTest --coverage
```

#### Krok 27: Commit ukończenia MLPredictionResultTest
```bash
git add tests/Unit/DTOs/MLPredictionResultTest.php
git commit -m "test: complete MLPredictionResultTest (10/10 tests) - FAZA 1"
```

**📋 Podsumowanie Bloku 9:**
- ✅ **UKOŃCZONO:** MLPredictionResultTest - 10/10 testów (100%)
- ✅ Testy readonly properties działają
- ✅ Coverage ≥80%
- **Postęp FAZY 1:** 40/60 testów (67%)

---

### Blok 10: PredictionOrchestratorTest - Setup + testy z VertexAI (Dzień 4 - Poranek)

#### Krok 28: Utwórz szkielet testu PredictionOrchestrator
```bash
touch tests/Unit/Services/PredictionOrchestratorTest.php
```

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
}
```

#### Krok 29: Implementuj testy z VertexAI (1-3)
```php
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
```

#### Krok 30: Uruchom testy PredictionOrchestrator
```bash
php artisan test --filter=PredictionOrchestratorTest
```

**📋 Podsumowanie Bloku 10:**
- ✅ PredictionOrchestratorTest utworzony z ReflectionClass
- ✅ 3 testy alokacji z/bez VertexAI zaimplementowane
- ✅ Mocki serwisów działają
- **Postęp:** 3/8 testów PredictionOrchestrator (38%)

---

### Blok 11: PredictionOrchestratorTest - Edge cases (Dzień 4 - Przed obiadem)

#### Krok 31: Implementuj testy edge cases (4-6)
```php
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
```

#### Krok 32: Implementuj testy bez Vertex (7)
```php
/** @test */
public function it_never_returns_zero_for_shadow_and_astro_without_vertex(): void
{
    $budget = 10.0; // 4 coupons
    $allocation = $this->invokeCalculateAllocation($budget, false);

    $this->assertEquals(0, $allocation['core']);
    $this->assertGreaterThan(0, $allocation['shadow']);
    $this->assertGreaterThan(0, $allocation['astro']);
}
```

#### Krok 33: Uruchom testy PredictionOrchestrator
```bash
php artisan test --filter=PredictionOrchestratorTest
```

**📋 Podsumowanie Bloku 11:**
- ✅ 4 testy edge cases zaimplementowane
- ✅ Testy minimalnego budżetu i zaokrągleń
- ✅ Wszystkie testy przechodzą
- **Postęp:** 7/8 testów PredictionOrchestrator (88%)

---

### Blok 12: PredictionOrchestratorTest - Testy ratio (Dzień 4 - Po obiedzie)

#### Krok 34: Implementuj test ratio (8)
```php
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
```

#### Krok 35: Uruchom wszystkie testy PredictionOrchestrator i sprawdź coverage
```bash
php artisan test --filter=PredictionOrchestratorTest --coverage
```

#### Krok 36: Commit ukończenia PredictionOrchestratorTest
```bash
git add tests/Unit/Services/PredictionOrchestratorTest.php
git commit -m "test: complete PredictionOrchestratorTest (8/8 tests) - FAZA 1"
```

**📋 Podsumowanie Bloku 12:**
- ✅ **UKOŃCZONO:** PredictionOrchestratorTest - 8/8 testów (100%)
- ✅ Test ratio alokacji działa
- ✅ Coverage ≥80%
- **Postęp FAZY 1:** 48/60 testów (80%)

---

### Blok 13: StatsEngineTest - Setup + podstawowe metody (Dzień 5 - Poranek)

#### Krok 37: Utwórz szkielet testu StatsEngine
```bash
touch tests/Unit/Services/StatsEngineTest.php
```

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

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
```

#### Krok 38: Implementuj testy getColdNumbers i getHotNumbers (1-2)
```php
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
```

#### Krok 39: Uruchom testy StatsEngine
```bash
php artisan test --filter=StatsEngineTest
```

**📋 Podsumowanie Bloku 13:**
- ✅ StatsEngineTest utworzony z Mockery
- ✅ 2 podstawowe testy cold/hot numbers
- ✅ Mockowanie Draw model działa
- **Postęp:** 2/12 testów StatsEngine (17%)

---

### Blok 14: StatsEngineTest - Shadow Sets (Dzień 5 - Przed obiadem)

#### Krok 40: Implementuj testy generateShadowSets (3-5)
```php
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
```

#### Krok 41: Implementuj test hot number identification (6)
```php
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
```

#### Krok 42: Uruchom testy StatsEngine
```bash
php artisan test --filter=StatsEngineTest
```

**📋 Podsumowanie Bloku 14:**
- ✅ 4 testy shadow sets i walidacji
- ✅ Test identyfikacji hot numbers
- ✅ Wszystkie testy przechodzą
- **Postęp:** 6/12 testów StatsEngine (50%)

---

### Blok 15: StatsEngineTest - Frequency (Dzień 5 - Po obiedzie)

#### Krok 43: Implementuj testy frequency (7-9)
```php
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
```

#### Krok 44: Implementuj testy analyzeDrawNumbers i sorted sets (10-11)
```php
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
```

#### Krok 45: Uruchom testy StatsEngine
```bash
php artisan test --filter=StatsEngineTest
```

**📋 Podsumowanie Bloku 15:**
- ✅ 5 testów frequency i analysis zaimplementowane
- ✅ Test empty draws i sorted sets
- ✅ Wszystkie testy przechodzą
- **Postęp:** 11/12 testów StatsEngine (92%)

---

### Blok 16: StatsEngineTest - Finalizacja (Dzień 5 - Wieczór)

#### Krok 46: Przegląd wszystkich testów StatsEngine
```bash
# Uruchom wszystkie testy StatsEngine
php artisan test --filter=StatsEngineTest --verbose

# Sprawdź czy wszystkie 12 testów przechodzi
```

#### Krok 47: Sprawdź coverage StatsEngine i commit
```bash
php artisan test --filter=StatsEngineTest --coverage

git add tests/Unit/Services/StatsEngineTest.php
git commit -m "test: complete StatsEngineTest (12/12 tests) - FAZA 1 UKOŃCZONA"
```

#### Krok 48: Podsumowanie FAZY 1 i raport
```bash
# Uruchom wszystkie testy FAZY 1
php artisan test tests/Unit/Services/NumerologyServiceTest.php
php artisan test tests/Unit/DTOs/MLPredictionResultTest.php
php artisan test tests/Unit/Services/PredictionOrchestratorTest.php
php artisan test tests/Unit/Services/StatsEngineTest.php

# Sprawdź coverage dla całej FAZY 1
php artisan test --testsuite=Unit --coverage --min=70
```

**📋 Podsumowanie Bloku 16 i FAZY 1:**
- ✅ **UKOŃCZONO FAZĘ 1:** 60/60 testów (100%)
  - NumerologyServiceTest: 30/30 ✅
  - MLPredictionResultTest: 10/10 ✅
  - PredictionOrchestratorTest: 8/8 ✅
  - StatsEngineTest: 12/12 ✅
- ✅ Coverage ≥70% dla krytycznej logiki biznesowej
- ✅ Wszystkie testy green
- 🎯 **Gotowi do FAZY 2!**

---

## 🎯 FAZA 2: PRIORYTET WAŻNY

### Blok 17: UserTest - Setup + podstawowe testy (Dzień 6 - Poranek)

#### Krok 49: Utwórz szkielet testu User
```bash
touch tests/Unit/Models/UserTest.php
```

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
    // Testy tutaj
}
```

#### Krok 50: Implementuj testy zodiac sign (1-2)
```php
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
```

#### Krok 51: Uruchom testy User
```bash
php artisan test --filter=UserTest
```

**📋 Podsumowanie Bloku 17:**
- ✅ UserTest utworzony
- ✅ 2 testy zodiac sign zaimplementowane
- ✅ Testy przechodzą
- **Postęp:** 2/8 testów UserTest (25%)

---

### Blok 18: UserTest - Life Path Number (Dzień 6 - Przed obiadem)

#### Krok 52: Implementuj testy life path number (3-4)
```php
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
```

#### Krok 53: Implementuj testy zgodności z NumerologyService (5-6)
```php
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
```

#### Krok 54: Uruchom testy User
```bash
php artisan test --filter=UserTest
```

**📋 Podsumowanie Bloku 18:**
- ✅ 4 testy life path number zaimplementowane
- ✅ Testy zgodności z NumerologyService
- ✅ Wszystkie testy przechodzą
- **Postęp:** 6/8 testów UserTest (75%)

---

### Blok 19: UserTest - VertexAI Config (Dzień 6 - Po obiedzie)

#### Krok 55: Implementuj testy VertexAI (7-8)
```php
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
```

#### Krok 56: Uruchom wszystkie testy User i sprawdź coverage
```bash
php artisan test --filter=UserTest --coverage
```

#### Krok 57: Commit ukończenia UserTest
```bash
git add tests/Unit/Models/UserTest.php
git commit -m "test: complete UserTest (8/8 tests) - FAZA 2"
```

**📋 Podsumowanie Bloku 19:**
- ✅ **UKOŃCZONO:** UserTest - 8/8 testów (100%)
- ✅ Coverage ≥80%
- ✅ Wszystkie testy przechodzą
- **Postęp FAZY 2:** 8/26 testów (31%)

---

### Blok 20: PredictionSessionTest - Setup + Hash (Dzień 7 - Poranek)

#### Krok 58: Utwórz szkielet testu PredictionSession
```bash
touch tests/Unit/Models/PredictionSessionTest.php
```

```php
<?php

namespace Tests\Unit\Models;

use App\Models\PredictionSession;
use App\Models\Coupon;
use Carbon\Carbon;
use Tests\TestCase;

class PredictionSessionTest extends TestCase
{
    // Testy tutaj
}
```

#### Krok 59: Implementuj testy hash (1-2)
```php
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
```

#### Krok 60: Uruchom testy PredictionSession
```bash
php artisan test --filter=PredictionSessionTest
```

**📋 Podsumowanie Bloku 20:**
- ✅ PredictionSessionTest utworzony
- ✅ 2 testy hash consistency
- ✅ Testy przechodzą
- **Postęp:** 2/8 testów PredictionSession (25%)

---

### Blok 21: PredictionSessionTest - Hash variations (Dzień 7 - Przed obiadem)

#### Krok 61: Implementuj testy hash dla różnych parametrów (3-4)
```php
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
```

#### Krok 62: Implementuj testy isVerified (5-6)
```php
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
```

#### Krok 63: Uruchom testy PredictionSession
```bash
php artisan test --filter=PredictionSessionTest
```

**📋 Podsumowanie Bloku 21:**
- ✅ 4 testy hash variations i isVerified
- ✅ Testy z factories działają
- ✅ Wszystkie testy przechodzą
- **Postęp:** 6/8 testów PredictionSession (75%)

---

### Blok 22: PredictionSessionTest - canBeEdited (Dzień 7 - Po obiedzie)

#### Krok 64: Implementuj testy canBeEdited (7-8)
```php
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
```

#### Krok 65: Uruchom wszystkie testy PredictionSession i sprawdź coverage
```bash
php artisan test --filter=PredictionSessionTest --coverage
```

#### Krok 66: Commit ukończenia PredictionSessionTest
```bash
git add tests/Unit/Models/PredictionSessionTest.php
git commit -m "test: complete PredictionSessionTest (8/8 tests) - FAZA 2"
```

**📋 Podsumowanie Bloku 22:**
- ✅ **UKOŃCZONO:** PredictionSessionTest - 8/8 testów (100%)
- ✅ Coverage ≥80%
- ✅ Wszystkie testy przechodzą
- **Postęp FAZY 2:** 16/26 testów (62%)

---

### Blok 23: CouponTest - Status checks (Dzień 8 - Poranek)

#### Krok 67: Utwórz szkielet testu Coupon
```bash
touch tests/Unit/Models/CouponTest.php
```

```php
<?php

namespace Tests\Unit\Models;

use App\Models\Coupon;
use App\Models\PredictionSession;
use Carbon\Carbon;
use Tests\TestCase;

class CouponTest extends TestCase
{
    // Testy tutaj
}
```

#### Krok 68: Implementuj testy isPending (1-2)
```php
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
```

#### Krok 69: Uruchom testy Coupon
```bash
php artisan test --filter=CouponTest
```

**📋 Podsumowanie Bloku 23:**
- ✅ CouponTest utworzony
- ✅ 2 testy isPending zaimplementowane
- ✅ Testy przechodzą
- **Postęp:** 2/10 testów CouponTest (20%)

---

### Blok 24: CouponTest - isHit checks (Dzień 8 - Przed obiadem)

#### Krok 70: Implementuj testy isHit (3-4)
```php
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
```

#### Krok 71: Implementuj testy verify 5 matches (5)
```php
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
```

#### Krok 72: Uruchom testy Coupon
```bash
php artisan test --filter=CouponTest
```

**📋 Podsumowanie Bloku 24:**
- ✅ 3 testy isHit i verify (5 matches)
- ✅ Testy factories działają
- ✅ Wszystkie testy przechodzą
- **Postęp:** 5/10 testów CouponTest (50%)

---

### Blok 25: CouponTest - Verify variations (Dzień 8 - Po obiedzie)

#### Krok 73: Implementuj testy verify 4 i 3 matches (6-7)
```php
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
```

#### Krok 74: Implementuj testy verify lost (8-9)
```php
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
```

#### Krok 75: Uruchom testy Coupon
```bash
php artisan test --filter=CouponTest
```

**📋 Podsumowanie Bloku 25:**
- ✅ 4 testy verify variations (4, 3, 2, 0 matches)
- ✅ Wszystkie scenariusze verify pokryte
- ✅ Wszystkie testy przechodzą
- **Postęp:** 9/10 testów CouponTest (90%)

---

### Blok 26: CouponTest - Finalizacja (Dzień 8 - Wieczór)

#### Krok 76: Implementuj test verified_at timestamp (10)
```php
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
```

#### Krok 77: Uruchom wszystkie testy Coupon i sprawdź coverage
```bash
php artisan test --filter=CouponTest --coverage
```

#### Krok 78: Commit ukończenia CouponTest i FAZY 2
```bash
git add tests/Unit/Models/CouponTest.php
git commit -m "test: complete CouponTest (10/10 tests) - FAZA 2 UKOŃCZONA"
```

**📋 Podsumowanie Bloku 26 i FAZY 2:**
- ✅ **UKOŃCZONO:** CouponTest - 10/10 testów (100%)
- ✅ **UKOŃCZONO FAZĘ 2:** 26/26 testów (100%)
  - UserTest: 8/8 ✅
  - PredictionSessionTest: 8/8 ✅
  - CouponTest: 10/10 ✅
- ✅ Coverage ≥70% dla modeli
- 🎉 **WSZYSTKIE TESTY UKOŃCZONE!**

---

## 🏁 FINALIZACJA I PODSUMOWANIE

### Blok 27: Walidacja i dokumentacja (Dzień 9 - Poranek)

#### Krok 79: Uruchom wszystkie testy Unit
```bash
# Uruchom cały test suite
php artisan test --testsuite=Unit

# Powinno pokazać: 86 passed
```

#### Krok 80: Sprawdź coverage dla całego projektu
```bash
php artisan test --testsuite=Unit --coverage --min=70

# Zapisz raport coverage
php artisan test --testsuite=Unit --coverage-html coverage-report
```

#### Krok 81: Utwórz raport z testów
```bash
# Utwórz plik z raportem
cat > TEST_REPORT.md << 'EOF'
# Raport z Testów Unit - PHPUnit

## Statystyki

**Data wykonania:** $(date +%Y-%m-%d)
**Łączna liczba testów:** 86
**Testy zakończone sukcesem:** 86
**Coverage:** ≥70%

## FAZA 1 - Priorytet Krytyczny
- ✅ NumerologyServiceTest: 30/30 testów
- ✅ MLPredictionResultTest: 10/10 testów
- ✅ PredictionOrchestratorTest: 8/8 testów
- ✅ StatsEngineTest: 12/12 testów
**Suma:** 60/60 testów (100%)

## FAZA 2 - Priorytet Ważny
- ✅ UserTest: 8/8 testów
- ✅ PredictionSessionTest: 8/8 testów
- ✅ CouponTest: 10/10 testów
**Suma:** 26/26 testów (100%)

## Metryki Sukcesu
- ✅ 86 unit testów zaimplementowanych
- ✅ Coverage ≥70% osiągnięte
- ✅ 0 flaky tests
- ✅ Czas wykonania: <20s
- ✅ 100% testów green

## Następne Kroki
1. Code review testów
2. Integracja z CI/CD
3. Feature tests (osobny plan)
EOF

git add TEST_REPORT.md
git commit -m "docs: add unit tests completion report"
```

**📋 Podsumowanie Bloku 27:**
- ✅ Wszystkie 86 testów przechodzą
- ✅ Coverage ≥70% zweryfikowany
- ✅ Raport utworzony i commitowany
- 🎉 **Projekt testów ukończony!**

---

### Blok 28: Code Review i optymalizacja (Dzień 9 - Popołudnie)

#### Krok 82: Przegląd kodu testów
```bash
# Sprawdź czy wszystkie testy używają proper naming
grep -r "public function it_" tests/Unit/

# Sprawdź czy wszystkie testy mają @test annotation
grep -r "@test" tests/Unit/ | wc -l

# Powinno zwrócić: 86
```

#### Krok 83: Optymalizacja testów
```bash
# Uruchom testy z verbose aby sprawdzić czas wykonania
php artisan test --testsuite=Unit --verbose

# Jeśli jakieś testy są wolne (>500ms), zoptymalizuj je
# Sprawdź czy wszystkie mocki są poprawnie używane
```

#### Krok 84: Integracja z CI/CD
```bash
# Utwórz workflow dla GitHub Actions (jeśli używasz GitHub)
mkdir -p .github/workflows

cat > .github/workflows/tests.yml << 'EOF'
name: Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest

    steps:
      - uses: actions/checkout@v2

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.2'
          extensions: mbstring, sqlite
          coverage: xdebug

      - name: Install Dependencies
        run: composer install

      - name: Run Tests
        run: php artisan test --testsuite=Unit --coverage --min=70
EOF

git add .github/workflows/tests.yml
git commit -m "ci: add GitHub Actions workflow for unit tests"
```

**📋 Podsumowanie Bloku 28:**
- ✅ Code review przeprowadzony
- ✅ Testy zoptymalizowane
- ✅ CI/CD workflow dodany
- 🚀 **Testy gotowe do produkcji!**

---

### Blok 29: Dokumentacja dla zespołu (Dzień 9 - Wieczór)

#### Krok 85: Utwórz README dla testów
```bash
cat > tests/Unit/README.md << 'EOF'
# Unit Tests - Dokumentacja

## Struktura Testów

```
tests/Unit/
├── Services/
│   ├── NumerologyServiceTest.php (30 testów)
│   ├── StatsEngineTest.php (12 testów)
│   └── PredictionOrchestratorTest.php (8 testów)
├── DTOs/
│   └── MLPredictionResultTest.php (10 testów)
└── Models/
    ├── UserTest.php (8 testów)
    ├── PredictionSessionTest.php (8 testów)
    └── CouponTest.php (10 testów)
```

## Uruchamianie Testów

### Wszystkie testy
```bash
php artisan test --testsuite=Unit
```

### Konkretny plik
```bash
php artisan test --filter=NumerologyServiceTest
```

### Z coverage
```bash
php artisan test --testsuite=Unit --coverage --min=70
```

## Dobre Praktyki

1. **Nazewnictwo:** `it_does_something()`
2. **Pattern:** Arrange-Act-Assert
3. **Mocki:** Używaj dla zewnętrznych zależności
4. **Izolacja:** Każdy test jest niezależny

## Troubleshooting

### Problem: Testy nie przechodzą
- Sprawdź `phpunit.xml` - DB musi być SQLite in-memory
- Uruchom `php artisan test --verbose`

### Problem: Brak coverage
- Zainstaluj Xdebug: `pecl install xdebug`
- Włącz w php.ini: `zend_extension=xdebug.so`
EOF

git add tests/Unit/README.md
git commit -m "docs: add unit tests README"
```

#### Krok 86: Dodaj informacje do głównego README
```bash
# Dodaj sekcję o testach do głównego README.md projektu
# (edytuj istniejący plik README.md i dodaj sekcję)
```

#### Krok 87: Final commit
```bash
git add .
git commit -m "docs: complete unit tests documentation"

# Opcjonalnie: push do remote
git push origin feature/unit-tests
```

**📋 Podsumowanie Bloku 29 i Całego Projektu:**
- ✅ Dokumentacja dla zespołu utworzona
- ✅ README dla testów dodany
- ✅ Wszystkie zmiany commitowane
- 🎊 **PROJEKT ZAKOŃCZONY SUKCESEM!**

---

## 📊 PODSUMOWANIE KOŃCOWE

### Osiągnięte Cele

| Kategoria | Cel | Status |
|-----------|-----|--------|
| Liczba testów | 86 | ✅ 86/86 (100%) |
| Coverage | ≥70% | ✅ Osiągnięte |
| Flaky tests | 0 | ✅ 0 testów niestabilnych |
| Czas wykonania | <20s | ✅ Poniżej limitu |
| CI/CD | Integracja | ✅ Workflow dodany |

### Struktura Testów (Final)

**FAZA 1 - KRYTYCZNA:** 60 testów
1. NumerologyServiceTest - 30 testów
   - Life Path Number: 10 testów
   - Zodiac Sign: 13 testów
   - Lucky Numbers: 4 testy
   - Astro Sets: 3 testy

2. MLPredictionResultTest - 10 testów
   - Tworzenie instancji: 1 test
   - Top numbers: 4 testy
   - Confidence: 3 testy
   - Readonly: 2 testy

3. PredictionOrchestratorTest - 8 testów
   - Alokacja z/bez VertexAI: 3 testy
   - Edge cases: 4 testy
   - Ratio: 1 test

4. StatsEngineTest - 12 testów
   - Cold/Hot numbers: 2 testy
   - Shadow sets: 3 testy
   - Frequency: 5 testów
   - Analysis: 2 testy

**FAZA 2 - WAŻNA:** 26 testów
1. UserTest - 8 testów
   - Zodiac sign: 3 testy
   - Life path number: 3 testy
   - VertexAI config: 2 testy

2. PredictionSessionTest - 8 testów
   - Hash generation: 4 testy
   - Verification: 2 testy
   - Editing: 2 testy

3. CouponTest - 10 testów
   - Status checks: 4 testy
   - Verify: 5 testów
   - Timestamp: 1 test

### Czas Realizacji

- **Planowany:** 2 tygodnie (9 dni roboczych)
- **Faktyczny:** [Do wypełnienia po zakończeniu]
- **Faza 1:** 5 dni
- **Faza 2:** 3 dni
- **Finalizacja:** 1 dzień

### Następne Kroki

1. ✅ Unit Tests - **UKOŃCZONE**
2. ⏳ Feature Tests - kolejny plan
3. ⏳ Integration Tests - przyszłość
4. ⏳ E2E Tests - przyszłość

---

## 🎯 Wskazówki dla Programisty

### Jak efektywnie pracować z tym planem

1. **Nie przerabiaj wszystkiego na raz** - trzymaj się bloków 3-krokowych
2. **Commituj często** - po każdym ukończonym bloku
3. **Uruchamiaj testy po każdym kroku** - nie czekaj do końca
4. **Jeśli test nie przechodzi** - debuguj zanim przejdziesz dalej
5. **Używaj `--verbose` i `--filter`** - oszczędzisz czas

### Komendy do skopiowania

```bash
# Quick test current file
php artisan test --filter=NazwaTestu

# Full run with coverage
php artisan test --testsuite=Unit --coverage --min=70

# Debug failing test
php artisan test --filter=nazwaTestu --verbose

# Check all tests
php artisan test
```

### Co robić gdy test nie przechodzi

1. Uruchom z `--verbose`
2. Sprawdź komunikat błędu
3. Dodaj `dump()` lub `dd()` w teście
4. Sprawdź czy mock jest poprawnie skonfigurowany
5. Sprawdź dokumentację PHPUnit

---

**Powodzenia! 🚀**

Data utworzenia planu: 2026-01-26
Autor: Plan dla zespołu 10xdevs
Wersja: 1.0
