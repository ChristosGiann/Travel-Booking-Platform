<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SessionTest extends TestCase
{
    use RefreshDatabase;

    private function registration(): array
    {
        return ['name' => 'Test User', 'email' => 'USER@example.test', 'password' => 'long-password-123', 'password_confirmation' => 'long-password-123'];
    }

    public function test_registration_hashes_password_and_returns_only_safe_fields(): void
    {
        $this->get('/sanctum/csrf-cookie')->assertNoContent();
        $oldId = session()->getId();
        $response = $this->postJson('/api/register', $this->registration())->assertCreated();
        $user = User::sole();
        $response->assertExactJson(['data' => ['id' => $user->id, 'name' => 'Test User', 'email' => 'user@example.test']]);
        $this->assertTrue(Hash::check('long-password-123', $user->password));
        $this->assertNotSame($oldId, session()->getId());
        $this->assertAuthenticatedAs($user, 'web');
        $this->getJson('/api/me')->assertOk()->assertJsonPath('data.id', $user->id);
    }

    public function test_registration_rejects_duplicate_email_invalid_password_and_privilege_fields(): void
    {
        User::factory()->create(['email' => 'user@example.test']);
        $this->postJson('/api/register', $this->registration())->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/register', [...$this->registration(), 'email' => 'new@example.test', 'password' => 'short', 'role' => 'admin', 'is_admin' => true, 'permissions' => ['*']])
            ->assertUnprocessable()->assertJsonValidationErrors(['password', 'role', 'is_admin', 'permissions']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_login_rotates_session_and_logout_invalidates_authentication(): void
    {
        $user = User::factory()->create(['password' => 'long-password-123']);
        $this->get('/sanctum/csrf-cookie')->assertNoContent();
        $before = session()->getId();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'long-password-123'])->assertOk()->assertJsonPath('data.id', $user->id);
        $this->assertNotSame($before, session()->getId());
        $loggedInId = session()->getId();
        $token = session()->token();
        $this->postJson('/api/logout')->assertOk()->assertExactJson(['message' => 'Logged out.']);
        $this->assertNotSame($loggedInId, session()->getId());
        $this->assertNotSame($token, session()->token());
        Auth::forgetGuards();
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_guests_and_bearer_tokens_cannot_access_session_endpoints(): void
    {
        $this->get('/api/me')->assertUnauthorized()->assertJsonPath('message', 'Unauthenticated.');
        $this->postJson('/api/logout')->assertUnauthorized();
        $this->withToken('1|not-a-session')->getJson('/api/me')->assertUnauthorized();
    }

    public function test_invalid_credentials_have_the_same_response_and_are_rate_limited(): void
    {
        $user = User::factory()->create();
        $known = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnprocessable()->json();
        $unknown = $this->postJson('/api/login', ['email' => 'missing@example.test', 'password' => 'wrong'])->assertUnprocessable()->json();
        $this->assertSame($known, $unknown);
        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/login', ['email' => 'missing@example.test', 'password' => 'wrong'])->assertUnprocessable();
        }
        $this->postJson('/api/login', ['email' => 'missing@example.test', 'password' => 'wrong'])->assertTooManyRequests();
        $this->assertGuest('web');
    }

    public function test_malformed_email_and_multibyte_password_are_validation_errors(): void
    {
        $this->postJson('/api/login', ['email' => ['bad'], 'password' => 'wrong'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $password = str_repeat(chr(195).chr(169), 40);
        $this->postJson('/api/register', [...$this->registration(), 'password' => $password, 'password_confirmation' => $password])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertDatabaseCount('users', 0);
    }
}
