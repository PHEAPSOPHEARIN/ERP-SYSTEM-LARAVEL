<?php

namespace Tests\Unit\Services\Sales;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Repositories\Sales\SalesOrderRepository;
use App\Services\Finance\InvoiceService;
use App\Services\Finance\TransactionService;
use App\Services\Inventory\ProductService;
use App\Services\Sales\SalesOrderService;
use App\Services\Sales\ShipmentService;
use Illuminate\Database\Eloquent\Collection;
use Mockery\MockInterface;
use Tests\TestCase;

class SalesOrderServiceTest extends TestCase
{
    public function test_confirm_issues_each_product_once_and_books_the_sale(): void
    {
        $order = (new SalesOrder)->forceFill(['number' => 'SO-000001', 'status' => 'draft', 'total' => 40]);
        $order->setRelation('customer', new Customer(['name' => 'Sok']));
        $order->setRelation('items', new Collection([
            new SalesOrderItem(['product_id' => 1, 'qty' => 2]),
            new SalesOrderItem(['product_id' => 1, 'qty' => 3]),
        ]));

        $orders = $this->mock(SalesOrderRepository::class, function (MockInterface $mock) use ($order): void {
            $mock->shouldReceive('lockByUuid')->andReturn($order);
            $mock->shouldReceive('update')->once()->with($order, ['status' => 'confirmed'])->andReturn($order);
            $mock->shouldReceive('load')->andReturn($order);
        });
        $products = $this->mock(ProductService::class, fn (MockInterface $mock) => $mock->shouldReceive('issue')->once()->with(1, 5, 'SO-000001'));
        $invoice = (new Invoice)->forceFill(['id' => 9, 'number' => 'INV-000009']);
        $invoices = $this->mock(InvoiceService::class, fn (MockInterface $mock) => $mock->shouldReceive('createForOrder')->once()->andReturn($invoice));
        $ledger = $this->mock(TransactionService::class, fn (MockInterface $mock) => $mock->shouldReceive('book')->once()->with('income', 'Sales', 40.0, 'INV-000009 - Sok', 'invoice:9'));
        $shipments = $this->mock(ShipmentService::class, fn (MockInterface $mock) => $mock->shouldReceive('createForOrder')->once()->with($order));

        (new SalesOrderService($orders, $products, $invoices, $ledger, $shipments))->confirm('any-uuid');
    }
}
