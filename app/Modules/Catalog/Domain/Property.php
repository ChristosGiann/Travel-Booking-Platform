<?php

namespace App\Modules\Catalog\Domain;

use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'address', 'city', 'country_code', 'latitude', 'longitude', 'status', 'timezone', 'check_in_time', 'check_out_time'])]
#[UseFactory(PropertyFactory::class)]
class Property extends Model
{
    /** @use HasFactory<PropertyFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['status' => CatalogStatus::class, 'latitude' => 'decimal:7', 'longitude' => 'decimal:7'];
    }

    /** @return HasMany<RoomType, $this> */
    public function roomTypes(): HasMany
    {
        return $this->hasMany(RoomType::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
