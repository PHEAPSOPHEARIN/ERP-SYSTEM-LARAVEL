<?php

namespace Tests\Feature\Api\V1\Inventory;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_can_be_edited_and_stock_adjusted(): void
    {
        $this->actAs('editor');
        $product = Product::factory()->create(['stock_qty' => 5]);
        $fields = $product->only(['sku', 'unit', 'cost_price', 'sale_price', 'reorder_level']);

        $this->patchJson("/api/v1/products/{$product->uuid}", ['name' => 'Renamed'] + $fields)->assertOk()->assertJsonPath('name', 'Renamed');
        $this->postJson("/api/v1/products/{$product->uuid}/adjust", ['qty' => -2, 'note' => 'Damaged'])->assertOk()->assertJsonPath('stock_qty', 3);
        $this->postJson("/api/v1/products/{$product->uuid}/adjust", ['qty' => -4, 'note' => 'Too many'])->assertStatus(422);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'qty' => -2, 'note' => 'Damaged']);
        $this->deleteJson("/api/v1/products/{$product->uuid}")->assertNoContent();
    }
}
