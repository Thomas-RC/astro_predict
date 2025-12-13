<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Walidacja żądania tworzenia nowej sesji predykcji.
 *
 * Endpoint: POST /api/sessions
 */
class StorePredictionRequest extends FormRequest
{
    /**
     * Określa czy użytkownik ma uprawnienia do wykonania żądania.
     */
    public function authorize(): bool
    {
        return true; // Autoryzacja przez middleware auth:sanctum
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
            'budget' => [
                'required',
                'numeric',
                'min:7.50',  // 3 kupony × 2.50 PLN
                'max:1000',
            ],
            'target_draw_date' => [
                'required',
                'date',
                'after_or_equal:today',
                'before:+7 days',
            ],
            'target_time_slot' => [
                'required',
                Rule::in(['afternoon', 'evening']),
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
            'budget.required' => 'Budżet jest wymagany.',
            'budget.numeric' => 'Budżet musi być liczbą.',
            'budget.min' => 'Minimalny budżet to 7.50 PLN (3 kupony × 2.50 PLN).',
            'budget.max' => 'Maksymalny budżet to 1000 PLN.',
            'target_draw_date.required' => 'Data losowania jest wymagana.',
            'target_draw_date.date' => 'Nieprawidłowy format daty.',
            'target_draw_date.after_or_equal' => 'Data losowania musi być dzisiejsza lub późniejsza.',
            'target_draw_date.before' => 'Data losowania nie może być późniejsza niż 7 dni od dziś.',
            'target_time_slot.required' => 'Slot czasowy jest wymagany.',
            'target_time_slot.in' => 'Slot czasowy musi być "afternoon" lub "evening".',
        ];
    }

    /**
     * Niestandardowe nazwy atrybutów dla komunikatów błędów.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'dream_text' => 'opis snu',
            'budget' => 'budżet',
            'target_draw_date' => 'data losowania',
            'target_time_slot' => 'slot czasowy',
        ];
    }
}
