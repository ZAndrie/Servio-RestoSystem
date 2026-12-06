# Servio — Backend Architecture, Hardening & Implementation Report

**Document Scope:** Complete technical reference for the Servio Laravel 12 REST API (`backend/`), aligned with the *Servio Project Analysis & Technical Specification Report (Rev 2.0)*.  
**Date:** December 6, 2026  
**Verification Baseline:** **30 / 30 PHPUnit tests passing (495 assertions)**; all 12 migrations verified on MariaDB 10.4 (XAMPP, port `3308`) and SQLite (`:memory:`).

---

## 1. Executive Summary

Servio is a LAN-first **Pay-First, Dine-After** Restaurant Order Management System, Point of Sale (POS), and Kitchen Display System (KDS) built on three tiers:

| Tier | Stack | Responsibility |
| :--- | :--- | :--- |
| **Frontend SPA** | Vue 3.5 + TypeScript + `@vuetify/v0` + Tailwind v4 | Visual dining room, one-tap POS, upfront billing & 80 mm thermal receipts, full-screen dark KDS, menu & staff management, sales reporting |
| **Backend API** | Laravel 12 (PHP 8.2+) + Laravel Sanctum 4.5 | Stateless Bearer-token REST API, RBAC & security middleware, server-side pricing & BIR discounts, atomic locking, split payments/refunds, audit logs, dish photo storage |
| **Database** | MySQL / MariaDB (InnoDB, `Asia/Manila` UTC+8) | 8 normalized domain tables + Sanctum token table with strict referential integrity and composite indexes |

### Key Architectural Guarantees
- **Pay-First Gate:** Orders created via `POST /api/orders` start as `payment_status = 'unpaid'`. Kitchen clients are strictly blocked server-side from seeing unpaid tickets and from starting prep until payment is confirmed.
- **Server-Authoritative Pricing & Snapshots:** Client totals are never trusted. Prices are read from `menu_items.price`, snapshotted into `order_items.unit_price`, and computed in exact integer cents on the server.
- **Server-Side Kitchen Privacy:** Kitchen accounts receive a dedicated `KitchenOrderResource` that strips all prices, totals, payment details, and staff PII while enforcing `payment_status = 'paid'` and active KDS statuses (`pending`, `preparing`, `ready`).
- **Concurrency & Wi-Fi Resilience:** All mutating order/table operations run inside atomic `DB::transaction()` blocks using a single lock order (**`tables` → `orders`**) to prevent InnoDB deadlocks, and `POST /api/orders` supports `Idempotency-Key` deduplication against flaky Wi-Fi retries.

---

## 2. Database Architecture & Data Dictionary

### 2.1 Entity-Relationship Diagram (8 Domain Tables + Tokens)

