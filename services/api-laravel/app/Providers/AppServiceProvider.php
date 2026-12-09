<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
        Gate::define('manage-users', fn (User $user): bool => $user->hasPermission('users.manage'));
        Gate::define('manage-governance', fn (User $user): bool => $user->isAdministrator());
        Gate::define('view-audit-events', fn (User $user): bool => $user->hasPermission('audit.view'));
        RateLimiter::for('api-global', function (Request $request) {
            $ip = $request->ip() ?? 'unknown';
            $packed = @inet_pton($ip);
            if ($packed !== false && strlen($packed) === 16 && substr($packed, 0, 12) === str_repeat("\0", 10)."\xff\xff") {
                $ip = inet_ntop(substr($packed, 12)) ?: $ip;
            } elseif ($packed !== false) {
                $ip = inet_ntop($packed) ?: $ip;
            }

            return Limit::perMinute((int) config('services.rate_limits.api_per_minute', 120))
                ->by('api:'.hash('sha256', $ip));
        });
    }
}
