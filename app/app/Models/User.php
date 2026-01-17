<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Model użytkownika aplikacji "Asystent Gier Liczbowych".
 *
 * @property int $id
 * @property string $google_id
 * @property string $email
 * @property string|null $name
 * @property \Carbon\Carbon|null $birth_date
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, PredictionSession> $predictionSessions
 * @property-read VertexAiConfig|null $vertexAiConfig
 */
class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'google_id',
        'email',
        'name',
        'birth_date',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'google_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    /**
     * Sesje predykcji użytkownika.
     *
     * @return HasMany<PredictionSession, $this>
     */
    public function predictionSessions(): HasMany
    {
        return $this->hasMany(PredictionSession::class);
    }

    /**
     * Konfiguracja Vertex AI użytkownika.
     *
     * @return HasOne<VertexAiConfig, $this>
     */
    public function vertexAiConfig(): HasOne
    {
        return $this->hasOne(VertexAiConfig::class);
    }

    /**
     * Sprawdza czy użytkownik ma skonfigurowane i włączone Vertex AI.
     */
    public function hasVertexAiConfigured(): bool
    {
        return $this->vertexAiConfig !== null
            && $this->vertexAiConfig->enabled
            && ! empty($this->vertexAiConfig->service_account_key_encrypted);
    }

    /**
     * Oblicza znak zodiaku na podstawie daty urodzenia.
     */
    public function getZodiacSignAttribute(): ?string
    {
        if ($this->birth_date === null) {
            return null;
        }

        $day = (int) $this->birth_date->format('d');
        $month = (int) $this->birth_date->format('m');

        return match (true) {
            ($month === 1 && $day >= 20) || ($month === 2 && $day <= 18) => 'Wodnik',
            ($month === 2 && $day >= 19) || ($month === 3 && $day <= 20) => 'Ryby',
            ($month === 3 && $day >= 21) || ($month === 4 && $day <= 19) => 'Baran',
            ($month === 4 && $day >= 20) || ($month === 5 && $day <= 20) => 'Byk',
            ($month === 5 && $day >= 21) || ($month === 6 && $day <= 20) => 'Bliźnięta',
            ($month === 6 && $day >= 21) || ($month === 7 && $day <= 22) => 'Rak',
            ($month === 7 && $day >= 23) || ($month === 8 && $day <= 22) => 'Lew',
            ($month === 8 && $day >= 23) || ($month === 9 && $day <= 22) => 'Panna',
            ($month === 9 && $day >= 23) || ($month === 10 && $day <= 22) => 'Waga',
            ($month === 10 && $day >= 23) || ($month === 11 && $day <= 21) => 'Skorpion',
            ($month === 11 && $day >= 22) || ($month === 12 && $day <= 21) => 'Strzelec',
            default => 'Koziorożec',
        };
    }

    /**
     * Oblicza Liczbę Drogi Życia (numerologia) na podstawie daty urodzenia.
     */
    public function getLifePathNumberAttribute(): ?int
    {
        if ($this->birth_date === null) {
            return null;
        }

        $dateString = $this->birth_date->format('Ymd');
        $sum = array_sum(str_split($dateString));

        // Redukuj do pojedynczej cyfry (oprócz 11, 22, 33 - master numbers)
        while ($sum > 9 && ! in_array($sum, [11, 22, 33], true)) {
            $sum = array_sum(str_split((string) $sum));
        }

        return $sum;
    }
}
