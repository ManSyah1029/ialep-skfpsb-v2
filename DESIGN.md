---
name: "SKFPSB iALEP Design System"
description: "Calm, direct agro-livestock enterprise and commercial storefront system for Sawit Kinabalu Farm Products Sdn. Bhd. (SKFPSB)."
colors:
  primary: "#047857"
  primary-active: "#065f46"
  primary-disabled: "#a7f3d0"
  amber: "#b45309"
  amber-bg: "#fffbeb"
  danger: "#e00b41"
  danger-bg: "#b91c1c"
  danger-bg-hover: "#991b1b"
  error: "#c13515"
  ink: "#222222"
  body: "#3f3f3f"
  muted: "#6a6a6a"
  canvas: "#ffffff"
  surface-soft: "#f7f7f7"
  surface-strong: "#f2f2f2"
  hairline: "#dddddd"
  hairline-soft: "#ebebeb"
  control: "#8a8a8a"
  dark-canvas: "#0f172a"
  dark-card: "#1e293b"
  dark-surface-soft: "#273549"
  dark-ink: "#f1f5f9"
typography:
  display:
    fontFamily: "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "2rem"
    fontWeight: 700
    lineHeight: 1.2
    letterSpacing: "-0.025em"
  headline:
    fontFamily: "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 700
    lineHeight: 1.25
    letterSpacing: "-0.02em"
  title:
    fontFamily: "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "1rem"
    fontWeight: 600
    lineHeight: 1.4
    letterSpacing: "0em"
  body:
    fontFamily: "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400,
    lineHeight: 1.6
    letterSpacing: "0em"
  label:
    fontFamily: "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 600
    lineHeight: 1.35
    letterSpacing: "0.02em"
rounded:
  sm: "6px"
  md: "10px"
  lg: "12px"
  card-erp: "14px"
  card-storefront: "20px"
  full: "9999px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "16px"
  lg: "24px"
  xl: "32px"
  2xl: "48px"
components:
  button-primary:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.canvas}"
    rounded: "{rounded.md}"
    padding: "10px 20px"
    height: "44px"
  button-primary-hover:
    backgroundColor: "{colors.primary-active}"
    textColor: "{colors.canvas}"
  button-secondary:
    backgroundColor: "{colors.canvas}"
    textColor: "{colors.primary}"
    rounded: "{rounded.md}"
    padding: "10px 16px"
    height: "40px"
  button-destructive:
    backgroundColor: "{colors.danger-bg}"
    textColor: "{colors.canvas}"
    rounded: "{rounded.md}"
    padding: "10px 16px"
    height: "40px"
  input-field:
    backgroundColor: "{colors.canvas}"
    textColor: "{colors.ink}"
    rounded: "{rounded.md}"
    padding: "0 12px"
    height: "44px"
  card-surface:
    backgroundColor: "{colors.canvas}"
    textColor: "{colors.ink}"
    rounded: "{rounded.card-storefront}"
    padding: "16px"
  badge-emerald:
    backgroundColor: "{colors.primary-disabled}"
    textColor: "{colors.primary-active}"
    rounded: "{rounded.full}"
    padding: "2px 10px"
  badge-amber:
    backgroundColor: "{colors.amber-bg}"
    textColor: "{colors.amber}"
    rounded: "{rounded.full}"
    padding: "2px 10px"
  badge-crimson:
    backgroundColor: "#fef2f2"
    textColor: "{colors.danger-bg}"
    rounded: "{rounded.full}"
    padding: "2px 10px"
  chip-active:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.canvas}"
    rounded: "{rounded.full}"
    padding: "8px 16px"
  chip-inactive:
    backgroundColor: "{colors.surface-soft}"
    textColor: "{colors.ink}"
    rounded: "{rounded.full}"
    padding: "8px 16px"
---

# Design System: SKFPSB iALEP

## Overview

**Creative North Star: "The Estate Ledger"**

