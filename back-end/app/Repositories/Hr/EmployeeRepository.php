<?php

namespace App\Repositories\Hr;

use App\Models\Employee;
use App\Repositories\Repository;

class EmployeeRepository extends Repository
{
    protected string $model = Employee::class;

    public function countActive(): int
    {
        return Employee::where('status', 'active')->count();
    }
}
