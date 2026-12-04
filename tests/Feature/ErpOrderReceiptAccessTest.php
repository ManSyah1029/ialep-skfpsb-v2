<?php

namespace Tests\Feature;

use App\Livewire\Orders\OrderManagement;
use App\Models\CartItem;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ErpOrderReceiptAccessTest extends TestCase
{
    use RefreshDatabase;

    private function seedProductAndCustomer(): array
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $category = ProductCategory::query()->create(['name' => 'Feed', 'slug' => 'feed', 'is_active' => true]);
        $product = Product::query()->create([
            'product_category_id' => $category->id,
            'sku' => 'PKC-TEST-01',
            'name' => 'Palm Kernel Cake 50kg',
            'slug' => 'palm-kernel-cake-50kg',
            'description' => 'Estate livestock feed supplement',
            'unit_of_measure' => '50kg bag',
            'price' => 45.00,
            'stock_quantity' => 50,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $address = CustomerAddress::query()->create([
            'user_id' => $customer->id,
            'recipient_name' => 'Sabah Buyer',
            'phone' => '+60 12-345 6789',
            'address_line_1' => 'Lot 12, Mile 5',
            'city' => 'Lahad Datu',
            'state' => 'Sabah',
            'postal_code' => '91100',
            'is_default' => true,
        ]);

        return [$customer, $product, $address];
    }

    public function test_admin_and_staff_can_download_receipt_pdf_for_stripe_paid_refunded_and_cod_orders(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        [$customer, $product, $address] = $this->seedProductAndCustomer();
        $service = app(OrderService::class);

        // 1. STRIPE Paid order
        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);
        $stripePaid = $service->placeStripeOrder($customer, $address)['order'];
        $service->completeStripeOrder($stripePaid, 'pi_paid_test_01');
        $stripePaid->refresh();

        // 2. STRIPE Refunded order
        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);
        $stripeRefunded = $service->placeStripeOrder($customer, $address)['order'];
        $service->completeStripeOrder($stripeRefunded, 'pi_refunded_test_02');
        $service->refundOrder($stripeRefunded->fresh(), $admin, 'Customer requested cancellation');
        $stripeRefunded->refresh()->load(['user', 'items.product', 'coupon', 'payment']);

        // 3. COD Confirmed (Unpaid) and COD Paid orders
        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);
        $codConfirmed = $service->placeCodOrder($customer, $address);

        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);
        $codPaid = $service->placeCodOrder($customer, $address);
        $codPaid->update(['payment_status' => 'paid', 'paid_at' => now()]);

        foreach ([$admin, $staff] as $actor) {
            foreach ([$stripePaid, $stripeRefunded, $codConfirmed, $codPaid] as $order) {
                $this->actingAs($actor)
                    ->get(route('orders.receipt.pdf', $order))
                    ->assertOk()
                    ->assertHeader('content-type', 'application/pdf');
            }
        }

        // Verify refunded receipt template renders REFUNDED status, refund reference, reason, and settled total
        $renderedPdfHtml = view('pdfs.order-receipt', [
            'order' => $stripeRefunded,
            'companyName' => 'Sawit Kinabalu Farm Products Sdn. Bhd.',
            'companyAddress' => 'Kota Kinabalu, Sabah, Malaysia',
            'companyPhone' => '',
            'companyEmail' => '',
        ])->render();

        $this->assertStringContainsString('REFUNDED', $renderedPdfHtml);
        $this->assertStringContainsString('REFUNDED ORDER:', $renderedPdfHtml);
        $this->assertStringContainsString('re_mock_' . $stripeRefunded->order_no, $renderedPdfHtml);
        $this->assertStringContainsString('Customer requested cancellation', $renderedPdfHtml);
        $this->assertStringContainsString('Net Settled', $renderedPdfHtml);
        $this->assertStringContainsString('Card / Apple Pay / GrabPay (Stripe)', $renderedPdfHtml);
    }

    public function test_unpaid_and_expired_stripe_orders_hide_receipt_button_in_erp_and_return_specific_403_message(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        [$customer, $product, $address] = $this->seedProductAndCustomer();
        $service = app(OrderService::class);

        // Unpaid pending_payment Stripe order
        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);
        $stripeUnpaid = $service->placeStripeOrder($customer, $address)['order'];

        // Expired Stripe order
        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);
        $stripeExpired = $service->placeStripeOrder($customer, $address)['order'];
        $stripeExpired->update(['reservation_expires_at' => now()->subMinutes(10)]);
        $this->artisan('orders:release-expired-reservations')->assertExitCode(0);
        $stripeExpired->refresh();

        foreach ([$customer, $staff, $admin] as $actor) {
            foreach ([$stripeUnpaid, $stripeExpired] as $blockedOrder) {
                $response = $this->actingAs($actor)
                    ->get(route('orders.receipt.pdf', $blockedOrder));

                $response->assertForbidden();
                $response->assertSee('A receipt is only available for paid orders, confirmed Cash on Delivery orders, or refunded orders viewed by staff.');
                $response->assertDontSee('This page is reserved for staff or another customer account.');
            }
        }

        // ERP Orders & Fulfillment hides Receipt PDF button for unpaid/expired Stripe orders and shows No receipt
        foreach ([$admin, $staff] as $erpUser) {
            Livewire::actingAs($erpUser)
                ->test(OrderManagement::class)
                ->assertSee($stripeUnpaid->order_no)
                ->assertSee($stripeExpired->order_no)
                ->assertSee('No receipt')
                ->assertDontSee(route('orders.receipt.pdf', $stripeUnpaid))
                ->assertDontSee(route('orders.receipt.pdf', $stripeExpired));
        }

        // Paid / Refunded Stripe order DOES show Receipt PDF link on ERP /orders
        $service->completeStripeOrder($stripeUnpaid, 'pi_now_paid_01');
        Livewire::actingAs($admin)
            ->test(OrderManagement::class)
            ->assertSee(route('orders.receipt.pdf', $stripeUnpaid));
    }

    public function test_customer_cannot_download_other_customers_paid_order_and_sees_account_403_fallback(): void
    {
        [$customerA, $product, $address] = $this->seedProductAndCustomer();
        $customerB = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        CartItem::query()->create(['user_id' => $customerA->id, 'product_id' => $product->id, 'quantity' => 1]);
        $paidOrder = app(OrderService::class)->placeStripeOrder($customerA, $address)['order'];
        app(OrderService::class)->completeStripeOrder($paidOrder, 'pi_customer_a_01');

        $response = $this->actingAs($customerB)->get(route('orders.receipt.pdf', $paidOrder));

        $response->assertForbidden();
        $response->assertSee('You cannot view this page with your current account');
        $response->assertSee('This page is reserved for staff or another customer account.');
    }

    public function test_403_view_renders_custom_exception_message_when_present_and_falls_back_when_empty(): void
    {
        $customHtml = view('errors.403', [
            'exception' => new HttpException(403, 'Custom ERP restriction reason for testing.'),
        ])->render();

        $this->assertStringContainsString('Access Restricted', $customHtml);
        $this->assertStringContainsString('This action or document is unavailable', $customHtml);
        $this->assertStringContainsString('Custom ERP restriction reason for testing.', $customHtml);
        $this->assertStringNotContainsString('This page is reserved for staff or another customer account.', $customHtml);

        $fallbackHtml = view('errors.403', [
            'exception' => new HttpException(403, ''),
        ])->render();

        $this->assertStringContainsString('You cannot view this page with your current account', $fallbackHtml);
        $this->assertStringContainsString('This page is reserved for staff or another customer account.', $fallbackHtml);
    }

    public function test_stripe_payload_omits_fpx_and_storefront_checkout_shows_card_apple_pay_and_grabpay(): void
    {
        [$customer, $product, $address] = $this->seedProductAndCustomer();
        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);

        $order = Order::query()->create([
            'order_no' => 'ORD-2026-9901',
            'user_id' => $customer->id,
            'customer_address_id' => $address->id,
            'shipping_address_snapshot' => ['recipient_name' => 'Sabah Buyer'],
            'subtotal' => 45.00,
            'discount_amount' => 0.00,
            'total_amount' => 45.00,
            'payment_method' => 'stripe',
            'payment_status' => 'unpaid',
            'order_status' => 'pending_payment',
            'reservation_expires_at' => now()->addMinutes(5),
        ]);

        $payload = app(OrderService::class)->buildStripeSessionPayload($order, $customer);
        $this->assertArrayNotHasKey('payment_method_types', $payload);
        $this->assertStringNotContainsStringIgnoringCase('fpx', json_encode($payload));

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Credit / Debit Card, Apple Pay &amp; GrabPay (Stripe)', false)
            ->assertDontSee('FPX');
    }

    public function test_erp_orders_sidebar_displays_sales_issue_siv_label(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Sales Issue (', false)
            ->assertSee('Sales Issue Voucher')
            ->assertDontSee('Stock Issue (SIV)')
            ->assertDontSee('Stock Issue Voucher');
    }
}
