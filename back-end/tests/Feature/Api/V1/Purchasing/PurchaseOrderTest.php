<?php

namespace Tests\Feature\Api\V1\Purchasing;

use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_is_numbered_and_can_be_cancelled_once(): void
    {
        $this->actAs('admin');
        $product = Product::factory()->create();

        $order = $this->postJson('/api/v1/purchase-orders', [
            'supplier_id' => Supplier::factory()->create()->id, 'items' => [['product_id' => $product->id, 'qty' => 3, 'price' => 2.5]],
        ])->assertCreated()->assertJsonPath('total', 7.5)->assertJsonPath('items.0.product.id', $product->id)->json();
        $this->assertMatchesRegularExpression('/^PO-\d{6}$/', $order['number']);

        $this->postJson("/api/v1/purchase-orders/{$order['uuid']}/cancel")->assertOk()->assertJsonPath('status', 'cancelled');
        $this->postJson("/api/v1/purchase-orders/{$order['uuid']}/cancel")->assertStatus(422);
        $this->postJson("/api/v1/purchase-orders/{$order['uuid']}/receive")->assertStatus(422);
        $this->getJson('/api/v1/purchase-orders')->assertOk()->assertJsonCount(1);
    }
}
