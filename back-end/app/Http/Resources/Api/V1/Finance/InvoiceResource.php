<?php

namespace App\Http\Resources\Api\V1\Finance;

use App\Http\Resources\Api\V1\Sales\CustomerResource;
use App\Http\Resources\Api\V1\Sales\SalesOrderResource;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Invoice */
class InvoiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'number' => $this->number,
            'sales_order_id' => $this->sales_order_id,
            'customer_id' => $this->customer_id,
            'amount' => $this->amount,
            'status' => $this->status,
            'paid_at' => $this->paid_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'customer' => $this->whenLoaded('customer', fn () => new CustomerResource($this->customer)),
            'sales_order' => $this->whenLoaded('salesOrder', fn () => new SalesOrderResource($this->salesOrder)),
        ];
    }
}
