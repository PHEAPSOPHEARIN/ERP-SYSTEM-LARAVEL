<?php

namespace App\Services\Purchasing;

use App\Models\PurchaseOrder;
use App\Repositories\Purchasing\PurchaseOrderRepository;
use App\Services\Finance\TransactionService;
use App\Services\Inventory\ProductService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PurchaseOrderService
{
    public function __construct(
        private PurchaseOrderRepository $orders,
        private ProductService $products,
        private TransactionService $ledger,
    ) {}

    public function list(): Collection
    {
        return $this->orders->all();
    }

    /**
     * @param  array{supplier_id: int, items: array<int, array{product_id: int, qty: int, price: float}>}  $data
     */
    public function create(array $data): PurchaseOrder
    {
        $order = DB::transaction(function () use ($data): PurchaseOrder {
            $total = collect($data['items'])->sum(fn (array $item): float => round($item['qty'] * $item['price'], 2));
            $order = $this->orders->create(['supplier_id' => $data['supplier_id'], 'total' => $total]);
            $this->orders->update($order, ['number' => sprintf('PO-%06d', $order->id)]);
            $this->orders->addItems($order, $data['items']);

            return $order;
        });

        return $this->orders->load($order);
    }

    /** Goods arrived: stock goes up and the cost is booked as an expense. */
    public function receive(string $uuid): PurchaseOrder
    {
        return DB::transaction(function () use ($uuid): PurchaseOrder {
            $order = $this->orders->lockByUuid($uuid, ['items', 'supplier']);
            abort_unless($order->status === 'ordered', 422, 'This order cannot be received.');

            foreach ($order->items as $item) {
                $this->products->receive($item->product_id, $item->qty, $order->number);
            }

            $this->orders->update($order, ['status' => 'received']);
            $this->ledger->book('expense', 'Purchases', $order->total, "{$order->number} - {$order->supplier->name}", "purchase:{$order->id}");

            return $this->orders->load($order);
        });
    }

    public function cancel(string $uuid): PurchaseOrder
    {
        return DB::transaction(function () use ($uuid): PurchaseOrder {
            $order = $this->orders->lockByUuid($uuid);
            abort_unless($order->status === 'ordered', 422, 'This order cannot be cancelled.');

            return $this->orders->update($order, ['status' => 'cancelled']);
        });
    }
}