```mermaid
erDiagram
    USERS ||--o{ ORDERS : "creates (user_id, RESTRICT)"
    USERS ||--o{ ORDERS : "cancels (cancelled_by, SET NULL)"
    USERS ||--o{ PAYMENTS : "processes (processed_by, SET NULL)"
    USERS ||--o{ ORDER_STATUS_LOGS : "records (changed_by, SET NULL)"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "authenticates (morphs)"
    CATEGORIES ||--o{ MENU_ITEMS : "groups (category_id, RESTRICT)"
    TABLES ||--o{ ORDERS : "hosts (table_id, nullable, RESTRICT)"
    ORDERS ||--o| TABLES : "active_order_id (SET NULL)"
    ORDERS ||--|{ ORDER_ITEMS : "contains (order_id, CASCADE)"
    ORDERS ||--o{ PAYMENTS : "settled by (order_id, CASCADE)"
    ORDERS ||--o{ ORDER_STATUS_LOGS : "audited by (order_id, CASCADE)"
    MENU_ITEMS ||--o{ ORDER_ITEMS : "referenced by (menu_item_id, RESTRICT)"

    USERS {
        bigint id PK
        string name "100"
        string username UK "50"
        string password "bcrypt"
        enum role "admin|waiter|kitchen"
        boolean is_active "default true"
        boolean must_change_password "default false"
        timestamp created_at
        timestamp updated_at
    }

    CATEGORIES {
        bigint id PK
        string name UK "100"
        string slug UK "100"
    }

    MENU_ITEMS {
        bigint id PK
        bigint category_id FK
        string name "150"
        text description "nullable"
        decimal price "8,2"
        boolean is_available "default true"
        boolean is_popular "default false"
        string image "255 nullable"
        enum artwork "bowl|plate|glass|dessert"
        timestamp created_at
        timestamp updated_at
    }

    TABLES {
        bigint id PK
        string table_number UK "10"
        tinyint capacity "default 4"
        enum status "available|occupied"
        bigint active_order_id FK "nullable SET NULL"
        string active_order_ref "20 nullable"
    }

    ORDERS {
        bigint id PK
        string order_ref UK "20 nullable"
        enum order_type "dine_in|takeout"
        bigint table_id FK "nullable RESTRICT"
        string customer_name "100 nullable"
        bigint user_id FK "RESTRICT"
        enum status "pending|preparing|ready|served|paid|cancelled"
        enum payment_status "unpaid|paid"
        decimal subtotal "10,2"
        enum discount_type "none|senior|pwd|promo"
        decimal discount_amount "10,2"
        decimal vat_amount "10,2"
        decimal service_charge "10,2 nullable"
        decimal total "10,2"
        enum payment_method "cash|gcash|card nullable"
        decimal amount_paid "10,2 nullable"
        decimal change_amount "10,2 nullable"
        string cancellation_reason "255 nullable"
        bigint cancelled_by FK "nullable SET NULL"
        timestamp cancelled_at "nullable"
        timestamp paid_at "nullable"
        timestamp created_at
        timestamp updated_at
    }

    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK "CASCADE"
        bigint menu_item_id FK "RESTRICT"
        decimal unit_price "8,2 snapshot"
        uint quantity "1..999"
        string notes "255 nullable"
    }

    PAYMENTS {
        bigint id PK
        bigint order_id FK "CASCADE"
        enum type "charge|refund"
        enum payment_method "cash|gcash|card"
        decimal amount "10,2 applied"
        decimal tendered_amount "10,2"
        decimal change_amount "10,2"
        string reference_no "100 nullable"
        string notes "255 nullable"
        bigint processed_by FK "nullable SET NULL"
        timestamp paid_at
        timestamp created_at
        timestamp updated_at
    }

    ORDER_STATUS_LOGS {
        bigint id PK
        bigint order_id FK "CASCADE"
        string from_status "20 nullable"
        string to_status "20"
        bigint changed_by FK "nullable SET NULL"
        string notes "255 nullable"
        timestamp changed_at
    }
```

### 2.2 Indexing Strategy
- **`orders`**:
  - `orders_payment_status_paid_at_idx` (`payment_status`, `status`, `paid_at`) — accelerates 3.5s KDS polling and `Asia/Manila` sales range queries.
  - `orders_table_status_idx` (`table_id`, `status`) — accelerates table release/cancel occupancy checks.
  - `orders_status_cancelled_at_idx` (`status`, `cancelled_at`) — accelerates daily cancellation totals.
  - `orders_order_type_status_idx` (`order_type`, `status`) — accelerates dine-in vs. takeout queue filtering.
- **`payments`**:
  - `payments_order_type_idx` (`order_id`, `type`) and `payments_type_paid_at_idx` (`type`, `paid_at`).
- **`order_status_logs`**:
  - `order_status_logs_order_changed_at_idx` (`order_id`, `changed_at`) and `order_status_logs_status_changed_at_idx` (`to_status`, `changed_at`).

### 2.3 Chronological Migration Inventory (12 Migrations)
Located in `backend/database/migrations/`:

