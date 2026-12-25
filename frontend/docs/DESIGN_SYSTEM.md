# Servio Design System Specification

## 1. Visual Direction: Black, White & Warm Orange Hospitality POS

Servio pairs the clarity of modern POS terminals with a crisp **Studio White, Obsidian Black, and Warm Orange** triad tailored for dining rooms, checkout counters, and dark kitchen displays:

- **Studio white & neutral surfaces** (`--color-bg`, `--color-surface`), **obsidian black sidebar & headers** (`--color-sidebar`), and a **warm burnt-orange primary accent** (`--color-accent` on light surfaces, `--color-accent-bright` on dark surfaces) reserved for transactional CTAs and focal POS states.
- **Architectural elevation:** subtle `1px` hairlines (`--color-line`), `--shadow-card` resting card elevation, and `--shadow-float` on dialogs and drawers.
- **Kitchen Display dark theme:** high-contrast dark espresso surfaces (`--color-kds-bg`) with honey, cool slate, copper-orange, and berry semantic tokens (`>= 7:1` legibility).

All tokens live inside `@theme` in [src/tailwind.css](../src/tailwind.css).

---

## 2. OKLCH Color Tokens (Verified in `src/tailwind.css`)

| Token | Value | Usage |
| :--- | :--- | :--- |
| `--color-bg` | `oklch(98.4% 0.003 65)` | Warm studio off-white canvas |
| `--color-surface` | `oklch(100% 0 0)` | Pure white cards, inputs, modals |
| `--color-ink` | `oklch(12.5% 0.006 40)` | Crisp primary text & dark buttons |
| `--color-muted` | `oklch(44.5% 0.010 45)` | Subtitles & supporting labels |
| `--color-line` | `oklch(91.2% 0.006 55)` | Hairline borders & dividers |
| `--color-sidebar` | `oklch(11.5% 0.007 38)` | Obsidian navigation rail |
| `--color-accent` | `oklch(56.5% 0.185 44.5)` | Warm burnt-orange primary CTAs |
| `--color-accent-bright` | `oklch(73.5% 0.182 48)` | Vibrant tangerine accents on dark rails |
| `--color-honey` / `-ink` / `-bg` | `78%` / `41%` / `96.5%` | Unpaid / Pending / Statutory warning accents |
| `--color-pot` / `-ink` / `-bg` | `52%` / `34%` / `95.5%` | Cooking / In-progress state |
| `--color-leaf` / `-ink` / `-bg` | `58%` / `46%` / `96.5%` | Ready / Paid / Food ready state |
| `--color-berry` / `-ink` / `-bg` | `56%` / `46%` / `96%` | Cancelled / Refund / Overdue (`>10m`) |
| `--color-kds-bg` / `--color-kds-ink` | `oklch(12.5% 0.008 40)` / `oklch(97% 0.003 55)` | Full-screen Kitchen Display dark canvas |

> Every status badge (`StatusBadge.vue`) pairs **color + icon + text label**.

---

## 3. Self-Hosted Typography (100% Offline, Native `U+20B1` `₱`)

Bundled locally in [src/main.ts](../src/main.ts) with native Philippine Peso (`₱`) glyphs:

| Role | Font Family | Usage |
| :--- | :--- | :--- |
| **Display Geometric** | `Plus Jakarta Sans Variable` | Brand wordmark, headlines, section titles, order totals |
| **UI / Body Sans** | `Inter Variable` | Body copy, navigation, form controls, tables |
| **Tabular Monospace** | `Geist Mono` | Order refs (`ORD-#`), timers, timestamps, and 80 mm receipts |

---

## 4. Responsive Layout & 80 mm Receipt Print

- **Desktop (`1280px+`):** `224px` obsidian sidebar (`xl:`), docked POS order tray, 2–4 column cards.
- **Tablet (`768–1279px`):** `72px` collapsed obsidian icon rail (`ServioLogo` icon + icon tooltips) and responsive grids.
- **Phone (`< 768px`):** Frosted bottom tab bar + `More` overflow sheet + mobile cart drawer (`BaseSheet`).
- **Kitchen Board (`/kitchen`):** Full-screen standalone 2-column dark layout with `All-day prep` strip and bottom **Ready to serve** pass shelf.
- **80 mm Printing (`ReceiptView.vue`, `ReceiptSlip.vue`, `thermalPrinter.ts`):** Supports `@page { size: 80mm auto; margin: 0; }` browser printing (`72mm` / `42ch` Geist Mono) as well as direct ESC/POS output over WebSerial / WebUSB.
