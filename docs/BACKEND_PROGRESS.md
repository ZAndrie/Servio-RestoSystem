# Servio — Backend Overall Progress Tracker

**Last Updated:** December 13, 2026  
**Backend Stack:** Laravel 12 · PHP 8.2+ · Sanctum 4.5 · MySQL 8 / MariaDB 10.4+ (InnoDB, `Asia/Manila`)  
**Reference Specification:** *Servio Project Analysis & Technical Specification Report (Rev 2.0)*  
**Related Document:** [BACKEND_IMPLEMENTATION_REPORT.md](./BACKEND_IMPLEMENTATION_REPORT.md)

---

## 1. Overall Backend Readiness Summary

| Category | Progress | Status | Notes |
| :--- | :---: | :---: | :--- |
| **Core & Extended REST API** | **100%** | Complete | 56 endpoints covering Auth/Sessions, Setup, Users, Categories, Menu/Stock, Tables, Orders/Reference Lookup/Overrides/KDS, Split Pay/Refunds, Promos, Store Settings, Shift Closeouts, Sales/Insights/Audit Reports, Dashboard & Health |
| **Database Schema & Migrations** | **100%** | Complete | 11 domain tables + Sanctum tokens across 20 migrations with FKs, operational composite indexes & MariaDB 10.4 / MySQL 8 / SQLite compatibility |
| **Security, Auth & Role Hierarchy** | **100%** | Complete | Email auth, no public self-registration, locked `/setup/admin`, env-driven `SystemAdminSeeder`, System Admin (`is_owner`) vs. Admin (Manager) + Hostess/Cashier/Kitchen RBAC, login throttling, token TTL, `KitchenOrderResource` privacy |
| **Pay-First Invariants & Concurrency** | **100%** | Complete | Server-side integer-cent pricing & snapshots, `tables → orders → menu_items (id ASC)` lock hierarchy, `pay()` availability re-check, cumulative `add-items` stock check, `Idempotency-Key` on orders & shift closeouts |
| **Commercial POS & Admin Suite** | **100%** | Complete | Takeout orders, dynamic Store Settings (VAT/service charge/TIN), preset Promos, Daily Stock auto-86 & restore, Split Payments/Refunds, Shift Closeouts (Z-reading), 24h Peak Insights, `paid_at`-anchored KDS speed & `cancelled_at`-anchored Audit Log |
| **Offline LAN Wi-Fi Cutover Readiness** | **100%** | Complete | RFC-1918 LAN CORS (`CORS_ALLOW_LAN=true`), dynamic LAN photo URLs, public `/api/health` DB check, `<placeholder>` `.env.example` templates |
| **Automated Test Suite** | **100%** | Complete | **47 / 47 tests passing (823 assertions)** across 8 suites, including full `migrate:reset` + `migrate` round-trip & security hardening tests |
| **Local Live Cutover** | **Ready** | Active | Running live against local MySQL 8 (`servio-db`) + Vue SPA (`VITE_USE_MOCK=false`) |

> **Overall Backend Implementation Status: 100% Complete (Production-Hardened)** — All Rev 2.0 specification requirements, Admin Suite extensions, access-governance rules, and deep concurrency/financial bug fixes are implemented and verified by 44 automated tests.

---

## 2. Progress Against Specification & Commercial Modules

| Module | Status | Implemented Capabilities | Primary Test Coverage |
| :--- | :---: | :--- | :--- |
| **1. Auth, Setup & RBAC** | **DONE** | Email Sanctum Bearer auth (`720` min TTL), `10/min` login throttling, `EnsureUserIsActive`, `EnsurePasswordChanged`, 4-role `RoleMiddleware`, locked one-time `/setup/admin`, zero seeded default users, env-driven `SystemAdminSeeder` & `servio:ensure-system-admin`, public `/register` removed | `AuthAndRoleAccessTest` (11 tests) |
| **2. Staff & Owner Governance** | **DONE** | System Admin (`is_owner = true`) exclusive account creation & Admin (Manager) management; Manager station-staff management; self-delete/self-deactivate/self-demotion guards; automatic token revocation on role/password/status change | `AuthAndRoleAccessTest`, `MenuAndUserCrudTest` |
| **3. Tables & Floor Map** | **DONE** | Floor listing (N+1 eliminated), Admin Table CRUD with row-locked deletion, validated `occupy`, `release` with Admin-only `force: true`, automatic table sync on `cancel` & `served → paid` | `OrderLifecycleAndBusinessRulesTest`, `MenuAndUserCrudTest`, `ReportsAndMigrationsTest` |
| **4. Menu, Photos & Daily Stock** | **DONE** | Category CRUD with slug-collision validation, dish CRUD, photo upload (`≤ 5 MB`) with path-injection guard & post-DB cleanup, LAN-safe photo URLs, `daily_stock` auto-86 on `pay()` & restore on paid `cancel()`, zero-stock availability guard | `MenuAndUserCrudTest`, `AdminSuiteOperationsTest` |
| **5. POS & Active Orders** | **DONE** | Dine-in (`allow_occupied`) & Takeout orders, server price snapshots, live `store_settings` VAT & dine-in service charge, BIR Senior/PWD & promo discounts, unpaid edit & cumulative-stock `add-items`, mandatory cancel reason, `Idempotency-Key` retry guard, strict date-range & escaped-wildcard archive search | `OrderLifecycleAndBusinessRulesTest`, `TakeoutDiscountsPaymentsAndLogsTest`, `AdminSuiteOperationsTest` |
| **6. Kitchen Display (KDS)** | **DONE** | Strict Pay-First gate (`payment_status = 'paid'` only), server-side `KitchenOrderResource` stripping financials/PII, FIFO queue ordering, strict `pending → preparing → ready` transitions, `order_status_logs` prep timing anchored on `paid_at` | `OrderLifecycleAndBusinessRulesTest`, `PdfSpecAlignmentAndLanReadinessTest`, `AdminSuiteOperationsTest` |
| **7. Billing, Split Pay & Refunds** | **DONE** | Cash/GCash/Card single & split-tender settlement, exact digital validation, `pay()` live availability & stock checks, persisted `orders.change_amount`, `payments` ledger with reference numbers, Admin partial/full refunds, automatic cancellation refunds | `TakeoutDiscountsPaymentsAndLogsTest`, `PdfSpecAlignmentAndLanReadinessTest`, `AdminSuiteOperationsTest` |
| **8. Reports, Insights, Audit & Closeouts** | **DONE** | Admin-only `/api/dashboard`, `Asia/Manila` `/api/reports/daily` & `/api/reports/sales` with full BIR totals (`subtotal_total`, `service_charge_total`, `vat_total`, `discounts_total`, `refunds_total`), 24h peak `/api/reports/insights`, `cancelled_at` `/api/reports/audit`, integer-cent idempotent `/api/shift-closeouts` | `ReportsAndMigrationsTest`, `PdfSpecAlignmentAndLanReadinessTest`, `AdminSuiteOperationsTest` |

