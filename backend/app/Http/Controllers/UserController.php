<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\ResetPasswordRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\Branch;
use App\Models\User;
use App\Support\BranchContext;
use App\Support\SecurityLogger;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $branchId = BranchContext::resolveReadBranchId($request, $request->user(), allowAll: true);

        $users = User::query()
            ->with('branch:id,name,code,is_default,is_active')
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->orderByRaw("CASE
                WHEN role = 'admin' AND is_owner = true THEN 1
                WHEN role = 'admin' THEN 2
                WHEN role = 'cashier' THEN 3
                WHEN role = 'hostess' THEN 4
                WHEN role = 'kitchen' THEN 5
                ELSE 6
            END ASC")
            ->orderBy('id')
            ->get();

        return response()->json($users);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();
        $data = $request->validated();

        if (! $actor || ($data['role'] === User::ROLE_ADMIN && ! $actor->isOwner())) {
            SecurityLogger::record('rbac.forbidden', $request, [
                'user_id' => $actor?->id,
                'role' => $actor?->role,
                'action' => 'create_admin_account',
            ], 'warning');

            return response()->json([
                'message' => 'Forbidden. Only the Owner (System Admin) can create Admin accounts.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($actor->branch_id !== null) {
            if (array_key_exists('branch_id', $data) && $data['branch_id'] !== null && (int) $data['branch_id'] !== (int) $actor->branch_id) {
                return response()->json([
                    'message' => 'Forbidden. You can only assign staff to your own branch.',
                ], Response::HTTP_FORBIDDEN);
            }
            $data['branch_id'] = (int) $actor->branch_id;
        } elseif (! array_key_exists('branch_id', $data)) {
            $data['branch_id'] = $data['role'] === User::ROLE_ADMIN
                ? null
                : BranchContext::resolveWriteBranch($request, $actor, requireActive: false)->id;
        }

        $data['is_owner'] = false;
        $data['is_active'] = true;
        $data['must_change_password'] = true;
        $data['created_by'] = $actor->id;

        $user = User::query()->create($data);

        SecurityLogger::record('admin.user.created', $request, [
            'actor_id' => $actor->id,
            'target_user_id' => $user->id,
            'target_role' => $user->role,
            'branch_id' => $user->branch_id,
        ]);

        return response()->json($user->fresh('branch:id,name,code,is_default,is_active'), Response::HTTP_CREATED);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        BranchContext::assertCanAccessBranch($request->user(), $user->branch_id);

        return response()->json($user->load('branch:id,name,code,is_default,is_active'));
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();
        BranchContext::assertCanAccessBranch($actor, $user->branch_id);
        $data = $request->validated();

        if (array_key_exists('password', $data) && ($data['password'] === null || $data['password'] === '')) {
            unset($data['password']);
        }

        $isSelf = $actor?->id === $user->id;
        $roleChanged = array_key_exists('role', $data) && $data['role'] !== $user->role;

        if ($isSelf && $roleChanged) {
            return response()->json([
                'message' => 'You cannot change your own account role.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (! $isSelf && $user->isOwner()) {
            return response()->json([
                'message' => 'Forbidden. The Owner (System Admin) account cannot be modified by another user.',
            ], Response::HTTP_FORBIDDEN);
        }

        $targetsAdmin = $user->role === User::ROLE_ADMIN
            || (array_key_exists('role', $data) && $data['role'] === User::ROLE_ADMIN);

        if (! $isSelf && $targetsAdmin && ! $actor?->isOwner()) {
            return response()->json([
                'message' => 'Forbidden. Only the Owner (System Admin) can manage admin accounts.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($actor?->branch_id !== null && array_key_exists('branch_id', $data) && (int) $data['branch_id'] !== (int) $actor->branch_id) {
            return response()->json([
                'message' => 'Forbidden. You cannot reassign staff to another branch.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($user->isOwner()) {
            $data['branch_id'] = null;
        } else {
            $effectiveRole = (string) ($data['role'] ?? $user->role);
            if ($effectiveRole !== User::ROLE_ADMIN && array_key_exists('branch_id', $data) && $data['branch_id'] === null) {
                $data['branch_id'] = Branch::defaultBranch()->id;
            }
        }

        $passwordChanged = array_key_exists('password', $data);
        if ($passwordChanged && ! $isSelf) {
            $data['must_change_password'] = true;
        }

        $user->update($data);

        if ($roleChanged || ($passwordChanged && ! $isSelf)) {
            $user->tokens()->delete();
        }

        return response()->json($user->fresh('branch:id,name,code,is_default,is_active'));
    }

    public function toggleActive(Request $request, User $user): JsonResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();
        BranchContext::assertCanAccessBranch($actor, $user->branch_id);

        if ($actor?->id === $user->id && $user->is_active) {
            return response()->json([
                'message' => 'You cannot deactivate your own account.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($user->isOwner()) {
            return response()->json([
                'message' => 'Forbidden. The Owner (System Admin) account cannot be deactivated.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($user->role === User::ROLE_ADMIN && ! $actor?->isOwner()) {
            return response()->json([
                'message' => 'Forbidden. Only the Owner (System Admin) can deactivate admin accounts.',
            ], Response::HTTP_FORBIDDEN);
        }

        $nextActive = ! $user->is_active;
        $user->update(['is_active' => $nextActive]);

        if (! $nextActive) {
            $user->tokens()->delete();
        }

        SecurityLogger::record('admin.user.status_changed', $request, [
            'actor_id' => $actor?->id,
            'target_user_id' => $user->id,
            'is_active' => $nextActive,
        ]);

        return response()->json($user->fresh('branch:id,name,code,is_default,is_active'));
    }

    public function resetPassword(ResetPasswordRequest $request, User $user): JsonResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();
        BranchContext::assertCanAccessBranch($actor, $user->branch_id);

        if ($actor?->id !== $user->id && $user->isOwner()) {
            return response()->json([
                'message' => 'Forbidden. The Owner (System Admin) password cannot be reset by another user.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($actor?->id !== $user->id && $user->role === User::ROLE_ADMIN && ! $actor?->isOwner()) {
            return response()->json([
                'message' => 'Forbidden. Only the Owner (System Admin) can reset admin passwords.',
            ], Response::HTTP_FORBIDDEN);
        }

        $user->update([
            'password' => $request->validated('password'),
            'must_change_password' => true,
        ]);

        // Revoke active sessions so the user must sign in with the temporary password.
        $user->tokens()->delete();

        SecurityLogger::record('admin.user.password_reset', $request, [
            'actor_id' => $actor?->id,
            'target_user_id' => $user->id,
        ]);

        return response()->json([
            'message' => 'Temporary password set. The staff member must change it on next sign-in.',
            'user' => $user->fresh('branch:id,name,code,is_default,is_active'),
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();
        BranchContext::assertCanAccessBranch($actor, $user->branch_id);

        if ($actor?->id === $user->id) {
            return response()->json([
                'message' => 'You cannot delete your own account.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($user->isOwner()) {
            return response()->json([
                'message' => 'Forbidden. The Owner (System Admin) account cannot be deleted.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($user->role === User::ROLE_ADMIN && ! $actor?->isOwner()) {
            return response()->json([
                'message' => 'Forbidden. Only the Owner (System Admin) can delete admin accounts.',
            ], Response::HTTP_FORBIDDEN);
        }

        try {
            $user->tokens()->delete();
            $user->delete();
        } catch (QueryException) {
            return response()->json([
                'message' => 'Cannot delete user because they are associated with existing orders.',
            ], Response::HTTP_CONFLICT);
        }

        SecurityLogger::record('admin.user.deleted', $request, [
            'actor_id' => $actor?->id,
            'target_user_id' => $user->id,
            'target_role' => $user->role,
        ]);

        return response()->json([
            'message' => 'User deleted successfully.',
        ]);
    }
}
