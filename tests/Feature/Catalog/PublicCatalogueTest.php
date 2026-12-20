<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Domain\Amenity;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Property;
use App\Modules\Catalog\Domain\PropertyImage;
use App\Modules\Catalog\Domain\RoomType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_only_published_display_fields(): void
    {
        $property = Property::factory()->create(['status' => CatalogStatus::Active]);
        $draft = Property::factory()->create();
        $archived = Property::factory()->create(['status' => CatalogStatus::Archived]);
        $room = RoomType::factory()->for($property)->create(['status' => CatalogStatus::Active, 'total_inventory' => 0]);
        RoomType::factory()->for($property)->create();
        $amenity = Amenity::factory()->create(['name' => 'Wi-Fi']);
        $property->amenities()->attach($amenity);
        $room->amenities()->attach($amenity);
        PropertyImage::factory()->create(['property_id' => $property->id, 'position' => 2]);
        PropertyImage::factory()->create(['property_id' => $property->id, 'position' => 1, 'reference' => 'cover.webp']);

        $list = $this->getJson('/api/properties')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.cover_image.url', '/catalogue-images/cover.webp')->json('data.0');
        $this->assertSame(['slug', 'name', 'description', 'city', 'country_code', 'cover_image'], array_keys($list));
        $detail = $this->getJson("/api/properties/{$property->slug}")->assertOk()
            ->assertJsonPath('data.amenities.0.name', 'Wi-Fi')
            ->assertJsonPath('data.images.0.url', '/catalogue-images/cover.webp')
            ->assertJsonCount(1, 'data.room_types')->assertJsonPath('data.room_types.0.slug', $room->slug)
            ->json('data');
        $this->assertSame(['slug', 'name', 'description', 'city', 'country_code', 'images', 'amenities', 'room_types'], array_keys($detail));
        $this->assertSame(['slug', 'name', 'description', 'max_occupancy', 'amenities'], array_keys($detail['room_types'][0]));
        foreach ([$draft->slug, $archived->slug, 'missing'] as $slug) {
            $this->getJson("/api/properties/{$slug}")->assertNotFound();
        }
    }

    public function test_empty_and_paginated_results_are_stable(): void
    {
        $this->getJson('/api/properties')->assertOk()->assertJsonPath('data', []);
        $properties = Property::factory()->count(13)->create(['status' => CatalogStatus::Active, 'name' => 'Same name']);
        $this->getJson('/api/properties')->assertOk()->assertJsonCount(12, 'data')->assertJsonPath('data.0.slug', $properties[0]->slug);
        $this->getJson('/api/properties?page=2')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', $properties[12]->slug);
        $this->getJson('/api/properties?page=0')->assertUnprocessable()->assertJsonValidationErrors('page');
    }
}
