<?php

namespace Tests\Feature\Api\V1\Purchasing;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_can_be_managed_unless_it_has_orders(): void
    {
        $this->actAs('editor');
        $supplier = $this->postJson('/api/v1/suppliers', ['name' => 'Supply Co'])->assertCreated()->json();

        $this->patchJson("/api/v1/suppliers/{$supplier['uuid']}", ['name' => 'New Name'])->assertOk()->assertJsonPath('name', 'New Name');
        $this->getJson('/api/v1/suppliers')->assertOk()->assertJsonCount(1);
        $this->deleteJson("/api/v1/suppliers/{$supplier['uuid']}")->assertNoContent();

        $used = Supplier::factory()->create();
        PurchaseOrder::factory()->for($used)->create();
        $this->deleteJson("/api/v1/suppliers/{$used->uuid}")->assertStatus(409);
    }
}
