# iALEP — Comprehensive System Architecture & Codebase Summary

**Project:** Integrated Agro-Livestock Enterprise Platform (`iALEP`)  
**Client / Case Study:** Sawit Kinabalu Farm Products Sdn. Bhd. (SKFPSB), Sabah, Malaysia  
**Academic Context:** Final Year Project (`BIC31602`), Faculty of Computer Science and Information Technology (FSKTM), Universiti Tun Hussein Onn Malaysia (UTHM)  

---

## 1. Project Overview & Domain Context

**iALEP** is a unified, web-based enterprise platform built for **Sawit Kinabalu Farm Products Sdn. Bhd. (SKFPSB)**. It unifies **biological cattle lifecycle management** and **commercial agricultural e-commerce distribution** under a single normalized MySQL database (`ialep_db`). Instead of maintaining separate systems for estate herd operations and storefront sales, daily herd feed consumption, warehouse stock additions, statutory livestock documentation, and customer e-commerce reservations/orders operate against one shared transactional inventory ledger.

### Key Domain Parameters
- **Locale & Currency:** English UI, Malaysian Ringgit (`MYR` / `RM`), and `Asia/Kuala_Lumpur` timezone (`APP_TIMEZONE=Asia/Kuala_Lumpur`).
- **Operating Units (Seeded):**
  - `LSB` — Ladang Sungai Balung (`estate`, Tawau, Sabah)
  - `SKW` — Sungai Kawa (`estate`, Tawau, Sabah)
  - `SKUC` — SKUC Breedlot (`breedlot`, Sabah)
  - `SKFL` — SK Feedlot (`feedlot`, Sabah)
  - `SKWH` — SKFPSB Commercial Warehouse (`warehouse`, Kota Kinabalu, Sabah)
- **Out-of-Scope Boundaries:**
  - No physical IoT, RFID, or GPS hardware integrations (all operational inputs are web forms).
  - No offline database synchronization.
  - No third-party ERP or external courier APIs (e.g., J&T, DHL, Pos Malaysia).

---

## 2. Technology Stack & Frameworks

### Backend (`composer.json`)
| Package | Version Constraint | Purpose |
|---|---|---|
| `php` | `^8.2` | Runtime language (with `pdo_mysql`, `mbstring`, `openssl`, `gd`/`dom` extensions) |
| `laravel/framework` | `^11.0` | Core MVC framework, Eloquent ORM, Blade templating, Scheduler, RateLimiter, DB sessions/cache/queues |
| `livewire/livewire` | `^3.0` | Full-page reactive UI components without full page reloads |
| `stripe/stripe-php` | `^23.1` | Stripe Checkout (`card` & `fpx` in `myr`), webhook HMAC verification, and refunds API |
| `barryvdh/laravel-dompdf` | `^3.1` | Statutory & analytical PDF generation (`LCC`, `LMC`, `CTV`, `CRF`, `SIV`, Order Receipts, Reports) |
| `maatwebsite/excel` | `^3.1` | Analytical `.xlsx` and UTF-8 `.csv` spreadsheet exports (`AnalyticsReportExport`) |
| `laravel/tinker` | `^2.9` | Interactive REPL for Laravel diagnostics |

### Development & Testing Tooling (`composer.json` `require-dev`)
| Package | Version Constraint | Purpose |
|---|---|---|
| `phpunit/phpunit` | `^10.5` | Unit and Feature test suite runner |
| `mockery/mockery` | `^1.6` | Mocking framework for unit/feature tests |
| `fakerphp/faker` | `^1.23` | Synthetic test data generation |
| `laravel/pint` | `^1.13` | Opinionated PHP code style fixer |
| `laravel/sail` | `^1.26` | Docker local development environment |
| `nunomaduro/collision` | `^8.0` | CLI/Artisan & PHPUnit error reporting |
| `spatie/laravel-ignition` | `^2.4` | Detailed local exception page |

### Frontend (`package.json` & CDN)
| Package / Library | Version | Purpose |
|---|---|---|
| `tailwindcss` & `@tailwindcss/vite` | `^4.3.5` | Utility-first styling with CSS-first `@theme` design tokens and `.dark` custom variant |
| `alpinejs` | `^3.17.5` | Lightweight client-side interactivity (dropdowns, modals, collapsible sidebar, Chart.js lifecycle) |
| `@formkit/auto-animate` | `^0.11.0` | Custom `x-auto-animate` Alpine directive (200ms ease-out, respects `prefers-reduced-motion`) |
| `gsap` | `^3.15.1` | Storefront intro, card reveal, and magnetic buttons (`resources/js/storefront.js`) |
| `lenis` | `^1.3.30` | Storefront inertial scrolling for mouse and trackpad |
| `vite` & `laravel-vite-plugin` | `^5.0` / `^1.0` | Asset bundling for `resources/css/app.css`, `resources/js/app.js`, and `resources/js/storefront.js` |
| `axios` | `^1.6.4` | HTTP client configured in `resources/js/bootstrap.js` |
| `Chart.js` (CDN) | `4.4.7` | Loaded dynamically from jsDelivr on `analytics-dashboard.blade.php` for revenue/order and herd distribution charts, with dark-mode color sync and load-failure fallback |

### Database & Infrastructure Drivers (`.env.example`)
- **Database:** MySQL 8.0+ (`DB_CONNECTION=mysql`, `DB_DATABASE=ialep_db`). Analytics queries also support SQLite (`strftime`) alongside MySQL (`DATE_FORMAT`) for test environments.
- **Session / Cache / Queue:** `database`-backed drivers (`SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`).
- **Filesystem:** `local` disk (`storage/app/public` symlinked via `php artisan storage:link` for uploaded product images and voucher supporting documents).

---

## 3. System Architecture & Directory Structure

