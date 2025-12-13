<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Model losowania Multi Multi.
 *
 * @property int $id
 * @property \Carbon\Carbon $draw_date
 * @property string $time_slot afternoon|evening
 * @property array<int> $numbers Tablica 5 liczb [1-80]
 * @property int|null $n1 Virtual column
 * @property int|null $n2 Virtual column
 * @property int|null $n3 Virtual column
 * @property int|null $n4 Virtual column
 * @property int|null $n5 Virtual column
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 */
class Draw extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'draw_date',
        'time_slot',
        'numbers',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'draw_date' => 'date',
            'numbers' => 'array',
        ];
    }

    /**
     * Pobiera najnowsze losowania (domyślnie 30 dla ML).
     *
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection<int, Draw>
     */
    public static function getRecent(int $limit = 30): \Illuminate\Database\Eloquent\Collection
    {
        return static::query()
            ->orderByDesc('draw_date')
            ->orderByDesc('time_slot')
            ->limit($limit)
            ->get();
    }

    /**
     * Pobiera najnowsze losowanie.
     */
    public static function getLatest(): ?self
    {
        return static::query()
            ->orderByDesc('draw_date')
            ->orderByDesc('time_slot')
            ->first();
    }

    /**
     * Znajduje losowanie dla konkretnej daty i slotu czasowego.
     */
    public static function findByDateAndSlot(\Carbon\Carbon $date, string $slot): ?self
    {
        return static::query()
            ->where('draw_date', $date->toDateString())
            ->where('time_slot', $slot)
            ->first();
    }
}
