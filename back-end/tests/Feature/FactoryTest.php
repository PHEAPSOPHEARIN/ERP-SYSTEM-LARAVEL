<?php

namespace Tests\Feature;

use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FactoryTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{class-string<Model>}>
     */
    public static function models(): array
    {
        $names = [
            'User', 'Product', 'StockMovement', 'Customer', 'Supplier', 'SalesOrder', 'SalesOrderItem', 'Invoice',
            'Transaction', 'Employee', 'Payroll', 'PurchaseOrder', 'PurchaseOrderItem', 'Shipment',
        ];

        return array_combine($names, array_map(fn (string $name): array => ["App\\Models\\{$name}"], $names));
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('models')]
    public function test_factory_creates_records(string $model): void
    {
        $records = $model::factory()->count(3)->create();

        $this->assertDatabaseCount($records->first()->getTable(), 3);
    }

    public function test_order_totals_match_their_items(): void
    {
        $order = Models\SalesOrder::factory()->withItems(3)->create()->fresh('items');

        $this->assertCount(3, $order->items);
        $this->assertSame(
            round($order->items->sum(fn (Models\SalesOrderItem $item): float => $item->qty * $item->price), 2),
            $order->total,
        );
    }
}
