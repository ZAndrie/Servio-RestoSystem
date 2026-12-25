<?php

namespace App\Http\Controllers;

use App\Http\Requests\Report\DailyReportRequest;
use App\Models\Branch;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Table;
use App\Models\User;
use App\Services\ReportInsightsService;
use App\Support\BranchContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function daily(DailyReportRequest $request): JsonResponse
    {
        return $this->buildSalesReport($request);
    }

    public function sales(DailyReportRequest $request): JsonResponse
    {
        return $this->buildSalesReport($request);
    }

    private function buildSalesReport(DailyReportRequest $request): JsonResponse
    {
        $branchId = BranchContext::resolveReadBranchId($request, $request->user(), allowAll: true);
        [$startDate, $endDate, $start, $end, $timezone] = $this->resolveDateRange($request);

        $paidOrders = Order::query()
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->with([
                'branch:id,name,code',
                'table',
                'user:id,name,email,role',
                'items.menuItem',
                'payments',
            ])
            ->where('payment_status', Order::PAYMENT_PAID)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('paid_at', [$start, $end])
            ->orderBy('paid_at', 'asc')
            ->get();

        $cancelledCount = Order::query()
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('status', Order::STATUS_CANCELLED)
            ->where(function ($query) use ($start, $end): void {
                $query->whereBetween('cancelled_at', [$start, $end])
                    ->orWhere(function ($legacyQuery) use ($start, $end): void {
                        $legacyQuery->whereNull('cancelled_at')
                            ->whereBetween('updated_at', [$start, $end]);
                    });
            })
            ->count();

        $dailyBuckets = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $dayKey = $cursor->toDateString();
            $dailyBuckets[$dayKey] = [
                'date' => $dayKey,
                'order_count' => 0,
                'total_sales_cents' => 0,
                'discounts_cents' => 0,
                'refunds_cents' => 0,
            ];
            $cursor->addDay();
        }

        $refundsCents = 0;
        $cancellationRefundsCents = 0;
        // Only subtract refunds against non-cancelled orders from total_sales so cancelled paid
        // orders (already excluded from total_sales) are never double-deducted in Net Collected.
        $dailyRefundRows = Payment::query()
            ->select(['order_id', 'amount', 'paid_at'])
            ->with('order:id,status,branch_id')
            ->when($branchId !== null, fn ($q) => $q->whereHas('order', fn ($oq) => $oq->where('branch_id', $branchId)))
            ->where('type', Payment::TYPE_REFUND)
            ->whereBetween('paid_at', [$start, $end])
            ->get();

        foreach ($dailyRefundRows as $refundRow) {
            $amountCents = (int) round(((float) $refundRow->amount) * 100);
            if ($refundRow->order?->status === Order::STATUS_CANCELLED) {
                $cancellationRefundsCents += $amountCents;

                continue;
            }

            $refundsCents += $amountCents;
            $refundDay = $refundRow->paid_at?->copy()->setTimezone($timezone)->toDateString();
            if ($refundDay && isset($dailyBuckets[$refundDay])) {
                $dailyBuckets[$refundDay]['refunds_cents'] += $amountCents;
            }
        }

        $subtotalCents = 0;
        $serviceChargeCents = 0;
        $vatCents = 0;
        $totalSalesCents = 0;
        $discountsCents = 0;
        $byPaymentMethod = [];
        foreach (Order::PAYMENT_METHODS as $method) {
            $byPaymentMethod[$method] = [
                'count' => 0,
                'total_cents' => 0,
            ];
        }

        $byOrderType = [];
        foreach (Order::ORDER_TYPES as $type) {
            $byOrderType[$type] = [
                'count' => 0,
                'total_cents' => 0,
            ];
        }

        $itemsSold = [];

        foreach ($paidOrders as $order) {
            $orderSubtotalCents = (int) round(((float) ($order->subtotal ?? $order->total)) * 100);
            $orderServiceChargeCents = (int) round(((float) ($order->service_charge ?? 0)) * 100);
            $orderVatCents = (int) round(((float) ($order->vat_amount ?? 0)) * 100);
            $orderCents = (int) round(((float) $order->total) * 100);
            $orderDiscountCents = (int) round(((float) ($order->discount_amount ?? 0)) * 100);

            $subtotalCents += $orderSubtotalCents;
            $serviceChargeCents += $orderServiceChargeCents;
            $vatCents += $orderVatCents;
            $totalSalesCents += $orderCents;
            $discountsCents += $orderDiscountCents;

            $orderDay = $order->paid_at?->copy()->setTimezone($timezone)->toDateString();
            if ($orderDay && isset($dailyBuckets[$orderDay])) {
                $dailyBuckets[$orderDay]['order_count']++;
                $dailyBuckets[$orderDay]['total_sales_cents'] += $orderCents;
                $dailyBuckets[$orderDay]['discounts_cents'] += $orderDiscountCents;
            }

            $orderType = $order->order_type ?? Order::TYPE_DINE_IN;
            if (isset($byOrderType[$orderType])) {
                $byOrderType[$orderType]['count']++;
                $byOrderType[$orderType]['total_cents'] += $orderCents;
            }

            $chargePayments = $order->payments->where('type', Payment::TYPE_CHARGE);
            if ($chargePayments->isNotEmpty()) {
                $countedMethods = [];
                foreach ($chargePayments as $payment) {
                    $method = $payment->payment_method;
                    if (! isset($byPaymentMethod[$method])) {
                        continue;
                    }
                    $byPaymentMethod[$method]['total_cents'] += (int) round(((float) $payment->amount) * 100);
                    if (! isset($countedMethods[$method])) {
                        $byPaymentMethod[$method]['count']++;
                        $countedMethods[$method] = true;
                    }
                }
            } elseif ($order->payment_method && isset($byPaymentMethod[$order->payment_method])) {
                $byPaymentMethod[$order->payment_method]['count']++;
                $byPaymentMethod[$order->payment_method]['total_cents'] += $orderCents;
            }

            foreach ($order->items as $item) {
                $menuItemId = $item->menu_item_id;
                $unitCents = (int) round(((float) $item->unit_price) * 100);
                if (! isset($itemsSold[$menuItemId])) {
                    $itemsSold[$menuItemId] = [
                        'menu_item_id' => $menuItemId,
                        'name' => $item->menuItem?->name ?? 'Unknown Item',
                        'quantity_sold' => 0,
                        'revenue_cents' => 0,
                    ];
                }
                $itemsSold[$menuItemId]['quantity_sold'] += $item->quantity;
                $itemsSold[$menuItemId]['revenue_cents'] += $unitCents * $item->quantity;
            }
        }

        $orderCount = $paidOrders->count();
        $averageOrderCents = $orderCount > 0 ? (int) round($totalSalesCents / $orderCount) : 0;

        $formattedPaymentMethods = [];
        foreach ($byPaymentMethod as $method => $stats) {
            $formattedPaymentMethods[$method] = [
                'count' => $stats['count'],
                'total' => number_format($stats['total_cents'] / 100, 2, '.', ''),
            ];
        }

        $formattedOrderTypes = [];
        foreach ($byOrderType as $type => $stats) {
            $formattedOrderTypes[$type] = [
                'count' => $stats['count'],
                'total' => number_format($stats['total_cents'] / 100, 2, '.', ''),
            ];
        }

        $formattedDailyBreakdown = array_map(
            fn (array $day): array => [
                'date' => $day['date'],
                'order_count' => $day['order_count'],
                'total_sales' => number_format($day['total_sales_cents'] / 100, 2, '.', ''),
                'discounts_total' => number_format($day['discounts_cents'] / 100, 2, '.', ''),
                'refunds_total' => number_format($day['refunds_cents'] / 100, 2, '.', ''),
            ],
            array_values($dailyBuckets)
        );

        $formattedItemsSold = array_map(
            fn (array $row): array => [
                'menu_item_id' => $row['menu_item_id'],
                'name' => $row['name'],
                'quantity_sold' => $row['quantity_sold'],
                'revenue' => number_format($row['revenue_cents'] / 100, 2, '.', ''),
            ],
            array_values($itemsSold)
        );

        usort($formattedItemsSold, fn (array $a, array $b): int => $b['quantity_sold'] <=> $a['quantity_sold']);

        return response()->json([
            'branch_id' => $branchId,
            'date' => $startDate === $endDate ? $startDate : null,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'timezone' => $timezone,
            'summary' => [
                'subtotal_total' => number_format($subtotalCents / 100, 2, '.', ''),
                'service_charge_total' => number_format($serviceChargeCents / 100, 2, '.', ''),
                'vat_total' => number_format($vatCents / 100, 2, '.', ''),
                'total_sales' => number_format($totalSalesCents / 100, 2, '.', ''),
                'discounts_total' => number_format($discountsCents / 100, 2, '.', ''),
                'refunds_total' => number_format($refundsCents / 100, 2, '.', ''),
                'cancellation_refunds_total' => number_format($cancellationRefundsCents / 100, 2, '.', ''),
                'order_count' => $orderCount,
                'average_order_value' => number_format($averageOrderCents / 100, 2, '.', ''),
                'cancelled_orders_count' => $cancelledCount,
                'by_payment_method' => $formattedPaymentMethods,
                'by_order_type' => $formattedOrderTypes,
            ],
            'daily_breakdown' => $formattedDailyBreakdown,
            'items_sold' => $formattedItemsSold,
            'orders' => $paidOrders,
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $branchId = BranchContext::resolveReadBranchId($request, $request->user(), allowAll: true);
        $timezone = (string) config('app.timezone', 'Asia/Manila');
        $today = now($timezone)->toDateString();
        $start = now($timezone)->startOfDay();
        $end = now($timezone)->endOfDay();

        $paidTodayQuery = Order::query()
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('payment_status', Order::PAYMENT_PAID)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('paid_at', [$start, $end]);

        $paidTodayTotals = (clone $paidTodayQuery)->pluck('total');
        $paidOrdersToday = $paidTodayTotals->count();
        $todaySalesCents = 0;
        foreach ($paidTodayTotals as $orderTotal) {
            $todaySalesCents += (int) round(((float) $orderTotal) * 100);
        }

        $unpaidOrdersCount = Order::query()
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('payment_status', Order::PAYMENT_UNPAID)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->count();

        $activeCounts = Order::query()
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->selectRaw('status, COUNT(*) as count')
            ->where('payment_status', Order::PAYMENT_PAID)
            ->whereIn('status', Order::ACTIVE_STATUSES)
            ->groupBy('status')
            ->pluck('count', 'status');

        $ordersByStatus = [
            'unpaid' => $unpaidOrdersCount,
            Order::STATUS_PENDING => (int) ($activeCounts[Order::STATUS_PENDING] ?? 0),
            Order::STATUS_PREPARING => (int) ($activeCounts[Order::STATUS_PREPARING] ?? 0),
            Order::STATUS_READY => (int) ($activeCounts[Order::STATUS_READY] ?? 0),
            Order::STATUS_SERVED => (int) ($activeCounts[Order::STATUS_SERVED] ?? 0),
            'paid_today' => $paidOrdersToday,
        ];

        $activeOrdersCount = $unpaidOrdersCount
            + $ordersByStatus[Order::STATUS_PENDING]
            + $ordersByStatus[Order::STATUS_PREPARING]
            + $ordersByStatus[Order::STATUS_READY]
            + $ordersByStatus[Order::STATUS_SERVED];

        $tableCounts = Table::query()
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $availableTables = (int) ($tableCounts[Table::STATUS_AVAILABLE] ?? 0);
        $occupiedTables = (int) ($tableCounts[Table::STATUS_OCCUPIED] ?? 0);

        $recentOrders = Order::query()
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->with([
                'branch:id,name,code',
                'table',
                'user:id,name,email,role',
            ])
            ->latest('created_at')
            ->limit(10)
            ->get();

        $branchBreakdown = [];
        if ($branchId === null) {
            $branches = Branch::query()->orderByDesc('is_default')->orderBy('id')->get(['id', 'name', 'code', 'is_active', 'is_default']);
            if ($branches->count() > 1) {
                $paidRowsByBranch = Order::query()
                    ->where('payment_status', Order::PAYMENT_PAID)
                    ->where('status', '!=', Order::STATUS_CANCELLED)
                    ->whereBetween('paid_at', [$start, $end])
                    ->get(['branch_id', 'total']);

                $activeByBranch = Order::query()
                    ->whereIn('status', Order::ACTIVE_STATUSES)
                    ->selectRaw('branch_id, COUNT(*) as cnt')
                    ->groupBy('branch_id')
                    ->pluck('cnt', 'branch_id');

                $salesMap = [];
                $countMap = [];
                foreach ($paidRowsByBranch as $row) {
                    $bid = (int) ($row->branch_id ?? 0);
                    $salesMap[$bid] = ($salesMap[$bid] ?? 0) + (int) round(((float) $row->total) * 100);
                    $countMap[$bid] = ($countMap[$bid] ?? 0) + 1;
                }

                foreach ($branches as $b) {
                    $branchBreakdown[] = [
                        'branch_id' => $b->id,
                        'name' => $b->name,
                        'code' => $b->code,
                        'is_active' => (bool) $b->is_active,
                        'today_sales' => number_format(($salesMap[$b->id] ?? 0) / 100, 2, '.', ''),
                        'paid_orders_today' => (int) ($countMap[$b->id] ?? 0),
                        'active_orders_count' => (int) ($activeByBranch[$b->id] ?? 0),
                    ];
                }
            }
        }

        return response()->json([
            'branch_id' => $branchId,
            'date' => $today,
            'timezone' => $timezone,
            'today_sales' => number_format($todaySalesCents / 100, 2, '.', ''),
            'paid_orders_today' => $paidOrdersToday,
            'unpaid_orders_count' => $unpaidOrdersCount,
            'active_orders_count' => $activeOrdersCount,
            'orders_by_status' => $ordersByStatus,
            'tables' => [
                'total' => $availableTables + $occupiedTables,
                'available' => $availableTables,
                'occupied' => $occupiedTables,
            ],
            'recent_orders' => $recentOrders,
            'branch_breakdown' => $branchBreakdown,
        ]);
    }

    public function insights(DailyReportRequest $request, ReportInsightsService $insightsService): JsonResponse
    {
        $branchId = BranchContext::resolveReadBranchId($request, $request->user(), allowAll: true);
        [, , $start, $end, $timezone] = $this->resolveDateRange($request);

        return response()->json($insightsService->buildInsights($start, $end, $timezone, $branchId));
    }

    public function audit(DailyReportRequest $request, ReportInsightsService $insightsService): JsonResponse
    {
        $branchId = BranchContext::resolveReadBranchId($request, $request->user(), allowAll: true);

        if ($request->user()?->role === User::ROLE_CASHIER) {
            // Cashiers handle daily audit for the current operating day in store timezone.
            $timezone = (string) config('app.timezone', 'Asia/Manila');
            $today = now($timezone);
            $start = $today->copy()->startOfDay();
            $end = $today->copy()->endOfDay();
        } else {
            [, , $start, $end] = $this->resolveDateRange($request);
        }

        $type = (string) $request->query('type', 'all');

        return response()->json($insightsService->buildAudit($start, $end, $type, $branchId));
    }

    /**
     * @return array{0: string, 1: string, 2: Carbon, 3: Carbon, 4: string}
     */
    private function resolveDateRange(DailyReportRequest $request): array
    {
        $timezone = (string) config('app.timezone', 'Asia/Manila');
        $validated = $request->validated();

        if (! empty($validated['start_date']) && ! empty($validated['end_date'])) {
            $startDate = (string) $validated['start_date'];
            $endDate = (string) $validated['end_date'];
        } else {
            $singleDate = (string) ($validated['date'] ?? now($timezone)->toDateString());
            $startDate = $singleDate;
            $endDate = $singleDate;
        }

        $start = Carbon::createFromFormat('!Y-m-d', $startDate, $timezone)->startOfDay();
        $end = Carbon::createFromFormat('!Y-m-d', $endDate, $timezone)->endOfDay();

        return [$startDate, $endDate, $start, $end, $timezone];
    }
}
