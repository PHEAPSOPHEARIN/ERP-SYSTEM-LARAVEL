<?php

use App\Http\Controllers\Api\V1\Sales\CustomerController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::get('customers', [CustomerController::class, 'index'])->middleware(EnsureRole::READERS);

Route::apiResource('customers', CustomerController::class)
    ->only(['store', 'update', 'destroy'])
    ->parameters(['customers' => 'uuid'])
    ->middleware(EnsureRole::WRITERS);
