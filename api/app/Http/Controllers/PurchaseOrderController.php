<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseOrderController extends Controller
{
    public function index()
    {
        return PurchaseOrder::with(['supplier', 'items.product'])->latest('id')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        $order = DB::transaction(function () use ($data) {
            $total = collect($data['items'])->sum(fn ($i) => round($i['qty'] * $i['price'], 2));
            $order = PurchaseOrder::create(['supplier_id' => $data['supplier_id'], 'total' => $total]);
            $order->update(['number' => sprintf('PO-%06d', $order->id)]);
            $order->items()->createMany($data['items']);

            return $order;
        });

        return response()->json($order->load(['supplier', 'items.product']), 201);
    }

    /** Goods arrived: stock goes up and the cost is booked as an expense. */
    public function receive(int $id)
    {
        return DB::transaction(function () use ($id) {
            $order = PurchaseOrder::with(['items', 'supplier'])->lockForUpdate()->findOrFail($id);
            abort_unless($order->status === 'ordered', 422, 'This order cannot be received.');

            foreach ($order->items as $item) {
                Product::lockForUpdate()->findOrFail($item->product_id)->moveStock($item->qty, $order->number);
            }

            $order->update(['status' => 'received']);
            Transaction::create([
                'date' => now(), 'type' => 'expense', 'category' => 'Purchases', 'amount' => $order->total,
                'description' => "{$order->number} - {$order->supplier->name}", 'source' => "purchase:{$order->id}",
            ]);

            return $order->load(['supplier', 'items.product']);
        });
    }

    public function cancel(int $id)
    {
        return DB::transaction(function () use ($id) {
            $order = PurchaseOrder::lockForUpdate()->findOrFail($id);
            abort_unless($order->status === 'ordered', 422, 'This order cannot be cancelled.');
            $order->update(['status' => 'cancelled']);

            return $order;
        });
    }
}
