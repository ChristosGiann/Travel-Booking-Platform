<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Domain\Property;
use App\Modules\Catalog\Domain\RoomType;
use App\Modules\Identity\Domain\Role;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomTypeApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_room_type_writes_are_scoped_and_validated(): void
    {
        $manager = User::factory()->create(['role' => Role::Manager]);
        $property = Property::factory()->create();
        $property->managers()->attach($manager);
        $foreignRoom = RoomType::factory()->create(['slug' => 'foreign']);
        $path = "/api/manager/properties/{$property->slug}/room-types";
        $foreignPath = "/api/manager/properties/{$foreignRoom->property->slug}/room-types";
        $data = ['name' => 'Double', 'slug' => 'double', 'base_occupancy' => 2, 'max_occupancy' => 3, 'max_adults' => 2, 'max_children' => 1];

        $this->getJson($path)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson($path, $data)->assertForbidden();
        $this->actingAs($manager)->postJson($path, $data)->assertCreated()->assertJsonPath('data.max_children', 1);
        $this->getJson($path)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("$path/double")->assertOk()->assertJsonPath('data.slug', 'double');
        $this->postJson($path, $data)->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->patchJson("$path/double", ['max_adults' => 1])->assertUnprocessable()->assertJsonValidationErrors('max_occupancy');
        $this->patchJson("$path/double", ['base_occupancy' => 4])->assertUnprocessable()->assertJsonValidationErrors('base_occupancy');
        $this->patchJson("$path/double", ['total_inventory' => -1])->assertUnprocessable()->assertJsonValidationErrors('total_inventory');
        $this->patchJson("$path/double", ['property_id' => $foreignRoom->property_id, 'id' => $foreignRoom->id])
            ->assertUnprocessable()->assertJsonValidationErrors(['property_id', 'id']);
        $this->patchJson("$path/double", ['total_inventory' => 5, 'status' => 'active'])->assertOk()->assertJsonPath('data.total_inventory', 5);
        $this->getJson($foreignPath)->assertNotFound();
        $this->postJson($foreignPath, $data)->assertNotFound();
        $this->getJson("$foreignPath/foreign")->assertNotFound();
        $this->patchJson("$foreignPath/foreign", ['name' => 'Changed'])->assertNotFound();
        $this->patchJson("$path/foreign", ['name' => 'Changed'])->assertNotFound();
        $this->assertDatabaseHas('room_types', ['id' => $foreignRoom->id, 'name' => $foreignRoom->name]);
        $this->assertDatabaseHas('room_types', ['property_id' => $property->id, 'max_adults' => 2, 'base_occupancy' => 2]);
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))
            ->postJson($foreignPath, $data)->assertCreated();
    }

    public function test_database_rejects_incomplete_guest_limits(): void
    {
        $roomType = RoomType::factory()->create();
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23514');
        $roomType->update(['max_adults' => 2]);
    }
}
