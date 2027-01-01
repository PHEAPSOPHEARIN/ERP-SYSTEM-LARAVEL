<?php

use App\Http\Controllers\Api\V1\Purchasing\SupplierController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::get('suppliers', [SupplierController::class, 'index'])->middleware(EnsureRole::READERS);

Route::apiResource('suppliers', SupplierController::class)
    ->only(['store', 'update', 'destroy'])
    ->parameters(['suppliers' => 'uuid'])
    ->middleware(EnsureRole::WRITERS);
