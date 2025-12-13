<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Models\PredictionSession;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Walidacja żądania aktualizacji sesji predykcji.
 *
 * Endpoint: PUT /api/sessions/{id}
 * Dozwolona tylko aktualizacja dream_text przed weryfikacją kuponów.
 */
class UpdatePredictionRequest extends FormRequest
{
    /**
     * Określa czy użytkownik ma uprawnienia do wykonania żądania.
     */
    public function authorize(): bool
    {
        /** @var PredictionSession|null $session */
        $session = $this->route('session');

        if ($session === null) {
            return false;
        }

        // Sprawdź czy sesja należy do użytkownika i czy można ją edytować
        return $session->user_id === $this->user()?->id
            && $session->canBeEdited();
    }

    /**
     * Reguły walidacji dla żądania.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'dream_text' => [
                'nullable',
                'string',
                'min:10',
                'max:500',
            ],
        ];
    }

    /**
     * Niestandardowe komunikaty błędów walidacji.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dream_text.min' => 'Opis snu musi mieć co najmniej 10 znaków.',
            'dream_text.max' => 'Opis snu nie może przekraczać 500 znaków.',
        ];
    }
}
