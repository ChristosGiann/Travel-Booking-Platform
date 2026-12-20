<?php

namespace Database\Factories;

use App\Modules\Pricing\Domain\RateDay;
use App\Modules\Pricing\Domain\RatePlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RateDay> */
class RateDayFactory extends Factory
{
    protected $model = RateDay::class;

    public function definition(): array
    {
        return [
            'rate_plan_id' => RatePlan::factory(),
            'stay_date' => today()->toDateString(),
            'price_amount_minor' => 12500,
            'currency' => 'EUR',
        ];
    }
}
