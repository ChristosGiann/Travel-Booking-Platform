<?php

namespace App\Modules\Pricing\Delivery;

use App\Modules\Pricing\Domain\RatePlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RatePlan */
class RatePlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'status' => $this->status->value, 'refundable' => $this->refundable];
    }
}
