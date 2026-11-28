<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_liveness_does_not_access_dependencies(): void
    {
        DB::shouldReceive('connection')->never();
        Redis::shouldReceive('connection')->never();

        $this->getJson('/health/live')->assertOk()->assertExactJson(['status' => 'ok']);
    }

    #[DataProvider('dependencyStates')]
    public function test_readiness_reports_dependency_states(bool $databaseUp, bool $redisUp): void
    {
        DB::shouldReceive('connection')->with('pgsql')->once()->andReturnSelf();
        $query = DB::shouldReceive('select')->with('SELECT 1')->once();

        if ($databaseUp) {
            $query->andReturn([]);
        } else {
            $query->andThrow(new RuntimeException('private database credentials'));
        }

        Redis::shouldReceive('connection')->once()->andReturnSelf();
        $ping = Redis::shouldReceive('ping')->once();

        if ($redisUp) {
            $ping->andReturn(true);
        } else {
            $ping->andThrow(new RuntimeException('private redis credentials'));
        }

        $this->getJson('/health/ready')
            ->assertStatus($databaseUp && $redisUp ? 200 : 503)
            ->assertExactJson([
                'status' => $databaseUp && $redisUp ? 'ok' : 'unavailable',
                'checks' => [
                    'postgresql' => $databaseUp ? 'ok' : 'failed',
                    'redis' => $redisUp ? 'ok' : 'failed',
                ],
            ]);
    }

    public static function dependencyStates(): array
    {
        return [[true, true], [false, true], [true, false], [false, false]];
    }

    public function test_request_context_uses_a_fresh_server_generated_id(): void
    {
        $contexts = [];
        Log::shouldReceive('withContext')->twice()->andReturnUsing(
            function (array $context) use (&$contexts): void {
                $contexts[] = $context;
            },
        );

        $first = $this->withHeader('X-Request-ID', 'untrusted-client-value')->getJson('/health/live');
        $second = $this->getJson('/health/live');
        $firstId = $first->headers->get('X-Request-ID');

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $firstId);
        $this->assertNotSame($firstId, $second->headers->get('X-Request-ID'));
        $this->assertSame([
            ['request_id' => $firstId],
            ['request_id' => $second->headers->get('X-Request-ID')],
        ], $contexts);
    }

    public function test_readiness_failure_logs_only_dependency_states(): void
    {
        Log::shouldReceive('withContext')->once();
        DB::shouldReceive('connection')->with('pgsql')
            ->andThrow(new RuntimeException('password=secret'));
        Redis::shouldReceive('connection')->andReturnSelf();
        Redis::shouldReceive('ping')->andReturn(false);

        Log::shouldReceive('warning')->once()->with(
            'Application readiness check failed.',
            ['checks' => ['postgresql' => 'failed', 'redis' => 'failed']],
        );

        $this->getJson('/health/ready')->assertStatus(503);
    }
}
