<?php

namespace Tests\Feature\Api\V1\Sales;

use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_shipment_moves_forward_one_step_at_a_time(): void
    {
        $this->actAs('editor');
        $shipment = Shipment::factory()->create();

        $this->postJson("/api/v1/shipments/{$shipment->uuid}/deliver")->assertStatus(422);
        $this->postJson("/api/v1/shipments/{$shipment->uuid}/ship")->assertOk()->assertJsonPath('status', 'shipped');
        $this->postJson("/api/v1/shipments/{$shipment->uuid}/deliver")->assertOk()->assertJsonPath('status', 'delivered');
        $this->getJson('/api/v1/shipments')->assertOk()->assertJsonPath('0.sales_order.customer.id', $shipment->salesOrder->customer_id);
    }
}
