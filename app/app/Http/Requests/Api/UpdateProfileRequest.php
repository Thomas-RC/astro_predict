<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Walidacja pełnej aktualizacji profilu użytkownika.
 *
 * Endpoint: PUT /api/user
 */
class UpdateProfileRequest extends FormRequest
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
                'required',
                'string',
                'max:255',
            ],
            'birth_date' => [
                'required',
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
            'name.required' => 'Imię jest wymagane.',
            'name.max' => 'Imię nie może przekraczać 255 znaków.',
            'birth_date.required' => 'Data urodzenia jest wymagana.',
            'birth_date.date' => 'Nieprawidłowy format daty.',
            'birth_date.before' => 'Musisz mieć co najmniej 18 lat.',
        ];
    }
}
