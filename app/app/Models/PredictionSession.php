<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model sesji predykcji.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string|null $dream_text
 * @property float $budget
 * @property \Carbon\Carbon $target_draw_date
 * @property string $target_time_slot afternoon|evening
 * @property array<string, mixed>|null $gemini_response
 * @property string|null $prompt_hash
 * @property array<int, float>|null $ml_scores
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property-read User|null $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Coupon> $coupons
 */
class PredictionSession extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'dream_text',
        'budget',
        'target_draw_date',
        'target_time_slot',
        'gemini_response',
        'prompt_hash',
        'ml_scores',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'prompt_hash',
        'ml_scores',
        'gemini_response',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'budget' => 'decimal:2',
            'target_draw_date' => 'date',
            'gemini_response' => 'array',
            'ml_scores' => 'array',
        ];
    }

    /**
     * Użytkownik, który utworzył sesję.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Kupony wygenerowane w tej sesji.
     *
     * @return HasMany<Coupon, $this>
     */
    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }

    /**
     * Kupony strategii CORE.
     *
     * @return HasMany<Coupon, $this>
     */
    public function coreCoupons(): HasMany
    {
        return $this->coupons()->where('strategy', 'core');
    }

    /**
     * Kupony strategii SHADOW.
     *
     * @return HasMany<Coupon, $this>
     */
    public function shadowCoupons(): HasMany
    {
        return $this->coupons()->where('strategy', 'shadow');
    }

    /**
     * Kupony strategii ASTRO.
     *
     * @return HasMany<Coupon, $this>
     */
    public function astroCoupons(): HasMany
    {
        return $this->coupons()->where('strategy', 'astro');
    }

    /**
     * Sprawdza czy sesja jest zweryfikowana (czy kupony mają wyniki).
     */
    public function isVerified(): bool
    {
        return $this->coupons()->whereNotNull('verified_at')->exists();
    }

    /**
     * Sprawdza czy można edytować sesję (tylko przed weryfikacją).
     */
    public function canBeEdited(): bool
    {
        return ! $this->isVerified();
    }

    /**
     * Generuje hash promptu dla cache'owania odpowiedzi Gemini.
     */
    public function generatePromptHash(): string
    {
        return hash('sha256', implode('|', [
            $this->dream_text ?? '',
            $this->target_draw_date->toDateString(),
            $this->target_time_slot,
        ]));
    }
}
