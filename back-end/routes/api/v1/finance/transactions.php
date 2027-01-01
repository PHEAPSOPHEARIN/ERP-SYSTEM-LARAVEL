<?php

use App\Http\Controllers\Api\V1\Finance\TransactionController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureRole::MANAGERS)->group(function (): void {
    Route::apiResource('transactions', TransactionController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['transactions' => 'uuid']);
});
