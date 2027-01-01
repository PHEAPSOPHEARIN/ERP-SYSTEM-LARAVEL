<?php

use App\Http\Controllers\Api\V1\System\DashboardController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::get('dashboard', DashboardController::class)->middleware(EnsureRole::READERS);
