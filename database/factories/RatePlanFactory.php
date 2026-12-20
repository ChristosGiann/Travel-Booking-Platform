<?php

namespace Database\Factories;

use App\Modules\Catalog\Domain\RoomType;
use App\Modules\Pricing\Domain\RatePlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RatePlan> */
class RatePlanFactory extends Factory
{
    protected $model = RatePlan::class;

    public function definition(): array
    {
        return ['room_type_id' => RoomType::factory(), 'name' => 'Standard rate'];
    }
}
