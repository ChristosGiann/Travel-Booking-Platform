<?php

namespace Tests\Feature\Pricing;

use App\Models\User;
use App\Modules\Catalog\Domain\RoomType;
use App\Modules\Identity\Domain\Role;
use App\Modules\Pricing\Domain\RatePlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatePlanApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_rate_plans_are_scoped_to_the_assigned_room_and_property(): void
    {
        $manager = User::factory()->create(['role' => Role::Manager]);
        $room = RoomType::factory()->create();
        $room->property->managers()->attach($manager);
        $foreign = RatePlan::factory()->create();
        $base = "/api/manager/properties/{$room->property->slug}/room-types/{$room->slug}/rate-plans";
        $other = "/api/manager/properties/{$foreign->roomType->property->slug}/room-types/{$foreign->roomType->slug}/rate-plans";
        $this->getJson($base)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson($base)->assertForbidden();
        $this->actingAs($manager)->postJson($base, ['name' => 'Standard', 'refundable' => true])->assertCreated()
            ->assertJsonPath('data.status', 'draft')->assertJsonPath('data.refundable', true);
        $plan = $room->ratePlans()->firstOrFail();
        $this->getJson($base)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("$base/{$plan->id}")->assertOk()->assertExactJson(['data' => [
            'id' => $plan->id, 'name' => 'Standard', 'status' => 'draft', 'refundable' => true,
        ]]);
        $this->patchJson("$base/{$plan->id}", ['status' => 'archived'])->assertOk()->assertJsonPath('data.status', 'archived');
        $this->patchJson("$base/{$plan->id}", ['name' => ' ', 'status' => 'unknown', 'room_type_id' => $foreign->room_type_id])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'status', 'room_type_id']);
        $this->getJson($other)->assertNotFound();
        $this->getJson("$base/{$foreign->id}")->assertNotFound();
        $this->patchJson("$other/{$foreign->id}", ['name' => 'Changed'])->assertNotFound();
        $this->assertDatabaseHas('rate_plans', ['id' => $foreign->id, 'name' => $foreign->name]);
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))
            ->getJson("$other/{$foreign->id}")->assertOk();
    }
}
