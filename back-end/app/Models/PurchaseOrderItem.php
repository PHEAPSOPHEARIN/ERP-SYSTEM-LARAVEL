<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Database\Factories\PurchaseOrderItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    /** @use HasFactory<PurchaseOrderItemFactory> */
    use HasFactory, HasPublicUuid;

    public $timestamps = false;

    protected $fillable = ['product_id', 'qty', 'price'];

    protected $casts = ['qty' => 'integer', 'price' => 'float'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