### Directory Layout
```text
ialep-skfpsb-v2/
├── app/
│   ├── Console/Commands/       # Scheduled CLI commands (ReleaseExpiredReservations)
│   ├── Exports/                # Maatwebsite Excel/CSV export definitions (AnalyticsReportExport)
│   ├── Http/
│   │   ├── Controllers/        # Auth controllers, PDF downloaders, Report exports, StripeWebhookController
│   │   └── Middleware/         # RoleMiddleware ('role' alias in bootstrap/app.php)
│   ├── Livewire/               # Full-page & embedded Livewire 3 components grouped by domain:
│   │   ├── Admin/              # AuditLogViewer, CouponManagement, GeneralSettings, OperatingUnitManagement, UserManagement
│   │   ├── Customer/           # AddressBook, MyOrders
│   │   ├── Dashboard/          # AnalyticsDashboard
│   │   ├── Inventory/          # FeedingInventorySync, LowStockBell, ProductManagement
│   │   ├── Livestock/          # CalvingRecords, CattleProfile, CattleRegistry, DailyOperationLogs, HealthRecords, MortalityRecords
│   │   ├── Logistics/          # LiveCattleRequestManager, VoucherDetail, VoucherHub
│   │   ├── Orders/             # OrderManagement, UnpaidPayments
│   │   ├── Profile/            # ManageProfile
│   │   └── Storefront/         # CartBadge, CheckoutPage, LiveCattlePortal, ProductCatalog, ProductDetail, ShoppingCart
│   ├── Models/                 # 22 domain Eloquent models
│   ├── Providers/              # AppServiceProvider
│   └── Services/               # Transactional domain services (InventoryService, OrderService)
├── bootstrap/app.php           # Route registration, 'role' middleware alias, CSRF exception ('webhooks/stripe')
├── config/                     # Laravel config files including services.php (Stripe keys)
├── database/
│   ├── factories/              # UserFactory
│   ├── migrations/             # 3 baseline Laravel migrations + 25 iALEP domain migrations
│   └── seeders/                # DatabaseSeeder (comprehensive Sabah estate & e-commerce dataset)
├── resources/
│   ├── css/app.css             # Tailwind CSS v4 @theme tokens, .dark overrides, accessibility helpers
│   ├── js/app.js               # Alpine x-auto-animate registration
│   ├── js/storefront.js        # Storefront-only GSAP and Lenis motion
│   └── views/
│       ├── auth/               # Login, registration, forgot password & reset password Blade views
│       ├── components/         # Shared UI components (status-badge, support-contact)
│       ├── errors/             # Custom 403, 404, 419, 500 error pages
│       ├── layouts/            # app.blade.php (ERP) & storefront.blade.php (Marketplace)
│       ├── livewire/           # Blade templates paired 1:1 with Livewire components
│       ├── partials/           # FOUC-free theme-head.blade.php, theme-toggle.blade.php & storefront cart-toast.blade.php
│       ├── pdfs/               # DomPDF A4 templates (LCC, LMC, CTV, CRF, SIV, Receipt, Analytics)
│       └── storefront/         # Checkout success & cancel pages
├── routes/
│   ├── web.php                 # Public, auth, admin/staff, admin-only, and webhook routes
│   └── console.php             # Minute-by-minute reservation expiry schedule
└── tests/
    ├── Feature/                # 11 feature test files covering Modules 1–6, storefront & hardening fixes
    └── Unit/                   # ExampleTest
```

### Core Architectural Patterns
1. **Full-Page Livewire 3 Components:** Most interactive UI routes point directly to Livewire component classes in `routes/web.php` using `#[Layout(...)]` attributes, `WithPagination`, `WithFileUploads`, URL-bound filters (`#[Url]`), and event-driven refreshes (`#[On('cart-updated')]`, `#[On('inventory-updated')]`).
2. **Thin HTTP Controllers:** Reserved strictly for session authentication and password reset (`AuthenticatedSessionController`, `RegisteredUserController`, `PasswordResetLinkController`, `NewPasswordController`), binary PDF streaming (`LivestockPdfController`, `VoucherPdfController`, `OrderReceiptPdfController`), spreadsheet/PDF report downloads (`ReportExportController`), and external webhook ingestion (`StripeWebhookController`).
3. **Transactional Service Layer (`DB::transaction()` + `lockForUpdate()`):**
   - `InventoryService` serializes all stock additions, adjustments, farm feeding deductions, order reservations, reservation releases, reservation commits, and direct COD deductions.
   - `OrderService` orchestrates COD checkout, Stripe Checkout creation with stock reservation holds, webhook payment completion, reservation expiration, and Admin-only refunds.
4. **Domain-Rich Eloquent Models:** Atomic lifecycle workflows live directly on models where appropriate—`Cattle::validateLineage()`, `CalvingRecord::registerWithCalf()`, `MortalityRecord::registerMortality()`, `CattleVoucher::createWithItems()` / `verifyBy()` / `witnessBy()` / `approveBy()` / `rejectBy()`, `Coupon::validateForSubtotal()` / `calculateDiscount()`, and `AuditLog::record()`.

---

## 4. Role-Based Access Control (RBAC) & Security Controls

### Strictly 3 Locked Roles (`users.role`)
No extra standalone roles exist. All access is governed across three tiers:
1. **`admin` (`System Administrator`):** Full system governance—operating units, general settings, user & RBAC management, coupons, final approval of LCC/LMC/CTV/CRF/SIV documents, order refunds, unpaid payment monitoring, and centralized analytics. Default landing: `/dashboard`.
2. **`staff` (`Farm / Operational Staff`):** Day-to-day biological and warehouse operations—cattle registration, calving (LCC), health/treatment, mortality (LMC), daily operation logs, issuing/verifying/witnessing transfer vouchers, warehouse stock updates, daily herd feeding logs, live cattle request reviews, and order fulfillment. Default landing: `/dashboard`.
3. **`customer` (`Commercial Customer`):** Public catalog browsing, shopping cart, address book, coupon application, Stripe FPX/Card or COD checkout, live cattle purchase requests, order tracking, and PDF receipts. Default landing: `/` (Storefront).

### Access Control Matrix
| Capability / Area | Guest | Customer (`customer`) | Staff (`staff`) | Admin (`admin`) |
|---|---|---|---|---|
| Browse Catalog & Live Cattle Portal | Yes | Yes | Yes | Yes |
| Shopping Cart (Session / DB) | Yes | Yes | Yes | Yes |
| Checkout, Address Book, My Orders, Receipt PDF | Redirect to Login | Own records only | Own orders + all receipts | Own orders + all receipts |
| Submit Live Cattle Purchase Request | Redirect to Login | Yes | Yes | Yes |
| Profile Management (`/profile`) | No | Yes | Yes | Yes |
| Analytics Dashboard & Reports/Exports | No | No (`403`) | Yes | Yes |
| Cattle Registry, Calving, Health, Mortality, Daily Logs | No | No (`403`) | Record & view | Record, view & **Approve LCC/LMC** |
| Transfer & Logistics Vouchers (CTV, CRF, SIV) | No | No (`403`) | Issue, Verify, Witness | Issue, Verify, Witness, **Approve / Reject** |
| Products, Warehouse Stock & Feeding Sync | No | No (`403`) | Yes | Yes |
| Orders, COD Paid Marking & Unpaid Monitor | No | No (`403`) | Yes (except refunds) | Yes + **Process Refunds** |
| Live Cattle Request Review/Quoting | No | No (`403`) | Yes | Yes |
| Users, Operating Units, Settings, Coupons | No | No (`403`) | No (`403`) | **Admin Only** |

