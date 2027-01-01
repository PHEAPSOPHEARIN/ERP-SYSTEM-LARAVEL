<?php

namespace App\Repositories\Sales;

use App\Models\SalesOrder;
use App\Repositories\Repository;

class SalesOrderRepository extends Repository
{
    protected string $model = SalesOrder::class;

    protected array $with = ['customer', 'items.product'];

    public function countDraft(): int
    {
        return SalesOrder::where('status', 'draft')->count();
    }

    /**
     * @param  array<int, array{product_id: int, qty: int, price: float}>  $items
     */
    public function addItems(SalesOrder $order, array $items): void
    {
        $order->items()->createMany($items);
    }
}
