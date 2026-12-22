<?php

namespace App\Modules\Inventory\Delivery;

use App\Modules\Inventory\Domain\InventoryDay;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InventoryDay */
class InventoryDayResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'stay_date' => $this->stay_date->toDateString(),
            'total_quantity' => $this->total_quantity,
            'held_quantity' => $this->held_quantity,
            'booked_quantity' => $this->booked_quantity,
            'available_quantity' => $this->availableQuantity(),
            'closed' => $this->closed,
        ];
    }
}
