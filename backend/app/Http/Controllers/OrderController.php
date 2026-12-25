<?php

namespace App\Http\Controllers;

use App\Http\Requests\Order\CancelOrderRequest;
use App\Http\Requests\Order\PayOrderRequest;
use App\Http\Requests\Order\RefundOrderRequest;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderItemsRequest;
use App\Http\Requests\Order\UpdateOrderStatusRequest;
use App\Http\Resources\KitchenOrderResource;
use App\Models\Branch;
use App\Models\MenuItem;
use App\Models\StoreSetting;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Table;
use App\Models\User;
use App\Services\BranchCatalogService;
use App\Services\DailyStockResetService;
use App\Support\BranchContext;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class OrderController extends Controller
{
    private const KITCHEN_VISIBLE_STATUSES = [
        Order::STATUS_PENDING,
        Order::STATUS_PREPARING,
        Order::STATUS_READY,
    ];

    public function index(Request $request): JsonResponse
    {
        $isKitchen = $request->user()?->role === User::ROLE_KITCHEN;
        $branchId = BranchContext::resolveReadBranchId($request, $request->user(), allowAll: ! $isKitchen);
        $query = Order::query()
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->with($isKitchen ? $this->kitchenRelations() : $this->orderRelations());

        $statuses = [];
        if ($request->filled('status')) {
            $statuses = array_values(array_filter(array_map(
                'trim',
                explode(',', (string) $request->query('status'))
            )));

            $invalid = array_diff($statuses, Order::STATUSES);
            if ($invalid !== []) {
                throw ValidationException::withMessages([
                    'status' => ['Invalid status filter: '.implode(', ', $invalid)],
                ]);
            }

            if ($isKitchen) {
                $statuses = array_values(array_intersect($statuses, self::KITCHEN_VISIBLE_STATUSES));
                if ($statuses === []) {
                    return response()->json([]);
                }
            }

            $query->whereIn('status', $statuses);
        } elseif ($isKitchen) {
            $statuses = self::KITCHEN_VISIBLE_STATUSES;
            $query->whereIn('status', $statuses);
        }

        if ($isKitchen) {
            // Pay-First invariant: Kitchen clients strictly see paid tickets only.
            $query->where('payment_status', Order::PAYMENT_PAID);
        } elseif ($request->filled('payment_status')) {
            $paymentStatus = trim((string) $request->query('payment_status'));
            if (! in_array($paymentStatus, Order::PAYMENT_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'payment_status' => ["Invalid payment_status filter: {$paymentStatus}"],
                ]);
            }

            $query->where('payment_status', $paymentStatus);
        }

        if ($request->filled('order_type')) {
            $orderType = trim((string) $request->query('order_type'));
            if (! in_array($orderType, Order::ORDER_TYPES, true)) {
                throw ValidationException::withMessages([
                    'order_type' => ["Invalid order_type filter: {$orderType}"],
                ]);
            }

            $query->where('order_type', $orderType);
        }

        $activeOnly = false;
        if ($request->has('active_only') && $request->query('active_only') !== '') {
            $parsedActive = filter_var(
                $request->query('active_only'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );

            if ($parsedActive === null) {
                throw ValidationException::withMessages([
                    'active_only' => ['The active_only filter must be true or false.'],
                ]);
            }

            $activeOnly = $parsedActive;
            if ($activeOnly) {
                $query->whereIn('status', Order::ACTIVE_STATUSES);
            }
        }

        if ($request->filled('date')) {
            $timezone = (string) config('app.timezone', 'Asia/Manila');
            $parsedDate = $this->parseStrictDateFilter(trim((string) $request->query('date')), 'date', $timezone);

            $start = $parsedDate->copy()->startOfDay();
            $end = $parsedDate->copy()->endOfDay();

            $query->where(function ($subQuery) use ($start, $end): void {
                $subQuery->whereBetween('paid_at', [$start, $end])
                    ->orWhereBetween('created_at', [$start, $end]);
            });
        }

        if ($request->filled('since')) {
            try {
                $since = Carbon::parse((string) $request->query('since'));
            } catch (Throwable) {
                throw ValidationException::withMessages([
                    'since' => ['The since filter must be a valid ISO-8601 timestamp.'],
                ]);
            }

            $query->where('updated_at', '>=', $since);
        }

        // Kitchen queue filters are FIFO (oldest paid/created first); full feed is newest first.
        $isActiveQueue = ($activeOnly && $statuses === [])
            || ($statuses !== []
                && ! in_array(Order::STATUS_PAID, $statuses, true)
                && ! in_array(Order::STATUS_CANCELLED, $statuses, true));

        if ($request->filled('start_date') || $request->filled('end_date')) {
            if (! $request->filled('start_date') || ! $request->filled('end_date')) {
                throw ValidationException::withMessages([
                    'start_date' => ['Both start_date and end_date must be provided together.'],
                ]);
            }

            $timezone = (string) config('app.timezone', 'Asia/Manila');
            $startDate = trim((string) $request->query('start_date'));
            $endDate = trim((string) $request->query('end_date'));

            $parsedStart = $this->parseStrictDateFilter($startDate, 'start_date', $timezone);
            $parsedEnd = $this->parseStrictDateFilter($endDate, 'end_date', $timezone);

            if ($parsedEnd->lt($parsedStart)) {
                throw ValidationException::withMessages([
                    'end_date' => ['The end_date must be on or after start_date.'],
                ]);
            }

            if ($parsedStart->diffInDays($parsedEnd) > 366) {
                throw ValidationException::withMessages([
                    'end_date' => ['Date range cannot exceed 366 days.'],
                ]);
            }

            $query->whereBetween('created_at', [
                $parsedStart->copy()->startOfDay(),
                $parsedEnd->copy()->endOfDay(),
            ]);
        }

        if ($request->filled('search') && ! $isKitchen) {
            $search = trim((string) $request->query('search'));
            if (mb_strlen($search) > 100) {
                throw ValidationException::withMessages([
                    'search' => ['The search query may not exceed 100 characters.'],
                ]);
            }

            if ($search !== '') {
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
                $likePattern = "%{$escaped}%";
                $likeOperator = DB::getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
                $likeSql = fn (string $column): string => "{$column} {$likeOperator} ? ESCAPE '!'";

                $query->where(function ($sub) use ($likePattern, $likeSql): void {
                    $sub->whereRaw($likeSql('order_ref'), [$likePattern])
                        ->orWhereRaw($likeSql('customer_name'), [$likePattern])
                        ->orWhereHas('table', fn ($t) => $t->whereRaw($likeSql('table_number'), [$likePattern]))
                        ->orWhereHas('payments', fn ($p) => $p->whereRaw($likeSql('reference_no'), [$likePattern]));
                });
            }
        }

        if ($isActiveQueue) {
            $query->orderByRaw('COALESCE(paid_at, created_at) ASC')
                ->orderBy('id', 'asc');
        } else {
            $query->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc');
        }

        if ($request->filled('per_page')) {
            $perPageRaw = $request->query('per_page');
            if (! is_numeric($perPageRaw) || (int) $perPageRaw < 1 || (int) $perPageRaw > 100) {
                throw ValidationException::withMessages([
                    'per_page' => ['The per_page parameter must be an integer between 1 and 100.'],
                ]);
            }

            $paginator = $query->paginate((int) $perPageRaw);
            if ($isKitchen) {
                $paginator->through(
                    fn (Order $order): array => KitchenOrderResource::make($order)->resolve($request)
                );
            }

            return response()->json($paginator);
        }

        $orders = $query->get();

        if ($isKitchen) {
            return response()->json(KitchenOrderResource::collection($orders)->resolve($request));
        }

        return response()->json($orders);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $orderType = (string) ($validated['order_type'] ?? Order::TYPE_DINE_IN);

        $branch = null;
        if ($orderType === Order::TYPE_DINE_IN) {
            /** @var Table $tableForBranch */
            $tableForBranch = Table::query()->findOrFail($validated['table_id']);
            BranchContext::assertCanAccessBranch($user, $tableForBranch->branch_id);

            $rawBranchHeader = $request->input('branch_id') ?? $request->query('branch_id') ?? $request->header('X-Branch-Id');
            if ($rawBranchHeader !== null && trim((string) $rawBranchHeader) !== '' && strtolower(trim((string) $rawBranchHeader)) !== 'all') {
                if ((int) $rawBranchHeader !== (int) $tableForBranch->branch_id) {
                    throw ValidationException::withMessages([
                        'table_id' => ["Table {$tableForBranch->table_number} belongs to a different branch."],
                    ]);
                }
            }

            $branch = Branch::query()->find($tableForBranch->branch_id) ?? Branch::defaultBranch();
            if (! $branch->is_active) {
                throw ValidationException::withMessages([
                    'branch_id' => ["Branch '{$branch->name}' is currently inactive."],
                ]);
            }
        } else {
            $branch = BranchContext::resolveWriteBranch($request, $user);
        }

        app(DailyStockResetService::class)->ensureResetForToday($branch->id);

        $rawIdempotencyKey = $request->header('Idempotency-Key');
        $idempotencyKey = is_string($rawIdempotencyKey) ? trim($rawIdempotencyKey) : '';
        if ($idempotencyKey !== '' && strlen($idempotencyKey) > 128) {
            throw ValidationException::withMessages([
                'idempotency_key' => ['The Idempotency-Key header may not exceed 128 characters.'],
            ]);
        }

        $createOrder = function () use ($validated, $user, $branch): Order {
            $orderType = (string) ($validated['order_type'] ?? Order::TYPE_DINE_IN);
            $allowOccupied = (bool) ($validated['allow_occupied'] ?? false);
            $discountType = (string) ($validated['discount_type'] ?? Order::DISCOUNT_NONE);
            $promoDiscount = array_key_exists('discount_amount', $validated) && $validated['discount_amount'] !== null
                ? (float) $validated['discount_amount']
                : null;

            return DB::transaction(function () use ($validated, $orderType, $allowOccupied, $discountType, $promoDiscount, $user, $branch): Order {
                $table = null;
                if ($orderType === Order::TYPE_DINE_IN) {
                    /** @var Table $table */
                    $table = Table::query()->lockForUpdate()->findOrFail($validated['table_id']);

                    if (! $allowOccupied && $table->status !== Table::STATUS_AVAILABLE) {
                        throw ValidationException::withMessages([
                            'table_id' => ["Table {$table->table_number} is currently occupied and cannot start a new order."],
                        ]);
                    }
                }

                [$linePayloads, $subtotalCents] = $this->prepareValidatedLines($validated['items'], [], $branch->id);
                $pricing = $this->computePricing($subtotalCents, $discountType, $promoDiscount, $orderType, $branch);

                $customerName = isset($validated['customer_name']) && trim((string) $validated['customer_name']) !== ''
                    ? trim((string) $validated['customer_name'])
                    : null;

                $order = Order::query()->create([
                    'branch_id' => $branch->id,
                    'order_type' => $orderType,
                    'table_id' => $table?->id,
                    'customer_name' => $customerName,
                    'user_id' => $user->id,
                    'status' => Order::STATUS_PENDING,
                    'payment_status' => Order::PAYMENT_UNPAID,
                    'subtotal' => $pricing['subtotal'],
                    'service_charge' => $pricing['service_charge'],
                    'discount_type' => $discountType,
                    'discount_amount' => $pricing['discount_amount'],
                    'vat_amount' => $pricing['vat_amount'],
                    'total' => $pricing['total'],
                ]);

                $orderRef = 'ORD-'.(1000 + $order->id);
                $order->update(['order_ref' => $orderRef]);

                foreach ($linePayloads as $payload) {
                    $order->items()->create($payload);
                }

                if ($table !== null) {
                    $table->update([
                        'status' => Table::STATUS_OCCUPIED,
                        'active_order_id' => $order->id,
                        'active_order_ref' => $orderRef,
                    ]);
                }

                $order->recordStatusLog(
                    null,
                    Order::STATUS_PENDING,
                    $user->id,
                    "Order created ({$orderType})"
                );

                return $order->fresh($this->orderRelations());
            });
        };

        if ($idempotencyKey !== '') {
            $cacheKey = 'servio:idempotency:order:'.$user->id.':'.hash('sha256', $idempotencyKey);
            $lock = Cache::lock($cacheKey.':lock', 10);

            try {
                return $lock->block(5, function () use ($cacheKey, $createOrder): JsonResponse {
                    $existingOrderId = Cache::get($cacheKey);
                    if (is_numeric($existingOrderId)) {
                        $existing = Order::query()->with($this->orderRelations())->find((int) $existingOrderId);
                        if ($existing !== null) {
                            return response()->json($existing, Response::HTTP_OK)
                                ->header('X-Idempotent-Replay', 'true');
                        }
                    }

                    $order = $createOrder();
                    Cache::put($cacheKey, $order->id, now()->addMinutes(10));

                    return response()->json($order, Response::HTTP_CREATED)
                        ->header('X-Idempotent-Replay', 'false');
                });
            } catch (LockTimeoutException) {
                return response()->json([
                    'message' => 'A matching order request is already being processed. Please wait a moment and retry.',
                ], Response::HTTP_CONFLICT);
            }
        }

        return response()->json($createOrder(), Response::HTTP_CREATED);
    }

    public function findByReference(Request $request, string $orderRef): JsonResponse
    {
        $normalized = $this->normalizeOrderReference($orderRef);
        if ($normalized === '') {
            throw ValidationException::withMessages([
                'order_ref' => ['Please enter a valid order reference number (e.g. ORD-1001 or 1001).'],
            ]);
        }

        $order = Order::query()
            ->whereRaw('UPPER(order_ref) = ?', [$normalized])
            ->first();

        if (! $order) {
            return response()->json([
                'message' => "No order found with reference number {$normalized}.",
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->show($request, $order);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        BranchContext::assertCanAccessBranch($request->user(), $order->branch_id);

        if ($request->user()?->role === User::ROLE_KITCHEN) {
            if ($order->payment_status !== Order::PAYMENT_PAID) {
                return response()->json([
                    'message' => 'Forbidden. Unpaid orders are not visible to kitchen staff.',
                ], Response::HTTP_FORBIDDEN);
            }

            return response()->json(
                KitchenOrderResource::make($order->load($this->kitchenRelations()))->resolve($request)
            );
        }

        return response()->json($order->load($this->orderRelations()));
    }

    public function updateItems(UpdateOrderItemsRequest $request, Order $order): JsonResponse
    {
        BranchContext::assertCanAccessBranch($request->user(), $order->branch_id);
        $validated = $request->validated();
        $actor = $request->user();

        $updated = DB::transaction(function () use ($order, $validated, $actor): Order {
            $requestedOrderType = array_key_exists('order_type', $validated)
                ? (string) $validated['order_type']
                : ($order->order_type ?? Order::TYPE_DINE_IN);
            $requestedTableId = $requestedOrderType === Order::TYPE_TAKEOUT
                ? null
                : (array_key_exists('table_id', $validated) ? $validated['table_id'] : $order->table_id);

            // Consistent lock hierarchy: lock involved tables in ascending ID order before locking the order.
            $tableIdsToLock = array_values(array_unique(array_filter(
                [$order->table_id, $requestedTableId],
                fn ($id): bool => $id !== null
            )));
            sort($tableIdsToLock);

            $lockedTables = $tableIdsToLock !== []
                ? Table::query()->whereIn('id', $tableIdsToLock)->orderBy('id')->lockForUpdate()->get()->keyBy('id')
                : collect();

            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->payment_status === Order::PAYMENT_PAID) {
                throw ValidationException::withMessages([
                    'status' => ['Paid orders cannot be edited. Cancel/refund or create a new order instead.'],
                ]);
            }

            if ($lockedOrder->status === Order::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'status' => ['Cancelled orders cannot be edited.'],
                ]);
            }

            $oldTableId = $lockedOrder->table_id;
            $nextOrderType = array_key_exists('order_type', $validated)
                ? (string) $validated['order_type']
                : ($lockedOrder->order_type ?? Order::TYPE_DINE_IN);
            $nextTableId = $nextOrderType === Order::TYPE_TAKEOUT
                ? null
                : (array_key_exists('table_id', $validated) ? $validated['table_id'] : $oldTableId);

            if ($nextOrderType === Order::TYPE_DINE_IN && $nextTableId === null) {
                throw ValidationException::withMessages([
                    'table_id' => ['A dining table is required for dine-in orders.'],
                ]);
            }

            $allowOccupied = (bool) ($validated['allow_occupied'] ?? false);
            /** @var Table|null $nextTable */
            $nextTable = $nextTableId !== null ? $lockedTables->get((int) $nextTableId) : null;
            if ($nextTableId !== null && $nextTable === null) {
                $nextTable = Table::query()->lockForUpdate()->findOrFail((int) $nextTableId);
            }

            if ($nextTable !== null && (int) $nextTable->branch_id !== (int) $lockedOrder->branch_id) {
                throw ValidationException::withMessages([
                    'table_id' => ["Table {$nextTable->table_number} belongs to a different branch."],
                ]);
            }

            if ($nextTable !== null && (int) $nextTable->id !== (int) $oldTableId && ! $allowOccupied && $nextTable->status !== Table::STATUS_AVAILABLE) {
                throw ValidationException::withMessages([
                    'table_id' => ["Table {$nextTable->table_number} is currently occupied and cannot be assigned."],
                ]);
            }

            $orderBranch = Branch::query()->find($lockedOrder->branch_id) ?? Branch::defaultBranch();
            [$linePayloads, $subtotalCents] = $this->prepareValidatedLines($validated['items'], [], $orderBranch->id);

            $discountType = (string) ($validated['discount_type'] ?? $lockedOrder->discount_type ?? Order::DISCOUNT_NONE);
            $promoDiscount = array_key_exists('discount_amount', $validated)
                ? ($validated['discount_amount'] !== null ? (float) $validated['discount_amount'] : null)
                : ($discountType === Order::DISCOUNT_PROMO ? (float) $lockedOrder->discount_amount : null);

            $pricing = $this->computePricing($subtotalCents, $discountType, $promoDiscount, $nextOrderType, $orderBranch);

            $customerName = array_key_exists('customer_name', $validated)
                ? (isset($validated['customer_name']) && trim((string) $validated['customer_name']) !== ''
                    ? trim((string) $validated['customer_name'])
                    : null)
                : $lockedOrder->customer_name;

            $lockedOrder->items()->delete();
            foreach ($linePayloads as $payload) {
                $lockedOrder->items()->create($payload);
            }

            $lockedOrder->update([
                'order_type' => $nextOrderType,
                'table_id' => $nextTable?->id,
                'customer_name' => $customerName,
                'subtotal' => $pricing['subtotal'],
                'service_charge' => $pricing['service_charge'],
                'discount_type' => $discountType,
                'discount_amount' => $pricing['discount_amount'],
                'vat_amount' => $pricing['vat_amount'],
                'total' => $pricing['total'],
            ]);

            if ($oldTableId !== null && (int) $oldTableId !== (int) ($nextTable?->id ?? 0)) {
                /** @var Table|null $oldTable */
                $oldTable = $lockedTables->get((int) $oldTableId);
                if ($oldTable !== null) {
                    $this->syncTableState($oldTable, $lockedOrder->id);
                }
            }

            if ($nextTable !== null && (int) $nextTable->id !== (int) $oldTableId) {
                $nextTable->update([
                    'status' => Table::STATUS_OCCUPIED,
                    'active_order_id' => $lockedOrder->id,
                    'active_order_ref' => $lockedOrder->order_ref,
                ]);
            }

            $overrideReason = isset($validated['override_reason']) && trim((string) $validated['override_reason']) !== ''
                ? trim((string) $validated['override_reason'])
                : null;
            $actorRole = $actor?->role ?? 'staff';
            $logNote = $overrideReason !== null
                ? "Order overridden by {$actorRole}: {$overrideReason}"
                : "Order overridden by {$actorRole}";

            $lockedOrder->recordStatusLog(
                $lockedOrder->status,
                $lockedOrder->status,
                $actor?->id,
                $logNote
            );

            return $lockedOrder->fresh($this->orderRelations());
        });

        return response()->json($updated);
    }

    public function addItems(UpdateOrderItemsRequest $request, Order $order): JsonResponse
    {
        BranchContext::assertCanAccessBranch($request->user(), $order->branch_id);
        $validated = $request->validated();
        $actor = $request->user();

        $updated = DB::transaction(function () use ($order, $validated, $actor): Order {
            // Consistent lock hierarchy: lock parent table (when dine-in) before locking the order.
            if ($order->table_id !== null) {
                Table::query()->lockForUpdate()->findOrFail($order->table_id);
            }

            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->payment_status === Order::PAYMENT_PAID) {
                throw ValidationException::withMessages([
                    'status' => ['Paid orders cannot be modified. Create an Extra Food order instead.'],
                ]);
            }

            if (in_array($lockedOrder->status, [Order::STATUS_PAID, Order::STATUS_CANCELLED], true)) {
                throw ValidationException::withMessages([
                    'status' => ['Cannot add items to a completed or cancelled order.'],
                ]);
            }

            $existingCents = 0;
            $existingQtyByMenuItem = [];
            foreach ($lockedOrder->items as $existingItem) {
                $existingCents += (int) round(((float) $existingItem->unit_price) * 100) * (int) $existingItem->quantity;
                $mid = (int) $existingItem->menu_item_id;
                $existingQtyByMenuItem[$mid] = ($existingQtyByMenuItem[$mid] ?? 0) + (int) $existingItem->quantity;
            }

            $orderBranch = Branch::query()->find($lockedOrder->branch_id) ?? Branch::defaultBranch();
            [$linePayloads, $addedCents] = $this->prepareValidatedLines($validated['items'], $existingQtyByMenuItem, $orderBranch->id);

            $subtotalCents = $existingCents + $addedCents;
            $discountType = (string) ($validated['discount_type'] ?? $lockedOrder->discount_type ?? Order::DISCOUNT_NONE);
            $promoDiscount = array_key_exists('discount_amount', $validated)
                ? ($validated['discount_amount'] !== null ? (float) $validated['discount_amount'] : null)
                : ($discountType === Order::DISCOUNT_PROMO ? (float) $lockedOrder->discount_amount : null);

            $pricing = $this->computePricing($subtotalCents, $discountType, $promoDiscount, $lockedOrder->order_type ?? Order::TYPE_DINE_IN, $orderBranch);

            foreach ($linePayloads as $payload) {
                $lockedOrder->items()->create($payload);
            }

            $lockedOrder->update([
                'subtotal' => $pricing['subtotal'],
                'service_charge' => $pricing['service_charge'],
                'discount_type' => $discountType,
                'discount_amount' => $pricing['discount_amount'],
                'vat_amount' => $pricing['vat_amount'],
                'total' => $pricing['total'],
            ]);

            $actorRole = $actor?->role ?? 'staff';
            $lockedOrder->recordStatusLog(
                $lockedOrder->status,
                $lockedOrder->status,
                $actor?->id,
                "Order items added by {$actorRole}"
            );

            return $lockedOrder->fresh($this->orderRelations());
        });

        return response()->json($updated);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        BranchContext::assertCanAccessBranch($request->user(), $order->branch_id);
        $targetStatus = $request->validated('status');
        $user = $request->user();

        return DB::transaction(function () use ($request, $order, $targetStatus, $user): JsonResponse {
            // Consistent lock hierarchy: always lock parent table (when dine-in) before order to prevent deadlocks.
            $lockedTable = $order->table_id !== null
                ? Table::query()->lockForUpdate()->findOrFail($order->table_id)
                : null;

            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status === Order::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'status' => ['Cancelled orders cannot change status.'],
                ]);
            }

            if ($lockedOrder->payment_status !== Order::PAYMENT_PAID) {
                throw ValidationException::withMessages([
                    'status' => ['Order must be paid before kitchen preparation or service can proceed.'],
                ]);
            }

            if (! $lockedOrder->canTransitionTo($targetStatus)) {
                throw ValidationException::withMessages([
                    'status' => ["Invalid status transition from '{$lockedOrder->status}' to '{$targetStatus}'."],
                ]);
            }

            $allowedRolesByTarget = [
                Order::STATUS_PREPARING => [User::ROLE_KITCHEN, User::ROLE_ADMIN],
                Order::STATUS_READY => [User::ROLE_KITCHEN, User::ROLE_ADMIN],
                Order::STATUS_SERVED => [User::ROLE_HOSTESS, User::ROLE_CASHIER, User::ROLE_ADMIN],
                Order::STATUS_PAID => [User::ROLE_HOSTESS, User::ROLE_CASHIER, User::ROLE_ADMIN],
            ];

            $allowedRoles = $allowedRolesByTarget[$targetStatus] ?? [];

            if (! in_array($user->role, $allowedRoles, true)) {
                return response()->json([
                    'message' => "Forbidden. Your role cannot move an order to '{$targetStatus}'.",
                ], Response::HTTP_FORBIDDEN);
            }

            $previousStatus = $lockedOrder->status;

            $lockedOrder->update([
                'status' => $targetStatus,
            ]);

            $lockedOrder->recordStatusLog(
                $previousStatus,
                $targetStatus,
                $user->id
            );

            if ($targetStatus === Order::STATUS_PAID && $lockedTable !== null) {
                $this->syncTableState($lockedTable, $lockedOrder->id);
            }

            if ($user->role === User::ROLE_KITCHEN) {
                return response()->json(
                    KitchenOrderResource::make($lockedOrder->fresh($this->kitchenRelations()))->resolve($request)
                );
            }

            return response()->json($lockedOrder->fresh($this->orderRelations()));
        });
    }

    public function pay(PayOrderRequest $request, Order $order): JsonResponse
    {
        BranchContext::assertCanAccessBranch($request->user(), $order->branch_id);
        app(DailyStockResetService::class)->ensureResetForToday($order->branch_id);

        $validated = $request->validated();
        $actorId = $request->user()?->id;

        $paidOrder = DB::transaction(function () use ($order, $validated, $actorId): Order {
            // Consistent lock hierarchy: always lock parent table (when dine-in) before order to prevent deadlocks.
            $lockedTable = $order->table_id !== null
                ? Table::query()->lockForUpdate()->findOrFail($order->table_id)
                : null;

            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status === Order::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'status' => ['Cancelled orders cannot be paid.'],
                ]);
            }

            if ($lockedOrder->payment_status === Order::PAYMENT_PAID) {
                throw ValidationException::withMessages([
                    'status' => ['This order has already been paid.'],
                ]);
            }

            // Lock and decrement tracked daily_stock portions atomically; auto-86 dishes reaching 0.
            $lockedOrder->loadMissing('items');
            $qtyByMenuItem = $this->aggregateItemQuantities($lockedOrder);
            if ($qtyByMenuItem !== []) {
                $this->adjustBranchOrBaseStock($qtyByMenuItem, $lockedOrder->branch_id, isDeduction: true);
            }

            $totalCents = (int) round(((float) $lockedOrder->total) * 100);

            // Normalize single-payment and split-payment payloads into a uniform leg list.
            $rawLegs = isset($validated['payments']) && is_array($validated['payments'])
                ? $validated['payments']
                : [[
                    'payment_method' => $validated['payment_method'],
                    'amount_paid' => $validated['amount_paid'],
                    'reference_no' => $validated['reference_no'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                ]];

            $totalTenderedCents = 0;
            $digitalCents = 0;
            $hasCashLeg = false;
            $normalizedLegs = [];

            foreach ($rawLegs as $leg) {
                $method = (string) $leg['payment_method'];
                $legCents = (int) round(((float) $leg['amount_paid']) * 100);
                $totalTenderedCents += $legCents;

                if ($method === Order::PAYMENT_CASH) {
                    $hasCashLeg = true;
                } else {
                    $digitalCents += $legCents;
                }

                $normalizedLegs[] = [
                    'payment_method' => $method,
                    'tendered_cents' => $legCents,
                    'reference_no' => isset($leg['reference_no']) && trim((string) $leg['reference_no']) !== ''
                        ? trim((string) $leg['reference_no'])
                        : null,
                    'notes' => isset($leg['notes']) && trim((string) $leg['notes']) !== ''
                        ? trim((string) $leg['notes'])
                        : null,
                ];
            }

            if ($totalTenderedCents < $totalCents) {
                throw ValidationException::withMessages([
                    'amount_paid' => ["Amount paid must be at least the order total ({$lockedOrder->total})."],
                ]);
            }

            if ($digitalCents > $totalCents || (! $hasCashLeg && $digitalCents !== $totalCents)) {
                $methodLabel = count($normalizedLegs) === 1
                    ? $normalizedLegs[0]['payment_method']
                    : 'gcash/card';

                throw ValidationException::withMessages([
                    'amount_paid' => ["Digital payments ({$methodLabel}) must match the exact order total ({$lockedOrder->total})."],
                ]);
            }

            // Allocate applied amounts: digital legs apply in full first, cash legs absorb remaining balance + change.
            $remainingCents = $totalCents;
            $paymentRows = [];

            foreach ($normalizedLegs as $index => $leg) {
                if ($leg['payment_method'] !== Order::PAYMENT_CASH) {
                    $appliedCents = min($leg['tendered_cents'], $remainingCents);
                    $remainingCents -= $appliedCents;
                    $paymentRows[$index] = [
                        'payment_method' => $leg['payment_method'],
                        'applied_cents' => $appliedCents,
                        'tendered_cents' => $leg['tendered_cents'],
                        'change_cents' => $leg['tendered_cents'] - $appliedCents,
                        'reference_no' => $leg['reference_no'],
                        'notes' => $leg['notes'],
                    ];
                }
            }

            foreach ($normalizedLegs as $index => $leg) {
                if ($leg['payment_method'] === Order::PAYMENT_CASH) {
                    $appliedCents = min($leg['tendered_cents'], $remainingCents);
                    $remainingCents -= $appliedCents;
                    $paymentRows[$index] = [
                        'payment_method' => $leg['payment_method'],
                        'applied_cents' => $appliedCents,
                        'tendered_cents' => $leg['tendered_cents'],
                        'change_cents' => $leg['tendered_cents'] - $appliedCents,
                        'reference_no' => $leg['reference_no'],
                        'notes' => $leg['notes'],
                    ];
                }
            }

            ksort($paymentRows);

            $now = now();
            $primaryMethod = $normalizedLegs[0]['payment_method'];

            // Pay-First, Dine-After: mark payment_status='paid', keep status='pending' so
            // the Kitchen Display receives the ticket, record paid_at for prep timing,
            // and keep dine-in table occupied while preserving immutable created_at.
            $changeCents = max(0, $totalTenderedCents - $totalCents);

            $lockedOrder->update([
                'payment_status' => Order::PAYMENT_PAID,
                'status' => Order::STATUS_PENDING,
                'payment_method' => $primaryMethod,
                'amount_paid' => number_format($totalTenderedCents / 100, 2, '.', ''),
                'change_amount' => number_format($changeCents / 100, 2, '.', ''),
                'paid_at' => $now,
            ]);

            foreach ($paymentRows as $row) {
                $lockedOrder->payments()->create([
                    'type' => Payment::TYPE_CHARGE,
                    'payment_method' => $row['payment_method'],
                    'amount' => number_format($row['applied_cents'] / 100, 2, '.', ''),
                    'tendered_amount' => number_format($row['tendered_cents'] / 100, 2, '.', ''),
                    'change_amount' => number_format($row['change_cents'] / 100, 2, '.', ''),
                    'reference_no' => $row['reference_no'],
                    'notes' => $row['notes'],
                    'processed_by' => $actorId,
                    'paid_at' => $now,
                ]);
            }

            $methodsSummary = count($normalizedLegs) > 1
                ? 'split: '.implode('+', array_unique(array_column($normalizedLegs, 'payment_method')))
                : $primaryMethod;

            $lockedOrder->recordStatusLog(
                Order::STATUS_PENDING,
                Order::STATUS_PENDING,
                $actorId,
                "Payment settled ({$methodsSummary})",
                $now
            );

            if ($lockedTable !== null) {
                $lockedTable->update([
                    'status' => Table::STATUS_OCCUPIED,
                    'active_order_id' => $lockedOrder->id,
                    'active_order_ref' => $lockedOrder->order_ref,
                ]);
            }

            return $lockedOrder->fresh($this->orderRelations());
        });

        return response()->json($paidOrder);
    }

    public function cancel(CancelOrderRequest $request, Order $order): JsonResponse
    {
        BranchContext::assertCanAccessBranch($request->user(), $order->branch_id);
        $validated = $request->validated();
        $actorId = $request->user()->id;

        $cancelledOrder = DB::transaction(function () use ($order, $validated, $actorId): Order {
            // Consistent lock hierarchy: always lock parent table (when dine-in) before order to prevent deadlocks.
            $lockedTable = $order->table_id !== null
                ? Table::query()->lockForUpdate()->findOrFail($order->table_id)
                : null;

            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->with('payments')->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status === Order::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'status' => ['This order is already cancelled.'],
                ]);
            }

            if ($lockedOrder->status === Order::STATUS_PAID) {
                throw ValidationException::withMessages([
                    'status' => ['Completed dining orders cannot be cancelled.'],
                ]);
            }

            $previousStatus = $lockedOrder->status;
            $reason = trim($validated['reason']);
            $now = now();

            $lockedOrder->update([
                'status' => Order::STATUS_CANCELLED,
                'cancellation_reason' => $reason,
                'cancelled_by' => $actorId,
                'cancelled_at' => $now,
            ]);

            // Record automatic refund ledger entries and restore limited stock atomically in sorted lock order.
            if ($lockedOrder->payment_status === Order::PAYMENT_PAID) {
                $lockedOrder->loadMissing('items');
                $qtyByMenuItem = $this->aggregateItemQuantities($lockedOrder);
                if ($qtyByMenuItem !== []) {
                    $this->adjustBranchOrBaseStock($qtyByMenuItem, $lockedOrder->branch_id, isDeduction: false);
                }
                $this->recordCancellationRefunds($lockedOrder, $actorId, $reason, $now);
            }

            $lockedOrder->recordStatusLog(
                $previousStatus,
                Order::STATUS_CANCELLED,
                $actorId,
                $reason,
                $now
            );

            if ($lockedTable !== null) {
                $this->syncTableState($lockedTable, $lockedOrder->id);
            }

            return $lockedOrder->fresh($this->orderRelations());
        });

        return response()->json($cancelledOrder);
    }

    public function payments(Request $request, Order $order): JsonResponse
    {
        BranchContext::assertCanAccessBranch($request->user(), $order->branch_id);
        $payments = $order->payments()
            ->with('processedBy:id,name,email,role')
            ->get();

        $chargedCents = 0;
        $refundedCents = 0;

        foreach ($payments as $payment) {
            $cents = (int) round(((float) $payment->amount) * 100);
            if ($payment->type === Payment::TYPE_REFUND) {
                $refundedCents += $cents;
            } else {
                $chargedCents += $cents;
            }
        }

        return response()->json([
            'order_id' => $order->id,
            'order_ref' => $order->order_ref,
            'order_total' => $order->total,
            'charged_total' => number_format($chargedCents / 100, 2, '.', ''),
            'refunded_total' => number_format($refundedCents / 100, 2, '.', ''),
            'net_paid' => number_format(max(0, $chargedCents - $refundedCents) / 100, 2, '.', ''),
            'payments' => $payments,
        ]);
    }

    public function refund(RefundOrderRequest $request, Order $order): JsonResponse
    {
        BranchContext::assertCanAccessBranch($request->user(), $order->branch_id);
        $validated = $request->validated();
        $actorId = $request->user()->id;

        $payment = DB::transaction(function () use ($order, $validated, $actorId): Payment {
            if ($order->table_id !== null) {
                Table::query()->lockForUpdate()->findOrFail($order->table_id);
            }

            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->with('payments')->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->payment_status !== Order::PAYMENT_PAID) {
                throw ValidationException::withMessages([
                    'order' => ['Only paid orders can be refunded.'],
                ]);
            }

            if ($lockedOrder->status === Order::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'order' => ['Cancelled orders have already been refunded and cannot be refunded again.'],
                ]);
            }

            $refundCents = (int) round(((float) $validated['amount']) * 100);
            if ($refundCents <= 0) {
                throw ValidationException::withMessages([
                    'amount' => ['Refund amount must be at least 0.01.'],
                ]);
            }

            $chargedCents = 0;
            $refundedCents = 0;

            foreach ($lockedOrder->payments as $entry) {
                $cents = (int) round(((float) $entry->amount) * 100);
                if ($entry->type === Payment::TYPE_REFUND) {
                    $refundedCents += $cents;
                } else {
                    $chargedCents += $cents;
                }
            }

            if ($chargedCents === 0) {
                $chargedCents = (int) round(((float) $lockedOrder->total) * 100);
            }

            $refundableCents = max(0, $chargedCents - $refundedCents);
            if ($refundCents > $refundableCents) {
                $remainingFormatted = number_format($refundableCents / 100, 2, '.', '');
                throw ValidationException::withMessages([
                    'amount' => ["Refund amount exceeds the remaining refundable balance ({$remainingFormatted})."],
                ]);
            }

            $now = now();
            $formattedAmount = number_format($refundCents / 100, 2, '.', '');
            $reason = trim($validated['reason']);

            /** @var Payment $refund */
            $refund = $lockedOrder->payments()->create([
                'type' => Payment::TYPE_REFUND,
                'payment_method' => $validated['payment_method'],
                'amount' => $formattedAmount,
                'tendered_amount' => $formattedAmount,
                'change_amount' => '0.00',
                'reference_no' => isset($validated['reference_no']) && trim((string) $validated['reference_no']) !== ''
                    ? trim((string) $validated['reference_no'])
                    : null,
                'notes' => $reason,
                'processed_by' => $actorId,
                'paid_at' => $now,
            ]);

            $lockedOrder->recordStatusLog(
                $lockedOrder->status,
                $lockedOrder->status,
                $actorId,
                "Refund issued ({$validated['payment_method']} {$formattedAmount}): {$reason}",
                $now
            );

            return $refund->load('processedBy:id,name,email,role');
        });

        return response()->json($payment, Response::HTTP_CREATED);
    }

    public function logs(Request $request, Order $order): JsonResponse
    {
        BranchContext::assertCanAccessBranch($request->user(), $order->branch_id);
        $isKitchen = $request->user()?->role === User::ROLE_KITCHEN;
        if ($isKitchen && $order->payment_status !== Order::PAYMENT_PAID) {
            return response()->json([
                'message' => 'Forbidden. Unpaid orders are not visible to kitchen staff.',
            ], Response::HTTP_FORBIDDEN);
        }

        $logs = $order->statusLogs()
            ->with($isKitchen ? 'changedBy:id,name,role' : 'changedBy:id,name,email,role,is_owner')
            ->get();

        $preparingAt = $logs->firstWhere('to_status', Order::STATUS_PREPARING)?->changed_at;
        $readyAt = $logs->firstWhere('to_status', Order::STATUS_READY)?->changed_at;
        $servedAt = $logs->firstWhere('to_status', Order::STATUS_SERVED)?->changed_at;
        $paidAt = $order->paid_at;

        $serializedLogs = $isKitchen
            ? $logs
                ->reject(fn ($log): bool => is_string($log->notes) && str_starts_with($log->notes, 'Refund issued'))
                ->map(function ($log): array {
                    $note = $log->notes;
                    if (is_string($note) && str_starts_with($note, 'Payment settled')) {
                        $note = 'Payment settled';
                    }

                    return [
                        'id' => $log->id,
                        'order_id' => $log->order_id,
                        'from_status' => $log->from_status,
                        'to_status' => $log->to_status,
                        'notes' => $note,
                        'changed_at' => $log->changed_at?->toISOString(),
                        'changed_by' => $log->relationLoaded('changedBy') && $log->changedBy ? [
                            'id' => $log->changedBy->id,
                            'name' => $log->changedBy->name,
                            'role' => $log->changedBy->role,
                        ] : null,
                    ];
                })
                ->values()
            : $logs;

        return response()->json([
            'order_id' => $order->id,
            'order_ref' => $order->order_ref,
            'metrics' => [
                'kitchen_wait_seconds' => ($paidAt && $preparingAt)
                    ? max(0, (int) $paidAt->diffInSeconds($preparingAt, false))
                    : null,
                'prep_seconds' => ($preparingAt && $readyAt)
                    ? max(0, (int) $preparingAt->diffInSeconds($readyAt, false))
                    : null,
                'total_cycle_seconds' => ($paidAt && $servedAt)
                    ? max(0, (int) $paidAt->diffInSeconds($servedAt, false))
                    : null,
            ],
            'logs' => $serializedLogs,
        ]);
    }

    /**
     * Compute subtotal, statutory/promo discount, VAT breakdown, dine-in service charge, and final total.
     *
     * @return array{subtotal: string, service_charge: string, discount_amount: string, vat_amount: string, total: string}
     */
    private function computePricing(
        int $subtotalCents,
        string $discountType,
        ?float $promoDiscountAmount,
        string $orderType = Order::TYPE_DINE_IN,
        ?Branch $branch = null,
    ): array {
        $settings = StoreSetting::current();
        $useBranchOverrides = $branch !== null && ! $branch->is_default;
        $vatEnabled = $useBranchOverrides
            ? (bool) $branch->vat_enabled
            : (bool) $settings->vat_enabled;
        $serviceChargeRate = $orderType === Order::TYPE_DINE_IN
            ? max(0.0, (float) ($useBranchOverrides ? $branch->service_charge_rate : $settings->service_charge_rate))
            : 0.0;

        if (in_array($discountType, [Order::DISCOUNT_SENIOR, Order::DISCOUNT_PWD], true)) {
            $vatExemptBaseCents = $vatEnabled
                ? (int) round($subtotalCents / (1 + Order::VAT_RATE))
                : $subtotalCents;
            $discountCents = (int) round($vatExemptBaseCents * Order::STATUTORY_DISCOUNT_RATE);
            $vatCents = 0;
            $netFoodCents = max(0, $vatExemptBaseCents - $discountCents);
        } elseif ($discountType === Order::DISCOUNT_PROMO) {
            $requestedCents = (int) round(((float) ($promoDiscountAmount ?? 0)) * 100);
            if ($requestedCents > $subtotalCents) {
                throw ValidationException::withMessages([
                    'discount_amount' => ['Discount amount cannot exceed the order subtotal.'],
                ]);
            }

            $discountCents = max(0, $requestedCents);
            $netFoodCents = $subtotalCents - $discountCents;
            $vatCents = $vatEnabled
                ? $netFoodCents - (int) round($netFoodCents / (1 + Order::VAT_RATE))
                : 0;
        } else {
            $discountCents = 0;
            $netFoodCents = $subtotalCents;
            $vatCents = $vatEnabled
                ? $netFoodCents - (int) round($netFoodCents / (1 + Order::VAT_RATE))
                : 0;
        }

        $serviceChargeCents = $serviceChargeRate > 0
            ? (int) round($netFoodCents * ($serviceChargeRate / 100))
            : 0;
        $totalCents = $netFoodCents + $serviceChargeCents;

        return [
            'subtotal' => number_format($subtotalCents / 100, 2, '.', ''),
            'service_charge' => number_format($serviceChargeCents / 100, 2, '.', ''),
            'discount_amount' => number_format($discountCents / 100, 2, '.', ''),
            'vat_amount' => number_format($vatCents / 100, 2, '.', ''),
            'total' => number_format($totalCents / 100, 2, '.', ''),
        ];
    }

    private function recordCancellationRefunds(Order $lockedOrder, int $actorId, string $reason, Carbon $now): void
    {
        $netByMethod = [];
        $totalChargedCents = 0;
        $totalRefundedCents = 0;

        foreach ($lockedOrder->payments as $entry) {
            $method = $entry->payment_method;
            $cents = (int) round(((float) $entry->amount) * 100);
            if ($entry->type === Payment::TYPE_REFUND) {
                $totalRefundedCents += $cents;
                $netByMethod[$method] = ($netByMethod[$method] ?? 0) - $cents;
            } else {
                $totalChargedCents += $cents;
                $netByMethod[$method] = ($netByMethod[$method] ?? 0) + $cents;
            }
        }

        if ($totalChargedCents === 0) {
            $totalCents = (int) round(((float) $lockedOrder->total) * 100);
            $method = $lockedOrder->payment_method ?? Order::PAYMENT_CASH;
            if ($totalCents > 0) {
                $totalChargedCents = $totalCents;
                $netByMethod[$method] = ($netByMethod[$method] ?? 0) + $totalCents;
            }
        }

        // Never refund more than the net remaining charged balance across all methods
        // (prevents over-refunding when a prior partial refund used a different payment method).
        $remainingToRefundCents = max(0, $totalChargedCents - $totalRefundedCents);
        if ($remainingToRefundCents <= 0) {
            return;
        }

        foreach ($netByMethod as $method => $methodNetCents) {
            if ($remainingToRefundCents <= 0) {
                break;
            }
            if ($methodNetCents <= 0) {
                continue;
            }

            $refundableCents = min($methodNetCents, $remainingToRefundCents);
            $remainingToRefundCents -= $refundableCents;

            $formatted = number_format($refundableCents / 100, 2, '.', '');
            $lockedOrder->payments()->create([
                'type' => Payment::TYPE_REFUND,
                'payment_method' => $method,
                'amount' => $formatted,
                'tendered_amount' => $formatted,
                'change_amount' => '0.00',
                'notes' => "Order cancelled: {$reason}",
                'processed_by' => $actorId,
                'paid_at' => $now,
            ]);
        }
    }

    /**
     * Recompute table occupancy after an order leaves the active statuses.
     */
    private function syncTableState(Table $lockedTable, int $excludedOrderId): void
    {
        $remainingActive = Order::query()
            ->where('table_id', $lockedTable->id)
            ->whereKeyNot($excludedOrderId)
            ->whereIn('status', Order::ACTIVE_STATUSES)
            ->latest('id')
            ->first();

        if ($remainingActive) {
            $lockedTable->update([
                'status' => Table::STATUS_OCCUPIED,
                'active_order_id' => $remainingActive->id,
                'active_order_ref' => $remainingActive->order_ref,
            ]);
        } else {
            $lockedTable->update([
                'status' => Table::STATUS_AVAILABLE,
                'active_order_id' => null,
                'active_order_ref' => null,
            ]);
        }
    }

    /**
     * @return array<int, int>
     */
    private function aggregateItemQuantities(Order $order): array
    {
        $qtyByMenuItem = [];
        foreach ($order->items as $item) {
            $mid = (int) $item->menu_item_id;
            $qtyByMenuItem[$mid] = ($qtyByMenuItem[$mid] ?? 0) + (int) $item->quantity;
        }
        ksort($qtyByMenuItem);

        return $qtyByMenuItem;
    }

    /**
     * Atomically deduct (on pay) or restore (on paid cancel) tracked daily_stock for the order's branch.
     *
     * @param  array<int, int>  $qtyByMenuItem
     */
    private function adjustBranchOrBaseStock(array $qtyByMenuItem, ?int $branchId, bool $isDeduction): void
    {
        $catalog = app(BranchCatalogService::class);
        $isDefault = $catalog->isDefaultBranch($branchId);
        $lockedMenuItems = MenuItem::query()
            ->whereIn('id', array_keys($qtyByMenuItem))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($qtyByMenuItem as $mid => $qty) {
            /** @var MenuItem|null $menuItem */
            $menuItem = $lockedMenuItems->get($mid);
            if (! $menuItem) {
                continue;
            }

            if ($isDefault) {
                $target = $menuItem;
            } else {
                $target = $catalog->lockOrCreateOverride($menuItem, (int) $branchId);
            }

            $isAvailable = $target->is_available !== null ? (bool) $target->is_available : (bool) $menuItem->is_available;

            if ($isDeduction) {
                if (! $isAvailable) {
                    throw ValidationException::withMessages([
                        'items' => ["Cannot pay for sold out item: {$menuItem->name}."],
                    ]);
                }
                if ($target->daily_stock !== null) {
                    if ($target->daily_stock < $qty) {
                        throw ValidationException::withMessages([
                            'items' => ["Only {$target->daily_stock} left for {$menuItem->name}."],
                        ]);
                    }
                    $target->daily_stock = $target->daily_stock - $qty;
                    if ($target->daily_stock <= 0) {
                        $target->daily_stock = 0;
                        $target->is_available = false;
                    }
                    $target->save();
                }
            } elseif ($target->daily_stock !== null) {
                $wasZero = $target->daily_stock <= 0;
                $target->daily_stock = $target->daily_stock + $qty;
                if ($wasZero && $target->daily_stock > 0) {
                    $target->is_available = true;
                }
                $target->save();
            }
        }
    }

    /**
     * Validate menu item availability and compute snapshotted line items + server-side total in cents.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, int>  $existingQtyByMenuItem
     * @return array{0: list<array<string, mixed>>, 1: int}
     */
    private function prepareValidatedLines(array $items, array $existingQtyByMenuItem = [], ?int $branchId = null): array
    {
        $menuItemIds = collect($items)
            ->pluck('menu_item_id')
            ->unique()
            ->values();

        $menuItems = MenuItem::query()
            ->whereIn('id', $menuItemIds)
            ->get()
            ->keyBy('id');

        app(BranchCatalogService::class)->applyOverrides($menuItems->values(), $branchId);

        $soldOutNames = [];
        $insufficientMessages = [];
        $requestedTotalsByMenuItem = $existingQtyByMenuItem;
        $totalCents = 0;
        $linePayloads = [];

        foreach ($items as $line) {
            /** @var MenuItem $menuItem */
            $menuItem = $menuItems->get($line['menu_item_id']);
            $quantity = (int) $line['quantity'];

            if (! $menuItem->is_available) {
                $soldOutNames[] = $menuItem->name;

                continue;
            }

            $requestedTotalsByMenuItem[$menuItem->id] = ($requestedTotalsByMenuItem[$menuItem->id] ?? 0) + $quantity;
            if ($menuItem->daily_stock !== null && $requestedTotalsByMenuItem[$menuItem->id] > $menuItem->daily_stock) {
                $insufficientMessages[$menuItem->id] = "Only {$menuItem->daily_stock} left for {$menuItem->name}.";
            }

            $unitCents = (int) round(((float) $menuItem->price) * 100);
            $totalCents += $unitCents * $quantity;

            $linePayloads[] = [
                'menu_item_id' => $menuItem->id,
                'unit_price' => number_format($unitCents / 100, 2, '.', ''),
                'quantity' => $quantity,
                'notes' => isset($line['notes']) && $line['notes'] !== '' ? (string) $line['notes'] : null,
            ];
        }

        if ($soldOutNames !== []) {
            $uniqueSoldOut = implode(', ', array_unique($soldOutNames));
            throw ValidationException::withMessages([
                'items' => ["Cannot order sold out item(s): {$uniqueSoldOut}."],
            ]);
        }

        if ($insufficientMessages !== []) {
            throw ValidationException::withMessages([
                'items' => array_values($insufficientMessages),
            ]);
        }

        return [$linePayloads, $totalCents];
    }

    /**
     * @return list<string>
     */
    private function orderRelations(): array
    {
        return [
            'branch:id,name,code',
            'table',
            'user:id,name,email,role',
            'items.menuItem.category',
            'payments',
        ];
    }

    private function normalizeOrderReference(string $raw): string
    {
        $clean = strtoupper(trim($raw));
        $clean = ltrim($clean, '#');
        $clean = preg_replace('/\s+/', '', $clean) ?? '';

        if ($clean === '' || strlen($clean) > 32) {
            return '';
        }

        if (preg_match('/^\d+$/', $clean)) {
            return 'ORD-'.$clean;
        }

        if (preg_match('/^ORD(\d+)$/', $clean, $matches)) {
            return 'ORD-'.$matches[1];
        }

        return $clean;
    }

    private function parseStrictDateFilter(string $dateString, string $field, string $timezone): Carbon
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateString)) {
            throw ValidationException::withMessages([
                $field => ["The {$field} filter must be in YYYY-MM-DD format."],
            ]);
        }

        try {
            $parsedDate = Carbon::createFromFormat('!Y-m-d', $dateString, $timezone);
            if (! $parsedDate || $parsedDate->format('Y-m-d') !== $dateString) {
                throw new \InvalidArgumentException('Invalid calendar date.');
            }
        } catch (Throwable) {
            throw ValidationException::withMessages([
                $field => ["The {$field} filter is not a valid calendar date."],
            ]);
        }

        return $parsedDate;
    }

    /**
     * @return list<string>
     */
    private function kitchenRelations(): array
    {
        return [
            'branch:id,name,code',
            'table:id,table_number,capacity,status',
            'items.menuItem.category',
        ];
    }
}
