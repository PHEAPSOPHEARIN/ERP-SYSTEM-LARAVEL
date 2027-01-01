<?php

namespace App\Http\Controllers\Api\V1\Hr;

use App\Http\Controllers\Api\V1\CrudController;
use App\Http\Requests\Api\V1\Hr\PayrollRequest;
use App\Http\Resources\Api\V1\Hr\PayrollResource;
use App\Services\Hr\PayrollService;

class PayrollController extends CrudController
{
    protected string $request = PayrollRequest::class;

    protected string $resource = PayrollResource::class;

    public function __construct(private PayrollService $payrolls)
    {
        parent::__construct($payrolls);
    }

    public function pay(string $uuid): PayrollResource
    {
        return PayrollResource::make($this->payrolls->pay($uuid));
    }
}
