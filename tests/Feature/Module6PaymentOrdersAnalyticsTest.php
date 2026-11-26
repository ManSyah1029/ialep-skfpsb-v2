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
use Tests\TestCase;

class Module6PaymentOrdersAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private function seedProductAndAddress(User $customer, float $stock = 50): array
    {
        $cat = ProductCategory::query()->create(['name' => 'Animal Feed', 'slug' => 'animal-feed', 'is_active' => true]);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'FEED-TEST-01',
            'name' => 'Palm Kernel Pellets',
            'slug' => 'palm-kernel-pellets-test',
            'description' => 'Test feed',
            'unit_of_measure' => '50kg bag',
            'price' => 60.00,
            'stock_quantity' => $stock,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 10,
            'is_feed_item' => true,
            'is_active' => true,
        ]);

        $address = CustomerAddress::query()->create([
            'user_id' => $customer->id,
            'recipient_name' => 'Test Buyer',
            'phone' => '+60 12-111 2233',
            'address_line_1' => 'Lot 10, Jalan Sabah',
            'city' => 'Kota Kinabalu',
            'state' => 'Sabah',
            'postal_code' => '88000',
            'is_default' => true,
        ]);

        return [$product, $address];
    }

    public function test_cod_checkout_deducts_stock_atomically_and_creates_confirmed_order(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        [$product, $address] = $this->seedProductAndAddress($customer, 50);

        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 5]);

        $order = app(OrderService::class)->placeCodOrder($customer, $address);

        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('confirmed', $order->order_status);
        $this->assertSame(45.0, (float) $product->fresh()->stock_quantity);
        $this->assertSame(0, CartItem::query()->where('user_id', $customer->id)->count());
    }

    public function test_stripe_checkout_reserves_stock_and_expiry_command_releases_it(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        [$product, $address] = $this->seedProductAndAddress($customer, 50);

        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 10]);

        $result = app(OrderService::class)->placeStripeOrder($customer, $address);
        $order = $result['order'];

        $this->assertSame('stripe', $order->payment_method);
        $this->assertSame('pending_payment', $order->order_status);
        $this->assertNotNull($order->reservation_expires_at);
        $this->assertSame(10.0, (float) $product->fresh()->reserved_quantity);
        $this->assertSame(40.0, $product->fresh()->available_stock);

        // Simulate 5-minute window elapsed
        $order->update(['reservation_expires_at' => now()->subMinute()]);

        $this->artisan('orders:release-expired-reservations')
            ->assertExitCode(0);

        $order->refresh();
        $this->assertSame('expired', $order->order_status);
        $this->assertSame('expired', $order->payment_status);
        $this->assertSame(0.0, (float) $product->fresh()->reserved_quantity);
        $this->assertSame(50.0, $product->fresh()->available_stock);
    }

    public function test_stripe_webhook_commits_reserved_stock_and_marks_order_paid(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        [$product, $address] = $this->seedProductAndAddress($customer, 50);

        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 8]);
        $order = app(OrderService::class)->placeStripeOrder($customer, $address)['order'];
        $sessionId = $order->payment->stripe_session_id;

        $secret = 'whsec_test_secret_123';
        config(['services.stripe.webhook_secret' => $secret]);

        $payload = json_encode([
            'id' => 'evt_test_1',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => $sessionId,
                    'payment_intent' => 'pi_test_999',
                    'metadata' => ['order_id' => (string) $order->id],
                ],
            ],
        ]);

        $timestamp = time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);

        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('confirmed', $order->order_status);
        $this->assertSame(0.0, (float) $product->fresh()->reserved_quantity);
        $this->assertSame(42.0, (float) $product->fresh()->stock_quantity);
    }

    public function test_admin_only_refund_enforcement(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        [$product, $address] = $this->seedProductAndAddress($customer, 50);
        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 2]);
        $order = app(OrderService::class)->placeStripeOrder($customer, $address)['order'];
        app(OrderService::class)->completeStripeOrder($order, 'pi_refund_test');

        // Staff blocked with 403
        Livewire::actingAs($staff)
            ->test(OrderManagement::class)
            ->call('openRefundModal', $order->id)
            ->assertForbidden();

        // Admin refunds order
        Livewire::actingAs($admin)
            ->test(OrderManagement::class)
            ->call('openRefundModal', $order->id)
            ->set('refundReason', 'Customer requested cancellation')
            ->call('processRefund')
            ->assertHasNoErrors();

        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertSame('cancelled', $order->fresh()->order_status);
    }

    public function test_export_endpoints_and_dashboard_access(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $this->actingAs($customer)->get('/dashboard')->assertForbidden();
        $this->actingAs($staff)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/dashboard')->assertOk();

        $this->actingAs($staff)
            ->get('/reports/pdf?type=sales')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($staff)
            ->get('/reports/excel?type=sales')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $csvRes = $this->actingAs($staff)->get('/reports/csv?type=sales');
        $csvRes->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('content-type'));
    }
}
