<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TakeoutDiscountsPaymentsAndLogsTest extends TestCase
{
    use RefreshDatabase;

    public function test_takeout_order_bir_senior_pwd_and_promo_discounts_work_end_to_end(): void
    {
        $cashier = User::factory()->cashier()->create(['name' => 'Paolo Mendoza']);
        $kitchen = User::factory()->kitchen()->create(['name' => 'Ramon Cruz']);
        $category = Category::query()->create(['name' => 'Dishes', 'slug' => 'dishes']);
        $meal = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Special Meal',
            'price' => 112.00,
            'is_available' => true,
        ]);

        Sanctum::actingAs($cashier);

        // Takeout order with Senior Citizen 20% VAT-exempt discount (112 -> 100 VAT-exempt -> 20 discount -> 80 total)
        $createResponse = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'customer_name' => 'Juan Dela Cruz',
            'discount_type' => Order::DISCOUNT_SENIOR,
            'items' => [
                ['menu_item_id' => $meal->id, 'quantity' => 1],
            ],
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('order_type', Order::TYPE_TAKEOUT)
            ->assertJsonPath('table_id', null)
            ->assertJsonPath('table_number', 'Takeout')
            ->assertJsonPath('customer_name', 'Juan Dela Cruz')
            ->assertJsonPath('subtotal', '112.00')
            ->assertJsonPath('discount_type', Order::DISCOUNT_SENIOR)
            ->assertJsonPath('discount_amount', '20.00')
            ->assertJsonPath('vat_amount', '0.00')
            ->assertJsonPath('total', '80.00');

        $orderId = $createResponse->json('id');

        // Filter orders by order_type=takeout
        $this->getJson('/api/orders?order_type=takeout')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $orderId);

        // Pay takeout order via exact GCash with reference number
        $this->postJson("/api/orders/{$orderId}/pay", [
            'payment_method' => Order::PAYMENT_GCASH,
            'amount_paid' => 80.00,
            'reference_no' => 'GCASH-882190',
        ])->assertOk()
            ->assertJsonPath('payment_status', Order::PAYMENT_PAID)
            ->assertJsonPath('payments.0.reference_no', 'GCASH-882190');

        // Kitchen advances pending -> preparing -> ready; Cashier advances served -> paid without a table
        Sanctum::actingAs($kitchen);
        $this->patchJson("/api/orders/{$orderId}/status", ['status' => Order::STATUS_PREPARING])->assertOk();
        $this->patchJson("/api/orders/{$orderId}/status", ['status' => Order::STATUS_READY])->assertOk();

        Sanctum::actingAs($cashier);
        $this->patchJson("/api/orders/{$orderId}/status", ['status' => Order::STATUS_SERVED])->assertOk();
        $this->patchJson("/api/orders/{$orderId}/status", ['status' => Order::STATUS_PAID])->assertOk();

        // Status log trail recorded every stage + KDS timing metrics returned
        $logsResponse = $this->getJson("/api/orders/{$orderId}/logs")->assertOk();
        $logsResponse->assertJsonStructure([
            'order_id',
            'order_ref',
            'metrics' => ['kitchen_wait_seconds', 'prep_seconds', 'total_cycle_seconds'],
            'logs',
        ]);

        $statuses = collect($logsResponse->json('logs'))->pluck('to_status')->all();
        $this->assertSame([
            Order::STATUS_PENDING,   // created
            Order::STATUS_PENDING,   // payment settled
            Order::STATUS_PREPARING,
            Order::STATUS_READY,
            Order::STATUS_SERVED,
            Order::STATUS_PAID,
        ], $statuses);

        // Promo discount cannot exceed subtotal
        $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'discount_type' => Order::DISCOUNT_PROMO,
            'discount_amount' => 200.00,
            'items' => [['menu_item_id' => $meal->id, 'quantity' => 1]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('discount_amount');

        // Valid promo discount computes VAT-inclusive net total
        $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'discount_type' => Order::DISCOUNT_PROMO,
            'discount_amount' => 12.00,
            'items' => [['menu_item_id' => $meal->id, 'quantity' => 1]],
        ])->assertCreated()
            ->assertJsonPath('subtotal', '112.00')
            ->assertJsonPath('discount_amount', '12.00')
            ->assertJsonPath('total', '100.00');
    }

    public function test_split_payments_admin_refunds_cancellation_refunds_and_daily_report_breakdown(): void
    {
        $cashier = User::factory()->cashier()->create();
        $admin = User::factory()->admin()->create();
        $category = Category::query()->create(['name' => 'Dishes', 'slug' => 'dishes']);
        $dish = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Pork Sisig',
            'price' => 210.00,
            'is_available' => true,
        ]);
        $table = Table::query()->create([
            'table_number' => 'T-11',
            'capacity' => 4,
            'status' => Table::STATUS_AVAILABLE,
        ]);

        Sanctum::actingAs($cashier);

        // Create 420.00 dine-in order
        $orderId = $this->postJson('/api/orders', [
            'table_id' => $table->id,
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 2]],
        ])->assertCreated()
            ->assertJsonPath('total', '420.00')
            ->json('id');

        // Split payment where digital leg exceeds order total is rejected
        $this->postJson("/api/orders/{$orderId}/pay", [
            'payments' => [
                ['payment_method' => Order::PAYMENT_GCASH, 'amount_paid' => 450.00],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('amount_paid');

        // Split payment: GCash 200.00 + Cash 300.00 -> applied 200.00 + 220.00, change 80.00
        $payResponse = $this->postJson("/api/orders/{$orderId}/pay", [
            'payments' => [
                ['payment_method' => Order::PAYMENT_GCASH, 'amount_paid' => 200.00, 'reference_no' => 'GC-SPLIT-01'],
                ['payment_method' => Order::PAYMENT_CASH, 'amount_paid' => 300.00],
            ],
        ]);

        $payResponse->assertOk()
            ->assertJsonPath('payment_status', Order::PAYMENT_PAID)
            ->assertJsonPath('amount_paid', '500.00')
            ->assertJsonPath('change_amount', '80.00')
            ->assertJsonCount(2, 'payments');

        // Verify payment ledger summary
        $this->getJson("/api/orders/{$orderId}/payments")
            ->assertOk()
            ->assertJsonPath('charged_total', '420.00')
            ->assertJsonPath('refunded_total', '0.00')
            ->assertJsonPath('net_paid', '420.00');

        // Cashier cannot issue refunds (403)
        $this->postJson("/api/orders/{$orderId}/refund", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount' => 100.00,
            'reason' => 'Missing side dish',
        ])->assertForbidden();

        // Admin issues partial refund of 100.00
        Sanctum::actingAs($admin);
        $this->postJson("/api/orders/{$orderId}/refund", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount' => 100.00,
            'reason' => 'Item served cold',
        ])->assertCreated()
            ->assertJsonPath('type', Payment::TYPE_REFUND)
            ->assertJsonPath('amount', '100.00');

        // Cannot refund more than remaining 320.00 balance
        $this->postJson("/api/orders/{$orderId}/refund", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount' => 320.01,
            'reason' => 'Over-refund attempt',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('amount');

        // Daily report attributes split legs accurately across GCash (200) and Cash (220), plus refunds (100)
        $today = now(config('app.timezone', 'Asia/Manila'))->toDateString();
        $this->getJson("/api/reports/daily?date={$today}")
            ->assertOk()
            ->assertJsonPath('summary.total_sales', '420.00')
            ->assertJsonPath('summary.refunds_total', '100.00')
            ->assertJsonPath('summary.by_payment_method.gcash.count', 1)
            ->assertJsonPath('summary.by_payment_method.gcash.total', '200.00')
            ->assertJsonPath('summary.by_payment_method.cash.count', 1)
            ->assertJsonPath('summary.by_payment_method.cash.total', '220.00')
            ->assertJsonPath('summary.by_order_type.dine_in.count', 1)
            ->assertJsonPath('summary.by_order_type.dine_in.total', '420.00');

        // Cancelling the paid order automatically refunds the remaining 320.00 in the payments ledger
        $this->postJson("/api/orders/{$orderId}/cancel", [
            'reason' => 'Guest cancelled order',
        ])->assertOk();

        $this->getJson("/api/orders/{$orderId}/payments")
            ->assertOk()
            ->assertJsonPath('charged_total', '420.00')
            ->assertJsonPath('refunded_total', '420.00')
            ->assertJsonPath('net_paid', '0.00');
    }

    public function test_cross_method_partial_refund_and_cancel_never_over_refunds_or_double_deducts_report(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::query()->create(['name' => 'Dishes', 'slug' => 'dishes']);
        $dish = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Crispy Pata',
            'price' => 500.00,
            'is_available' => true,
        ]);

        Sanctum::actingAs($admin);

        // Order A: 500.00 paid via GCash, kept active/completed
        $keptId = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 1]],
        ])->assertCreated()->json('id');

        $this->postJson("/api/orders/{$keptId}/pay", [
            'payment_method' => Order::PAYMENT_GCASH,
            'amount_paid' => 500.00,
        ])->assertOk();

        // Order B: 500.00 paid via GCash, partially refunded 200.00 in CASH, then cancelled
        $cancelledId = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 1]],
        ])->assertCreated()->json('id');

        // Sub-centavo split payment leg is rejected
        $this->postJson("/api/orders/{$cancelledId}/pay", [
            'payments' => [
                ['payment_method' => Order::PAYMENT_GCASH, 'amount_paid' => 0.001],
                ['payment_method' => Order::PAYMENT_CASH, 'amount_paid' => 500.00],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('payments.0.amount_paid');

        $this->postJson("/api/orders/{$cancelledId}/pay", [
            'payment_method' => Order::PAYMENT_GCASH,
            'amount_paid' => 500.00,
        ])->assertOk();

        // Sub-centavo refund is rejected
        $this->postJson("/api/orders/{$cancelledId}/refund", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount' => 0.001,
            'reason' => 'Sub-centavo attempt',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('amount');

        // Cross-method partial refund: 200.00 cash against 500.00 gcash order
        $this->postJson("/api/orders/{$cancelledId}/refund", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount' => 200.00,
            'reason' => 'Partial cash adjustment',
        ])->assertCreated();

        // Cancelling Order B must refund only the remaining 300.00 (total refunded = 500.00, never 700.00)
        $this->postJson("/api/orders/{$cancelledId}/cancel", [
            'reason' => 'Guest cancelled after adjustment',
        ])->assertOk();

        $this->getJson("/api/orders/{$cancelledId}/payments")
            ->assertOk()
            ->assertJsonPath('charged_total', '500.00')
            ->assertJsonPath('refunded_total', '500.00')
            ->assertJsonPath('net_paid', '0.00');

        // Daily sales report excludes Order B from total_sales AND does not double-deduct its refunds in refunds_total
        $today = now(config('app.timezone', 'Asia/Manila'))->toDateString();
        $this->getJson("/api/reports/daily?date={$today}")
            ->assertOk()
            ->assertJsonPath('summary.total_sales', '500.00')
            ->assertJsonPath('summary.refunds_total', '0.00')
            ->assertJsonPath('summary.cancellation_refunds_total', '500.00')
            ->assertJsonPath('summary.cancelled_orders_count', 1);
    }
}
