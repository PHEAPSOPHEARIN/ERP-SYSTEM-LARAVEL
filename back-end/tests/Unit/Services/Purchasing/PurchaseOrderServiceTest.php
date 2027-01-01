<?php

namespace Tests\Unit\Services\Purchasing;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Repositories\Purchasing\PurchaseOrderRepository;
use App\Services\Finance\TransactionService;
use App\Services\Inventory\ProductService;
use App\Services\Purchasing\PurchaseOrderService;
use Illuminate\Database\Eloquent\Collection;
use Mockery\MockInterface;
use Tests\TestCase;

class PurchaseOrderServiceTest extends TestCase
{
    public function test_receiving_adds_stock_and_books_an_expense(): void
    {
        $order = (new PurchaseOrder)->forceFill(['id' => 4, 'number' => 'PO-000004', 'status' => 'ordered', 'total' => 20]);
        $order->setRelation('supplier', new Supplier(['name' => 'Supply Co']));
        $order->setRelation('items', new Collection([new PurchaseOrderItem(['product_id' => 1, 'qty' => 4])]));

        $orders = $this->mock(PurchaseOrderRepository::class, function (MockInterface $mock) use ($order): void {
            $mock->shouldReceive('lockByUuid')->andReturn($order);
            $mock->shouldReceive('update')->once()->with($order, ['status' => 'received'])->andReturn($order);
            $mock->shouldReceive('load')->andReturn($order);
        });
        $products = $this->mock(ProductService::class, fn (MockInterface $mock) => $mock->shouldReceive('receive')->once()->with(1, 4, 'PO-000004'));
        $ledger = $this->mock(TransactionService::class, fn (MockInterface $mock) => $mock->shouldReceive('book')->once()->with('expense', 'Purchases', 20.0, 'PO-000004 - Supply Co', 'purchase:4'));

        (new PurchaseOrderService($orders, $products, $ledger))->receive('any-uuid');
    }
}
