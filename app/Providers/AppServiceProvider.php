<?php

namespace App\Providers;

use App\Models\User;
use App\Observers\UserObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
        User::observe(UserObserver::class);

        Gate::define('manage-platform', fn (User $user) => $user->is_admin);

        $this->configureRateLimits();
    }

    private function configureRateLimits(): void
    {
        RateLimiter::for('registration', fn (Request $request) => [
            Limit::perMinute(5)->by('minute:'.$request->ip()),
            Limit::perHour(30)->by('hour:'.$request->ip()),
        ]);

        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        RateLimiter::for('public-proposal', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        RateLimiter::for('public-answer', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        // Proposals go to any address the user types, so sending has to be limited.
        $tooManyEmails = fn () => back()->withInput()->with('error', 'You reached the sending limit. Please try again later.');

        RateLimiter::for('proposal-email', fn (Request $request) => [
            Limit::perMinute(5)->by('minute:'.$request->user()->id)->response($tooManyEmails),
            Limit::perDay(50)->by('day:'.$request->user()->id)->response($tooManyEmails),
        ]);
    }
}
