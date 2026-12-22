<?php

namespace App\Modules\Pricing\Delivery;

use App\Modules\Pricing\Domain\RateDay;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RateDay */
class RateDayResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'stay_date' => $this->stay_date->toDateString(),
            'price_amount_minor' => (string) $this->price_amount_minor,
            'currency' => $this->currency,
            'minimum_stay' => $this->minimum_stay,
            'closed_to_arrival' => $this->closed_to_arrival,
            'closed_to_departure' => $this->closed_to_departure,
        ];
    }
}
