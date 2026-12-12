<?php

namespace App\Http\Controllers;

use App\Http\Requests\ShiftCloseout\StoreShiftCloseoutRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ShiftCloseout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ShiftCloseoutController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $timezone = (string) config('app.timezone', 'Asia/Manila');
        $requestedDate = $request->query('shift_date', $request->query('date'));
        $shiftDate = is_string($requestedDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedDate)
            ? $requestedDate
            : Carbon::now($timezone)->toDateString();

        $summary = $this->computeShiftSummary($shiftDate, $timezone);

        $closeouts = ShiftCloseout::query()
            ->with('closedByUser:id,name,email,role')
            ->orderByDesc('shift_date')
            ->orderByDesc('closed_at')
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        return response()->json([
            'today_summary' => $summary,
            'closeouts' => $closeouts,
        ]);
    }

    public function store(StoreShiftCloseoutRequest $request): JsonResponse
    {
        $data = $request->validated();
        $timezone = (string) config('app.timezone', 'Asia/Manila');
        $shiftDate = isset($data['shift_date']) && is_string($data['shift_date'])
            ? $data['shift_date']
            : Carbon::now($timezone)->toDateString();

        $summary = $this->computeShiftSummary($shiftDate, $timezone);

        $openingFloat = round((float) $data['opening_float'], 2);
        $actualCash = round((float) $data['actual_cash'], 2);
        $expectedDrawerCash = round($openingFloat + $summary['expected_cash'], 2);
        $cashVariance = round($actualCash - $expectedDrawerCash, 2);

        $closeout = ShiftCloseout::query()->create([
            'shift_date' => $shiftDate,
            'closed_by' => $request->user()->id,
            'opening_float' => $openingFloat,
            'expected_cash' => $summary['expected_cash'],
            'actual_cash' => $actualCash,
            'cash_variance' => $cashVariance,
            'expected_gcash' => $summary['expected_gcash'],
            'expected_card' => $summary['expected_card'],
            'gross_sales' => $summary['gross_sales'],
            'discounts_total' => $summary['discounts_total'],
            'refunds_total' => $summary['refunds_total'],
            'net_sales' => $summary['net_sales'],
            'order_count' => $summary['order_count'],
            'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? trim((string) $data['notes'])
                : null,
            'closed_at' => Carbon::now($timezone),
        ]);

        return response()->json(
            $closeout->fresh('closedByUser:id,name,email,role'),
            Response::HTTP_CREATED
        );
    }

    /**
     * @return array{
     *   shift_date: string,
     *   expected_cash: float,
     *   expected_gcash: float,
     *   expected_card: float,
     *   gross_sales: float,
     *   discounts_total: float,
     *   refunds_total: float,
     *   net_sales: float,
     *   order_count: int
     * }
     */
    private function computeShiftSummary(string $shiftDate, string $timezone): array
    {
        $start = Carbon::createFromFormat('!Y-m-d', $shiftDate, $timezone)->startOfDay();
        $end = $start->copy()->endOfDay();

        $chargesByMethod = Payment::query()
            ->where('type', Payment::TYPE_CHARGE)
            ->whereBetween('paid_at', [$start, $end])
            ->select('payment_method', DB::raw('COALESCE(SUM(amount), 0) as total'))
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method');

        $refundsByMethod = Payment::query()
            ->where('type', Payment::TYPE_REFUND)
            ->whereBetween('paid_at', [$start, $end])
            ->select('payment_method', DB::raw('COALESCE(SUM(amount), 0) as total'))
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method');

        $expectedCash = round((float) ($chargesByMethod['cash'] ?? 0) - (float) ($refundsByMethod['cash'] ?? 0), 2);
        $expectedGcash = round((float) ($chargesByMethod['gcash'] ?? 0) - (float) ($refundsByMethod['gcash'] ?? 0), 2);
        $expectedCard = round((float) ($chargesByMethod['card'] ?? 0) - (float) ($refundsByMethod['card'] ?? 0), 2);

        $totalCharges = round(
            (float) ($chargesByMethod['cash'] ?? 0)
            + (float) ($chargesByMethod['gcash'] ?? 0)
            + (float) ($chargesByMethod['card'] ?? 0),
            2
        );
        $refundsTotal = round(
            (float) ($refundsByMethod['cash'] ?? 0)
            + (float) ($refundsByMethod['gcash'] ?? 0)
            + (float) ($refundsByMethod['card'] ?? 0),
            2
        );

        $orderTotals = Order::query()
            ->where('payment_status', Order::PAYMENT_PAID)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw('COUNT(*) as order_count, COALESCE(SUM(subtotal), 0) as gross_sales, COALESCE(SUM(discount_amount), 0) as discounts_total')
            ->first();

        return [
            'shift_date' => $shiftDate,
            'expected_cash' => $expectedCash,
            'expected_gcash' => $expectedGcash,
            'expected_card' => $expectedCard,
            'gross_sales' => round((float) ($orderTotals->gross_sales ?? 0), 2),
            'discounts_total' => round((float) ($orderTotals->discounts_total ?? 0), 2),
            'refunds_total' => $refundsTotal,
            'net_sales' => round($totalCharges - $refundsTotal, 2),
            'order_count' => (int) ($orderTotals->order_count ?? 0),
        ];
    }
}
