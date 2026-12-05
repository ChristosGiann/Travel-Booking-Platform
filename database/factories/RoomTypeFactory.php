<?php

namespace Database\Factories;

use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Property;
use App\Modules\Catalog\Domain\RoomType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RoomType> */
class RoomTypeFactory extends Factory
{
    protected $model = RoomType::class;

    public function definition(): array
    {
        return ['property_id' => Property::factory(), 'name' => 'Double room', 'slug' => fake()->unique()->slug(2),
            'description' => fake()->sentence(), 'max_occupancy' => 3, 'base_occupancy' => 2,
            'total_inventory' => 10, 'status' => CatalogStatus::Draft];
    }
}
