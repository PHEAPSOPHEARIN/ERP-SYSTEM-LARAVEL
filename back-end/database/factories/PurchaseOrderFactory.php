<?php

namespace Database\Factories;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseOrder>
 */
class PurchaseOrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => fake()->unique()->numerify('PO-######'),
            'supplier_id' => Supplier::factory(),
            'status' => 'ordered',
            'total' => fake()->randomFloat(2, 10, 1000),
        ];
    }

    public function received(): static
    {
        return $this->state(fn (): array => ['status' => 'received']);
    }

    /** Adds line items and sets the total to match them. */
    public function withItems(int $count = 2): static
    {
        return $this->has(PurchaseOrderItem::factory()->count($count), 'items')
            ->afterCreating(fn (PurchaseOrder $order) => $order->update([
                'total' => round($order->items()->get()->sum(fn (PurchaseOrderItem $item) => $item->qty * $item->price), 2),
            ]));
    }
}
