<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Walidacja częściowej aktualizacji profilu użytkownika.
 *
 * Endpoint: PATCH /api/user
 */
class PatchProfileRequest extends FormRequest
{
    /**
     * Określa czy użytkownik ma uprawnienia do wykonania żądania.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reguły walidacji dla żądania.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'string',
                'max:255',
            ],
            'birth_date' => [
                'sometimes',
                'date',
                'before:-18 years',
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
            'name.max' => 'Imię nie może przekraczać 255 znaków.',
            'birth_date.date' => 'Nieprawidłowy format daty.',
            'birth_date.before' => 'Musisz mieć co najmniej 18 lat.',
        ];
    }
}
