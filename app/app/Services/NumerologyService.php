<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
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

    /**
     * Calculate Life Path Number from birth date
     *
     * The Life Path Number is calculated by reducing the birth date
     * to a single digit (1-9) or master number (11, 22, 33)
     *
     * @param Carbon|string $birthDate
     * @return int Life Path Number (1-9, 11, 22, or 33)
     */
    public function calculateLifePathNumber(Carbon|string $birthDate): int
    {
        if (is_string($birthDate)) {
            $birthDate = Carbon::parse($birthDate);
        }

        // Get day, month, and year as separate numbers
        $day = $birthDate->day;
        $month = $birthDate->month;
        $year = $birthDate->year;

        // Reduce each component to single digit or master number
        $dayReduced = $this->reduceToSingleDigit($day);
        $monthReduced = $this->reduceToSingleDigit($month);
        $yearReduced = $this->reduceToSingleDigit($year);

        // Sum all reduced components
        $sum = $dayReduced + $monthReduced + $yearReduced;

        // Reduce the final sum to single digit or master number
        return $this->reduceToSingleDigit($sum);
    }

    /**
     * Get Zodiac Sign from birth date
     *
     * @param Carbon|string $birthDate
     * @return string Zodiac sign name in Polish
     */
    public function getZodiacSign(Carbon|string $birthDate): string
    {
        if (is_string($birthDate)) {
            $birthDate = Carbon::parse($birthDate);
        }

        $month = $birthDate->month;
        $day = $birthDate->day;

        return match (true) {
            ($month === 3 && $day >= 21) || ($month === 4 && $day <= 19) => 'Baran',
            ($month === 4 && $day >= 20) || ($month === 5 && $day <= 20) => 'Byk',
            ($month === 5 && $day >= 21) || ($month === 6 && $day <= 20) => 'Bliźnięta',
            ($month === 6 && $day >= 21) || ($month === 7 && $day <= 22) => 'Rak',
            ($month === 7 && $day >= 23) || ($month === 8 && $day <= 22) => 'Lew',
            ($month === 8 && $day >= 23) || ($month === 9 && $day <= 22) => 'Panna',
            ($month === 9 && $day >= 23) || ($month === 10 && $day <= 22) => 'Waga',
            ($month === 10 && $day >= 23) || ($month === 11 && $day <= 21) => 'Skorpion',
            ($month === 11 && $day >= 22) || ($month === 12 && $day <= 21) => 'Strzelec',
            ($month === 12 && $day >= 22) || ($month === 1 && $day <= 19) => 'Koziorożec',
            ($month === 1 && $day >= 20) || ($month === 2 && $day <= 18) => 'Wodnik',
            ($month === 2 && $day >= 19) || ($month === 3 && $day <= 20) => 'Ryby',
            default => 'Unknown',
        };
    }

    /**
     * Reduce a number to single digit (1-9) or master number (11, 22, 33)
     *
     * @param int $number
     * @return int
     */
    private function reduceToSingleDigit(int $number): int
    {
        while ($number > 9) {
            // Check for master numbers
            if (in_array($number, [11, 22, 33])) {
                return $number;
            }

            // Sum the digits
            $number = array_sum(str_split((string) $number));
        }

        return $number;
    }

    /**
     * Get complete numerology profile for a user
     *
     * @param Carbon|string $birthDate
     * @return array
     */
    public function getProfile(Carbon|string $birthDate): array
    {
        return [
            'life_path_number' => $this->calculateLifePathNumber($birthDate),
            'zodiac_sign' => $this->getZodiacSign($birthDate),
        ];
    }
}
