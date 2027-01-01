<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Sales\ShipmentResource;
use App\Services\Sales\ShipmentService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ShipmentController extends Controller
{
    public function __construct(private ShipmentService $shipments) {}

    public function index(): AnonymousResourceCollection
    {
        return ShipmentResource::collection($this->shipments->list());
    }

    public function ship(string $uuid): ShipmentResource
    {
        return ShipmentResource::make($this->shipments->ship($uuid));
    }

    public function deliver(string $uuid): ShipmentResource
    {
        return ShipmentResource::make($this->shipments->deliver($uuid));
    }
}
