<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory, HasPublicUuid;

    protected $fillable = ['date', 'type', 'category', 'amount', 'description', 'source'];

    protected $casts = ['date' => 'date:Y-m-d', 'amount' => 'float'];
}
