# Servio — Backend Architecture, Hardening & Implementation Report

**Document Scope:** Complete technical reference for the Servio Laravel 12 REST API (`backend/`), covering core POS/KDS operations, security hardening, thermal print settings, self-serve password recovery, and multi-branch isolation.  
**Date:** December 25, 2026  
**Verification Baseline:** **54 / 54 PHPUnit tests passing** across 10 test suites (including multi-branch isolation, self-serve password reset, and clean `migrate:reset` + `migrate` round-trip).

---

## 1. Executive Summary

Servio is a **Pay-First, Dine-After** Restaurant Order Management System, Point of Sale (POS), and Kitchen Display System (KDS) deployable both in cloud (`Vercel` + `Azure App Service Docker` + `Neon PostgreSQL`) and offline restaurant LAN (`MySQL 8 / MariaDB 10.4+` / `SQLite`):

| Tier | Stack | Responsibility |
| :--- | :--- | :--- |
| **Frontend SPA** | Vue 3.5 + TypeScript + `@vuetify/v0` + Tailwind CSS v4 | Visual dining room, one-tap POS, upfront billing & 80 mm browser/WebSerial/WebUSB thermal receipts, full-screen dark KDS, separated Orders & Order Archive, menu/stock/branch overrides/promo/staff management, multi-branch switching, shift closeouts, and active session controls |
| **Backend API** | Laravel 12 (PHP 8.4) + Laravel Sanctum 4 | Stateless Bearer-token REST API, email auth + forgot/reset password, System Admin (Owner) vs. Manager hierarchy, RBAC & branch scoping middleware, server-side pricing & BIR VAT/service charge/discounts, atomic locking, multi-branch daily stock resets, split payments/refunds, shift closeouts, insights & audit logs |
| **Database** | PostgreSQL (Neon) / MySQL 8 / MariaDB / SQLite (`Asia/Manila` UTC+8) | **13 domain tables** (`users`, `branches`, `branch_menu_items`, `categories`, `menu_items`, `tables`, `orders`, `order_items`, `payments`, `order_status_logs`, `store_settings`, `promos`, `shift_closeouts`) + Sanctum & password reset tables |

### Key Architectural Guarantees
- **Pay-First Gate:** Orders created via `POST /api/orders` start as `payment_status = 'unpaid'`. Kitchen clients are strictly blocked server-side from viewing unpaid tickets and from starting prep until payment is settled.
- **Server-Authoritative Pricing & Snapshots:** Client totals are never trusted. Prices are read from `menu_items.price`, snapshotted into `order_items.unit_price`, and computed in exact integer cents on the server alongside live `store_settings` (`vat_enabled`, `service_charge_rate`) and BIR statutory/promo discounts.
- **No Seeded Default Accounts & No Public Self-Registration:** Public `/api/register` is removed. The first **System Admin (Super Admin)** (`role = 'admin'`, `is_owner = true`) is created either via the one-time locked `/api/setup/admin` endpoint or via untracked `.env` variables (`SYSTEM_ADMIN_*`) consumed by `SystemAdminSeeder` / `php artisan servio:ensure-system-admin`. Only the System Admin can create new accounts and manage Admin (Manager) accounts.
- **Server-Side Kitchen Privacy:** Kitchen accounts receive a dedicated `KitchenOrderResource` that strips all prices, totals, payment details, and staff PII while enforcing `payment_status = 'paid'` and active KDS statuses (`pending`, `preparing`, `ready`).
- **Concurrency & Wi-Fi Resilience:** All mutating order, table, stock, and closeout operations run inside atomic `DB::transaction()` blocks using consistent lock ordering (**`tables` → `orders` → `menu_items` (sorted by `id ASC`)**) to prevent InnoDB deadlocks. Both `POST /api/orders` and `POST /api/shift-closeouts` support `Idempotency-Key` deduplication against spotty restaurant Wi-Fi retries.

---

