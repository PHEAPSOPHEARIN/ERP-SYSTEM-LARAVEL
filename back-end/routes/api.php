<?php

use Illuminate\Support\Facades\Route;

// PostgreSQL errors on a malformed UUID, so anything else must not match a route.
Route::pattern('uuid', '[\da-fA-F]{8}-[\da-fA-F]{4}-[\da-fA-F]{4}-[\da-fA-F]{4}-[\da-fA-F]{12}');

Route::prefix('v1')->group(function (): void {
    require __DIR__.'/api/v1/auth.php';

    // Every file in a v1 sub-folder is loaded here, so all of them require a login.
    Route::middleware('auth:sanctum')->group(function (): void {
        foreach (glob(__DIR__.'/api/v1/*/*.php') as $routeFile) {
            require $routeFile;
        }
    });
});
