# Servio — Backend Overall Progress Tracker

**Last Updated:** December 6, 2026  
**Backend Stack:** Laravel 12 · PHP 8.2 · Sanctum 4.5 · MySQL / MariaDB (InnoDB, `Asia/Manila`)  
**Reference Specification:** *Servio Project Analysis & Technical Specification Report (Rev 2.0)*  
**Related Document:** [BACKEND_IMPLEMENTATION_REPORT.md](./BACKEND_IMPLEMENTATION_REPORT.md)

---

## 1. Overall Backend Readiness Summary

| Category | Progress | Status | Notes |
| :--- | :---: | :---: | :--- |
| **Core REST API (Rev 2.0 Contract)** | **100%** | Complete | All 18 spec endpoints + 22 extended management/payment/audit/report/health routes (40 total) |
| **Database Schema & Migrations** | **100%** | Complete | 8 domain tables + Sanctum tokens across 12 migrations with FKs, composite indexes & MariaDB 10.4 safety |
| **Security, Auth & RBAC** | **100%** | Complete | Rate-limited login, active-user & forced-password middleware, token expiry, Kitchen privacy resource, Admin-only dashboard |
| **Pay-First Invariants & Concurrency** | **100%** | Complete | Server-side totals/snapshots, `tables → orders` lock order, `Idempotency-Key` deduplication, unpaid-only edit/add-items |
| **Extended Commercial POS Features** | **100%** | Complete | Takeout orders, BIR Senior/PWD & promo discounts, split payments, refunds ledger, status audit logs + KDS timing |
| **Offline LAN Wi-Fi Cutover Readiness** | **100%** | Complete | RFC-1918 LAN CORS (`CORS_ALLOW_LAN=true`), dynamic LAN photo URLs, public `/api/health` DB check |
| **Automated Test Suite** | **100%** | Complete | **30 / 30 tests passing (495 assertions)** across 6 suites |
| **Live End-to-End Cutover (Frontend + LAN)** | **Pending** | Next Step | Apply final `change_amount` migration locally, push latest backend commit, and test live with `VITE_USE_MOCK=false` |

> **Overall Backend Implementation Status: ~98% Complete** (Code, schema, tests, and documentation are 100% done; only local migration execution, final GitHub push, and live frontend-to-backend Wi-Fi smoke testing remain.)

---

## 2. Progress Against Rev 2.0 Specification Modules

| Rev 2.0 Module | Backend Status | Implemented Capabilities | Verification |
| :--- | :---: | :--- | :--- |
| **1. Auth & RBAC** | **DONE** | Sanctum Bearer auth (`720` min TTL), `10/min` login throttling, `EnsureUserIsActive`, `EnsurePasswordChanged`, `RoleMiddleware`, voluntary `current_password` + other-token revocation | `AuthAndRoleAccessTest` (8 tests) |
| **2. Staff Management** | **DONE** | Admin CRUD, soft activate/deactivate with token revocation, temp password reset, self-delete/self-deactivate/self-demotion guards | `MenuAndUserCrudTest` |
| **3. Table & Floor Map** | **DONE** | Floor listing (N+1 eliminated), validated `occupy`, `release` with Admin-only `force: true`, automatic table sync on `cancel` & `served → paid` | `OrderLifecycleAndBusinessRulesTest`, `ReportsAndMigrationsTest` |
| **4. Menu & Photo Upload** | **DONE** | Category CRUD with slug-collision validation, dish CRUD, `multipart/form-data` + `_method=PUT` (≤ 5 MB), path-injection guard, safe post-DB file cleanup, LAN-safe photo URLs, Sold-Out toggle | `MenuAndUserCrudTest` |
| **5. POS & Active Orders** | **DONE** | Dine-in (`allow_occupied`) & Takeout orders, server price snapshots, BIR Senior/PWD & promo discounts, unpaid edit/`add-items`, mandatory cancel reason, `Idempotency-Key` Wi-Fi retry guard, opt-in query filters & pagination | `OrderLifecycleAndBusinessRulesTest`, `TakeoutDiscountsPaymentsAndLogsTest`, `PdfSpecAlignmentAndLanReadinessTest` |
| **6. Kitchen Display (KDS)** | **DONE** | Strict Pay-First gate (`payment_status = 'paid'` only), server-side `KitchenOrderResource` stripping financials/PII, FIFO queue ordering, strict `pending → preparing → ready` transitions, `order_status_logs` prep timing metrics | `OrderLifecycleAndBusinessRulesTest`, `PdfSpecAlignmentAndLanReadinessTest` |
| **7. Billing, Split Pay & Refunds** | **DONE** | Cash/GCash/Card single & split-tender settlement, exact digital validation, persisted `orders.change_amount`, `payments` ledger with reference numbers, Admin partial/full refunds, automatic cancellation refunds | `TakeoutDiscountsPaymentsAndLogsTest`, `PdfSpecAlignmentAndLanReadinessTest` |
| **8. Dashboard & Sales Reports** | **DONE** | Admin-only `/api/dashboard`, single-day & multi-day `Asia/Manila` `/api/reports/daily` & `/api/reports/sales` (max 366 days), `daily_breakdown`, split payment method totals, discounts, refunds, dine-in vs. takeout splits, top items sold | `ReportsAndMigrationsTest`, `PdfSpecAlignmentAndLanReadinessTest` |

