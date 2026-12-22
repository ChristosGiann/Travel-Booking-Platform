<?php

use App\Modules\Catalog\Delivery\Controllers\MetadataController;
use App\Modules\Catalog\Delivery\Controllers\PropertyController;
use App\Modules\Catalog\Delivery\Controllers\PublicCatalogueController;
use App\Modules\Catalog\Delivery\Controllers\RoomTypeController;
use App\Modules\Catalog\Domain\Property;
use App\Modules\Inventory\Delivery\InventoryCalendarController;
use App\Modules\Pricing\Delivery\RateCalendarController;
use App\Modules\Pricing\Delivery\RatePlanController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession;

Route::get('/api/properties', [PublicCatalogueController::class, 'index']);
Route::get('/api/properties/{slug}', [PublicCatalogueController::class, 'show']);

Route::prefix('api/manager')->middleware(['auth:sanctum', AuthenticateSession::class])->group(function (): void {
    Route::get('/amenities', [MetadataController::class, 'amenities'])->can('viewAny', Property::class);
    Route::put('/properties/{property}/amenities', [MetadataController::class, 'propertyAmenities'])->can('update', 'property');
    Route::put('/properties/{property}/images', [MetadataController::class, 'images'])->can('update', 'property');
    Route::get('/properties', [PropertyController::class, 'index'])->can('viewAny', Property::class);
    Route::post('/properties', [PropertyController::class, 'store'])->can('viewAny', Property::class);
    Route::get('/properties/{property}', [PropertyController::class, 'show'])->can('view', 'property');
    Route::patch('/properties/{property}', [PropertyController::class, 'update'])->can('update', 'property');
    Route::prefix('/properties/{property}/room-types')->scopeBindings()->group(function (): void {
        Route::get('/', [RoomTypeController::class, 'index'])->can('view', 'property');
        Route::post('/', [RoomTypeController::class, 'store'])->can('update', 'property');
        Route::get('/{roomType}', [RoomTypeController::class, 'show'])->can('view', 'property');
        Route::put('/{roomType}/amenities', [MetadataController::class, 'roomAmenities'])->can('update', 'property');
        Route::patch('/{roomType}', [RoomTypeController::class, 'update'])->can('update', 'property');
        Route::get('/{roomType}/inventory', [InventoryCalendarController::class, 'index'])->can('view', 'property');
        Route::put('/{roomType}/inventory', [InventoryCalendarController::class, 'update'])->can('update', 'property');
        Route::prefix('/{roomType}/rate-plans')->group(function (): void {
            Route::get('/', [RatePlanController::class, 'index'])->can('view', 'property');
            Route::post('/', [RatePlanController::class, 'store'])->can('update', 'property');
            Route::get('/{ratePlan}', [RatePlanController::class, 'show'])->whereNumber('ratePlan')->can('view', 'property');
            Route::patch('/{ratePlan}', [RatePlanController::class, 'update'])->whereNumber('ratePlan')->can('update', 'property');
            Route::get('/{ratePlan}/rates', [RateCalendarController::class, 'index'])->whereNumber('ratePlan')->can('view', 'property');
            Route::put('/{ratePlan}/rates', [RateCalendarController::class, 'update'])->whereNumber('ratePlan')->can('update', 'property');
        });
    });
});
