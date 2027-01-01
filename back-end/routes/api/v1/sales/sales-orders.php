<?php

use App\Http\Controllers\Api\V1\Sales\SalesOrderController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::get('sales-orders', [SalesOrderController::class, 'index'])->middleware(EnsureRole::READERS);

Route::middleware(EnsureRole::WRITERS)->group(function (): void {
    Route::post('sales-orders', [SalesOrderController::class, 'store']);
    Route::post('sales-orders/{uuid}/confirm', [SalesOrderController::class, 'confirm']);
    Route::post('sales-orders/{uuid}/cancel', [SalesOrderController::class, 'cancel']);
});
