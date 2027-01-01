<?php

namespace Tests\Feature\Api\V1;

use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ResponseShapeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, class-string<Model>, array<int, string>}>
     */
    public static function lists(): array
    {
        return [
            'products' => ['products', Models\Product::class, []],
            'customers' => ['customers', Models\Customer::class, []],
            'suppliers' => ['suppliers', Models\Supplier::class, []],
            'employees' => ['employees', Models\Employee::class, []],
            'transactions' => ['transactions', Models\Transaction::class, []],
            'users' => ['users', Models\User::class, []],
            'payrolls' => ['payrolls', Models\Payroll::class, ['employee']],
            'invoices' => ['invoices', Models\Invoice::class, ['customer', 'salesOrder']],
            'sales orders' => ['sales-orders', Models\SalesOrder::class, ['customer', 'items.product']],
            'purchase orders' => ['purchase-orders', Models\PurchaseOrder::class, ['supplier', 'items.product']],
            'shipments' => ['shipments', Models\Shipment::class, ['salesOrder.customer', 'salesOrder.items.product']],
        ];
    }

    /**
     * The front-end reads these fields by name, so a resource must not drop, rename or wrap any.
     *
     * @param  class-string<Model>  $model
     * @param  array<int, string>  $relations
     */
    #[DataProvider('lists')]
    public function test_list_returns_every_visible_field_and_relation(string $endpoint, string $model, array $relations): void
    {
        $this->actAs('super-admin');
        Models\Payroll::factory()->create();
        Models\Transaction::factory()->create();
        Models\PurchaseOrder::factory()->withItems()->create();
        $order = Models\SalesOrder::factory()->confirmed()->withItems()->create();
        Models\Invoice::factory()->paid()->create(['sales_order_id' => $order->id]);
        Models\Shipment::factory()->delivered()->create(['sales_order_id' => $order->id]);

        $response = $this->getJson("/api/v1/{$endpoint}")->assertOk();

        $response->assertExactJson(json_decode($model::with($relations)->latest('id')->get()->toJson(), true));
    }
}
