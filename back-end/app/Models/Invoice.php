<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = ["number", "sales_order_id", "customer_id", "amount", "status", "paid_at"];

    protected $casts = ["amount" => "float", "paid_at" => "datetime"];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function salesOrder()
    {
        return $this->belongsTo(SalesOrder::class);
    }
}
