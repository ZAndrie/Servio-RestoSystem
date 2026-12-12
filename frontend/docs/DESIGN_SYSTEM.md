# Servio Design System Specification

## 1. Visual Direction: Black, White & Emerald Hospitality POS

Servio pairs the precision clarity of modern FinTech & POS terminals with a crisp **Black, White, and Emerald Green** triad tailored for dining rooms, checkout counters, and hot kitchen lines:

- **Pure white & neutral surfaces** (`--color-bg` `oklch(98.2% 0.002 165)`, `--color-surface` `#FFFFFF`), **obsidian carbon black** navigation & KDS frames (`--color-sidebar` `oklch(11.5% 0.006 165)`), and an **emerald green primary accent** (`--color-accent` `oklch(49.5% 0.155 158)` with `--color-accent-bright` `oklch(72% 0.165 158)` on dark grounds) reserved for primary transactional CTAs and focal POS states.
- **Architectural elevation**: subtle `1px` hairlines (`--color-line`), `--shadow-card` resting elevation on cards, and `--shadow-float` reserved for modals, drawers, and dropdowns.
- **Kitchen Display dark theme** uses obsidian surfaces (`--color-kds-bg` `oklch(12.5% 0.008 260)`) with high-contrast amber/copper/emerald status tokens (`>= 7:1`) readable from 2–3 meters.

All design tokens live in a single Tailwind v4 `@theme` block inside [src/tailwind.css](../src/tailwind.css).

---

## 2. Color Tokens (OKLCH)

| Token | Value | Role |
| :--- | :--- | :--- |
| `--color-bg` | `oklch(98.2% 0.002 165)` | Crisp neutral off-white canvas |
| `--color-surface` | `oklch(100% 0 0)` | Pure white cards, inputs, panels |
| `--color-ink` | `oklch(12.5% 0.006 240)` | Crisp black primary text & dark actions |
| `--color-muted` | `oklch(44.5% 0.010 240)` | Secondary subtitles & helper copy |
| `--color-line` | `oklch(91.2% 0.004 165)` | Crisp hairline borders & dividers |
| `--color-sidebar` | `oklch(11.5% 0.006 165)` | Obsidian black sidebar, colophon & dark panels |
| `--color-accent` | `oklch(49.5% 0.155 158)` | Emerald green transactional CTAs & light-surface accents |
| `--color-accent-bright` | `oklch(72% 0.165 158)` | Luminous emerald green accents on obsidian black surfaces |
| `--color-honey` / `-ink` / `-bg` | `78%` / `41%` / `96.5%` | Pending / Unpaid / Statutory badge status |
| `--color-pot` / `-ink` / `-bg` | `62%` / `45%` / `96%` | Cooking / Occupied status |
| `--color-leaf` / `-ink` / `-bg` | `58%` / `37%` / `95.5%` | Available / Ready / Paid / VAT-Exempt status |
| `--color-berry` / `-ink` / `-bg` | `56%` / `46%` / `96%` | Cancelled / Error / Overdue (`>10m`) |
| `--color-kds-bg` / `--color-kds-ink` | `oklch(12.5% 0.008 260)` / `oklch(97% 0.003 250)` | Kitchen Display full-screen dark board |

> Every status badge (`StatusBadge.vue`) pairs **color + icon + text label**.

---

## 3. Self-Hosted Typography (100% Offline, Native `U+20B1` `₱`)

All three font families are self-hosted via `@fontsource-variable` / `@fontsource` (imported in [src/main.ts](../src/main.ts)) and include native `U+20B1` (`₱`) support:

| Role | Font Family | CSS Variable | Usage |
| :--- | :--- | :--- | :--- |
| **Display Geometric** | `Plus Jakarta Sans Variable` | `--font-serif` / `.font-display` | Wordmark, headlines, section headings, card titles, large order totals |
| **UI / Body Sans** | `Inter Variable` | `--font-sans` | Body copy (`15px` base), navigation, buttons, inputs, tables |
| **Tabular Monospace** | `Geist Mono` | `--font-mono` | Order refs, timestamps, timers, currency codes, and 80 mm thermal receipts |

### Scales & Radii
- **Type Sizes**: `text-xs` (`12px`), `text-sm` (`14px`), `text-base` (`15px`), `text-lg` (`18px`), `text-xl` (`22px`), `text-2xl` (`30px`).
- **Radii**: `--radius-input` (`8px`), `--radius-card` (`12px`), `--radius-pill` (`999px`).

---

## 4. Responsive Layout & Touch Ergonomics

| Breakpoint | Shell Navigation | Take Order (`/pos`) | Tables & Admin Screens |
| :--- | :--- | :--- | :--- |
| **Desktop (`1280px+`)** | `224px` obsidian sidebar (`ServioLogo` + subtle glass active state) | Menu grid + docked `356px` right order panel | 4-column visual floor plan; full data tables |
| **Tablet (`768–1279px`)** | `72px` collapsed obsidian icon rail | 2-column menu grid + docked order panel (`1024px+`) or sticky summary drawer (`768–1023px`) | 2–3 column floor plan; responsive tables |
| **Phone (`< 768px`)** | Frosted obsidian bottom tab bar (`safe-pb-bar`) | 1-column menu cards + sticky summary bar opening bottom `BaseSheet` | 1-column cards; stacked mobile lists (zero horizontal scroll) |
| **Kitchen Role** | Full-screen standalone KDS | — | High-contrast dark 2-column board (`New Orders` \| `Cooking Now`) + pass shelf |

---

## 5. 80 mm Thermal Receipt Print Specification

Defined in [src/tailwind.css](../src/tailwind.css) (`@media print`) and [src/components/ReceiptView.vue](../src/components/ReceiptView.vue):
- `@page { size: 80mm auto; margin: 0; }`
- Printable content width: **`72mm`** (`4mm` horizontal margins) with `max-w-[42ch]` **Geist Mono** tabular columns.
- Hides all chrome (`.no-print`) and prints pure monochrome receipt details via `.receipt-print-portal`.
