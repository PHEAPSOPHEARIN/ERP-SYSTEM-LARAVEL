<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\Shipment;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesOrderController extends Controller
{
    public function index()
    {
        return SalesOrder::with(['customer', 'items.product'])->latest('id')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        $order = DB::transaction(function () use ($data) {
            $total = collect($data['items'])->sum(fn ($i) => round($i['qty'] * $i['price'], 2));
            $order = SalesOrder::create(['customer_id' => $data['customer_id'], 'total' => $total]);
            $order->update(['number' => sprintf('SO-%06d', $order->id)]);
            $order->items()->createMany($data['items']);

            return $order;
        });

        return response()->json($order->load(['customer', 'items.product']), 201);
    }

    /** One click: Sales -> Warehouse -> Accounting -> Delivery. All or nothing. */
    public function confirm(int $id)
    {
        return DB::transaction(function () use ($id) {
            $order = SalesOrder::with(['items', 'customer'])->lockForUpdate()->findOrFail($id);
            abort_unless($order->status === 'draft', 422, 'Only a draft order can be confirmed.');

            foreach ($order->items->groupBy('product_id') as $productId => $items) {
                $product = Product::lockForUpdate()->findOrFail($productId);
                $qty = $items->sum('qty');
                abort_if($product->stock_qty < $qty, 422, "Not enough stock for {$product->name}: {$product->stock_qty} left, {$qty} needed.");
                $product->moveStock(-$qty, $order->number);
            }

            $order->update(['status' => 'confirmed']);

            $invoice = Invoice::create([
                'sales_order_id' => $order->id, 'customer_id' => $order->customer_id, 'amount' => $order->total,
            ]);
            $invoice->update(['number' => sprintf('INV-%06d', $invoice->id)]);

            Transaction::create([
                'date' => now(), 'type' => 'income', 'category' => 'Sales', 'amount' => $order->total,
                'description' => "{$invoice->number} - {$order->customer->name}", 'source' => "invoice:{$invoice->id}",
            ]);

            Shipment::create(['sales_order_id' => $order->id, 'address' => $order->customer->address]);

            return $order->load(['customer', 'items.product']);
        });
    }

    public function cancel(int $id)
    {
        return DB::transaction(function () use ($id) {
            $order = SalesOrder::lockForUpdate()->findOrFail($id);
            abort_unless($order->status === 'draft', 422, 'Only a draft order can be cancelled.');
            $order->update(['status' => 'cancelled']);

            return $order;
        });
    }
}