---

## 3. Completed Milestones & Commit History

| Milestone | Scope | Status | Tests Passing |
| :--- | :--- | :--- | :---: |
| **Baseline Alignment** | Initial Laravel 12 REST API aligned to Pay-First contract (6 tables, 35 routes, seeders) | Pushed (`649fda8`) | 14 / 14 |
| **Phase 1 & 2 — Security, Concurrency & Hardening** | Closed `add-items` Pay-First loophole, active/password middleware, login throttling, token TTL, `tables → orders` lock hierarchy, N+1 fix, `cancelled_at` & composite indexes | Pushed (`5a1cc78`) | 24 / 24 (346 assertions) |
| **Phase 3A — Schema Expansion** | `payments` split pay/refunds, `order_status_logs`, Takeout orders, BIR discounts, MariaDB 10.4 safe migration | Pushed (`c12f338`) | 26 / 26 (423 assertions) |
| **Phase 3B — Rev 2.0 Alignment & LAN Readiness** | `KitchenOrderResource`, Admin `/dashboard`, multi-day Manila `/reports/sales`, LAN CORS, `/health`, order `Idempotency-Key`, `orders.change_amount` | Pushed (`df52047`) | 30 / 30 (495 assertions) |
| **Phase 4 — Admin Suite, Email Auth & System Admin Governance** | Email auth, 4 roles (`hostess`/`cashier`/`kitchen`/`admin`), `store_settings`, `promos`, `shift_closeouts`, `daily_stock`, Table CRUD, `ReportInsightsService`, removed `/register`, `users.is_owner` + `created_by`, env-driven `SystemAdminSeeder`, pure `<placeholder>` `.env.example` | Pushed (`572483e`) | 40 / 40 (664 assertions) |
| **Phase 5 — Deep Bug Fixes, Indexing & Docs Sync** | Sorted `cancel()` menu locks, `pay()` availability re-check, cumulative `add-items` stock check, zero-stock availability guard, strict `OrderController::index` date-range & escaped `LIKE` search, integer-cent idempotent `ShiftCloseoutController`, `paid_at`/`cancelled_at`/cent fixes in `ReportInsightsService`, BIR summary totals in `ReportController`, locked `TableController::destroy`, operational indexes migration, updated `docs/` | **Ready to commit & push** | **44 / 44 (727 assertions)** |

---

## 4. Operational Checklist & Frontend Alignment Notes

### Local & LAN Deployment
- [ ] Run `php artisan migrate` inside `backend/` on your local MySQL server to apply `2026_12_13_000002_add_operational_query_indexes.php`.
- [ ] Start backend for Wi-Fi tablets (`php artisan serve --host=0.0.0.0 --port=8000`) and verify `GET http://<LAN-IP>:8000/api/health`.
- [ ] For production / restaurant LAN deployment: keep `APP_DEBUG=false`, set `CORS_ALLOW_LAN=true` only on trusted private Wi-Fi, and keep `SYSTEM_ADMIN_*` credentials exclusively inside the untracked `backend/.env` file.

### Frontend Follow-Up Notes (Not Touched in Backend-Only Phase 6)
- [ ] Sync password input `minlength="8"` and letters+numbers client-side hints/validation in `frontend/src/views/LoginView.vue`, `frontend/src/views/SetupView.vue`, and `frontend/src/views/UsersView.vue` to match the backend `Password::min(8)->letters()->numbers()` + no-reuse rule.
- [ ] Optionally add a **"Sign out all devices"** / active sessions UI wired to `GET /api/sessions` and `POST /api/logout-all`.
- [ ] Optionally display/handle `expires_at` returned by `/api/login` and `/api/setup/admin` and surface `429 Too Many Requests` rate-limit messages cleanly.
