<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\LivestockPdfController;
use App\Http\Controllers\OrderReceiptPdfController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\VoucherPdfController;
use App\Models\Order;
use Illuminate\Http\Request;
use App\Livewire\Admin\AuditLogViewer;
use App\Livewire\Admin\CouponManagement;
use App\Livewire\Admin\GeneralSettings;
use App\Livewire\Admin\OperatingUnitManagement;
use App\Livewire\Admin\UserManagement;
use App\Livewire\Customer\AddressBook;
use App\Livewire\Customer\MyOrders;
use App\Livewire\Dashboard\AnalyticsDashboard;
use App\Livewire\Inventory\FeedingInventorySync;
use App\Livewire\Inventory\ProductManagement;
use App\Livewire\Livestock\CalvingRecords;
use App\Livewire\Livestock\CattleProfile;
use App\Livewire\Livestock\CattleRegistry;
use App\Livewire\Livestock\DailyOperationLogs;
use App\Livewire\Livestock\HealthRecords;
use App\Livewire\Livestock\MortalityRecords;
use App\Livewire\Logistics\LiveCattleRequestManager;
use App\Livewire\Logistics\VoucherDetail;
use App\Livewire\Logistics\VoucherHub;
use App\Livewire\Orders\OrderManagement;
use App\Livewire\Orders\UnpaidPayments;
use App\Livewire\Profile\ManageProfile;
use App\Livewire\Reports\ReportGenerator;
use App\Livewire\Storefront\CheckoutPage;
use App\Livewire\Storefront\LiveCattlePortal;
use App\Livewire\Storefront\ProductCatalog;
use App\Livewire\Storefront\ProductDetail;
use App\Livewire\Storefront\ShoppingCart;
use Illuminate\Support\Facades\Route;

// Module 4: Public Storefront & E-Commerce
Route::get('/', ProductCatalog::class)->name('home');
Route::get('/catalog', ProductCatalog::class)->name('catalog.index');
Route::get('/catalog/{slug}', ProductDetail::class)->name('catalog.show');
Route::get('/live-cattle', LiveCattlePortal::class)->name('live-cattle.request');
Route::get('/cart', ShoppingCart::class)->name('cart.index');

// Module 6: Stripe Webhook (CSRF-exempt in bootstrap/app.php)
Route::post('/webhooks/stripe', [StripeWebhookController::class, 'handle'])->name('webhooks.stripe');

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/profile', ManageProfile::class)->name('profile');
    Route::get('/account/addresses', AddressBook::class)->name('addresses.index');
    Route::get('/account/orders', MyOrders::class)->name('customer.orders');
    Route::get('/account/orders/{order}/receipt', [OrderReceiptPdfController::class, 'download'])->name('orders.receipt.pdf');

    Route::get('/checkout', CheckoutPage::class)->name('checkout.index');
    Route::get('/checkout/success', function (Request $request) {
        $orderNo = (string) $request->query('order', '');
        $order = $orderNo !== ''
            ? Order::query()
                ->with(['items.product', 'coupon'])
                ->where('user_id', $request->user()->id)
                ->where('order_no', $orderNo)
                ->first()
            : null;

        return view('storefront.checkout-success', ['order' => $order]);
    })->name('checkout.success');
    Route::view('/checkout/cancel', 'storefront.checkout-cancel')->name('checkout.cancel');
});

// Internal Operations Dashboard & Modules 2, 3, 5, 6 (Admin & Staff)
Route::middleware(['auth', 'role:admin,staff'])->group(function () {
    Route::get('/dashboard', AnalyticsDashboard::class)->name('dashboard');

    Route::prefix('livestock')->name('livestock.')->group(function () {
        Route::get('/cattle', CattleRegistry::class)->name('cattle');
        Route::get('/cattle/{cattle}', CattleProfile::class)->name('cattle.show');
        Route::get('/calving', CalvingRecords::class)->name('calving');
        Route::get('/calving/{calvingRecord}/pdf', [LivestockPdfController::class, 'downloadLcc'])->name('lcc.pdf');
        Route::get('/health', HealthRecords::class)->name('health');
        Route::get('/mortality', MortalityRecords::class)->name('mortality');
        Route::get('/mortality/{mortalityRecord}/pdf', [LivestockPdfController::class, 'downloadLmc'])->name('lmc.pdf');
        Route::get('/daily-logs', DailyOperationLogs::class)->name('daily-logs');
    });

    Route::prefix('logistics')->name('logistics.')->group(function () {
        Route::get('/vouchers', VoucherHub::class)->name('vouchers');
        Route::get('/vouchers/{cattleVoucher}', VoucherDetail::class)->name('vouchers.show');
        Route::get('/vouchers/{cattleVoucher}/pdf', [VoucherPdfController::class, 'download'])->name('vouchers.pdf');
    });

    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/products', ProductManagement::class)->name('products');
        Route::get('/feeding', FeedingInventorySync::class)->name('feeding');
    });

    Route::get('/ecommerce/live-requests', LiveCattleRequestManager::class)->name('ecommerce.live-requests');

    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/', OrderManagement::class)->name('index');
        Route::get('/unpaid', UnpaidPayments::class)->name('unpaid');
    });

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', ReportGenerator::class)->name('index');
        Route::get('/pdf', [ReportExportController::class, 'exportPdf'])->name('pdf');
        Route::get('/excel', [ReportExportController::class, 'exportExcel'])->name('excel');
        Route::get('/csv', [ReportExportController::class, 'exportCsv'])->name('csv');
    });
});

// Module 1 & 4 Admin-only Management
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/users', UserManagement::class)->name('users');
    Route::get('/operating-units', OperatingUnitManagement::class)->name('operating-units');
    Route::get('/settings', GeneralSettings::class)->name('settings');
    Route::get('/audit-logs', AuditLogViewer::class)->name('audit-logs');
    Route::get('/coupons', CouponManagement::class)->name('coupons');
});
