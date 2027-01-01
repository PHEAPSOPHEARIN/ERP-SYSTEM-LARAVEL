<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = ["date", "type", "category", "amount", "description", "source"];

    protected $casts = ["date" => "date:Y-m-d", "amount" => "float"];
}
