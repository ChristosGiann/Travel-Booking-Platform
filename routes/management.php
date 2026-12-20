<?php

use App\Modules\Identity\Delivery\Controllers\AccessController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession;

Route::prefix('api/admin')->whereNumber('user')->middleware(['auth:sanctum', AuthenticateSession::class, 'can:administer-access'])->group(function (): void {
    Route::put('/users/{user}/role', [AccessController::class, 'role']);
    Route::put('/properties/{property}/managers/{user}', [AccessController::class, 'assign']);
    Route::delete('/properties/{property}/managers/{user}', [AccessController::class, 'revoke']);
});
