<?php

namespace App\Http\Controllers;

use App\Http\Requests\Table\OccupyTableRequest;
use App\Http\Requests\Table\ReleaseTableRequest;
use App\Http\Requests\Table\StoreTableRequest;
use App\Http\Requests\Table\UpdateTableRequest;
use App\Models\Order;
use App\Models\Table;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class TableController extends Controller
{
    public function index(): JsonResponse
    {
        $tables = Table::query()
            ->with(['activeOrder' => function ($query): void {
                $query->select(
                    'orders.id',
                    'orders.order_ref',
                    'orders.table_id',
                    'orders.user_id',
                    'orders.status',
                    'orders.payment_status',
                    'orders.total',
                    'orders.created_at'
                )->with([
                    'table:id,table_number',
                    'user:id,name',
                ]);
            }])
            ->orderBy('id')
            ->get();

        return response()->json($tables);
    }

    public function store(StoreTableRequest $request): JsonResponse
    {
        $data = $request->validated();

        $table = Table::query()->create([
            'table_number' => $data['table_number'],
            'capacity' => (int) $data['capacity'],
            'status' => Table::STATUS_AVAILABLE,
            'active_order_id' => null,
            'active_order_ref' => null,
        ]);

        return response()->json($table->fresh(), Response::HTTP_CREATED);
    }

    public function update(UpdateTableRequest $request, Table $table): JsonResponse
    {
        $table->update($request->validated());

        return response()->json($table->fresh([
            'activeOrder' => function ($query): void {
                $query->select(
                    'orders.id',
                    'orders.order_ref',
                    'orders.table_id',
                    'orders.user_id',
                    'orders.status',
                    'orders.payment_status',
                    'orders.total',
                    'orders.created_at'
                )->with([
                    'table:id,table_number',
                    'user:id,name',
                ]);
            },
        ]));
    }

    public function destroy(Table $table): JsonResponse
    {
        try {
            $conflictMessage = DB::transaction(function () use ($table): ?string {
                /** @var Table $lockedTable */
                $lockedTable = Table::query()->lockForUpdate()->findOrFail($table->id);

                if ($lockedTable->status === Table::STATUS_OCCUPIED || $lockedTable->activeOrder()->exists()) {
                    return 'Cannot remove an occupied table. Clear active guests first.';
                }

                if ($lockedTable->orders()->exists()) {
                    return 'Cannot delete this table because it has past order records.';
                }

                $lockedTable->delete();

                return null;
            });
        } catch (QueryException) {
            return response()->json([
                'message' => 'Cannot delete this table because it is referenced by existing orders.',
            ], Response::HTTP_CONFLICT);
        }

        if ($conflictMessage !== null) {
            return response()->json([
                'message' => $conflictMessage,
            ], Response::HTTP_CONFLICT);
        }

        return response()->json([
            'message' => 'Table deleted successfully.',
        ]);
    }

    public function occupy(OccupyTableRequest $request, Table $table): JsonResponse
    {
        $validated = $request->validated();

        $updated = DB::transaction(function () use ($table, $validated): Table {
            /** @var Table $lockedTable */
            $lockedTable = Table::query()->lockForUpdate()->findOrFail($table->id);
            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->findOrFail($validated['order_id']);

            if ((int) $order->table_id !== (int) $lockedTable->id) {
                throw ValidationException::withMessages([
                    'order_id' => ["Order {$order->order_ref} does not belong to table {$lockedTable->table_number}."],
                ]);
            }

            if (! in_array($order->status, Order::ACTIVE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'order_id' => ["Only active orders can occupy table {$lockedTable->table_number}."],
                ]);
            }

            $lockedTable->update([
                'status' => Table::STATUS_OCCUPIED,
                'active_order_id' => $order->id,
                'active_order_ref' => $order->order_ref,
            ]);

            return $lockedTable->fresh([
                'activeOrder.table:id,table_number',
                'activeOrder.user:id,name',
            ]);
        });

        return response()->json($updated);
    }

    public function release(ReleaseTableRequest $request, Table $table): JsonResponse
    {
        $force = $request->boolean('force', false);
        $actor = $request->user();

        if ($force && $actor?->role !== User::ROLE_ADMIN) {
            return response()->json([
                'message' => 'Forbidden. Only administrators can force-clear tables.',
            ], Response::HTTP_FORBIDDEN);
        }

        $actorId = $actor?->id;

        $result = DB::transaction(function () use ($table, $force, $actorId): array {
            /** @var Table $lockedTable */
            $lockedTable = Table::query()->lockForUpdate()->findOrFail($table->id);

            $activeOrders = Order::query()
                ->where('table_id', $lockedTable->id)
                ->whereIn('status', Order::ACTIVE_STATUSES)
                ->lockForUpdate()
                ->get();

            $unpaidOrders = $activeOrders->where('payment_status', Order::PAYMENT_UNPAID);
            if (! $force && $unpaidOrders->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'table' => ['This table has an unpaid order. Collect payment or cancel it before clearing the table.'],
                ]);
            }

            $unservedPaidOrders = $activeOrders->filter(
                fn (Order $order): bool => $order->payment_status === Order::PAYMENT_PAID
                    && in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_PREPARING, Order::STATUS_READY], true)
            );

            if (! $force && $unservedPaidOrders->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'table' => ['This table still has paid orders in the kitchen that have not been served yet.'],
                ]);
            }

            $archivedOrders = [];

            foreach ($activeOrders as $order) {
                $previousStatus = $order->status;
                $now = now();

                if ($order->payment_status === Order::PAYMENT_PAID) {
                    $order->update(['status' => Order::STATUS_PAID]);
                    $order->recordStatusLog(
                        $previousStatus,
                        Order::STATUS_PAID,
                        $actorId,
                        $force ? 'Table force-cleared' : 'Table cleared after dining',
                        $now
                    );
                } else {
                    $order->update([
                        'status' => Order::STATUS_CANCELLED,
                        'cancellation_reason' => 'Table force-cleared',
                        'cancelled_by' => $actorId,
                        'cancelled_at' => $now,
                    ]);
                    $order->recordStatusLog(
                        $previousStatus,
                        Order::STATUS_CANCELLED,
                        $actorId,
                        'Table force-cleared',
                        $now
                    );
                }

                $archivedOrders[] = $order->fresh([
                    'table',
                    'user:id,name,email,role',
                    'items.menuItem.category',
                    'payments',
                ]);
            }

            $lockedTable->update([
                'status' => Table::STATUS_AVAILABLE,
                'active_order_id' => null,
                'active_order_ref' => null,
            ]);

            return [
                'table' => $lockedTable->fresh(),
                'orders' => $archivedOrders,
            ];
        });

        return response()->json($result);
    }
}
