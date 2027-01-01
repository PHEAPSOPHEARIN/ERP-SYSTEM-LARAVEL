<?php

namespace App\Http\Controllers\Api\V1\Hr;

use App\Http\Controllers\Api\V1\CrudController;
use App\Http\Requests\Api\V1\Hr\EmployeeRequest;
use App\Http\Resources\Api\V1\Hr\EmployeeResource;
use App\Services\Hr\EmployeeService;

class EmployeeController extends CrudController
{
    protected string $request = EmployeeRequest::class;

    protected string $resource = EmployeeResource::class;

    public function __construct(EmployeeService $service)
    {
        parent::__construct($service);
    }
}
