<?php

namespace App\Providers;

use App\Support\Tenancy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Tenancy::class, fn () => new Tenancy());
    }

    public function boot(): void
    {
        $this->configureRateLimiting();
        $this->configureGates();

        if (env('APP_ENV') == 'production') {
            $this->app['request']->server->set('HTTPS', true); // or $url->forceScheme('https');
}
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $r) =>
            Limit::perMinute(120)->by($r->user()?->id ?: $r->ip())
        );

        RateLimiter::for('login', fn (Request $r) =>
            Limit::perMinute(5)->by(strtolower((string) $r->input('email')) . '|' . $r->ip())
        );

        RateLimiter::for('webhook', fn (Request $r) =>
            Limit::perMinute(60)->by($r->ip())
        );
    }

    private function configureGates(): void
    {
        Gate::define('platform', fn ($user) => $user->isSuperAdmin());
        Gate::define('manage-school', fn ($user) => $user->isSchoolAdmin());
    }
}