1. `0001_01_01_000000_create_users_table.php` — Staff accounts (`role`, `is_active`, `must_change_password`).
2. `2026_01_01_000001_create_categories_table.php` — Menu categories (`name`, `slug`).
3. `2026_01_01_000002_create_menu_items_table.php` — Menu catalog (`price`, `is_available`, `is_popular`, `image`, `artwork`).
4. `2026_01_01_000003_create_tables_table.php` — Floor tables (`table_number`, `capacity`, `status`, `active_order_id`, `active_order_ref`).
5. `2026_01_01_000004_create_orders_table.php` — Core Pay-First orders table.
6. `2026_01_01_000005_create_order_items_table.php` — Order line items with snapshotted `unit_price`.
7. `2026_11_20_054233_create_personal_access_tokens_table.php` — Laravel Sanctum bearer tokens.
8. `2026_11_27_000001_harden_orders_and_tables_schema.php` — Adds `orders.cancelled_at`, composite indexes on `orders`, and `tables.active_order_id` foreign key (`nullOnDelete()`).
9. `2026_12_06_000001_add_takeout_and_discount_columns_to_orders_table.php` — Makes `orders.table_id` nullable and adds `order_type`, `customer_name`, `subtotal`, `discount_type`, `discount_amount`, `vat_amount` (safely breaks circular `tables ↔ orders` FK during alteration for MariaDB 10.4 compatibility).
10. `2026_12_06_000002_create_payments_table.php` — Multi-tender charges, GCash/card reference numbers, and refund ledger.
11. `2026_12_06_000003_create_order_status_logs_table.php` — Chronological KDS & order status audit trail.
12. `2026_12_06_000004_add_change_amount_to_orders_table.php` — Persists `orders.change_amount` (`decimal(10,2)`) for Rev 2.0 Data Dictionary parity and backfills existing paid rows.

---

## 3. Pay-First Business Rules & Financial Math

### 3.1 Order Lifecycle State Machine

```mermaid
stateDiagram-v2
    [*] --> UnpaidPending : "POST /orders (dine_in locks table; takeout leaves table_id null)"
    UnpaidPending --> UnpaidPending : "PUT /orders/{id}/items or POST /add-items"
    UnpaidPending --> Cancelled : "POST /orders/{id}/cancel or Admin force-release"
    UnpaidPending --> PaidPending : "POST /orders/{id}/pay (writes payments + status log)"
    PaidPending --> PaidPreparing : "PATCH /status (kitchen or admin)"
    PaidPreparing --> PaidReady : "PATCH /status (kitchen or admin)"
    PaidReady --> PaidServed : "PATCH /status (waiter or admin)"
    PaidServed --> PaidArchived : "PATCH /tables/{id}/release or PATCH /status=paid"
    PaidPending --> Cancelled : "POST /cancel (auto-writes refund ledger)"
    PaidPreparing --> Cancelled : "POST /cancel (auto-writes refund ledger)"
    PaidReady --> Cancelled : "POST /cancel (auto-writes refund ledger)"
    PaidServed --> Cancelled : "POST /cancel (auto-writes refund ledger)"
    PaidArchived --> [*]
    Cancelled --> [*]
```

### 3.2 Philippine BIR Pricing, VAT & Discount Calculation
All menu prices are treated as **12% VAT-inclusive** (`Order::VAT_RATE = 0.12`), calculated in exact integer cents in `OrderController::computePricing()`:

| `discount_type` | Formula | Example (`subtotal = ₱112.00`) |
| :--- | :--- | :--- |
| `none` | `total = subtotal`; `vat = subtotal - round(subtotal / 1.12)`; `discount = 0` | `subtotal = 112.00`, `vat = 12.00`, `discount = 0.00`, **`total = 112.00`** |
| `senior` / `pwd` | `vat_exempt = round(subtotal / 1.12)`; `discount = round(vat_exempt * 0.20)`; `vat = 0`; `total = vat_exempt - discount` | `subtotal = 112.00`, `vat = 0.00`, `discount = 20.00`, **`total = 80.00`** |
| `promo` | `discount = clamp(0..subtotal)`; `total = subtotal - discount`; `vat = total - round(total / 1.12)` | `discount = 12.00` → `total = 100.00`, `vat = 10.71` |

