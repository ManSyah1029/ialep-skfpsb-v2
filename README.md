# iALEP — Integrated Agro-Livestock Enterprise Platform

**Client / Case Study:** Sawit Kinabalu Farm Products Sdn. Bhd. (SKFPSB), Sabah, Malaysia  
**Academic Context:** Final Year Project (BIC31602), Faculty of Computer Science and Information Technology (FSKTM), Universiti Tun Hussein Onn Malaysia (UTHM)

## Project Overview

**iALEP** is a unified web-based enterprise platform that integrates **commercial agricultural e-commerce distribution** with **biological cattle lifecycle management** under a single normalized MySQL database. Daily estate herd feed consumption, warehouse stock additions, statutory livestock documentation, and customer e-commerce orders operate against one transactional inventory ledger.

## Core Features

### Target User Roles (Strict 3-Tier RBAC)
1. **System Administrator (`admin`):** Full system control, operating units, general settings, user/RBAC management, statutory approvals (LCC, LMC, CTV/CRF/SIV), refunds, unpaid payment monitoring, and centralized analytics.
2. **Farm / Operational Staff (`staff`):** Cattle master registration, calving (LCC), health/treatment logs, mortality (LMC), daily operation logs, digital transfer vouchers (CTV/CRF/SIV verification & witnessing), warehouse stock updates, daily herd feeding logs, and order fulfillment.
3. **Commercial Customer (`customer`):** Public catalog browsing, shopping cart, address book, promotional coupons, Stripe FPX/Card or Cash on Delivery (COD) checkout, live cattle purchase requests, and order tracking.

### Six Integrated Modules
1. **Module 1 — User & Access Management:** Session authentication, active-account enforcement, `RoleMiddleware` (`admin`, `staff`, `customer`), Operating Units CRUD, General Settings, Profile Management, and centralized `AuditLog` tracking.
2. **Module 2 — Cattle Lifecycle & Health:** Cattle master registry with self-referential `sire_id`/`dam_id` lineage validation, atomic Calving & Livestock Calving Certificate (`LCC`) auto-registering calves, Health & Treatment logs, atomic Mortality & Livestock Mortality Certificate (`LMC`) with 7-organ post-mortem logs, Daily Operation Logs, and automated LCC/LMC PDF generation.
3. **Module 3 — Digital Transfer & Logistics:** Unified Cattle Transfer Voucher (`CTV`), Cattle Receival Form (`CRF`), and Sales Issue Voucher (`SIV`) hub with 4-tier digital endorsement (`Issued` → `Verified` → `Witnessed` → `Approved`), record locking, atomic cattle transfers/sales on approval, and official PDF exports.
4. **Module 4 — Commercial E-Commerce:** Public storefront catalog (Animal Feed, Commercial Fertilizers, Palm-Based Products, Processed Beef), product detail pages, Live Cattle Purchase Request portal, DB/session-backed shopping cart with coupon validation, and Customer Address Book.
5. **Module 5 — Integrated Inventory & Feed Synchronization:** Atomic `InventoryService` (`DB::transaction()` + `lockForUpdate()`), real-time `Feeding vs. Inventory` sync deducting daily herd feed consumption (Napier, silage, pellets) from warehouse stock, and live low-stock alert notifications.
6. **Module 6 — Payment, Orders & Centralized Analytics + Dark Mode:** Stripe Checkout (`card` & `fpx` in `MYR`) with 5-minute stock reservation holds, automatic expiry scheduler, cryptographic Stripe webhook handler, COD checkout, Admin-only refunds, Unpaid Payments monitor, Chart.js KPI dashboard, PDF/Excel/CSV report exports, and FOUC-free system-wide Light/Dark mode.

## Tech Stack

- **Backend:** Laravel 11 (PHP 8.2+), MVC, Eloquent ORM
- **Frontend (TALL Stack):** Livewire 3, Alpine.js, Tailwind CSS v4 (via Vite)
- **Database:** MySQL (`ialep_db`)
- **Integrations:** `stripe/stripe-php`, `barryvdh/laravel-dompdf`, `maatwebsite/excel`, Chart.js

## Prerequisites

- PHP 8.2+ (with `pdo_mysql`, `mbstring`, `openssl`, `gd`/`dom` extensions)
- Composer
- Node.js & NPM
- MySQL 8.0+ (Laragon, XAMPP, or Laravel Herd)

## Installation & Local Setup

```bash
git clone <your-repository-url> ialep-skfpsb-v2
cd ialep-skfpsb-v2

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Update `.env` with your MySQL credentials (`DB_DATABASE=ialep_db`, `DB_USERNAME`, `DB_PASSWORD`) and Stripe test keys (`STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`), then run:

```bash
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

Visit `http://127.0.0.1:8000` in your browser.

## Running Scheduled Tasks & Stripe Webhooks Locally

**1. 5-Minute Stock Reservation Expiry Scheduler**

Run the Laravel scheduler in a separate terminal (runs `orders:release-expired-reservations` every minute):

```bash
php artisan schedule:work
```

Or trigger cleanup manually at any time:

```bash
php artisan orders:release-expired-reservations
```

**2. Stripe CLI Webhook Forwarding**

```bash
stripe listen --forward-to localhost:8000/webhooks/stripe
```

Copy the printed signing secret (`whsec_...`) into `STRIPE_WEBHOOK_SECRET` in `.env`.

## Demo Credentials

All seeded accounts use the password **`password`**:

| Role | Email | Password | Default Landing |
|---|---|---|---|
| System Administrator | `admin@ialep.test` | `password` | `/dashboard` |
| Farm / Operational Staff | `staff@ialep.test` | `password` | `/dashboard` |
| Commercial Customer | `customer@ialep.test` | `password` | `/` |

## Running Automated Tests

```bash
php artisan test
```
