<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => fake()->unique()->bothify('SKU-#####'),
            'name' => ucfirst(fake()->words(2, true)),
            'unit' => fake()->randomElement(['pcs', 'box', 'kg']),
            'cost_price' => fake()->randomFloat(2, 1, 100),
            'sale_price' => fn (array $attributes): float => round($attributes['cost_price'] * 1.3, 2),
            'stock_qty' => fake()->numberBetween(20, 100),
            'reorder_level' => 10,
        ];
    }

    public function lowStock(): static
    {
        return $this->state(fn (): array => ['stock_qty' => 2, 'reorder_level' => 10]);
    }
}
