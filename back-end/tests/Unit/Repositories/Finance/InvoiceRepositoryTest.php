<?php

namespace Tests\Unit\Repositories\Finance;

use App\Models\Invoice;
use App\Repositories\Finance\InvoiceRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_unpaid_total_ignores_paid_invoices(): void
    {
        $unpaid = Invoice::factory()->create();
        Invoice::factory()->paid()->create();

        $this->assertEqualsWithDelta($unpaid->amount, (new InvoiceRepository)->unpaidTotal(), 0.001);
    }
}
