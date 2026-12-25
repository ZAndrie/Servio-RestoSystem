# Servio — Backend Overall Progress Tracker

**Updated:** December 25, 2026  
**Backend Stack:** Laravel 12 · PHP 8.4 · Sanctum 4 · PostgreSQL (Neon) / MySQL 8 / SQLite (`Asia/Manila`)  
**Related Document:** [BACKEND_IMPLEMENTATION_REPORT.md](./BACKEND_IMPLEMENTATION_REPORT.md)

---

## 1. Overall Backend Readiness Summary

| Category | Status | Notes |
| :--- | :---: | :--- |
| **Core & Extended REST API** | Complete | Auth/Sessions/Recovery, Setup, Users, Branches, Categories, Menu/Stock/Branch Overrides, Tables, Orders/Ref Lookup/KDS, Split Pay/Refunds, Promos, Store Settings, Shift Closeouts, Sales/Insights/Audit Reports, Dashboard & Health |
| **Database Schema & Migrations** | Complete | **13 domain tables** + Sanctum/reset tables with foreign keys, composite indexes, and SQLite + PostgreSQL + MySQL/MariaDB compatibility |
| **Security, Auth & Governance** | Complete | Email Sanctum tokens with `expires_at`, multi-layer rate limiters, `GET /api/sessions`, `POST /api/logout-all`, Owner vs Manager hierarchy, forgot/reset password, `SecurityHeaders`, `KitchenOrderResource` privacy |
| **Pay-First Invariants & Concurrency** | Complete | Integer-cent pricing & snapshots, atomic `tables → orders → menu_items (id ASC)` locks, `Idempotency-Key` guards on orders and closeouts |
| **Multi-Branch & Admin Suite** | Complete | `branches` + `branch_menu_items` overrides, per-branch stock reset (`ensureResetForToday` + multi-branch `servio:reset-daily-stock`), VAT/service charge per branch, `All Branches` dashboard comparison |
| **Automated Test Suite** | Passing | **54 / 54 PHPUnit tests passing** across 10 suites including multi-branch isolation, password recovery, and full rollback/re-migrate round-trip |
| **Cloud Container & CI** | Complete | Docker (`backend/Dockerfile`), GitHub Actions (`backend-docker.yml`) build + Postgres 17 smoke test -> Azure App Service + Neon PostgreSQL |

---

## 2. Module Implementation Matrix

| Module | Status | Implemented Capabilities | Primary Test Coverage |
| :--- | :---: | :--- | :--- |
| **1. Auth, Sessions & Recovery** | **DONE** | Expiring Sanctum tokens (`720` min), login/reset/password rate limiters, `EnsureUserIsActive`, `EnsurePasswordChanged`, locked `/setup/admin`, `SystemAdminSeeder`, `/api/sessions`, `/api/logout-all`, `/api/forgot-password` & `/api/reset-password` | `AuthAndRoleAccessTest` |
| **2. Staff & Owner Governance** | **DONE** | Owner (`is_owner`) exclusive branch & Manager management, branch-pinned staff enforcement, self-demotion/delete guards, automatic token revocation | `AuthAndRoleAccessTest`, `MenuAndUserCrudTest`, `MultiBranchSupportTest` |
| **3. Multi-Branch & Floor Map** | **DONE** | Branch CRUD, starter `T-01..T-08` seeding, composite `(branch_id, table_number)` uniqueness, cross-branch `403` isolation, constant-query `/api/tables` | `MultiBranchSupportTest`, `ReportsAndMigrationsTest` |
| **4. Menu, Photos & Daily Stock** | **DONE** | Category CRUD, dish photo upload (`≤ 5 MB`, `PUBLIC_STORAGE_PATH` ready), `daily_stock` auto-86, opening `default_daily_stock` lazy & CLI reset across all active branches, per-branch availability/stock/price overrides | `MenuAndUserCrudTest`, `AdminSuiteOperationsTest`, `MultiBranchSupportTest` |
| **5. POS, KDS & Billing** | **DONE** | Dine-in & Takeout, BIR Senior/PWD & promo discounts, split Cash/GCash/Card payments, Admin refunds, `KitchenOrderResource` privacy, `order_status_logs` | `OrderLifecycleAndBusinessRulesTest`, `TakeoutDiscountsPaymentsAndLogsTest`, `PdfSpecAlignmentAndLanReadinessTest` |
| **6. Settings, Closeouts & Reports** | **DONE** | Store settings (`vat_enabled`, `service_charge_rate`, `receipt_print_mode`, `auto_print_receipt`), branch-scoped shift closeouts, dashboard `branch_breakdown`, `Asia/Manila` sales/insights/audit | `AdminSuiteOperationsTest`, `MultiBranchSupportTest`, `ReportsAndMigrationsTest` |

---

## 3. Cloud Production Environment Notes

- **Persistent Dish Uploads (Azure):** Enable `WEBSITES_ENABLE_APP_SERVICE_STORAGE=true` and set `PUBLIC_STORAGE_PATH=/home/site/servio-public` on Azure App Service so `/storage/menu/...` images survive container restarts.
- **Password Recovery Email (Azure):** Set `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, and `FRONTEND_URL` so `POST /api/forgot-password` sends real reset links (returns `503` while mail is left on `log`).
- **Migrations & Seeding:** Keep `RUN_MIGRATIONS=true` and `RUN_SEEDERS=if_empty` on the single production container instance so schema updates (including multi-branch backfills) apply safely at boot.
