<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalesOrder>
 */
class SalesOrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => fake()->unique()->numerify('SO-######'),
            'customer_id' => Customer::factory(),
            'status' => 'draft',
            'total' => fake()->randomFloat(2, 10, 1000),
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (): array => ['status' => 'confirmed']);
    }

    /** Adds line items and sets the total to match them. */
    public function withItems(int $count = 2): static
    {
        return $this->has(SalesOrderItem::factory()->count($count), 'items')
            ->afterCreating(fn (SalesOrder $order) => $order->update([
                'total' => round($order->items()->get()->sum(fn (SalesOrderItem $item) => $item->qty * $item->price), 2),
            ]));
    }
}
