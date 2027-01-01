<?php

namespace App\Http\Resources\Api\V1\Sales;

use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Shipment */
class ShipmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'sales_order_id' => $this->sales_order_id,
            'address' => $this->address,
            'status' => $this->status,
            'shipped_at' => $this->shipped_at,
            'delivered_at' => $this->delivered_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'sales_order' => $this->whenLoaded('salesOrder', fn () => new SalesOrderResource($this->salesOrder)),
        ];
    }
}
