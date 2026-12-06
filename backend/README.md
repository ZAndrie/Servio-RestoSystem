# Servio — Backend REST API (Laravel)

REST API backend for **Servio**, a 3-tier **Pay-First, Dine-After** Restaurant Order Management System & Kitchen Display System (KDS) built with Laravel 12, Laravel Sanctum, and MySQL (`Asia/Manila` timezone).

Aligned with the **Servio Technical Specification (Rev 2.0)** and the Vue 3 + TypeScript + `@vuetify/v0` frontend contract in [frontend/docs/API_CONTRACT.md](../frontend/docs/API_CONTRACT.md).

## Database Schema (8 Domain Tables + Sanctum Tokens)

- `users` — staff accounts, RBAC (`admin`, `waiter`, `kitchen`), `is_active` soft deactivation, `must_change_password`
- `categories` — menu sections with unique slug validation
- `menu_items` — dishes, pricing, `is_available` sold-out toggle, `is_popular`, uploaded dish photos
- `tables` — dining tables (`T-01`–`T-10`), capacities, occupancy state, `active_order_id` FK (`SET NULL`)
- `orders` — Pay-First orders (`dine_in` / `takeout`), nullable `table_id`, `subtotal`, BIR `discount_type` (`none`, `senior`, `pwd`, `promo`), `discount_amount`, `vat_amount`, `total`, `amount_paid`, `change_amount`, `paid_at`, `cancelled_at`
- `order_items` — snapshotted `unit_price`, quantities, kitchen notes
- `payments` — split/multi-tender charge ledger, GCash/Card `reference_no`, and refund records (`charge` / `refund`)
- `order_status_logs` — immutable KDS & operational status transition audit trail
- `personal_access_tokens` — Sanctum Bearer tokens (configurable expiration via `SANCTUM_EXPIRATION`, default `720` min)

## Local Setup & Offline LAN Cutover (XAMPP + MySQL on port 3308)

1. Start **MySQL** in the XAMPP Control Panel (configured on port `3308` in `C:\xampp\mysql\bin\my.ini`).
2. Create the `servio` database (or let `artisan migrate` prompt to create it):
   ```bat
   C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3308 -u root -e "CREATE DATABASE IF NOT EXISTS servio;"
   ```
3. Run migrations, seeders, and connect the public storage symlink for dish photo uploads:
   ```bat
   C:\xampp\php\php.exe artisan migrate:fresh --seed
   C:\xampp\php\php.exe artisan storage:link
   ```
4. Start the API server:
   - **Localhost only:**
     ```bat
     C:\xampp\php\php.exe artisan serve
     ```
   - **Live Offline LAN Wi-Fi (tablets, phones & KDS on the same Wi-Fi):**
     ```bat
     C:\xampp\php\php.exe artisan serve --host=0.0.0.0 --port=8000
     ```
     Then point the frontend (`frontend/.env.local`) to `VITE_USE_MOCK=false` and `VITE_API_BASE_URL=http://<SERVER-LAN-IP>:8000/api`.

## Seeded Accounts & Demo Data

| Role | Name | Username | Password | Active |
|---|---|---|---|---|
| Admin | Maria Santos | `admin` | `admin123` | Yes |
| Waiter / Cashier | Ana Reyes | `waiter` | `waiter123` | Yes |
| Kitchen | Ramon Cruz | `kitchen` | `kitchen123` | Yes |
| Waiter / Cashier | Paolo Mendoza | `waiter_paolo` | `waiter123` | Yes |
| Kitchen | Liza Bautista | `kitchen_liza` | `kitchen123` | No (deactivated demo) |

Also seeded automatically:
- **10 dining tables** (`T-01`–`T-10`) with capacities `[2, 2, 4, 4, 6, 4, 4, 2, 6, 8]`
- **3 categories** (`Dishes`, `Desserts`, `Drinks`) and **21 Filipino menu items** mapped to `frontend/public/` photographs (with `Chicken Curry` marked sold out for testing)

## API Endpoints (40 Routes)

Send `Authorization: Bearer <token>` and `Accept: application/json` on all endpoints except `GET /api/health` and `POST /api/login`. Accounts with `must_change_password = true` are restricted to `/api/me`, `/api/change-password`, and `/api/logout` until they set a personal password.

