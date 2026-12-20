<?php

namespace App\Modules\Catalog\Delivery\Resources;

use App\Modules\Catalog\Domain\Property;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Property */
class PropertyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only([
            'slug', 'name', 'description', 'address', 'city', 'country_code', 'latitude',
            'longitude', 'status', 'timezone', 'check_in_time', 'check_out_time',
        ]);
    }
}