## 2. Database Architecture & Data Dictionary

### 2.1 Entity-Relationship Diagram (11 Domain Tables + Tokens)

```mermaid
erDiagram
    USERS ||--o{ USERS : "creates (created_by, SET NULL)"
    USERS ||--o{ ORDERS : "creates (user_id, RESTRICT)"
    USERS ||--o{ ORDERS : "cancels (cancelled_by, SET NULL)"
    USERS ||--o{ PAYMENTS : "processes (processed_by, SET NULL)"
    USERS ||--o{ ORDER_STATUS_LOGS : "records (changed_by, SET NULL)"
    USERS ||--o{ SHIFT_CLOSEOUTS : "closes (closed_by, RESTRICT)"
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
        string email UK "150"
        string password "bcrypt"
        enum role "admin|hostess|cashier|kitchen"
        boolean is_owner "default false (System Admin)"
        bigint created_by FK "nullable SET NULL"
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
        int daily_stock "nullable (null=unlimited)"
        int low_stock_threshold "default 5"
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
        decimal service_charge "10,2 default 0"
        enum discount_type "none|senior|pwd|promo"
        decimal discount_amount "10,2"
        decimal vat_amount "10,2"
        decimal total "10,2"
        enum payment_method "cash|gcash|card nullable"
        decimal amount_paid "10,2 nullable"
        decimal change_amount "10,2 nullable"
        text cancellation_reason "nullable"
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
        decimal unit_price "8,2"
        int quantity
        string notes "255 nullable"
    }

    PAYMENTS {
        bigint id PK
        bigint order_id FK "CASCADE"
        enum type "charge|refund"
        enum payment_method "cash|gcash|card"
        decimal amount "10,2"
        decimal tendered_amount "10,2"
        decimal change_amount "10,2"
        string reference_no "100 nullable"
        string notes "255 nullable"
        bigint processed_by FK "nullable SET NULL"
        timestamp paid_at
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

    STORE_SETTINGS {
        bigint id PK
        string restaurant_name "120"
        string tagline "160 nullable"
        string branch_address "255 nullable"
        string contact_phone "60 nullable"
        string tin "60 nullable"
        string receipt_footer "200"
        boolean vat_enabled "default true"
        decimal service_charge_rate "5,2 default 0"
    }

    PROMOS {
        bigint id PK
        string name "100"
        enum discount_type "percent|fixed"
        decimal value "10,2"
        decimal min_order_amount "10,2 default 0"
        boolean is_active "default true"
    }

    SHIFT_CLOSEOUTS {
        bigint id PK
        date shift_date
        bigint closed_by FK "RESTRICT"
        decimal opening_float "10,2"
        decimal expected_cash "10,2"
        decimal actual_cash "10,2"
        decimal cash_variance "10,2"
        decimal expected_gcash "10,2"
        decimal expected_card "10,2"
        decimal gross_sales "10,2"
        decimal discounts_total "10,2"
        decimal refunds_total "10,2"
        decimal net_sales "10,2"
        int order_count
        text notes "nullable"
        timestamp closed_at
    }
```

### 2.2 Operational Indexes
- `users`: unique `email`, index `is_owner`
- `orders`: unique `order_ref`, `(payment_status, status, paid_at)`, `(table_id, status)`, `(status, cancelled_at)`, `created_at`
- `payments`: `(order_id, type)`, `(type, paid_at)`
- `order_status_logs`: `(order_id, changed_at)`
- `shift_closeouts`: `(shift_date, closed_at)`
- `promos`: `is_active`

---

## 3. Roles, Authentication & RBAC Hierarchy

