<?php

namespace App\Modules\Pricing\Domain;

use App\Modules\Catalog\Domain\RoomType;
use Database\Factories\RatePlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property RatePlanStatus $status */
#[Fillable(['room_type_id', 'name', 'refundable', 'status'])]
#[UseFactory(RatePlanFactory::class)]
class RatePlan extends Model
{
    /** @use HasFactory<RatePlanFactory> */
    use HasFactory;

    protected $attributes = ['refundable' => false, 'status' => 'draft'];

    protected function casts(): array
    {
        return ['refundable' => 'boolean', 'status' => RatePlanStatus::class];
    }

    /** @return BelongsTo<RoomType, $this> */
    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    /** @return HasMany<RateDay, $this> */
    public function rateDays(): HasMany
    {
        return $this->hasMany(RateDay::class);
    }
}
