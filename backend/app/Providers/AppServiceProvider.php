<?php

namespace App\Providers;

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
        RateLimiter::for('login', function (Request $request): Limit {
            $email = strtolower(trim((string) $request->input('email', '')));

            return Limit::perMinute(10)
                ->by($email.'|'.$request->ip())
                ->response(function () {
                    return response()->json([
                        'message' => 'Too many sign-in attempts. Please wait a minute and try again.',
                    ], 429);
                });
        });

        RateLimiter::for('register', function (Request $request): Limit {
            $email = strtolower(trim((string) $request->input('email', '')));

            return Limit::perMinute(5)
                ->by($email.'|'.$request->ip())
                ->response(function () {
                    return response()->json([
                        'message' => 'Too many sign-up requests. Please wait a minute and try again.',
                    ], 429);
                });
        });

        RateLimiter::for('setup', function (Request $request): Limit {
            return Limit::perMinute(10)
                ->by($request->ip())
                ->response(function () {
                    return response()->json([
                        'message' => 'Too many setup attempts. Please wait a minute and try again.',
                    ], 429);
                });
        });
    }
}
