<?php

namespace App\Repositories\Inventory;

use App\Models\Product;
use App\Models\StockMovement;
use App\Repositories\Repository;
use Illuminate\Database\Eloquent\Collection;

class ProductRepository extends Repository
{
    protected string $model = Product::class;

    public function lowStock(): Collection
    {
        return Product::whereColumn('stock_qty', '<=', 'reorder_level')->get(['id', 'uuid', 'sku', 'name', 'stock_qty']);
    }

    /** The only way stock changes, so every change leaves a movement record. */
    public function moveStock(Product $product, int $qty, string $reference, ?string $note = null): void
    {
        $product->increment('stock_qty', $qty);
        StockMovement::create(['product_id' => $product->id, 'qty' => $qty, 'reference' => $reference, 'note' => $note]);
    }
}
