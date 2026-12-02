<?php

namespace App\Providers;

use App\Models\Application;
use App\Models\Role;
use App\Models\SsoSession;
use App\Models\User;
use App\Policies\ApplicationPolicy;
use App\Policies\RolePolicy;
use App\Policies\SsoSessionPolicy;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        User::class => UserPolicy::class,
        Role::class => RolePolicy::class,
        Application::class => ApplicationPolicy::class,
        SsoSession::class => SsoSessionPolicy::class,
    ];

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
        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }

        $this->configureRateLimiting();
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            $email = strtolower(trim((string) $request->input('email', '')));

            return Limit::perMinute(10)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('oauth-token', function (Request $request): Limit {
            $clientId = trim((string) $request->input('client_id', ''));

            return Limit::perMinute(30)->by($clientId.'|'.$request->ip());
        });

        RateLimiter::for('oauth-userinfo', function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) $request->ip());
        });

        RateLimiter::for('sso-backchannel', function (Request $request): Limit {
            $clientId = trim((string) $request->input('client_id', ''));

            return Limit::perMinute(30)->by($clientId.'|'.$request->ip());
        });

        RateLimiter::for('api-client', function (Request $request): Limit {
            $clientId = trim((string) $request->header('X-Client-Id', ''));

            return Limit::perMinute(120)->by(($clientId !== '' ? $clientId : 'anonymous').'|'.$request->ip());
        });
    }
}
