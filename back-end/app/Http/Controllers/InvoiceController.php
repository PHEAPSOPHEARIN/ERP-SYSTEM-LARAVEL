<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function index()
    {
        return Invoice::with(['customer', 'salesOrder'])->latest('id')->get();
    }

    public function pay(int $id)
    {
        return DB::transaction(function () use ($id) {
            $invoice = Invoice::lockForUpdate()->findOrFail($id);
            abort_if($invoice->status === 'paid', 422, 'Already paid.');
            $invoice->update(['status' => 'paid', 'paid_at' => now()]);

            return $invoice;
        });
    }
}
