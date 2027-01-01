<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\StockMovement;
use App\Models\Transaction;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_stock_invoices_and_ledger_agree(): void
    {
        $this->travelTo('2027-01-01 12:00:00');

        $this->seed(DemoDataSeeder::class);

        $this->assertNotEmpty(Product::all());
        foreach (Product::all() as $product) {
            $this->assertGreaterThanOrEqual(0, $product->stock_qty);
            $this->assertSame((int) StockMovement::where('product_id', $product->id)->sum('qty'), $product->stock_qty);
        }
        $this->assertSame(SalesOrder::where('status', 'confirmed')->count(), Invoice::count());
        $this->assertEqualsWithDelta(
            (float) Invoice::sum('amount'),
            (float) Transaction::where('type', 'income')->sum('amount'),
            0.01,
        );
        $this->assertFalse(SalesOrder::where('created_at', '>', now())->exists());
    }

    public function test_seeding_twice_adds_nothing_the_second_time(): void
    {
        $this->seed(DemoDataSeeder::class);
        $orders = SalesOrder::count();

        $this->seed(DemoDataSeeder::class);

        $this->assertSame($orders, SalesOrder::count());
    }
}
