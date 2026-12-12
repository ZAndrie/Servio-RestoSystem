<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        $user = User::query()
            ->where('email', $credentials['email'])
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid email or password.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'This account is waiting for manager approval or has been turned off.',
            ], Response::HTTP_FORBIDDEN);
        }

        $token = $user->createToken('servio-api-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
        ]);
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $role = $data['role'] ?? User::ROLE_HOSTESS;

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            // Self-registration only accepts hostess, cashier, or kitchen roles and stays inactive until Admin approval.
            'role' => $role,
            'is_active' => false,
            'must_change_password' => false,
        ]);

        $roleLabel = match ($role) {
            User::ROLE_KITCHEN => 'Kitchen',
            User::ROLE_CASHIER => 'Cashier',
            default => 'Hostess',
        };

        return response()->json([
            'status' => 'pending_approval',
            'message' => "{$roleLabel} account created! Please ask your store manager to approve your email before signing in.",
            'user' => $user->fresh(),
        ], Response::HTTP_CREATED);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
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

        $user->update([
            'password' => $request->validated('password'),
            'must_change_password' => false,
        ]);

        // Revoke all other active sessions while keeping the current session alive.
        $currentToken = $user->currentAccessToken();
        if ($currentToken instanceof PersonalAccessToken) {
            $user->tokens()->whereKeyNot($currentToken->id)->delete();
        }

        return response()->json([
            'message' => 'Password updated successfully.',
            'user' => $user->fresh(),
        ]);
    }
}
