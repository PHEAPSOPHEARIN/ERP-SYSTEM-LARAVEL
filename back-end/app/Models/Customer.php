<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, HasPublicUuid;

    protected $fillable = ['name', 'phone', 'email', 'address'];
}
