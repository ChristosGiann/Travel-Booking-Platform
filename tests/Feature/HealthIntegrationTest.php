<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthIntegrationTest extends TestCase
{
    public function test_readiness_connects_to_real_postgresql_and_redis_services(): void
    {
        $this->getJson('/health/ready')
            ->assertOk()
            ->assertExactJson([
                'status' => 'ok',
                'checks' => ['postgresql' => 'ok', 'redis' => 'ok'],
            ]);
    }
}
