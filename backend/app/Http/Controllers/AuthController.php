<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use App\Support\SecurityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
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
            'user' => $user->load('branch:id,name,code,is_default,is_active'),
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
            'user' => $request->user()?->load('branch:id,name,code,is_default,is_active'),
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

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        if (
            ! app()->environment(['testing', 'local'])
            && in_array(config('mail.default'), ['log', 'array', null, ''], true)
        ) {
            return response()->json([
                'message' => 'Password recovery email is not set up on this server yet. Please ask another Manager or the Store Owner to reset your password inside Staff & Access.',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $email = $request->validated('email');
        $user = User::query()->where('email', $email)->first();

        if ($user !== null && $user->is_active) {
            try {
                Password::broker()->sendResetLink(['email' => $email]);
                SecurityLogger::record('auth.password.reset_requested', $request, [
                    'user_id' => $user->id,
                    'role' => $user->role,
                ]);
            } catch (\Throwable $exception) {
                report($exception);

                return response()->json([
                    'message' => 'Unable to send the recovery email right now. Please try again shortly or ask your Manager for a temporary password.',
                ], Response::HTTP_SERVICE_UNAVAILABLE);
            }
        } else {
            SecurityLogger::record('auth.password.reset_ignored', $request, [
                'email' => $email,
                'reason' => $user === null ? 'unknown_email' : 'inactive_account',
            ]);
        }

        return response()->json([
            'message' => 'If an active account exists for that email, a password reset link has been sent.',
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user !== null && ! $user->is_active) {
            return response()->json([
                'message' => 'This reset link is invalid or has expired.',
                'errors' => [
                    'email' => ['This reset link is invalid or has expired.'],
                ],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $status = Password::broker()->reset(
            [
                'email' => $credentials['email'],
                'token' => $credentials['token'],
                'password' => $credentials['password'],
                'password_confirmation' => $credentials['password'],
            ],
            function (User $resetUser, string $password) use ($request): void {
                $resetUser->forceFill([
                    'password' => $password,
                    'must_change_password' => false,
                ])->save();

                $revoked = $resetUser->tokens()->delete();

                SecurityLogger::record('auth.password.reset_self_service', $request, [
                    'user_id' => $resetUser->id,
                    'role' => $resetUser->role,
                    'revoked_sessions' => $revoked,
                ]);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => 'This reset link is invalid or has expired.',
                'errors' => [
                    'token' => ['This reset link is invalid or has expired.'],
                ],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'message' => 'Your password has been updated. You can now sign in.',
        ]);
    }
}
