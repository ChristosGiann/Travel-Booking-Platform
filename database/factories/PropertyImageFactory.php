<?php

namespace Database\Factories;

use App\Modules\Catalog\Domain\Property;
use App\Modules\Catalog\Domain\PropertyImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PropertyImage> */
class PropertyImageFactory extends Factory
{
    protected $model = PropertyImage::class;

    public function definition(): array
    {
        return ['property_id' => Property::factory(), 'reference' => fake()->unique()->slug().'.webp', 'alt_text' => 'Exterior of the property', 'position' => fake()->unique()->numberBetween(0, 1000000)];
    }
}
