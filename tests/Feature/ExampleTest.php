<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->withoutVite();

        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertViewIs('app')
            ->assertSee('<div id="app"></div>', false);
    }

    public function test_account_and_property_deep_links_render_the_spa_shell(): void
    {
        $this->withoutVite();

        $this->get('/account')->assertOk()->assertViewIs('app');
        $this->get('/properties/example-property')->assertOk()->assertViewIs('app');
        $this->getJson('/api/not-a-route')->assertNotFound();
    }
}
