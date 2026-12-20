<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Catalog\Application\PropertyPolicy;
use App\Modules\Catalog\Domain\Property;
use App\Modules\Identity\Domain\Role;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Property::class, PropertyPolicy::class);
        Gate::define('administer-access', fn (User $actor): bool => $actor->role === Role::Admin);
        Gate::define('change-user-role', fn (User $actor, User $target): bool => $actor->role === Role::Admin && ! $actor->is($target));

        // Explicit SMTP prevents reset links from reaching the default log/failover mailers.
        ResetPassword::toMailUsing(function ($user, string $token): MailMessage {
            $url = rtrim(config('app.url'), '/').'/?'.http_build_query([
                'reset_token' => $token, 'email' => $user->getEmailForPasswordReset(),
            ]);

            return (new MailMessage)->mailer('smtp')->subject('Reset your password')
                ->line('A password reset was requested for your account.')
                ->action('Reset password', $url)
                ->line('This link expires in '.config('auth.passwords.users.expire').' minutes.')
                ->line('If you did not request this, no action is required.');
        });
        RateLimiter::for('password-recovery', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        // This first-party application does not issue or accept bearer tokens.
        Sanctum::getAccessTokenFromRequestUsing(fn (Request $request): ?string => null);
        RateLimiter::for('registration', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(hash('sha256', (is_string($request->input('email')) ? strtolower(trim($request->input('email'))) : '').'|'.$request->ip())),
            Limit::perMinute(30)->by($request->ip()),
        ]);
    }
}