### Security Mechanisms
- **`RoleMiddleware` (`role`):** Validates authenticated session, logs out and invalidates deactivated accounts (`is_active === false`), and aborts with HTTP `403` if the user's role is outside the route allowlist.
- **Brute-Force Rate Limiting:** `AuthenticatedSessionController` enforces `RateLimiter` with `MAX_LOGIN_ATTEMPTS = 5` and `DECAY_SECONDS = 60`, keyed by lowercase `email|ip`, clearing on valid login.
- **Password Reset:** `PasswordResetLinkController` gives the same reply for active, unknown, and deactivated accounts, sends the email after the response (`defer()`), and allows 5 requests per 10 minutes per IP. `NewPasswordController` changes the password, rotates `remember_token`, deletes the user's other database sessions, and records `user.password_reset` in the audit trail. Links expire after 60 minutes. Emails need SMTP details in `.env`; with `MAIL_MAILER=log` they go to `storage/logs/laravel.log`.
- **CSRF & Webhook Verification:** CSRF protection applies to all `POST` routes except `webhooks/stripe` (`bootstrap/app.php`), which instead verifies cryptographic signatures via `Stripe\Webhook::constructEvent($payload, $sigHeader, $secret)`.
- **Ownership Checks:** `OrderReceiptPdfController` verifies `$order->user_id === $user->id || $user->isAdmin() || $user->isStaff()`; `/checkout/success` filters orders by authenticated `user_id`; `CartItem::forCurrentActor()` scopes cart rows to the logged-in user or current session ID.
- **Immutable Record Locking:** Approved `CattleVoucher` records set `is_locked = true`; `assertUnlocked()` prevents edits, re-endorsements, or deletion (`delete()` override).
- **Centralized Audit Trail (`audit_logs`):** Polymorphic audit records capture `user_id`, `action`, `auditable_type`, `auditable_id`, `old_values` (JSON), `new_values` (JSON), and `ip_address`.

---

## 5. Database Architecture & Schema Reference

The database is a **single normalized relational schema** (`ialep_db` on MySQL) comprising **22 domain tables** (migrations `2026_11_26_000001` through `2026_12_04_000002`) plus **7 Laravel infrastructure tables**.

### Key Database Design Principles
- **Strict Referential Integrity:** Uses `restrictOnDelete()` on master entities (`users`, `operating_units`, `cattle`, `products`, `product_categories`) to prevent accidental deletion of historical records, `cascadeOnDelete()` for dependent line items (`cattle_voucher_items`, `order_items`, `payments`, `health_records`, `inventory_movements`, `customer_addresses`, `cart_items`), and `nullOnDelete()` for optional associations (`sire_id`, `dam_id`, `coupon_id`, `approved_by`, `reviewed_by`).
- **Strategic Indexing:** Indexes on status enums, foreign keys, `record_date`, `log_date`, `feeding_date`, `reservation_expires_at`, `action`, and composite polymorphic index `['auditable_type', 'auditable_id']`.
- **Pessimistic Concurrency Control:** Critical stock, calving, mortality, voucher approval, and sequential number generation (`LCC-YYYY-NNNN`, `LMC-YYYY-NNNN`, `CTV-YYYY-NNNN`, `CRF-YYYY-NNNN`, `SIV-YYYY-NNNN`, `LCR-YYYY-NNNN`, `ORD-YYYY-NNNN`) execute inside `DB::transaction()` with `lockForUpdate()`.
- **Structured JSON Snapshots:** Used for 7-organ post-mortem inspections (`mortality_records.organ_inspection_logs`), immutable order delivery addresses (`orders.shipping_address_snapshot`), Stripe webhook payloads (`payments.payload`), and audit diffs (`audit_logs.old_values` / `new_values`).

### Entity-Relationship Diagram (ERD)

```mermaid
erDiagram
    operating_units ||--o{ users : "employs"
    operating_units ||--o{ cattle : "houses"
    operating_units ||--o{ calving_records : "records"
    operating_units ||--o{ health_records : "treats"
    operating_units ||--o{ mortality_records : "logs"
    operating_units ||--o{ daily_operation_logs : "operates"
    operating_units ||--o{ cattle_vouchers : "sources_or_receives"
    operating_units ||--o{ products : "stores"
    operating_units ||--o{ inventory_movements : "tracks"
    operating_units ||--o{ feeding_logs : "consumes"

    users ||--o{ audit_logs : "triggers"
    users ||--o{ customer_addresses : "owns"
    users ||--o{ cart_items : "holds"
    users ||--o{ live_cattle_requests : "submits"
    users ||--o{ orders : "places"

    cattle ||--o{ cattle : "sire_and_dam"
    cattle ||--o{ calving_records : "participates"
    cattle ||--o{ health_records : "receives"
    cattle ||--o| mortality_records : "has"
    cattle ||--o{ cattle_voucher_items : "moved_via"
    cattle ||--o{ live_cattle_requests : "requested_in"

    cattle_vouchers ||--|{ cattle_voucher_items : "contains"
    live_cattle_requests ||--o| cattle_vouchers : "converted_to"

    product_categories ||--o{ products : "categorizes"
    products ||--o{ inventory_movements : "ledger"
    products ||--o{ feeding_logs : "fed_in"
    products ||--o{ cart_items : "added_to"
    products ||--o{ order_items : "sold_in"

    coupons ||--o{ orders : "discounts"
    customer_addresses ||--o{ orders : "ships_to"
    orders ||--|{ order_items : "contains"
    orders ||--o{ payments : "paid_via"
```

### Domain Tables Breakdown (22 Tables)

#### A. Core Governance & Access (4 Tables)
| Table | Key Columns & Types | Constraints & Relations | Purpose |
|---|---|---|---|
| `operating_units` | `id`, `name`, `code` (varchar 50), `type` enum(`estate`,`feedlot`,`breedlot`,`warehouse`,`hq`), `location`, `is_active` (bool) | `code` unique; indexed `type`, `is_active` | Physical farm estates, feedlots, breedlots, warehouses, and HQ |
| `users` | `id`, `name`, `email`, `password`, `role` enum(`admin`,`staff`,`customer`), `phone`, `operating_unit_id`, `is_active` (bool), `remember_token` | `email` unique; FK `operating_unit_id -> operating_units` (`nullOnDelete`); indexed `role`, `is_active` | 3-tier RBAC user accounts |
| `general_settings` | `id`, `key`, `value` (text), `group` (varchar 50), `description` | `key` unique; indexed `group` | System-wide configuration (company info and contacts, `delivery_note`, `default_low_stock_threshold`, `stock_reservation_minutes`) |
| `audit_logs` | `id`, `user_id`, `action` (varchar 100), `auditable_type`, `auditable_id`, `old_values` (json), `new_values` (json), `ip_address` | FK `user_id -> users` (`nullOnDelete`); indexed `action`, `['auditable_type', 'auditable_id']` | Immutable polymorphic audit trail across all modules |

