<?php

use App\Modules\Catalog\Delivery\Controllers\PropertyController;
use App\Modules\Catalog\Domain\Property;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession;

Route::prefix('api/manager')->middleware(['auth:sanctum', AuthenticateSession::class])->group(function (): void {
    Route::get('/properties', [PropertyController::class, 'index'])->can('viewAny', Property::class);
    Route::post('/properties', [PropertyController::class, 'store'])->can('viewAny', Property::class);
    Route::get('/properties/{property}', [PropertyController::class, 'show'])->can('view', 'property');
    Route::patch('/properties/{property}', [PropertyController::class, 'update'])->can('update', 'property');
});
