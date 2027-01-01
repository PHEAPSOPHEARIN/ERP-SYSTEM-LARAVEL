<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Sales\StoreSalesOrderRequest;
use App\Http\Resources\Api\V1\Sales\SalesOrderResource;
use App\Services\Sales\SalesOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SalesOrderController extends Controller
{
    public function __construct(private SalesOrderService $orders) {}

    public function index(): AnonymousResourceCollection
    {
        return SalesOrderResource::collection($this->orders->list());
    }

    public function store(StoreSalesOrderRequest $request): JsonResponse
    {
        return SalesOrderResource::make($this->orders->create($request->validated()))->response()->setStatusCode(201);
    }

    public function confirm(string $uuid): SalesOrderResource
    {
        return SalesOrderResource::make($this->orders->confirm($uuid));
    }

    public function cancel(string $uuid): SalesOrderResource
    {
        return SalesOrderResource::make($this->orders->cancel($uuid));
    }
}
