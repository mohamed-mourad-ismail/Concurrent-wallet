<?php

namespace Database\Factories;

use App\Models\Card;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Card>
 */
class CardFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'   => User::factory(),
            'last_four' => fake()->numerify('####'),
            'token'     => 'pm_' . fake()->unique()->bothify('??????????????'),
            'exp_month' => fake()->numberBetween(1, 12),
            'exp_year'  => now()->addYears(fake()->numberBetween(1, 5))->year,
        ];
    }
    public function expired(): static
    {
        return $this->state(fn () => [
            'exp_month' => 1,
            'exp_year'  => now()->subYear()->year,
        ]);
    }
}
