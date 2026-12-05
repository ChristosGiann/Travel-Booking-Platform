<?php

use App\Modules\Identity\Delivery\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

// Included from web.php: all session mutations always require CSRF protection.
Route::prefix('api')->group(function (): void {
    Route::post('/register', [SessionController::class, 'register'])->middleware('throttle:registration');
    Route::post('/login', [SessionController::class, 'login'])->middleware('throttle:login');
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/me', [SessionController::class, 'me']);
        Route::post('/logout', [SessionController::class, 'logout']);
    });
});
