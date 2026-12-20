<?php

namespace Database\Factories;

use App\Modules\Catalog\Domain\RoomType;
use App\Modules\Inventory\Domain\InventoryDay;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InventoryDay> */
class InventoryDayFactory extends Factory
{
    protected $model = InventoryDay::class;

    public function definition(): array
    {
        return [
            'room_type_id' => RoomType::factory(),
            'stay_date' => today()->toDateString(),
            'total_quantity' => 10,
        ];
    }
}
