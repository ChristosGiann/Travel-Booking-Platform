<?php

namespace Database\Seeders;

use App\Modules\Catalog\Domain\Property;
use App\Modules\Catalog\Domain\RoomType;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        Property::factory()->has(RoomType::factory()->count(2))->create();
    }
}
