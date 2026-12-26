# Servio Frontend — System Analysis & Architecture

## 1. Executive Analysis

Servio is a Vue 3 + TypeScript + Pinia + Vue Router + Tailwind CSS v4 + `@vuetify/v0` single-page application implementing front-of-house ordering, counter checkout, kitchen display, multi-branch governance, and back-office reporting under a strict **Pay First, Dine After** invariant.

### Architectural Highlights
- **Zero External CDN Dependencies:** All fonts (`Plus Jakarta Sans Variable`, `Inter Variable`, `Geist Mono`), SVG icons (`BaseIcon.vue`), logos (`ServioLogo.vue`), and starter dish photography are self-hosted locally in the bundle or `public/`.
- **Dual-Mode Service Layer (`VITE_USE_MOCK`):** Every API call flows through `src/services/*` (`api.ts`, `branchService.ts`, `menuService.ts`, `orderService.ts`, `promoService.ts`, `reportService.ts`, `settingsService.ts`, `shiftService.ts`, `tableService.ts`, `userService.ts`). Production builds fail closed (`USE_MOCK` false unless explicitly opted in).
- **Zero-Reflow Live Sync (`3.5s` Polling):** `useOrdersStore` polls every `3.5s` and patches active order objects in place while `KitchenView.vue` triggers Web Audio arrival chimes + `8s` card highlights cleanly.
- **Multi-Branch & Session Security:** Axios (`src/services/api.ts`) injects `Authorization: Bearer` and `X-Branch-Id`, tracks session `expires_at`, formats `429 Retry-After` messages cleanly, and supports **Account & Active Devices** (`GET /api/sessions`, `POST /api/logout-all`, password updates).

---

## 2. Functional Module Coverage

| # | Module | Primary Views | Stores & Services | Key Operational Rules |
| :- | :--- | :--- | :--- | :--- |
| **1** | **Auth, Setup & Sessions** | `SetupView.vue`, `LoginView.vue`, `ResetPasswordView.vue`, `AccountSecurityModal.vue` | `stores/auth.ts`, `router/index.ts`, `services/api.ts` | First-run `/setup` owner provisioning, email login, forgot/reset password, active-account verification, `must_change_password`, active device list & `Sign out all devices`. |
| **2** | **Staff & Access** | `UsersView.vue` | `services/userService.ts` | Owner creates Managers & station staff; Managers manage station staff (`hostess`, `cashier`, `kitchen`), assign branches, reset temporary passwords, soft toggle active state. |
| **3** | **Floor Tables** | `TablesView.vue` | `stores/tables.ts`, `services/tableService.ts` | Branch-scoped visual floor map showing Available, Unpaid, Occupied, and Food Ready states; Admin-only early force-release. |
| **4** | **Menu, Promos & Stock** | `MenuManagementView.vue` | `stores/menu.ts`, `services/menuService.ts`, `promoService.ts` | Dish CRUD with photo upload (`<= 5 MB`), `Sold Out` switch, `daily_stock`, opening `default_daily_stock` + one-tap reset, per-branch stock/availability/price overrides, preset checkout promos. |
| **5** | **Take Order, Orders & Archive** | `PosView.vue`, `ActiveOrdersView.vue`, `OrderArchiveView.vue` | `stores/cart.ts`, `stores/orders.ts`, `services/orderService.ts` | One-tap POS (`dine_in` / `takeout`), separated **Ready & Serving**, **In Kitchen**, **Payment Queue** tabs on `/orders`, and searchable **Order Archive** on `/orders/archive`. |
| **6** | **Kitchen Display (KDS)** | `KitchenView.vue`, `OrderCard.vue` | `stores/orders.ts`, `composables/useTicker.ts` | Full-screen dark high-contrast board (no sidebar), **paid tickets only**, `All-day prep` dish quantity bar, Web Audio chime, `>10m` overdue alerts, branch badge/switcher. |
| **7** | **Pay Bill & 80mm Printing** | `PaymentView.vue`, `ReceiptView.vue`, `OrderReceiptModal.vue` | `stores/orders.ts`, `utils/pricing.ts`, `utils/thermalPrinter.ts` | Upfront Cash/GCash/Card & split tender, BIR Senior/PWD (20% + VAT-exempt) & promos, browser print + direct 80mm WebSerial/WebUSB thermal printing & auto-print. |
| **8** | **Overview, Reports, Closeouts & Branches** | `DashboardView.vue`, `OperationsAuditView.vue`, `StoreSettingsView.vue` | `stores/branch.ts`, `stores/settings.ts`, `services/reportService.ts`, `shiftService.ts`, `branchService.ts` | Overview KPIs + multi-branch comparison cards, `Asia/Manila` date-range & peak-hour sales reports, CSV/print sheets, shift closeouts, and Store/Branch location settings. |

---

## 3. Role-Based Access Control (RBAC) Matrix

Enforced in [src/router/index.ts](../src/router/index.ts) and reflected in [src/components/AppShell.vue](../src/components/AppShell.vue):

| Route | View Component | Store Owner / Manager (`admin`) | Cashier | Server (`hostess`) | Kitchen |
| :--- | :--- | :---: | :---: | :---: | :---: |
| `/setup`, `/login`, `/forgot-password`, `/reset-password` | Setup / Auth Views | Guest only | Guest only | Guest only | Guest only |
| `/tables` | `TablesView.vue` | Yes | Blocked | **Default** | Blocked |
| `/pos` | `PosView.vue` | Yes | Yes | Yes | Blocked |
| `/payment/:id?` | `PaymentView.vue` | Yes | **Default** | Blocked | Blocked |
| `/orders` | `ActiveOrdersView.vue` | Yes | Yes | Yes | Blocked |
| `/orders/archive` | `OrderArchiveView.vue` | Yes | Yes | Yes | Blocked |
| `/kitchen` | `KitchenView.vue` | Yes | Blocked | Blocked | **Default** |
| `/admin/operations` | `OperationsAuditView.vue` | Yes | Daily Records | Blocked | Blocked |
| `/admin/dashboard`, `/reports`, `/menu`, `/users`, `/settings` | Admin Views | Yes *(Owner-only branches & Managers)* | Blocked | Blocked | Blocked |

---

## 4. Component & Test Tooling

- **Headless UI Primitives (`src/components/base/`):** Wraps `@vuetify/v0` (`Button.Root`, `Dialog.*`, `Switch.Root`, `Alert.Root`, `useClickOutside`, `toHighlight`) in accessible `Base*` wrappers (`44px+` touch targets, `0` grace loading transitions, shared global 1s ticker `useTicker.ts`).
- **Automated Testing & Type Safety:**
  - `npm run test` runs **Vitest** (`src/__tests__/` covering BIR centavo pricing/discounts, `format` utilities, `X-Branch-Id` resolution, and `429 Retry-After` error handling).
  - `npm run build` runs strict `vue-tsc --build --force` + Vite production bundling.
