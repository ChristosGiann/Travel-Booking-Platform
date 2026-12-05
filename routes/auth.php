<?php

use App\Modules\Identity\Delivery\Controllers\PasswordController;
use App\Modules\Identity\Delivery\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

// Included from web.php: all session mutations always require CSRF protection.
Route::prefix('api')->group(function (): void {
    Route::post('/register', [SessionController::class, 'register'])->middleware('throttle:registration');
    Route::post('/login', [SessionController::class, 'login'])->middleware('throttle:login');
    Route::post('/forgot-password', [PasswordController::class, 'forgot'])->middleware('throttle:password-recovery');
    Route::post('/reset-password', [PasswordController::class, 'reset'])->middleware('throttle:password-recovery');
    Route::middleware(['auth:web', 'auth.session'])->group(function (): void {
        Route::get('/me', [SessionController::class, 'me']);
        Route::post('/logout', [SessionController::class, 'logout']);
    });
});
