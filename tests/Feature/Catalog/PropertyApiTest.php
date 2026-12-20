<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Domain\Property;
use App\Modules\Identity\Domain\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_creates_and_updates_only_assigned_properties(): void
    {
        $manager = User::factory()->create(['role' => Role::Manager]);
        $other = Property::factory()->create();
        $path = '/api/manager/properties';
        $data = ['name' => 'Hotel', 'slug' => 'hotel', 'address' => 'Main St', 'city' => 'Athens', 'country_code' => 'GR'];
        $this->getJson($path)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson($path, $data)->assertForbidden();
        $this->actingAs($manager)->postJson($path, $data)->assertCreated()->assertJsonPath('data.slug', 'hotel');
        $this->assertDatabaseHas('property_managers', ['user_id' => $manager->id, 'property_id' => Property::whereSlug('hotel')->firstOrFail()->id]);
        $this->getJson($path)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("$path/hotel")->assertOk();
        $this->getJson("$path/{$other->slug}")->assertNotFound();
        $this->patchJson("$path/{$other->slug}", ['name' => 'Changed'])->assertNotFound();
        $this->postJson($path, $data)->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->patchJson("$path/hotel", ['latitude' => 37])->assertUnprocessable()->assertJsonValidationErrors('latitude');
        $this->patchJson("$path/hotel", ['status' => 'archived', 'latitude' => 37, 'longitude' => 24, 'property_id' => $other->id])
            ->assertOk()->assertJsonPath('data.status', 'archived');
        $this->assertDatabaseHas('properties', ['id' => $other->id, 'name' => $other->name]);
    }
}