SKFPSB iALEP bridges commercial agro-livestock e-commerce with estate herd operations in a calm, direct visual language built for real Sabah trade rather than decorative retail theater. Commercial buyers ordering 50kg feed pellets, estate fertilizers, chilled beef cuts, or ear-tagged live cattle share one structured design grammar with the operations team reconciling warehouse ledgers, calving records, and movement vouchers.

The atmosphere is crisp, matter-of-fact, and restrained: clean surfaces at rest framed by hairline borders, exact tabular Ringgit (`RM`) and weight (`kg`) accounting, and unembellished copy grounded strictly in recorded database facts. Both public storefront and internal ERP views reject synthetic marketing tropes, ornamental gradients, and fabricated placeholder product photography or testimonials.

**Key Characteristics:**
- Calm, operational, and direct interface utility backed by structured Sabah estate data (`RM`, `kg`, `MYT`, ear tags).
- Dual-density radius grammar matching audience expectations: softer rounded corners (`20px` cards, `12px` / `10px` controls) on the public `.storefront`, tighter precision (`14px` cards, `8px` controls) inside the internal operations ERP.
- Restrained action weight: outlined emerald buttons on repeated catalog cards keep solid `Canopy Emerald` focused on primary commitments such as Checkout, Place Order, and Live Cattle inquiry actions.
- Touch-first resilience on mobile (`>=44px` hit targets, non-wrapping currency figures, stacked cards below medium breakpoints) paired with compact scannable tables on desktop.

## Colors

Grounded neutrals carry structural layout and ledger readability, letting `Canopy Emerald`, `Harvest Amber`, and `Alert Crimson` signal commitment, pending hold, or operational risk without visual noise.

### Primary
- **Canopy Emerald** (`#047857` / dark link variant `#34d399`): Used for primary commercial and operational actions (Checkout, Place Order, Browse Live Cattle CTA), active dark/light accents, native checkbox/radio accent fills, focus rings on pagination controls, and healthy/approved status indicators (`>=4.5:1` contrast with white text `#ffffff`).
- **Canopy Deep** (`#065f46`): Hover and active state for filled primary buttons, tightening luminance cleanly on pointer press without changing shape.
- **Canopy Mist** (`#a7f3d0` light / `#064e3b` dark): Disabled primary button background surface and soft approved badge backing.

### Secondary
- **Harvest Amber** (`#b45309` on `#fffbeb` light / `#fcd34d` on dark amber tint): Pending payment holds, active countdown timers (`Hold: MM:SS`), low-stock warnings (`Low stock: N left`), and awaiting-endorsement statuses in livestock and transfer workflows.

### Tertiary
- **Alert Crimson** (`#e00b41` light / `#fb7185` dark): High-contrast danger text and expired/deceased indicators.
- **Destructive Crimson** (`#b91c1c` fill, `#991b1b` hover): Reserved strictly for irreversible actions such as Reject, Delete, Refund, and Mortality (`LMC`) recording.
- **Error Rust** (`#c13515` light / `#fb7185` dark): Inline validation messages, invalid input borders (`aria-invalid="true"`), and checkout alert summaries.

### Neutral
- **Chalk Canvas** (`#ffffff`): Default card, modal, and form input background in light mode.
- **Soft Stone** (`#f7f7f7`): Light page backdrop inside ERP shells, secondary filter pill fills, table header rows, and inactive disabled pagination buttons.
- **Warm Mist** (`#f2f2f2`): Secondary hover backgrounds and compact metadata chips (`Estate Feed`, `Chilled`, `Frozen`).
- **Ledger Ink** (`#222222`): Primary headings, product names, currency figures, and selected category chip background.
- **Charcoal Body** (`#3f3f3f`): Standard prose, descriptions, and per-kg comparisons.
- **Field Muted** (`#6a6a6a`): Supporting timestamps (`MYT`), metadata labels, and footer legal copy (`>=4.8:1` on all light surfaces).
- **Hairline Slate** (`#dddddd`) & **Hairline Soft** (`#ebebeb`): Crisp `1px` borders for cards and horizontal table/row dividers.
- **Control Graphite** (`#8a8a8a` light / `#6f809a` dark): Dedicated `>=3:1` non-text border token automatically bound to `input`, `select`, and `textarea` elements inside `.storefront`.

