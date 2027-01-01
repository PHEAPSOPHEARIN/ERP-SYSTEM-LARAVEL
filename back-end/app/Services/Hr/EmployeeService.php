<?php

namespace App\Services\Hr;

use App\Repositories\Hr\EmployeeRepository;
use App\Services\CrudService;

class EmployeeService extends CrudService
{
    public function __construct(EmployeeRepository $records)
    {
        parent::__construct($records);
    }
}
