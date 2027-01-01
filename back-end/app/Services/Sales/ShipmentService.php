<?php

namespace App\Services\Sales;

use App\Models\SalesOrder;
use App\Models\Shipment;
use App\Repositories\Sales\ShipmentRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ShipmentService
{
    public function __construct(private ShipmentRepository $shipments) {}

    public function list(): Collection
    {
        return $this->shipments->all();
    }

    public function createForOrder(SalesOrder $order): void
    {
        $this->shipments->create(['sales_order_id' => $order->id, 'address' => $order->customer->address]);
    }

    public function ship(string $uuid): Shipment
    {
        return $this->advance($uuid, 'pending', 'shipped', 'shipped_at');
    }

    public function deliver(string $uuid): Shipment
    {
        return $this->advance($uuid, 'shipped', 'delivered', 'delivered_at');
    }

    private function advance(string $uuid, string $from, string $to, string $timestamp): Shipment
    {
        return DB::transaction(function () use ($uuid, $from, $to, $timestamp): Shipment {
            $shipment = $this->shipments->lockByUuid($uuid);
            abort_unless($shipment->status === $from, 422, "Only a {$from} shipment can be marked {$to}.");

            return $this->shipments->update($shipment, ['status' => $to, $timestamp => now()]);
        });
    }
}