#### B. Livestock Lifecycle & Health (5 Tables)
| Table | Key Columns & Types | Constraints & Relations | Purpose |
|---|---|---|---|
| `cattle` | `id`, `tag_number` (50), `name`, `category` enum(`bull`,`cow`,`heifer`,`steer`,`calf`), `gender` enum(`male`,`female`), `breed`, `coat_color`, `date_of_birth`, `birth_weight_kg` (6,2), `current_weight_kg` (6,2), `sire_id`, `dam_id`, `operating_unit_id`, `status` enum(`active`,`transferred`,`sold`,`deceased`), `remarks`, `created_by` | `tag_number` unique; self-FKs `sire_id`, `dam_id -> cattle` (`nullOnDelete`); FK `operating_unit_id` (`restrictOnDelete`); FK `created_by -> users` (`restrictOnDelete`) | Master herd registry with multi-generation pedigree |
| `calving_records` | `id`, `certificate_no` (50), `dam_id`, `sire_id`, `calf_id`, `operating_unit_id`, `calving_date`, `birth_weight_kg` (6,2), `calving_ease` enum(`normal`,`assisted`,`difficult`), `remarks`, `recorded_by`, `approved_by`, `approved_at`, `status` enum(`pending`,`approved`) | `certificate_no` unique; FKs `dam_id`, `calf_id -> cattle` (`restrictOnDelete`), `sire_id -> cattle` (`nullOnDelete`); FKs `operating_unit_id`, `recorded_by` (`restrictOnDelete`), `approved_by` (`nullOnDelete`) | Livestock Calving Certificates (`LCC-YYYY-NNNN`) linked to auto-registered calves |
| `health_records` | `id`, `cattle_id`, `operating_unit_id`, `record_date`, `record_type` enum(`vaccination`,`deworming`,`illness_treatment`,`routine_checkup`), `diagnosis`, `treatment_given`, `medication_name`, `dosage`, `vet_or_officer_name`, `next_follow_up_date`, `status` enum(`ongoing`,`recovered`), `recorded_by` | FK `cattle_id -> cattle` (`cascadeOnDelete`); FKs `operating_unit_id`, `recorded_by` (`restrictOnDelete`) | Veterinary treatments, vaccinations, and follow-up schedules |
| `mortality_records` | `id`, `certificate_no` (50), `cattle_id`, `operating_unit_id`, `date_of_death`, `cause_of_death`, `post_mortem_findings`, `organ_inspection_logs` (json), `carcass_disposal_method` enum(`buried`,`incinerated`,`other`), `recorded_by`, `approved_by`, `approved_at`, `status` enum(`pending`,`approved`) | `certificate_no` unique; `cattle_id` unique FK `-> cattle` (`restrictOnDelete`); FKs `operating_unit_id`, `recorded_by` (`restrictOnDelete`), `approved_by` (`nullOnDelete`) | Livestock Mortality Certificates (`LMC-YYYY-NNNN`) with 7-organ post-mortem JSON logs |
| `daily_operation_logs` | `id`, `operating_unit_id`, `log_date`, `activity_type` enum(`pasture_grazing`,`driver_assignment`,`routine_task`,`herd_inspection`), `pasture_block`, `driver_name`, `vehicle_plate` (50), `task_description`, `cattle_headcount`, `status` enum(`pending`,`completed`), `recorded_by` | FKs `operating_unit_id`, `recorded_by` (`restrictOnDelete`); indexed `log_date`, `activity_type`, `status` | Daily estate paddock, transport, and inspection logs |

#### C. Digital Transfer & Logistics (2 Tables)
| Table | Key Columns & Types | Constraints & Relations | Purpose |
|---|---|---|---|
| `cattle_vouchers` | `id`, `voucher_no` (50), `voucher_type` enum(`CTV`,`SIV`,`RECEIVAL`), `live_cattle_request_id`, `source_unit_id`, `destination_unit_id`, `external_party_name`, `external_party_contact`, `dispatch_at`, `received_at`, `vehicle_plate` (50), `driver_name`, `driver_phone`, `remarks`, `supporting_document_path`, `workflow_status` enum(`issued`,`verified`,`witnessed`,`approved`,`rejected`), `is_locked` (bool), `issued_by`/`at`, `verified_by`/`at`, `witnessed_by`/`at`, `approved_by`/`at`, `rejection_reason` | `voucher_no` unique; FK `live_cattle_request_id -> live_cattle_requests` (`nullOnDelete`); unit FKs (`nullOnDelete`); `issued_by` (`restrictOnDelete`); `verified_by`, `witnessed_by`, `approved_by` (`nullOnDelete`) | Unified `CTV`, `CRF` (`RECEIVAL`), and `SIV` vouchers with 4-tier endorsement, locking & optional Live Cattle Request link |
| `cattle_voucher_items` | `id`, `cattle_voucher_id`, `cattle_id`, `weight_at_transfer_kg` (6,2), `condition_notes` | Composite unique `['cattle_voucher_id', 'cattle_id']`; FK `cattle_voucher_id` (`cascadeOnDelete`), `cattle_id` (`restrictOnDelete`) | Pivot linking cattle animals to transfer/receival/sales vouchers |

#### D. Integrated Inventory & Feeding (4 Tables)
| Table | Key Columns & Types | Constraints & Relations | Purpose |
|---|---|---|---|
| `product_categories` | `id`, `name`, `slug`, `description`, `is_active` (bool) | `slug` unique; indexed `is_active` | Storefront & warehouse categories |
| `products` | `id`, `product_category_id`, `operating_unit_id`, `sku` (60), `name`, `slug`, `description`, `unit_of_measure` (50), `net_weight_kg` (10,3, nullable), `storage_type` (20, nullable: `ambient`, `chilled`, `frozen`), `price` (10,2), `stock_quantity` (10,2), `reserved_quantity` (10,2), `low_stock_threshold` (10,2), `is_feed_item` (bool), `image_path`, `is_active` (bool) | `sku`, `slug` unique; FK `product_category_id` (`restrictOnDelete`); FK `operating_unit_id` (`nullOnDelete`) | Single unified product & feed inventory master |
| `inventory_movements` | `id`, `product_id`, `operating_unit_id`, `movement_type` enum(`stock_in`,`order_reservation`,`reservation_release`,`order_deduction`,`farm_feed_consumption`,`manual_adjustment`), `quantity_change` (10,2), `balance_after` (10,2), `reference_type`, `reference_id`, `notes`, `recorded_by` | FK `product_id` (`cascadeOnDelete`); FKs `operating_unit_id`, `recorded_by` (`nullOnDelete`); indexed `['reference_type', 'reference_id']` | Double-entry style immutable stock movement ledger |
| `feeding_logs` | `id`, `operating_unit_id`, `product_id`, `feeding_date`, `quantity_consumed` (10,2), `cattle_headcount`, `pasture_or_pen`, `remarks`, `recorded_by` | FKs `operating_unit_id`, `product_id`, `recorded_by` (`restrictOnDelete`); indexed `feeding_date` | Daily estate herd feeding logs synced to warehouse stock |

