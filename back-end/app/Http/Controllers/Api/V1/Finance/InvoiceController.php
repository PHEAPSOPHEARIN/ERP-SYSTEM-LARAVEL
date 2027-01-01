<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Finance\InvoiceResource;
use App\Services\Finance\InvoiceService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class InvoiceController extends Controller
{
    public function __construct(private InvoiceService $invoices) {}

    public function index(): AnonymousResourceCollection
    {
        return InvoiceResource::collection($this->invoices->list());
    }

    public function pay(string $uuid): InvoiceResource
    {
        return InvoiceResource::make($this->invoices->pay($uuid));
    }
}
