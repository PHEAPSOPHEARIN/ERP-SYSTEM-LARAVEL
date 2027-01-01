<?php

namespace Tests\Feature\Api\V1\Sales;

use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirming_a_sale_updates_stock_accounting_and_delivery(): void
    {
        $this->actAs('admin');
        $product = $this->createProductWithStock(10);
        $customer = $this->postJson('/api/v1/customers', ['name' => 'Sok', 'address' => 'Phnom Penh'])->json('id');
        $order = $this->postJson('/api/v1/sales-orders', [
            'customer_id' => $customer, 'items' => [['product_id' => $product, 'qty' => 3, 'price' => 8]],
        ])->assertCreated()->assertJsonPath('total', 24)->json();

        $this->postJson("/api/v1/sales-orders/{$order['uuid']}/confirm")->assertOk()->assertJsonPath('status', 'confirmed');

        $this->assertSame(7, Product::find($product)->stock_qty);
        $this->assertDatabaseHas('invoices', ['sales_order_id' => $order['id'], 'amount' => 24, 'status' => 'unpaid']);
        $this->assertDatabaseHas('transactions', ['type' => 'income', 'amount' => 24]);
        $this->assertDatabaseHas('shipments', ['sales_order_id' => $order['id'], 'status' => 'pending']);

        // A second click must not deduct again.
        $this->postJson("/api/v1/sales-orders/{$order['uuid']}/confirm")->assertStatus(422);
        $this->assertSame(7, Product::find($product)->stock_qty);
    }

    public function test_short_stock_changes_nothing_at_all(): void
    {
        $this->actAs('admin');
        $plenty = $this->createProductWithStock(50);
        $scarce = $this->createProductWithStock(1);
        $customer = $this->postJson('/api/v1/customers', ['name' => 'Dara'])->json('id');
        $order = $this->postJson('/api/v1/sales-orders', ['customer_id' => $customer, 'items' => [
            ['product_id' => $plenty, 'qty' => 5, 'price' => 8],
            ['product_id' => $scarce, 'qty' => 2, 'price' => 8],
        ]])->json('uuid');

        $this->postJson("/api/v1/sales-orders/{$order}/confirm")->assertStatus(422);

        $this->assertSame(50, Product::find($plenty)->stock_qty);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_order_is_numbered_and_can_be_cancelled_once(): void
    {
        $this->actAs('admin');
        $product = Product::factory()->create();

        $order = $this->postJson('/api/v1/sales-orders', [
            'customer_id' => Customer::factory()->create()->id, 'items' => [['product_id' => $product->id, 'qty' => 3, 'price' => 2.5]],
        ])->assertCreated()->assertJsonPath('total', 7.5)->assertJsonPath('items.0.product.id', $product->id)->json();
        $this->assertMatchesRegularExpression('/^SO-\d{6}$/', $order['number']);

        $this->postJson("/api/v1/sales-orders/{$order['uuid']}/cancel")->assertOk()->assertJsonPath('status', 'cancelled');
        $this->postJson("/api/v1/sales-orders/{$order['uuid']}/cancel")->assertStatus(422);
        $this->postJson("/api/v1/sales-orders/{$order['uuid']}/confirm")->assertStatus(422);
        $this->getJson('/api/v1/sales-orders')->assertOk()->assertJsonCount(1);
        $this->assertSame(1, SalesOrder::count());
    }
}
