<?php

namespace Database\Factories;

use App\Models\Model;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Model>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'card_id'         => Card::factory(),
            'user_id'         => fn (array $attributes) => Card::find($attributes['card_id'])->user_id,
            'amount'          => 5000,
            'status'          => 'pending',
            'transaction_id'  => null,
            'idempotency_key' => fake()->uuid(),
        ];
    }

    public function succeeded(): static
    {
        return $this->state(fn () => [
            'status'         => 'succeeded',
            'transaction_id' => 'pi_' . fake()->unique()->bothify('??????????????'),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn () => ['status' => 'failed']);
    }

}
