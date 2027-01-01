<?php

use App\Http\Controllers\Api\V1\Hr\EmployeeController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureRole::MANAGERS)->group(function (): void {
    Route::apiResource('employees', EmployeeController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['employees' => 'uuid']);
});
