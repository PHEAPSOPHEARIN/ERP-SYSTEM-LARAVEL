<?php

namespace Tests\Feature\Api\V1\Finance;

use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_is_paid_once(): void
    {
        $this->actAs('manager');
        $invoice = Invoice::factory()->create();

        $this->postJson("/api/v1/invoices/{$invoice->uuid}/pay")->assertOk()->assertJsonPath('status', 'paid');
        $this->assertNotNull($invoice->fresh()->paid_at);
        $this->postJson("/api/v1/invoices/{$invoice->uuid}/pay")->assertStatus(422);
        $this->getJson('/api/v1/invoices')->assertOk()->assertJsonPath('0.customer.id', $invoice->customer_id);
    }
}