### 3.3 Split Payments & Refund Ledger Allocation
`POST /api/orders/{order}/pay` supports both single-tender (`{ payment_method, amount_paid, reference_no? }`) and split-tender (`{ payments: [{ payment_method, amount_paid, reference_no?, notes? }, ...] }`):
- **Validation:** Combined `amount_paid` must be `>= orders.total`. Digital tenders (`gcash`, `card`) cannot exceed `orders.total`, and all-digital payments must match `orders.total` exactly.
- **Allocation:** Digital legs apply in full first (`change_amount = 0.00`), and cash legs absorb the remaining balance plus any change returned. The sum of applied `payments.amount` always equals `orders.total`.
- **Refunds:**
  - Cancelling an already-paid order (`POST /api/orders/{order}/cancel`) automatically inserts matching `type = 'refund'` rows in `payments` for any unrefunded balance.
  - Admins can issue partial or full refunds via `POST /api/orders/{order}/refund` up to the remaining refundable balance (`charged_total - refunded_total`).

### 3.4 Concurrency, Lock Ordering & Idempotency
- **Single Lock Hierarchy:** Every transaction touching both `tables` and `orders` (`store`, `pay`, `cancel`, `updateStatus`, `refund`, `TableController::occupy`, `TableController::release`) locks the parent **`tables` row first (`lockForUpdate`)** before locking **`orders` rows**, eliminating circular InnoDB deadlocks.
- **Wi-Fi Retry Protection:** Passing an optional `Idempotency-Key` header (≤ 128 chars) on `POST /api/orders` acquires a per-user `Cache::lock` and caches the created order ID for 10 minutes. Retried requests return `200 OK` with `X-Idempotent-Replay: true` and the original order instead of creating duplicates.

---

## 4. Security, Authentication & Complete API Reference

### 4.1 Security Middleware Stack
Configured in `backend/bootstrap/app.php`, `backend/app/Providers/AppServiceProvider.php`, and `backend/routes/api.php`:
- `throttle:login` — 10 login attempts per minute keyed by `strtolower(username)|ip` (returns `429`).
- `auth:sanctum` — Validates Bearer token (default `SANCTUM_EXPIRATION=720` minutes / 12-hour shift).
- `active` (`EnsureUserIsActive`) — Applied to **all** authenticated routes; rejects deactivated staff (`is_active = false`) with `403`.
- `password.changed` (`EnsurePasswordChanged`) — Applied to all operational routes; blocks staff with `must_change_password = true` (`403`) until they update their password via `POST /api/change-password`.
- `role:<roles>` (`RoleMiddleware`) — Enforces endpoint RBAC per role (`admin`, `waiter`, `kitchen`).

### 4.2 Complete API Inventory (40 Routes)