| Role | DB Representation | Scope & Capabilities |
| :--- | :--- | :--- |
| **System Admin (Super Admin)** | `role = 'admin'`, `is_owner = true` | Full system access (all privileges). Exclusive authority to create and manage **Admin (Manager)** accounts in addition to all station staff accounts. Cannot be modified/deactivated/deleted by any other user. |
| **Admin (Manager)** | `role = 'admin'`, `is_owner = false` | Handles station staff accounts (create/edit/deactivate/reset/delete `hostess`, `cashier`, `kitchen`) and full admin privileges (reports, insights, audit log, shift closeouts, menu/stock/promos, store settings, table CRUD, force-clear tables, refunds). Blocked (`403`) from creating another `admin` account or touching the System Admin or other Admins. |
| **Hostess** | `role = 'hostess'` | Manage tables (`occupy`, non-forced `release`), take customer orders (`POST /orders`), issue table & printable Reference Number slip (`ORD-XXXX`), mark `ready → served` and `served → paid` (Done). Blocked (`403`) from overriding/cancelling submitted orders, payment, and audit routes. |
| **Cashier** | `role = 'cashier'` | Input Reference Number (`GET /orders/reference/{orderRef}`) to pull up orders for payment, settle single/split payments, override unpaid orders (`PUT /orders/{id}/items`), cancel orders, create new orders (`POST /orders`), mark served orders Done, and perform **daily audit & shift closeouts** (`GET /reports/audit` including Done Orders, `GET/POST /shift-closeouts` scoped to today). |
| **Kitchen** | `role = 'kitchen'` | Read-only scoped KDS feed (`payment_status = 'paid'` & `pending|preparing|ready` via `KitchenOrderResource` with financials/PII stripped), advancing `pending → preparing → ready`, reading menu/categories & order logs. |

