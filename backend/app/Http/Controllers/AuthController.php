<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Support\SecurityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    /**
     * Precomputed bcrypt hash used when an email is not found so login response
     * timing stays constant and prevents account-enumeration side channels.
     */
    private const DUMMY_BCRYPT_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        $user = User::query()
            ->where('email', $credentials['email'])
            ->first();

        $passwordMatches = $user !== null
            ? Hash::check($credentials['password'], $user->password)
            : Hash::check($credentials['password'], self::DUMMY_BCRYPT_HASH) && false;

        if (! $user || ! $passwordMatches) {
            SecurityLogger::record('auth.login.failed', $request, [
                'email' => $credentials['email'],
                'reason' => 'invalid_credentials',
            ], 'warning');

            return response()->json([
                'message' => 'Invalid email or password.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $user->is_active) {
            SecurityLogger::record('auth.login.failed', $request, [
                'user_id' => $user->id,
                'email' => $user->email,
                'role' => $user->role,
                'reason' => 'inactive_account',
            ], 'warning');

            return response()->json([
                'message' => 'This staff account is inactive. Please ask the System Admin.',
            ], Response::HTTP_FORBIDDEN);
        }

        // Prune expired tokens for this user to keep personal_access_tokens tidy.
        $ttlMinutes = max(1, (int) config('sanctum.expiration', 720));
        $user->tokens()
            ->where(function ($query) use ($ttlMinutes): void {
                $query->where('expires_at', '<', now())
                    ->orWhere('created_at', '<', now()->subMinutes($ttlMinutes));
            })
            ->delete();

        $abilities = ['role:'.$user->role];
        if ($user->isOwner()) {
            $abilities[] = 'owner';
        }

        $expiresAt = now()->addMinutes($ttlMinutes);
        $token = $user->createToken('servio-api-token', $abilities, $expiresAt)->plainTextToken;

        SecurityLogger::record('auth.login.succeeded', $request, [
            'user_id' => $user->id,
            'email' => $user->email,
            'role' => $user->role,
            'is_owner' => $user->isOwner(),
        ]);

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => $user,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user?->currentAccessToken()?->delete();

        SecurityLogger::record('auth.logout', $request, [
            'user_id' => $user?->id,
            'role' => $user?->role,
        ]);

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        $revokedCount = $user ? $user->tokens()->delete() : 0;

        SecurityLogger::record('auth.logout_all', $request, [
            'user_id' => $user?->id,
            'role' => $user?->role,
            'revoked_sessions' => $revokedCount,
        ]);

        return response()->json([
            'message' => 'All active sessions have been signed out.',
            'revoked_sessions' => $revokedCount,
        ]);
    }

    public function sessions(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $currentToken = $user->currentAccessToken();
        $currentId = $currentToken instanceof PersonalAccessToken ? $currentToken->id : null;

        $sessions = $user->tokens()
            ->orderByDesc('last_used_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (PersonalAccessToken $token): array => [
                'id' => $token->id,
                'name' => $token->name,
                'abilities' => $token->abilities,
                'is_current' => $currentId !== null && $token->id === $currentId,
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'expires_at' => $token->expires_at?->toIso8601String(),
                'created_at' => $token->created_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'sessions' => $sessions,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user(),
        ]);
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $wasForced = (bool) $user->must_change_password;

        $user->update([
            'password' => $request->validated('password'),
            'must_change_password' => false,
        ]);

        // Revoke all other active sessions while keeping the current session alive.
        $currentToken = $user->currentAccessToken();
        if ($currentToken instanceof PersonalAccessToken) {
            $user->tokens()->whereKeyNot($currentToken->id)->delete();
        }

        SecurityLogger::record('auth.password.changed', $request, [
            'user_id' => $user->id,
            'role' => $user->role,
            'forced' => $wasForced,
        ]);

        return response()->json([
            'message' => 'Password updated successfully.',
            'user' => $user->fresh(),
        ]);
    }
}
