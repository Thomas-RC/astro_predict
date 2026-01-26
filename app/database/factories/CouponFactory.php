<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Coupon>
 */
class CouponFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'prediction_session_id' => \App\Models\PredictionSession::factory(),
            'strategy' => fake()->randomElement(['core', 'shadow', 'astro']),
            'numbers' => fake()->randomElements(range(1, 80), 5),
            'ml_confidence' => fake()->randomFloat(4, 0, 1),
            'status' => 'pending',
            'target_draw_date' => fake()->date(),
            'target_time_slot' => fake()->randomElement(['afternoon', 'evening']),
            'verified_at' => null,
        ];
    }
}
