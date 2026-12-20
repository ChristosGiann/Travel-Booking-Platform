<?php

namespace App\Modules\Catalog\Delivery\Resources;

use App\Modules\Catalog\Domain\PropertyImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PropertyImage */
class PropertyImageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['url' => '/catalogue-images/'.$this->reference, 'alt_text' => $this->alt_text, 'position' => $this->position];
    }
}