| Module | Method | Endpoint | Allowed Roles | Key Behavior & Safeguards |
| :--- | :--- | :--- | :--- | :--- |
| **System** | `GET` | `/api/health` | Public (`60/min`) | Verifies MySQL connectivity (`SELECT 1`), returns `Asia/Manila` timestamp (`200` or `503`) |
| **Auth** | `POST` | `/api/login` | Public (`10/min`) | Rejects inactive accounts (`403`); returns Bearer token + user |
| **Auth** | `POST` | `/api/logout` | All active auth | Revokes current access token |
| **Auth** | `GET` | `/api/me` | All active auth | Returns authenticated staff profile |
| **Auth** | `POST` | `/api/change-password` | All active auth | Requires `current_password` when `must_change_password=false`; revokes all other sessions |
| **Staff** | `GET` | `/api/users` | `admin` | Lists all staff accounts |
| **Staff** | `POST` | `/api/users` | `admin` | Creates staff (`is_active=true`, `must_change_password=true`) |
| **Staff** | `GET` | `/api/users/{user}` | `admin` | Fetches single staff account |
| **Staff** | `PUT` | `/api/users/{user}` | `admin` | Blocks self-role-demotion (`422`); revokes tokens on role/password edit; forces password change when resetting another user's password |
| **Staff** | `PATCH` | `/api/users/{user}/toggle-active` | `admin` | Blocks self-deactivation (`422`); revokes all tokens on deactivation |
| **Staff** | `POST` | `/api/users/{user}/reset-password` | `admin` | Sets temporary password (`must_change_password=true`) and revokes all tokens |
| **Staff** | `DELETE` | `/api/users/{user}` | `admin` | Blocks self-delete (`422`) and returns `409` if staff has orders |
| **Categories** | `GET` | `/api/categories`, `/api/categories/{id}` | All active auth | Lists categories with `menu_items_count` or loads items |
| **Categories** | `POST/PUT/DELETE` | `/api/categories`, `/api/categories/{id}` | `admin` | Validates unique `slug` (`422`); blocks delete if items exist (`409`) |
| **Menu** | `GET` | `/api/menu-items`, `/api/menu-items/{id}` | All active auth | Filters by `?category_id=` and `?is_available=` |
| **Menu** | `POST` | `/api/menu-items` | `admin` | Supports JSON or `multipart/form-data` image upload (JPG/PNG/WebP ≤ 5 MB); blocks raw `/storage/...` string injection |
| **Menu** | `PUT` / `POST` (`_method=PUT`) | `/api/menu-items/{id}` | `admin` | Replaces/removes owned photos safely after DB update; preserves raw `/storage/...` path on echoed URLs |
| **Menu** | `DELETE` | `/api/menu-items/{id}` | `admin` | Returns `409` if referenced by orders; deletes photo only *after* DB delete succeeds |
| **Menu** | `PATCH` | `/api/menu-items/{id}/availability` | `admin` | Flips `is_available` if body empty, or sets explicit boolean |
| **Tables** | `GET` | `/api/tables` | `waiter`, `admin` | Eager-loads `activeOrder.table` & `activeOrder.user` (constant query count, no N+1) |
| **Tables** | `PATCH` | `/api/tables/{table}/occupy` | `waiter`, `admin` | Verifies `order.table_id === table.id` and active status; derives `active_order_ref` from server |
| **Tables** | `PATCH` | `/api/tables/{table}/release` | `waiter`, `admin` | Archives served paid orders & frees table; `force: true` is **`admin`-only** (`403` for waiters); logs all transitions |
| **Orders** | `GET` | `/api/orders` | `waiter`, `kitchen`, `admin` | Kitchen strictly scoped to paid `pending`/`preparing`/`ready` via `KitchenOrderResource`. Supports `?status=`, `?payment_status=`, `?order_type=`, `?active_only=`, `?date=`, `?since=`, `?per_page=` |
| **Orders** | `GET` | `/api/orders/{order}` | `waiter`, `kitchen`, `admin` | Returns `403` to `kitchen` for unpaid orders; strips financials for `kitchen` |
| **Orders** | `POST` | `/api/orders` | `waiter`, `admin` | Creates unpaid draft (`dine_in` or `takeout`), enforces `is_available`, caps `quantity ≤ 999`, computes BIR discounts/VAT, supports `allow_occupied` & `Idempotency-Key` |
| **Orders** | `PUT` | `/api/orders/{order}/items` | `waiter`, `admin` | Replaces line items on unpaid orders; recomputes subtotal/discount/VAT/total |
| **Orders** | `POST` | `/api/orders/{order}/add-items` | `waiter`, `admin` | Appends items to **unpaid** orders only (`422` if already paid) |
| **Orders** | `POST` | `/api/orders/{order}/pay` | `waiter`, `admin` | Single or split `payments[]`; persists `orders.change_amount`, writes `payments` rows & `order_status_logs`, unlocks KDS |
| **Orders** | `POST` | `/api/orders/{order}/cancel` | `waiter`, `admin` | Mandatory reason (`min:3`), sets `cancelled_at`, auto-records refunds if paid, logs transition, syncs table |
| **Orders** | `PATCH` | `/api/orders/{order}/status` | `kitchen`, `waiter`, `admin` | Locked transaction; forward-only (`pending→preparing→ready→served→paid`) on paid orders; logs transition; syncs table on `paid`; strips financials for `kitchen` |
| **Payments** | `GET` | `/api/orders/{order}/payments` | `waiter`, `admin` | Returns full charge/refund ledger + `charged_total`, `refunded_total`, `net_paid` |
| **Payments** | `POST` | `/api/orders/{order}/refund` | `admin` | Issues partial or full refund up to remaining refundable balance; writes status audit log |
| **Audit** | `GET` | `/api/orders/{order}/logs` | `waiter`, `kitchen`, `admin` | Returns chronological `order_status_logs` + KDS metrics (`kitchen_wait_seconds`, `prep_seconds`, `total_cycle_seconds`) |
| **Reports** | `GET` | `/api/reports/daily`, `/api/reports/sales` | `admin` | Single `?date=` or range `?start_date=&end_date=` (`Asia/Manila`, max 366 days) with `daily_breakdown`, split payment method totals, discounts, refunds, `by_order_type`, and `items_sold` |
| **Reports** | `GET` | `/api/dashboard` | `admin` | Today's sales, paid/unpaid/active order counts, table summary, and 10 most recent orders |