#### E. Commercial E-Commerce, Orders & Payments (7 Tables)
| Table | Key Columns & Types | Constraints & Relations | Purpose |
|---|---|---|---|
| `coupons` | `id`, `code` (50), `discount_type` enum(`percentage`,`fixed`), `discount_value` (10,2), `min_order_amount` (10,2), `max_uses`, `used_count`, `expires_at`, `is_active` (bool) | `code` unique; indexed `is_active` | Promotional discount codes |
| `customer_addresses` | `id`, `user_id`, `recipient_name`, `phone` (30), `address_line_1`, `address_line_2`, `city`, `state` (default `'Sabah'`), `postal_code` (20), `is_default` (bool) | FK `user_id -> users` (`cascadeOnDelete`) | Customer saved delivery addresses |
| `cart_items` | `id`, `user_id`, `session_id` (100), `product_id`, `quantity` | FKs `user_id` (`cascadeOnDelete`), `product_id` (`cascadeOnDelete`); indexed `session_id` | Hybrid guest-session / authenticated-user shopping cart |
| `live_cattle_requests` | `id`, `request_no` (50), `user_id`, `cattle_id`, `requested_category` enum(`bull`,`cow`,`heifer`,`steer`,`calf`), `quantity`, `preferred_delivery_date`, `customer_notes`, `quoted_price` (10,2), `status` enum(`pending`,`quoted`,`approved`,`rejected`,`completed`), `reviewed_by`, `admin_notes` | `request_no` unique; FK `user_id` (`cascadeOnDelete`); FKs `cattle_id`, `reviewed_by` (`nullOnDelete`) | B2B/B2C live cattle quotation requests (`LCR-YYYY-NNNN`) |
| `orders` | `id`, `order_no` (50), `user_id`, `customer_address_id`, `shipping_address_snapshot` (json), `coupon_id`, `subtotal`, `discount_amount`, `total_amount`, `payment_method` enum(`stripe`,`cod`), `payment_status` enum(`unpaid`,`paid`,`expired`,`refunded`), `order_status` enum(`pending_payment`,`confirmed`,`processing`,`dispatched`,`delivered`,`cancelled`,`expired`), `reservation_expires_at`, `paid_at`, `notes` | `order_no` unique; FK `user_id` (`restrictOnDelete`); FKs `customer_address_id`, `coupon_id` (`nullOnDelete`); indexed `payment_status`, `order_status`, `reservation_expires_at` | Commercial orders (`ORD-YYYY-NNNN`) with 5-minute reservation timestamps |
| `order_items` | `id`, `order_id`, `product_id`, `product_name_snapshot`, `unit_price` (10,2), `quantity`, `line_total` (10,2) | FK `order_id` (`cascadeOnDelete`); FK `product_id` (`restrictOnDelete`) | Point-in-time order line-item snapshots |
| `payments` | `id`, `order_id`, `provider` enum(`stripe`,`cod`), `stripe_session_id`, `stripe_payment_intent_id`, `amount` (10,2), `currency` (default `'myr'`), `status` enum(`pending`,`succeeded`,`failed`,`expired`,`refunded`), `refund_id`, `refund_reason`, `payload` (json) | FK `order_id` (`cascadeOnDelete`); indexed `stripe_session_id`, `stripe_payment_intent_id` | Payment transaction, Stripe session/intent, and refund records |

#### F. Laravel Infrastructure Tables (7 Tables)
`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` (defined in `0001_01_01_000000`–`000002` migrations).

---

## 6. Detailed Breakdown of the 6 Integrated Modules

### Module 1 — User & Access Management
- **Components & Controllers:** `AuthenticatedSessionController`, `RegisteredUserController`, `PasswordResetLinkController`, `NewPasswordController`, `UserManagement`, `OperatingUnitManagement`, `GeneralSettings`, `AuditLogViewer`, `ManageProfile`, `RoleMiddleware`, `AuditLog`.
- **Capabilities:**
  - Session login/logout with rate limiting (`5` attempts / `60s`), automatic role-based landing redirect (`admin`/`staff` -> `/dashboard`, `customer` -> `/`), and contextual `?intended=checkout|live-cattle|cart` banners on login and registration pages.
  - Self-registration forces `User::ROLE_CUSTOMER`.
  - Forgot password and reset by emailed link for every active account.
  - Admin-only CRUD for Users (including role assignment, operating unit assignment, and `is_active` toggle), Operating Units (`estate`, `feedlot`, `breedlot`, `warehouse`, `hq`), and General Settings (`company_name`, `company_address`, optional `company_phone`, `company_email`, and `delivery_note`, `default_low_stock_threshold`, `stock_reservation_minutes`).
  - Admin-only read-only **Audit Trail Viewer (`AuditLogViewer`)** at `/admin/audit-logs` with URL-bound filters (`search`, `actionFilter`, `modelFilter`, `from`/`to` MYT date range) and expandable side-by-side `old_values` vs. `new_values` diff inspection.
  - Self-service profile & password updates via `ManageProfile`.

### Module 2 — Cattle Lifecycle & Health
- **Components & Models:** `CattleRegistry`, `CattleProfile`, `CalvingRecords`, `HealthRecords`, `MortalityRecords`, `DailyOperationLogs`, `LivestockPdfController`.
- **Capabilities:**
  - **Master Registry & Lineage Validation:** Tracks ear tag (`tag_number`), category (`bull`, `cow`, `heifer`, `steer`, `calf`), gender, breed, coat color, birth/current weights (`kg`), operating unit, and status (`active`, `transferred`, `sold`, `deceased`). `Cattle::validateLineage()` enforces gender constraints (`sire` = male, `dam` = female), prevents self-parenting or identical parents, and runs a Breadth-First Search (`hasAncestor()`) to reject circular ancestry graphs.
  - **Atomic Calving & LCC:** `CalvingRecord::registerWithCalf()` locks the dam (`lockForUpdate()`), auto-registers the newborn calf in `cattle` with `sire_id`/`dam_id` lineage, and creates an `LCC-YYYY-NNNN` record (`pending` status). Only an `admin` can approve (`approveBy()`), and staff/admin can download the official A4 LCC PDF.
  - **Health & Treatment Logs:** Records `vaccination`, `deworming`, `illness_treatment`, and `routine_checkup` events with diagnosis, medication, dosage, vet/officer name, follow-up date, and `ongoing`/`recovered` status.
  - **Atomic Mortality & LMC:** `MortalityRecord::registerMortality()` locks the animal, ensures no duplicate mortality exists, atomically updates `cattle.status = 'deceased'`, generates `LMC-YYYY-NNNN`, and captures a structured 7-organ post-mortem JSON inspection (`lungs`, `liver`, `heart`, `rumen`, `intestines`, `spleen`, `kidneys`) plus carcass disposal method (`buried`, `incinerated`, `other`). Admin-only approval and A4 LMC PDF export.
  - **Daily Operation Logs:** Tracks `pasture_grazing`, `driver_assignment`, `routine_task`, and `herd_inspection` with pasture block, vehicle plate, driver, headcount, and completion status.

