<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use App\Modules\Catalog\Domain\Property;
use App\Modules\Identity\Domain\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PropertyAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_controls_assignments_and_manager_access_is_scoped(): void
    {
        $manager = User::factory()->create(['role' => Role::Manager]);
        $admin = User::factory()->create(['role' => Role::Admin]);
        $customer = User::factory()->create();
        $property = Property::factory()->create();
        $other = Property::factory()->create();
        $path = "/api/admin/properties/{$property->slug}/managers/{$manager->id}";
        $this->putJson($path)->assertUnauthorized();
        $this->actingAs($customer)->putJson($path)->assertForbidden();
        $this->actingAs($manager)->putJson($path)->assertForbidden();
        $this->putJson("/api/admin/properties/missing/managers/{$manager->id}")->assertForbidden();
        $this->putJson("/api/admin/users/{$manager->id}/role", ['role' => Role::Admin->value])->assertForbidden();
        $this->actingAs($admin)->putJson($path)->assertNoContent();
        $this->putJson($path)->assertNoContent();
        $this->assertDatabaseCount('property_managers', 1);
        $this->assertSame([$property->id], Property::manageableBy($manager)->pluck('id')->all());
        $this->assertTrue(Gate::forUser($manager)->allows('update', $property));
        $this->assertSame(404, Gate::forUser($manager)->inspect('update', $other)->status());
        $this->assertFalse(Gate::forUser($customer)->allows('viewAny', Property::class));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $other));
        $this->deleteJson($path)->assertNoContent();
        $this->assertFalse(Gate::forUser($manager)->allows('update', $property));
        $this->putJson($path)->assertNoContent();
        $this->putJson("/api/admin/users/{$manager->id}/role", ['role' => Role::Customer->value])->assertNoContent();
        $this->assertDatabaseCount('property_managers', 0);
        $this->putJson($path)->assertUnprocessable();
    }
}
