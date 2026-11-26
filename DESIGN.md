---
version: 2.0
name: SKFPSB-iALEP-Design-System
description: Integrated Agro-Livestock Enterprise Platform (iALEP) for Sawit Kinabalu Farm Products Sdn. Bhd. (SKFPSB). Anchored on a crisp white/slate canvas with agro-emerald (#047857) for primary operational actions and healthy states, amber (#b45309) for pending/in-progress workflows, and crimson (#e00b41 / #b91c1c) reserved strictly for destructive actions, mortality (LMC), and critical low-stock/expired alerts.
---

# SKFPSB iALEP Design System

## Color Tokens

| Token | Light Mode | Dark Mode | Semantic Role |
|---|---|---|---|
| `primary` | `#047857` | `#047857` | Primary operational CTAs, active navigation, healthy/approved states |
| `primary-active` | `#065f46` | `#065f46` | Hover/active state for primary CTAs |
| `primary-disabled` | `#a7f3d0` | `#064e3b` | Disabled primary button surface |
| `danger` | `#e00b41` | `#fb7185` | Brand accent / critical low-stock & alert text |
| `danger-bg` | `#b91c1c` | `#b91c1c` | Solid destructive buttons (Reject, Delete, Refund, Save LMC) |
| `danger-bg-hover` | `#991b1b` | `#991b1b` | Hover state for solid destructive buttons |
| `error` | `#c13515` | `#fb7185` | Validation & inline error text |
| `ink` | `#222222` | `#f1f5f9` | Primary headings, body emphasis, table values |
| `body` | `#3f3f3f` | `#cbd5e1` | Secondary prose and descriptions |
| `muted` | `#6a6a6a` | `#94a3b8` | Labels, metadata, table column headers |
| `canvas` | `#ffffff` | `#0f172a` | Primary card, modal, and input surface |
| `surface-soft` | `#f7f7f7` | `#1e293b` | Page backdrop (light), table headers, summary panels |
| `surface-strong` | `#f2f2f2` | `#334155` | Hover surfaces and secondary badges |
| `hairline` | `#dddddd` | `#334155` | 1px card, table, and input borders |
| `hairline-soft` | `#ebebeb` | `#1e293b` | Subtle row dividers |

## Typography

- **Font Stack:** `-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif`
- **Scale:** `11px` (micro badges/eyebrows), `12px` (`text-xs` labels & table headers), `14px` (`text-sm` body & table rows), `16px` (`text-base` section titles), `18px` (`text-lg` page headers), `20px`–`28px` (KPIs & storefront display).
- **Numerals:** `tabular-nums` on all `RM` currency, cattle tag numbers, weights (`kg`), headcounts, and `MYT` timestamps.

## Layout & Elevation

- **Cards & Modals:** `rounded-[14px]` with `1px solid` `border-hairline` (`bg-canvas`), flat by default; single shadow tier reserved for floating dropdowns and modals.
- **Inputs & Selects:** `h-10`, `rounded-lg`, `bg-canvas text-ink border-hairline`, `focus:border-ink focus:outline-none`.
- **Accessibility:** WCAG 2.1/2.2 AA (`>=4.5:1` normal text, `Escape`-dismissible + `x-trap.noscroll` modals, `aria-live="polite"` status announcements, `aria-current="page"` active nav).
