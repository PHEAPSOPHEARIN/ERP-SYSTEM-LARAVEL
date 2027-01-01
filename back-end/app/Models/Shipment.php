<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    protected $fillable = ["sales_order_id", "address", "status", "shipped_at", "delivered_at"];

    protected $casts = ["shipped_at" => "datetime", "delivered_at" => "datetime"];

    public function salesOrder()
    {
        return $this->belongsTo(SalesOrder::class);
    }
}