### Dark Mode & Storefront Overrides
- **Night Slate** (`#0f172a`), **Slate Card** (`#1e293b`), and **Storefront Slate** (`#273549` / border `#3f4e65`): In `.dark`, page canvas shifts to `#0f172a` with `#f1f5f9` primary ink (`16.30:1`). Inside `.dark .storefront`, `surface-soft` lifts from `#1e293b` to `#273549` so card headers, summary callouts, and dividers never flatten into `#1e293b` cards.

### Named Rules
**The One-Commitment Emerald Rule.** Reserve solid `Canopy Emerald` (`#047857`) buttons on dense views for the page's primary forward commitment (such as Browse Live Cattle, Proceed to Checkout, or Place Order); repeated catalog card actions use outlined emerald styling so a 12-card grid stays calm.
**The Earned-Crimson Rule.** Never apply red or crimson tones decoratively; reserve them strictly for mortality records, depleted stock, expired holds, validation errors, and destructive confirmations.
**The Neutral COD Rule.** Confirmed Cash on Delivery orders awaiting collection use a neutral badge (`Pay on delivery`) rather than amber warning chrome, because unpaid status at order placement is expected rather than at risk.

## Typography

**Display & Body Font:** `-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif`

**Character:** Relying on crisp system grotesk typography keeps page weight light, legibility immediate across Windows, macOS, Android, and iOS devices, and numeric tables razor-sharp via strict `tabular-nums` alignment.

### Hierarchy
- **Display** (`700`, `2rem` / `32px`, `1.2` line height, `-0.025em` tracking): Storefront hero headings (`SKFPSB Commercial Agro-Livestock Catalog`) and top-level KPI metrics.
- **Headline** (`700`, `1.5rem` / `24px`, `1.25` line height, `-0.02em` tracking): Account section headers (`My Orders`, `Shopping Cart`, `Checkout`) and error headings.
- **Title** (`600`, `1rem` / `16px`, `1.4` line height): Card titles, drawer section headings, and order summary headers.
- **Body** (`400`, `0.875rem` / `14px`, `1.6` line height, constrained to `65ch` on descriptions): Product specifications, delivery policies, and table rows.
- **Label** (`600`, `0.75rem` / `12px`, `1.35` line height): Form field labels, table column headers, status badges, and SKU/unit captions (`11px` permitted only on ultra-compact corner counters and header eyebrows).

### Named Rules
**The Tabular Ledger Rule.** Apply `tabular-nums` and `whitespace-nowrap` to every Ringgit currency figure (`RM 244.80`), kilogram weight, stock quantity, ear tag (`SK-SKUC-0001`), countdown timer, and `MYT` timestamp so columns align vertically and `RM` never wraps onto an orphaned line.

## Layout

Content lives inside centered responsive containers (`max-w-[1280px]` on catalog and footer bands; `max-w-[1140px]` on detail, cart, checkout, and account flows) with `16px` (`px-4`) outer phone gutters scaling to `24px` (`sm:px-6`) and `32px` (`lg:px-8`).
- **Grid Structure:** Catalog switches from `1` column on mobile to `2` columns (`sm`) and `4` columns (`lg`) with consistent `20px` (`gap-5`) guttering. Product detail, cart, and checkout pair `7` or `8` main grid columns against a `4`- or `5`-column sticky right-hand summary panel (`lg:sticky lg:top-28`).
- **Mobile Reading Order:** On `product-detail`, phones stack Product Name -> Pricing & Add-to-Cart panel -> Specifications table first; desktop keeps Specifications beneath Name while pinning the Order panel beside both.
- **Touch Density:** Mobile interactive targets enforce a strict `>=44px` floor (`min-h-[44px]`), relaxing to `40px` (`sm:h-10`) or `36px` (`sm:h-9`) inside dense desktop cards and toolbars.

## Elevation & Depth

