<?php

use App\Http\Controllers\Api\V1\Sales\ShipmentController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::get('shipments', [ShipmentController::class, 'index'])->middleware(EnsureRole::READERS);

Route::middleware(EnsureRole::WRITERS)->group(function (): void {
    Route::post('shipments/{uuid}/ship', [ShipmentController::class, 'ship']);
    Route::post('shipments/{uuid}/deliver', [ShipmentController::class, 'deliver']);
});
