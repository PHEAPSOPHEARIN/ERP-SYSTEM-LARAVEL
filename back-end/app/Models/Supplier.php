<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
    use HasFactory, HasPublicUuid;

    protected $fillable = ['name', 'phone', 'email', 'address'];
}
