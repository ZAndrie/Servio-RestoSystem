<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

final class BranchContext
{
    public static function canSwitchAll(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->isOwner() || ($user->role === User::ROLE_ADMIN && $user->branch_id === null);
    }

    /**
     * Resolve an explicit branch_id filter from query/body/header, validating numeric/all format.
     */
    private static function extractRawBranchParam(Request $request, bool $includeBody = false): ?string
    {
        $raw = $includeBody
            ? ($request->input('branch_id') ?? $request->query('branch_id') ?? $request->header('X-Branch-Id'))
            : ($request->query('branch_id') ?? $request->header('X-Branch-Id') ?? $request->input('branch_id'));

        if ($raw === null) {
            return null;
        }

        $trimmed = trim((string) $raw);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * Resolve branch ID for read endpoints.
     * Returns null only when an unpinned Owner/Admin chooses "all" (and $allowAll is true).
     */
    public static function resolveReadBranchId(Request $request, ?User $user, bool $allowAll = true): ?int
    {
        $raw = self::extractRawBranchParam($request);

        if ($user && $user->branch_id !== null) {
            $assignedBranchId = (int) $user->branch_id;
            if ($raw !== null && strtolower($raw) !== 'all' && (int) $raw !== $assignedBranchId) {
                self::abortCrossBranch();
            }

            return $assignedBranchId;
        }

        if ($user && ! self::canSwitchAll($user)) {
            $defaultBranchId = Branch::defaultBranch()->id;
            if ($raw !== null && strtolower($raw) !== 'all' && (int) $raw !== $defaultBranchId) {
                self::abortCrossBranch();
            }

            return $defaultBranchId;
        }

        // Unpinned Owner/Admin (or public settings endpoint when $user is null)
        if ($raw === null) {
            return $allowAll ? null : Branch::defaultBranch()->id;
        }

        if (strtolower($raw) === 'all') {
            return $allowAll ? null : Branch::defaultBranch()->id;
        }

        if (! ctype_digit($raw) || (int) $raw <= 0) {
            throw ValidationException::withMessages([
                'branch_id' => ['The branch_id filter must be a valid branch ID or "all".'],
            ]);
        }

        $branchId = (int) $raw;
        if (! Branch::query()->whereKey($branchId)->exists()) {
            throw ValidationException::withMessages([
                'branch_id' => ['Selected branch does not exist.'],
            ]);
        }

        return $branchId;
    }

    /**
     * Resolve a concrete Branch model for operational writes or branch-specific UI settings.
     */
    public static function resolveWriteBranch(Request $request, ?User $user, bool $requireActive = true): Branch
    {
        $raw = self::extractRawBranchParam($request, includeBody: true);

        if ($user && $user->branch_id !== null) {
            $assignedBranchId = (int) $user->branch_id;
            if ($raw !== null && strtolower($raw) !== 'all' && (int) $raw !== $assignedBranchId) {
                self::abortCrossBranch();
            }

            /** @var Branch $branch */
            $branch = Branch::query()->find($assignedBranchId) ?? Branch::defaultBranch();
        } elseif ($user && ! self::canSwitchAll($user)) {
            $branch = Branch::defaultBranch();
            if ($raw !== null && strtolower($raw) !== 'all' && (int) $raw !== (int) $branch->id) {
                self::abortCrossBranch();
            }
        } elseif ($raw !== null && strtolower($raw) !== 'all') {
            if (! ctype_digit($raw) || (int) $raw <= 0) {
                throw ValidationException::withMessages([
                    'branch_id' => ['The branch_id must be a valid branch ID.'],
                ]);
            }

            $branch = Branch::query()->find((int) $raw);
            if (! $branch) {
                throw ValidationException::withMessages([
                    'branch_id' => ['Selected branch does not exist.'],
                ]);
            }
        } else {
            $branch = Branch::defaultBranch();
        }

        if ($requireActive && ! $branch->is_active) {
            throw ValidationException::withMessages([
                'branch_id' => ["Branch '{$branch->name}' is currently inactive."],
            ]);
        }

        return $branch;
    }

    public static function assertCanAccessBranch(?User $user, ?int $resourceBranchId): void
    {
        if (! $user || self::canSwitchAll($user)) {
            return;
        }

        $allowedBranchId = $user->branch_id !== null
            ? (int) $user->branch_id
            : Branch::defaultBranch()->id;

        if ($resourceBranchId !== null && (int) $resourceBranchId !== $allowedBranchId) {
            self::abortCrossBranch();
        }
    }

    private static function abortCrossBranch(): never
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Forbidden. Your account is restricted to its assigned branch.',
        ], Response::HTTP_FORBIDDEN));
    }
}
