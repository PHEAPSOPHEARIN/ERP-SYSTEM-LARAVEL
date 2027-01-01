<?php

use App\Http\Controllers\Api\V1\System\UserController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::get('users', [UserController::class, 'index'])->middleware(EnsureRole::MANAGERS);

Route::middleware(EnsureRole::ADMINS)->group(function (): void {
    Route::patch('users/{user}', [UserController::class, 'update']);
    Route::delete('users/{user}', [UserController::class, 'destroy']);
});
