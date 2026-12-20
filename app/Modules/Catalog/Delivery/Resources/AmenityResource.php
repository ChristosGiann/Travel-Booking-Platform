<?php

namespace App\Modules\Catalog\Delivery\Resources;

use App\Modules\Catalog\Domain\Amenity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Amenity */
class AmenityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['name' => $this->name, 'category' => $this->category];
    }
}
