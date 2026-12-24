<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Promo;
use App\Models\StoreSetting;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminSuiteOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function createVerifiedUser(string $role, string $email): User
    {
        return User::factory()->create([
            'role' => $role,
            'email' => $email,
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }

    public function test_store_settings_can_be_viewed_updated_and_affect_order_pricing_and_vat(): void
    {
        $admin = $this->createVerifiedUser(User::ROLE_ADMIN, 'owner@servio.test');
        $hostess = $this->createVerifiedUser(User::ROLE_HOSTESS, 'hostess@servio.test');
        $category = Category::query()->create(['name' => 'Mains', 'slug' => 'mains']);
        $dish = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Beef Tapa',
            'price' => '500.00',
            'is_available' => true,
        ]);
        $table = Table::query()->create([
            'table_number' => 'T-01',
            'capacity' => 4,
            'status' => Table::STATUS_AVAILABLE,
        ]);

        // Public GET /api/settings exposes sane defaults
        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('restaurant_name', 'Servio Kitchen')
            ->assertJsonPath('vat_enabled', true)
            ->assertJsonPath('receipt_print_mode', StoreSetting::PRINT_MODE_BROWSER)
            ->assertJsonPath('auto_print_receipt', false);

        // Non-admin blocked from updating store settings
        Sanctum::actingAs($hostess);
        $this->putJson('/api/settings', [
            'restaurant_name' => 'Hacked Bistro',
            'receipt_footer' => 'Hi',
            'vat_enabled' => true,
            'service_charge_rate' => 5,
        ])->assertForbidden();

        // Admin updates store profile, Non-VAT, 10% dine-in service charge, and receipt printing mode
        Sanctum::actingAs($admin);
        $this->putJson('/api/settings', [
            'restaurant_name' => 'Manila Grill House',
            'tagline' => 'Charcoal Classics',
            'branch_address' => '123 Makati Ave',
            'contact_phone' => '02-8888-9999',
            'tin' => '009-111-222-000',
            'receipt_footer' => 'Maraming salamat po!',
            'vat_enabled' => false,
            'service_charge_rate' => 10,
            'receipt_print_mode' => StoreSetting::PRINT_MODE_THERMAL,
            'auto_print_receipt' => true,
        ])
            ->assertOk()
            ->assertJsonPath('restaurant_name', 'Manila Grill House')
            ->assertJsonPath('vat_enabled', false)
            ->assertJsonPath('receipt_print_mode', StoreSetting::PRINT_MODE_THERMAL)
            ->assertJsonPath('auto_print_receipt', true);

        // Invalid receipt_print_mode is rejected cleanly
        $this->putJson('/api/settings', [
            'restaurant_name' => 'Manila Grill House',
            'receipt_footer' => 'Maraming salamat po!',
            'vat_enabled' => false,
            'service_charge_rate' => 10,
            'receipt_print_mode' => 'invalid_mode',
        ])->assertUnprocessable()->assertJsonValidationErrors(['receipt_print_mode']);

        // Dine-in order includes 10% service charge & 0 VAT
        $dineInRes = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_DINE_IN,
            'table_id' => $table->id,
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 1]],
        ])->assertCreated();

        $dineInRes->assertJsonPath('subtotal', '500.00')
            ->assertJsonPath('vat_amount', '0.00')
            ->assertJsonPath('service_charge', '50.00')
            ->assertJsonPath('total', '550.00');

        // Takeout order excludes dine-in service charge
        $takeoutRes = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'customer_name' => 'Takeout Guest',
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 1]],
        ])->assertCreated();

        $takeoutRes->assertJsonPath('subtotal', '500.00')
            ->assertJsonPath('vat_amount', '0.00')
            ->assertJsonPath('service_charge', '0.00')
            ->assertJsonPath('total', '500.00');
    }

    public function test_preset_promos_crud_rbac_and_toggle(): void
    {
        $admin = $this->createVerifiedUser(User::ROLE_ADMIN, 'admin@promos.test');
        $cashier = $this->createVerifiedUser(User::ROLE_CASHIER, 'cashier@promos.test');
        $kitchen = $this->createVerifiedUser(User::ROLE_KITCHEN, 'kitchen@promos.test');

        Sanctum::actingAs($admin);

        $this->postJson('/api/promos', [
            'name' => 'Invalid Pct',
            'discount_type' => Promo::TYPE_PERCENT,
            'value' => 120,
        ])->assertUnprocessable();

        $activePromo = $this->postJson('/api/promos', [
            'name' => 'Lunch 10%',
            'discount_type' => Promo::TYPE_PERCENT,
            'value' => 10,
            'min_order_amount' => 300,
            'is_active' => true,
        ])->assertCreated()->json();

        $pausedPromo = $this->postJson('/api/promos', [
            'name' => 'VIP 100',
            'discount_type' => Promo::TYPE_FIXED,
            'value' => 100,
            'min_order_amount' => 0,
            'is_active' => false,
        ])->assertCreated()->json();

        // Admin sees both active and paused promos
        $this->getJson('/api/promos')
            ->assertOk()
            ->assertJsonCount(2);

        // Cashier sees only active promos and cannot mutate
        Sanctum::actingAs($cashier);
        $this->getJson('/api/promos')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Lunch 10%');

        $this->postJson('/api/promos', [
            'name' => 'Cashier Promo',
            'discount_type' => Promo::TYPE_FIXED,
            'value' => 20,
        ])->assertForbidden();

        // Kitchen cannot access promos
        Sanctum::actingAs($kitchen);
        $this->getJson('/api/promos')->assertForbidden();

        // Admin toggles and deletes
        Sanctum::actingAs($admin);
        $this->patchJson("/api/promos/{$pausedPromo['id']}/toggle")
            ->assertOk()
            ->assertJsonPath('is_active', true);

        $this->putJson("/api/promos/{$activePromo['id']}", [
            'name' => 'Lunch 15%',
            'value' => 15,
        ])->assertOk()->assertJsonPath('name', 'Lunch 15%');

        $this->deleteJson("/api/promos/{$pausedPromo['id']}")->assertOk();
        $this->assertDatabaseMissing('promos', ['id' => $pausedPromo['id']]);
    }

    public function test_daily_stock_enforces_limit_auto_marks_sold_out_on_pay_and_restores_on_paid_cancel(): void
    {
        $admin = $this->createVerifiedUser(User::ROLE_ADMIN, 'admin@stock.test');
        $cashier = $this->createVerifiedUser(User::ROLE_CASHIER, 'cashier@stock.test');
        $category = Category::query()->create(['name' => 'Specials', 'slug' => 'specials']);
        $dish = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Lechon Kawali',
            'price' => '320.00',
            'is_available' => true,
        ]);

        Sanctum::actingAs($admin);
        $this->patchJson("/api/menu-items/{$dish->id}/stock", [
            'daily_stock' => 3,
            'low_stock_threshold' => 2,
        ])
            ->assertOk()
            ->assertJsonPath('daily_stock', 3)
            ->assertJsonPath('low_stock_threshold', 2);

        // Ordering more than available stock returns 422
        $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'customer_name' => 'Over Order',
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 4]],
        ])->assertUnprocessable();

        // Ordering exact remaining stock (3) & paying decrements to 0 and flips is_available=false
        $orderId = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'customer_name' => 'Last Batch',
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 3]],
        ])->assertCreated()->json('id');

        Sanctum::actingAs($cashier);
        $this->postJson("/api/orders/{$orderId}/pay", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount_paid' => 960,
        ])->assertOk();

        $dish->refresh();
        $this->assertSame(0, $dish->daily_stock);
        $this->assertFalse($dish->is_available);

        // Cancelling the paid order refunds & restores stock back to 3 + re-enables dish
        Sanctum::actingAs($admin);
        $this->postJson("/api/orders/{$orderId}/cancel", [
            'reason' => 'Guest cancelled after payment',
        ])->assertOk();

        $dish->refresh();
        $this->assertSame(3, $dish->daily_stock);
        $this->assertTrue($dish->is_available);
    }

    public function test_orders_archive_supports_search_by_ref_customer_table_and_payment_reference(): void
    {
        $admin = $this->createVerifiedUser(User::ROLE_ADMIN, 'admin@archive.test');
        $category = Category::query()->create(['name' => 'Grill', 'slug' => 'grill']);
        $dish = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Chicken Inasal',
            'price' => '250.00',
            'is_available' => true,
        ]);

        Sanctum::actingAs($admin);
        $orderOne = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'customer_name' => 'Maria Clara',
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 2]],
        ])->assertCreated()->json();

        $this->postJson("/api/orders/{$orderOne['id']}/pay", [
            'payment_method' => Order::PAYMENT_GCASH,
            'amount_paid' => 500,
            'reference_no' => 'GCASH-889911',
        ])->assertOk();

        $orderTwo = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'customer_name' => 'Crisostomo Ibarra',
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 1]],
        ])->assertCreated()->json();

        $today = Carbon::now('Asia/Manila')->toDateString();

        $this->getJson('/api/orders?search=GCASH-889911')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $orderOne['id']);

        $this->getJson("/api/orders?search=Ibarra&start_date={$today}&end_date={$today}")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $orderTwo['id']);
    }

    public function test_shift_closeouts_calculate_drawer_variance_and_enforce_admin_rbac(): void
    {
        $admin = $this->createVerifiedUser(User::ROLE_ADMIN, 'admin@shift.test');
        $cashier = $this->createVerifiedUser(User::ROLE_CASHIER, 'cashier@shift.test');
        $hostess = $this->createVerifiedUser(User::ROLE_HOSTESS, 'hostess@shift.test');
        $category = Category::query()->create(['name' => 'Drinks', 'slug' => 'drinks']);
        $drink = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Iced Tea',
            'price' => '100.00',
            'is_available' => true,
        ]);

        // Hostess cannot access shift closeouts; Cashier CAN access daily shift closeouts
        Sanctum::actingAs($hostess);
        $this->getJson('/api/shift-closeouts')->assertForbidden();

        Sanctum::actingAs($cashier);
        $this->getJson('/api/shift-closeouts')->assertOk();

        // Settle Cash 500 + GCash 300 + Card 200 across orders
        $oCash = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'items' => [['menu_item_id' => $drink->id, 'quantity' => 5]],
        ])->assertCreated()->json('id');
        $this->postJson("/api/orders/{$oCash}/pay", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount_paid' => 500,
        ])->assertOk();

        $oDigital = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'items' => [['menu_item_id' => $drink->id, 'quantity' => 5]],
        ])->assertCreated()->json('id');
        $this->postJson("/api/orders/{$oDigital}/pay", [
            'payments' => [
                ['payment_method' => Order::PAYMENT_GCASH, 'amount_paid' => 300, 'reference_no' => 'G-100'],
                ['payment_method' => Order::PAYMENT_CARD, 'amount_paid' => 200, 'reference_no' => 'C-200'],
            ],
        ])->assertOk();

        Sanctum::actingAs($admin);
        // Issue ₱50 cash refund on first order
        $this->postJson("/api/orders/{$oCash}/refund", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount' => 50,
            'reason' => 'Missing drink item',
        ])->assertCreated();

        $today = Carbon::now('Asia/Manila')->toDateString();

        $this->getJson("/api/shift-closeouts?shift_date={$today}")
            ->assertOk()
            ->assertJsonPath('today_summary.expected_cash', 450)
            ->assertJsonPath('today_summary.expected_gcash', 300)
            ->assertJsonPath('today_summary.expected_card', 200)
            ->assertJsonPath('today_summary.refunds_total', 50)
            ->assertJsonPath('today_summary.net_sales', 950)
            ->assertJsonPath('today_summary.order_count', 2);

        // Actual counted cash ₱1,430 against float 1,000 + expected cash 450 = ₱-20 short variance
        $this->postJson('/api/shift-closeouts', [
            'shift_date' => $today,
            'opening_float' => 1000,
            'actual_cash' => 1430,
            'notes' => 'Short ₱20 on coin roll',
        ])
            ->assertCreated()
            ->assertJsonPath('cash_variance', '-20.00')
            ->assertJsonPath('closed_by_user.id', $admin->id);
    }

    public function test_report_insights_and_audit_log_return_metrics_and_events(): void
    {
        $admin = $this->createVerifiedUser(User::ROLE_ADMIN, 'admin@insights.test');
        $hostess = $this->createVerifiedUser(User::ROLE_HOSTESS, 'hostess@insights.test');
        $kitchen = $this->createVerifiedUser(User::ROLE_KITCHEN, 'kitchen@insights.test');

        $category = Category::query()->create(['name' => 'Soups', 'slug' => 'soups']);
        $soup = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Sinigang',
            'price' => '350.00',
            'is_available' => true,
        ]);

        // Non-admin blocked
        Sanctum::actingAs($hostess);
        $this->getJson('/api/reports/insights')->assertForbidden();
        $this->getJson('/api/reports/audit')->assertForbidden();

        // Create and pay order as hostess
        $orderId = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'customer_name' => 'Insights Guest',
            'items' => [['menu_item_id' => $soup->id, 'quantity' => 1]],
        ])->assertCreated()->json('id');

        Sanctum::actingAs($admin);
        $this->postJson("/api/orders/{$orderId}/pay", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount_paid' => 350,
        ])->assertOk();

        // Simulate kitchen transitions with realistic gaps from paid_at
        $order = Order::query()->findOrFail($orderId);
        $paidAt = Carbon::parse($order->paid_at);
        $order->recordStatusLog(Order::STATUS_PENDING, Order::STATUS_PREPARING, $kitchen->id, null, $paidAt->copy()->addSeconds(30));
        $order->recordStatusLog(Order::STATUS_PREPARING, Order::STATUS_READY, $kitchen->id, null, $paidAt->copy()->addSeconds(150));
        $order->recordStatusLog(Order::STATUS_READY, Order::STATUS_SERVED, $hostess->id, null, $paidAt->copy()->addSeconds(210));

        // Issue a partial refund and create+cancel another order
        $this->postJson("/api/orders/{$orderId}/refund", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount' => 50,
            'reason' => 'Late soup',
        ])->assertCreated();

        $cancelId = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'items' => [['menu_item_id' => $soup->id, 'quantity' => 1]],
        ])->assertCreated()->json('id');

        $this->postJson("/api/orders/{$cancelId}/cancel", [
            'reason' => 'Guest changed mind',
        ])->assertOk();

        $today = Carbon::now('Asia/Manila')->toDateString();

        $insights = $this->getJson("/api/reports/insights?start_date={$today}&end_date={$today}")
            ->assertOk();

        $insights->assertJsonCount(24, 'hourly_breakdown')
            ->assertJsonPath('kitchen_metrics.sample_count', 1)
            ->assertJsonPath('kitchen_metrics.avg_wait_seconds', 30)
            ->assertJsonPath('kitchen_metrics.avg_prep_seconds', 120)
            ->assertJsonPath('kitchen_metrics.avg_total_seconds', 210);

        $auditAll = $this->getJson("/api/reports/audit?start_date={$today}&end_date={$today}&type=all")
            ->assertOk();

        $auditAll->assertJsonPath('summary.refund_count', 1)
            ->assertJsonPath('summary.cancellation_count', 1)
            ->assertJsonCount(2, 'events');

        $this->getJson("/api/reports/audit?start_date={$today}&end_date={$today}&type=refunds")
            ->assertOk()
            ->assertJsonCount(1, 'events')
            ->assertJsonPath('events.0.type', 'refund');
    }

    public function test_pay_blocks_sold_out_untracked_dish_and_add_items_enforces_cumulative_daily_stock(): void
    {
        $admin = $this->createVerifiedUser(User::ROLE_ADMIN, 'admin@stockguard.test');
        $cashier = $this->createVerifiedUser(User::ROLE_CASHIER, 'cashier@stockguard.test');
        $category = Category::query()->create(['name' => 'Mains', 'slug' => 'mains-guard']);

        $untrackedDish = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Kare-Kare',
            'price' => '300.00',
            'is_available' => true,
            'daily_stock' => null,
        ]);

        $limitedDish = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Crispy Pata',
            'price' => '650.00',
            'is_available' => true,
            'daily_stock' => 3,
        ]);

        Sanctum::actingAs($cashier);
        $draftUntrackedId = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'items' => [['menu_item_id' => $untrackedDish->id, 'quantity' => 1]],
        ])->assertCreated()->json('id');

        // Admin marks untracked dish Sold Out before cashier settles payment
        Sanctum::actingAs($admin);
        $this->patchJson("/api/menu-items/{$untrackedDish->id}/availability", [
            'is_available' => false,
        ])->assertOk();

        Sanctum::actingAs($cashier);
        $this->postJson("/api/orders/{$draftUntrackedId}/pay", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount_paid' => 300,
        ])->assertUnprocessable()->assertJsonValidationErrors(['items']);

        // Cumulative daily_stock check in addItems (existing 2 + adding 2 = 4 > 3 must fail)
        $draftLimitedId = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'items' => [['menu_item_id' => $limitedDish->id, 'quantity' => 2]],
        ])->assertCreated()->json('id');

        $this->postJson("/api/orders/{$draftLimitedId}/add-items", [
            'items' => [['menu_item_id' => $limitedDish->id, 'quantity' => 2]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['items']);

        // Adding 1 more (total 3 across 2 lines) succeeds and paying drops stock to 0
        $this->postJson("/api/orders/{$draftLimitedId}/add-items", [
            'items' => [['menu_item_id' => $limitedDish->id, 'quantity' => 1, 'notes' => 'Extra sauce']],
        ])->assertOk();

        $this->postJson("/api/orders/{$draftLimitedId}/pay", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount_paid' => 1950,
        ])->assertOk();

        $limitedDish->refresh();
        $this->assertSame(0, $limitedDish->daily_stock);
        $this->assertFalse($limitedDish->is_available);

        // Cannot toggle is_available=true while daily_stock is 0
        Sanctum::actingAs($admin);
        $this->patchJson("/api/menu-items/{$limitedDish->id}/availability", [
            'is_available' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors(['is_available']);

        // Cancelling the multi-line paid order restores all 3 portions cleanly
        $this->postJson("/api/orders/{$draftLimitedId}/cancel", [
            'reason' => 'Kitchen equipment issue',
        ])->assertOk();

        $limitedDish->refresh();
        $this->assertSame(3, $limitedDish->daily_stock);
        $this->assertTrue($limitedDish->is_available);
    }

    public function test_orders_index_validates_date_ranges_and_escapes_search_wildcards(): void
    {
        $admin = $this->createVerifiedUser(User::ROLE_ADMIN, 'admin@filterguard.test');
        $category = Category::query()->create(['name' => 'Sides', 'slug' => 'sides-guard']);
        $dish = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Garlic Rice',
            'price' => '60.00',
            'is_available' => true,
        ]);

        Sanctum::actingAs($admin);
        $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'customer_name' => 'Juan Dela Cruz',
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 1]],
        ])->assertCreated();

        // Reject incomplete, invalid calendar, and inverted date ranges
        $this->getJson('/api/orders?start_date=2026-12-13')->assertUnprocessable();
        $this->getJson('/api/orders?start_date=2026-02-31&end_date=2026-03-01')->assertUnprocessable();
        $this->getJson('/api/orders?start_date=2026-12-14&end_date=2026-12-13')->assertUnprocessable();

        // Wildcard characters must be treated literally, not match all orders
        $this->getJson('/api/orders?search=%25')
            ->assertOk()
            ->assertJsonCount(0);

        $this->getJson('/api/orders?search='.str_repeat('a', 101))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['search']);
    }

    public function test_shift_closeouts_validate_date_and_deduplicate_idempotency_key(): void
    {
        $admin = $this->createVerifiedUser(User::ROLE_ADMIN, 'admin@idemp-shift.test');
        Sanctum::actingAs($admin);

        $this->getJson('/api/shift-closeouts?shift_date=2026-02-31')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['shift_date']);

        $today = Carbon::now('Asia/Manila')->toDateString();
        $headers = ['Idempotency-Key' => 'closeout-key-001'];
        $payload = [
            'shift_date' => $today,
            'opening_float' => 1000,
            'actual_cash' => 1000,
            'notes' => 'End of day Z-reading',
        ];

        $first = $this->postJson('/api/shift-closeouts', $payload, $headers)
            ->assertCreated()
            ->assertHeader('X-Idempotent-Replay', 'false');

        $second = $this->postJson('/api/shift-closeouts', $payload, $headers)
            ->assertOk()
            ->assertHeader('X-Idempotent-Replay', 'true');

        $this->assertSame($first->json('id'), $second->json('id'));
        $this->assertDatabaseCount('shift_closeouts', 1);
    }

    public function test_insights_anchor_kitchen_metrics_on_paid_at_cancellations_on_cancelled_at_and_reports_include_bir_totals(): void
    {
        $owner = User::factory()->owner()->create(['email' => 'owner@metrics.test']);
        $kitchen = $this->createVerifiedUser(User::ROLE_KITCHEN, 'kitchen@metrics.test');

        $category = Category::query()->create(['name' => 'Specials', 'slug' => 'specials-metrics']);
        $dish = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Bulalo',
            'price' => '500.00',
            'is_available' => true,
        ]);
        $table = Table::query()->create([
            'table_number' => 'T-99',
            'capacity' => 4,
            'status' => Table::STATUS_AVAILABLE,
        ]);

        StoreSetting::current()->update([
            'vat_enabled' => true,
            'service_charge_rate' => 10.00,
        ]);

        Sanctum::actingAs($owner);

        $orderId = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_DINE_IN,
            'table_id' => $table->id,
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 1]],
        ])->assertCreated()->json('id');

        $this->postJson("/api/orders/{$orderId}/pay", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount_paid' => 600,
        ])->assertOk();

        // Simulate guest waiting 10 minutes at the counter before paying; kitchen starts 40s after paid_at
        $order = Order::query()->findOrFail($orderId);
        $paidAt = Carbon::parse($order->paid_at);
        Order::query()->whereKey($orderId)->update([
            'created_at' => $paidAt->copy()->subMinutes(10),
        ]);
        $order->recordStatusLog(Order::STATUS_PENDING, Order::STATUS_PREPARING, $kitchen->id, null, $paidAt->copy()->addSeconds(40));
        $order->recordStatusLog(Order::STATUS_PREPARING, Order::STATUS_READY, $kitchen->id, null, $paidAt->copy()->addSeconds(160));

        // Legacy/yesterday cancellation whose updated_at is today must NOT appear in today's insights or audit
        Order::query()->create([
            'order_ref' => 'ORD-OLD-CANCEL',
            'order_type' => Order::TYPE_TAKEOUT,
            'user_id' => $owner->id,
            'status' => Order::STATUS_CANCELLED,
            'payment_status' => Order::PAYMENT_UNPAID,
            'subtotal' => '200.00',
            'total' => '200.00',
            'cancellation_reason' => 'Yesterday cancellation',
            'cancelled_by' => $owner->id,
            'cancelled_at' => Carbon::now('Asia/Manila')->subDay(),
        ]);

        $today = Carbon::now('Asia/Manila')->toDateString();

        $this->getJson("/api/reports/insights?start_date={$today}&end_date={$today}")
            ->assertOk()
            ->assertJsonPath('kitchen_metrics.avg_wait_seconds', 40)
            ->assertJsonPath('kitchen_metrics.avg_prep_seconds', 120)
            ->assertJsonPath('kitchen_metrics.avg_total_seconds', 160)
            ->assertJsonPath('staff_breakdown.0.is_owner', true)
            ->assertJsonPath('staff_breakdown.0.cancelled_count', 0);

        $this->getJson("/api/reports/audit?start_date={$today}&end_date={$today}")
            ->assertOk()
            ->assertJsonPath('summary.cancellation_count', 0);

        $this->getJson("/api/reports/sales?start_date={$today}&end_date={$today}")
            ->assertOk()
            ->assertJsonPath('summary.subtotal_total', '500.00')
            ->assertJsonPath('summary.service_charge_total', '50.00')
            ->assertJsonPath('summary.vat_total', '53.57')
            ->assertJsonPath('summary.total_sales', '550.00');
    }

    public function test_kitchen_logs_privacy_zero_stock_update_guard_cancelled_refund_guard_and_exact_audit_matching(): void
    {
        $admin = $this->createVerifiedUser(User::ROLE_ADMIN, 'admin@hardening.test');
        $cashier = $this->createVerifiedUser(User::ROLE_CASHIER, 'cashier@hardening.test');
        $kitchen = $this->createVerifiedUser(User::ROLE_KITCHEN, 'kitchen@hardening.test');

        $category = Category::query()->create(['name' => 'Specials', 'slug' => 'specials-hardening']);
        $dish = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Bicol Express',
            'price' => '280.00',
            'is_available' => true,
            'daily_stock' => 5,
        ]);
        $zeroStockDish = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Sold Out Dish',
            'price' => '150.00',
            'is_available' => false,
            'daily_stock' => 0,
        ]);

        // 1. PUT /api/menu-items/{id} cannot set is_available=true when existing daily_stock is 0
        Sanctum::actingAs($admin);
        $this->putJson("/api/menu-items/{$zeroStockDish->id}", [
            'is_available' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors(['is_available']);

        // 2. Unpaid order logs blocked for Kitchen; paid order logs strip email & refund entries
        Sanctum::actingAs($cashier);
        $orderId = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'customer_name' => 'Privacy Test',
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 1]],
        ])->assertCreated()->json('id');

        Sanctum::actingAs($kitchen);
        $this->getJson("/api/orders/{$orderId}/logs")->assertForbidden();

        // Cashier overrides unpaid order (must appear in audit force_clears/overrides!) then settles
        Sanctum::actingAs($cashier);
        $this->putJson("/api/orders/{$orderId}/items", [
            'override_reason' => 'Guest wanted 2 orders',
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 2]],
        ])->assertOk();

        $this->postJson("/api/orders/{$orderId}/pay", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount_paid' => 600,
        ])->assertOk();

        // Admin issues refund whose reason contains the word "force" (must NOT double-count as force_clear!)
        Sanctum::actingAs($admin);
        $this->postJson("/api/orders/{$orderId}/refund", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount' => 50,
            'reason' => 'Guest was forced to wait long',
        ])->assertCreated();

        Sanctum::actingAs($kitchen);
        $kitchenLogs = $this->getJson("/api/orders/{$orderId}/logs")
            ->assertOk()
            ->json('logs');
        $this->assertNotEmpty($kitchenLogs);
        foreach ($kitchenLogs as $log) {
            $this->assertStringNotContainsString('Refund issued', (string) ($log['notes'] ?? ''));
            if (is_array($log['changed_by'] ?? null)) {
                $this->assertArrayNotHasKey('email', $log['changed_by']);
            }
        }

        // 3. Refund on a cancelled order (even legacy with no payment rows) is rejected with 422
        $legacyCancelled = Order::query()->create([
            'order_ref' => 'ORD-LEGACY-CANCEL',
            'order_type' => Order::TYPE_TAKEOUT,
            'user_id' => $cashier->id,
            'status' => Order::STATUS_CANCELLED,
            'payment_status' => Order::PAYMENT_PAID,
            'subtotal' => '280.00',
            'total' => '280.00',
            'paid_at' => now(),
            'cancelled_at' => now(),
        ]);

        Sanctum::actingAs($admin);
        $this->postJson("/api/orders/{$legacyCancelled->id}/refund", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount' => 50,
            'reason' => 'Duplicate refund attempt',
        ])->assertUnprocessable()->assertJsonValidationErrors(['order']);

        // 4. Yesterday Done order touched today must NOT inflate today's completed_orders audit
        $yesterdayDone = Order::query()->create([
            'order_ref' => 'ORD-YESTERDAY-DONE',
            'order_type' => Order::TYPE_TAKEOUT,
            'user_id' => $cashier->id,
            'status' => Order::STATUS_PAID,
            'payment_status' => Order::PAYMENT_PAID,
            'subtotal' => '500.00',
            'total' => '500.00',
            'paid_at' => Carbon::now('Asia/Manila')->subDay(),
        ]);
        $yesterdayDone->recordStatusLog(
            Order::STATUS_SERVED,
            Order::STATUS_PAID,
            $cashier->id,
            'Table cleared after dining',
            Carbon::now('Asia/Manila')->subDay()
        );
        // Touch updated_at today
        $yesterdayDone->touch();

        $today = Carbon::now('Asia/Manila')->toDateString();
        $this->getJson("/api/reports/audit?start_date={$today}&end_date={$today}&type=all")
            ->assertOk()
            ->assertJsonPath('summary.refund_count', 1)
            ->assertJsonPath('summary.force_clear_count', 1) // Only the real Cashier override, NOT the "forced to wait" refund!
            ->assertJsonPath('summary.completed_orders_count', 0);

        // 5. Literal ! and % search characters work cleanly with ANSI ESCAPE '!'
        $this->getJson('/api/orders?search=!')->assertOk()->assertJsonCount(0);
    }

    public function test_daily_stock_opening_template_resets_automatically_next_day_and_via_manual_endpoint(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00', 'Asia/Manila'));

        $admin = User::factory()->admin()->create();
        $cashier = User::factory()->cashier()->create();
        $cat = Category::create(['name' => 'Dishes', 'slug' => 'dishes']);

        Sanctum::actingAs($admin);

        // Creating a dish with default_daily_stock initializes daily_stock when omitted
        $dishId = $this->postJson('/api/menu-items', [
            'category_id' => $cat->id,
            'name' => 'Special Lechon',
            'price' => 450,
            'default_daily_stock' => 12,
        ])->assertCreated()
            ->assertJsonPath('daily_stock', 12)
            ->assertJsonPath('default_daily_stock', 12)
            ->json('id');

        // Initialize today's reset marker on first catalog load without resetting mid-day edits
        $this->getJson('/api/menu-items')->assertOk();

        // Simulate selling out mid-shift
        $this->patchJson("/api/menu-items/{$dishId}/stock", [
            'daily_stock' => 0,
        ])->assertOk()
            ->assertJsonPath('daily_stock', 0)
            ->assertJsonPath('is_available', false);

        // Same day subsequent load must preserve sold-out count (no unwanted mid-day overwrite)
        $this->getJson('/api/menu-items')->assertOk();
        $this->assertDatabaseHas('menu_items', [
            'id' => $dishId,
            'daily_stock' => 0,
            'is_available' => false,
        ]);

        // Non-admins cannot trigger manual reset endpoint
        Sanctum::actingAs($cashier);
        $this->postJson('/api/menu-items/reset-daily-stock')->assertForbidden();

        // Admin manual one-tap reset refills immediately
        Sanctum::actingAs($admin);
        $this->postJson('/api/menu-items/reset-daily-stock')
            ->assertOk()
            ->assertJsonPath('updated_count', 1);

        $this->assertDatabaseHas('menu_items', [
            'id' => $dishId,
            'daily_stock' => 12,
            'is_available' => true,
        ]);

        // Simulate ordering down to 3 left today, then rolling over to tomorrow morning
        $this->patchJson("/api/menu-items/{$dishId}/stock", [
            'daily_stock' => 3,
        ])->assertOk();

        Carbon::setTestNow(Carbon::parse('2026-12-25 07:30:00', 'Asia/Manila'));

        $this->getJson('/api/menu-items')->assertOk();

        $this->assertDatabaseHas('menu_items', [
            'id' => $dishId,
            'daily_stock' => 12,
            'is_available' => true,
        ]);

        Carbon::setTestNow();
    }
}
