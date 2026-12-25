<?php

namespace App\Http\Controllers;

use App\Http\Requests\Branch\StoreBranchRequest;
use App\Http\Requests\Branch\UpdateBranchRequest;
use App\Models\Branch;
use App\Models\StoreSetting;
use App\Models\Table;
use App\Support\BranchContext;
use App\Support\SecurityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class BranchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (BranchContext::canSwitchAll($user)) {
            $branches = Branch::query()
                ->withCount(['tables', 'users', 'orders'])
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->get();

            return response()->json($branches);
        }

        $branchId = $user?->branch_id !== null
            ? (int) $user->branch_id
            : Branch::defaultBranch()->id;

        $branch = Branch::query()
            ->withCount(['tables', 'users', 'orders'])
            ->find($branchId);

        return response()->json($branch ? [$branch] : []);
    }

    public function store(StoreBranchRequest $request): JsonResponse
    {
        $actor = $request->user();
        if (! $actor?->isOwner()) {
            return response()->json([
                'message' => 'Forbidden. Only the Store Owner can create new branches.',
            ], Response::HTTP_FORBIDDEN);
        }

        $data = $request->validated();
        $defaults = StoreSetting::current();
        $seedTables = (bool) ($data['seed_default_tables'] ?? true);

        $branch = DB::transaction(function () use ($data, $defaults, $seedTables): Branch {
            /** @var Branch $created */
            $created = Branch::query()->create([
                'name' => $data['name'],
                'code' => $data['code'],
                'address' => isset($data['address']) && trim((string) $data['address']) !== ''
                    ? trim((string) $data['address'])
                    : null,
                'contact_phone' => isset($data['contact_phone']) && trim((string) $data['contact_phone']) !== ''
                    ? trim((string) $data['contact_phone'])
                    : null,
                'tin' => isset($data['tin']) && trim((string) $data['tin']) !== ''
                    ? trim((string) $data['tin'])
                    : null,
                'vat_enabled' => array_key_exists('vat_enabled', $data)
                    ? (bool) $data['vat_enabled']
                    : (bool) $defaults->vat_enabled,
                'service_charge_rate' => array_key_exists('service_charge_rate', $data)
                    ? round((float) $data['service_charge_rate'], 2)
                    : round((float) $defaults->service_charge_rate, 2),
                'receipt_footer' => isset($data['receipt_footer']) && trim((string) $data['receipt_footer']) !== ''
                    ? trim((string) $data['receipt_footer'])
                    : $defaults->receipt_footer,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
                'is_default' => false,
            ]);

            if ($seedTables) {
                $capacities = [2, 2, 4, 4, 6, 4, 4, 2];
                foreach ($capacities as $index => $capacity) {
                    $num = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
                    Table::query()->create([
                        'branch_id' => $created->id,
                        'table_number' => "T-{$num}",
                        'capacity' => $capacity,
                        'status' => Table::STATUS_AVAILABLE,
                    ]);
                }
            }

            return $created->loadCount(['tables', 'users', 'orders']);
        });

        SecurityLogger::record('admin.branch.created', $request, [
            'actor_id' => $actor->id,
            'branch_id' => $branch->id,
            'branch_code' => $branch->code,
        ]);

        return response()->json($branch, Response::HTTP_CREATED);
    }

    public function update(UpdateBranchRequest $request, Branch $branch): JsonResponse
    {
        $actor = $request->user();
        if (! $actor?->isOwner()) {
            return response()->json([
                'message' => 'Forbidden. Only the Store Owner can update branch settings.',
            ], Response::HTTP_FORBIDDEN);
        }

        $data = $request->validated();

        if ($branch->is_default && array_key_exists('is_active', $data) && ! (bool) $data['is_active']) {
            return response()->json([
                'message' => 'The primary default branch cannot be deactivated.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $updates = [];
        foreach (['name', 'code', 'address', 'contact_phone', 'tin', 'receipt_footer'] as $textCol) {
            if (array_key_exists($textCol, $data)) {
                $val = $data[$textCol] !== null ? trim((string) $data[$textCol]) : '';
                $updates[$textCol] = $val !== '' ? $val : null;
            }
        }
        if (array_key_exists('vat_enabled', $data)) {
            $updates['vat_enabled'] = (bool) $data['vat_enabled'];
        }
        if (array_key_exists('service_charge_rate', $data)) {
            $updates['service_charge_rate'] = round((float) $data['service_charge_rate'], 2);
        }
        if (array_key_exists('is_active', $data)) {
            $updates['is_active'] = (bool) $data['is_active'];
        }

        $branch->update($updates);

        if ($branch->is_default) {
            $settings = StoreSetting::current();
            $settings->update([
                'branch_address' => $branch->address,
                'contact_phone' => $branch->contact_phone,
                'tin' => $branch->tin,
                'vat_enabled' => (bool) $branch->vat_enabled,
                'service_charge_rate' => round((float) $branch->service_charge_rate, 2),
                'receipt_footer' => $branch->receipt_footer ?? $settings->receipt_footer,
            ]);
        }

        return response()->json($branch->fresh()->loadCount(['tables', 'users', 'orders']));
    }

    public function destroy(Request $request, Branch $branch): JsonResponse
    {
        $actor = $request->user();
        if (! $actor?->isOwner()) {
            return response()->json([
                'message' => 'Forbidden. Only the Store Owner can delete branches.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($branch->is_default) {
            return response()->json([
                'message' => 'The primary default branch cannot be deleted.',
            ], Response::HTTP_CONFLICT);
        }

        if ($branch->users()->exists() || $branch->orders()->exists() || $branch->shiftCloseouts()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a branch with assigned staff, orders, or cash records. Deactivate it instead.',
            ], Response::HTTP_CONFLICT);
        }

        DB::transaction(function () use ($branch): void {
            $branch->tables()->delete();
            $branch->menuOverrides()->delete();
            $branch->delete();
        });

        SecurityLogger::record('admin.branch.deleted', $request, [
            'actor_id' => $actor->id,
            'branch_id' => $branch->id,
            'branch_code' => $branch->code,
        ]);

        return response()->json([
            'message' => 'Branch deleted successfully.',
        ]);
    }
}
