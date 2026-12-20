<?php

namespace App\Modules\Catalog\Delivery\Resources;

use App\Modules\Catalog\Domain\RoomType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RoomType */
class RoomTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [...$this->resource->only([
            'slug', 'name', 'description', 'status', 'max_occupancy', 'base_occupancy',
            'max_adults', 'max_children', 'total_inventory',
        ]),
            'amenity_ids' => $this->whenLoaded('amenities', fn () => $this->amenities->modelKeys()),
        ];
    }
}
