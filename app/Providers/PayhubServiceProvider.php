<?php

declare(strict_types=1);

namespace App\Providers;

use App\Accounts\Notifications\PayhubResetPassword;
use App\Accounts\Notifications\PayhubVerifyEmail;
use App\Payments\Events\PaymentStatusChanged;
use App\Payments\Services\PhoneHasher;
use App\Webhooks\Outbound\RecordWebhookOutbox;
use App\Webhooks\Outbound\UrlGuard;
use Filament\Auth\Notifications\ResetPassword as FilamentResetPassword;
use Filament\Auth\Notifications\VerifyEmail as FilamentVerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class PayhubServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Resolved lazily, so a missing key only fails when a phone number is actually hashed.
        $this->app->bind(PhoneHasher::class, fn () => new PhoneHasher((string) config('payhub.phone_hash_key')));
        $this->app->singleton(UrlGuard::class, fn () => new UrlGuard);
        // Filament sends these through the container: our versions carry Payhub's wording and templates.
        $this->app->bind(FilamentResetPassword::class, PayhubResetPassword::class);
        $this->app->bind(FilamentVerifyEmail::class, PayhubVerifyEmail::class);
    }

    public function boot(): void
    {
        Event::listen(PaymentStatusChanged::class, RecordWebhookOutbox::class);

        // Keyed on the token and on the IP, so it works whatever order middleware runs in
        // and rotating fake tokens does not escape the per-IP limit.
        RateLimiter::for('payhub-api', fn (Request $request) => [
            Limit::perMinute(120)->by('ip:'.$request->ip()),
            Limit::perMinute(60)->by('token:'.sha1((string) $request->bearerToken())),
        ]);
        RateLimiter::for('payhub-hooks', fn (Request $request) => Limit::perMinute(240)
            ->by('hook:'.$request->route('connectionId').':'.$request->ip()));

        Route::middleware('api')->prefix('api/v1')->group(base_path('routes/payhub_api.php'));
        Route::middleware('api')->group(base_path('routes/payhub_hooks.php'));
        Route::middleware('web')->group(base_path('routes/payhub_web.php'));

        $this->app->booted(function (): void {
            $schedule = $this->app->make(Schedule::class);
            $schedule->command('payments:expire')->everyMinute()->withoutOverlapping();
            $schedule->command('webhooks:dispatch')->everyMinute()->withoutOverlapping();
            $schedule->command('payments:reconcile')->everyTwoMinutes()->withoutOverlapping();
        });
    }
}
