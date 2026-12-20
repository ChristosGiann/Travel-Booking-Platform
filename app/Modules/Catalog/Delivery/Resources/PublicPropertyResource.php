<?php

namespace App\Modules\Catalog\Delivery\Resources;

use App\Modules\Catalog\Domain\Property;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Property */
class PublicPropertyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'city' => $this->city,
            'country_code' => $this->country_code,
            'cover_image' => $this->whenLoaded('coverImage', fn () => PropertyImageResource::make($this->coverImage)),
            'images' => PropertyImageResource::collection($this->whenLoaded('images')),
            'amenities' => AmenityResource::collection($this->whenLoaded('amenities')),
            'room_types' => PublicRoomTypeResource::collection($this->whenLoaded('roomTypes')),
        ];
    }
}
