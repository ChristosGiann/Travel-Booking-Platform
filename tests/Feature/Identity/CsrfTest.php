<?php

namespace Tests\Feature\Identity;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CsrfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Exercise the real token validation; Laravel otherwise skips it in tests.
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
    }

    public function test_csrf_cookie_is_readable_but_session_cookie_is_http_only(): void
    {
        $response = $this->get('/sanctum/csrf-cookie')->assertNoContent();
        $this->assertFalse($response->getCookie('XSRF-TOKEN')->isHttpOnly());
        $this->assertTrue($response->getCookie(config('session.cookie'))->isHttpOnly());
        $this->assertSame('lax', $response->getCookie(config('session.cookie'))->getSameSite());
    }

    public function test_mutations_reject_missing_or_invalid_csrf_even_without_origin_header(): void
    {
        foreach (['/api/register', '/api/login', '/api/logout', '/api/forgot-password', '/api/reset-password'] as $url) {
            $this->postJson($url)->assertStatus(419);
            $this->withSession(['_token' => 'expected'])->postJson($url, [], ['X-CSRF-TOKEN' => 'incorrect'])->assertStatus(419);
        }
    }

    public function test_matching_csrf_token_allows_registration(): void
    {
        $this->withSession(['_token' => 'expected'])->postJson('/api/register', [
            'name' => 'Test', 'email' => 'csrf@example.test',
            'password' => 'long-password-123', 'password_confirmation' => 'long-password-123',
        ], ['X-CSRF-TOKEN' => 'expected'])->assertCreated();
    }

    public function test_browser_xsrf_cookie_flow_registers_a_user(): void
    {
        $response = $this->get('/sanctum/csrf-cookie')->assertNoContent();
        $cookieName = config('session.cookie');
        $this->withUnencryptedCookie($cookieName, $response->getCookie($cookieName, false)->getValue())
            ->postJson('/api/register', [
                'name' => 'Browser', 'email' => 'browser@example.test',
                'password' => 'long-password-123', 'password_confirmation' => 'long-password-123',
            ], ['X-XSRF-TOKEN' => $response->getCookie('XSRF-TOKEN', false)->getValue()])
            ->assertCreated();
    }
}
