<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\DreamInterpretationResult;
use App\DTOs\MLPredictionResult;
use App\Exceptions\GeminiUnavailableException;
use App\Exceptions\MLServiceUnavailableException;
use App\Models\Coupon;
use App\Models\Draw;
use App\Models\PredictionSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Orkiestrator procesu generowania predykcji.
 *
 * Koordynuje pracę wszystkich serwisów:
 * - RustMLService (prawdopodobieństwa)
 * - VertexAIService (interpretacja snów)
 * - StatsEngine (zimne liczby)
 * - NumerologyService (ASTRO)
 */
class PredictionOrchestrator
{
    /**
     * Alokacja budżetu na strategie (procenty).
     */
    private const ALLOCATION = [
        'core' => 0.20,   // 20%
        'shadow' => 0.30, // 30%
        'astro' => 0.50,  // 50%
    ];

    /**
     * Cena jednego kuponu w PLN.
     */
    private const COUPON_PRICE = 2.50;

    public function __construct(
        private readonly RustMLService $mlService,
        private readonly StatsEngine $statsEngine,
        private readonly NumerologyService $numerologyService,
    ) {}

    /**
     * Tworzy instancję VertexAIService dla użytkownika (jeśli skonfigurowany).
     */
    private function createVertexAIServiceForUser(User $user): ?VertexAIService
    {
        $config = $user->vertexAiConfig;

        if (! $config || ! $config->enabled || empty($config->service_account_key_encrypted)) {
            return null;
        }

        try {
            return new VertexAIService(
                projectId: $config->project_id,
                location: $config->region,
                model: $config->model_id ?? 'gemini-2.0-flash',
            );
        } catch (\Exception $e) {
            Log::warning('Failed to create VertexAIService for user', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Generuje pełną sesję predykcji z kuponami.
     *
     * @throws MLServiceUnavailableException
     */
    public function generatePrediction(
        User $user,
        ?string $dreamText,
        float $budget,
        Carbon $targetDate,
        string $targetSlot
    ): PredictionSession {
        // 1. Pobierz ostatnie losowania dla ML
        $recentDraws = Draw::getRecent(30);

        // 2. Wykonaj predykcję ML (KRYTYCZNE - bez fallbacku)
        $mlResult = $this->mlService->predict($recentDraws, $targetDate, $targetSlot);

        // 3. Oblicz alokację kuponów
        $allocation = $this->calculateAllocation($budget);

        // 4. Generuj sesję i kupony w transakcji
        return DB::transaction(function () use (
            $user,
            $dreamText,
            $budget,
            $targetDate,
            $targetSlot,
            $mlResult,
            $allocation
        ) {
            // Utwórz sesję
            $session = $this->createSession(
                $user,
                $dreamText,
                $budget,
                $targetDate,
                $targetSlot,
                $mlResult
            );

            // Generuj kupony dla każdej strategii
            $aiAvailable = $this->generateCoreCoupons($user, $session, $mlResult, $dreamText, $allocation['core']);
            $this->generateShadowCoupons($session, $allocation['shadow'], $targetDate, $targetSlot);
            $this->generateAstroCoupons($session, $user, $allocation['astro'], $targetDate, $targetSlot);

            // Oznacz czy AI było dostępne
            $session->ai_available = $aiAvailable;

            return $session;
        });
    }

    /**
     * Oblicza ile kuponów na każdą strategię.
     *
     * @return array{core: int, shadow: int, astro: int}
     */
    private function calculateAllocation(float $budget): array
    {
        $totalCoupons = (int) floor($budget / self::COUPON_PRICE);

        // Minimum 1 kupon na strategię, reszta wg proporcji
        $allocation = [
            'core' => max(1, (int) round($totalCoupons * self::ALLOCATION['core'])),
            'shadow' => max(1, (int) round($totalCoupons * self::ALLOCATION['shadow'])),
            'astro' => max(1, (int) round($totalCoupons * self::ALLOCATION['astro'])),
        ];

        // Skoryguj aby suma = totalCoupons
        $sum = array_sum($allocation);
        $diff = $totalCoupons - $sum;

        // Dodaj/odejmij różnicę od największej puli (astro)
        $allocation['astro'] = max(1, $allocation['astro'] + $diff);

        return $allocation;
    }

    /**
     * Tworzy sesję predykcji.
     */
    private function createSession(
        User $user,
        ?string $dreamText,
        float $budget,
        Carbon $targetDate,
        string $targetSlot,
        MLPredictionResult $mlResult
    ): PredictionSession {
        $session = new PredictionSession();
        $session->user_id = $user->id;
        $session->dream_text = $dreamText;
        $session->budget = $budget;
        $session->target_draw_date = $targetDate;
        $session->target_time_slot = $targetSlot;
        $session->ml_scores = $mlResult->scores;
        $session->prompt_hash = $dreamText ? $session->generatePromptHash() : null;
        $session->save();

        return $session;
    }

    /**
     * Generuje kupony strategii CORE (ML + AI).
     *
     * @return bool Czy AI było dostępne
     */
    private function generateCoreCoupons(
        User $user,
        PredictionSession $session,
        MLPredictionResult $mlResult,
        ?string $dreamText,
        int $count
    ): bool {
        $topNumbers = $mlResult->getTopNumbers(20);
        $aiAvailable = true;
        $explanation = 'Wybrano na podstawie analizy ML.';

        // Jeśli jest sen, spróbuj interpretacji AI (per-user config)
        $vertexAI = $this->createVertexAIServiceForUser($user);

        if ($dreamText !== null && $session->prompt_hash !== null && $vertexAI !== null) {
            try {
                $interpretation = $vertexAI->interpretDream(
                    $dreamText,
                    $topNumbers,
                    $session->prompt_hash
                );

                // Zapisz odpowiedź Gemini
                $session->gemini_response = [
                    'numbers' => $interpretation->numbers,
                    'explanation' => $interpretation->explanation,
                    'from_cache' => $interpretation->fromCache,
                ];
                $session->save();

                // Użyj liczb z AI dla pierwszego kuponu
                $this->createCoupon(
                    $session,
                    Coupon::STRATEGY_CORE,
                    $interpretation->numbers,
                    $mlResult->getAverageConfidence($interpretation->numbers)
                );

                $explanation = $interpretation->explanation;
                $count--; // Jeden kupon już utworzony
            } catch (GeminiUnavailableException $e) {
                Log::info('Gemini unavailable, using ML fallback', [
                    'session_id' => $session->id,
                ]);
                $aiAvailable = false;
            }
        } else {
            $aiAvailable = false; // Brak snu = brak AI
        }

        // Reszta kuponów CORE z top ML
        for ($i = 0; $i < $count; $i++) {
            // Wybierz różne kombinacje z top-20
            $offset = $i * 3;
            $numbers = array_slice($topNumbers, $offset, 5);

            if (count($numbers) < 5) {
                // Wraparound jeśli za mało
                $numbers = array_merge(
                    $numbers,
                    array_slice($topNumbers, 0, 5 - count($numbers))
                );
            }

            sort($numbers);

            $this->createCoupon(
                $session,
                Coupon::STRATEGY_CORE,
                $numbers,
                $mlResult->getAverageConfidence($numbers)
            );
        }

        return $aiAvailable;
    }

    /**
     * Generuje kupony strategii SHADOW (zimne liczby).
     */
    private function generateShadowCoupons(
        PredictionSession $session,
        int $count,
        Carbon $targetDate,
        string $targetSlot
    ): void {
        $sets = $this->statsEngine->generateShadowSets($count);

        foreach ($sets as $numbers) {
            $this->createCoupon(
                $session,
                Coupon::STRATEGY_SHADOW,
                $numbers,
                null, // Brak confidence dla SHADOW
                $targetDate,
                $targetSlot
            );
        }
    }

    /**
     * Generuje kupony strategii ASTRO (numerologia).
     */
    private function generateAstroCoupons(
        PredictionSession $session,
        User $user,
        int $count,
        Carbon $targetDate,
        string $targetSlot
    ): void {
        $sets = $this->numerologyService->generateAstroSets($user, $count);

        foreach ($sets as $numbers) {
            $this->createCoupon(
                $session,
                Coupon::STRATEGY_ASTRO,
                $numbers,
                null, // Brak confidence dla ASTRO
                $targetDate,
                $targetSlot
            );
        }
    }

    /**
     * Tworzy pojedynczy kupon.
     *
     * @param array<int> $numbers
     */
    private function createCoupon(
        PredictionSession $session,
        string $strategy,
        array $numbers,
        ?float $confidence = null,
        ?Carbon $targetDate = null,
        ?string $targetSlot = null
    ): Coupon {
        return Coupon::create([
            'prediction_session_id' => $session->id,
            'strategy' => $strategy,
            'numbers' => $numbers,
            'ml_confidence' => $confidence,
            'status' => Coupon::STATUS_PENDING,
            'target_draw_date' => $targetDate ?? $session->target_draw_date,
            'target_time_slot' => $targetSlot ?? $session->target_time_slot,
        ]);
    }
}