| Module | Method & Endpoint | Allowed Roles | Notes |
|---|---|---|---|
| System | `GET /api/health` | Public (`60/min`) | DB connectivity + `Asia/Manila` server timestamp |
| Auth | `POST /api/login` | Public (`10/min`) | Blocks inactive users (`403`); issues Sanctum Bearer token |
| Auth | `POST /api/logout`, `GET /api/me`, `POST /api/change-password` | All active auth | Voluntary password change requires `current_password` and revokes other sessions |
| Staff | `GET/POST/PUT/DELETE /api/users` | `admin` | Blocks self-deletion, self-deactivation, and self-role-demotion |
| Staff | `PATCH /api/users/{id}/toggle-active`, `POST /api/users/{id}/reset-password` | `admin` | Revokes active tokens immediately |
| Categories | `GET /api/categories`, `GET /api/categories/{id}` | All active auth | — |
| Categories | `POST/PUT/DELETE /api/categories` | `admin` | Validates unique slug (`422`) and blocks delete if referenced (`409`) |
| Menu | `GET /api/menu-items`, `GET /api/menu-items/{id}` | All active auth | Supports `?category_id=` and `?is_available=` |
| Menu | `POST /api/menu-items`, `PUT` / `POST (_method=PUT) /api/menu-items/{id}`, `DELETE /api/menu-items/{id}` | `admin` | Supports `multipart/form-data` upload (JPG/PNG/WebP ≤ 5 MB) |
| Menu | `PATCH /api/menu-items/{id}/availability` | `admin` | Toggles if empty body, or sets explicit `is_available` |
| Tables | `GET /api/tables`, `PATCH /api/tables/{id}/occupy`, `PATCH /api/tables/{id}/release` | `waiter`, `admin` | `force: true` on `release` is `admin`-only (`403` for waiters) |
| Orders | `GET /api/orders`, `GET /api/orders/{id}` | `waiter`, `kitchen`, `admin` | Kitchen is strictly scoped to paid `pending`/`preparing`/`ready` tickets with financials stripped; supports `?status=`, `?payment_status=`, `?order_type=`, `?active_only=`, `?date=`, `?since=`, `?per_page=` |
| Orders | `POST /api/orders` | `waiter`, `admin` | Pay-First unpaid draft; supports `dine_in` (`allow_occupied`), `takeout`, BIR `senior`/`pwd`/`promo` discounts, and optional `Idempotency-Key` header |
| Orders | `PUT /api/orders/{id}/items`, `POST /api/orders/{id}/add-items` | `waiter`, `admin` | Unpaid orders only (blocked once paid) |
| Orders | `POST /api/orders/{id}/pay` | `waiter`, `admin` | Single or split `payments[]` (Cash / exact GCash & Card + `reference_no`); releases ticket to KDS while keeping dine-in table occupied |
| Orders | `POST /api/orders/{id}/cancel` | `waiter`, `admin` | Mandatory reason; auto-records refund ledger entries if paid; frees table if no active orders remain |
| Orders | `PATCH /api/orders/{id}/status` | `kitchen`/`admin` (`preparing`, `ready`), `waiter`/`admin` (`served`, `paid`) | Strict forward-only transitions on paid orders; logs to `order_status_logs` and syncs table on `paid` |
| Payments | `GET /api/orders/{id}/payments` | `waiter`, `admin` | Lists charge/refund ledger and net balance |
| Payments | `POST /api/orders/{id}/refund` | `admin` | Partial or full refund against a paid order |
| Audit | `GET /api/orders/{id}/logs` | `waiter`, `kitchen`, `admin` | Chronological status history + KDS prep timing metrics |
| Reports | `GET /api/reports/daily`, `GET /api/reports/sales` | `admin` | Single `?date=` or `?start_date=&end_date=` (`Asia/Manila`, max 366 days) with daily breakdown, payment splits, discounts & refunds |
| Reports | `GET /api/dashboard` | `admin` | Today's sales, active order counts, and table summary |

## CORS & LAN Access

- Explicit origins are configured via `CORS_ALLOWED_ORIGINS` in `.env`.
- `CORS_ALLOW_LAN=true` (enabled by default) also allows private RFC-1918 LAN origins (`192.168.*`, `10.*`, `172.16–31.*`, `localhost`, `127.0.0.1`) so tablets and KDS screens connect over restaurant Wi-Fi with zero manual IP reconfiguration. Set `CORS_ALLOW_LAN=false` to restrict strictly to `CORS_ALLOWED_ORIGINS`.

## Running Tests

```bat
C:\xampp\php\php.exe artisan test
```