### Security Middleware Stack (`routes/api.php` & `bootstrap/app.php`)
1. `SecurityHeaders` (global on `api` stack) — `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, `Permissions-Policy`, `Cache-Control: no-store, private` on authenticated/auth endpoints, removes `X-Powered-By`.
2. Multi-layer Rate Limiters — `login` (`5/min` per `email|ip` + `20/min` per IP), `setup` (`5/min` per IP), `password-change` (`5/min` per user/IP), `sensitive-write` (`30/min` per user/IP), `api` (`180/min` per user/IP), `60/min` on public reads.
3. `auth:sanctum` with role-scoped token abilities (`role:<role>`, `owner`), explicit `expires_at` (`SANCTUM_EXPIRATION`, default `720` min), auto-pruning of expired tokens, `GET /api/sessions`, and `POST /api/logout-all`.
4. `active` (`EnsureUserIsActive`) — immediately rejects deactivated staff and purges all lingering tokens.
5. `password.changed` (`EnsurePasswordChanged`) — forces temporary-password users to set a new password (`min:8`, letters + numbers, no reuse) before accessing operational routes.
6. `role:...` (`RoleMiddleware`) — route-level role allowlisting + structured `security` channel audit logging (`storage/logs/security-*.log`) on auth, RBAC denials, and user mutations.
7. Safe API error handling — `redirectGuestsTo(fn () => null)` prevents `Route [login] not defined` `500`s when `Accept: */*`, and `ModelNotFoundException` maps to generic `404 Resource not found.` without leaking Eloquent model classes.

---

## 4. API Surface Summary (56 Routes)

- **Public (5):** `GET /health`, `GET /setup/status`, `POST /setup/admin`, `GET /settings`, `POST /login`
- **Auth & Session Management (5):** `POST /logout`, `POST /logout-all`, `GET /sessions`, `GET /me`, `POST /change-password`
- **Users (7 — Admin; Owner rules in controller):** `GET/POST /users`, `GET/PUT/DELETE /users/{user}`, `PATCH /users/{user}/toggle-active`, `POST /users/{user}/reset-password`
- **Categories (5):** `GET /categories`, `GET /categories/{category}`, `POST/PUT/DELETE /categories` (Admin)
- **Menu Items & Daily Stock (7):** `GET /menu-items`, `GET /menu-items/{menuItem}`, `POST/PUT/DELETE /menu-items`, `PATCH /menu-items/{menuItem}/availability`, `PATCH /menu-items/{menuItem}/stock` (Admin)
- **Tables & Floor (6):** `GET /tables`, `POST/PUT/DELETE /tables` (Admin), `PATCH /tables/{table}/occupy`, `PATCH /tables/{table}/release` (Admin-only `force: true`)
- **Orders, Split Pay, Refunds & KDS Logs (12):** `GET/POST /orders`, `GET /orders/reference/{orderRef}`, `GET /orders/{order}`, `PUT /orders/{order}/items` (Cashier/Admin), `POST /orders/{order}/add-items` (Cashier/Admin), `POST /orders/{order}/pay` (Cashier/Admin), `POST /orders/{order}/cancel` (Cashier/Admin), `PATCH /orders/{order}/status`, `GET /orders/{order}/payments`, `POST /orders/{order}/refund` (Admin), `GET /orders/{order}/logs`
- **Reports, Insights, Audit & Dashboard (5 — Admin):** `GET /reports/daily`, `GET /reports/sales`, `GET /reports/insights`, `GET /reports/audit`, `GET /dashboard`
- **Store Settings, Shift Closeouts & Promos (8):** `PUT /settings`, `GET/POST /shift-closeouts`, `GET /promos`, `POST/PUT/DELETE /promos`, `PATCH /promos/{promo}/toggle`

---

## 5. Hardening & Bug-Fix Log (Phases 1–5)

| Phase | Key Deliverables |
| :--- | :--- |
| **Phases 1 & 2** | `EnsureUserIsActive`, `EnsurePasswordChanged`, login rate limiting, token TTL, voluntary `current_password` + other-session revocation, Pay-First guard on `add-items`, `tables → orders` lock order, N+1 elimination on `GET /tables`, `cancelled_at` & composite indexes, safe menu image cleanup & LAN URL resolution. |
| **Phase 3A** | `payments` split-pay & refund ledger, `order_status_logs` KDS audit trail, Takeout orders (`table_id` nullable), BIR Senior/PWD & promo discount engine, MariaDB 10.4 circular-FK safe migration. |
| **Phase 3B** | `KitchenOrderResource`, Admin-only `/api/dashboard`, multi-day `Asia/Manila` `/api/reports/sales` + `daily_breakdown`, RFC-1918 LAN CORS (`CORS_ALLOW_LAN`), `/api/health`, `Idempotency-Key` on `POST /orders`, persisted `orders.change_amount`. |
| **Phase 4 (Admin Suite & Access Governance)** | Email auth + 4-role matrix (`hostess`, `cashier`, `kitchen`, `admin`), `store_settings`, `promos`, `shift_closeouts`, `menu_items.daily_stock` + auto-86, Table CRUD, `ReportInsightsService`, removal of public `/api/register`, `users.is_owner` + `created_by` System Admin hierarchy, env-driven `SystemAdminSeeder` + `servio:ensure-system-admin`, sanitized `<placeholder>` `.env.example` templates. |
| **Phase 5 (Deep Backend Bug Fixes)** | Sorted `menu_items` locking in `cancel()`, `pay()` availability check, cumulative `add-items` stock check, zero-stock guards in `MenuItemController`, ANSI `ESCAPE '!'` MySQL 8 search fix, Kitchen `/logs` Pay-First & privacy guard, completion-log anchored Done Orders + exact override matching in `ReportInsightsService`, `409 Conflict` idempotency lock timeouts, operational query indexes. |
| **Phase 6 (Authentication & Security Hardening)** | `SecurityHeaders` middleware, safe `401` guest handling & generic `404` model responses, timing-safe dummy bcrypt login + `max:255` cap, `min:8` + letters/numbers + no-reuse password policy, role-scoped Sanctum tokens with explicit `expires_at` + auto-pruning, `GET /api/sessions` & `POST /api/logout-all`, lingering token purge in `EnsureUserIsActive`, multi-layer rate limiters (`login` 5/20, `setup` 5, `password-change` 5, `sensitive-write` 30, `api` 180), dedicated rotating `security` audit log channel, explicit CORS allowlists, upload max dimensions (`4096×4096`). |

---

## 6. Automated Test Coverage (`44` Tests · `727` Assertions)

| Test Suite | Tests | Coverage |
| :--- | :---: | :--- |
| `AdminSuiteOperationsTest` | 10 | Store settings & VAT/service charge pricing, promos CRUD/RBAC, daily stock auto-86 & restore, archive search & wildcard escaping, date-range validation, shift closeout variance & idempotency, insights `paid_at` kitchen speed & `cancelled_at` audit filtering, BIR summary totals, sold-out payment guard, cumulative `add-items` stock guard |
| `AuthAndRoleAccessTest` | 11 | Email login/logout/me, inactive login & active-token blocking, invalid credentials, removed `/register` + Owner-only account creation, locked first-run `/setup/admin`, unauthenticated guards, 4-role RBAC matrix, forced & voluntary password change, login throttling, env-driven `SystemAdminSeeder` placeholder guard & idempotency |
| `OrderLifecycleAndBusinessRulesTest` | 6 | Pay-First dine-in lifecycle, price snapshots, extra food, sold-out/occupied checks, cancellation table sync, invalid status transitions & role checks, `add-items` unpaid-only guard, `occupy`/`release(force)` |
| `MenuAndUserCrudTest` | 5 | Staff CRUD/toggle/reset, category/menu CRUD & photo upload, self-demotion guard & token revocation, slug collisions & path-injection protection, Table CRUD & order history protection |
| `PdfSpecAlignmentAndLanReadinessTest` | 4 | `KitchenOrderResource` privacy/scoping, multi-day Manila sales reports & bounds, order `Idempotency-Key` & `change_amount`, `/health` & LAN CORS preflight |
| `ReportsAndMigrationsTest` | 4 | Daily report & dashboard accuracy, idempotent table/menu seeders with 0 default users, full `migrate:reset` + `migrate` round-trip across all 11 domain tables, constant-query `GET /tables` |
| `TakeoutDiscountsPaymentsAndLogsTest` | 2 | Takeout orders + BIR Senior/PWD/promo discounts, split payments + partial/full Admin refunds + automatic cancellation refunds |
| `ExampleTest` (Feature + Unit) | 2 | Application smoke check & unit baseline |

---

## 7. Implemented Post-Phase-6 Extensions & Verification Notes

The following capabilities were completed and verified beyond the original Phase 6 baseline:

1. **Multi-Branch Store Management (`branches`, `branch_menu_items`, `BranchContext`):**
   - Branch CRUD (`GET/POST/PUT/DELETE /api/branches` — Owner-only writes), starter floor table provisioning, and composite `(branch_id, table_number)` uniqueness.
   - Branch scoping across `users`, `tables`, `orders`, `shift_closeouts`, dashboard `branch_breakdown`, and per-branch catalog overrides (`daily_stock`, `default_daily_stock`, `is_available`, and `price_override`), plus multi-branch CLI reset (`servio:reset-daily-stock`).
2. **Self-Serve Password Recovery & Frontend Session Sync:**
   - `POST /api/forgot-password` and `POST /api/reset-password` (returning `503` in production if `MAIL_MAILER` is unconfigured), revoking all active Sanctum tokens upon reset.
   - Frontend now enforces the `min:8` + letters + numbers policy across all password forms, wires `GET /api/sessions` + `POST /api/logout-all` via the **Account & Active Devices** modal, tracks `expires_at`, and formats `429 Retry-After` messages cleanly.
3. **Thermal Receipt Settings (`store_settings`):**
   - Persists `receipt_print_mode` (`browser` | `thermal`) and `auto_print_receipt` alongside VAT, service charge, and store receipt details.
