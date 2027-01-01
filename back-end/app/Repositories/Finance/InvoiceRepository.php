<?php

namespace App\Repositories\Finance;

use App\Models\Invoice;
use App\Repositories\Repository;

class InvoiceRepository extends Repository
{
    protected string $model = Invoice::class;

    protected array $with = ['customer', 'salesOrder'];

    public function unpaidTotal(): float
    {
        return (float) Invoice::where('status', 'unpaid')->sum('amount');
    }
}
