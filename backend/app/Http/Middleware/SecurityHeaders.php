<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Sensitive API paths whose responses must never be cached by browsers or LAN proxies.
     *
     * @var list<string>
     */
    private const NO_STORE_PATHS = [
        'api/login',
        'api/logout',
        'api/logout-all',
        'api/me',
        'api/sessions',
        'api/change-password',
        'api/setup/admin',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');
        $response->headers->set('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'");
        $response->headers->remove('X-Powered-By');

        $isSensitive = $request->user() !== null
            || $request->bearerToken() !== null
            || in_array(ltrim($request->path(), '/'), self::NO_STORE_PATHS, true);

        if ($isSensitive) {
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