Surfaces remain crisp and flat at rest through `1px solid` hairline separation and tonal shifts (`#ffffff` vs `#f7f7f7` in light mode; `#0f172a` vs `#1e293b` vs `#273549` in dark mode). Box shadows enter only to separate floating overlays or interactive sticky summaries from scrolling content.

### Shadow Vocabulary
- **Sticky Summary & Floating Pill** (`0 0 0 1px rgba(0, 0, 0, 0.02), 0 2px 6px 0 rgba(0, 0, 0, 0.04), 0 4px 8px 0 rgba(0, 0, 0, 0.10)`): Catalog search pill and sticky Order Summary asides.
- **Floating Glass (`glass` utility)** (`backdrop-filter: blur(20px) saturate(1.6)` over `78%` opacity `canvas`): Applied exclusively to the sticky storefront top navigation bar (`resources/views/layouts/storefront.blade.php`) and floating cart toast (`resources/views/partials/cart-toast.blade.php`), falling back to solid `canvas` under `prefers-reduced-transparency: reduce`.
- **Card Hover & Modals** (medium elevation shadow on desktop card hover `-4px` lift, large overlay shadow on mobile drawer and account dropdown, and deep elevation shadow inside darkened translucent dialog backdrops).

### Named Rules
**The Flat-By-Default Rule.** Cards, tables, and form containers sit flat with `1px` hairline borders; elevate only floating layers (`sticky`, dropdowns, modals, toasts) or active hover states.
**The Solid-Reading Rule.** Never place `glass` translucency on dropdown menus, modals, content cards, or the mobile sticky checkout bar so readable contrast remains unconditional.

## Shapes

The system deliberately splits radius sharpness between its two surfaces: internal ERP screens keep crisp architectural corners (`14px` cards, `8px` buttons/inputs), while the public `.storefront` softens into approachable commercial geometry (`20px` cards via `--radius-card`, `12px` buttons/selects, `10px` badges and alerts) paired with full pills (`9999px`) on search bars, category filter chips, status tags, and circular icon buttons. Native `<input type="checkbox">` and `<input type="radio">` controls carry brand emerald accent color (`#047857` light / `#34d399` dark).

## Components

Every interactive unit favors clear affordances, visible keyboard focus, and explicit loading feedback (`wire:loading.attr="disabled"`).

### Buttons
- **Primary Filled:** Full radius (`rounded-lg`, `12px` storefront / `8px` ERP), `Canopy Emerald` (`#047857`) background with `#ffffff` text, transitioning on hover to `Canopy Deep` (`#065f46`), `h-11` (`44px`) to `h-12` (`48px`) on checkout/CTAs.
- **Outlined Secondary (Catalog Cards):** `1px` emerald border (`Canopy Emerald` `#047857` light, bright emerald dark tint) with transparent surface that fills solid `Canopy Emerald` on hover.
- **Danger Filled / Outlined:** Filled `Destructive Crimson` (`#b91c1c`) for ERP deletions/rejections; outlined `Error Rust` (`#c13515`) for reversible storefront actions like `Cancel order`.

### Chips & Status Badges
- `<x-status-badge>` (`resources/views/components/status-badge.blade.php`) renders `9999px` pill badges across 4 semantic tones (`emerald`, `amber`, `crimson`, `neutral`) with accessible border tints in both modes.
- Category header icons on product cards apply distinct soft tonal accents per category (`animal-feed` emerald, `commercial-fertilizers` amber, `processed-beef` rose, `palm-based-products` neutral), paired with `Estate Feed` and `Chilled` / `Frozen` badges when recorded on the model.

### Cards / Containers
- **Single-Link Product Card:** One stretched title anchor makes the entire card clickable while quantity steppers and `Add to Cart` buttons sit on a raised foreground layer above it, avoiding nested interactive elements. Cards reserve 4-to-3 landscape photo headers only when at least one SKU on the page has an uploaded `image_path`.
- **Single Surface Rule:** Form callouts inside cards (guest prompts in Cart, `Request Scope` in Live Cattle) use soft tonal shading (`Soft Stone` `#f7f7f7` or faint emerald tint) without a second border box inside a bordered card.

