<?php

namespace App\Modules\Catalog\Domain;

use App\Models\User;
use App\Modules\Identity\Domain\Role;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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

    /** @return BelongsToMany<User, $this> */
    public function managers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'property_managers');
    }

    /** @param Builder<Property> $query */
    #[Scope]
    protected function manageableBy(Builder $query, User $user): void
    {
        match ($user->role) {
            Role::Admin => $query,
            Role::Manager => $query->whereHas('managers', fn (Builder $managers) => $managers->whereKey($user->id)),
            Role::Customer => $query->whereRaw('1 = 0'),
        };
    }

    /** @return BelongsToMany<Amenity, $this> */
    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'property_amenities')->orderBy('category')->orderBy('name');
    }

    /** @return HasMany<PropertyImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class)->orderBy('position');
    }

    /** @return HasOne<PropertyImage, $this> */
    public function coverImage(): HasOne
    {
        return $this->hasOne(PropertyImage::class)->ofMany('position', 'min');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