### Module 3 — Digital Transfer & Logistics
- **Components & Controllers:** `VoucherHub`, `VoucherDetail`, `VoucherPdfController`, `CattleVoucher`, `CattleVoucherItem`.
- **Capabilities:**
  - **3 Statutory Voucher Types:**
    1. **CTV** (`Cattle Transfer Voucher`): Internal inter-unit transfer (`source_unit_id` -> `destination_unit_id`, validated to be different units).
    2. **RECEIVAL / CRF** (`Cattle Receival Form`): Incoming cattle intake into a `destination_unit_id` (optionally from an external party).
    3. **SIV** (`Sales Issue Voucher`): Outgoing commercial livestock sale from `source_unit_id` to an `external_party_name`.
  - **2-Step Creation Wizard:** `VoucherHub` collects transport metadata (unit(s), vehicle plate, driver name/phone, dispatch time, remarks, optional supporting document up to 5 MB `jpg/jpeg/png/pdf` stored in `public/vouchers`) and attaches 1+ active cattle with per-animal transfer weight and condition notes.
  - **4-Tier Digital Endorsement & Locking:**
    `issued` -> `verified` (Staff/Admin) -> `witnessed` (Staff/Admin) -> `approved` (Admin Only) or `rejected` (Admin Only with reason).
  - **Atomic Herd Mutation on Approval:** On `approveBy($admin)`:
    - `CTV` & `RECEIVAL` atomically move each attached animal's `operating_unit_id` to `destination_unit_id` (keeping `status = 'active'`).
    - `SIV` atomically marks each attached animal's `status = 'sold'` and, when linked via `live_cattle_request_id`, transitions the `LiveCattleRequest` to `completed` with an audit log entry.
    - Sets `is_locked = true`, preventing any subsequent edits, endorsements, or deletion.
  - **1-Click Convert to SIV Bridge:** Approved `LiveCattleRequest` entries in `LiveCattleRequestManager` expose a **"Convert to SIV"** action that opens `VoucherHub` pre-filled with locked `SIV` type, customer buyer details, and linked ear-tagged animal/source unit (or links directly to `VoucherDetail` once created).
  - **PDF Generation:** Dedicated A4 templates (`voucher-ctv.blade.php`, `voucher-crf.blade.php`, `voucher-siv.blade.php` extending `partials/voucher-base.blade.php`).

### Module 4 — Commercial E-Commerce
- **Components & Models:** `ProductCatalog`, `ProductDetail`, `ShoppingCart`, `CartBadge`, `AddressBook`, `CheckoutPage`, `MyOrders`, `OrderReceiptPdfController`, `LiveCattlePortal`, `LiveCattleRequestManager`, `CouponManagement`.
- **Capabilities:**
  - **Public Storefront:** Searchable and category-filterable catalog across Animal Feed, Commercial Fertilizers, Palm-Based Products, and Processed Beef, showing live `available_stock` (`stock_quantity - reserved_quantity`), plus product detail views and bulk/quick add-to-cart actions. Products with a net weight show and sort by price per kg (`Product::price_per_kg`); a blank weight or storage type is never guessed.
  - **Delivery Terms & Contacts:** Product, cart, and checkout pages show `GeneralSetting::deliveryNote()`, which falls back to "No delivery fee is added at checkout." The footer, log in page, and other support lines hide the phone or email while it is blank.
  - **Cart & Coupons:** `CartItem::forCurrentActor()` persists carts per session (guest) or `user_id` (authenticated). `CartItem::claimGuestCart()` moves the guest cart to the account on login and registration, adding to items already there and capping at available stock. Cart and checkout show the total weight. `ShoppingCart` supports quantity updates, stock cap validation, and coupon validation (`percentage` or `fixed`, minimum order amount, max uses, expiry date, active flag).
  - **Checkout & Address Book:** Customers can manage saved Sabah delivery addresses (`AddressBook`) or enter an inline address directly on `CheckoutPage` (even when returning with existing saved addresses), choosing between Stripe (`card` / `fpx`) and Cash on Delivery (`cod`).
  - **Live Cattle Purchase Request Portal (`LiveCattlePortal`):** Publicly browsable active herd table showing sex, age, and weight, filterable by search, category, and operating unit. Selecting a specific ear-tagged animal locks `quantity` to `1` head and preserves the selected animal across login redirects via `intended_cattle_id`. Internal staff/admin manage quotations and statuses (`pending` -> `quoted` -> `approved`/`rejected`/`completed`) via `LiveCattleRequestManager`.

### Module 5 — Integrated Inventory & Feed Synchronization
- **Components & Services:** `InventoryService`, `ProductManagement`, `FeedingInventorySync`, `LowStockBell`, `InventoryMovement`, `FeedingLog`.
- **Capabilities:**
  - **Unified Atomic Ledger:** Every product exposes `available_stock = max(0, stock_quantity - reserved_quantity)`. All mutations run in `DB::transaction()` with `lockForUpdate()` and append an `inventory_movements` ledger row (`stock_in`, `order_reservation`, `reservation_release`, `order_deduction`, `farm_feed_consumption`, `manual_adjustment`).
  - **Real-Time Feeding vs. Inventory Sync (`FeedingInventorySync`):** Staff/Admin log daily herd feeding (`operating_unit_id`, `product_id` where `is_feed_item = true`, `feeding_date`, `quantity_consumed`, `cattle_headcount`, `pasture_or_pen`). `InventoryService::recordFarmFeeding()` verifies `available_stock >= qty`, deducts `stock_quantity`, inserts a `FeedingLog`, records a negative `farm_feed_consumption` ledger entry, writes an `AuditLog`, and dispatches `inventory-updated`.
  - **Product & Stock Management:** Supports product CRUD (including optional net weight and storage type), category creation, image upload/replacement/removal (`public/products`, max 2 MB), positive initial stock seeding, warehouse stock-in, and manual adjustments (guarded so stock cannot drop below `reserved_quantity`).
  - **Live Low-Stock Alerts (`LowStockBell`):** Top-bar notification bell in `layouts.app` reacting to `inventory-updated` events to highlight active items where `(stock_quantity - reserved_quantity) <= low_stock_threshold`.

