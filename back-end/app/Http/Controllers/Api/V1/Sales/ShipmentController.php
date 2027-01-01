<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\Sales\ShipmentService;
use Illuminate\Database\Eloquent\Collection;

class ShipmentController extends Controller
{
    public function __construct(private ShipmentService $shipments) {}

    public function index(): Collection
    {
        return $this->shipments->list();
    }

    public function ship(string $uuid): Shipment
    {
        return $this->shipments->ship($uuid);
    }

    public function deliver(string $uuid): Shipment
    {
        return $this->shipments->deliver($uuid);
    }
}
