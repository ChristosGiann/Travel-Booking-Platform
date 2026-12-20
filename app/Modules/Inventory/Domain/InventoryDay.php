<?php

namespace App\Modules\Inventory\Domain;

use App\Modules\Catalog\Domain\RoomType;
use Carbon\CarbonImmutable;
use Database\Factories\InventoryDayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property CarbonImmutable $stay_date */
#[Fillable(['room_type_id', 'stay_date', 'total_quantity', 'held_quantity', 'booked_quantity', 'closed'])]
#[UseFactory(InventoryDayFactory::class)]
class InventoryDay extends Model
{
    /** @use HasFactory<InventoryDayFactory> */
    use HasFactory;

    protected $attributes = ['held_quantity' => 0, 'booked_quantity' => 0, 'closed' => false];

    protected function casts(): array
    {
        return [
            'stay_date' => 'immutable_date:Y-m-d',
            'total_quantity' => 'integer',
            'held_quantity' => 'integer',
            'booked_quantity' => 'integer',
            'closed' => 'boolean',
        ];
    }

    /** @return BelongsTo<RoomType, $this> */
    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function availableQuantity(): int
    {
        return $this->total_quantity - $this->held_quantity - $this->booked_quantity;
    }
}
