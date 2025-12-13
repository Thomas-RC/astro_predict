<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Serwis numerologiczny dla strategii ASTRO.
 *
 * Odpowiedzialność:
 * - Generowanie zestawów liczb na podstawie daty urodzenia
 * - Obliczanie szczęśliwych liczb zodiaku
 * - Algorytmy numerologiczne
 */
class NumerologyService
{
    /**
     * Mapa znaków zodiaku do szczęśliwych liczb.
     *
     * @var array<string, array<int>>
     */
    private const ZODIAC_LUCKY_NUMBERS = [
        'Baran' => [1, 9, 17, 25, 33, 41, 49, 57, 65, 73],
        'Byk' => [2, 6, 14, 22, 30, 38, 46, 54, 62, 70],
        'Bliźnięta' => [3, 5, 13, 21, 29, 37, 45, 53, 61, 69],
        'Rak' => [2, 4, 12, 20, 28, 36, 44, 52, 60, 68],
        'Lew' => [1, 5, 13, 21, 29, 37, 45, 53, 61, 69],
        'Panna' => [3, 6, 14, 22, 30, 38, 46, 54, 62, 70],
        'Waga' => [4, 6, 15, 23, 31, 39, 47, 55, 63, 71],
        'Skorpion' => [1, 4, 13, 21, 29, 37, 45, 53, 61, 69],
        'Strzelec' => [3, 5, 14, 22, 30, 38, 46, 54, 62, 70],
        'Koziorożec' => [4, 8, 16, 24, 32, 40, 48, 56, 64, 72],
        'Wodnik' => [4, 7, 15, 23, 31, 39, 47, 55, 63, 71],
        'Ryby' => [3, 7, 16, 24, 32, 40, 48, 56, 64, 72],
    ];

    /**
     * Generuje zestawy liczb dla strategii ASTRO.
     *
     * @param User $user Użytkownik z datą urodzenia
     * @param int $count Ile zestawów wygenerować
     * @return Collection<int, array<int>>
     */
    public function generateAstroSets(User $user, int $count): Collection
    {
        $lifePathNumber = $user->life_path_number;
        $zodiacSign = $user->zodiac_sign;
        $luckyNumbers = $this->getLuckyNumbers($zodiacSign, $lifePathNumber);

        $sets = collect();

        for ($i = 0; $i < $count; $i++) {
            $set = $this->generateSingleSet($luckyNumbers, $lifePathNumber, $i);
            $sets->push($set);
        }

        return $sets;
    }

    /**
     * Pobiera pulę szczęśliwych liczb dla znaku zodiaku i liczby drogi życia.
     *
     * @return array<int>
     */
    public function getLuckyNumbers(?string $zodiacSign, ?int $lifePathNumber): array
    {
        $numbers = [];

        // Liczby zodiakalne
        if ($zodiacSign !== null && isset(self::ZODIAC_LUCKY_NUMBERS[$zodiacSign])) {
            $numbers = array_merge($numbers, self::ZODIAC_LUCKY_NUMBERS[$zodiacSign]);
        }

        // Liczby powiązane z Life Path Number
        if ($lifePathNumber !== null) {
            for ($i = $lifePathNumber; $i <= 80; $i += 9) {
                $numbers[] = $i;
            }
        }

        // Usuń duplikaty i ogranicz do zakresu 1-80
        $numbers = array_unique($numbers);
        $numbers = array_filter($numbers, fn ($n) => $n >= 1 && $n <= 80);

        // Jeśli za mało liczb, dodaj losowe
        while (count($numbers) < 20) {
            $numbers[] = random_int(1, 80);
            $numbers = array_unique($numbers);
        }

        return array_values($numbers);
    }

    /**
     * Generuje pojedynczy zestaw 5 liczb.
     *
     * @param array<int> $luckyNumbers
     * @param int $setIndex Indeks zestawu (dla różnorodności)
     * @return array<int>
     */
    private function generateSingleSet(array $luckyNumbers, ?int $lifePathNumber, int $setIndex): array
    {
        $set = [];

        // Zawsze dodaj Life Path Number jeśli jest w zakresie
        if ($lifePathNumber !== null && $lifePathNumber >= 1 && $lifePathNumber <= 80) {
            $set[] = $lifePathNumber;
        }

        // Mieszaj pulę szczęśliwych liczb z offsetem dla różnorodności
        $shuffled = $luckyNumbers;
        shuffle($shuffled);

        // Dodaj liczby do zestawu
        foreach ($shuffled as $number) {
            if (count($set) >= 5) {
                break;
            }

            if (! in_array($number, $set, true)) {
                $set[] = $number;
            }
        }

        // Jeśli nadal za mało, dodaj losowe
        while (count($set) < 5) {
            $random = random_int(1, 80);
            if (! in_array($random, $set, true)) {
                $set[] = $random;
            }
        }

        sort($set);

        return $set;
    }

    /**
     * Oblicza wyjaśnienie dla strategii ASTRO.
     */
    public function getExplanation(User $user): string
    {
        $zodiac = $user->zodiac_sign ?? 'nieznany';
        $lifePath = $user->life_path_number ?? 'nieznana';

        return "Liczba Drogi Życia {$lifePath}, znak zodiaku {$zodiac} - szczęśliwe liczby dobrane na podstawie numerologii i astrologii.";
    }
}
