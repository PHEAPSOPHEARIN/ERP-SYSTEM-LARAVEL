<?php

namespace App\Repositories\Hr;

use App\Models\Payroll;
use App\Repositories\Repository;

class PayrollRepository extends Repository
{
    protected string $model = Payroll::class;

    protected array $with = ['employee'];
}
