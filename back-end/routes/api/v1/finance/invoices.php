<?php

use App\Http\Controllers\Api\V1\Finance\InvoiceController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureRole::MANAGERS)->group(function (): void {
    Route::get('invoices', [InvoiceController::class, 'index']);
    Route::post('invoices/{uuid}/pay', [InvoiceController::class, 'pay']);
});
