<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PdfSpecAlignmentAndLanReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_kitchen_role_only_sees_paid_active_tickets_with_financials_stripped(): void
    {
        $hostess = User::factory()->hostess()->create(['name' => 'Ana Reyes']);
        $kitchen = User::factory()->kitchen()->create(['name' => 'Ramon Cruz']);
        $category = Category::query()->create(['name' => 'Dishes', 'slug' => 'dishes']);
        $dish = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Sinigang na Baboy',
            'price' => 345.00,
            'is_available' => true,
        ]);
        $table = Table::query()->create([
            'table_number' => 'T-01',
            'capacity' => 4,
            'status' => Table::STATUS_OCCUPIED,
        ]);

        // Unpaid draft — must NEVER be visible to kitchen
        $unpaidOrder = Order::query()->create([
            'order_ref' => 'ORD-2001',
            'table_id' => $table->id,
            'user_id' => $hostess->id,
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_UNPAID,
            'subtotal' => 345.00,
            'total' => 345.00,
        ]);

        // Paid pending order — MUST be visible to kitchen without financials
        $paidPending = Order::query()->create([
            'order_ref' => 'ORD-2002',
            'table_id' => $table->id,
            'user_id' => $hostess->id,
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_PAID,
            'subtotal' => 345.00,
            'total' => 345.00,
            'payment_method' => Order::PAYMENT_CASH,
            'amount_paid' => 500.00,
            'change_amount' => 155.00,
            'paid_at' => now(),
        ]);
        OrderItem::query()->create([
            'order_id' => $paidPending->id,
            'menu_item_id' => $dish->id,
            'unit_price' => 345.00,
            'quantity' => 1,
            'notes' => 'More broth',
        ]);

        // Paid served order — outside kitchen active queue (pending/preparing/ready)
        Order::query()->create([
            'order_ref' => 'ORD-2003',
            'table_id' => $table->id,
            'user_id' => $hostess->id,
            'status' => Order::STATUS_SERVED,
            'payment_status' => Order::PAYMENT_PAID,
            'subtotal' => 345.00,
            'total' => 345.00,
            'paid_at' => now(),
        ]);

        Sanctum::actingAs($kitchen);

        // Unfiltered GET /api/orders as kitchen returns ONLY paidPending with financials stripped
        $listResponse = $this->getJson('/api/orders')->assertOk()->assertJsonCount(1);
        $listResponse->assertJsonPath('0.id', $paidPending->id)
            ->assertJsonPath('0.items.0.name', 'Sinigang na Baboy')
            ->assertJsonPath('0.items.0.notes', 'More broth')
            ->assertJsonMissingPath('0.total')
            ->assertJsonMissingPath('0.subtotal')
            ->assertJsonMissingPath('0.amount_paid')
            ->assertJsonMissingPath('0.change_amount')
            ->assertJsonMissingPath('0.payment_method')
            ->assertJsonMissingPath('0.payments')
            ->assertJsonMissingPath('0.server_name')
            ->assertJsonMissingPath('0.user')
            ->assertJsonMissingPath('0.items.0.unit_price')
            ->assertJsonMissingPath('0.items.0.menu_item.price');

        // Kitchen cannot inspect unpaid order via show()
        $this->getJson("/api/orders/{$unpaidOrder->id}")->assertForbidden();

        // Kitchen CAN inspect paid order via show() with financials stripped
        $this->getJson("/api/orders/{$paidPending->id}")
            ->assertOk()
            ->assertJsonPath('id', $paidPending->id)
            ->assertJsonMissingPath('total')
            ->assertJsonMissingPath('amount_paid');

        // Kitchen status advance also strips financials in response
        $this->patchJson("/api/orders/{$paidPending->id}/status", ['status' => Order::STATUS_PREPARING])
            ->assertOk()
            ->assertJsonPath('status', Order::STATUS_PREPARING)
            ->assertJsonMissingPath('total')
            ->assertJsonMissingPath('payments');
    }

    public function test_date_range_sales_reporting_returns_manila_daily_breakdown_and_validates_bounds(): void
    {
        $admin = User::factory()->admin()->create();
        $hostess = User::factory()->hostess()->create();
        $category = Category::query()->create(['name' => 'Dishes', 'slug' => 'dishes']);
        $dish = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Chicken Inasal',
            'price' => 235.00,
            'is_available' => true,
        ]);

        $tz = 'Asia/Manila';
        $day1 = Carbon::create(2026, 12, 1, 12, 0, 0, $tz);
        $day2 = Carbon::create(2026, 12, 2, 18, 30, 0, $tz);
        $outside = Carbon::create(2026, 11, 25, 10, 0, 0, $tz);

        $order1 = Order::query()->create([
            'order_ref' => 'ORD-2101',
            'order_type' => Order::TYPE_TAKEOUT,
            'user_id' => $hostess->id,
            'status' => Order::STATUS_PAID,
            'payment_status' => Order::PAYMENT_PAID,
            'subtotal' => 235.00,
            'discount_amount' => 0.00,
            'total' => 235.00,
            'payment_method' => Order::PAYMENT_CASH,
            'amount_paid' => 300.00,
            'change_amount' => 65.00,
            'paid_at' => $day1,
        ]);
        OrderItem::query()->create([
            'order_id' => $order1->id,
            'menu_item_id' => $dish->id,
            'unit_price' => 235.00,
            'quantity' => 1,
        ]);

        $order2 = Order::query()->create([
            'order_ref' => 'ORD-2102',
            'order_type' => Order::TYPE_TAKEOUT,
            'user_id' => $hostess->id,
            'status' => Order::STATUS_PAID,
            'payment_status' => Order::PAYMENT_PAID,
            'subtotal' => 470.00,
            'discount_amount' => 20.00,
            'total' => 450.00,
            'payment_method' => Order::PAYMENT_GCASH,
            'amount_paid' => 450.00,
            'change_amount' => 0.00,
            'paid_at' => $day2,
        ]);
        OrderItem::query()->create([
            'order_id' => $order2->id,
            'menu_item_id' => $dish->id,
            'unit_price' => 235.00,
            'quantity' => 2,
        ]);
        Payment::query()->create([
            'order_id' => $order2->id,
            'type' => Payment::TYPE_REFUND,
            'payment_method' => Order::PAYMENT_GCASH,
            'amount' => 50.00,
            'tendered_amount' => 50.00,
            'change_amount' => 0.00,
            'notes' => 'Partial adjustment',
            'processed_by' => $admin->id,
            'paid_at' => $day2,
        ]);

        // Outside range — must be excluded
        Order::query()->create([
            'order_ref' => 'ORD-2103',
            'order_type' => Order::TYPE_TAKEOUT,
            'user_id' => $hostess->id,
            'status' => Order::STATUS_PAID,
            'payment_status' => Order::PAYMENT_PAID,
            'subtotal' => 999.00,
            'total' => 999.00,
            'payment_method' => Order::PAYMENT_CARD,
            'paid_at' => $outside,
        ]);

        Sanctum::actingAs($admin);

        // Multi-day sales report across 2026-12-01..2026-12-03
        $this->getJson('/api/reports/sales?start_date=2026-12-01&end_date=2026-12-03')
            ->assertOk()
            ->assertJsonPath('start_date', '2026-12-01')
            ->assertJsonPath('end_date', '2026-12-03')
            ->assertJsonPath('summary.total_sales', '685.00')
            ->assertJsonPath('summary.discounts_total', '20.00')
            ->assertJsonPath('summary.refunds_total', '50.00')
            ->assertJsonPath('summary.order_count', 2)
            ->assertJsonCount(3, 'daily_breakdown')
            ->assertJsonPath('daily_breakdown.0.date', '2026-12-01')
            ->assertJsonPath('daily_breakdown.0.total_sales', '235.00')
            ->assertJsonPath('daily_breakdown.1.date', '2026-12-02')
            ->assertJsonPath('daily_breakdown.1.total_sales', '450.00')
            ->assertJsonPath('daily_breakdown.1.refunds_total', '50.00')
            ->assertJsonPath('daily_breakdown.2.date', '2026-12-03')
            ->assertJsonPath('daily_breakdown.2.order_count', 0);

        // Inverted range rejected
        $this->getJson('/api/reports/sales?start_date=2026-12-05&end_date=2026-12-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_date');

        // Range > 366 days rejected
        $this->getJson('/api/reports/sales?start_date=2025-01-01&end_date=2026-12-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_date');
    }

    public function test_idempotency_key_deduplicates_order_creation_and_pay_persists_change_amount(): void
    {
        $cashier1 = User::factory()->cashier()->create();
        $cashier2 = User::factory()->cashier()->create();
        $category = Category::query()->create(['name' => 'Dishes', 'slug' => 'dishes']);
        $dish = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Pork Sisig',
            'price' => 210.00,
            'is_available' => true,
        ]);

        $payload = [
            'order_type' => Order::TYPE_TAKEOUT,
            'customer_name' => 'Walk-in Guest',
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 2]],
        ];

        Sanctum::actingAs($cashier1);

        // First call creates order (201, X-Idempotent-Replay: false)
        $first = $this->withHeader('Idempotency-Key', 'tablet-1-order-abc')
            ->postJson('/api/orders', $payload)
            ->assertCreated()
            ->assertHeader('X-Idempotent-Replay', 'false');

        $orderId = $first->json('id');

        // Wi-Fi retry with same Idempotency-Key returns same order without duplicating (200, X-Idempotent-Replay: true)
        $replay = $this->withHeader('Idempotency-Key', 'tablet-1-order-abc')
            ->postJson('/api/orders', $payload)
            ->assertOk()
            ->assertHeader('X-Idempotent-Replay', 'true')
            ->assertJsonPath('id', $orderId);

        $this->assertSame(1, Order::query()->count());
        $this->assertSame($orderId, $replay->json('id'));

        // Different user with same key is isolated and creates their own order
        Sanctum::actingAs($cashier2);
        $this->withHeader('Idempotency-Key', 'tablet-1-order-abc')
            ->postJson('/api/orders', $payload)
            ->assertCreated();
        $this->assertSame(2, Order::query()->count());

        // Paying persists change_amount physically in the orders table (PDF Section 6 parity)
        Sanctum::actingAs($cashier1);
        $this->postJson("/api/orders/{$orderId}/pay", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount_paid' => 500.00,
        ])->assertOk()
            ->assertJsonPath('change_amount', '80.00');

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'total' => '420.00',
            'amount_paid' => '500.00',
            'change_amount' => '80.00',
        ]);
    }

    public function test_health_endpoint_and_lan_cors_preflight_work_for_wifi_tablets(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('database', 'connected')
            ->assertJsonPath('timezone', 'Asia/Manila')
            ->assertJsonStructure(['status', 'database', 'timezone', 'server_time']);

        $this->withHeaders([
            'Origin' => 'http://192.168.1.50:5173',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'Authorization, Content-Type',
        ])->options('/api/login')
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://192.168.1.50:5173');
    }

    public function test_trusted_proxy_headers_liveness_probe_and_cors_normalization(): void
    {
        $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'api.servio.example.com',
            'X-Forwarded-Port' => '443',
            'X-Forwarded-For' => '203.0.113.42',
        ])->get('/up')->assertOk();

        $this->assertTrue(request()->isSecure());
        $this->assertSame('203.0.113.42', request()->ip());
        $this->assertSame('https://api.servio.example.com', request()->getSchemeAndHttpHost());

        $backup = [
            'CORS_ALLOWED_ORIGINS' => [
                'getenv' => getenv('CORS_ALLOWED_ORIGINS'),
                'env_exists' => array_key_exists('CORS_ALLOWED_ORIGINS', $_ENV),
                'env' => $_ENV['CORS_ALLOWED_ORIGINS'] ?? null,
                'server_exists' => array_key_exists('CORS_ALLOWED_ORIGINS', $_SERVER),
                'server' => $_SERVER['CORS_ALLOWED_ORIGINS'] ?? null,
            ],
            'FRONTEND_URL' => [
                'getenv' => getenv('FRONTEND_URL'),
                'env_exists' => array_key_exists('FRONTEND_URL', $_ENV),
                'env' => $_ENV['FRONTEND_URL'] ?? null,
                'server_exists' => array_key_exists('FRONTEND_URL', $_SERVER),
                'server' => $_SERVER['FRONTEND_URL'] ?? null,
            ],
        ];

        putenv('CORS_ALLOWED_ORIGINS=');
        $_ENV['CORS_ALLOWED_ORIGINS'] = '';
        $_SERVER['CORS_ALLOWED_ORIGINS'] = '';
        putenv('FRONTEND_URL=https://servio.vercel.app/');
        $_ENV['FRONTEND_URL'] = 'https://servio.vercel.app/';
        $_SERVER['FRONTEND_URL'] = 'https://servio.vercel.app/';

        try {
            $cors = require config_path('cors.php');
            $this->assertSame(['https://servio.vercel.app'], $cors['allowed_origins']);
        } finally {
            foreach ($backup as $key => $state) {
                if ($state['getenv'] === false) {
                    putenv($key);
                } else {
                    putenv("{$key}={$state['getenv']}");
                }

                if ($state['env_exists']) {
                    $_ENV[$key] = $state['env'];
                } else {
                    unset($_ENV[$key]);
                }

                if ($state['server_exists']) {
                    $_SERVER[$key] = $state['server'];
                } else {
                    unset($_SERVER[$key]);
                }
            }
        }
    }

    public function test_seed_if_empty_seeds_once_and_preserves_existing_catalog_customizations(): void
    {
        $this->assertSame(0, Table::query()->count());
        $this->assertSame(0, MenuItem::query()->count());

        $this->artisan('servio:seed-if-empty')->assertSuccessful();

        $this->assertSame(10, Table::query()->count());
        $this->assertSame(21, MenuItem::query()->count());
        $this->assertSame(0, User::query()->count());

        // Simulate an admin removing one starter table and one dish; re-running must not recreate them.
        Table::query()->where('table_number', 'T-10')->delete();
        MenuItem::query()->where('name', 'Chilled Taho')->delete();

        $this->artisan('servio:seed-if-empty')->assertSuccessful();

        $this->assertSame(9, Table::query()->count());
        $this->assertSame(20, MenuItem::query()->count());
    }
}
