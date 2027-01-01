<?php

namespace Tests\Unit\Repositories\Inventory;

use App\Models\Product;
use App\Repositories\Inventory\ProductRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_low_stock_includes_products_at_the_reorder_level(): void
    {
        $low = Product::factory()->create(['stock_qty' => 10, 'reorder_level' => 10]);
        Product::factory()->create(['stock_qty' => 11, 'reorder_level' => 10]);

        $this->assertSame([$low->id], (new ProductRepository)->lowStock()->pluck('id')->all());
    }

    public function test_moving_stock_leaves_a_movement_record(): void
    {
        $product = Product::factory()->create(['stock_qty' => 5]);

        (new ProductRepository)->moveStock($product, -2, 'Adjustment', 'Damaged');

        $this->assertSame(3, $product->fresh()->stock_qty);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'qty' => -2, 'reference' => 'Adjustment']);
    }
}
