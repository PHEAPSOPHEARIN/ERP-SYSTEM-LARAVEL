<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Http\Controllers\Api\V1\CrudController;
use App\Http\Requests\Api\V1\Sales\CustomerRequest;
use App\Http\Resources\Api\V1\Sales\CustomerResource;
use App\Services\Sales\CustomerService;

class CustomerController extends CrudController
{
    protected string $request = CustomerRequest::class;

    protected string $resource = CustomerResource::class;

    public function __construct(CustomerService $service)
    {
        parent::__construct($service);
    }
}
