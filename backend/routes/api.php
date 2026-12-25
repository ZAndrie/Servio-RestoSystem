<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\MenuItemController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\ShiftCloseoutController;
use App\Http\Controllers\StoreSettingController;
use App\Http\Controllers\TableController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public health check, initial System Admin (Owner) setup, store settings, & login endpoints
Route::get('/health', HealthController::class)->middleware('throttle:60,1');
Route::get('/setup/status', [SetupController::class, 'status'])->middleware('throttle:60,1');
Route::post('/setup/admin', [SetupController::class, 'createAdmin'])->middleware('throttle:setup');
Route::get('/settings', [StoreSettingController::class, 'show'])->middleware('throttle:60,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:password-reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:password-reset');

// Protected API endpoints (Sanctum token + active staff account + general API rate ceiling)
Route::middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function (): void {
    // Auth & session endpoints remain reachable even when must_change_password is true
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/logout-all', [AuthController::class, 'logoutAll'])->middleware('throttle:sensitive-write');
    Route::get('/sessions', [AuthController::class, 'sessions']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/change-password', [AuthController::class, 'changePassword'])->middleware('throttle:password-change');

    // Operational API endpoints require temporary passwords to be changed first
    Route::middleware('password.changed')->group(function (): void {
        // Staff & Users (Admin only; System Admin / Owner restrictions enforced in controller)
        Route::middleware('role:admin')->group(function (): void {
            Route::get('/users', [UserController::class, 'index']);
            Route::post('/users', [UserController::class, 'store'])->middleware('throttle:sensitive-write');
            Route::get('/users/{user}', [UserController::class, 'show']);
            Route::put('/users/{user}', [UserController::class, 'update'])->middleware('throttle:sensitive-write');
            Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->middleware('throttle:sensitive-write');
            Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->middleware('throttle:sensitive-write');
            Route::delete('/users/{user}', [UserController::class, 'destroy'])->middleware('throttle:sensitive-write');
        });

        // Categories (GET: all authenticated roles; write: Admin only)
        Route::get('/categories', [CategoryController::class, 'index']);
        Route::get('/categories/{category}', [CategoryController::class, 'show']);
        Route::middleware('role:admin')->group(function (): void {
            Route::post('/categories', [CategoryController::class, 'store']);
            Route::put('/categories/{category}', [CategoryController::class, 'update']);
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);
        });

        // Menu Items (GET: all authenticated roles; write, availability & stock: Admin only)
        Route::get('/menu-items', [MenuItemController::class, 'index']);
        Route::get('/menu-items/{menuItem}', [MenuItemController::class, 'show']);
        Route::middleware('role:admin')->group(function (): void {
            Route::post('/menu-items/reset-daily-stock', [MenuItemController::class, 'resetDailyStock']);
            Route::post('/menu-items', [MenuItemController::class, 'store']);
            Route::put('/menu-items/{menuItem}', [MenuItemController::class, 'update']);
            Route::delete('/menu-items/{menuItem}', [MenuItemController::class, 'destroy']);
            Route::patch('/menu-items/{menuItem}/availability', [MenuItemController::class, 'updateAvailability']);
            Route::patch('/menu-items/{menuItem}/stock', [MenuItemController::class, 'updateStock']);
        });

        // Tables & Floor Management (Hostess manages seating; Cashier reads tables for POS switcher; Admin creates/edits/deletes)
        Route::get('/tables', [TableController::class, 'index'])
            ->middleware('role:hostess,cashier,admin');
        Route::middleware('role:admin')->group(function (): void {
            Route::post('/tables', [TableController::class, 'store']);
            Route::put('/tables/{table}', [TableController::class, 'update']);
            Route::delete('/tables/{table}', [TableController::class, 'destroy']);
        });
        Route::middleware('role:hostess,admin')->group(function (): void {
            Route::patch('/tables/{table}/occupy', [TableController::class, 'occupy']);
            Route::patch('/tables/{table}/release', [TableController::class, 'release']);
        });

        // Orders (Pay-First, Dine-After + KDS)
        Route::get('/orders', [OrderController::class, 'index'])
            ->middleware('role:hostess,cashier,kitchen,admin');
        Route::get('/orders/reference/{orderRef}', [OrderController::class, 'findByReference'])
            ->middleware('role:hostess,cashier,kitchen,admin');
        Route::get('/orders/{order}', [OrderController::class, 'show'])
            ->middleware('role:hostess,cashier,kitchen,admin');
        Route::post('/orders', [OrderController::class, 'store'])
            ->middleware('role:hostess,cashier,admin');
        Route::put('/orders/{order}/items', [OrderController::class, 'updateItems'])
            ->middleware('role:cashier,admin');
        Route::post('/orders/{order}/add-items', [OrderController::class, 'addItems'])
            ->middleware('role:cashier,admin');
        Route::post('/orders/{order}/pay', [OrderController::class, 'pay'])
            ->middleware('role:cashier,admin');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])
            ->middleware('role:cashier,admin');
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])
            ->middleware('role:kitchen,hostess,cashier,admin');
        Route::get('/orders/{order}/payments', [OrderController::class, 'payments'])
            ->middleware('role:cashier,admin');
        Route::post('/orders/{order}/refund', [OrderController::class, 'refund'])
            ->middleware(['role:admin', 'throttle:sensitive-write']);
        Route::get('/orders/{order}/logs', [OrderController::class, 'logs'])
            ->middleware('role:hostess,cashier,kitchen,admin');

        // Reports & Dashboard (Admin only for analytics/dashboard; Cashier & Admin for daily audit & shift closeouts)
        Route::get('/reports/daily', [ReportController::class, 'daily'])
            ->middleware('role:admin');
        Route::get('/reports/sales', [ReportController::class, 'sales'])
            ->middleware('role:admin');
        Route::get('/reports/insights', [ReportController::class, 'insights'])
            ->middleware('role:admin');
        Route::get('/reports/audit', [ReportController::class, 'audit'])
            ->middleware('role:cashier,admin');
        Route::get('/dashboard', [ReportController::class, 'dashboard'])
            ->middleware('role:admin');

        // Branches (GET: authenticated roles see accessible branches; write/delete: Store Owner only)
        Route::get('/branches', [BranchController::class, 'index'])
            ->middleware('role:hostess,cashier,kitchen,admin');
        Route::middleware('role:admin')->group(function (): void {
            Route::post('/branches', [BranchController::class, 'store'])->middleware('throttle:sensitive-write');
            Route::put('/branches/{branch}', [BranchController::class, 'update'])->middleware('throttle:sensitive-write');
            Route::delete('/branches/{branch}', [BranchController::class, 'destroy'])->middleware('throttle:sensitive-write');
        });

        // Store settings (Admin only) & shift closeouts (Cashier daily audit + Admin)
        Route::put('/settings', [StoreSettingController::class, 'update'])
            ->middleware(['role:admin', 'throttle:sensitive-write']);
        Route::get('/shift-closeouts', [ShiftCloseoutController::class, 'index'])
            ->middleware('role:cashier,admin');
        Route::post('/shift-closeouts', [ShiftCloseoutController::class, 'store'])
            ->middleware('role:cashier,admin');

        // Preset promos (read for POS/Cashier, full CRUD for Admin)
        Route::get('/promos', [PromoController::class, 'index'])
            ->middleware('role:hostess,cashier,admin');
        Route::middleware('role:admin')->group(function (): void {
            Route::post('/promos', [PromoController::class, 'store']);
            Route::put('/promos/{promo}', [PromoController::class, 'update']);
            Route::patch('/promos/{promo}/toggle', [PromoController::class, 'toggleActive']);
            Route::delete('/promos/{promo}', [PromoController::class, 'destroy']);
        });
    });
});
