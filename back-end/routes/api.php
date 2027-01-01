<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\SalesOrderController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function () {
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    $managers = 'role:super-admin,admin,manager';
    $writers = 'role:super-admin,admin,manager,editor';
    $readers = 'role:super-admin,admin,manager,editor,viewer';

    Route::get('dashboard', DashboardController::class)->middleware($readers);

    // Sales & CRM, Inventory, Supply Chain
    foreach (['products' => ProductController::class, 'customers' => CustomerController::class, 'suppliers' => SupplierController::class] as $uri => $controller) {
        Route::get($uri, [$controller, 'index'])->middleware($readers);
        Route::apiResource($uri, $controller)->only(['store', 'update', 'destroy'])->parameters([$uri => 'id'])->middleware($writers);
    }
    Route::get('sales-orders', [SalesOrderController::class, 'index'])->middleware($readers);
    Route::get('purchase-orders', [PurchaseOrderController::class, 'index'])->middleware($readers);
    Route::get('shipments', [ShipmentController::class, 'index'])->middleware($readers);

    Route::middleware($writers)->group(function () {
        Route::post('products/{id}/adjust', [ProductController::class, 'adjust']);
        Route::post('sales-orders', [SalesOrderController::class, 'store']);
        Route::post('sales-orders/{id}/confirm', [SalesOrderController::class, 'confirm']);
        Route::post('sales-orders/{id}/cancel', [SalesOrderController::class, 'cancel']);
        Route::post('purchase-orders', [PurchaseOrderController::class, 'store']);
        Route::post('purchase-orders/{id}/receive', [PurchaseOrderController::class, 'receive']);
        Route::post('purchase-orders/{id}/cancel', [PurchaseOrderController::class, 'cancel']);
        Route::post('shipments/{id}/ship', [ShipmentController::class, 'ship']);
        Route::post('shipments/{id}/deliver', [ShipmentController::class, 'deliver']);
    });

    // Finance, HR & Payroll
    Route::middleware($managers)->group(function () {
        foreach (['transactions' => TransactionController::class, 'employees' => EmployeeController::class, 'payrolls' => PayrollController::class] as $uri => $controller) {
            Route::apiResource($uri, $controller)->only(['index', 'store', 'update', 'destroy'])->parameters([$uri => 'id']);
        }
        Route::post('payrolls/{id}/pay', [PayrollController::class, 'pay']);
        Route::get('invoices', [InvoiceController::class, 'index']);
        Route::post('invoices/{id}/pay', [InvoiceController::class, 'pay']);
        Route::get('users', [UserController::class, 'index']);
    });

    Route::middleware('role:super-admin,admin')->group(function () {
        Route::patch('users/{user}', [UserController::class, 'update']);
        Route::delete('users/{user}', [UserController::class, 'destroy']);
    });
});
