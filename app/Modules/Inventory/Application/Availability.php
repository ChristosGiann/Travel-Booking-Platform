<?php

namespace App\Modules\Inventory\Application;

use App\Modules\Catalog\Application\RoomCapacity;
use App\Modules\Inventory\Domain\InventoryDay;

final readonly class Availability
{
    public function __construct(private RoomCapacity $capacity) {}

    public function evaluate(Stay $stay): StayResult
    {
        $nights = $stay->nights();
        if ($stay->roomTypeId < 1 || $stay->quantity < 1 || $stay->adultsPerRoom < 1 || $stay->childrenPerRoom < 0 || $nights < 1 || $nights > 366) {
            return StayResult::denied(StayFailure::InvalidInput);
        }

        $fits = $this->capacity->accepts($stay->roomTypeId, $stay->adultsPerRoom, $stay->childrenPerRoom);
        if ($fits === null) {
            return StayResult::denied(StayFailure::InactiveRoom);
        }
        if (! $fits) {
            return StayResult::denied(StayFailure::Occupancy);
        }

        $days = InventoryDay::query()->where('room_type_id', $stay->roomTypeId)
            ->where('stay_date', '>=', $stay->checkIn)->where('stay_date', '<', $stay->checkOut)
            ->orderBy('stay_date')->get();
        if ($days->count() !== $nights) {
            return StayResult::denied(StayFailure::MissingInventory);
        }

        $minimum = PHP_INT_MAX;
        foreach ($days as $day) {
            if ($day->closed) {
                return StayResult::denied(StayFailure::Closed, $day->stay_date->toDateString());
            }
            $minimum = min($minimum, $day->availableQuantity());
            if ($minimum < $stay->quantity) {
                return StayResult::denied(StayFailure::Insufficient, $day->stay_date->toDateString());
            }
        }

        return StayResult::available($minimum);
    }
}
