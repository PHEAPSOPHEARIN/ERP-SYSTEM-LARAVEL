<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Http\Controllers\Controller;
use App\Models\SalesOrder;
use App\Services\Sales\SalesOrderService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalesOrderController extends Controller
{
    public function __construct(private SalesOrderService $orders) {}

    public function index(): Collection
    {
        return $this->orders->list();
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        return response()->json($this->orders->create($data), 201);
    }

    public function confirm(string $uuid): SalesOrder
    {
        return $this->orders->confirm($uuid);
    }

    public function cancel(string $uuid): SalesOrder
    {
        return $this->orders->cancel($uuid);
    }
}
