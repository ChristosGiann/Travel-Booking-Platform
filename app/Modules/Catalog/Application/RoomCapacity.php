<?php

namespace App\Modules\Catalog\Application;

use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\RoomType;

final class RoomCapacity
{
    public function accepts(int $roomId, int $adults, int $children): ?bool
    {
        $room = RoomType::query()->where('status', CatalogStatus::Active)
            ->whereHas('property', fn ($query) => $query->where('status', CatalogStatus::Active))
            ->find($roomId);
        if (! $room) {
            return null;
        }

        return $adults <= $room->max_occupancy - $children
            && ($room->max_adults === null || $adults <= $room->max_adults)
            && ($room->max_children === null || $children <= $room->max_children);
    }
}
