<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Api\V1\CrudController;
use App\Http\Requests\Api\V1\Finance\TransactionRequest;
use App\Http\Resources\Api\V1\Finance\TransactionResource;
use App\Services\Finance\TransactionService;

class TransactionController extends CrudController
{
    protected string $request = TransactionRequest::class;

    protected string $resource = TransactionResource::class;

    public function __construct(TransactionService $service)
    {
        parent::__construct($service);
    }
}