---

## 3. Completed Milestones & Commit History

| Milestone | Scope | Git Status | Tests Passing |
| :--- | :--- | :--- | :---: |
| **Baseline Alignment** | Initial Laravel 12 REST API aligned to Pay-First contract (6 tables, 35 routes, seeders) | Pushed (`649fda8`) | 14 / 14 |
| **Phase 1 & 2 — Security, Concurrency & Hardening** | Closed `add-items` Pay-First loophole, added `EnsureUserIsActive` & `EnsurePasswordChanged`, login throttling, token expiry, `updateStatus` locking & table sync, `tables → orders` lock hierarchy, `occupy`/`release(force)` hardening, N+1 fix, `cancelled_at` + composite indexes + `active_order_id` FK, slug/image/quantity validation | Pushed (`5a1cc78`) | 24 / 24 (346 assertions) |
| **Phase 3A — Database Schema Expansion** | Added `payments` table (split pay + refunds), `order_status_logs` table (KDS audit trail + timing metrics), nullable `table_id` Takeout orders, BIR Senior/PWD & promo discounts, MariaDB 10.4 circular-FK safe migration | Pushed (`c12f338`) | 26 / 26 (423 assertions) |
| **Phase 3B — Rev 2.0 PDF Alignment & LAN Readiness** | Server-side `KitchenOrderResource` privacy & scoping, Admin-only `/api/dashboard`, `Asia/Manila` multi-day `/api/reports/sales` + `daily_breakdown`, LAN Wi-Fi CORS patterns, `/api/health`, `Idempotency-Key` order deduplication, persisted `orders.change_amount`, updated `backend/README.md` & `docs/` | **Ready to commit & push** | **30 / 30 (495 assertions)** |

---

## 4. Remaining Checklist & Optional Future Roadmap

### Immediate Operational Checklist (Before Live Demo / Cutover)
- [ ] Run `php artisan migrate` inside `backend/` on local XAMPP MySQL (port `3308`) to apply migration `2026_12_06_000004_add_change_amount_to_orders_table.php`.
- [ ] Commit and push Phase 3B (`backend/`) and `docs/` to `origin/main` on GitHub.
- [ ] Start backend for Wi-Fi tablets (`php artisan serve --host=0.0.0.0 --port=8000`) and verify `GET http://<LAN-IP>:8000/api/health`.
- [ ] Run end-to-end live verification with frontend `VITE_USE_MOCK=false` (Waiter → Pay → Receipt → Kitchen → Serve → Clear Table → Admin Reports).
- [ ] For production deployment: set `APP_DEBUG=false` and configure a non-empty MySQL password in `backend/.env`.

### Optional Future Enhancements (Post-Rev 2.0 / Phase 4+)
- [ ] **Frontend ↔ Backend Reports Wiring:** Connect `DashboardView.vue` / Sales views directly to `GET /api/dashboard` and `GET /api/reports/sales` and scope POS polling (`?active_only=1` / `?date=today`) so tablets never download full historical order logs.
- [ ] **Immutable `orders.created_at`:** Update frontend `OrderCard.vue` and `TableStatusStrip.vue` to read `order.paid_at || order.created_at`, then stop updating `created_at` inside `OrderController::pay()`.
- [ ] **Additional Commercial Modules (if needed later):** `cashier_shifts` (drawer float & reconciliation), `ingredients` / `menu_item_ingredients` (auto sold-out inventory tracking), and public API endpoints for the public website pages (`SiteMenu`, `SiteCatering`, `SiteContact`).
