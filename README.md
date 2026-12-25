# Servio — Restaurant Order Management & POS System

A 3-tier **Pay-First, Dine-After** Restaurant Order Management, POS, and Kitchen Display System built with **Laravel 12** (REST API + Sanctum), **Vue 3 + TypeScript + `@vuetify/v0` + Tailwind CSS v4**, and **PostgreSQL (Neon) / MySQL / SQLite**.

## Key Capabilities
- **Pay-First Floor & Counter Workflow:** Floor Tables (`/tables`), one-tap POS ordering (`/pos`), dedicated **Pay Bill** checkout (`/payment` — Cash, GCash, Card, split tender, Senior/PWD & promos), **Orders & Serving** (`/orders` — `Ready & Serving`, `In Kitchen`, `Payment Queue`), and searchable **Order Archive** (`/orders/archive`).
- **Full-Screen Dark Kitchen Display (`/kitchen`):** Stripped of prices/PII, 3.5s sync + manual Refresh, Web Audio chime, `All-day prep` dish quantity totals, overdue (`>10m`) alerts, and branch indicator/filter.
- **Multi-Branch & Store Settings:** Unlimited store locations (`Main Branch` + secondary branches) with independent tables, staff assignments, VAT/service charge settings, per-branch stock/availability & price overrides, and cross-branch overview comparisons.
- **Account Security & Thermal Printing:** Email auth, Owner/Manager governance, first-run `/setup`, self-serve forgot/reset password, **Active Devices & Sign Out All Devices** (`/sessions`, `/logout-all`), and direct 80mm WebSerial/WebUSB thermal printing + auto-print.

## Project Structure

```text
Servio-RestoSystem/
├── backend/    # Laravel 12 REST API (Docker/Azure + Neon PostgreSQL or local MySQL/SQLite, PHPUnit suite)
└── frontend/   # Vue 3 + TypeScript + Vite SPA (Vercel cloud or offline LAN deployment + Vitest suite)
```

## Getting Started

- **Backend API:** See [backend/README.md](backend/README.md) and [docs/BACKEND_PROGRESS.md](docs/BACKEND_PROGRESS.md) for local/Docker setup, environment variables, schema details, and running `php artisan test`.
- **Frontend App:** See [frontend/README.md](frontend/README.md) and `frontend/docs/` for running dev/preview servers, mock vs live toggle (`VITE_USE_MOCK`), `npm run test`, and architectural/operations guides.
