# Servio — Backend REST API (Laravel 12)

REST API backend for **Servio**, a 3-tier **Pay-First, Dine-After** Restaurant Order Management System, POS, and Kitchen Display System (KDS) built with **Laravel 12**, **Laravel Sanctum**, and **PostgreSQL (Neon) / MySQL / SQLite** (`Asia/Manila` timezone).

Aligned with the Vue 3 + TypeScript frontend contract in [frontend/docs/API_CONTRACT.md](../frontend/docs/API_CONTRACT.md).

## Database Schema (13 Domain Tables + Auth Tables)

- `users` — staff accounts (`admin` Owner/Manager, `hostess`, `cashier`, `kitchen`), `is_owner`, `branch_id`, `created_by`, `is_active`, `must_change_password`
- `branches` — store locations (`MAIN` default + secondary branches), per-branch address, phone, TIN, `vat_enabled`, `service_charge_rate`, `receipt_footer`, `last_stock_reset_date`
- `branch_menu_items` — per-branch dish price overrides, availability, and daily stock limits
- `categories` — menu categories with unique slug validation
- `menu_items` — base catalog dishes, pricing, `is_available`, `is_popular`, `daily_stock`, `default_daily_stock`, `low_stock_threshold`, dish photo path
- `tables` — dining tables scoped per branch (`(branch_id, table_number)` composite unique), capacities, `status`, `active_order_id`
- `orders` — branch-scoped Pay-First orders (`dine_in` / `takeout`), `subtotal`, `service_charge`, BIR `discount_type` (`none`, `senior`, `pwd`, `promo`), `discount_amount`, `vat_amount`, `total`, `amount_paid`, `change_amount`, `paid_at`, `cancelled_at`
- `order_items` — snapshotted `unit_price`, quantities, kitchen notes
- `payments` — split/multi-tender charge ledger, GCash/Card `reference_no`, and `refund` entries
- `order_status_logs` — immutable KDS & operational status transition audit trail
- `store_settings` — primary store branding, tax/VAT defaults, `receipt_print_mode` (`browser` | `thermal`), `auto_print_receipt`
- `promos` — reusable storewide percent or fixed checkout promos
- `shift_closeouts` — branch-scoped cash drawer closeout & variance ledger
- `personal_access_tokens` & `password_reset_tokens` — Sanctum expiring tokens & password recovery tokens

## Deployment & Local Setup

### Cloud Deployment (Docker + Azure App Service + Neon PostgreSQL)
The `backend/Dockerfile`, `backend/docker/entrypoint.sh`, and `.github/workflows/backend-docker.yml` build a production Apache + PHP 8.4 image compatible with Neon PostgreSQL (`DB_CONNECTION=pgsql`, `DB_URL=...`, `RUN_MIGRATIONS=true`, `RUN_SEEDERS=if_empty`).
- Mount Azure App Service persistent storage (`WEBSITES_ENABLE_APP_SERVICE_STORAGE=true`) and set `PUBLIC_STORAGE_PATH=/home/site/servio-public` so uploaded dish photos persist across container restarts.
- Configure SMTP env vars (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `FRONTEND_URL`) for self-serve password recovery emails.

### Local Setup (SQLite / MySQL / PostgreSQL)
1. Copy `.env.example` to `.env`, configure your database connection, and run `php artisan key:generate`.
2. Run migrations, seed starter tables/menu (without hardcoded users), and link public storage:
   ```bat
   php artisan migrate
   php artisan servio:seed-if-empty
   php artisan storage:link
   ```
3. Provision the initial Store Owner either interactively on `/setup` in the UI (`POST /api/setup/admin`) or via `SYSTEM_ADMIN_*` env vars with `php artisan servio:ensure-system-admin`.
4. Start the API server (`php artisan serve --host=0.0.0.0 --port=8000` for Wi-Fi tablets).

## Auth, RBAC & Multi-Branch Endpoints
- **Public & Auth:** `/api/health`, `/api/setup/status`, `/api/setup/admin`, `/api/settings`, `/api/login`, `/api/forgot-password`, `/api/reset-password`, `/api/logout`, `/api/logout-all`, `/api/sessions`, `/api/me`, `/api/change-password`.
- **Roles:**
  - **Store Owner (`admin`, `is_owner: true`):** Full access + branch creation/deletion + Manager account creation + `All Branches` analytics.
  - **Manager (`admin`, `is_owner: false`):** Full operational/admin management within accessible branch(es); cannot manage branches or Admin/Owner accounts.
  - **Hostess (`hostess`):** Tables, Take Order, Mark `Served to Table` / `Handed to Guest`, Clear Table (`served -> paid`).
  - **Cashier (`cashier`):** Pay Bill, Take Order, edit/cancel unpaid orders, Handed to Guest (takeout), Shift Closeouts & Daily Audit.
  - **Kitchen (`kitchen`):** Locked to paid KDS feed (`KitchenOrderResource` with financials stripped), `pending -> preparing -> ready`.
- **Multi-Branch Context:** Authenticated unpinned Owners/Managers filter requests with `X-Branch-Id: <id|all>` or `?branch_id=`; branch-pinned staff (`branch_id != null`) are enforced server-side to their assigned branch.

## Daily Stock Cron & Testing

```bat
php artisan servio:reset-daily-stock
php artisan test
```
