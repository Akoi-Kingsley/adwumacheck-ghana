<?php

namespace App\Providers;

use App\Listeners\SendWelcomeNotifications;
use App\Models\CustomerAddress;
use App\Models\ServiceJob;
use App\Models\WorkerPayout;
use App\Policies\CustomerAddressPolicy;
use App\Policies\ServiceJobPolicy;
use App\Policies\WorkerPayoutPolicy;
use Illuminate\Auth\Events\Registered;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Event::listen(Registered::class, SendWelcomeNotifications::class);

        // Strict IDOR Authorization Policies
        Gate::policy(ServiceJob::class, ServiceJobPolicy::class);
        Gate::policy(CustomerAddress::class, CustomerAddressPolicy::class);
        Gate::policy(WorkerPayout::class, WorkerPayoutPolicy::class);

        // Named Security Rate Limiters
        RateLimiter::for('auth-attempts', function (Request $request): Limit {
            $key = strtolower((string) $request->input('login', $request->input('email', ''))).'|'.$request->ip();

            return Limit::perMinute(10)->by($key);
        });

        RateLimiter::for('finish-code', function (Request $request): Limit {
            $jobId = (string) ($request->route('serviceJob')?->id ?? $request->route('serviceJob') ?? 'job');
            $userId = (string) ($request->user()?->id ?? $request->ip());

            return Limit::perMinute(5)->by("finish-code:{$userId}:{$jobId}");
        });

        RateLimiter::for('arrival-pin', function (Request $request): Limit {
            $jobId = (string) ($request->route('serviceJob')?->id ?? $request->route('serviceJob') ?? 'job');
            $userId = (string) ($request->user()?->id ?? $request->ip());

            return Limit::perMinute(5)->by("arrival-pin:{$userId}:{$jobId}");
        });

        RateLimiter::for('booking-actions', function (Request $request): Limit {
            $key = (string) ($request->user()?->id ?? $request->ip());

            return Limit::perMinute(20)->by("booking-actions:{$key}");
        });
    }
}
