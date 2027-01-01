<?php

namespace App\Http\Resources\Api\V1\Inventory;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'sku' => $this->sku,
            'name' => $this->name,
            'unit' => $this->unit,
            'cost_price' => $this->cost_price,
            'sale_price' => $this->sale_price,
            'stock_qty' => $this->stock_qty,
            'reorder_level' => $this->reorder_level,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
