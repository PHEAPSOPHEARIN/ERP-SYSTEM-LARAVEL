<?php

namespace Tests\Unit\Services\Inventory;

use App\Models\Product;
use App\Repositories\Inventory\ProductRepository;
use App\Services\Inventory\ProductService;
use Mockery\MockInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ProductServiceTest extends TestCase
{
    private function product(int $stock): Product
    {
        return (new Product)->forceFill(['name' => 'Cable', 'stock_qty' => $stock]);
    }

    public function test_issue_takes_stock_out(): void
    {
        $product = $this->product(5);
        $products = $this->mock(ProductRepository::class, function (MockInterface $mock) use ($product): void {
            $mock->shouldReceive('lock')->with(1)->andReturn($product);
            $mock->shouldReceive('moveStock')->once()->with($product, -5, 'SO-000001');
        });

        (new ProductService($products))->issue(1, 5, 'SO-000001');
    }

    public function test_issue_refuses_more_than_there_is(): void
    {
        $products = $this->mock(ProductRepository::class, function (MockInterface $mock): void {
            $mock->shouldReceive('lock')->andReturn($this->product(1));
            $mock->shouldNotReceive('moveStock');
        });

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Not enough stock for Cable: 1 left, 2 needed.');

        (new ProductService($products))->issue(1, 2, 'SO-000001');
    }
}
