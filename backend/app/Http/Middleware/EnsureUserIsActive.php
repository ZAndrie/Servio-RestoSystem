<?php

namespace App\Http\Middleware;

use App\Support\SecurityLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $user->is_active) {
            // Revoke any lingering tokens belonging to a deactivated staff account.
            $user->tokens()->delete();

            SecurityLogger::record('auth.inactive_token_revoked', $request, [
                'user_id' => $user->id,
                'role' => $user->role,
            ], 'warning');

            return response()->json([
                'message' => 'This staff account is inactive. Please ask your administrator.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
