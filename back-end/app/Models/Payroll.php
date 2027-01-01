<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Database\Factories\PayrollFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    /** @use HasFactory<PayrollFactory> */
    use HasFactory, HasPublicUuid;

    protected $fillable = ['employee_id', 'period', 'basic', 'bonus', 'deduction', 'net', 'status'];

    protected $casts = ['basic' => 'float', 'bonus' => 'float', 'deduction' => 'float', 'net' => 'float'];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
