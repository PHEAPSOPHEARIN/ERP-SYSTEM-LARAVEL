<?php

namespace Database\Factories;

use App\Models\SalesOrder;
use App\Models\Shipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sales_order_id' => SalesOrder::factory()->confirmed(),
            'address' => fake()->address(),
            'status' => 'pending',
        ];
    }

    public function shipped(): static
    {
        return $this->state(fn (): array => ['status' => 'shipped', 'shipped_at' => now()]);
    }

    public function delivered(): static
    {
        return $this->state(fn (): array => ['status' => 'delivered', 'shipped_at' => now()->subDay(), 'delivered_at' => now()]);
    }
}
