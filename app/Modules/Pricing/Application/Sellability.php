<?php

namespace App\Modules\Pricing\Application;

use App\Modules\Inventory\Application\Availability;
use App\Modules\Inventory\Application\Stay;
use App\Modules\Inventory\Application\StayFailure;
use App\Modules\Inventory\Application\StayResult;
use App\Modules\Pricing\Domain\RatePlan;
use App\Modules\Pricing\Domain\RatePlanStatus;

final readonly class Sellability
{
    public function __construct(private Availability $inventory) {}

    public function evaluate(Stay $stay, int $ratePlanId): StayResult
    {
        if ($ratePlanId < 1) {
            return StayResult::denied(StayFailure::InvalidInput);
        }
        $availability = $this->inventory->evaluate($stay);
        if (! $availability->passed()) {
            return $availability;
        }
        $plan = RatePlan::query()->where('room_type_id', $stay->roomTypeId)
            ->where('status', RatePlanStatus::Active)->find($ratePlanId);
        if (! $plan) {
            return StayResult::denied(StayFailure::InvalidPlan);
        }
        $nights = $stay->nights();
        $rates = $plan->rateDays()->where('stay_date', '>=', $stay->checkIn)
            ->where('stay_date', '<', $stay->checkOut)->orderBy('stay_date')->get();
        if ($rates->count() !== $nights) {
            return StayResult::denied(StayFailure::MissingRate);
        }
        foreach ($rates as $index => $rate) {
            $date = $rate->stay_date->toDateString();
            if ($index === 0 && $rate->closed_to_arrival) {
                return StayResult::denied(StayFailure::Arrival, $date);
            }
            if ($index === $nights - 1 && $rate->closed_to_departure) {
                return StayResult::denied(StayFailure::Departure, $date);
            }
            if ($rate->minimum_stay > $nights) {
                return StayResult::denied(StayFailure::MinimumStay, $date);
            }
        }

        return $availability;
    }
}
