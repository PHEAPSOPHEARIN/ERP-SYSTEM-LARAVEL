<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    protected $fillable = ["employee_id", "period", "basic", "bonus", "deduction", "net", "status"];

    protected $casts = ["basic" => "float", "bonus" => "float", "deduction" => "float", "net" => "float"];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
