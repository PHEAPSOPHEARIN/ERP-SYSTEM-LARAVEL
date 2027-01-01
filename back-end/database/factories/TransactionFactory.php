<?php

namespace Database\Factories;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => fake()->dateTimeBetween('-1 year'),
            'type' => fake()->randomElement(['income', 'expense']),
            'category' => fake()->randomElement(['Sales', 'Rent', 'Utilities']),
            'amount' => fake()->randomFloat(2, 1, 1000),
            'description' => fake()->sentence(),
        ];
    }

    public function income(): static
    {
        return $this->state(fn (): array => ['type' => 'income']);
    }

    public function expense(): static
    {
        return $this->state(fn (): array => ['type' => 'expense']);
    }
}
