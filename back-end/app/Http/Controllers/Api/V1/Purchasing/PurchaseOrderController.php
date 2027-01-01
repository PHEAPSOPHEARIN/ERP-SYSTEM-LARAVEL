<?php

namespace App\Http\Controllers\Api\V1\Purchasing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Purchasing\StorePurchaseOrderRequest;
use App\Http\Resources\Api\V1\Purchasing\PurchaseOrderResource;
use App\Services\Purchasing\PurchaseOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PurchaseOrderController extends Controller
{
    public function __construct(private PurchaseOrderService $orders) {}

    public function index(): AnonymousResourceCollection
    {
        return PurchaseOrderResource::collection($this->orders->list());
    }

    public function store(StorePurchaseOrderRequest $request): JsonResponse
    {
        return PurchaseOrderResource::make($this->orders->create($request->validated()))->response()->setStatusCode(201);
    }

    public function receive(string $uuid): PurchaseOrderResource
    {
        return PurchaseOrderResource::make($this->orders->receive($uuid));
    }

    public function cancel(string $uuid): PurchaseOrderResource
    {
        return PurchaseOrderResource::make($this->orders->cancel($uuid));
    }
}
