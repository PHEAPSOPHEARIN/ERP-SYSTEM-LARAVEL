<?php

namespace Tests\Unit\Repositories\Sales;

use App\Models\Product;
use App\Models\SalesOrder;
use App\Repositories\Sales\SalesOrderRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesOrderRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_counts_drafts_and_adds_items(): void
    {
        $order = SalesOrder::factory()->create();
        SalesOrder::factory()->confirmed()->create();
        $orders = new SalesOrderRepository;

        $orders->addItems($order, [['product_id' => Product::factory()->create()->id, 'qty' => 2, 'price' => 4]]);

        $this->assertSame(1, $orders->countDraft());
        $this->assertDatabaseHas('sales_order_items', ['sales_order_id' => $order->id, 'qty' => 2]);
    }
}
