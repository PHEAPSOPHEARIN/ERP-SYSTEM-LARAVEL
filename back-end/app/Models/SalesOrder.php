<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Database\Factories\SalesOrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesOrder extends Model
{
    /** @use HasFactory<SalesOrderFactory> */
    use HasFactory, HasPublicUuid;

    protected $fillable = ['number', 'customer_id', 'status', 'total'];

    protected $casts = ['total' => 'float'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(SalesOrderItem::class);
    }
}
