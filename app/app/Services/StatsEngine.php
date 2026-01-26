<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Draw;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Silnik statystyczny do analizy losowań.
 *
 * Odpowiedzialność:
 * - Identyfikacja "zimnych" liczb (SHADOW strategy)
 * - Obliczanie statystyk hot/cold
 * - Analiza trendów
 */
class StatsEngine
{
    private const ANALYSIS_PERIOD_DAYS = 30;

    private const TOTAL_NUMBERS = 80;

    /**
     * Pobiera "zimne" liczby - te które dawno nie wypadły.
     *
     * @param  int  $count  Ile liczb zwrócić
     * @return array<int> Tablica zimnych liczb
     */
    public function getColdNumbers(int $count = 20): array
    {
        $frequency = $this->getNumberFrequency();

        // Sortuj rosnąco (najmniej częste na początku)
        asort($frequency);

        return array_slice(array_keys($frequency), 0, $count);
    }

    /**
     * Pobiera "gorące" liczby - te które często wypadają.
     *
     * @param  int  $count  Ile liczb zwrócić
     * @return array<int>
     */
    public function getHotNumbers(int $count = 20): array
    {
        $frequency = $this->getNumberFrequency();

        // Sortuj malejąco (najczęstsze na początku)
        arsort($frequency);

        return array_slice(array_keys($frequency), 0, $count);
    }

    /**
     * Oblicza częstotliwość występowania każdej liczby.
     *
     * @return array<int, int> Mapa: numer => liczba wystąpień
     */
    public function getNumberFrequency(): array
    {
        // Inicjalizuj wszystkie liczby z zerową częstotliwością
        $frequency = array_fill(1, self::TOTAL_NUMBERS, 0);

        $draws = Draw::query()
            ->where('draw_date', '>=', now()->subDays(self::ANALYSIS_PERIOD_DAYS))
            ->get(['numbers']);

        foreach ($draws as $draw) {
            foreach ($draw->numbers as $number) {
                if (isset($frequency[$number])) {
                    $frequency[$number]++;
                }
            }
        }

        return $frequency;
    }

    /**
     * Generuje zestawy liczb dla strategii SHADOW.
     *
     * @param  int  $count  Ile zestawów wygenerować
     * @return Collection<int, array<int>> Kolekcja zestawów (każdy po 5 liczb)
     */
    public function generateShadowSets(int $count): Collection
    {
        $coldNumbers = $this->getColdNumbers(30);
        $sets = collect();

        for ($i = 0; $i < $count; $i++) {
            // Mieszaj i wybierz 5 losowych z puli zimnych
            shuffle($coldNumbers);
            $set = array_slice($coldNumbers, 0, 5);
            sort($set);
            $sets->push($set);
        }

        return $sets;
    }

    /**
     * Oblicza statystyki dla konkretnego losowania.
     *
     * @param  array<int>  $numbers
     * @return array{hot_numbers: array<int>, cold_numbers: array<int>, avg_sum: float, actual_sum: int}
     */
    public function analyzeDrawNumbers(array $numbers): array
    {
        $hotNumbers = $this->getHotNumbers(20);
        $coldNumbers = $this->getColdNumbers(20);

        return [
            'hot_numbers' => array_values(array_intersect($numbers, $hotNumbers)),
            'cold_numbers' => array_values(array_intersect($numbers, $coldNumbers)),
            'avg_sum' => $this->getAverageSum(),
            'actual_sum' => array_sum($numbers),
        ];
    }

    /**
     * Oblicza średnią sumę liczb z ostatnich losowań.
     */
    private function getAverageSum(): float
    {
        $result = DB::table('draws')
            ->where('draw_date', '>=', now()->subDays(self::ANALYSIS_PERIOD_DAYS))
            ->selectRaw('AVG(n1 + n2 + n3 + n4 + n5) as avg_sum')
            ->first();

        return (float) ($result->avg_sum ?? 200);
    }
}
