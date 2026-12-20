<?php

namespace App\Modules\Catalog\Domain;

use Database\Factories\RoomTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
