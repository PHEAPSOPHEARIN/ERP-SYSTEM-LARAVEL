<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $fillable = ["name", "position", "department", "phone", "salary", "hired_at", "status"];

    protected $casts = ["salary" => "float", "hired_at" => "date:Y-m-d"];
}
