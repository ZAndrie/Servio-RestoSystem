<?php

namespace App\Http\Middleware;

use App\Support\SecurityLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'This staff account is inactive. Please ask your administrator.',
            ], Response::HTTP_FORBIDDEN);
        }

        if (! in_array($user->role, $roles, true)) {
            SecurityLogger::record('rbac.forbidden', $request, [
                'user_id' => $user->id,
                'role' => $user->role,
                'required_roles' => $roles,
            ], 'warning');

            return response()->json([
                'message' => 'Forbidden. You do not have permission to access this resource.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