### Inputs, Selects & Steppers
- Text fields and selects run `44px` (`h-11`) on phones and `40px` (`sm:h-10`) on desktop inside `.storefront`, bordered with `Control Graphite` (`>=3:1`). Focus replaces the border with `focus:border-ink focus:ring-1 focus:ring-ink` (never switching border width from `1px` to `2px`, avoiding layout shift).
- Error states set `aria-invalid="true"`, border `Error Rust`, and scroll into view using Lenis-safe jumping (`window.__lenis.scrollTo`) on checkout failure.
- Quantity steppers (`- [qty] +`) enforce over-stock clamping in both Alpine UI and Livewire (`ShoppingCart`, `ProductDetail`), keeping totals synced and announcing `Product::stockClampedMessage()` inline beneath the row.

### Navigation & Pagination
- **Sticky Glass Header:** Logo link (`min-h-[44px]`), single-row desktop nav (`aria-current="page"` underline), theme toggle, `CartBadge` (`aria-label="Shopping cart, N items"` + `aria-hidden` counter dot), and account dropdown / auth buttons. Below `lg`, the mobile menu opens an `x-trap.noscroll`, `Escape`-dismissible dialog containing an inside `Close navigation menu` (`X`) button and direct `My Orders` + `Address Book` links.
- **Accessible Pagination:** Custom Livewire and Laravel Tailwind views (`resources/views/vendor/livewire/tailwind.blade.php`, `resources/views/vendor/livewire/simple-tailwind.blade.php`, and `resources/views/vendor/pagination/tailwind.blade.php`) render `>=44px` touch buttons, plain `Previous` and `Next` labels paired with hidden chevron icons, and high-contrast `Canopy Emerald` (`#047857`) focus rings.

### Storefront Motion & Buying Patterns
- Motion (`resources/js/storefront.js`, off under `prefers-reduced-motion: reduce`): Lenis smooth scroll (`window.__lenis`, mouse/trackpad), GSAP one-shot intro and `ScrollTrigger.batch` reveal on below-the-fold cards (auto-settled on Livewire `commit` hooks), and `6px` magnetic pull on primary CTAs.
- Buying truth: Every product displays `RM` pack price, conditional `show_price_per_kg` unit price (suppressed on `1kg` / `kg` items), real `Product::stock_label`, `GeneralSetting` dynamic delivery/lead-time/return-policy/contact details, and single-toast cart confirmation (`resources/views/partials/cart-toast.blade.php`).

## Do's and Don'ts

### Do:
- **Do** validate every currency, weight, stock count, and ear tag in `tabular-nums whitespace-nowrap` so numeric columns never wrap `RM` away from digits.
- **Do** display only facts recorded in MySQL (`net_weight_kg`, `storage_type`, `GeneralSetting` contacts/policies); omit blank optional metadata or label it `Not listed`.
- **Do** enforce `min-h-[44px]` on all mobile interactive elements, `x-trap.noscroll` + `Escape` on modals/drawers, and Lenis-safe error scrolling on validation failures.
- **Do** use semantic surface tokens (`bg-canvas`, `bg-surface-card`, `bg-surface-soft`, `text-ink`, `text-body`, `text-muted`, `border-hairline`) so light and dark modes stay synchronized automatically.

### Don't:
- **Don't** place `x-auto-animate` on filtered or paginated lists (it overlaps exiting and entering rows while height shifts).
- **Don't** put CSS `transition` on `transform` or `opacity` for elements animated by GSAP (`[data-intro]`, `[data-reveal]`, `[data-magnetic]`).
- **Don't** nest bordered boxes inside bordered cards, nest clickable buttons inside `<a href>` cards, or put solid `Canopy Emerald` buttons on all 12 catalog cards at once.
- **Don't** fabricate product photographs, unverified certifications, placeholder phone numbers, or em-dash typography in customer-facing views.