### Module 6 — Payments, Orders, Analytics & Reports
- **Components, Controllers & Commands:** `OrderService`, `StripeWebhookController`, `ReleaseExpiredReservations`, `OrderManagement`, `UnpaidPayments`, `AnalyticsDashboard`, `ReportGenerator`, `ReportExportController`, `AnalyticsReportExport`.
- **Capabilities:**
  - **COD Checkout (`placeCodOrder`):** Immediately creates a `confirmed` / `unpaid` order, saves an immutable `shipping_address_snapshot`, deducts stock directly via `deductStockDirectly()`, increments coupon usage, clears the cart, and logs a `pending` COD payment. Staff/Admin can later mark COD orders as paid (`markCodPaid`).
  - **Stripe Checkout & 5-Minute Stock Reservation (`placeStripeOrder`):** Creates a `pending_payment` / `unpaid` order with `reservation_expires_at = now()->addMinutes($reserveMinutes)` (default `5` from `general_settings`), calls `reserveStock()` to increment `products.reserved_quantity`, and creates a Stripe Checkout Session (`card` & `fpx` in `myr`, bypassed with test URLs when running unit tests or without a Stripe secret).
  - **Webhook Fulfillment & Expiry (`StripeWebhookController` & Scheduler):**
    - `checkout.session.completed` -> `completeStripeOrder()` commits reserved stock (`commitReservedStock()` reduces both `reserved_quantity` and `stock_quantity`), marks order `paid` / `confirmed`, updates `Payment` to `succeeded`, and increments coupon usage.
    - `checkout.session.expired` / `payment_intent.payment_failed` -> `expireStripeOrder()` releases reserved stock back to available stock (`releaseReservedStock()`) and sets status to `expired`.
    - Scheduled command `orders:release-expired-reservations` runs **every minute** (`routes/console.php`) to release overdue unpaid Stripe holds; staff/admin can also trigger it manually from `/orders/unpaid`.
  - **Fulfillment & Admin-Only Refunds (`OrderManagement`):** Staff/Admin progress order fulfillment (`confirmed` -> `processing` -> `dispatched` -> `delivered` -> `cancelled`). Only `admin` can issue refunds (`refundOrder()`), calling Stripe Refunds API when a `stripe_payment_intent_id` and secret key exist.
  - **Centralized Analytics (`AnalyticsDashboard`):** Displays 8 KPIs (Active Cattle, Calvings This Month, Mortalities This Month, Pending Vouchers, Paid Revenue RM, Unpaid Orders, Low-Stock Alerts, Feed Consumed This Month), two Chart.js visualizations (6-month Paid Revenue vs. Order Count dual-axis bar/line chart; Active Herd Distribution by Operating Unit doughnut chart), plus recent orders and vouchers.
  - **Report Generator & Exports:** Interactive preview (`ReportGenerator`, up to 50 rows) and downloadable exports for `sales`, `cattle`, and `feeding` datasets across date ranges (`PDF` A4 landscape, `XLSX`, and `UTF-8 CSV`), rejecting inverted date ranges (`to < from`).

---

## 7. Complete Routes & Scheduled Commands Reference

### Web Routes (`routes/web.php`)
| Group / Middleware | HTTP & URI | Name | Handler |
|---|---|---|---|
| Public | `GET /` | `home` | `ProductCatalog` |
| Public | `GET /catalog` | `catalog.index` | `ProductCatalog` |
| Public | `GET /catalog/{slug}` | `catalog.show` | `ProductDetail` |
| Public | `GET /live-cattle` | `live-cattle.request` | `LiveCattlePortal` |
| Public | `GET /cart` | `cart.index` | `ShoppingCart` |
| Webhook (CSRF-exempt) | `POST /webhooks/stripe` | `webhooks.stripe` | `StripeWebhookController@handle` |
| `guest` | `GET/POST /login` | `login`, `login.store` | `AuthenticatedSessionController` |
| `guest` | `GET/POST /register` | `register`, `register.store` | `RegisteredUserController` |
| `guest` | `GET/POST /forgot-password` | `password.request`, `password.email` | `PasswordResetLinkController` |
| `guest` | `GET /reset-password/{token}`, `POST /reset-password` | `password.reset`, `password.update` | `NewPasswordController` |
| `auth` | `POST /logout` | `logout` | `AuthenticatedSessionController@destroy` |
| `auth` | `GET /profile` | `profile` | `ManageProfile` |
| `auth` | `GET /account/addresses` | `addresses.index` | `AddressBook` |
| `auth` | `GET /account/orders` | `customer.orders` | `MyOrders` |
| `auth` | `GET /account/orders/{order}/receipt` | `orders.receipt.pdf` | `OrderReceiptPdfController@download` |
| `auth` | `GET /checkout` | `checkout.index` | `CheckoutPage` |
| `auth` | `GET /checkout/success` | `checkout.success` | Closure -> `storefront.checkout-success` |
| `auth` | `GET /checkout/cancel` | `checkout.cancel` | View `storefront.checkout-cancel` |
| `auth`, `role:admin,staff` | `GET /dashboard` | `dashboard` | `AnalyticsDashboard` |
| `auth`, `role:admin,staff` | `GET /livestock/cattle` | `livestock.cattle` | `CattleRegistry` |
| `auth`, `role:admin,staff` | `GET /livestock/cattle/{cattle}` | `livestock.cattle.show` | `CattleProfile` |
| `auth`, `role:admin,staff` | `GET /livestock/calving` | `livestock.calving` | `CalvingRecords` |
| `auth`, `role:admin,staff` | `GET /livestock/calving/{calvingRecord}/pdf` | `livestock.lcc.pdf` | `LivestockPdfController@downloadLcc` |
| `auth`, `role:admin,staff` | `GET /livestock/health` | `livestock.health` | `HealthRecords` |
| `auth`, `role:admin,staff` | `GET /livestock/mortality` | `livestock.mortality` | `MortalityRecords` |
| `auth`, `role:admin,staff` | `GET /livestock/mortality/{mortalityRecord}/pdf` | `livestock.lmc.pdf` | `LivestockPdfController@downloadLmc` |
| `auth`, `role:admin,staff` | `GET /livestock/daily-logs` | `livestock.daily-logs` | `DailyOperationLogs` |
| `auth`, `role:admin,staff` | `GET /logistics/vouchers` | `logistics.vouchers` | `VoucherHub` |
| `auth`, `role:admin,staff` | `GET /logistics/vouchers/{cattleVoucher}` | `logistics.vouchers.show` | `VoucherDetail` |
| `auth`, `role:admin,staff` | `GET /logistics/vouchers/{cattleVoucher}/pdf` | `logistics.vouchers.pdf` | `VoucherPdfController@download` |
| `auth`, `role:admin,staff` | `GET /inventory/products` | `inventory.products` | `ProductManagement` |
| `auth`, `role:admin,staff` | `GET /inventory/feeding` | `inventory.feeding` | `FeedingInventorySync` |
| `auth`, `role:admin,staff` | `GET /ecommerce/live-requests` | `ecommerce.live-requests` | `LiveCattleRequestManager` |
| `auth`, `role:admin,staff` | `GET /orders` | `orders.index` | `OrderManagement` |
| `auth`, `role:admin,staff` | `GET /orders/unpaid` | `orders.unpaid` | `UnpaidPayments` |
| `auth`, `role:admin,staff` | `GET /reports` | `reports.index` | `ReportGenerator` |
| `auth`, `role:admin,staff` | `GET /reports/{pdf\|excel\|csv}` | `reports.{pdf,excel,csv}` | `ReportExportController` |
| `auth`, `role:admin` | `GET /admin/users` | `admin.users` | `UserManagement` |
| `auth`, `role:admin` | `GET /admin/operating-units` | `admin.operating-units` | `OperatingUnitManagement` |
| `auth`, `role:admin` | `GET /admin/settings` | `admin.settings` | `GeneralSettings` |
| `auth`, `role:admin` | `GET /admin/audit-logs` | `admin.audit-logs` | `AuditLogViewer` |
| `auth`, `role:admin` | `GET /admin/coupons` | `admin.coupons` | `CouponManagement` |

### Scheduled Console Commands (`routes/console.php`)
- `orders:release-expired-reservations` (`App\Console\Commands\ReleaseExpiredReservations`) — Scheduled via `Schedule::command(...)->everyMinute()`.

