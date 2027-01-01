<?php

namespace App\Services\Finance;

use App\Models\Invoice;
use App\Models\SalesOrder;
use App\Repositories\Finance\InvoiceRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function __construct(private InvoiceRepository $invoices) {}

    public function list(): Collection
    {
        return $this->invoices->all();
    }

    public function createForOrder(SalesOrder $order): Invoice
    {
        $invoice = $this->invoices->create([
            'sales_order_id' => $order->id, 'customer_id' => $order->customer_id, 'amount' => $order->total,
        ]);

        return $this->invoices->update($invoice, ['number' => sprintf('INV-%06d', $invoice->id)]);
    }

    public function pay(string $uuid): Invoice
    {
        return DB::transaction(function () use ($uuid): Invoice {
            $invoice = $this->invoices->lockByUuid($uuid);
            abort_if($invoice->status === 'paid', 422, 'Already paid.');

            return $this->invoices->update($invoice, ['status' => 'paid', 'paid_at' => now()]);
        });
    }
}
