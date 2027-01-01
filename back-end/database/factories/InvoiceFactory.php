<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\SalesOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => fake()->unique()->numerify('INV-######'),
            'sales_order_id' => SalesOrder::factory()->confirmed(),
            'customer_id' => fn (array $attributes): int => SalesOrder::findOrFail($attributes['sales_order_id'])->customer_id,
            'amount' => fn (array $attributes): float => SalesOrder::findOrFail($attributes['sales_order_id'])->total,
            'status' => 'unpaid',
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (): array => ['status' => 'paid', 'paid_at' => now()]);
    }
}
