# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

1. **System Administrator (`admin`):** Manages operating units, general settings, user/RBAC permissions, multi-step transfer approvals, unpaid payment monitoring, and centralized analytics across SKFPSB.
2. **Farm / Operational Staff (`staff`):** Manages cattle master registration, calving (LCC), health/treatment, mortality (LMC), daily operation logs, digital transfer vouchers (CTV, Cattle Receival Form, SIV), commercial stock updates, order fulfillment, and daily herd feed consumption.
3. **Commercial Customer (`customer`):** Browses the public agricultural and livestock catalog, manages shopping cart and address book, applies promotional coupons, completes online (FPX/Card) or COD checkout, submits live cattle purchase requests, and tracks orders.

## Product Purpose

**iALEP (Integrated Agro-Livestock Enterprise Platform)** is a unified web-based enterprise platform for **Sawit Kinabalu Farm Products Sdn. Bhd. (SKFPSB)** in Sabah, Malaysia. It integrates commercial agricultural e-commerce distribution with biological cattle lifecycle management under a single normalized MySQL database, so inventory, herd feeding, statutory livestock documentation, and customer orders stay synchronized in real time.

## Positioning

Real-time biological-to-commercial synchronization under one normalized database: daily estate herd feed consumption (Napier, silage, pellets), warehouse stock additions, and commercial e-commerce reservations/orders cross-reference the same atomic inventory ledger rather than running separate farm and storefront systems.

## Operating Context

- **Operating Units (Seed Examples):** Ladang Sungai Balung, Sungai Kawa, SKUC Breedlot, SK Feedlot.
- **Six Integrated Modules:**
  1. User & Access Management (Auth, RBAC, Operating Units, General Settings).
  2. Cattle Lifecycle & Health (Cattle master registry with self-referential `sire_id`/`dam_id`, Calving & LCC, Health/Treatment, Mortality & LMC post-mortem organ logs, Daily Operation Logs).
  3. Digital Transfer & Logistics (CTV, Cattle Receival Form, SIV with multi-step digital endorsement: `Issued` -> `Verified` -> `Witnessed` -> `Approved`, record locking, audit trail, PDF export).
  4. Commercial E-Commerce (Catalog for animal feed, fertilizers, palm-based products, processed beef, plus Live Cattle Purchase Requests; search/filter, session/DB cart, addresses, coupons).
  5. Integrated Inventory & Feed (`Feeding vs. Inventory` real-time sync with low-stock alerts).
  6. Payment, Orders & Centralized Analytics (Stripe FPX/Card with 5-minute stock reservation expiry and webhook verification, COD, refunds, Monitor Unpaid Payments, role-based KPI dashboards, PDF/Excel/CSV exports).
- **Statutory & Analytical Outputs:** PDF generation for LCC, LMC, CTV, Cattle Receival Form, SIV, and analytical reports; Excel and CSV exports.

## Capabilities and Constraints

- **Locked RBAC:** Strictly 3 target roles (`admin`, `staff`, `customer`) enforced via Laravel Middleware and Policies; no extra standalone roles.
- **Transactional Integrity:** All inventory deductions, reservations, feed logs, and checkout mutations must run inside atomic `DB::transaction()` blocks.
- **Out-of-Scope Boundaries:**
  - No physical IoT/RFID/GPS hardware integrations (web form inputs only).
  - No offline database synchronization.
  - No third-party ERP or external courier APIs (e.g., J&T, DHL, Pos Malaysia).
- **Locale & Currency:** English UI with Malaysian Ringgit (`MYR` / `RM`) and `Asia/Kuala_Lumpur` timezone.

## Brand Commitments

- **Organization:** Sawit Kinabalu Farm Products Sdn. Bhd. (SKFPSB), Sabah, Malaysia.
- **Platform Name:** iALEP (`SKFPSB iALEP`).
- **Copy & Asset Integrity:** Do not fabricate product photographs, customer testimonials, benchmarks, or deployment claims; render the owner-supplied official branding and product catalog photography directly, and use honest placeholders when live animal photography is absent.

## Evidence on Hand

- Architecture and domain specification: [CLAUDE.md](CLAUDE.md)
- Existing visual reference: [DESIGN.md](DESIGN.md)
- Owner-supplied branding and catalog media: official SKFPSB logo (`public/images/skfpsb-logo.png.png`) and 4:3 product catalog photography (`public/images/products/*.webp`).
- **Absences:** Individual live cattle herd photographs and verified customer testimonials are not yet present in the repository and must not be fabricated.

## Product Principles

1. **Single Source of Truth:** Biological herd records, feed consumption, warehouse stock, and commercial orders share one normalized relational ledger.
2. **Atomic Inventory Safety:** Never oversell commercial stock or miscount estate feed; every reservation, deduction, and 5-minute payment expiry is transactional.
3. **Audit-Ready Accountability:** Statutory transfers and livestock events preserve explicit multi-step endorsement states, record locking, and traceable audit trails.
4. **Role-Appropriate Clarity:** Public commercial customers get a friction-free marketplace; internal admin and farm staff get structured, module-grouped operational workflows.

## Accessibility & Inclusion

- Target **WCAG 2.1/2.2 AA** conformance across both public storefront and internal operational surfaces (keyboard navigation, clear focus states, sufficient contrast, semantic landmarks, and accessible form labels/errors).
