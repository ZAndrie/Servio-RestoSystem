<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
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
        if ($this->app->environment('production') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('login', function (Request $request): array {
            $email = strtolower(trim((string) $request->input('email', '')));
            $tooMany = static fn () => response()->json([
                'message' => 'Too many sign-in attempts. Please wait a minute and try again.',
            ], 429);

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip())->response($tooMany),
                Limit::perMinute(20)->by('ip|'.$request->ip())->response($tooMany),
            ];
        });

        RateLimiter::for('setup', function (Request $request): Limit {
            return Limit::perMinute(5)
                ->by($request->ip())
                ->response(function () {
                    return response()->json([
                        'message' => 'Too many setup attempts. Please wait a minute and try again.',
                    ], 429);
                });
        });

        RateLimiter::for('password-change', function (Request $request): Limit {
            $key = ($request->user()?->id ?? 'guest').'|'.$request->ip();

            return Limit::perMinute(5)
                ->by($key)
                ->response(function () {
                    return response()->json([
                        'message' => 'Too many password change attempts. Please wait a minute and try again.',
                    ], 429);
                });
        });

        RateLimiter::for('password-reset', function (Request $request): array {
            $email = strtolower(trim((string) $request->input('email', '')));
            $tooMany = static fn () => response()->json([
                'message' => 'Too many password reset requests. Please wait a minute and try again.',
            ], 429);

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip())->response($tooMany),
                Limit::perMinute(15)->by('ip|'.$request->ip())->response($tooMany),
            ];
        });

        RateLimiter::for('sensitive-write', function (Request $request): Limit {
            $key = ($request->user()?->id ?? 'guest').'|'.$request->ip();

            return Limit::perMinute(30)
                ->by($key)
                ->response(function () {
                    return response()->json([
                        'message' => 'Too many sensitive requests. Please slow down and try again.',
                    ], 429);
                });
        });

        RateLimiter::for('api', function (Request $request): Limit {
            $key = ($request->user()?->id ?? 'guest').'|'.$request->ip();

            return Limit::perMinute(180)
                ->by($key)
                ->response(function () {
                    return response()->json([
                        'message' => 'Too many requests. Please wait a moment and try again.',
                    ], 429);
                });
        });
    }
}
