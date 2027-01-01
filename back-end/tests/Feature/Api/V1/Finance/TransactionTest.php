<?php

namespace Tests\Feature\Api\V1\Finance;

use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_manual_ledger_entries_can_change(): void
    {
        $this->actAs('manager');
        $system = Transaction::factory()->create(['source' => 'invoice:1']);
        $manual = Transaction::factory()->create();

        $this->patchJson("/api/v1/transactions/{$system->uuid}", [])->assertStatus(422)->assertJsonMissingPath('errors');
        $this->deleteJson("/api/v1/transactions/{$system->uuid}")->assertStatus(422);
        $this->deleteJson("/api/v1/transactions/{$manual->uuid}")->assertNoContent();
    }

    public function test_purchase_and_payroll_are_booked_as_expenses(): void
    {
        $this->actAs('manager');
        $product = $this->createProductWithStock(0);
        $supplier = $this->postJson('/api/v1/suppliers', ['name' => 'Supply Co'])->json();
        $po = $this->postJson('/api/v1/purchase-orders', [
            'supplier_id' => $supplier['id'], 'items' => [['product_id' => $product, 'qty' => 4, 'price' => 5]],
        ])->json('uuid');
        $this->postJson("/api/v1/purchase-orders/{$po}/receive")->assertOk();
        $this->assertSame(4, Product::find($product)->stock_qty);

        $employee = $this->postJson('/api/v1/employees', ['name' => 'Vanna', 'salary' => 300, 'status' => 'active'])->json('id');
        $payload = ['employee_id' => $employee, 'period' => '2027-01', 'bonus' => 20, 'deduction' => 10];
        $payroll = $this->postJson('/api/v1/payrolls', $payload)->assertCreated()->assertJsonPath('net', 310)->json('uuid');
        $this->postJson('/api/v1/payrolls', $payload)->assertStatus(422);
        $this->postJson("/api/v1/payrolls/{$payroll}/pay")->assertOk();
        $this->deleteJson("/api/v1/payrolls/{$payroll}")->assertStatus(422);

        $this->getJson('/api/v1/dashboard')->assertJsonPath('expense', 330);
        $this->deleteJson("/api/v1/suppliers/{$supplier['uuid']}")->assertStatus(409);
    }
}
