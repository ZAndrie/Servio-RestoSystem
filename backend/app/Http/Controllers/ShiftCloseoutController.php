<?php

namespace App\Http\Controllers;

use App\Http\Requests\ShiftCloseout\StoreShiftCloseoutRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ShiftCloseout;
use App\Models\User;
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

class ShiftCloseoutController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $timezone = (string) config('app.timezone', 'Asia/Manila');
        $isCashier = $request->user()?->role === User::ROLE_CASHIER;
        $branchId = BranchContext::resolveReadBranchId($request, $request->user(), allowAll: ! $isCashier);
        $today = Carbon::now($timezone)->toDateString();

        if ($isCashier) {
            // Cashiers audit the current operating day only.
            $shiftDate = $today;
        } else {
            $requestedDate = $request->query('shift_date', $request->query('date'));
            $shiftDate = ($requestedDate !== null && $requestedDate !== '')
                ? $this->parseStrictShiftDate(trim((string) $requestedDate), $timezone)
                : $today;
        }

        $summaryCents = $this->computeShiftSummaryCents($shiftDate, $timezone, $branchId);

        $closeoutsQuery = ShiftCloseout::query()
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->with([
                'branch:id,name,code',
                'closedByUser:id,name,email,role,is_owner',
            ]);

        if ($isCashier) {
            $closeoutsQuery->where('shift_date', $today);
        }

        $closeouts = $closeoutsQuery
            ->orderByDesc('shift_date')
            ->orderByDesc('closed_at')
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        return response()->json([
            'branch_id' => $branchId,
            'today_summary' => $this->formatSummaryForResponse($summaryCents),
            'closeouts' => $closeouts,
        ]);
    }

    public function store(StoreShiftCloseoutRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $branch = BranchContext::resolveWriteBranch($request, $user);
        $timezone = (string) config('app.timezone', 'Asia/Manila');
        $today = Carbon::now($timezone)->toDateString();
        $shiftDate = $user?->role === User::ROLE_CASHIER
            ? $today
            : (isset($data['shift_date']) && is_string($data['shift_date'])
                ? $this->parseStrictShiftDate(trim($data['shift_date']), $timezone)
                : $today);

        $rawIdempotencyKey = $request->header('Idempotency-Key');
        $idempotencyKey = is_string($rawIdempotencyKey) ? trim($rawIdempotencyKey) : '';
        if ($idempotencyKey !== '' && strlen($idempotencyKey) > 128) {
            throw ValidationException::withMessages([
                'idempotency_key' => ['The Idempotency-Key header may not exceed 128 characters.'],
            ]);
        }

        $createCloseout = function () use ($data, $user, $branch, $shiftDate, $timezone): ShiftCloseout {
            return DB::transaction(function () use ($data, $user, $branch, $shiftDate, $timezone): ShiftCloseout {
                $summaryCents = $this->computeShiftSummaryCents($shiftDate, $timezone, $branch->id);

                $openingFloatCents = (int) round(((float) $data['opening_float']) * 100);
                $actualCashCents = (int) round(((float) $data['actual_cash']) * 100);
                $expectedDrawerCashCents = $openingFloatCents + $summaryCents['expected_cash_cents'];
                $cashVarianceCents = $actualCashCents - $expectedDrawerCashCents;

                $closeout = ShiftCloseout::query()->create([
                    'branch_id' => $branch->id,
                    'shift_date' => $shiftDate,
                    'closed_by' => $user->id,
                    'opening_float' => number_format($openingFloatCents / 100, 2, '.', ''),
                    'expected_cash' => number_format($summaryCents['expected_cash_cents'] / 100, 2, '.', ''),
                    'actual_cash' => number_format($actualCashCents / 100, 2, '.', ''),
                    'cash_variance' => number_format($cashVarianceCents / 100, 2, '.', ''),
                    'expected_gcash' => number_format($summaryCents['expected_gcash_cents'] / 100, 2, '.', ''),
                    'expected_card' => number_format($summaryCents['expected_card_cents'] / 100, 2, '.', ''),
                    'gross_sales' => number_format($summaryCents['gross_sales_cents'] / 100, 2, '.', ''),
                    'discounts_total' => number_format($summaryCents['discounts_total_cents'] / 100, 2, '.', ''),
                    'refunds_total' => number_format($summaryCents['refunds_total_cents'] / 100, 2, '.', ''),
                    'net_sales' => number_format($summaryCents['net_sales_cents'] / 100, 2, '.', ''),
                    'order_count' => $summaryCents['order_count'],
                    'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                        ? trim((string) $data['notes'])
                        : null,
                    'closed_at' => Carbon::now($timezone),
                ]);

                return $closeout->fresh(['branch:id,name,code', 'closedByUser:id,name,email,role,is_owner']);
            });
        };

        if ($idempotencyKey !== '') {
            $cacheKey = 'servio:idempotency:shift-closeout:'.$user->id.':'.$branch->id.':'.hash('sha256', $idempotencyKey);
            $lock = Cache::lock($cacheKey.':lock', 10);

            try {
                return $lock->block(5, function () use ($cacheKey, $createCloseout): JsonResponse {
                    $existingId = Cache::get($cacheKey);
                    if (is_numeric($existingId)) {
                        $existing = ShiftCloseout::query()
                            ->with(['branch:id,name,code', 'closedByUser:id,name,email,role,is_owner'])
                            ->find((int) $existingId);
                        if ($existing !== null) {
                            return response()->json($existing, Response::HTTP_OK)
                                ->header('X-Idempotent-Replay', 'true');
                        }
                    }

                    $closeout = $createCloseout();
                    Cache::put($cacheKey, $closeout->id, now()->addMinutes(10));

                    return response()->json($closeout, Response::HTTP_CREATED)
                        ->header('X-Idempotent-Replay', 'false');
                });
            } catch (LockTimeoutException) {
                return response()->json([
                    'message' => 'A matching shift closeout request is already being processed. Please wait a moment and retry.',
                ], Response::HTTP_CONFLICT);
            }
        }

        return response()->json($createCloseout(), Response::HTTP_CREATED);
    }

    private function parseStrictShiftDate(string $dateString, string $timezone): string
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateString)) {
            throw ValidationException::withMessages([
                'shift_date' => ['The shift_date must be in YYYY-MM-DD format.'],
            ]);
        }

        try {
            $parsed = Carbon::createFromFormat('!Y-m-d', $dateString, $timezone);
            if (! $parsed || $parsed->format('Y-m-d') !== $dateString) {
                throw new \InvalidArgumentException('Invalid calendar date.');
            }
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'shift_date' => ['The shift_date is not a valid calendar date.'],
            ]);
        }

        return $parsed->toDateString();
    }

    /**
     * @return array{
     *   shift_date: string,
     *   expected_cash_cents: int,
     *   expected_gcash_cents: int,
     *   expected_card_cents: int,
     *   gross_sales_cents: int,
     *   discounts_total_cents: int,
     *   refunds_total_cents: int,
     *   net_sales_cents: int,
     *   order_count: int
     * }
     */
    private function computeShiftSummaryCents(string $shiftDate, string $timezone, ?int $branchId = null): array
    {
        $start = Carbon::createFromFormat('!Y-m-d', $shiftDate, $timezone)->startOfDay();
        $end = $start->copy()->endOfDay();

        $payments = Payment::query()
            ->whereBetween('paid_at', [$start, $end])
            ->when($branchId !== null, fn ($q) => $q->whereHas('order', fn ($oq) => $oq->where('branch_id', $branchId)))
            ->get(['type', 'payment_method', 'amount']);

        $chargesCents = ['cash' => 0, 'gcash' => 0, 'card' => 0];
        $refundsCents = ['cash' => 0, 'gcash' => 0, 'card' => 0];

        foreach ($payments as $payment) {
            $method = (string) $payment->payment_method;
            if (! array_key_exists($method, $chargesCents)) {
                continue;
            }
            $amountCents = (int) round(((float) $payment->amount) * 100);
            if ($payment->type === Payment::TYPE_REFUND) {
                $refundsCents[$method] += $amountCents;
            } else {
                $chargesCents[$method] += $amountCents;
            }
        }

        $expectedCashCents = $chargesCents['cash'] - $refundsCents['cash'];
        $expectedGcashCents = $chargesCents['gcash'] - $refundsCents['gcash'];
        $expectedCardCents = $chargesCents['card'] - $refundsCents['card'];

        $totalChargesCents = $chargesCents['cash'] + $chargesCents['gcash'] + $chargesCents['card'];
        $totalRefundsCents = $refundsCents['cash'] + $refundsCents['gcash'] + $refundsCents['card'];

        $paidOrders = Order::query()
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('payment_status', Order::PAYMENT_PAID)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('paid_at', [$start, $end])
            ->get(['subtotal', 'discount_amount']);

        $grossSalesCents = 0;
        $discountsTotalCents = 0;
        foreach ($paidOrders as $order) {
            $grossSalesCents += (int) round(((float) ($order->subtotal ?? 0)) * 100);
            $discountsTotalCents += (int) round(((float) ($order->discount_amount ?? 0)) * 100);
        }

        return [
            'shift_date' => $shiftDate,
            'expected_cash_cents' => $expectedCashCents,
            'expected_gcash_cents' => $expectedGcashCents,
            'expected_card_cents' => $expectedCardCents,
            'gross_sales_cents' => $grossSalesCents,
            'discounts_total_cents' => $discountsTotalCents,
            'refunds_total_cents' => $totalRefundsCents,
            'net_sales_cents' => $totalChargesCents - $totalRefundsCents,
            'order_count' => $paidOrders->count(),
        ];
    }

    /**
     * @param  array{
     *   shift_date: string,
     *   expected_cash_cents: int,
     *   expected_gcash_cents: int,
     *   expected_card_cents: int,
     *   gross_sales_cents: int,
     *   discounts_total_cents: int,
     *   refunds_total_cents: int,
     *   net_sales_cents: int,
     *   order_count: int
     * }  $summaryCents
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
    private function formatSummaryForResponse(array $summaryCents): array
    {
        return [
            'shift_date' => $summaryCents['shift_date'],
            'expected_cash' => round($summaryCents['expected_cash_cents'] / 100, 2),
            'expected_gcash' => round($summaryCents['expected_gcash_cents'] / 100, 2),
            'expected_card' => round($summaryCents['expected_card_cents'] / 100, 2),
            'gross_sales' => round($summaryCents['gross_sales_cents'] / 100, 2),
            'discounts_total' => round($summaryCents['discounts_total_cents'] / 100, 2),
            'refunds_total' => round($summaryCents['refunds_total_cents'] / 100, 2),
            'net_sales' => round($summaryCents['net_sales_cents'] / 100, 2),
            'order_count' => $summaryCents['order_count'],
        ];
    }
}