---

## 8. UI/UX Design System, Layouts & Accessibility

### Dual-Layout Architecture
1. **Public Storefront (`resources/views/layouts/storefront.blade.php`):** Sticky frosted-glass header (`max-w-[1280px]`), `CartBadge`, theme toggle, authenticated account dropdown, responsive mobile drawer (`x-trap.noscroll`, `Escape` dismissible), and a 4-column Sabah distribution footer displaying dynamic `GeneralSetting` contact details.
2. **Internal ERP Portal (`resources/views/layouts/app.blade.php`):** Collapsible persistent sidebar (`localStorage` key `ialep_sidebar_collapsed`) grouped explicitly under the **6 Integrated Modules**, top bar showing active role pill (`System Admin` / `Farm Staff`), theme toggle, `LowStockBell`, and quick switch back to the Public Storefront.

### Design Tokens (`DESIGN.md` & `resources/css/app.css`)
- **Color Palette:**
  - Primary Agro-Emerald: `#047857` (`primary-active`: `#065f46`, `primary-disabled`: `#a7f3d0` light / `#064e3b` dark)
  - Destructive / Critical Alerts: `#e00b41` (`danger`, `#fb7185` dark) & `#b91c1c` (`danger-bg`)
  - Surfaces & Ink: `#ffffff` / `#f7f7f7` (`#0f172a` / `#1e293b` dark) with `#222222` (`#f1f5f9` dark) ink and `#dddddd` (`#334155` dark) 1px hairlines.
  - Storefront only: `control` (`#8a8a8a`, `#6f809a` dark) for field edges, and lighter dark-mode dividers through `.dark .storefront`.
- **FOUC-Free Theme Switching:** `partials/theme-head.blade.php` executes synchronously in `<head>` reading `localStorage.getItem('theme')` or `prefers-color-scheme: dark` before first paint.
- **Typography & Numerals:** System sans-serif stack with `tabular-nums` applied to `RM` currency, cattle ear tags, weights (`kg`), headcounts, and `MYT` timestamps.
- **Accessibility (WCAG 2.1/2.2 AA):** Skip-to-main-content link, `aria-current="page"`, `aria-expanded`, `x-trap.noscroll` focus trapping on mobile drawers/modals, `prefers-reduced-motion` CSS/JS guards, and branded HTTP error pages (`403`, `404`, `419`, `500`).

---

## 9. Seeded Demo Data & Automated Test Suite

### Seeded Dataset (`database/seeders/DatabaseSeeder.php`)
All 3 seeded accounts use the password **`password`**:
- `admin@ialep.test` (`admin`)
- `staff@ialep.test` (`staff`, assigned to Ladang Sungai Balung)
- `customer@ialep.test` (`customer`)

Populates **5** operating units, **4** general settings (contact phone, email, and delivery terms start blank), **20** cattle spanning **3** generations (`16` foundation/Gen-2 + `4` calves auto-registered via LCC), **6** health records, **2** mortality records (`1` approved, `1` pending), **8** daily operation logs, **5** vouchers covering `issued`, `verified`, `witnessed`, and `approved` stages across `CTV`, `RECEIVAL`, and `SIV`, **12** commercial products across **4** categories (with intentional low-stock triggers on Napier Grass, Mineral Salt Lick, and Brisket), **8** feeding logs, **2** coupons (`SAWIT10` 10% off, `WELCOME20` RM20 off min RM100), **2** live cattle requests, and **12** sample orders across the last 6 months (paid Stripe, delivered COD, refunded, unpaid COD, and near-expiry unpaid Stripe orders).

### Automated PHPUnit Test Suite (`tests/`)
The repository includes **12 test files (55 test methods total)**:
- `tests/Unit/ExampleTest.php` (1 test)
- `tests/Feature/ExampleTest.php` (1 test)
- `tests/Feature/AuditLogAndSivBridgeTest.php` (3 tests): Admin-only `/admin/audit-logs` RBAC, URL filters & diff expansion; approved `LiveCattleRequest` -> `SIV` conversion & atomic `completed` transition on SIV approval; unapproved request guard.
- `tests/Feature/Module1AuthAndRbacTest.php` (8 tests): Role redirects, inactive user lockout, customer self-registration, `RoleMiddleware` enforcement, operating unit/user/settings CRUD, profile & password updates.
- `tests/Feature/Module2CattleLifecycleTest.php` (6 tests): Module 2 RBAC, cattle CRUD & circular lineage rejection, atomic calving + admin approval, atomic mortality + LMC/LCC PDF downloads.
- `tests/Feature/Module3TransferLogisticsTest.php` (3 tests): Module 3 RBAC, sequential endorsement (`issued -> verified -> witnessed -> approved`) + atomic CTV unit transfer & SIV sold status + CRF PDF.
- `tests/Feature/Module4And5EcommerceInventoryTest.php` (4 tests): Catalog filtering & cart actions, coupon validation, atomic feeding vs. inventory sync + low-stock alert, live cattle request submission & staff review.
- `tests/Feature/Module6PaymentOrdersAnalyticsTest.php` (5 tests): COD atomic deduction, Stripe stock reservation & 5-minute expiry command, Stripe webhook commit, admin-only refund enforcement, report export endpoints & dashboard access.
- `tests/Feature/Phase3HardeningTest.php` (4 tests): Product image upload/replace/remove & negative initial stock validation, order receipt PDF ownership/staff auth, inverted date-range rejection on exports/previews, 5-attempt login rate limiter.
- `tests/Feature/PasswordResetTest.php` (5 tests): Log in page link, identical replies for every account state, full reset from the emailed link with other sessions ended, refused links, request limit.
- `tests/Feature/StorefrontBuyingInfoTest.php` (11 tests): Price per kg, pack and stock labels, per-kg sorting, photo space on cards, single toast and stock limit messages, delivery terms and contacts, weight/storage form, migration backfill, guest cart carried through login and registration, cattle sex and age.
- `tests/Feature/StorefrontCritiqueFixesTest.php` (4 tests): Inline checkout address creation/use, intended auth redirect context banners, ear-tagged live cattle quantity lock & search pagination, bulk cart zero-guard & checkout success recap.

---

## 10. Local Setup & Operations

### Prerequisites
- PHP 8.2+, Composer, Node.js & NPM, MySQL 8.0+

### Installation Commands
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# Configure DB_DATABASE=ialep_db, DB_USERNAME, DB_PASSWORD & STRIPE_* in .env
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

### Background Scheduler & Stripe Webhooks
- **Stock Reservation Expiry Scheduler** (runs `orders:release-expired-reservations` every minute):
  ```bash
  php artisan schedule:work
  # or manually: php artisan orders:release-expired-reservations
  ```
- **Local Stripe Webhook Forwarding:**
  ```bash
  stripe listen --forward-to localhost:8000/webhooks/stripe
  ```
- **Run Automated Tests:**
  ```bash
  php artisan test
  ```
