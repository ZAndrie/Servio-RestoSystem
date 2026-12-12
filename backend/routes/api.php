<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\MenuItemController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\TableController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public health check, initial owner setup, store settings, & authentication endpoints
Route::get('/health', HealthController::class)->middleware('throttle:60,1');
Route::get('/setup/status', [SetupController::class, 'status'])->middleware('throttle:60,1');
Route::post('/setup/admin', [SetupController::class, 'createAdmin'])->middleware('throttle:setup');
Route::get('/settings', [\App\Http\Controllers\StoreSettingController::class, 'show'])->middleware('throttle:60,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');

// Protected API endpoints (Sanctum token + active staff account required)
Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
    // Auth endpoints remain reachable even when must_change_password is true
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);

    // Operational API endpoints require temporary passwords to be changed first
    Route::middleware('password.changed')->group(function (): void {
        // Staff & Users (Admin only)
        Route::middleware('role:admin')->group(function (): void {
            Route::get('/users', [UserController::class, 'index']);
            Route::post('/users', [UserController::class, 'store']);
            Route::get('/users/{user}', [UserController::class, 'show']);
            Route::put('/users/{user}', [UserController::class, 'update']);
            Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive']);
            Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword']);
            Route::delete('/users/{user}', [UserController::class, 'destroy']);
        });

        // Categories (GET: all authenticated roles; write: Admin only)
        Route::get('/categories', [CategoryController::class, 'index']);
        Route::get('/categories/{category}', [CategoryController::class, 'show']);
        Route::middleware('role:admin')->group(function (): void {
            Route::post('/categories', [CategoryController::class, 'store']);
            Route::put('/categories/{category}', [CategoryController::class, 'update']);
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);
        });

        // Menu Items (GET: all authenticated roles; write & availability: Admin only)
        Route::get('/menu-items', [MenuItemController::class, 'index']);
        Route::get('/menu-items/{menuItem}', [MenuItemController::class, 'show']);
        Route::middleware('role:admin')->group(function (): void {
            Route::post('/menu-items', [MenuItemController::class, 'store']);
            Route::put('/menu-items/{menuItem}', [MenuItemController::class, 'update']);
            Route::delete('/menu-items/{menuItem}', [MenuItemController::class, 'destroy']);
            Route::patch('/menu-items/{menuItem}/availability', [MenuItemController::class, 'updateAvailability']);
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
        Route::get('/orders/{order}', [OrderController::class, 'show'])
            ->middleware('role:hostess,cashier,kitchen,admin');
        Route::post('/orders', [OrderController::class, 'store'])
            ->middleware('role:hostess,cashier,admin');
        Route::put('/orders/{order}/items', [OrderController::class, 'updateItems'])
            ->middleware('role:hostess,cashier,admin');
        Route::post('/orders/{order}/add-items', [OrderController::class, 'addItems'])
            ->middleware('role:hostess,cashier,admin');
        Route::post('/orders/{order}/pay', [OrderController::class, 'pay'])
            ->middleware('role:cashier,admin');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])
            ->middleware('role:hostess,cashier,admin');
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])
            ->middleware('role:kitchen,hostess,cashier,admin');
        Route::get('/orders/{order}/payments', [OrderController::class, 'payments'])
            ->middleware('role:cashier,admin');
        Route::post('/orders/{order}/refund', [OrderController::class, 'refund'])
            ->middleware('role:admin');
        Route::get('/orders/{order}/logs', [OrderController::class, 'logs'])
            ->middleware('role:hostess,cashier,kitchen,admin');

        // Reports & Dashboard (Admin only per Rev 2.0 RBAC Matrix)
        Route::get('/reports/daily', [ReportController::class, 'daily'])
            ->middleware('role:admin');
        Route::get('/reports/sales', [ReportController::class, 'sales'])
            ->middleware('role:admin');
        Route::get('/reports/insights', [ReportController::class, 'insights'])
            ->middleware('role:admin');
        Route::get('/reports/audit', [ReportController::class, 'audit'])
            ->middleware('role:admin');
        Route::get('/dashboard', [ReportController::class, 'dashboard'])
            ->middleware('role:admin');

        // Store settings & shift closeouts (Admin only)
        Route::put('/settings', [\App\Http\Controllers\StoreSettingController::class, 'update'])
            ->middleware('role:admin');
        Route::get('/shift-closeouts', [\App\Http\Controllers\ShiftCloseoutController::class, 'index'])
            ->middleware('role:admin');
        Route::post('/shift-closeouts', [\App\Http\Controllers\ShiftCloseoutController::class, 'store'])
            ->middleware('role:admin');

        // Preset promos (read for POS/Cashier, full CRUD for Admin)
        Route::get('/promos', [\App\Http\Controllers\PromoController::class, 'index'])
            ->middleware('role:hostess,cashier,admin');
        Route::post('/promos', [\App\Http\Controllers\PromoController::class, 'store'])
            ->middleware('role:admin');
        Route::put('/promos/{promo}', [\App\Http\Controllers\PromoController::class, 'update'])
            ->middleware('role:admin');
        Route::patch('/promos/{promo}/toggle', [\App\Http\Controllers\PromoController::class, 'toggleActive'])
            ->middleware('role:admin');
        Route::delete('/promos/{promo}', [\App\Http\Controllers\PromoController::class, 'destroy'])
            ->middleware('role:admin');

        // Dish daily stock counter update (Admin only)
        Route::patch('/menu-items/{menuItem}/stock', [\App\Http\Controllers\MenuItemController::class, 'updateStock'])
            ->middleware('role:admin');
    });
});
