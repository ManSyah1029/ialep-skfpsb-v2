# iALEP — Integrated Agro-Livestock Enterprise Platform

## 1. Project Overview
- **Client / Case Study:** Sawit Kinabalu Farm Products Sdn. Bhd. (SKFPSB), Sabah, Malaysia.
- **Purpose:** A unified web-based enterprise platform integrating commercial agricultural e-commerce distribution with biological cattle lifecycle management under a single normalized MySQL database.
- **Operating Units (Seed Examples):** Ladang Sungai Balung, Sungai Kawa, SKUC Breedlot, SK Feedlot.

## 2. Locked Technology Stack
- **Backend:** Laravel (PHP 8.2+), MVC Architecture, Eloquent ORM.
- **Frontend (TALL Stack):** Tailwind CSS, Alpine.js, Livewire 3 (reactive components without full page reloads).
- **Database:** MySQL (normalized tables, strict Primary/Foreign Key constraints, indexing, atomic `DB::transaction()` for stock & payment operations).
- **Integrations:**
  - `stripe/stripe-php` (FPX & Credit/Debit Card + cryptographic webhook verification + 5-minute stock reservation expiry).
  - `barryvdh/laravel-dompdf` (Statutory PDFs: LCC, LMC, CTV, Cattle Receival Form, SIV, and analytical reports).
  - `maatwebsite/excel` (Excel and CSV analytical exports).

## 3. Strictly 3 Target User Roles (RBAC)
Do NOT create extra standalone roles. Consolidate all duties under these 3 tiers enforced via Laravel Middleware and Policies:
1. `admin` (System Administrator): Full system control, operating units, general settings, user/RBAC management, approval workflows, unpaid payment monitoring, centralized analytics.
2. `staff` (Farm / Operational Staff): Cattle registration, calving (LCC), health/treatment, mortality (LMC), daily operation logs, digital transfer vouchers (CTV/SIV/Receival), commercial stock updates, order fulfillment, daily herd feed consumption.
3. `customer` (Commercial Customer): Public catalog browsing, shopping cart, address book, promotional coupons, online/COD checkout, live cattle purchase requests, order tracking.

## 4. Strictly 6 Integrated Modules
1. **Module 1:** User & Access Management (Auth, RBAC, Operating Units, General Settings).
2. **Module 2:** Cattle Lifecycle & Health (Cattle master registry with self-referential `sire_id`/`dam_id`, Calving & LCC, Health/Treatment, Mortality & LMC post-mortem organ logs, Daily Operation Logs).
3. **Module 3:** Digital Transfer & Logistics (CTV, Cattle Receival Form, SIV with multi-step digital endorsement: `Issued` -> `Verified` -> `Witnessed` -> `Approved`, record locking, audit trail, PDF export).
4. **Module 4:** Commercial E-Commerce (Catalog for animal feed, fertilizers, palm-based products, processed beef, plus Live Cattle Purchase Requests; search/filter, session/DB cart, addresses, coupons).
5. **Module 5:** Integrated Inventory & Feed (Real-time `Feeding vs. Inventory` sync: warehouse stock additions, customer order reservations, and daily estate feed consumption [Napier, silage, pellets] cross-referenced atomically with low-stock alerts).
6. **Module 6:** Payment, Orders & Centralized Analytics (Stripe FPX/Card with 5-min reservation expiry + webhook, COD, refunds, Monitor Unpaid Payments, role-based KPI dashboards, PDF/Excel/CSV exports).

## 5. Out-of-Scope Boundaries
- NO physical IoT/RFID/GPS hardware integrations (use web form inputs).
- NO offline database synchronization.
- NO third-party ERP or external courier APIs (e.g., J&T, DHL, Pos Malaysia).

## 6. Coding & Quality Standards
- Use Laravel migrations with explicit foreign key constraints and indexes.
- Wrap all inventory deductions, reservations, feed logs, and checkout mutations in `DB::transaction()` with

<!-- antislop:start -->
## antislop
For UI, copy, people, mobile layout, or code comments work, read these installed skill files directly (use these paths even if a same-named global skill exists):
- Core filter, always on: `antislop`: `.claude/skills/antislop/SKILL.md`
Before starting, follow the core's "Two Usage Modes" section in strict order: explicit session instruction first, then global preference, then ask. A session instruction always wins. For a resolved mode, say `antislop active: <mode> (session override).` or `antislop active: <mode> (global preference).` once before presenting findings or making edits, using the actual mode and source. Acknowledging the user's request without naming the source does not replace this notice.
Only an explicit choice of antislop during or after selects a session mode. A request to review, audit, or avoid file edits does not select a mode; read the global preference in that case. Another skill's mode does not select antislop's mode.
If the mode is unresolved, ask during/after and end the response; wait for the answer before any UI review, planning, or concept. For read-only tasks, put the active-mode notice only at the start of the final answer, never in progress messages. For editing tasks, announce before the first edit and omit it from the final answer.
To update antislop later: `npx antislop-ai --update`, or run `npx antislop-ai` and pick Overwrite them.
<!-- antislop:end -->
