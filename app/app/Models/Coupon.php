<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model kuponu loteryjnego.
 *
 * @property int $id
 * @property int $prediction_session_id
 * @property string $strategy core|shadow|astro
 * @property array<int> $numbers Tablica 5 liczb [1-80]
 * @property float|null $ml_confidence
 * @property string $status pending|lost|hit_3|hit_4|hit_5
 * @property \Carbon\Carbon $target_draw_date
 * @property string $target_time_slot afternoon|evening
 * @property \Carbon\Carbon|null $verified_at
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property-read PredictionSession $predictionSession
 */
class Coupon extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_LOST = 'lost';

    public const STATUS_HIT_3 = 'hit_3';

    public const STATUS_HIT_4 = 'hit_4';

    public const STATUS_HIT_5 = 'hit_5';

    public const STRATEGY_CORE = 'core';

    public const STRATEGY_SHADOW = 'shadow';

    public const STRATEGY_ASTRO = 'astro';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'prediction_session_id',
        'strategy',
        'numbers',
        'ml_confidence',
        'status',
        'target_draw_date',
        'target_time_slot',
        'verified_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numbers' => 'array',
            'ml_confidence' => 'decimal:4',
            'target_draw_date' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Sesja predykcji, do której należy kupon.
     *
     * @return BelongsTo<PredictionSession, $this>
     */
    public function predictionSession(): BelongsTo
    {
        return $this->belongsTo(PredictionSession::class);
    }

    /**
     * Sprawdza czy kupon jest oczekujący na weryfikację.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Sprawdza czy kupon jest trafiony (3+ liczby).
     */
    public function isHit(): bool
    {
        return in_array($this->status, [
            self::STATUS_HIT_3,
            self::STATUS_HIT_4,
            self::STATUS_HIT_5,
        ], true);
    }

    /**
     * Weryfikuje kupon względem wyników losowania.
     *
     * @param  array<int>  $drawnNumbers
     */
    public function verify(array $drawnNumbers): void
    {
        $matchCount = count(array_intersect($this->numbers, $drawnNumbers));

        $this->status = match (true) {
            $matchCount >= 5 => self::STATUS_HIT_5,
            $matchCount === 4 => self::STATUS_HIT_4,
            $matchCount === 3 => self::STATUS_HIT_3,
            default => self::STATUS_LOST,
        };

        $this->verified_at = now();
        $this->save();
    }

    /**
     * Pobiera kupony oczekujące na weryfikację dla danego losowania.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Coupon>
     */
    public static function getPendingForDraw(\Carbon\Carbon $date, string $slot): \Illuminate\Database\Eloquent\Collection
    {
        return static::query()
            ->where('status', self::STATUS_PENDING)
            ->where('target_draw_date', $date->toDateString())
            ->where('target_time_slot', $slot)
            ->get();
    }
}
