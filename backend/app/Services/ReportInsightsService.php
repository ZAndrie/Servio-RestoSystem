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
    public function buildInsights(Carbon $start, Carbon $end, string $timezone): array
    {
        $paidOrders = Order::query()
            ->where('payment_status', Order::PAYMENT_PAID)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('paid_at', [$start, $end])
            ->with('user:id,name,email,role')
            ->get(['id', 'user_id', 'total', 'discount_amount', 'paid_at']);

        // 1. 24-hour breakdown in store timezone (Manila)
        $hourly = [];
        for ($h = 0; $h < 24; $h++) {
            $hourly[$h] = [
                'hour' => $h,
                'label' => sprintf('%02d:00', $h),
                'order_count' => 0,
                'total_sales' => 0.0,
            ];
        }

        // Staff aggregation map keyed by user_id
        $staffMap = [];
        $ensureStaff = function (int $userId, ?User $user = null) use (&$staffMap): void {
            if (! isset($staffMap[$userId])) {
                $staffMap[$userId] = [
                    'user_id' => $userId,
                    'name' => $user?->name ?? 'Unknown Staff',
                    'role' => $user?->role ?? 'staff',
                    'order_count' => 0,
                    'total_sales' => 0.0,
                    'average_bill' => 0.0,
                    'discounts_total' => 0.0,
                    'cancelled_count' => 0,
                    'refunds_processed_total' => 0.0,
                ];
            }
        };

        foreach ($paidOrders as $order) {
            $paidAt = $order->paid_at ? $order->paid_at->copy()->timezone($timezone) : null;
            if ($paidAt) {
                $hour = (int) $paidAt->hour;
                $hourly[$hour]['order_count']++;
                $hourly[$hour]['total_sales'] = round($hourly[$hour]['total_sales'] + (float) $order->total, 2);
            }

            if ($order->user_id) {
                $uid = (int) $order->user_id;
                $ensureStaff($uid, $order->user);
                $staffMap[$uid]['order_count']++;
                $staffMap[$uid]['total_sales'] = round($staffMap[$uid]['total_sales'] + (float) $order->total, 2);
                $staffMap[$uid]['discounts_total'] = round(
                    $staffMap[$uid]['discounts_total'] + (float) $order->discount_amount,
                    2
                );
            }
        }

        // Cancellations by actor in date range
        $cancelledOrders = Order::query()
            ->where('status', Order::STATUS_CANCELLED)
            ->whereBetween('updated_at', [$start, $end])
            ->with([
                'cancelledBy:id,name,email,role',
                'user:id,name,email,role',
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
            ->with('processedBy:id,name,email,role')
            ->get(['id', 'processed_by', 'amount']);

        foreach ($refundPayments as $refund) {
            if ($refund->processed_by) {
                $rid = (int) $refund->processed_by;
                $ensureStaff($rid, $refund->processedBy);
                $staffMap[$rid]['refunds_processed_total'] = round(
                    $staffMap[$rid]['refunds_processed_total'] + (float) $refund->amount,
                    2
                );
            }
        }

        foreach ($staffMap as &$row) {
            $row['average_bill'] = $row['order_count'] > 0
                ? round($row['total_sales'] / $row['order_count'], 2)
                : 0.0;
        }
        unset($row);

        $staffBreakdown = array_values($staffMap);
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

        // 2. Kitchen speed durations derived from order_status_logs
        $kitchenOrders = Order::query()
            ->whereBetween('created_at', [$start, $end])
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->with(['statusLogs' => function ($query): void {
                $query->select('id', 'order_id', 'from_status', 'to_status', 'changed_at')
                    ->orderBy('changed_at')
                    ->orderBy('id');
            }])
            ->get(['id', 'created_at', 'status']);

        $waitTotalSeconds = 0;
        $waitCount = 0;
        $prepTotalSeconds = 0;
        $prepCount = 0;
        $cycleTotalSeconds = 0;
        $cycleCount = 0;

        foreach ($kitchenOrders as $kOrder) {
            $createdAt = $kOrder->created_at;
            if (! $createdAt) {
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

            if ($preparingAt !== null && $preparingAt->greaterThanOrEqualTo($createdAt)) {
                $waitTotalSeconds += $createdAt->diffInSeconds($preparingAt);
                $waitCount++;
            }

            if ($readyAt !== null) {
                $prepAnchor = $preparingAt ?? $createdAt;
                if ($readyAt->greaterThanOrEqualTo($prepAnchor)) {
                    $prepTotalSeconds += $prepAnchor->diffInSeconds($readyAt);
                    $prepCount++;
                }
            }

            $finishAt = $servedAt ?? $readyAt;
            if ($finishAt !== null && $finishAt->greaterThanOrEqualTo($createdAt)) {
                $cycleTotalSeconds += $createdAt->diffInSeconds($finishAt);
                $cycleCount++;
            }
        }

        $peakHourRow = null;
        foreach ($hourly as $bucket) {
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
            'hourly_breakdown' => array_values($hourly),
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
    public function buildAudit(Carbon $start, Carbon $end, string $type = 'all'): array
    {
        $normalizedType = in_array($type, ['all', 'refunds', 'cancellations', 'force_clears'], true)
            ? $type
            : 'all';

        $events = [];
        $refundCount = 0;
        $refundAmount = 0.0;
        $cancellationCount = 0;
        $forceClearCount = 0;

        // 1. Payment Refunds
        $refunds = Payment::query()
            ->where('type', Payment::TYPE_REFUND)
            ->whereBetween('paid_at', [$start, $end])
            ->with([
                'order:id,order_ref,customer_name,table_id,order_type',
                'order.table:id,table_number',
                'processedBy:id,name,email,role',
            ])
            ->orderByDesc('paid_at')
            ->get();

        foreach ($refunds as $refund) {
            $refundCount++;
            $refundAmount = round($refundAmount + (float) $refund->amount, 2);

            if ($normalizedType === 'all' || $normalizedType === 'refunds') {
                $events[] = [
                    'id' => 'refund-'.$refund->id,
                    'type' => 'refund',
                    'timestamp' => $refund->paid_at?->toIso8601String(),
                    'order_id' => $refund->order_id,
                    'order_ref' => $refund->order?->order_ref,
                    'table_label' => $refund->order?->table?->table_number
                        ? 'Table '.$refund->order->table->table_number
                        : ($refund->order?->customer_name ?: 'Takeout'),
                    'actor_name' => $refund->processedBy?->name ?? 'Manager',
                    'actor_role' => $refund->processedBy?->role ?? 'admin',
                    'amount' => round((float) $refund->amount, 2),
                    'payment_method' => $refund->payment_method,
                    'reason' => $refund->notes ?: 'Refund issued',
                ];
            }
        }

        // 2. Order Cancellations
        $cancellations = Order::query()
            ->where('status', Order::STATUS_CANCELLED)
            ->whereBetween('updated_at', [$start, $end])
            ->with([
                'table:id,table_number',
                'cancelledBy:id,name,email,role',
                'user:id,name,email,role',
            ])
            ->orderByDesc('updated_at')
            ->get();

        foreach ($cancellations as $order) {
            $cancellationCount++;
            $actor = $order->cancelledBy ?? $order->user;

            if ($normalizedType === 'all' || $normalizedType === 'cancellations') {
                $events[] = [
                    'id' => 'cancel-'.$order->id,
                    'type' => 'cancellation',
                    'timestamp' => $order->updated_at?->toIso8601String(),
                    'order_id' => $order->id,
                    'order_ref' => $order->order_ref,
                    'table_label' => $order->table?->table_number
                        ? 'Table '.$order->table->table_number
                        : ($order->customer_name ?: 'Takeout'),
                    'actor_name' => $actor?->name ?? 'Staff',
                    'actor_role' => $actor?->role ?? 'staff',
                    'amount' => round((float) $order->total, 2),
                    'payment_method' => null,
                    'reason' => $order->cancellation_reason ?: 'Order cancelled',
                ];
            }
        }

        // 3. Manager Table Overrides / Force Clears (exclude normal "Table cleared after dining")
        $overrides = OrderStatusLog::query()
            ->whereBetween('changed_at', [$start, $end])
            ->where(function ($query): void {
                $query->where('notes', 'like', '%force%')
                    ->orWhere('notes', 'like', '%Force%')
                    ->orWhere('notes', 'like', '%override%');
            })
            ->with([
                'order:id,order_ref,customer_name,table_id,total',
                'order.table:id,table_number',
                'changedBy:id,name,email,role',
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
                    'table_label' => $log->order?->table?->table_number
                        ? 'Table '.$log->order->table->table_number
                        : ($log->order?->customer_name ?: 'Takeout'),
                    'actor_name' => $log->changedBy?->name ?? 'Manager',
                    'actor_role' => $log->changedBy?->role ?? 'admin',
                    'amount' => $log->order ? round((float) $log->order->total, 2) : null,
                    'payment_method' => null,
                    'reason' => $log->notes ?: 'Table force-cleared',
                ];
            }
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
                'refund_amount' => $refundAmount,
                'cancellation_count' => $cancellationCount,
                'force_clear_count' => $forceClearCount,
            ],
            'events' => $events,
        ];
    }
}
