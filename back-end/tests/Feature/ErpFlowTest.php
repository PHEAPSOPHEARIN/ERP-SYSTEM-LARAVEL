<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ErpFlowTest extends TestCase
{
    use RefreshDatabase;

    private function actAs(string $role): User
    {
        $user = User::create(['name' => $role, 'email' => "{$role}@example.test", 'password' => 'secret123', 'role' => $role]);
        Sanctum::actingAs($user);

        return $user;
    }

    private function product(int $stock): int
    {
        return $this->postJson('/api/products', [
            'sku' => "P{$stock}", 'name' => "Item {$stock}", 'unit' => 'pcs',
            'cost_price' => 5, 'sale_price' => 8, 'reorder_level' => 2, 'opening_stock' => $stock,
        ])->assertCreated()->json('id');
    }

    public function test_confirming_a_sale_updates_stock_accounting_and_delivery(): void
    {
        $this->actAs('admin');
        $product = $this->product(10);
        $customer = $this->postJson('/api/customers', ['name' => 'Sok', 'address' => 'Phnom Penh'])->json('id');
        $order = $this->postJson('/api/sales-orders', [
            'customer_id' => $customer, 'items' => [['product_id' => $product, 'qty' => 3, 'price' => 8]],
        ])->assertCreated()->assertJsonPath('total', 24)->json('id');

        $this->postJson("/api/sales-orders/{$order}/confirm")->assertOk()->assertJsonPath('status', 'confirmed');

        $this->assertSame(7, Product::find($product)->stock_qty);
        $this->assertDatabaseHas('invoices', ['sales_order_id' => $order, 'amount' => 24, 'status' => 'unpaid']);
        $this->assertDatabaseHas('transactions', ['type' => 'income', 'amount' => 24]);
        $this->assertDatabaseHas('shipments', ['sales_order_id' => $order, 'status' => 'pending']);

        // A second click must not deduct again.
        $this->postJson("/api/sales-orders/{$order}/confirm")->assertStatus(422);
        $this->assertSame(7, Product::find($product)->stock_qty);
    }

    public function test_short_stock_changes_nothing_at_all(): void
    {
        $this->actAs('admin');
        $plenty = $this->product(50);
        $scarce = $this->product(1);
        $customer = $this->postJson('/api/customers', ['name' => 'Dara'])->json('id');
        $order = $this->postJson('/api/sales-orders', ['customer_id' => $customer, 'items' => [
            ['product_id' => $plenty, 'qty' => 5, 'price' => 8],
            ['product_id' => $scarce, 'qty' => 2, 'price' => 8],
        ]])->json('id');

        $this->postJson("/api/sales-orders/{$order}/confirm")->assertStatus(422);

        $this->assertSame(50, Product::find($plenty)->stock_qty);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_purchase_and_payroll_are_booked_as_expenses(): void
    {
        $this->actAs('manager');
        $product = $this->product(0);
        $supplier = $this->postJson('/api/suppliers', ['name' => 'Supply Co'])->json('id');
        $po = $this->postJson('/api/purchase-orders', [
            'supplier_id' => $supplier, 'items' => [['product_id' => $product, 'qty' => 4, 'price' => 5]],
        ])->json('id');
        $this->postJson("/api/purchase-orders/{$po}/receive")->assertOk();
        $this->assertSame(4, Product::find($product)->stock_qty);

        $employee = $this->postJson('/api/employees', ['name' => 'Vanna', 'salary' => 300, 'status' => 'active'])->json('id');
        $payload = ['employee_id' => $employee, 'period' => '2027-01', 'bonus' => 20, 'deduction' => 10];
        $payroll = $this->postJson('/api/payrolls', $payload)->assertCreated()->assertJsonPath('net', 310)->json('id');
        $this->postJson('/api/payrolls', $payload)->assertStatus(422);
        $this->postJson("/api/payrolls/{$payroll}/pay")->assertOk();
        $this->deleteJson("/api/payrolls/{$payroll}")->assertStatus(422);

        $this->getJson('/api/dashboard')->assertJsonPath('expense', 330);
        $this->deleteJson("/api/suppliers/{$supplier}")->assertStatus(409);
    }

    public function test_roles_limit_access(): void
    {
        $this->actAs('user');
        $this->getJson('/api/products')->assertForbidden();

        $this->actAs('viewer');
        $this->getJson('/api/products')->assertOk();
        $this->postJson('/api/customers', ['name' => 'x'])->assertForbidden();
        $this->getJson('/api/payrolls')->assertForbidden();
        $this->getJson('/api/dashboard')->assertOk()->assertJsonMissingPath('income');

        $admin = $this->actAs('admin');
        $this->patchJson("/api/users/{$admin->id}", ['role' => 'super-admin'])->assertStatus(422);
    }

    public function test_only_the_first_registration_is_super_admin(): void
    {
        $body = ['name' => 'A', 'email' => 'a@example.test', 'password' => 'secret123'];
        $this->postJson('/api/auth/register', $body)->assertCreated()->assertJsonPath('user.role', 'super-admin');
        $this->postJson('/api/auth/register', ['email' => 'b@example.test', 'role' => 'admin'] + $body)
            ->assertCreated()->assertJsonPath('user.role', 'user');
        $this->postJson('/api/auth/login', ['email' => 'a@example.test', 'password' => 'wrong'])->assertStatus(422);
    }
}
