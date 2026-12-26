# Servio — Restaurant Order Management & POS Frontend

**Servio** is an offline-capable, cloud- and LAN-ready restaurant ordering, kitchen display, billing, multi-branch, and back-office management frontend built around a strict **Pay First, Dine After** workflow.

It runs across floor staff phones and tablets (`360px`–`1024px`), counter POS terminals (`1280px+`), and wall-mounted kitchen screens with **zero external CDN dependencies** — all fonts (`Plus Jakarta Sans Variable`, `Inter Variable`, `Geist Mono`), SVG icons, brand logos, and dish photos are bundled locally.

---

## Core Workflow: Pay First, Dine After

```text
1. Floor Tables (/tables)  ->  2. Take Order (/pos)  ->  3. Pay Bill (/payment)
                                                               |
   Table Cleared (/tables) <-  Orders & Serving (/orders) <- Kitchen Board (/kitchen)
```

1. **Server / Counter** picks an open table (`/tables`) or starts takeout (`/pos`), adds dishes with optional kitchen notes, and proceeds to payment (or prints an unpaid Order Reference Slip).
2. **Cashier / Store Owner** settles **Pay Bill** (`/payment` — Cash, GCash, Card, split tender, BIR Senior/PWD & promos) and prints an **80 mm receipt** (browser print or direct WebSerial/WebUSB thermal printing). Payment releases the ticket straight to the Kitchen.
3. **Kitchen Staff** see only paid tickets on a full-screen dark **Kitchen Board** (`/kitchen` — audio chime, `All-day prep` dish tally, branch badge) and advance **New Orders -> Cooking Now -> Ready to Serve**.
4. **Server / Counter** marks ready items **Served to Table** / **Handed to Guest** inside **Orders & Serving** (`/orders`), clears finished tables, and searches past receipts inside **Order Archive** (`/orders/archive`).

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| Framework | Vue 3.5 (`<script setup>`, Composition API) + TypeScript (`~5.9`) |
| Build & Testing | Vite 8 (`@vitejs/plugin-vue`) + Vitest 5 (`npm run test`) |
| State & Routing | Pinia 4 (`auth`, `branch`, `cart`, `menu`, `orders`, `settings`, `tables`, `toast`) + Vue Router 5 |
| Styling | Tailwind CSS v4 (`@tailwindcss/vite`) with OKLCH `@theme` tokens (`src/tailwind.css`) |
| Headless UI | `@vuetify/v0` primitives wrapped in local `src/components/base/Base*` |
| HTTP Client | Axios (`Authorization: Bearer`, `X-Branch-Id`, `Retry-After` / `429` handling, `VITE_USE_MOCK` parity) |

---

## Quick Start (Inside `frontend/`)

```bash
cd frontend
npm install
npm run dev
```

Open **`http://localhost:3000`** in your browser. *(On Windows PowerShell if scripts are restricted, use `npm.cmd run dev`.)*

### Demo Accounts (Mock Mode — `VITE_USE_MOCK=true`)

Quick shift sign-in buttons on `/login`:

| Staff Name | Email | Password | Role | Default Landing Screen |
| :--- | :--- | :--- | :--- | :--- |
| **Maria Santos** | `admin@servio.local` | `admin123` | Store Owner (`admin`, `is_owner`) | `/admin/dashboard` |
| **Ana Reyes** | `hostess@servio.local` | `hostess123` | Server (`hostess`) | `/tables` |
| **Paolo Mendoza** | `cashier@servio.local` | `cashier123` | Cashier | `/payment` |
| **Ramon Cruz** | `kitchen@servio.local` | `kitchen123` | Kitchen | `/kitchen` |

---

## Available Scripts

| Command | Purpose |
| :--- | :--- |
| `npm run dev` | Start Vite dev server on port `3000` |
| `npm run test` | Run Vitest unit tests (`vitest run`) |
| `npm run type-check` | Run strict Vue + TypeScript checking (`vue-tsc --build --force`) |
| `npm run build` | Run `type-check` and production bundle (`dist/`) |
| `npm run lint` | Run ESLint across the project |

---

## Switching to Live Laravel API (Cloud or LAN)

1. Copy `.env.example` to `.env.local` (or set Vercel environment variables).
2. Set `VITE_USE_MOCK=false` and `VITE_API_BASE_URL` to your Laravel backend URL (e.g., `https://<your-azure-app>.azurewebsites.net/api` or `http://<LAN-IP>:8000/api`).
3. Rebuild with `npm run build`.

---

## Documentation Index

- **[System Architecture & Analysis](docs/ARCHITECTURE.md)** — Modules, roles, Pay-First lifecycle, Pinia stores, multi-branch switching, and UI/testing architecture.
- **[Backend API Contract](docs/API_CONTRACT.md)** — Endpoints, headers (`Authorization`, `X-Branch-Id`), multipart upload, sessions, and Pay-First invariants.
- **[Design System Specification](docs/DESIGN_SYSTEM.md)** — Black, White & Warm Orange OKLCH tokens, self-hosted typography, and 80 mm receipt printing.
- **[Staff Operations Guide](docs/USER_GUIDE.md)** — Operational manual for Store Owners, Managers, Servers, Cashiers, and Kitchen Staff.
