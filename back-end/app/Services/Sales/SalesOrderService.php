<?php

namespace App\Services\Sales;

use App\Models\SalesOrder;
use App\Repositories\Sales\SalesOrderRepository;
use App\Services\Finance\InvoiceService;
use App\Services\Finance\TransactionService;
use App\Services\Inventory\ProductService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SalesOrderService
{
    public function __construct(
        private SalesOrderRepository $orders,
        private ProductService $products,
        private InvoiceService $invoices,
        private TransactionService $ledger,
        private ShipmentService $shipments,
    ) {}

    public function list(): Collection
    {
        return $this->orders->all();
    }

    /**
     * @param  array{customer_id: int, items: array<int, array{product_id: int, qty: int, price: float}>}  $data
     */
    public function create(array $data): SalesOrder
    {
        $order = DB::transaction(function () use ($data): SalesOrder {
            $total = collect($data['items'])->sum(fn (array $item): float => round($item['qty'] * $item['price'], 2));
            $order = $this->orders->create(['customer_id' => $data['customer_id'], 'total' => $total]);
            $this->orders->update($order, ['number' => sprintf('SO-%06d', $order->id)]);
            $this->orders->addItems($order, $data['items']);

            return $order;
        });

        return $this->orders->load($order);
    }

    /** One click: Sales -> Warehouse -> Accounting -> Delivery. All or nothing. */
    public function confirm(string $uuid): SalesOrder
    {
        return DB::transaction(function () use ($uuid): SalesOrder {
            $order = $this->orders->lockByUuid($uuid, ['items', 'customer']);
            abort_unless($order->status === 'draft', 422, 'Only a draft order can be confirmed.');

            foreach ($order->items->groupBy('product_id') as $productId => $items) {
                $this->products->issue($productId, $items->sum('qty'), $order->number);
            }

            $this->orders->update($order, ['status' => 'confirmed']);

            $invoice = $this->invoices->createForOrder($order);
            $this->ledger->book('income', 'Sales', $order->total, "{$invoice->number} - {$order->customer->name}", "invoice:{$invoice->id}");
            $this->shipments->createForOrder($order);

            return $this->orders->load($order);
        });
    }

    public function cancel(string $uuid): SalesOrder
    {
        return DB::transaction(function () use ($uuid): SalesOrder {
            $order = $this->orders->lockByUuid($uuid);
            abort_unless($order->status === 'draft', 422, 'Only a draft order can be cancelled.');

            return $this->orders->update($order, ['status' => 'cancelled']);
        });
    }
}
