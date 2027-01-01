<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use Illuminate\Support\Facades\DB;

class ShipmentController extends Controller
{
    public function index()
    {
        return Shipment::with(['salesOrder.customer', 'salesOrder.items.product'])->latest('id')->get();
    }

    public function ship(int $id)
    {
        return $this->advance($id, 'pending', 'shipped', 'shipped_at');
    }

    public function deliver(int $id)
    {
        return $this->advance($id, 'shipped', 'delivered', 'delivered_at');
    }

    private function advance(int $id, string $from, string $to, string $timestamp)
    {
        return DB::transaction(function () use ($id, $from, $to, $timestamp) {
            $shipment = Shipment::lockForUpdate()->findOrFail($id);
            abort_unless($shipment->status === $from, 422, "Only a {$from} shipment can be marked {$to}.");
            $shipment->update(['status' => $to, $timestamp => now()]);

            return $shipment;
        });
    }
}
