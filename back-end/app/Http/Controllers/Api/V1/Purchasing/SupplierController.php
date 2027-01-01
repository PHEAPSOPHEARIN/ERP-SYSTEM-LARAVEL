<?php

namespace App\Http\Controllers\Api\V1\Purchasing;

use App\Http\Controllers\Api\V1\CrudController;
use App\Http\Requests\Api\V1\Purchasing\SupplierRequest;
use App\Http\Resources\Api\V1\Purchasing\SupplierResource;
use App\Services\Purchasing\SupplierService;

class SupplierController extends CrudController
{
    protected string $request = SupplierRequest::class;

    protected string $resource = SupplierResource::class;

    public function __construct(SupplierService $service)
    {
        parent::__construct($service);
    }
}
