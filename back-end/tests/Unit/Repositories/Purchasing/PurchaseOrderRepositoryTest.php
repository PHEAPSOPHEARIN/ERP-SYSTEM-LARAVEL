<?php

namespace Tests\Unit\Repositories\Purchasing;

use App\Models\PurchaseOrder;
use App\Repositories\Purchasing\PurchaseOrderRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_counts_open_orders(): void
    {
        PurchaseOrder::factory()->create();
        PurchaseOrder::factory()->received()->create();

        $this->assertSame(1, (new PurchaseOrderRepository)->countOpen());
    }
}
