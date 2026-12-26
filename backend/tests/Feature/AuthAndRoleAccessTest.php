<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Table;
use App\Models\User;
use App\Notifications\ServioResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthAndRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_fetch_profile_change_password_and_logout(): void
    {
        $user = User::factory()->admin()->mustChangePassword()->create([
            'name' => 'Maria Santos',
            'email' => 'admin@servio.local',
            'password' => 'secret123',
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'admin@servio.local',
            'password' => 'secret123',
        ]);

        $loginResponse->assertOk()
            ->assertJsonStructure([
                'token',
                'token_type',
                'user' => ['id', 'name', 'email', 'role', 'is_active', 'must_change_password'],
            ])
            ->assertJsonPath('user.email', 'admin@servio.local')
            ->assertJsonPath('user.is_active', true)
            ->assertJsonPath('user.must_change_password', true);

        $token = $loginResponse->json('token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'admin@servio.local');

        // First-login mandatory password change requires matching confirmation and clears must_change_password
        $this->withToken($token)
            ->postJson('/api/change-password', [
                'password' => 'newpass456',
                'password_confirmation' => 'wrongpass456',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        $this->withToken($token)
            ->postJson('/api/change-password', [
                'password' => 'newpass456',
                'password_confirmation' => 'newpass456',
            ])
            ->assertOk()
            ->assertJsonPath('user.must_change_password', false);

        $this->assertTrue(Hash::check('newpass456', $user->fresh()->password));
        $this->assertFalse($user->fresh()->must_change_password);

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk();

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertUnauthorized();
    }

    public function test_inactive_user_login_is_rejected_with_403(): void
    {
        User::factory()->kitchen()->inactive()->create([
            'email' => 'liza@servio.local',
            'password' => 'kitchen123',
        ]);

        $this->postJson('/api/login', [
            'email' => 'liza@servio.local',
            'password' => 'kitchen123',
        ])->assertForbidden()
            ->assertJsonStructure(['message']);
    }

    public function test_invalid_login_credentials_are_rejected(): void
    {
        User::factory()->hostess()->create([
            'email' => 'hostess1@servio.local',
            'password' => 'correctpass',
        ]);

        $this->postJson('/api/login', [
            'email' => 'hostess1@servio.local',
            'password' => 'wrongpass',
        ])->assertUnauthorized();
    }

    public function test_public_registration_is_removed_and_only_owner_can_create_accounts(): void
    {
        // Public self-registration endpoint no longer exists
        $this->postJson('/api/register', [
            'name' => 'Marco Villanueva',
            'email' => 'marco@servio.local',
            'password' => 'staffpass123',
            'role' => 'kitchen',
        ])->assertNotFound();

        $owner = User::factory()->owner()->create([
            'name' => 'Elena Reyes',
            'email' => 'owner@servio.local',
        ]);

        // Owner (System Admin) can create hostess, cashier, kitchen, and secondary admin accounts
        Sanctum::actingAs($owner);

        $createdAdmin = $this->postJson('/api/users', [
            'name' => 'Branch Admin',
            'email' => 'branch.admin@servio.local',
            'password' => 'temp1234',
            'role' => 'admin',
        ])->assertCreated()
            ->assertJsonPath('role', 'admin')
            ->assertJsonPath('is_owner', false)
            ->assertJsonPath('created_by', $owner->id)
            ->assertJsonPath('is_active', true)
            ->assertJsonPath('must_change_password', true);

        $this->postJson('/api/users', [
            'name' => 'Kitchen Cook',
            'email' => 'cook@servio.local',
            'password' => 'temp1234',
            'role' => 'kitchen',
        ])->assertCreated()
            ->assertJsonPath('role', 'kitchen')
            ->assertJsonPath('is_owner', false)
            ->assertJsonPath('created_by', $owner->id);

        // Secondary non-owner Admin (Manager) CAN create station staff (hostess/cashier/kitchen),
        // but CANNOT create another Admin account or tamper with the Owner
        $secondaryAdmin = User::query()->findOrFail($createdAdmin->json('id'));
        $secondaryAdmin->update(['must_change_password' => false]);
        Sanctum::actingAs($secondaryAdmin);

        $this->postJson('/api/users', [
            'name' => 'Manager Created Hostess',
            'email' => 'manager.hostess@servio.local',
            'password' => 'temp1234',
            'role' => 'hostess',
        ])->assertCreated()
            ->assertJsonPath('role', 'hostess')
            ->assertJsonPath('is_owner', false)
            ->assertJsonPath('created_by', $secondaryAdmin->id);

        $this->postJson('/api/users', [
            'name' => 'Unauthorized Second Admin',
            'email' => 'blocked.admin@servio.local',
            'password' => 'temp1234',
            'role' => 'admin',
        ])->assertForbidden();

        $this->putJson("/api/users/{$owner->id}", ['name' => 'Hijacked Owner'])->assertForbidden();
        $this->patchJson("/api/users/{$owner->id}/toggle-active")->assertForbidden();
        $this->postJson("/api/users/{$owner->id}/reset-password", ['password' => 'hacked123'])->assertForbidden();
        $this->deleteJson("/api/users/{$owner->id}")->assertForbidden();
    }

    public function test_first_run_setup_creates_initial_admin_and_locks_permanently(): void
    {
        $this->getJson('/api/setup/status')
            ->assertOk()
            ->assertJson(['needs_setup' => true]);

        // Invalid fields or mismatched password confirmation return 422 while setup is still unlocked
        $this->postJson('/api/setup/admin', [
            'name' => 'A',
            'email' => 'not-an-email',
            'password' => '123',
            'password_confirmation' => '123',
        ])->assertUnprocessable();

        $this->postJson('/api/setup/admin', [
            'name' => 'Elena Reyes',
            'email' => 'Owner@BistroManila.PH',
            'password' => 'ownerpass123',
            'password_confirmation' => 'mismatch123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        $setupResponse = $this->postJson('/api/setup/admin', [
            'name' => 'Elena Reyes',
            'email' => 'Owner@BistroManila.PH',
            'password' => 'ownerpass123',
            'password_confirmation' => 'ownerpass123',
        ]);

        $setupResponse->assertCreated()
            ->assertJsonStructure([
                'token',
                'token_type',
                'user' => ['id', 'name', 'email', 'role', 'is_owner', 'is_active', 'must_change_password'],
            ])
            ->assertJsonPath('user.email', 'owner@bistromanila.ph')
            ->assertJsonPath('user.role', 'admin')
            ->assertJsonPath('user.is_owner', true)
            ->assertJsonPath('user.is_active', true)
            ->assertJsonPath('user.must_change_password', false);

        $token = $setupResponse->json('token');
        $this->withToken($token)->getJson('/api/users')->assertOk();

        // Status immediately flips and further setup requests are permanently rejected with 403
        $this->getJson('/api/setup/status')
            ->assertOk()
            ->assertJson(['needs_setup' => false]);

        $this->postJson('/api/setup/admin', [
            'name' => 'Second Admin',
            'email' => 'second@bistromanila.ph',
            'password' => 'anotherpass123',
            'password_confirmation' => 'anotherpass123',
        ])->assertForbidden();

        $this->assertSame(1, User::query()->where('role', User::ROLE_ADMIN)->count());
    }

    public function test_unauthenticated_requests_are_blocked_on_protected_endpoints(): void
    {
        $this->getJson('/api/users')->assertUnauthorized();
        $this->getJson('/api/categories')->assertUnauthorized();
        $this->getJson('/api/menu-items')->assertUnauthorized();
        $this->getJson('/api/tables')->assertUnauthorized();
        $this->get('/api/tables')->assertUnauthorized()->assertJson(['message' => 'Unauthenticated.']);
        $this->getJson('/api/orders')->assertUnauthorized();
        $this->getJson('/api/dashboard')->assertUnauthorized();
        $this->getJson('/api/reports/daily')->assertUnauthorized();
        $this->postJson('/api/change-password', ['password' => 'newpass123'])->assertUnauthorized();
    }

    public function test_role_access_matrix_enforces_frontend_rbac(): void
    {
        $admin = User::factory()->admin()->create();
        $hostess = User::factory()->hostess()->create();
        $cashier = User::factory()->cashier()->create();
        $kitchen = User::factory()->kitchen()->create();

        $category = Category::query()->create(['name' => 'Dishes', 'slug' => 'dishes']);
        $menuItem = MenuItem::query()->create([
            'category_id' => $category->id,
            'name' => 'Adobo',
            'price' => 240.00,
            'is_available' => true,
        ]);
        $table = Table::query()->create([
            'table_number' => 'T-01',
            'capacity' => 4,
            'status' => Table::STATUS_AVAILABLE,
        ]);
        $order = Order::query()->create([
            'order_ref' => 'ORD-1001',
            'table_id' => $table->id,
            'user_id' => $hostess->id,
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_UNPAID,
            'total' => 240.00,
        ]);

        // Hostess cannot access admin endpoints OR counter payment endpoints
        Sanctum::actingAs($hostess);
        $this->getJson('/api/users')->assertForbidden();
        $this->postJson('/api/categories', ['name' => 'Blocked'])->assertForbidden();
        $this->postJson('/api/menu-items', [
            'category_id' => $category->id,
            'name' => 'Blocked Item',
            'price' => 50,
        ])->assertForbidden();
        $this->patchJson("/api/menu-items/{$menuItem->id}/availability", ['is_available' => false])->assertForbidden();
        $this->getJson('/api/reports/daily')->assertForbidden();
        $this->getJson('/api/reports/sales')->assertForbidden();
        $this->getJson('/api/dashboard')->assertForbidden();
        $this->postJson("/api/orders/{$order->id}/pay", [
            'payment_method' => 'cash',
            'amount_paid' => 240,
        ])->assertForbidden();
        // Hostess CAN access tables, menu, and orders
        $this->getJson('/api/categories')->assertOk();
        $this->getJson('/api/menu-items')->assertOk();
        $this->getJson('/api/tables')->assertOk();

        // Cashier can read tables for POS switcher, take orders & collect payment, but CANNOT manage tables or admin routes
        Sanctum::actingAs($cashier);
        $this->getJson('/api/users')->assertForbidden();
        $this->getJson('/api/dashboard')->assertForbidden();
        $this->patchJson("/api/tables/{$table->id}/occupy")->assertForbidden();
        $this->patchJson("/api/tables/{$table->id}/release")->assertForbidden();
        $this->postJson("/api/orders/{$order->id}/refund", ['reason' => 'Not admin'])->assertForbidden();
        $this->getJson('/api/tables')->assertOk();
        $this->getJson('/api/orders')->assertOk();
        $this->postJson("/api/orders/{$order->id}/pay", [
            'payment_method' => 'cash',
            'amount_paid' => 240,
        ])->assertOk();

        // Kitchen cannot access admin, tables, POS order creation, payment, cancel, dashboard, or reports
        Sanctum::actingAs($kitchen);
        $this->getJson('/api/users')->assertForbidden();
        $this->getJson('/api/tables')->assertForbidden();
        $this->patchJson("/api/tables/{$table->id}/release")->assertForbidden();
        $this->getJson('/api/dashboard')->assertForbidden();
        $this->getJson('/api/reports/daily')->assertForbidden();
        $this->postJson('/api/orders', [
            'table_id' => $table->id,
            'items' => [['menu_item_id' => $menuItem->id, 'quantity' => 1]],
        ])->assertForbidden();
        $this->postJson("/api/orders/{$order->id}/pay", [
            'payment_method' => 'cash',
            'amount_paid' => 240,
        ])->assertForbidden();
        $this->postJson("/api/orders/{$order->id}/cancel", [
            'reason' => 'Not allowed for kitchen',
        ])->assertForbidden();
        // Kitchen CAN read orders, categories, menu items
        $this->getJson('/api/orders')->assertOk();
        $this->getJson('/api/categories')->assertOk();
        $this->getJson('/api/menu-items')->assertOk();

        // Admin has full operational access across admin, floor, POS, and KDS
        Sanctum::actingAs($admin);
        $this->getJson('/api/users')->assertOk();
        $this->getJson('/api/reports/daily')->assertOk();
        $this->getJson('/api/dashboard')->assertOk();
        $this->getJson('/api/tables')->assertOk();
        $this->getJson('/api/orders')->assertOk();
    }

    public function test_must_change_password_blocks_operational_routes_and_voluntary_change_requires_current_password(): void
    {
        $staff = User::factory()->hostess()->mustChangePassword()->create([
            'email' => 'temp_hostess@servio.local',
            'password' => 'temp123',
        ]);

        $tokenA = $staff->createToken('tablet-a')->plainTextToken;
        $tokenB = $staff->createToken('tablet-b')->plainTextToken;

        // Operational endpoints blocked until temporary password is changed
        $this->withToken($tokenA)->getJson('/api/orders')->assertForbidden()
            ->assertJsonPath('must_change_password', true);
        $this->withToken($tokenA)->getJson('/api/menu-items')->assertForbidden();
        $this->withToken($tokenA)->getJson('/api/tables')->assertForbidden();

        // /me and /change-password remain accessible without current_password during first-login change
        $this->withToken($tokenA)->getJson('/api/me')->assertOk();
        $this->withToken($tokenA)->postJson('/api/change-password', [
            'password' => 'firstpass123',
            'password_confirmation' => 'firstpass123',
        ])->assertOk()
            ->assertJsonPath('user.must_change_password', false);

        // Other active tokens were revoked when password changed
        $this->app['auth']->forgetGuards();
        $this->withToken($tokenB)->getJson('/api/me')->assertUnauthorized();

        // Current token now passes operational endpoints
        $this->app['auth']->forgetGuards();
        $this->withToken($tokenA)->getJson('/api/menu-items')->assertOk();

        // Voluntary password change now requires current_password
        $this->withToken($tokenA)->postJson('/api/change-password', [
            'password' => 'secondpass123',
            'password_confirmation' => 'secondpass123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->withToken($tokenA)->postJson('/api/change-password', [
            'current_password' => 'wrongpass',
            'password' => 'secondpass123',
            'password_confirmation' => 'secondpass123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $tokenC = $staff->fresh()->createToken('tablet-c')->plainTextToken;

        $this->withToken($tokenA)->postJson('/api/change-password', [
            'current_password' => 'firstpass123',
            'password' => 'secondpass123',
            'password_confirmation' => 'secondpass123',
        ])->assertOk();

        $this->assertTrue(Hash::check('secondpass123', $staff->fresh()->password));
        $this->app['auth']->forgetGuards();
        $this->withToken($tokenC)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_inactive_user_with_existing_token_is_blocked_on_all_authenticated_routes(): void
    {
        $hostess = User::factory()->hostess()->create();
        $token = $hostess->createToken('existing')->plainTextToken;

        // Simulate deactivation without token revocation
        $hostess->update(['is_active' => false]);

        // First request returns 403 and immediately revokes all lingering tokens for the deactivated account
        $this->withToken($token)->getJson('/api/me')->assertForbidden();
        $this->assertSame(0, $hostess->tokens()->count());

        // Fresh request lifecycle rejects the deleted token with 401 Unauthenticated
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/categories')->assertUnauthorized();
        $this->withToken($token)->getJson('/api/menu-items')->assertUnauthorized();
    }

    public function test_login_endpoint_is_rate_limited(): void
    {
        User::factory()->hostess()->create([
            'email' => 'throttled@servio.local',
            'password' => 'correctpass1',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => 'throttled@servio.local',
                'password' => 'wrongpass1',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/login', [
            'email' => 'throttled@servio.local',
            'password' => 'wrongpass1',
        ])->assertTooManyRequests();
    }

    public function test_env_driven_system_admin_seeder_ignores_placeholders_and_provisions_owner_idempotently(): void
    {
        // Template placeholders must never create a user
        config()->set('servio.system_admin', [
            'name' => '<system_admin_name>',
            'email' => '<system_admin_email>',
            'password' => '<system_admin_password>',
        ]);

        $this->seed(\Database\Seeders\SystemAdminSeeder::class);
        $this->assertSame(0, User::query()->count());

        // Real untracked .env credentials provision an active Owner (System Admin) idempotently
        config()->set('servio.system_admin', [
            'name' => 'Servio Super Admin',
            'email' => 'SuperAdmin@Servio.Local',
            'password' => 'supersecret123',
        ]);

        $this->seed(\Database\Seeders\SystemAdminSeeder::class);
        $this->seed(\Database\Seeders\SystemAdminSeeder::class);

        $this->assertSame(1, User::query()->count());
        $owner = User::query()->firstOrFail();
        $this->assertSame('superadmin@servio.local', $owner->email);
        $this->assertSame(User::ROLE_ADMIN, $owner->role);
        $this->assertTrue($owner->is_owner);
        $this->assertTrue($owner->is_active);
        $this->assertFalse($owner->must_change_password);

        // Setup is now locked and the provisioned System Admin can sign in immediately
        $this->getJson('/api/setup/status')->assertOk()->assertJson(['needs_setup' => false]);
        $this->postJson('/api/login', [
            'email' => 'superadmin@servio.local',
            'password' => 'supersecret123',
        ])->assertOk()
            ->assertJsonPath('user.is_owner', true);
    }

    public function test_security_headers_safe_404_password_policy_and_multi_device_session_revocation(): void
    {
        $owner = User::factory()->owner()->create([
            'email' => 'sec.owner@servio.local',
            'password' => 'OwnerPass123',
        ]);

        // 1. Login emits strict security headers, no-store caching, expires_at, and role/owner abilities
        $loginA = $this->postJson('/api/login', [
            'email' => 'sec.owner@servio.local',
            'password' => 'OwnerPass123',
        ]);

        $loginA->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'")
            ->assertJsonStructure(['token', 'token_type', 'expires_at', 'user']);

        $this->assertStringContainsString('no-store', (string) $loginA->headers->get('Cache-Control'));

        $tokenA = $loginA->json('token');

        $loginB = $this->postJson('/api/login', [
            'email' => 'sec.owner@servio.local',
            'password' => 'OwnerPass123',
        ])->assertOk();
        $tokenB = $loginB->json('token');

        // 2. Missing Eloquent model returns safe generic 404 without leaking PHP namespace
        $notFound = $this->withToken($tokenA)->getJson('/api/orders/999999')
            ->assertNotFound()
            ->assertJson(['message' => 'Resource not found.']);
        $this->assertStringNotContainsString('App\\Models', $notFound->getContent());

        // 3. Password policy enforces min:8 + letters + numbers and blocks reusing current password
        $this->withToken($tokenA)->postJson('/api/users', [
            'name' => 'Weak Password Staff',
            'email' => 'weak@servio.local',
            'role' => 'hostess',
            'password' => '12345678',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->withToken($tokenA)->postJson('/api/users', [
            'name' => 'Letters Only Staff',
            'email' => 'letters@servio.local',
            'role' => 'hostess',
            'password' => 'abcdefgh',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->withToken($tokenA)->postJson('/api/change-password', [
            'current_password' => 'OwnerPass123',
            'password' => 'OwnerPass123',
            'password_confirmation' => 'OwnerPass123',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        // 4. GET /api/sessions lists both active sessions with scoped abilities; POST /api/logout-all revokes both
        $this->withToken($tokenA)->getJson('/api/sessions')
            ->assertOk()
            ->assertJsonCount(2, 'sessions')
            ->assertJsonPath('sessions.0.abilities', ['role:admin', 'owner']);

        $this->withToken($tokenA)->postJson('/api/logout-all')
            ->assertOk()
            ->assertJsonPath('revoked_sessions', 2);

        $this->assertSame(0, $owner->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->withToken($tokenB)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_self_serve_forgot_and_reset_password_flow_revokes_tokens(): void
    {
        Notification::fake();
        config(['app.frontend_url' => 'https://servio.example.com/']);

        $owner = User::factory()->owner()->create([
            'name' => 'Elena Reyes',
            'email' => 'owner.recover@servio.local',
            'password' => 'InitialPass123',
            'is_active' => true,
            'must_change_password' => true,
        ]);

        $inactive = User::factory()->cashier()->inactive()->create([
            'email' => 'inactive.recover@servio.local',
            'password' => 'OldPass123',
        ]);

        $existingToken = $owner->createToken('existing-device')->plainTextToken;
        $this->assertSame(1, $owner->tokens()->count());

        // Unknown & inactive emails return identical generic 200 without sending email (prevents enumeration)
        $this->postJson('/api/forgot-password', ['email' => 'nobody@servio.local'])
            ->assertOk()
            ->assertJsonStructure(['message']);
        $this->postJson('/api/forgot-password', ['email' => $inactive->email])
            ->assertOk()
            ->assertJsonStructure(['message']);

        Notification::assertNothingSent();

        // Active account receives ServioResetPasswordNotification pointing to frontend /reset-password
        $this->postJson('/api/forgot-password', ['email' => 'OWNER.RECOVER@servio.local'])
            ->assertOk();

        $capturedToken = null;
        Notification::assertSentTo($owner, ServioResetPasswordNotification::class, function (ServioResetPasswordNotification $notification) use ($owner, &$capturedToken): bool {
            $capturedToken = $notification->token;
            $mail = $notification->toMail($owner);
            $this->assertStringStartsWith('https://servio.example.com/reset-password?token=', (string) $mail->actionUrl);
            $this->assertStringContainsString(urlencode($owner->email), (string) $mail->actionUrl);

            return true;
        });

        $this->assertNotEmpty($capturedToken);

        // Wrong token or mismatched confirmation is rejected
        $this->postJson('/api/reset-password', [
            'token' => 'wrong-token-value',
            'email' => $owner->email,
            'password' => 'Recovered999',
            'password_confirmation' => 'Recovered999',
        ])->assertUnprocessable();

        $this->postJson('/api/reset-password', [
            'token' => $capturedToken,
            'email' => $owner->email,
            'password' => 'Recovered999',
            'password_confirmation' => 'Mismatch999',
        ])->assertUnprocessable();

        // Valid token resets password, clears must_change_password, and revokes all Sanctum tokens
        $this->postJson('/api/reset-password', [
            'token' => $capturedToken,
            'email' => $owner->email,
            'password' => 'Recovered999',
            'password_confirmation' => 'Recovered999',
        ])->assertOk();

        $owner->refresh();
        $this->assertTrue(Hash::check('Recovered999', $owner->password));
        $this->assertFalse((bool) $owner->must_change_password);
        $this->assertSame(0, $owner->tokens()->count());

        // Old token cannot authenticate; token cannot be reused
        $this->app['auth']->forgetGuards();
        $this->withToken($existingToken)->getJson('/api/me')->assertUnauthorized();

        $this->postJson('/api/reset-password', [
            'token' => $capturedToken,
            'email' => $owner->email,
            'password' => 'AnotherPass999',
            'password_confirmation' => 'AnotherPass999',
        ])->assertUnprocessable();
    }
}
