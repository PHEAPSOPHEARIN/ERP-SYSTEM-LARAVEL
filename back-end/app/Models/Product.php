<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ["sku", "name", "unit", "cost_price", "sale_price", "reorder_level"];

    protected $attributes = ["stock_qty" => 0];

    protected $casts = ["cost_price" => "float", "sale_price" => "float", "stock_qty" => "integer", "reorder_level" => "integer"];

    /** The only way stock changes, so every change leaves a movement record. */
    public function moveStock(int $qty, string $reference, ?string $note = null): void
    {
        $this->increment("stock_qty", $qty);
        StockMovement::create(["product_id" => $this->id, "qty" => $qty, "reference" => $reference, "note" => $note]);
    }
}
