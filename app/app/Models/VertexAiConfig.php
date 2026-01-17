<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model konfiguracji Vertex AI użytkownika.
 *
 * Przechowuje zaszyfrowany klucz Service Account oraz ustawienia
 * regionu dla integracji z Google Cloud Vertex AI.
 *
 * @property int $id
 * @property int $user_id
 * @property string $project_id
 * @property string $service_account_key_encrypted
 * @property string $region
 * @property string $model_id
 * @property bool $enabled
 * @property \Carbon\Carbon|null $last_test_at
 * @property bool|null $last_test_success
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property-read User $user
 */
class VertexAiConfig extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'project_id',
        'service_account_key_encrypted',
        'region',
        'model_id',
        'enabled',
        'last_test_at',
        'last_test_success',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'service_account_key_encrypted',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'last_test_at' => 'datetime',
            'last_test_success' => 'boolean',
        ];
    }

    /**
     * Użytkownik, do którego należy ta konfiguracja.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
