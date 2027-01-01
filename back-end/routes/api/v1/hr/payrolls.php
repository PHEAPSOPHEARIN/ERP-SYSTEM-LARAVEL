<?php

use App\Http\Controllers\Api\V1\Hr\PayrollController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureRole::MANAGERS)->group(function (): void {
    Route::apiResource('payrolls', PayrollController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['payrolls' => 'uuid']);

    Route::post('payrolls/{uuid}/pay', [PayrollController::class, 'pay']);
});
