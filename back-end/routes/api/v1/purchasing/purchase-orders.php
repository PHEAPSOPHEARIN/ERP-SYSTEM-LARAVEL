<?php

use App\Http\Controllers\Api\V1\Purchasing\PurchaseOrderController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::get('purchase-orders', [PurchaseOrderController::class, 'index'])->middleware(EnsureRole::READERS);

Route::middleware(EnsureRole::WRITERS)->group(function (): void {
    Route::post('purchase-orders', [PurchaseOrderController::class, 'store']);
    Route::post('purchase-orders/{uuid}/receive', [PurchaseOrderController::class, 'receive']);
    Route::post('purchase-orders/{uuid}/cancel', [PurchaseOrderController::class, 'cancel']);
});
