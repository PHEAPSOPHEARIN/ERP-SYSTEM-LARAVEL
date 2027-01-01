<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Http\Controllers\Api\V1\CrudController;
use App\Http\Requests\Api\V1\Inventory\AdjustStockRequest;
use App\Http\Requests\Api\V1\Inventory\ProductRequest;
use App\Http\Resources\Api\V1\Inventory\ProductResource;
use App\Services\Inventory\ProductService;

class ProductController extends CrudController
{
    protected string $request = ProductRequest::class;

    protected string $resource = ProductResource::class;

    public function __construct(private ProductService $products)
    {
        parent::__construct($products);
    }

    public function adjust(AdjustStockRequest $request, string $uuid): ProductResource
    {
        $data = $request->validated();

        return ProductResource::make($this->products->adjust($uuid, (int) $data['qty'], $data['note']));
    }
}