---

## 5. Summary of Implemented Upgrades (Changelog)

### Phase 1 & 2 — Security, Pay-First Integrity, Concurrency & Performance (`5a1cc78`)
- Closed the Pay-First loophole in `OrderController::addItems()` (blocked modifying already-paid orders).
- Added `EnsureUserIsActive`, `EnsurePasswordChanged`, `throttle:login` (`10/min`), Sanctum token expiration (`720` min), voluntary `current_password` verification + other-session revocation, and admin self-role-demotion protection.
- Wrapped `OrderController::updateStatus()` in a locked transaction and synced `tables` automatically on `served → paid`.
- Standardized lock acquisition order to **`tables` → `orders`** across all order/table mutations to eliminate InnoDB deadlocks.
- Hardened `TableController::occupy()` (ownership/status validation, server-derived `order_ref`), restricted `release(force=true)` to `admin`, and fixed the 2N query N+1 on `GET /api/tables`.
- Added `orders.cancelled_at`, composite indexes on `orders`, `tables.active_order_id` FK (`SET NULL`), quantity upper bound (`max:999`), unique category slug validation (`422`), safe menu photo deletion order & path validation, dynamic LAN host resolution in `MenuItem::getImageAttribute()`, and opt-in filtering/pagination on `GET /api/orders`.

### Phase 3A — Commercial Restaurant Schema Expansion (`c12f338`)
- Added nullable `orders.table_id`, `order_type` (`dine_in`/`takeout`), `customer_name`, `subtotal`, `discount_type` (`none`/`senior`/`pwd`/`promo`), `discount_amount`, and `vat_amount` with BIR 20% VAT-exempt Senior/PWD math.
- Added the `payments` table & `Payment` model supporting split/multi-tender payments, GCash/card reference numbers, automatic cancellation refunds, `GET /api/orders/{id}/payments`, and Admin-only `POST /api/orders/{id}/refund`.
- Added the `order_status_logs` table & `OrderStatusLog` model with automatic logging across order creation, payment, status advances, cancellation, refunds, and table clearing, exposed via `GET /api/orders/{id}/logs` with KDS prep duration metrics.
- Upgraded `ReportController::daily()` to attribute split payments accurately per method and report `discounts_total`, `refunds_total`, and `by_order_type`.
- Made `2026_12_06_000001` safe on MariaDB 10.4 by breaking circular `tables ↔ orders` foreign keys prior to altering `orders`.

### Phase 3B — Rev 2.0 PDF Spec Alignment & LAN Cutover Readiness
- Created `KitchenOrderResource` and enforced server-side Kitchen queue scoping (`payment_status='paid'`, `status IN ('pending','preparing','ready')`) with financial & PII stripping across `index`, `show`, and `updateStatus`.
- Restricted `GET /api/dashboard` to `admin` only (matching PDF Section 8 RBAC Matrix).
- Added `Asia/Manila` multi-day date-range sales reporting (`GET /api/reports/sales` + range support on `GET /api/reports/daily`) with `daily_breakdown` and a 366-day range guard.
- Enabled RFC-1918 private LAN origin patterns (`CORS_ALLOW_LAN=true`) in `config/cors.php` and added public `GET /api/health` for Wi-Fi tablet connectivity checks.
- Added `Idempotency-Key` order-creation deduplication (`Cache::lock`, 10-minute TTL, `X-Idempotent-Replay` header) on `POST /api/orders`.
- Persisted `orders.change_amount` (`decimal(10,2)`) directly in MySQL for Section 6 Data Dictionary parity and synced `backend/README.md` and `backend/.env.example`.

---

