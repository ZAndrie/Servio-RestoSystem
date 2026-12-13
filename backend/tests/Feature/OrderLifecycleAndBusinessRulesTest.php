<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderLifecycleAndBusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_pay_first_dine_after_lifecycle_price_snapshot_extra_food_and_table_release(): void
    {
        $hostess = User::factory()->hostess()->create(['name' => 'Ana Reyes']);
        $cashier = User::factory()->cashier()->create(['name' => 'Paolo Mendoza']);
        $kitchen = User::factory()->kitchen()->create(['name' => 'Ramon Cruz']);
        $admin = User::factory()->admin()->create(['name' => 'Maria Santos']);

        $category = Category::query()->create(['name' => 'Dishes', 'slug' => 'dishes']);
        $sinigang = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Sinigang na Baboy',
            'price' => 345.00,
            'is_available' => true,
        ]);
        $juice = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Calamansi Juice',
            'price' => 75.00,
            'is_available' => true,
        ]);
        $table = Table::query()->create([
            'table_number' => 'T-04',
            'capacity' => 4,
            'status' => Table::STATUS_AVAILABLE,
        ]);

        // 1. Hostess creates unpaid order (forged frontend total=1.00 is ignored; server computes 345 + 75 = 420.00)
        Sanctum::actingAs($hostess);
        $createResponse = $this->postJson('/api/orders', [
            'table_id' => $table->id,
            'total' => 1.00,
            'items' => [
                ['menu_item_id' => $sinigang->id, 'quantity' => 1, 'notes' => 'More broth'],
                ['menu_item_id' => $juice->id, 'quantity' => 1, 'notes' => 'Less ice'],
            ],
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('status', Order::STATUS_PENDING)
            ->assertJsonPath('payment_status', Order::PAYMENT_UNPAID)
            ->assertJsonPath('total', '420.00')
            ->assertJsonPath('table_number', 'T-04')
            ->assertJsonPath('server_name', 'Ana Reyes')
            ->assertJsonPath('items.0.unit_price', '345.00')
            ->assertJsonPath('items.0.name', 'Sinigang na Baboy');

        $orderId = $createResponse->json('id');
        $orderRef = $createResponse->json('order_ref');

        $this->assertDatabaseHas('tables', [
            'id' => $table->id,
            'status' => Table::STATUS_OCCUPIED,
            'active_order_id' => $orderId,
            'active_order_ref' => $orderRef,
        ]);

        // 2. Hostess cannot override/edit or cancel submitted orders (Cashier & Admin only)
        $this->putJson("/api/orders/{$orderId}/items", [
            'items' => [['menu_item_id' => $sinigang->id, 'quantity' => 1]],
        ])->assertForbidden();
        $this->postJson("/api/orders/{$orderId}/cancel", [
            'reason' => 'Hostess cannot cancel',
        ])->assertForbidden();

        // Cashier pulls up the order via printed reference number and overrides items (add a 2nd juice: 345 + 150 = 495.00)
        Sanctum::actingAs($cashier);
        $this->getJson("/api/orders/reference/{$orderRef}")
            ->assertOk()
            ->assertJsonPath('id', $orderId)
            ->assertJsonPath('order_ref', $orderRef);

        $this->putJson("/api/orders/{$orderId}/items", [
            'override_reason' => 'Customer added extra juice at counter',
            'items' => [
                ['menu_item_id' => $sinigang->id, 'quantity' => 1, 'notes' => 'More broth'],
                ['menu_item_id' => $juice->id, 'quantity' => 2, 'notes' => 'Less ice'],
            ],
        ])->assertOk()
            ->assertJsonPath('total', '495.00');

        // 3. Kitchen CANNOT start cooking an unpaid order (Pay-First invariant!)
        Sanctum::actingAs($kitchen);
        $this->patchJson("/api/orders/{$orderId}/status", ['status' => 'preparing'])
            ->assertUnprocessable();

        // 4. Cashier collects upfront Cash payment (500.00 -> change 5.00).
        // Order becomes payment_status='paid' while status stays 'pending' and table stays 'occupied'!
        Sanctum::actingAs($cashier);
        $payResponse = $this->postJson("/api/orders/{$orderId}/pay", [
            'payment_method' => 'cash',
            'amount_paid' => 500.00,
        ]);

        $payResponse->assertOk()
            ->assertJsonPath('payment_status', Order::PAYMENT_PAID)
            ->assertJsonPath('status', Order::STATUS_PENDING)
            ->assertJsonPath('payment_method', 'cash')
            ->assertJsonPath('amount_paid', '500.00')
            ->assertJsonPath('change_amount', '5.00')
            ->assertJsonPath('table.status', Table::STATUS_OCCUPIED);

        // Paid orders can no longer be edited via PUT /orders/{id}/items
        $this->putJson("/api/orders/{$orderId}/items", [
            'items' => [['menu_item_id' => $juice->id, 'quantity' => 1]],
        ])->assertUnprocessable();

        // 5. Kitchen now sees the paid order in pending queue and advances pending -> preparing -> ready
        Sanctum::actingAs($kitchen);
        $this->getJson('/api/orders?status=pending,preparing&payment_status=paid')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $orderId);

        $this->patchJson("/api/orders/{$orderId}/status", ['status' => 'preparing'])
            ->assertOk()
            ->assertJsonPath('status', 'preparing');

        $this->patchJson("/api/orders/{$orderId}/status", ['status' => 'ready'])
            ->assertOk()
            ->assertJsonPath('status', 'ready');

        // 6. Hostess cannot release table while paid kitchen order is still unserved (without force)
        Sanctum::actingAs($hostess);
        $this->patchJson("/api/tables/{$table->id}/release")
            ->assertUnprocessable();

        // Hostess serves order to table
        $this->patchJson("/api/orders/{$orderId}/status", ['status' => 'served'])
            ->assertOk()
            ->assertJsonPath('status', 'served');

        // 7. Admin changes menu price later -> past order total and unit_price snapshot remain unchanged!
        Sanctum::actingAs($admin);
        $this->putJson("/api/menu-items/{$sinigang->id}", ['price' => 999.00])->assertOk();
        $this->getJson("/api/orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('total', '495.00')
            ->assertJsonPath('items.0.unit_price', '345.00');

        // 8. Guests request Extra Food on occupied table (allow_occupied=true) -> separate unpaid add-on ticket
        Sanctum::actingAs($hostess);
        $addonResponse = $this->postJson('/api/orders', [
            'table_id' => $table->id,
            'allow_occupied' => true,
            'items' => [['menu_item_id' => $juice->id, 'quantity' => 1]],
        ]);
        $addonResponse->assertCreated()
            ->assertJsonPath('payment_status', Order::PAYMENT_UNPAID)
            ->assertJsonPath('total', '75.00');
        $addonId = $addonResponse->json('id');

        // Cashier pays add-on with exact GCash amount, then kitchen cooks and hostess serves
        Sanctum::actingAs($cashier);
        $this->postJson("/api/orders/{$addonId}/pay", [
            'payment_method' => 'gcash',
            'amount_paid' => 75.00,
        ])->assertOk()
            ->assertJsonPath('change_amount', '0.00');

        Sanctum::actingAs($kitchen);
        $this->patchJson("/api/orders/{$addonId}/status", ['status' => 'preparing'])->assertOk();
        $this->patchJson("/api/orders/{$addonId}/status", ['status' => 'ready'])->assertOk();

        Sanctum::actingAs($hostess);
        $this->patchJson("/api/orders/{$addonId}/status", ['status' => 'served'])->assertOk();

        // 9. Guests finish dining -> Clear Table archives both paid orders to status='paid' & frees table
        $releaseResponse = $this->patchJson("/api/tables/{$table->id}/release");
        $releaseResponse->assertOk()
            ->assertJsonPath('table.status', Table::STATUS_AVAILABLE)
            ->assertJsonPath('table.active_order_id', null)
            ->assertJsonCount(2, 'orders');

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => Order::STATUS_PAID]);
        $this->assertDatabaseHas('orders', ['id' => $addonId, 'status' => Order::STATUS_PAID]);
        $this->assertDatabaseHas('tables', ['id' => $table->id, 'status' => Table::STATUS_AVAILABLE]);
    }

    public function test_sold_out_items_and_occupied_tables_without_flag_are_rejected(): void
    {
        $hostess = User::factory()->hostess()->create();
        $category = Category::query()->create(['name' => 'Dishes', 'slug' => 'dishes']);

        $availableItem = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Sisig',
            'price' => 290.00,
            'is_available' => true,
        ]);
        $soldOutItem = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Chicken Curry',
            'price' => 260.00,
            'is_available' => false,
        ]);

        $availableTable = Table::query()->create(['table_number' => 'T-02', 'capacity' => 2, 'status' => Table::STATUS_AVAILABLE]);
        $occupiedTable = Table::query()->create(['table_number' => 'T-03', 'capacity' => 4, 'status' => Table::STATUS_OCCUPIED]);

        Sanctum::actingAs($hostess);

        // Sold out item rejected, table remains available
        $this->postJson('/api/orders', [
            'table_id' => $availableTable->id,
            'items' => [
                ['menu_item_id' => $availableItem->id, 'quantity' => 1],
                ['menu_item_id' => $soldOutItem->id, 'quantity' => 1],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertDatabaseHas('tables', ['id' => $availableTable->id, 'status' => Table::STATUS_AVAILABLE]);

        // Occupied table rejected when allow_occupied is not true
        $this->postJson('/api/orders', [
            'table_id' => $occupiedTable->id,
            'items' => [['menu_item_id' => $availableItem->id, 'quantity' => 1]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('table_id');
    }

    public function test_cancellation_releases_table_only_when_no_other_active_orders_remain(): void
    {
        $cashier = User::factory()->cashier()->create();
        $category = Category::query()->create(['name' => 'Dishes', 'slug' => 'dishes']);
        $item = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Adobo',
            'price' => 240.00,
            'is_available' => true,
        ]);
        $table = Table::query()->create(['table_number' => 'T-05', 'capacity' => 6, 'status' => Table::STATUS_AVAILABLE]);

        Sanctum::actingAs($cashier);

        // Create and pay Order 1
        $order1Id = $this->postJson('/api/orders', [
            'table_id' => $table->id,
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ])->assertCreated()->json('id');

        $this->postJson("/api/orders/{$order1Id}/pay", [
            'payment_method' => 'cash',
            'amount_paid' => 240.00,
        ])->assertOk();

        // Create unpaid Extra Food Order 2 on same table
        $order2Id = $this->postJson('/api/orders', [
            'table_id' => $table->id,
            'allow_occupied' => true,
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ])->assertCreated()->json('id');

        // Cancel Order 2 -> table MUST stay occupied because Order 1 is still active!
        $this->postJson("/api/orders/{$order2Id}/cancel", [
            'reason' => 'Guest changed mind on extra dish',
        ])->assertOk()
            ->assertJsonPath('status', Order::STATUS_CANCELLED)
            ->assertJsonPath('cancellation_reason', 'Guest changed mind on extra dish');

        $this->assertDatabaseHas('tables', [
            'id' => $table->id,
            'status' => Table::STATUS_OCCUPIED,
            'active_order_id' => $order1Id,
        ]);

        // Cancel Order 1 -> no active orders left, table returns to available!
        $this->postJson("/api/orders/{$order1Id}/cancel", [
            'reason' => 'Kitchen out of stock',
        ])->assertOk();

        $this->assertDatabaseHas('tables', [
            'id' => $table->id,
            'status' => Table::STATUS_AVAILABLE,
            'active_order_id' => null,
        ]);
    }

    public function test_invalid_status_jumps_backward_moves_wrong_roles_and_payment_validations(): void
    {
        $cashier = User::factory()->cashier()->create();
        $kitchen = User::factory()->kitchen()->create();
        $table = Table::query()->create(['table_number' => 'T-06', 'capacity' => 4, 'status' => Table::STATUS_OCCUPIED]);

        $order = Order::query()->create([
            'order_ref' => 'ORD-1050',
            'table_id' => $table->id,
            'user_id' => $cashier->id,
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_UNPAID,
            'total' => 300.00,
        ]);

        Sanctum::actingAs($cashier);

        // Underpayment rejected
        $this->postJson("/api/orders/{$order->id}/pay", [
            'payment_method' => 'cash',
            'amount_paid' => 299.99,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('amount_paid');

        // Digital payment (gcash/card) must match exact total
        $this->postJson("/api/orders/{$order->id}/pay", [
            'payment_method' => 'gcash',
            'amount_paid' => 350.00,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('amount_paid');

        // Exact card payment succeeds
        $this->postJson("/api/orders/{$order->id}/pay", [
            'payment_method' => 'card',
            'amount_paid' => 300.00,
        ])->assertOk()
            ->assertJsonPath('payment_status', Order::PAYMENT_PAID)
            ->assertJsonPath('change_amount', '0.00');

        // Double payment rejected
        $this->postJson("/api/orders/{$order->id}/pay", [
            'payment_method' => 'cash',
            'amount_paid' => 300.00,
        ])->assertUnprocessable();

        // Cashier cannot move pending -> preparing (403)
        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'preparing'])
            ->assertForbidden();

        // Invalid jump: pending -> ready (422)
        Sanctum::actingAs($kitchen);
        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'ready'])
            ->assertUnprocessable();

        // Invalid jump: pending -> paid (422)
        Sanctum::actingAs($cashier);
        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'paid'])
            ->assertUnprocessable();

        // Kitchen moves pending -> preparing
        Sanctum::actingAs($kitchen);
        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'preparing'])->assertOk();

        // Backward move: preparing -> pending rejected (422)
        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'pending'])
            ->assertUnprocessable();

        // Kitchen moves preparing -> ready
        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'ready'])->assertOk();

        // Kitchen cannot move ready -> served (403)
        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'served'])
            ->assertForbidden();
    }

    public function test_add_items_is_allowed_on_unpaid_orders_but_blocked_on_paid_orders(): void
    {
        $cashier = User::factory()->cashier()->create();
        $category = Category::query()->create(['name' => 'Dishes', 'slug' => 'dishes']);
        $dish = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Sisig',
            'price' => 290.00,
            'is_available' => true,
        ]);
        $drink = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Iced Tea',
            'price' => 65.00,
            'is_available' => true,
        ]);
        $table = Table::query()->create(['table_number' => 'T-07', 'capacity' => 4, 'status' => Table::STATUS_AVAILABLE]);

        Sanctum::actingAs($cashier);

        $orderId = $this->postJson('/api/orders', [
            'table_id' => $table->id,
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 1]],
        ])->assertCreated()->json('id');

        // Unpaid draft allows add-items
        $this->postJson("/api/orders/{$orderId}/add-items", [
            'items' => [['menu_item_id' => $drink->id, 'quantity' => 1]],
        ])->assertOk()
            ->assertJsonPath('total', '355.00');

        // Pay order -> Pay-First invariant now blocks add-items
        $this->postJson("/api/orders/{$orderId}/pay", [
            'payment_method' => 'cash',
            'amount_paid' => 400.00,
        ])->assertOk();

        $this->postJson("/api/orders/{$orderId}/add-items", [
            'items' => [['menu_item_id' => $drink->id, 'quantity' => 1]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'total' => '355.00',
        ]);
    }

    public function test_status_transition_to_paid_syncs_table_occupancy_and_validates_occupy_and_force_release(): void
    {
        $hostess = User::factory()->hostess()->create();
        $cashier = User::factory()->cashier()->create();
        $admin = User::factory()->admin()->create();
        $category = Category::query()->create(['name' => 'Dishes', 'slug' => 'dishes']);
        $dish = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Adobo',
            'price' => 240.00,
            'is_available' => true,
        ]);
        $table1 = Table::query()->create(['table_number' => 'T-08', 'capacity' => 4, 'status' => Table::STATUS_AVAILABLE]);
        $table2 = Table::query()->create(['table_number' => 'T-09', 'capacity' => 4, 'status' => Table::STATUS_AVAILABLE]);

        Sanctum::actingAs($hostess);

        // Quantity > 999 rejected
        $this->postJson('/api/orders', [
            'table_id' => $table1->id,
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 1000]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.quantity');

        // Create & occupy Order 1 on table1
        $order1 = $this->postJson('/api/orders', [
            'table_id' => $table1->id,
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 1]],
        ])->assertCreated();
        $order1Id = $order1->json('id');
        $order1Ref = $order1->json('order_ref');

        // Cannot occupy table2 with table1's order
        $this->patchJson("/api/tables/{$table2->id}/occupy", [
            'order_id' => $order1Id,
            'order_ref' => 'SPOOFED-999',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('order_id');

        // Valid occupy derives order_ref from server, ignoring spoofed value
        $this->patchJson("/api/tables/{$table1->id}/occupy", [
            'order_id' => $order1Id,
            'order_ref' => 'SPOOFED-999',
        ])->assertOk()
            ->assertJsonPath('active_order_ref', $order1Ref);

        // Hostess cannot force-release table with unpaid order (403)
        $this->patchJson("/api/tables/{$table1->id}/release", ['force' => true])
            ->assertForbidden();

        // Admin CAN force-release table -> cancels unpaid order with cancelled_at and frees table
        Sanctum::actingAs($admin);
        $this->patchJson("/api/tables/{$table1->id}/release", ['force' => true])
            ->assertOk()
            ->assertJsonPath('table.status', Table::STATUS_AVAILABLE);

        $cancelledOrder = Order::query()->findOrFail($order1Id);
        $this->assertSame(Order::STATUS_CANCELLED, $cancelledOrder->status);
        $this->assertNotNull($cancelledOrder->cancelled_at);

        // Cancelled order cannot occupy a table
        $this->patchJson("/api/tables/{$table1->id}/occupy", [
            'order_id' => $order1Id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('order_id');

        // Direct PATCH /orders/{id}/status served -> paid frees table automatically when no active orders remain
        Sanctum::actingAs($cashier);
        $order2Id = $this->postJson('/api/orders', [
            'table_id' => $table1->id,
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 1]],
        ])->assertCreated()->json('id');

        $this->postJson("/api/orders/{$order2Id}/pay", [
            'payment_method' => 'cash',
            'amount_paid' => 240.00,
        ])->assertOk();

        Sanctum::actingAs($admin);
        $this->patchJson("/api/orders/{$order2Id}/status", ['status' => 'preparing'])->assertOk();
        $this->patchJson("/api/orders/{$order2Id}/status", ['status' => 'ready'])->assertOk();
        $this->patchJson("/api/orders/{$order2Id}/status", ['status' => 'served'])->assertOk();
        $this->patchJson("/api/orders/{$order2Id}/status", ['status' => 'paid'])->assertOk();

        $this->assertDatabaseHas('tables', [
            'id' => $table1->id,
            'status' => Table::STATUS_AVAILABLE,
            'active_order_id' => null,
            'active_order_ref' => null,
        ]);

        // Optional GET /orders filters & opt-in pagination work without breaking plain-array default
        $this->getJson('/api/orders?active_only=1')->assertOk()->assertJsonCount(0);
        $this->getJson('/api/orders?per_page=1')
            ->assertOk()
            ->assertJsonStructure(['data', 'current_page', 'per_page', 'total'])
            ->assertJsonPath('per_page', 1);
    }

    public function test_hostess_reference_lookup_and_cashier_override_or_new_order_business_rule(): void
    {
        $hostess = User::factory()->hostess()->create();
        $cashier = User::factory()->cashier()->create();
        $kitchen = User::factory()->kitchen()->create();

        $category = Category::query()->create(['name' => 'Dishes', 'slug' => 'dishes-rule']);
        $adobo = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Chicken Adobo',
            'price' => '250.00',
            'is_available' => true,
        ]);
        $sisig = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Sizzling Sisig',
            'price' => '320.00',
            'is_available' => true,
        ]);
        $table1 = Table::query()->create(['table_number' => 'T-01', 'capacity' => 4, 'status' => Table::STATUS_AVAILABLE]);

        // 1. Hostess inputs customer order and receives reference number
        Sanctum::actingAs($hostess);
        $created = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_DINE_IN,
            'table_id' => $table1->id,
            'items' => [['menu_item_id' => $adobo->id, 'quantity' => 1]],
        ])->assertCreated();

        $orderId = $created->json('id');
        $orderRef = $created->json('order_ref');
        $numericRef = preg_replace('/\D+/', '', (string) $orderRef);

        // Hostess cannot override, add-items, or cancel once submitted
        $this->putJson("/api/orders/{$orderId}/items", [
            'items' => [['menu_item_id' => $sisig->id, 'quantity' => 1]],
        ])->assertForbidden();
        $this->postJson("/api/orders/{$orderId}/add-items", [
            'items' => [['menu_item_id' => $sisig->id, 'quantity' => 1]],
        ])->assertForbidden();
        $this->postJson("/api/orders/{$orderId}/cancel", [
            'reason' => 'Hostess blocked',
        ])->assertForbidden();

        // Kitchen cannot look up unpaid order by reference number
        Sanctum::actingAs($kitchen);
        $this->getJson("/api/orders/reference/{$orderRef}")->assertForbidden();

        // 2. Cashier looks up order using numeric shorthand or lowercase reference
        Sanctum::actingAs($cashier);
        $this->getJson("/api/orders/reference/{$numericRef}")
            ->assertOk()
            ->assertJsonPath('id', $orderId)
            ->assertJsonPath('order_ref', $orderRef);

        $this->getJson('/api/orders/reference/'.strtolower((string) $orderRef))
            ->assertOk()
            ->assertJsonPath('id', $orderId);

        $this->getJson('/api/orders/reference/ORD-999999')->assertNotFound();

        // 3. Customer changes mind: Cashier overrides items & switches dine-in -> takeout (releases T-01)
        $this->putJson("/api/orders/{$orderId}/items", [
            'order_type' => Order::TYPE_TAKEOUT,
            'customer_name' => 'Carlos M.',
            'override_reason' => 'Customer changed order to takeout Sisig',
            'items' => [['menu_item_id' => $sisig->id, 'quantity' => 2]],
        ])
            ->assertOk()
            ->assertJsonPath('order_type', Order::TYPE_TAKEOUT)
            ->assertJsonPath('table_id', null)
            ->assertJsonPath('customer_name', 'Carlos M.')
            ->assertJsonPath('total', '640.00');

        $this->assertDatabaseHas('tables', [
            'id' => $table1->id,
            'status' => Table::STATUS_AVAILABLE,
            'active_order_id' => null,
        ]);

        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $orderId,
            'changed_by' => $cashier->id,
            'notes' => 'Order overridden by cashier: Customer changed order to takeout Sisig',
        ]);

        // 4. Cashier can also create a brand-new order and settle payment
        $newOrderRes = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_TAKEOUT,
            'customer_name' => 'Walk-in Guest',
            'items' => [['menu_item_id' => $adobo->id, 'quantity' => 1]],
        ])->assertCreated();

        $newOrderId = $newOrderRes->json('id');
        $newOrderRef = $newOrderRes->json('order_ref');

        $this->postJson("/api/orders/{$newOrderId}/pay", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount_paid' => 300,
        ])->assertOk();

        // Kitchen CAN now look up the paid reference number (with financials stripped)
        Sanctum::actingAs($kitchen);
        $kitchenRefRes = $this->getJson("/api/orders/reference/{$newOrderRef}")
            ->assertOk()
            ->assertJsonPath('order_ref', $newOrderRef);
        $this->assertArrayNotHasKey('total', $kitchenRefRes->json());

        // 5. Complete strict end-to-end flow: Kitchen cooks -> Ready to Serve -> Hostess serves & marks Done -> Cashier & Admin Audit!
        $this->patchJson("/api/orders/{$newOrderId}/status", ['status' => Order::STATUS_PREPARING])->assertOk();
        $this->patchJson("/api/orders/{$newOrderId}/status", ['status' => Order::STATUS_READY])->assertOk();

        Sanctum::actingAs($hostess);
        $this->patchJson("/api/orders/{$newOrderId}/status", ['status' => Order::STATUS_SERVED])->assertOk();
        $this->patchJson("/api/orders/{$newOrderId}/status", ['status' => Order::STATUS_PAID])->assertOk();

        // Marked-as-Done order flows directly to Cashier & Admin audit for the day
        Sanctum::actingAs($cashier);
        $this->getJson('/api/reports/audit')
            ->assertOk()
            ->assertJsonPath('summary.completed_orders_count', 1)
            ->assertJsonPath('summary.completed_orders_total', 250)
            ->assertJsonPath('completed_orders.0.order_ref', $newOrderRef);
    }
}
