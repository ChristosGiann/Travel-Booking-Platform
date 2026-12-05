<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_recovery_response_does_not_disclose_account_and_broker_throttles_mail(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'recovery@example.test']);
        $known = $this->postJson('/api/forgot-password', ['email' => ' RECOVERY@example.test '])->assertOk()->json();
        $this->assertSame($known, $this->postJson('/api/forgot-password', ['email' => 'missing@example.test'])->assertOk()->json());
        $this->assertSame($known, $this->postJson('/api/forgot-password', ['email' => $user->email])->assertOk()->json());
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $stored = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');
            $this->assertTrue(Hash::check($notification->token, $stored));
            $message = $notification->toMail($user);
            $this->assertSame('smtp', $message->mailer);
            $this->assertStringStartsWith(config('app.url').'/?reset_token=', $message->actionUrl);

            return true;
        });
    }

    public function test_reset_token_changes_password_once_and_rotates_remember_token(): void
    {
        $user = User::factory()->create(['remember_token' => 'old-remember-token']);
        $payload = $this->payload($user, Password::createToken($user));
        $this->postJson('/api/reset-password', $payload)->assertOk();
        $this->assertTrue(Hash::check($payload['password'], $user->fresh()->password));
        $this->assertNotSame('old-remember-token', $user->fresh()->remember_token);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->postJson('/api/reset-password', $payload)->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertUnprocessable();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => $payload['password']])->assertOk();
    }

    public function test_invalid_expired_and_other_account_tokens_fail_without_changing_password(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $hash = $user->password;
        $token = Password::createToken($user);
        $this->postJson('/api/reset-password', $this->payload($user, 'invalid'))->assertUnprocessable();
        $this->postJson('/api/reset-password', $this->payload($other, $token))->assertUnprocessable();
        $this->travel(61)->minutes();
        $this->postJson('/api/reset-password', $this->payload($user, $token))->assertUnprocessable();
        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_recovery_endpoints_are_rate_limited_for_unknown_accounts_too(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/forgot-password', ['email' => 'unknown@example.test'])->assertOk();
        }
        $this->postJson('/api/forgot-password', ['email' => 'unknown@example.test'])->assertStatus(429);
        $this->postJson('/api/reset-password')->assertStatus(429);
    }

    public function test_reset_validation_preserves_token_and_rejects_weak_passwords(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        foreach (['short', str_repeat('é', 40)] as $password) {
            $this->postJson('/api/reset-password', [...$this->payload($user, $token), 'password' => $password, 'password_confirmation' => $password])
                ->assertUnprocessable()->assertJsonValidationErrors('password');
        }
        $this->assertTrue(Password::tokenExists($user, $token));
    }

    public function test_a_session_created_before_password_reset_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertOk();
        $oldHash = session('password_hash_web');
        $this->assertSame($user->password, $oldHash);
        $this->postJson('/api/reset-password', $this->payload($user, Password::createToken($user)))->assertOk();
        Auth::forgetGuards();
        // Simulate another browser retaining its old session after the reset.
        $this->actingAs($user->fresh(), 'web')->withSession(['password_hash_web' => $oldHash])
            ->getJson('/api/me')->assertUnauthorized();
    }

    private function payload(User $user, string $token): array
    {
        return ['email' => $user->email, 'token' => $token, 'password' => 'new-secure-password', 'password_confirmation' => 'new-secure-password'];
    }
}
