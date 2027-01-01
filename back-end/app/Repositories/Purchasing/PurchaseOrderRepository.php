<?php

namespace App\Repositories\Purchasing;

use App\Models\PurchaseOrder;
use App\Repositories\Repository;

class PurchaseOrderRepository extends Repository
{
    protected string $model = PurchaseOrder::class;

    protected array $with = ['supplier', 'items.product'];

    public function countOpen(): int
    {
        return PurchaseOrder::where('status', 'ordered')->count();
    }

    /**
     * @param  array<int, array{product_id: int, qty: int, price: float}>  $items
     */
    public function addItems(PurchaseOrder $order, array $items): void
    {
        $order->items()->createMany($items);
    }
}
