# Servio — Staff Operations Guide

A plain-English guide for **Store Owners**, **Managers**, **Hostesses**, **Cashiers**, and **Kitchen Staff** using Servio during daily service.

---

## 1. Signing In & Account Security

1. Open Servio in your browser (or launch the first-run **`/setup`** screen if setting up a brand-new store to create the **Store Owner** account).
2. Sign in with your **Email** and **Password**.
   - Forgot your password? Click **Forgot password?** on `/login` to request a reset email (requires mail/SMTP setup on the server), or ask a **Store Owner / Manager** to reset your temporary password inside **Staff & Access**.
3. On first sign-in with a temporary password, Servio prompts you to set a new password (**8+ characters with letters and numbers**).
4. **Account & Active Devices:** Click your name card at the bottom of the left sidebar anytime to inspect signed-in devices, click **Sign out all devices** if a tablet was lost/left open, or update your password.

---

## 2. Floor, Ordering, Billing & Serving (**Pay First, Dine After**)

### Hostess (Dining Floor & Seating)
1. **Floor Tables (`/tables`):** Tap any **Available** table to start a dine-in order (`/pos`), tap **New Takeout** for counter orders, or tap an **Occupied** table to add extra food or clear the table once guests finish dining.
2. **Take Order (`/pos`):** Tap dishes to add them straight to **Your Order** (use **Add kitchen note** for special requests). Tap **Proceed to Payment** (or print the **Ref Slip** `ORD-#` for the guest to pay at the counter).
3. **Orders & Serving (`/orders`):**
   - **Ready & Serving:** Watch for `"Table # food is ready!"`, pick up plates from the kitchen pass, tap **Served to Table** (or **Handed to Guest**), and tap **Mark Done & Clear Table** when guests leave.
   - **In Kitchen / Payment Queue:** Track kitchen progress or unpaid tickets without cluttering ready plates.
4. **Order Archive (`/orders/archive`):** Look up past orders and reprint receipts when needed.

### Cashier (Counter Checkout & Shift Drawer)
1. **Pay Bill (`/payment`):** Enter the customer's **Order Reference Number** (`ORD-#`) or click an order under **Waiting for Payment**.
   - Apply **Senior Citizen / PWD (20% + VAT-exempt)** or active **Preset Promos** if eligible.
   - Collect **Cash** (with automatic change calculation), **GCash**, or **Card** (including split payments), then tap **Confirm & Send to Kitchen**.
   - Print the **80 mm receipt** (opens automatically if **Auto-print** is turned on in Store Settings).
2. **Take Order / Extra Food / Unpaid Edits:** Can also take orders, add dishes to unpaid bills, or cancel unpaid orders before payment.
3. **Daily Records (`/admin/operations`):** Review today's completed orders and submit your **Cash Count** (Shift Closeout) at end of shift.

---

## 3. Kitchen Staff (`Kitchen Board` at `/kitchen`)

- Runs full-screen in dark high-contrast mode with prices hidden:
  - A gentle **chime** and yellow highlight alert you when a newly paid ticket lands (toggle **Sound On / Muted** anytime, or tap **Refresh**).
  - Use the **All-day prep** bar at the top to see total portions across active tickets for batch cooking.
  - Tap **Start cooking** (`New Orders` -> `Cooking Now`), then tap **Ready to Serve** once plated at the pass.

---

## 4. Store Owner & Manager Guide

- **Overview & Sales Report (`/admin/dashboard`, `/admin/reports`):** Monitor live sales, table occupancy, payment breakdowns, 24-hour busy periods, print full-page/receipt sales summaries, or download spreadsheet exports (plus clickable **Branch Comparison** cards when managing 2+ branches).
- **Menu & Promos (`/admin/menu`):** Add/edit dishes with photo uploads, toggle **Sold Out**, set daily portion limits + **Auto-refill daily** templates (**Reset Opening Stock** refills tracked dishes in one tap), manage branch-specific stock/price overrides when multi-branch is enabled, and configure reusable checkout promos.
- **Staff & Access (`/admin/users`):** Create staff accounts, assign branches, reset temporary passwords, and deactivate former staff cleanly without erasing historical order attribution. *(Only the Store Owner can create/manage Manager accounts.)*
- **Store Settings (`/admin/settings`):** Update store name/address/TIN, toggle 12% VAT & dine-in service charge %, pair a direct **80 mm Serial/USB thermal printer** + **Auto-print**, and add/manage **Branch Locations** (Store Owner only). Switch branches anytime using the sidebar selector or filter dropdowns.
