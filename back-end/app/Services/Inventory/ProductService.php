<?php

namespace App\Services\Inventory;

use App\Models\Product;
use App\Repositories\Inventory\ProductRepository;
use App\Services\CrudService;
use Illuminate\Support\Facades\DB;

class ProductService extends CrudService
{
    public function __construct(private ProductRepository $products)
    {
        parent::__construct($products);
    }

    public function adjust(string $uuid, int $qty, string $note): Product
    {
        return DB::transaction(function () use ($uuid, $qty, $note): Product {
            $product = $this->products->lockByUuid($uuid);
            abort_if($product->stock_qty + $qty < 0, 422, 'Stock cannot go below zero.');
            $this->products->moveStock($product, $qty, 'Adjustment', $note);

            return $this->products->fresh($product);
        });
    }

    /** Stock coming in from a purchase. */
    public function receive(int $productId, int $qty, string $reference): void
    {
        $this->products->moveStock($this->products->lock($productId), $qty, $reference);
    }

    /** Stock going out for a sale. Refuses to go below zero. */
    public function issue(int $productId, int $qty, string $reference): void
    {
        $product = $this->products->lock($productId);
        abort_if($product->stock_qty < $qty, 422, "Not enough stock for {$product->name}: {$product->stock_qty} left, {$qty} needed.");
        $this->products->moveStock($product, -$qty, $reference);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function persist(array $data): Product
    {
        $product = $this->products->create($data);
        if (! empty($data['opening_stock'])) {
            $this->products->moveStock($product, (int) $data['opening_stock'], 'Opening stock');
        }

        return $product;
    }
}
