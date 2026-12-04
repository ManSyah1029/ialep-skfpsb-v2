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
| `hairline` | `#dddddd` | `#334155` | 1px card and table borders, ERP input borders |
| `hairline-soft` | `#ebebeb` | `#1e293b` | Subtle row dividers |
| `control` | `#8a8a8a` | `#6f809a` | Edges of storefront fields and quantity steppers (at least 3:1) |

**Storefront dark overrides.** Storefront cards sit on `surface-card`, which is the same color as the ERP's dark `surface-soft` and `hairline-soft`. `.dark .storefront` therefore lifts `surface-soft` to `#273549`, `hairline-soft` to `#334155`, and `hairline` to `#3f4e65`, so table headers and dividers stay visible inside a card.

## Typography

- **Font Stack:** `-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif`
- **Scale:** `11px` (micro badges/eyebrows), `12px` (`text-xs` labels & table headers), `14px` (`text-sm` body & table rows), `16px` (`text-base` section titles), `18px` (`text-lg` page headers), `20px`–`28px` (KPIs & storefront display).
- **Numerals:** `tabular-nums` on all `RM` currency, cattle tag numbers, weights (`kg`), headcounts, and `MYT` timestamps.

## Layout & Elevation

- **Cards & Modals:** `rounded-[14px]` with `1px solid` `border-hairline` (`bg-canvas`), flat by default; single shadow tier reserved for floating dropdowns and modals.
- **Corner radius by surface:** `rounded-card` and `rounded-lg` are tokens. The ERP uses `14px` / `8px`. The storefront uses `20px` / `12px` through the `.storefront` class on its `<body>`, so the public shop reads friendlier than the dense operations screens.
- **Glass (`glass` utility):** storefront header and success toast only, because both float over scrolling content. Menus, modals, cards, and the mobile checkout bar stay solid so text stays easy to read.
- **Inputs & Selects:** `h-10`, `rounded-lg`, `bg-canvas text-ink border-hairline`, `focus:border-ink focus:outline-none`. Inside `.storefront`, `hairline` and `border-strong` on `input`, `select`, and `textarea` resolve to `control`, and placeholders use `muted`.
- **Touch targets:** storefront buttons, links in the header, and fields are at least `44px` high on phones. Product cards return to `40px` controls from `sm` up.
- **Accessibility:** WCAG 2.1/2.2 AA (`>=4.5:1` normal text, `Escape`-dismissible + `x-trap.noscroll` modals, `aria-live="polite"` status announcements, `aria-current="page"` active nav).

## Storefront Buying Patterns

| Pattern | Rule |
|---|---|
| Price | `RM 28.00` with `per 50kg bag` under it, and `RM 0.56/kg` beside it. The per-kg price comes from `Product::price_per_kg` and is left out when the net weight is blank. |
| Stock | `Product::stock_label`: `154 in stock`, `Low stock: 35 left` (amber), `Out of stock` (error). Always a real count. |
| Product card | One link covers the card. The quantity stepper and Add to Cart sit above it, so the card is never a nested button. |
| Product photo | Cards have no photo area until a product on the page has a photo. From then on, cards without one show `No photo yet` from `sm` up so the row lines up. |
| Product page on phones | Title, price, and Add to Cart come before the details table. |
| Success | One toast (`partials/cart-toast.blade.php`, event `catalog-toast`) with a View Cart link. No second banner on the page. |
| Stock error | Next to the quantity field on the product page, in the toast on the catalog. It states how many are left and how many the customer can still add (`Product::stockLimitMessage()`). |
| Delivery | `GeneralSetting::deliveryNote()` on product, cart, and checkout pages. Admins write it in General Settings. |
| Contact | `<x-support-contact>` and the footer show the phone and email from General Settings. A blank value is hidden. |

Do not state a weight, storage temperature, delivery term, or phone number that staff have not entered. Leave it out, or write `Not listed`.

## Storefront Motion

Dial: ENERGY 2 / RHYTHM 2 / MOTION 2. Code lives in `resources/js/storefront.js` and is not loaded by the ERP.

| Motion | Where | Why |
|---|---|---|
| Intro (GSAP) | Catalog and Live Cattle headings, once per page load | Leads the eye from the heading to the search or the request steps |
| Card reveal (GSAP ScrollTrigger) | Product cards below the first screen, once | Shows that more products follow as the customer scrolls |
| Smooth scroll (Lenis) | Mouse and trackpad only | Keeps long product lists easy to follow; phones keep native scrolling |
| Magnetic pull (GSAP, 6px max) | Register, product page Add to Cart, cart Checkout | Marks the main action on the page |
| Card lift (CSS) | Product cards on hover | Shows the card is clickable |

- Do not put `x-auto-animate` on a list that filters or paginates: it overlaps old and new items while the list changes height.
- Do not put a CSS transition for `transform` or `opacity` on an element GSAP animates.
- All of it is off under `prefers-reduced-motion: reduce`.
