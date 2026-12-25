<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MultiBranchSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_manage_branches_and_non_owners_are_blocked(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_owner' => true,
            'must_change_password' => false,
        ]);
        $manager = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_owner' => false,
            'must_change_password' => false,
        ]);

        Sanctum::actingAs($manager);
        $this->postJson('/api/branches', [
            'name' => 'Makati Branch',
            'code' => 'MKT',
        ])->assertForbidden();

        Sanctum::actingAs($owner);
        $listRes = $this->getJson('/api/branches')->assertOk();
        $listRes->assertJsonCount(1)
            ->assertJsonPath('0.code', 'MAIN')
            ->assertJsonPath('0.is_default', true);

        // Creating Branch 2 seeds starter tables (T-01..T-08) cleanly alongside Branch 1's T-01
        $defaultBranch = Branch::defaultBranch();
        Table::query()->create([
            'branch_id' => $defaultBranch->id,
            'table_number' => 'T-01',
            'capacity' => 4,
        ]);

        $created = $this->postJson('/api/branches', [
            'name' => 'Makati Branch',
            'code' => 'mkt',
            'address' => '124 Ayala Ave., Makati',
            'vat_enabled' => false,
            'service_charge_rate' => 10,
            'seed_default_tables' => true,
        ])->assertCreated()
            ->assertJsonPath('code', 'MKT')
            ->assertJsonPath('vat_enabled', false)
            ->assertJsonPath('service_charge_rate', 10)
            ->assertJsonPath('tables_count', 8);

        $branch2Id = (int) $created->json('id');

        $this->assertDatabaseHas('tables', ['branch_id' => $defaultBranch->id, 'table_number' => 'T-01']);
        $this->assertDatabaseHas('tables', ['branch_id' => $branch2Id, 'table_number' => 'T-01']);

        // Cannot delete default branch
        $this->deleteJson("/api/branches/{$defaultBranch->id}")->assertConflict();

        // Can update and delete an unused branch
        $this->putJson("/api/branches/{$branch2Id}", [
            'name' => 'Makati Flagship',
            'service_charge_rate' => 5,
        ])->assertOk()
            ->assertJsonPath('name', 'Makati Flagship')
            ->assertJsonPath('service_charge_rate', 5);

        $this->deleteJson("/api/branches/{$branch2Id}")->assertOk();
        $this->assertDatabaseMissing('branches', ['id' => $branch2Id]);
    }

    public function test_branch_isolation_billing_rules_stock_and_reports_work_independently(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_owner' => true,
            'must_change_password' => false,
        ]);

        Sanctum::actingAs($owner);

        $mainBranch = Branch::defaultBranch();
        $mainTable = Table::query()->create([
            'branch_id' => $mainBranch->id,
            'table_number' => 'T-01',
            'capacity' => 4,
        ]);

        $branch2Data = $this->postJson('/api/branches', [
            'name' => 'BGC Branch',
            'code' => 'BGC',
            'address' => 'High Street, Taguig',
            'vat_enabled' => false,
            'service_charge_rate' => 10,
            'seed_default_tables' => true,
        ])->assertCreated()->json();
        $branch2Id = (int) $branch2Data['id'];
        $branch2Table = Table::query()->where('branch_id', $branch2Id)->where('table_number', 'T-01')->firstOrFail();

        $cat = Category::query()->create(['name' => 'Mains', 'slug' => 'mains']);
        $dish = MenuItem::query()->create([
            'category_id' => $cat->id,
            'name' => 'Sisig Special',
            'price' => 200,
            'is_available' => true,
            'daily_stock' => 2,
            'default_daily_stock' => 2,
        ]);

        // Create staff pinned strictly to BGC branch
        $bgcCashierRes = $this->postJson('/api/users', [
            'name' => 'BGC Cashier',
            'email' => 'bgc.cashier@servio.local',
            'role' => User::ROLE_CASHIER,
            'branch_id' => $branch2Id,
            'password' => 'Passw0rd123',
            'password_confirmation' => 'Passw0rd123',
        ])->assertCreated()
            ->assertJsonPath('branch_id', $branch2Id);

        $bgcCashier = User::query()->findOrFail($bgcCashierRes->json('id'));
        $bgcCashier->forceFill(['must_change_password' => false])->save();

        // Owner creates and pays order at Branch 1 (12% VAT, 0% service charge = 200.00)
        $orderMainId = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_DINE_IN,
            'table_id' => $mainTable->id,
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 1]],
        ])->assertCreated()
            ->assertJsonPath('branch_id', $mainBranch->id)
            ->assertJsonPath('total', '200.00')
            ->json('id');

        $this->postJson("/api/orders/{$orderMainId}/pay", [
            'payment_method' => Order::PAYMENT_CASH,
            'amount_paid' => 200,
        ])->assertOk();

        // Act as pinned BGC Cashier: must see BGC tables only and cannot cross into Branch 1
        Sanctum::actingAs($bgcCashier);
        $this->getJson('/api/branches')->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $branch2Id);
        $this->getJson('/api/tables?branch_id='.$mainBranch->id)->assertForbidden();
        $this->getJson("/api/orders/{$orderMainId}")->assertForbidden();

        // Ordering at BGC uses BGC pricing rules (Non-VAT + 10% dine-in service charge on 2x200=400 -> 440.00) and BGC stock
        $orderBgc = $this->postJson('/api/orders', [
            'order_type' => Order::TYPE_DINE_IN,
            'table_id' => $branch2Table->id,
            'items' => [['menu_item_id' => $dish->id, 'quantity' => 2]],
        ])->assertCreated()
            ->assertJsonPath('branch_id', $branch2Id)
            ->assertJsonPath('service_charge', '40.00')
            ->assertJsonPath('vat_amount', '0.00')
            ->assertJsonPath('total', '440.00')
            ->json();

        $orderBgcId = (int) $orderBgc['id'];
        $this->postJson("/api/orders/{$orderBgcId}/pay", [
            'payment_method' => Order::PAYMENT_GCASH,
            'amount_paid' => 440,
            'reference_no' => 'GCASH-BGC-1',
        ])->assertOk();

        // Dish sold out on BGC (daily_stock=0) while Branch 1 STILL has 1 portion remaining!
        $this->getJson('/api/menu-items')
            ->assertOk()
            ->assertJsonPath('0.daily_stock', 0)
            ->assertJsonPath('0.is_available', false);

        Sanctum::actingAs($owner);
        $this->withHeaders(['X-Branch-Id' => (string) $mainBranch->id])
            ->getJson('/api/menu-items')
            ->assertOk()
            ->assertJsonPath('0.daily_stock', 1)
            ->assertJsonPath('0.is_available', true);

        // Shift closeout on BGC calculates strictly BGC totals
        $this->withHeaders(['X-Branch-Id' => (string) $branch2Id])
            ->postJson('/api/shift-closeouts', [
                'opening_float' => 500,
                'actual_cash' => 500,
            ])
            ->assertCreated()
            ->assertJsonPath('branch_id', $branch2Id)
            ->assertJsonPath('net_sales', '440.00');

        $today = Carbon::now('Asia/Manila')->toDateString();

        // Sales report scoped by branch vs All Branches combined
        $this->getJson("/api/reports/sales?start_date={$today}&end_date={$today}&branch_id={$branch2Id}")
            ->assertOk()
            ->assertJsonPath('summary.total_sales', '440.00')
            ->assertJsonPath('summary.order_count', 1);

        $this->getJson("/api/reports/sales?start_date={$today}&end_date={$today}&branch_id=all")
            ->assertOk()
            ->assertJsonPath('summary.total_sales', '640.00')
            ->assertJsonPath('summary.order_count', 2);

        $this->getJson('/api/dashboard?branch_id=all')
            ->assertOk()
            ->assertJsonPath('today_sales', '640.00')
            ->assertJsonCount(2, 'branch_breakdown');

        // Per-branch price override + multi-branch Artisan daily stock reset
        $this->withHeaders(['X-Branch-Id' => (string) $branch2Id])
            ->patchJson("/api/menu-items/{$dish->id}/stock", [
                'daily_stock' => 0,
                'default_daily_stock' => 4,
                'price_override' => 235.50,
            ])
            ->assertOk()
            ->assertJsonPath('price', '235.50')
            ->assertJsonPath('daily_stock', 0)
            ->assertJsonPath('is_available', false);

        // Main branch keeps base price 200.00
        $this->withHeaders(['X-Branch-Id' => (string) $mainBranch->id])
            ->getJson('/api/menu-items')
            ->assertOk()
            ->assertJsonPath('0.price', '200.00');

        // Running CLI reset refreshes both Main Branch and BGC overrides
        $this->artisan('servio:reset-daily-stock')->assertSuccessful();

        $this->withHeaders(['X-Branch-Id' => (string) $branch2Id])
            ->getJson('/api/menu-items')
            ->assertOk()
            ->assertJsonPath('0.daily_stock', 4)
            ->assertJsonPath('0.is_available', true)
            ->assertJsonPath('0.price', '235.50');
    }
}
