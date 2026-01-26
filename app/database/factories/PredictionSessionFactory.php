<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PredictionSession>
 */
class PredictionSessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'dream_text' => fake()->paragraph(),
            'budget' => fake()->randomFloat(2, 10, 100),
            'target_draw_date' => fake()->date(),
            'target_time_slot' => fake()->randomElement(['afternoon', 'evening']),
            'gemini_response' => null,
            'prompt_hash' => null,
            'ml_scores' => null,
        ];
    }
}
