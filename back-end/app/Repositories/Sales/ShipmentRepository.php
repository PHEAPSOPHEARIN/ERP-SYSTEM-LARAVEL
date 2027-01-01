<?php

namespace App\Repositories\Sales;

use App\Models\Shipment;
use App\Repositories\Repository;

class ShipmentRepository extends Repository
{
    protected string $model = Shipment::class;

    protected array $with = ['salesOrder.customer', 'salesOrder.items.product'];

    public function countUndelivered(): int
    {
        return Shipment::where('status', '!=', 'delivered')->count();
    }
}
