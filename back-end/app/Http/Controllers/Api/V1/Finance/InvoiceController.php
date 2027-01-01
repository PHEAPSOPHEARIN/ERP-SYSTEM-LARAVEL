<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\Finance\InvoiceService;
use Illuminate\Database\Eloquent\Collection;

class InvoiceController extends Controller
{
    public function __construct(private InvoiceService $invoices) {}

    public function index(): Collection
    {
        return $this->invoices->list();
    }

    public function pay(string $uuid): Invoice
    {
        return $this->invoices->pay($uuid);
    }
}
