<?php

namespace Database\Factories;

use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Property> */
class PropertyFactory extends Factory
{
    protected $model = Property::class;

    public function definition(): array
    {
        return ['name' => fake()->company(), 'slug' => fake()->unique()->slug(3),
            'description' => fake()->paragraph(), 'address' => fake()->streetAddress(),
            'city' => fake()->city(), 'country_code' => 'GR', 'latitude' => 37.9838,
            'longitude' => 23.7275, 'status' => CatalogStatus::Draft,
            'timezone' => 'Europe/Athens', 'check_in_time' => '15:00:00', 'check_out_time' => '11:00:00'];
    }
}
