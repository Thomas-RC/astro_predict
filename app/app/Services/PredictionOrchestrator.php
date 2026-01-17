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
use Illuminate\Support\Facades\Crypt;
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
     * CORE jest dostępne tylko gdy użytkownik ma skonfigurowane VertexAI.
     */
    private const ALLOCATION = [
        'core' => 0.20,   // 20% - wymaga VertexAI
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
            // Odszyfruj service account key
            $serviceAccountKeyJson = Crypt::decryptString($config->service_account_key_encrypted);

            return new VertexAIService(
                projectId: $config->project_id,
                location: $config->region,
                model: $config->model_id ?? 'gemini-2.0-flash',
                serviceAccountKeyJson: $serviceAccountKeyJson,
            );
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            Log::error('Failed to decrypt Vertex AI credentials for user', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return null;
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

        // 3. Sprawdź czy użytkownik ma VertexAI
        $hasVertexAi = $user->hasVertexAiConfigured();

        // 4. Oblicz alokację kuponów (CORE = 0 jeśli brak VertexAI)
        $allocation = $this->calculateAllocation($budget, $hasVertexAi);

        // 4. Generuj sesję i kupony w transakcji
        return DB::transaction(function () use (
            $user,
            $dreamText,
            $budget,
            $targetDate,
            $targetSlot,
            $mlResult,
            $allocation,
            $hasVertexAi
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
            // CORE tylko jeśli użytkownik ma VertexAI
            $aiAvailable = false;
            if ($allocation['core'] > 0 && $hasVertexAi) {
                $aiAvailable = $this->generateCoreCoupons($user, $session, $mlResult, $dreamText, $allocation['core']);
            }
            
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
     * @param bool $hasVertexAi Czy użytkownik ma skonfigurowane VertexAI
     * @return array{core: int, shadow: int, astro: int}
     */
    private function calculateAllocation(float $budget, bool $hasVertexAi): array
    {
        $totalCoupons = (int) floor($budget / self::COUPON_PRICE);

        if (! $hasVertexAi) {
            // Jeśli brak VertexAI, CORE = 0, reszta proporcjonalnie
            $remainingAllocation = self::ALLOCATION['shadow'] + self::ALLOCATION['astro'];
            $allocation = [
                'core' => 0,
                'shadow' => max(1, (int) round($totalCoupons * (self::ALLOCATION['shadow'] / $remainingAllocation))),
                'astro' => max(1, (int) round($totalCoupons * (self::ALLOCATION['astro'] / $remainingAllocation))),
            ];
        } else {
            // Standardowa alokacja z CORE
            $allocation = [
                'core' => max(1, (int) round($totalCoupons * self::ALLOCATION['core'])),
                'shadow' => max(1, (int) round($totalCoupons * self::ALLOCATION['shadow'])),
                'astro' => max(1, (int) round($totalCoupons * self::ALLOCATION['astro'])),
            ];
        }

        // Skoryguj aby suma = totalCoupons
        $sum = array_sum($allocation);
        $diff = $totalCoupons - $sum;

        // Dodaj/odejmij różnicę od największej puli (astro lub shadow jeśli brak CORE)
        if ($allocation['astro'] > 0) {
            $allocation['astro'] = max(1, $allocation['astro'] + $diff);
        } elseif ($allocation['shadow'] > 0) {
            $allocation['shadow'] = max(1, $allocation['shadow'] + $diff);
        }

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
     * Strategia:
     * - 30-50% kuponów generowanych przez AI
     * - Jeśli jest sen: pierwszy kupon z interpretacji snu
     * - Reszta kuponów AI: bez snu (analiza statystyczna)
     * - Pozostałe kupony: z top-20 ML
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
        $aiAvailable = false;
        $explanation = 'Wybrano na podstawie analizy ML.';

        // Oblicz ile kuponów z AI (30-50% z całkowitej liczby)
        $aiCouponCount = max(1, (int) round($count * 0.4)); // 40% jako średnia
        $aiCouponCount = min($aiCouponCount, $count); // Nie więcej niż całkowita liczba

        $vertexAI = $this->createVertexAIServiceForUser($user);

        if ($vertexAI === null) {
            // Brak VertexAI - wszystkie kupony z ML
            $this->generateMLCoupons($session, $mlResult, $topNumbers, $count);
            return false;
        }

        $remainingCount = $count;
        $aiGeneratedCount = 0;

        // 1. Jeśli jest sen, generuj pierwszy kupon z interpretacji snu
        if ($dreamText !== null && $session->prompt_hash !== null && $aiCouponCount > 0) {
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

                // Utwórz kupon z interpretacji snu
                $this->createCoupon(
                    $session,
                    Coupon::STRATEGY_CORE,
                    $interpretation->numbers,
                    $mlResult->getAverageConfidence($interpretation->numbers)
                );

                $explanation = $interpretation->explanation;
                $remainingCount--;
                $aiGeneratedCount++;
                $aiAvailable = true;
            } catch (GeminiUnavailableException $e) {
                Log::info('Gemini unavailable for dream interpretation, continuing with core combinations', [
                    'session_id' => $session->id,
                ]);
            }
        }

        // 2. Generuj pozostałe kupony z AI (bez snu) - do 30-50% całkowitej liczby
        $remainingAICoupons = $aiCouponCount - $aiGeneratedCount;
        if ($remainingAICoupons > 0 && $remainingCount > 0) {
            try {
                $sessionHash = $session->id . '_' . ($session->created_at?->timestamp ?? now()->timestamp);
                $aiCombinations = $vertexAI->generateCoreCombinations(
                    $topNumbers,
                    min($remainingAICoupons, $remainingCount),
                    $sessionHash
                );

                foreach ($aiCombinations as $combination) {
                    if ($remainingCount <= 0) {
                        break;
                    }

                    $this->createCoupon(
                        $session,
                        Coupon::STRATEGY_CORE,
                        $combination->numbers,
                        $mlResult->getAverageConfidence($combination->numbers)
                    );

                    $remainingCount--;
                    $aiGeneratedCount++;
                    $aiAvailable = true;
                }
            } catch (GeminiUnavailableException $e) {
                Log::info('Gemini unavailable for core combinations, using ML fallback', [
                    'session_id' => $session->id,
                ]);
            } catch (\Exception $e) {
                Log::warning('Error generating AI core combinations', [
                    'session_id' => $session->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // 3. Reszta kuponów CORE z top ML
        if ($remainingCount > 0) {
            $this->generateMLCoupons($session, $mlResult, $topNumbers, $remainingCount);
        }

        return $aiAvailable;
    }

    /**
     * Generuje kupony CORE z top-20 ML (bez AI).
     *
     * @param PredictionSession $session
     * @param MLPredictionResult $mlResult
     * @param array<int> $topNumbers
     * @param int $count
     */
    private function generateMLCoupons(
        PredictionSession $session,
        MLPredictionResult $mlResult,
        array $topNumbers,
        int $count
    ): void {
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
