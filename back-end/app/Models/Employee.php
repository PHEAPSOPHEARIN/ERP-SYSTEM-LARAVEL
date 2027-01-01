<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory, HasPublicUuid;

    protected $fillable = ['name', 'position', 'department', 'phone', 'salary', 'hired_at', 'status'];

    protected $casts = ['salary' => 'float', 'hired_at' => 'date:Y-m-d'];
}
