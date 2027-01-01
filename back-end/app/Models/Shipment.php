<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Database\Factories\ShipmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    /** @use HasFactory<ShipmentFactory> */
    use HasFactory, HasPublicUuid;

    protected $fillable = ['sales_order_id', 'address', 'status', 'shipped_at', 'delivered_at'];

    protected $casts = ['shipped_at' => 'datetime', 'delivered_at' => 'datetime'];

    public function salesOrder()
    {
        return $this->belongsTo(SalesOrder::class);
    }
}
