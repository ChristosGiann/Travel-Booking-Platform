<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Domain\Amenity;
use App\Modules\Catalog\Domain\RoomType;
use App\Modules\Identity\Domain\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetadataTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_replaces_only_metadata_for_assigned_properties(): void
    {
        $manager = User::factory()->create(['role' => Role::Manager]);
        $room = RoomType::factory()->create();
        $property = $room->property;
        $property->managers()->attach($manager);
        $other = RoomType::factory()->create();
        $amenity = Amenity::factory()->create();
        $path = "/api/manager/properties/{$property->slug}";
        $ids = ['amenity_ids' => [$amenity->id]];
        $this->putJson("$path/amenities", $ids)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->putJson("$path/amenities", $ids)->assertForbidden();
        $this->actingAs($manager)->putJson("$path/amenities", $ids)->assertOk();
        $this->putJson("$path/room-types/{$room->slug}/amenities", $ids)->assertOk();
        $this->putJson("$path/room-types/{$other->slug}/amenities", $ids)->assertNotFound();
        $this->assertSame([$amenity->id], $room->amenities()->pluck('amenities.id')->all());
        $this->putJson("$path/amenities", ['amenity_ids' => [$amenity->id + 1]])->assertUnprocessable();
        $this->assertSame([$amenity->id], $property->amenities()->pluck('amenities.id')->all());
        $this->putJson("$path/amenities", ['amenity_ids' => []])->assertOk();
        $this->assertDatabaseCount('property_amenities', 0);
        $images = ['images' => [['reference' => 'exterior.webp', 'alt_text' => 'Hotel exterior']]];
        $this->putJson("$path/images", $images)->assertOk()->assertExactJson(['data' => [
            ['url' => '/catalogue-images/exterior.webp', 'alt_text' => 'Hotel exterior', 'position' => 0],
        ]]);
        $this->putJson("/api/manager/properties/{$other->property->slug}/images", $images)->assertNotFound();
        foreach (['../secret.png', 'http://example.test/a.png', 'file.svg', '%2e%2e.png'] as $reference) {
            $this->putJson("$path/images", ['images' => [['reference' => $reference, 'alt_text' => 'Invalid']]])
                ->assertUnprocessable()->assertJsonValidationErrors('images.0.reference');
        }
        $this->assertDatabaseCount('property_images', 1);
        $this->putJson("$path/images", ['images' => []])->assertOk();
        $this->assertDatabaseCount('property_images', 0);
    }
}
