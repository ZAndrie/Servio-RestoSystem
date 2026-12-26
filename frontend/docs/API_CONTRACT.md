# Servio Frontend ↔ Laravel Backend API Contract

This document summarizes the HTTP endpoints, headers, and invariants used by the Servio frontend when `VITE_USE_MOCK=false`.

All requests use the shared Axios client in [src/services/api.ts](../src/services/api.ts) (`timeout: 15000ms`, `Accept: application/json`).

---

## 1. Headers & Session Lifecycle

- **Base URL:** `VITE_API_BASE_URL` (e.g. `https://<backend>/api` or `http://localhost:8000/api`).
- **Authorization:** `Authorization: Bearer <sanctum_token>` from `localStorage`.
- **Multi-Branch Scope:** `X-Branch-Id: <branchId | all>` attached automatically from `servio_active_branch`.
- **Idempotency:** `Idempotency-Key` sent on order creation (`POST /orders`) and shift closeouts (`POST /shift-closeouts`).
- **401 & 429 Handling:** Any `401` clears local session and redirects to `/login`; `429` inspects `Retry-After` seconds to show clear wait guidance.

---

## 2. Setup, Auth & Multi-Device Sessions

| Method | Path | Purpose |
| :--- | :--- | :--- |
| `GET` | `/setup/status` | Check whether initial Store Owner provisioning is still needed (`needs_setup`) |
| `POST` | `/setup/admin` | One-time Store Owner account creation (`{ name, email, password, password_confirmation }`) -> `{ token, expires_at, user }` |
| `POST` | `/login` | Email sign-in (`{ email, password }`) -> `{ token, expires_at, user }` (HTTP `403` if inactive) |
| `POST` | `/forgot-password` | Request password reset email (`503` in production until mail/SMTP is configured) |
| `POST` | `/reset-password` | Complete reset with token, email, password, confirmation (revokes all prior tokens) |
| `GET` | `/me` | Validate token and refresh current user + branch profile |
| `POST` | `/change-password` | Update password & clear `must_change_password` (requires `current_password` when voluntary) |
| `GET` | `/sessions` | List active Sanctum device sessions (`id`, `name`, `abilities`, `is_current`, `last_used_at`, `expires_at`) |
| `POST` | `/logout` | Revoke current access token |
| `POST` | `/logout-all` | Revoke **all** active Sanctum tokens for the signed-in user |

---

## 3. Branches, Store Settings & Floor Tables

| Method | Path | Access | Notes |
| :--- | :--- | :--- | :--- |
| `GET` | `/branches` | All auth | Returns all branches for unpinned Owners/Managers or only the staff member's assigned branch |
| `POST/PUT/DELETE` | `/branches` | Store Owner (`is_owner`) | Create (optional `seed_default_tables` `T-01`..`T-08`), edit VAT/service charge/TIN/receipt details, delete unused non-default branches |
| `GET / PUT` | `/settings` | Public `GET` / Admin `PUT` | Active branch/store branding, VAT, dine-in service charge, `receipt_print_mode` (`browser` \| `thermal`), `auto_print_receipt` |
| `GET` | `/tables` | Server (`hostess`), Cashier, Admin | Branch-scoped table list + active order reference |
| `POST/PUT/DELETE` | `/tables` | Admin | Manage branch tables (`(branch_id, table_number)` composite unique) |
| `PATCH` | `/tables/{id}/occupy` | Server (`hostess`), Admin | Lock table with `order_id` |
| `PATCH` | `/tables/{id}/release` | Server (`hostess`), Admin | Release table (Admin-only `force: true` override if unserved food remains) |

---

## 4. Categories, Menu Catalog & Daily Stock

| Method | Path | Access | Notes |
| :--- | :--- | :--- | :--- |
| `GET` | `/categories`, `/menu-items` | All auth | Applies active branch's overrides (`price`, `is_available`, `daily_stock`) and runs daily Manila stock reset check |
| `POST` | `/categories`, `/menu-items` | Admin | Create categories or dishes (`multipart/form-data` supports JPG/PNG/WebP `<= 5 MB`) |
| `PUT` / `POST (_method=PUT)` | `/menu-items/{id}` | Admin | Update shared base dish fields & uploaded photo (`remove_image` supported) |
| `PATCH` | `/menu-items/{id}/availability` | Admin | Toggle availability on active branch (base catalog or `branch_menu_items` override) |
| `PATCH` | `/menu-items/{id}/stock` | Admin | Update `daily_stock`, `default_daily_stock`, `low_stock_threshold`, and optional secondary-branch `price_override` |
| `POST` | `/menu-items/reset-daily-stock` | Admin | One-tap reset of opening portions for active branch (CLI `servio:reset-daily-stock` resets all active branches) |

---

## 5. Orders, Split Pay, KDS, Closeouts & Reports

- **Orders & Checkout:** `GET /orders` (filterable by `search`, `start_date`, `end_date`, `active_only`, `status`, `payment_status`), `GET /orders/reference/{orderRef}`, `POST /orders`, `PUT /orders/{id}/items`, `POST /orders/{id}/add-items`, `POST /orders/{id}/pay` (Cash, GCash, Card, split `payments[]`), `POST /orders/{id}/cancel`, `PATCH /orders/{id}/status` (forward-only `pending -> preparing -> ready -> served -> paid`), `POST /orders/{id}/refund` (Admin), `GET /orders/{id}/payments`, `GET /orders/{id}/logs`.
- **Promos & Closeouts:** `GET/POST/PUT/DELETE /promos`, `PATCH /promos/{id}/toggle`; `GET/POST /shift-closeouts` (branch-scoped Z-reading & cash variance with `Idempotency-Key`).
- **Reports & Dashboard:** `GET /dashboard` (includes `branch_breakdown` under `X-Branch-Id: all`), `GET /reports/daily`, `GET /reports/sales`, `GET /reports/insights`, `GET /reports/audit`.
- **Staff:** `GET/POST/PUT/DELETE /users`, `PATCH /users/{id}/toggle-active`, `POST /users/{id}/reset-password` (Store Owner exclusivity for `admin` accounts and cross-branch manager safeguards enforced server-side).