## 6. Offline LAN Deployment & Operations Guide

### 6.1 Local XAMPP Setup (MySQL on Port `3308`)
1. Start **MySQL** (port `3308`) and **Apache** in the XAMPP Control Panel.
2. In `backend/`:
   ```bat
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```
   *(If `php` is not on your Windows PATH, `.vscode/settings.json` adds `C:\xampp\php` automatically in new VS Code terminals, or invoke `C:\xampp\php\php.exe` directly.)*

### 6.2 Live Restaurant Wi-Fi Cutover (Step 3 of Rev 2.0 Spec)
1. Find the host PC's LAN IPv4 address via `ipconfig` (e.g., `192.168.1.50`).
2. Start the Laravel API bound to all network interfaces:
   ```bat
   php artisan serve --host=0.0.0.0 --port=8000
   ```
3. Ensure `CORS_ALLOW_LAN=true` is set in `backend/.env` (enabled by default in `config/cors.php`) and set `APP_DEBUG=false` for production operation.
4. Configure `frontend/.env.local`:
   ```env
   VITE_USE_MOCK=false
   VITE_API_BASE_URL=http://192.168.1.50:8000/api
   ```
5. Verify connectivity from any tablet on the same Wi-Fi by opening `http://192.168.1.50:8000/api/health` (`{"status":"ok","database":"connected",...}`).

### 6.3 Seeded Demo Accounts
| Role | Name | Username | Password | Status |
| :--- | :--- | :--- | :--- | :--- |
| Admin | Maria Santos | `admin` | `admin123` | Active |
| Waiter / Cashier | Ana Reyes | `waiter` | `waiter123` | Active |
| Kitchen | Ramon Cruz | `kitchen` | `kitchen123` | Active |
| Waiter / Cashier | Paolo Mendoza | `waiter_paolo` | `waiter123` | Active |
| Kitchen | Liza Bautista | `kitchen_liza` | `kitchen123` | Inactive (demo) |

---

## 7. Automated Verification Suite

Run from `backend/` with `php artisan test`:

| Test Suite | Coverage |
| :--- | :--- |
| `tests/Feature/AuthAndRoleAccessTest.php` | Login/logout/me, `403` inactive blocking on all routes, RBAC matrix (Admin/Waiter/Kitchen), `must_change_password` server enforcement, voluntary `current_password` + other-token revocation, `429` login rate limiting |
| `tests/Feature/MenuAndUserCrudTest.php` | Staff CRUD, token revocation on deactivate/role/password edits, self-lockout protections, category slug collision (`422`) & delete conflict (`409`), multipart dish photo upload/replace/remove, `/storage/...` injection guard, photo preservation on `409` delete |
| `tests/Feature/OrderLifecycleAndBusinessRulesTest.php` | Full Pay-First lifecycle, forged total rejection, price snapshotting, sold-out blocking, Extra Food (`allow_occupied`), `add-items` unpaid-only guard, `served → paid` table sync, `occupy` validation, Admin-only `force` release, quantity bounds, opt-in filters & pagination |
| `tests/Feature/TakeoutDiscountsPaymentsAndLogsTest.php` | Takeout orders without tables, BIR Senior/PWD 20% VAT-exempt & promo discounts, split Cash + GCash payments with reference numbers, Admin partial/full refunds, automatic cancellation refund ledger, `order_status_logs` & KDS timing metrics |
| `tests/Feature/PdfSpecAlignmentAndLanReadinessTest.php` | Kitchen-scoped `GET /api/orders` & financial stripping, unpaid `show()` `403`, multi-day `Asia/Manila` sales range & `daily_breakdown` + bounds validation, `Idempotency-Key` deduplication & per-user isolation, persisted `orders.change_amount`, `/api/health`, LAN CORS preflight |
| `tests/Feature/ReportsAndMigrationsTest.php` | Daily report & dashboard aggregates, `cancelled_at` day accuracy, idempotent seeders (5 users, 10 tables, 3 categories, 21 items), full `migrate:reset` + `migrate` across all 8 tables, constant-query N+1 check on `GET /api/tables` |

**Current Result:** `30 passed (495 assertions)` in ~1.4s.
