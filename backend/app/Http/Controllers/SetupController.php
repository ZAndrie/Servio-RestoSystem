<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\SetupAdminRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class SetupController extends Controller
{
    private function hasAdminAccount(): bool
    {
        return User::query()->where('role', User::ROLE_ADMIN)->exists();
    }

    public function status(): JsonResponse
    {
        return response()->json([
            'needs_setup' => ! $this->hasAdminAccount(),
        ]);
    }

    public function createAdmin(SetupAdminRequest $request): JsonResponse
    {
        $data = $request->validated();

        return Cache::lock('servio_initial_admin_setup', 10)->block(5, function () use ($data): JsonResponse {
            return DB::transaction(function () use ($data): JsonResponse {
                // Re-verify inside the lock + transaction so concurrent requests cannot race a second initial admin.
                if ($this->hasAdminAccount()) {
                    return response()->json([
                        'message' => SetupAdminRequest::LOCKED_MESSAGE,
                    ], Response::HTTP_FORBIDDEN);
                }

                $user = User::query()->create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'role' => User::ROLE_ADMIN,
                    'is_owner' => true,
                    'is_active' => true,
                    'must_change_password' => false,
                    'created_by' => null,
                ]);

                $token = $user->createToken('servio-api-token')->plainTextToken;

                return response()->json([
                    'token' => $token,
                    'token_type' => 'Bearer',
                    'user' => $user->fresh(),
                ], Response::HTTP_CREATED);
            });
        });
    }
}
