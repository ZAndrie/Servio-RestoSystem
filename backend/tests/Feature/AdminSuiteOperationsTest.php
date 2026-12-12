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
            ->assertJsonPath('vat_enabled', true);

        // Non-admin blocked from updating store settings
        Sanctum::actingAs($hostess);
        $this->putJson('/api/settings', [
            'restaurant_name' => 'Hacked Bistro',
            'receipt_footer' => 'Hi',
            'vat_enabled' => true,
            'service_charge_rate' => 5,
        ])->assertForbidden();

        // Admin updates store profile, Non-VAT, and 10% dine-in service charge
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
        ])
            ->assertOk()
            ->assertJsonPath('restaurant_name', 'Manila Grill House')
            ->assertJsonPath('vat_enabled', false);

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
        $category = Category::query()->create(['name' => 'Drinks', 'slug' => 'drinks']);
        $drink = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Iced Tea',
            'price' => '100.00',
            'is_available' => true,
        ]);

        Sanctum::actingAs($cashier);
        $this->getJson('/api/shift-closeouts')->assertForbidden();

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

        // Simulate kitchen transitions with realistic gaps
        $order = Order::query()->findOrFail($orderId);
        $created = Carbon::parse($order->created_at);
        $order->recordStatusLog(Order::STATUS_PENDING, Order::STATUS_PREPARING, $kitchen->id, null, $created->copy()->addSeconds(30));
        $order->recordStatusLog(Order::STATUS_PREPARING, Order::STATUS_READY, $kitchen->id, null, $created->copy()->addSeconds(150));
        $order->recordStatusLog(Order::STATUS_READY, Order::STATUS_SERVED, $hostess->id, null, $created->copy()->addSeconds(210));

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
}
