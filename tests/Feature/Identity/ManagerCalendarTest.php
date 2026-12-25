<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use App\Modules\Identity\Domain\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagerCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_navigation_follows_the_property_policy(): void
    {
        $this->withoutVite();
        $this->get('/manager/calendar')->assertOk()->assertViewIs('app');
        $this->getJson('/api/manager/properties')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson('/api/me')->assertJsonMissingPath('data.can_manage');
        $this->getJson('/api/manager/properties')->assertForbidden();
    }

    public function test_manager_receives_calendar_navigation(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Manager]))->getJson('/api/me')->assertJsonPath('data.can_manage', true);
        $this->getJson('/api/manager/properties')->assertOk();
    }

    public function test_admin_receives_calendar_navigation(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))->getJson('/api/me')->assertJsonPath('data.can_manage', true);
        $this->getJson('/api/manager/properties')->assertOk();
    }
}
