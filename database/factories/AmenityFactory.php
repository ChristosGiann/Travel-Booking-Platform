<?php

namespace Database\Factories;

use App\Modules\Catalog\Domain\Amenity;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Amenity> */
class AmenityFactory extends Factory
{
    protected $model = Amenity::class;

    public function definition(): array
    {
        return ['category' => 'General', 'name' => fake()->unique()->words(3, true)];
    }
}
