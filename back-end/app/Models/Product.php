<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasPublicUuid;

    protected $fillable = ['sku', 'name', 'unit', 'cost_price', 'sale_price', 'reorder_level'];

    protected $attributes = ['stock_qty' => 0];

    protected $casts = ['cost_price' => 'float', 'sale_price' => 'float', 'stock_qty' => 'integer', 'reorder_level' => 'integer'];
}
