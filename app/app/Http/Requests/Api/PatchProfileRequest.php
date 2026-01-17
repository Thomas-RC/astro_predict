<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class PatchProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'birth_date' => [
                'sometimes',
                'date',
                'before:-18 years', // Minimum 18 years old
                'after:-100 years', // Maximum 100 years old
            ],
        ];
    }

    /**
     * Get custom error messages for validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.max' => 'Imię nie może być dłuższe niż 255 znaków.',
            'birth_date.date' => 'Nieprawidłowy format daty.',
            'birth_date.before' => 'Musisz mieć ukończone 18 lat.',
            'birth_date.after' => 'Nieprawidłowa data urodzenia.',
        ];
    }
}
