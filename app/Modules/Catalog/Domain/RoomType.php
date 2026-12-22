<?php

namespace App\Modules\Catalog\Domain;

use App\Modules\Inventory\Domain\InventoryDay;
use App\Modules\Pricing\Domain\RatePlan;
use Database\Factories\RoomTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property CatalogStatus $status */
#[Fillable(['property_id', 'name', 'slug', 'description', 'max_occupancy', 'base_occupancy', 'max_adults', 'max_children', 'total_inventory', 'status'])]
#[UseFactory(RoomTypeFactory::class)]
class RoomType extends Model
{
    /** @use HasFactory<RoomTypeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['status' => CatalogStatus::class, 'max_occupancy' => 'integer', 'base_occupancy' => 'integer', 'max_adults' => 'integer', 'max_children' => 'integer', 'total_inventory' => 'integer'];
    }

    /** @return BelongsTo<Property, $this> */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /** @return BelongsToMany<Amenity, $this> */
    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'room_type_amenities')->orderBy('category')->orderBy('name');
    }

    /** @return HasMany<InventoryDay, $this> */
    public function inventoryDays(): HasMany
    {
        return $this->hasMany(InventoryDay::class);
    }

    /** @return HasMany<RatePlan, $this> */
    public function ratePlans(): HasMany
    {
        return $this->hasMany(RatePlan::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
