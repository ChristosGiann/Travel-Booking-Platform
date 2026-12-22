<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\RoomType;
use App\Modules\Identity\Domain\Role;
use App\Modules\Inventory\Domain\InventoryDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendar_access_and_retries_preserve_allocations(): void
    {
        $room = RoomType::factory()->create();
        $manager = User::factory()->create(['role' => Role::Manager]);
        $room->property->managers()->attach($manager);
        $day = InventoryDay::factory()->for($room)->create(['stay_date' => '2027-01-02', 'held_quantity' => 2, 'booked_quantity' => 1]);
        $path = $this->path($room);
        $range = '?from=2027-01-01&to=2027-01-03';
        $batch = ['days' => [['stay_date' => '2027-01-02', 'total_quantity' => 5, 'closed' => true]]];

        $this->getJson($path.$range)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->putJson($path, $batch)->assertForbidden();
        $this->actingAs($manager)->getJson($this->path(RoomType::factory()->create()).$range)->assertNotFound();
        $this->putJson($this->path(RoomType::factory()->create()), $batch)->assertNotFound();
        $this->putJson($path, $batch)->assertOk();
        $this->putJson($path, $batch)->assertOk();
        $this->assertDatabaseCount('inventory_days', 1);
        $this->assertDatabaseHas('inventory_days', ['id' => $day->id, 'held_quantity' => 2, 'booked_quantity' => 1]);
        $this->getJson($path.$range)->assertExactJson(['data' => [[
            'stay_date' => '2027-01-02', 'total_quantity' => 5, 'held_quantity' => 2,
            'booked_quantity' => 1, 'available_quantity' => 2, 'closed' => true,
        ]]]);
        $this->getJson($path.'?from=2027-01-03&to=2027-01-03')->assertExactJson(['data' => []]);
        $room->update(['status' => CatalogStatus::Archived]);
        $this->getJson($path.$range)->assertConflict();
        $this->putJson($path, $batch)->assertConflict();
    }

    public function test_a_capacity_conflict_rolls_back_earlier_writes(): void
    {
        $room = RoomType::factory()->create();
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        InventoryDay::factory()->for($room)->create(['stay_date' => '2027-01-02', 'held_quantity' => 2, 'booked_quantity' => 3]);
        $path = $this->path($room);
        $valid = ['stay_date' => '2027-01-01', 'total_quantity' => 6, 'closed' => false];
        $this->putJson($path, ['days' => [$valid, [...$valid, 'stay_date' => '2027-01-02', 'total_quantity' => 4]]])
            ->assertUnprocessable()->assertJsonValidationErrors('days.1.total_quantity');
        $this->assertDatabaseMissing('inventory_days', ['stay_date' => '2027-01-01']);
        $this->assertDatabaseHas('inventory_days', ['stay_date' => '2027-01-02', 'total_quantity' => 10]);
        $this->putJson($path, ['days' => [[...$valid, 'held_quantity' => 0, 'booked_quantity' => 0]]])->assertUnprocessable();
        $this->putJson($path, ['days' => [[...$valid, 'total_quantity' => -1]]])->assertUnprocessable();
        $this->putJson($path, ['days' => [$valid, $valid]])->assertUnprocessable();
        $this->getJson($path.'?from=2027-01-01&to=2028-01-03')->assertUnprocessable();
        $this->getJson($path.'?from=2027-02-29&to=2027-03-01')->assertUnprocessable();
        $this->assertDatabaseCount('inventory_days', 1);
    }

    private function path(RoomType $room): string
    {
        return "/api/manager/properties/{$room->property->slug}/room-types/{$room->slug}/inventory";
    }
}
