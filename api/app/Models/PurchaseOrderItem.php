<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = ["product_id", "qty", "price"];

    protected $casts = ["qty" => "integer", "price" => "float"];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
