<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Carbon;

class ReportInsightsService
{
    /**
     * @return array<string, mixed>
     */
    public function buildInsights(Carbon $start, Carbon $end, string $timezone, ?int $branchId = null): array
    {
        $paidOrders = Order::query()
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('payment_status', Order::PAYMENT_PAID)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('paid_at', [$start, $end])
            ->with('user:id,name,email,role,is_owner')
            ->get(['id', 'user_id', 'total', 'discount_amount', 'paid_at']);

        // 1. 24-hour breakdown in store timezone (Manila) using integer cents
        $hourly = [];
        for ($h = 0; $h < 24; $h++) {
            $hourly[$h] = [
                'hour' => $h,
                'label' => sprintf('%02d:00', $h),
                'order_count' => 0,
                'total_sales_cents' => 0,
            ];
        }

        // Staff aggregation map keyed by user_id using integer cents
        $staffMap = [];
        $ensureStaff = function (int $userId, ?User $user = null) use (&$staffMap): void {
            if (! isset($staffMap[$userId])) {
                $staffMap[$userId] = [
                    'user_id' => $userId,
                    'name' => $user?->name ?? 'Unknown Staff',
                    'role' => $user?->role ?? 'staff',
                    'is_owner' => (bool) ($user?->is_owner ?? false),
                    'order_count' => 0,
                    'total_sales_cents' => 0,
                    'discounts_cents' => 0,
                    'cancelled_count' => 0,
                    'refunds_processed_cents' => 0,
                ];
            }
        };

        foreach ($paidOrders as $order) {
            $orderCents = (int) round(((float) $order->total) * 100);
            $discountCents = (int) round(((float) ($order->discount_amount ?? 0)) * 100);

            $paidAt = $order->paid_at ? $order->paid_at->copy()->timezone($timezone) : null;
            if ($paidAt) {
                $hour = (int) $paidAt->hour;
                $hourly[$hour]['order_count']++;
                $hourly[$hour]['total_sales_cents'] += $orderCents;
            }

            if ($order->user_id) {
                $uid = (int) $order->user_id;
                $ensureStaff($uid, $order->user);
                $staffMap[$uid]['order_count']++;
                $staffMap[$uid]['total_sales_cents'] += $orderCents;
                $staffMap[$uid]['discounts_cents'] += $discountCents;
            }
        }

        // Cancellations by actor in date range (cancelled_at with legacy updated_at fallback)
        $cancelledOrders = Order::query()
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('status', Order::STATUS_CANCELLED)
            ->where(function ($query) use ($start, $end): void {
                $query->whereBetween('cancelled_at', [$start, $end])
                    ->orWhere(function ($legacyQuery) use ($start, $end): void {
                        $legacyQuery->whereNull('cancelled_at')
                            ->whereBetween('updated_at', [$start, $end]);
                    });
            })
            ->with([
                'cancelledBy:id,name,email,role,is_owner',
                'user:id,name,email,role,is_owner',
            ])
            ->get(['id', 'user_id', 'cancelled_by']);

        foreach ($cancelledOrders as $cancelled) {
            $actor = $cancelled->cancelledBy ?? $cancelled->user;
            $actorId = $actor?->id ?? $cancelled->cancelled_by ?? $cancelled->user_id;
            if ($actorId) {
                $ensureStaff((int) $actorId, $actor);
                $staffMap[(int) $actorId]['cancelled_count']++;
            }
        }

        // Refunds processed by actor in date range
        $refundPayments = Payment::query()
            ->where('type', Payment::TYPE_REFUND)
            ->whereBetween('paid_at', [$start, $end])
            ->when($branchId !== null, fn ($q) => $q->whereHas('order', fn ($oq) => $oq->where('branch_id', $branchId)))
            ->with('processedBy:id,name,email,role,is_owner')
            ->get(['id', 'processed_by', 'amount']);

        foreach ($refundPayments as $refund) {
            if ($refund->processed_by) {
                $rid = (int) $refund->processed_by;
                $ensureStaff($rid, $refund->processedBy);
                $staffMap[$rid]['refunds_processed_cents'] += (int) round(((float) $refund->amount) * 100);
            }
        }

        $staffBreakdown = array_map(function (array $row): array {
            $avgCents = $row['order_count'] > 0
                ? (int) round($row['total_sales_cents'] / $row['order_count'])
                : 0;

            return [
                'user_id' => $row['user_id'],
                'name' => $row['name'],
                'role' => $row['role'],
                'is_owner' => $row['is_owner'],
                'order_count' => $row['order_count'],
                'total_sales' => round($row['total_sales_cents'] / 100, 2),
                'average_bill' => round($avgCents / 100, 2),
                'discounts_total' => round($row['discounts_cents'] / 100, 2),
                'cancelled_count' => $row['cancelled_count'],
                'refunds_processed_total' => round($row['refunds_processed_cents'] / 100, 2),
            ];
        }, array_values($staffMap));

        usort($staffBreakdown, function (array $a, array $b): int {
            $cmpSales = $b['total_sales'] <=> $a['total_sales'];
            if ($cmpSales !== 0) {
                return $cmpSales;
            }
            $cmpOrders = $b['order_count'] <=> $a['order_count'];
            if ($cmpOrders !== 0) {
                return $cmpOrders;
            }

            return strcmp((string) $a['name'], (string) $b['name']);
        });

        // 2. Kitchen speed durations derived from order_status_logs anchored on paid_at (Pay-First invariant)
        $kitchenOrders = Order::query()
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('payment_status', Order::PAYMENT_PAID)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->where(function ($query) use ($start, $end): void {
                $query->whereBetween('paid_at', [$start, $end])
                    ->orWhere(function ($legacyQuery) use ($start, $end): void {
                        $legacyQuery->whereNull('paid_at')
                            ->whereBetween('created_at', [$start, $end]);
                    });
            })
            ->with(['statusLogs' => function ($query): void {
                $query->select('id', 'order_id', 'from_status', 'to_status', 'changed_at')
                    ->orderBy('changed_at')
                    ->orderBy('id');
            }])
            ->get(['id', 'paid_at', 'created_at', 'status']);

        $waitTotalSeconds = 0;
        $waitCount = 0;
        $prepTotalSeconds = 0;
        $prepCount = 0;
        $cycleTotalSeconds = 0;
        $cycleCount = 0;

        foreach ($kitchenOrders as $kOrder) {
            $kitchenStartAt = $kOrder->paid_at ?? $kOrder->created_at;
            if (! $kitchenStartAt) {
                continue;
            }

            $preparingAt = null;
            $readyAt = null;
            $servedAt = null;

            foreach ($kOrder->statusLogs as $log) {
                if (! $log->changed_at) {
                    continue;
                }
                if ($log->to_status === Order::STATUS_PREPARING && $preparingAt === null) {
                    $preparingAt = $log->changed_at;
                } elseif ($log->to_status === Order::STATUS_READY && $readyAt === null) {
                    $readyAt = $log->changed_at;
                } elseif ($log->to_status === Order::STATUS_SERVED && $servedAt === null) {
                    $servedAt = $log->changed_at;
                }
            }

            if ($preparingAt !== null && $preparingAt->greaterThanOrEqualTo($kitchenStartAt)) {
                $waitTotalSeconds += $kitchenStartAt->diffInSeconds($preparingAt);
                $waitCount++;
            }

            if ($readyAt !== null) {
                $prepAnchor = $preparingAt ?? $kitchenStartAt;
                if ($readyAt->greaterThanOrEqualTo($prepAnchor)) {
                    $prepTotalSeconds += $prepAnchor->diffInSeconds($readyAt);
                    $prepCount++;
                }
            }

            $finishAt = $servedAt ?? $readyAt;
            if ($finishAt !== null && $finishAt->greaterThanOrEqualTo($kitchenStartAt)) {
                $cycleTotalSeconds += $kitchenStartAt->diffInSeconds($finishAt);
                $cycleCount++;
            }
        }

        $formattedHourly = array_map(fn (array $bucket): array => [
            'hour' => $bucket['hour'],
            'label' => $bucket['label'],
            'order_count' => $bucket['order_count'],
            'total_sales' => round($bucket['total_sales_cents'] / 100, 2),
        ], array_values($hourly));

        $peakHourRow = null;
        foreach ($formattedHourly as $bucket) {
            if ($bucket['order_count'] === 0 && (float) $bucket['total_sales'] <= 0.0) {
                continue;
            }
            if (
                $peakHourRow === null
                || $bucket['total_sales'] > $peakHourRow['total_sales']
                || ($bucket['total_sales'] === $peakHourRow['total_sales'] && $bucket['order_count'] > $peakHourRow['order_count'])
            ) {
                $peakHourRow = $bucket;
            }
        }

        return [
            'range' => [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'timezone' => $timezone,
            ],
            'hourly_breakdown' => $formattedHourly,
            'peak_hour' => $peakHourRow,
            'kitchen_metrics' => [
                'sample_count' => max($waitCount, $prepCount, $cycleCount),
                'avg_wait_seconds' => $waitCount > 0 ? (int) round($waitTotalSeconds / $waitCount) : 0,
                'avg_prep_seconds' => $prepCount > 0 ? (int) round($prepTotalSeconds / $prepCount) : 0,
                'avg_total_seconds' => $cycleCount > 0 ? (int) round($cycleTotalSeconds / $cycleCount) : 0,
            ],
            'staff_breakdown' => $staffBreakdown,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildAudit(Carbon $start, Carbon $end, string $type = 'all', ?int $branchId = null): array
    {
        $normalizedType = in_array($type, ['all', 'refunds', 'cancellations', 'force_clears'], true)
            ? $type
            : 'all';

        $events = [];
        $refundCount = 0;
        $refundAmountCents = 0;
        $cancellationCount = 0;
        $forceClearCount = 0;

        // 1. Payment Refunds
        $refunds = Payment::query()
            ->where('type', Payment::TYPE_REFUND)
            ->whereBetween('paid_at', [$start, $end])
            ->when($branchId !== null, fn ($q) => $q->whereHas('order', fn ($oq) => $oq->where('branch_id', $branchId)))
            ->with([
                'order:id,branch_id,order_ref,customer_name,table_id,order_type',
                'order.branch:id,name,code',
                'order.table:id,table_number',
                'processedBy:id,name,email,role,is_owner',
            ])
            ->orderByDesc('paid_at')
            ->get();

        foreach ($refunds as $refund) {
            $amountCents = (int) round(((float) $refund->amount) * 100);
            $refundCount++;
            $refundAmountCents += $amountCents;

            if ($normalizedType === 'all' || $normalizedType === 'refunds') {
                $events[] = [
                    'id' => 'refund-'.$refund->id,
                    'type' => 'refund',
                    'timestamp' => $refund->paid_at?->toIso8601String(),
                    'order_id' => $refund->order_id,
                    'order_ref' => $refund->order?->order_ref,
                    'branch_id' => $refund->order?->branch_id,
                    'branch_name' => $refund->order?->branch?->name,
                    'table_label' => $refund->order?->table?->table_number
                        ? 'Table '.$refund->order->table->table_number
                        : ($refund->order?->customer_name ?: 'Takeout'),
                    'actor_name' => $refund->processedBy?->name ?? 'Manager',
                    'actor_role' => $refund->processedBy?->role ?? 'admin',
                    'actor_is_owner' => (bool) ($refund->processedBy?->is_owner ?? false),
                    'amount' => round($amountCents / 100, 2),
                    'payment_method' => $refund->payment_method,
                    'reason' => $refund->notes ?: 'Refund issued',
                ];
            }
        }

        // 2. Order Cancellations (filtered and timestamped by cancelled_at with legacy updated_at fallback)
        $cancellations = Order::query()
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('status', Order::STATUS_CANCELLED)
            ->where(function ($query) use ($start, $end): void {
                $query->whereBetween('cancelled_at', [$start, $end])
                    ->orWhere(function ($legacyQuery) use ($start, $end): void {
                        $legacyQuery->whereNull('cancelled_at')
                            ->whereBetween('updated_at', [$start, $end]);
                    });
            })
            ->with([
                'branch:id,name,code',
                'table:id,table_number',
                'cancelledBy:id,name,email,role,is_owner',
                'user:id,name,email,role,is_owner',
            ])
            ->orderByRaw('COALESCE(cancelled_at, updated_at) DESC')
            ->get();

        foreach ($cancellations as $order) {
            $cancellationCount++;
            $actor = $order->cancelledBy ?? $order->user;
            $cancelledTimestamp = $order->cancelled_at ?? $order->updated_at;

            if ($normalizedType === 'all' || $normalizedType === 'cancellations') {
                $events[] = [
                    'id' => 'cancel-'.$order->id,
                    'type' => 'cancellation',
                    'timestamp' => $cancelledTimestamp?->toIso8601String(),
                    'order_id' => $order->id,
                    'order_ref' => $order->order_ref,
                    'branch_id' => $order->branch_id,
                    'branch_name' => $order->branch?->name,
                    'table_label' => $order->table?->table_number
                        ? 'Table '.$order->table->table_number
                        : ($order->customer_name ?: 'Takeout'),
                    'actor_name' => $actor?->name ?? 'Staff',
                    'actor_role' => $actor?->role ?? 'staff',
                    'actor_is_owner' => (bool) ($actor?->is_owner ?? false),
                    'amount' => round(((int) round(((float) $order->total) * 100)) / 100, 2),
                    'payment_method' => null,
                    'reason' => $order->cancellation_reason ?: 'Order cancelled',
                ];
            }
        }

        // 3. Manager Table Overrides / Force Clears & Cashier Order Overrides (exact prefixes prevent false-matches)
        $overrides = OrderStatusLog::query()
            ->whereBetween('changed_at', [$start, $end])
            ->when($branchId !== null, fn ($q) => $q->whereHas('order', fn ($oq) => $oq->where('branch_id', $branchId)))
            ->where(function ($query): void {
                $query->where('notes', 'Table force-cleared')
                    ->orWhere('notes', 'like', 'Order overridden by %');
            })
            ->with([
                'order:id,branch_id,order_ref,customer_name,table_id,total',
                'order.branch:id,name,code',
                'order.table:id,table_number',
                'changedBy:id,name,email,role,is_owner',
            ])
            ->orderByDesc('changed_at')
            ->get();

        foreach ($overrides as $log) {
            $forceClearCount++;

            if ($normalizedType === 'all' || $normalizedType === 'force_clears') {
                $events[] = [
                    'id' => 'override-'.$log->id,
                    'type' => 'force_clear',
                    'timestamp' => $log->changed_at?->toIso8601String(),
                    'order_id' => $log->order_id,
                    'order_ref' => $log->order?->order_ref,
                    'branch_id' => $log->order?->branch_id,
                    'branch_name' => $log->order?->branch?->name,
                    'table_label' => $log->order?->table?->table_number
                        ? 'Table '.$log->order->table->table_number
                        : ($log->order?->customer_name ?: 'Takeout'),
                    'actor_name' => $log->changedBy?->name ?? 'Manager',
                    'actor_role' => $log->changedBy?->role ?? 'admin',
                    'actor_is_owner' => (bool) ($log->changedBy?->is_owner ?? false),
                    'amount' => $log->order ? round(((int) round(((float) $log->order->total) * 100)) / 100, 2) : null,
                    'payment_method' => null,
                    'reason' => $log->notes ?: 'Table force-cleared',
                ];
            }
        }

        // 4. Marked-as-Done Orders anchored on completion log changed_at (with paid_at fallback for legacy rows)
        $doneOrders = Order::query()
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('status', Order::STATUS_PAID)
            ->where('payment_status', Order::PAYMENT_PAID)
            ->where(function ($query) use ($start, $end): void {
                $query->whereHas('statusLogs', function ($logQuery) use ($start, $end): void {
                    $logQuery->where('to_status', Order::STATUS_PAID)
                        ->whereBetween('changed_at', [$start, $end]);
                })->orWhere(function ($legacyQuery) use ($start, $end): void {
                    $legacyQuery->whereDoesntHave('statusLogs', function ($logQuery): void {
                        $logQuery->where('to_status', Order::STATUS_PAID);
                    })->whereBetween('paid_at', [$start, $end]);
                });
            })
            ->with([
                'branch:id,name,code',
                'table:id,table_number',
                'user:id,name,email,role,is_owner',
                'items:id,order_id,quantity',
                'statusLogs' => function ($query): void {
                    $query->where('to_status', Order::STATUS_PAID)
                        ->with('changedBy:id,name,role,is_owner')
                        ->orderByDesc('changed_at')
                        ->orderByDesc('id');
                },
            ])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $completedOrders = [];
        $completedTotalCents = 0;

        foreach ($doneOrders as $doneOrder) {
            $orderCents = (int) round(((float) $doneOrder->total) * 100);
            $completedTotalCents += $orderCents;
            $doneLog = $doneOrder->statusLogs->first();

            $completedOrders[] = [
                'id' => $doneOrder->id,
                'branch_id' => $doneOrder->branch_id,
                'branch_name' => $doneOrder->branch?->name,
                'order_ref' => $doneOrder->order_ref,
                'order_type' => $doneOrder->order_type ?? Order::TYPE_DINE_IN,
                'table_label' => $doneOrder->table?->table_number
                    ? 'Table '.$doneOrder->table->table_number
                    : ($doneOrder->customer_name ?: 'Takeout'),
                'customer_name' => $doneOrder->customer_name,
                'server_name' => $doneOrder->user?->name ?? 'Staff',
                'payment_method' => $doneOrder->payment_method,
                'item_count' => (int) $doneOrder->items->sum('quantity'),
                'total' => round($orderCents / 100, 2),
                'paid_at' => $doneOrder->paid_at?->toIso8601String(),
                'completed_at' => ($doneLog?->changed_at ?? $doneOrder->updated_at)?->toIso8601String(),
                'completed_by_name' => $doneLog?->changedBy?->name ?? $doneOrder->user?->name ?? 'Staff',
                'completed_by_role' => $doneLog?->changedBy?->role ?? $doneOrder->user?->role ?? 'staff',
            ];
        }

        usort($events, fn (array $a, array $b): int => strcmp((string) $b['timestamp'], (string) $a['timestamp']));

        return [
            'range' => [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],
            'type' => $normalizedType,
            'summary' => [
                'total_events' => $refundCount + $cancellationCount + $forceClearCount,
                'refund_count' => $refundCount,
                'refund_amount' => round($refundAmountCents / 100, 2),
                'cancellation_count' => $cancellationCount,
                'force_clear_count' => $forceClearCount,
                'completed_orders_count' => count($completedOrders),
                'completed_orders_total' => round($completedTotalCents / 100, 2),
            ],
            'events' => $events,
            'completed_orders' => $completedOrders,
        ];
    }
}
