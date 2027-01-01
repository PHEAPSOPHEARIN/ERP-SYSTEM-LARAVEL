<?php

namespace Tests\Unit\Repositories\Sales;

use App\Models\Shipment;
use App\Repositories\Sales\ShipmentRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_counts_shipments_not_yet_delivered(): void
    {
        Shipment::factory()->create();
        Shipment::factory()->shipped()->create();
        Shipment::factory()->delivered()->create();

        $this->assertSame(2, (new ShipmentRepository)->countUndelivered());
    }
}
