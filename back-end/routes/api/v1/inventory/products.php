<?php

use App\Http\Controllers\Api\V1\Inventory\ProductController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::get('products', [ProductController::class, 'index'])->middleware(EnsureRole::READERS);

Route::apiResource('products', ProductController::class)
    ->only(['store', 'update', 'destroy'])
    ->parameters(['products' => 'uuid'])
    ->middleware(EnsureRole::WRITERS);

Route::post('products/{uuid}/adjust', [ProductController::class, 'adjust'])->middleware(EnsureRole::WRITERS);
