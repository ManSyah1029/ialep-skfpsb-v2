<?php

namespace Tests\Feature;

use App\Livewire\Customer\MyOrders;
use App\Livewire\Storefront\CheckoutPage;
use App\Livewire\Storefront\LiveCattlePortal;
use App\Livewire\Storefront\ProductCatalog;
use App\Livewire\Storefront\ProductDetail;
use App\Livewire\Storefront\ShoppingCart;
use App\Models\AuditLog;
use App\Models\CartItem;
use App\Models\Cattle;
use App\Models\Coupon;
use App\Models\CustomerAddress;
use App\Models\LiveCattleRequest;
use App\Models\OperatingUnit;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StorefrontP0P1HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_stripe_discounted_checkout_urls_cart_preservation_and_recovery_routes(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $cat = ProductCategory::query()->create(['name' => 'Commercial Fertilizers', 'slug' => 'commercial-fertilizers', 'is_active' => true]);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'FERT-STRIPE-01',
            'name' => 'Organic Palm Fertilizer',
            'slug' => 'organic-palm-fertilizer',
            'description' => '50kg bulk estate fertilizer',
            'unit_of_measure' => '50kg bag',
            'price' => 100.00,
            'stock_quantity' => 20,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $coupon = Coupon::query()->create([
            'code' => 'SAVE20TEST',
            'discount_type' => 'fixed',
            'discount_value' => 20.00,
            'min_order_amount' => 50.00,
            'is_active' => true,
        ]);

        $address = CustomerAddress::query()->create([
            'user_id' => $customer->id,
            'recipient_name' => 'Stripe Buyer',
            'phone' => '+60 12-555 0101',
            'address_line_1' => 'Lot 12, Ladang Kinabatangan',
            'city' => 'Lahad Datu',
            'state' => 'Sabah',
            'postal_code' => '91100',
            'is_default' => true,
        ]);

        CartItem::query()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $result = app(OrderService::class)->placeStripeOrder($customer, $address, $coupon);
        /** @var Order $order */
        $order = $result['order']->fresh(['payment']);

        $this->assertEquals(200.00, (float) $order->subtotal);
        $this->assertEquals(20.00, (float) $order->discount_amount);
        $this->assertEquals(180.00, (float) $order->total_amount);

        $payload = $order->payment->payload;
        $this->assertSame(2000, $payload['discount_sen']);
        $this->assertSame(18000, $payload['total_sen']);
        $this->assertNotEmpty($payload['discounts']);
        $this->assertSame('cpn_test_' . $order->order_no, $payload['discounts'][0]['coupon']);

        // Ensure success_url never has double '?' query string bugs
        $this->assertSame(1, substr_count($payload['success_url'], '?'));
        $this->assertStringContainsString('&session_id={CHECKOUT_SESSION_ID}', $payload['success_url']);

        // Cart items stay intact until Stripe confirms payment
        $this->assertSame(1, CartItem::query()->where('user_id', $customer->id)->count());

        // Visiting checkout success before webhook shows confirming-payment state instead of false "Confirmed"
        $this->actingAs($customer)
            ->get(route('checkout.success', ['order' => $order->order_no]))
            ->assertOk()
            ->assertSee('We are confirming your payment')
            ->assertSee('Refresh Status');

        // Visiting cancel page shows Pay now, Put items back in cart, Cancel order
        $this->actingAs($customer)
            ->get(route('checkout.cancel', ['order' => $order->order_no]))
            ->assertOk()
            ->assertSee('Pay now')
            ->assertSee('Put items back in cart')
            ->assertSee('Cancel order');

        // Signed webhook with payment_status = 'unpaid' leaves order unpaid and preserves cart
        $secret = 'whsec_test_hardening';
        config(['services.stripe.webhook_secret' => $secret]);
        $unpaidPayload = json_encode([
            'id' => 'evt_unpaid_1',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => $order->payment->stripe_session_id,
                    'payment_status' => 'unpaid',
                    'metadata' => ['order_id' => (string) $order->id],
                ],
            ],
        ]);
        $ts = time();
        $sig = hash_hmac('sha256', "{$ts}.{$unpaidPayload}", $secret);

        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$ts},v1={$sig}",
            'CONTENT_TYPE' => 'application/json',
        ], $unpaidPayload)->assertOk();

        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame(1, CartItem::query()->where('user_id', $customer->id)->count());

        // Cancel order releases stock, then restore-cart puts items back
        $this->actingAs($customer)
            ->post(route('orders.cancel-unpaid', $order))
            ->assertRedirect(route('customer.orders'));

        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertEquals(0.0, (float) $product->fresh()->reserved_quantity);

        CartItem::query()->where('user_id', $customer->id)->delete();

        $this->actingAs($customer)
            ->post(route('orders.restore-cart', $order))
            ->assertRedirect(route('cart.index'));

        $this->assertSame(2, (int) CartItem::query()->where('user_id', $customer->id)->value('quantity'));
    }

    public function test_expired_stripe_order_cannot_double_sell_stock_and_recovers_when_stock_remains(): void
    {
        $customerA = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $customerB = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $cat = ProductCategory::query()->create(['name' => 'Cattle Feed', 'slug' => 'cattle-feed', 'is_active' => true]);

        $productLimited = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'LATE-01',
            'name' => 'Molasses Lick Block',
            'slug' => 'molasses-lick-block',
            'description' => 'Mineral supplement',
            'unit_of_measure' => '10kg block',
            'price' => 45.00,
            'stock_quantity' => 5,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);

        $addressA = CustomerAddress::query()->create([
            'user_id' => $customerA->id,
            'recipient_name' => 'Buyer A',
            'phone' => '+60 12-100 2000',
            'address_line_1' => 'Lot A',
            'city' => 'Tawau',
            'state' => 'Sabah',
            'postal_code' => '91000',
            'is_default' => true,
        ]);
        $addressB = CustomerAddress::query()->create([
            'user_id' => $customerB->id,
            'recipient_name' => 'Buyer B',
            'phone' => '+60 12-200 3000',
            'address_line_1' => 'Lot B',
            'city' => 'Sandakan',
            'state' => 'Sabah',
            'postal_code' => '90000',
            'is_default' => true,
        ]);

        CartItem::query()->create(['user_id' => $customerA->id, 'product_id' => $productLimited->id, 'quantity' => 5]);
        $orderA = app(OrderService::class)->placeStripeOrder($customerA, $addressA)['order'];

        // Reservation expires and releases stock back to 5 available
        $orderA->update(['reservation_expires_at' => now()->subMinutes(10)]);
        $this->artisan('orders:release-expired-reservations')->assertExitCode(0);
        $this->assertSame('expired', $orderA->fresh()->order_status);

        // Customer B buys all 5 units via COD while A's Stripe page was open
        CartItem::query()->create(['user_id' => $customerB->id, 'product_id' => $productLimited->id, 'quantity' => 5]);
        app(OrderService::class)->placeCodOrder($customerB, $addressB);
        $this->assertEquals(0.0, (float) $productLimited->fresh()->stock_quantity);

        // Late Stripe webhook arrives for A -> must NOT double-sell; must auto-refund & audit log
        app(OrderService::class)->completeStripeOrder($orderA->fresh(), 'pi_late_no_stock');

        $orderA->refresh();
        $this->assertSame('refunded', $orderA->payment_status);
        $this->assertSame('expired', $orderA->order_status);
        $this->assertEquals(0.0, (float) $productLimited->fresh()->stock_quantity);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'order.stripe_late_payment_refunded',
            'auditable_id' => $orderA->id,
        ]);

        // Scenario 2: Stock STILL available on late webhook -> safely commits without double-selling
        $productAvailable = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'LATE-02',
            'name' => 'Napier Silage Pack',
            'slug' => 'napier-silage-pack',
            'description' => '40kg silage',
            'unit_of_measure' => '40kg bag',
            'price' => 30.00,
            'stock_quantity' => 10,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);
        CartItem::query()->where('user_id', $customerA->id)->delete();
        CartItem::query()->create(['user_id' => $customerA->id, 'product_id' => $productAvailable->id, 'quantity' => 4]);
        $orderRecoverable = app(OrderService::class)->placeStripeOrder($customerA, $addressA)['order'];

        $orderRecoverable->update(['reservation_expires_at' => now()->subMinutes(10)]);
        $this->artisan('orders:release-expired-reservations')->assertExitCode(0);

        app(OrderService::class)->completeStripeOrder($orderRecoverable->fresh(), 'pi_late_recovered');

        $this->assertSame('paid', $orderRecoverable->fresh()->payment_status);
        $this->assertSame('confirmed', $orderRecoverable->fresh()->order_status);
        $this->assertEquals(6.0, (float) $productAvailable->fresh()->stock_quantity);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'order.stripe_late_payment_recovered',
            'auditable_id' => $orderRecoverable->id,
        ]);
    }

    public function test_checkout_inline_validation_prefills_phone_clears_city_and_rejects_bad_formats(): void
    {
        $customer = User::factory()->create([
            'role' => User::ROLE_CUSTOMER,
            'phone' => '+60 13-888 7777',
            'is_active' => true,
        ]);
        $cat = ProductCategory::query()->create(['name' => 'Feed', 'slug' => 'feed', 'is_active' => true]);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'VAL-01',
            'name' => 'Palm Kernel Pellet',
            'slug' => 'palm-kernel-pellet',
            'description' => 'Pellet feed',
            'unit_of_measure' => '50kg bag',
            'price' => 40.00,
            'stock_quantity' => 15,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 3,
            'is_active' => true,
        ]);

        CartItem::query()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        Livewire::actingAs($customer)
            ->test(CheckoutPage::class)
            ->assertSet('phone', '+60 13-888 7777')
            ->assertSet('city', '')
            ->set('recipient_name', 'Validation Tester')
            ->set('phone', 'abc')
            ->set('address_line_1', 'Jalan Tun Razak')
            ->set('city', 'Kota Kinabalu')
            ->set('state', 'Sabah')
            ->set('postal_code', 'hello')
            ->call('placeOrder')
            ->assertHasErrors(['phone', 'postal_code'])
            ->assertDispatched('checkout-validation-failed')
            ->assertSee('Please review the highlighted checkout issues:');
    }

    public function test_cart_and_product_detail_clamp_overstock_quantities_and_show_inline_notice(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $cat = ProductCategory::query()->create(['name' => 'Fertilizers', 'slug' => 'fertilizers', 'is_active' => true]);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'CLAMP-35',
            'name' => 'Estate Compost 50kg',
            'slug' => 'estate-compost-50kg',
            'description' => 'Compost bag',
            'unit_of_measure' => '50kg bag',
            'price' => 30.00,
            'stock_quantity' => 35,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        // ProductDetail clamps typed quantity above max stock to 35 and sets notice
        Livewire::actingAs($customer)
            ->test(ProductDetail::class, ['slug' => $product->slug])
            ->set('quantity', 90)
            ->assertSet('quantity', 35)
            ->assertSee('Adjusted to 35 50kg bags (maximum stock available).');

        $cartItem = CartItem::query()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        // ShoppingCart clamps 90 -> 35, updates RM 1,050.00 subtotal, syncs DOM, and displays inline item notice
        Livewire::actingAs($customer)
            ->test(ShoppingCart::class)
            ->call('updateQuantity', $cartItem->id, 90)
            ->assertDispatched('sync-cart-qty', id: $cartItem->id, qty: 35)
            ->assertSee('Adjusted to 35 50kg bags (maximum stock available).')
            ->assertSee('RM 1,050.00');

        $this->assertSame(35, $cartItem->fresh()->quantity);
    }

    public function test_bilingual_and_category_aware_catalog_search_and_zero_result_shortcuts(): void
    {
        $fertCat = ProductCategory::query()->create(['name' => 'Organic Fertilizers', 'slug' => 'organic-fertilizers', 'is_active' => true]);
        $feedCat = ProductCategory::query()->create(['name' => 'Animal Feed & Silage', 'slug' => 'animal-feed-silage', 'is_active' => true]);
        $beefCat = ProductCategory::query()->create(['name' => 'Beef Cuts', 'slug' => 'beef-cuts', 'is_active' => true]);

        Product::query()->create([
            'product_category_id' => $fertCat->id,
            'sku' => 'ORG-50',
            'name' => 'Sawit Bio-Compost',
            'slug' => 'sawit-bio-compost',
            'description' => 'Palm biomass blend for plantation soil',
            'unit_of_measure' => '50kg bag',
            'price' => 38.00,
            'stock_quantity' => 40,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        Product::query()->create([
            'product_category_id' => $feedCat->id,
            'sku' => 'PKC-50',
            'name' => 'Palm Kernel Cake Pellet',
            'slug' => 'palm-kernel-cake-pellet',
            'description' => 'High energy cattle nutrition',
            'unit_of_measure' => '50kg bag',
            'price' => 52.00,
            'stock_quantity' => 25,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        Product::query()->create([
            'product_category_id' => $beefCat->id,
            'sku' => 'TND-1KG',
            'name' => 'Grass-Fed Tenderloin',
            'slug' => 'grass-fed-tenderloin',
            'description' => 'Halal vacuum-packed cut',
            'unit_of_measure' => '1kg pack',
            'price' => 88.00,
            'stock_quantity' => 12,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 3,
            'is_active' => true,
        ]);

        // Category name matching, bilingual synonyms, and "50 kg" space normalization
        Livewire::test(ProductCatalog::class)
            ->set('search', 'fertilizer')
            ->assertSee('Sawit Bio-Compost')
            ->assertDontSee('Grass-Fed Tenderloin')
            ->set('search', 'animal feed')
            ->assertSee('Palm Kernel Cake Pellet')
            ->assertDontSee('Grass-Fed Tenderloin')
            ->set('search', '50 kg')
            ->assertSee('Sawit Bio-Compost')
            ->assertSee('Palm Kernel Cake Pellet')
            ->set('search', 'baja')
            ->assertSee('Sawit Bio-Compost')
            ->set('search', 'daging')
            ->assertSee('Grass-Fed Tenderloin')
            ->set('search', 'nonexistentxyz999')
            ->assertSee('No products match')
            ->assertSee('nonexistentxyz999')
            ->assertSee('Organic Fertilizers')
            ->assertSee('Clear search');
    }

    public function test_live_cattle_portal_excludes_calves_and_supports_customer_quote_accept_decline_and_ownership(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $otherUser = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $unit = OperatingUnit::query()->create([
            'code' => 'FL-KIN',
            'name' => 'Kinabatangan Feedlot',
            'type' => 'feedlot',
            'is_active' => true,
        ]);

        // Young calf & underweight yearling MUST NOT be listed on market portal
        Cattle::query()->create([
            'tag_number' => 'SK-CALF-001',
            'operating_unit_id' => $unit->id,
            'breed' => 'Brahman',
            'coat_color' => 'Light Grey',
            'gender' => 'male',
            'category' => 'calf',
            'current_weight_kg' => 32.00,
            'status' => 'active',
            'acquisition_type' => 'born',
            'acquisition_date' => now()->subMonths(1),
            'created_by' => $customer->id,
        ]);

        Cattle::query()->create([
            'tag_number' => 'SK-LIGHT-002',
            'operating_unit_id' => $unit->id,
            'breed' => 'Kedah-Kelantan',
            'coat_color' => 'Brown',
            'gender' => 'female',
            'category' => 'heifer',
            'current_weight_kg' => 120.00,
            'status' => 'active',
            'acquisition_type' => 'purchased',
            'acquisition_date' => now()->subMonths(4),
            'created_by' => $customer->id,
        ]);

        $marketSteer = Cattle::query()->create([
            'tag_number' => 'SK-MKT-003',
            'operating_unit_id' => $unit->id,
            'breed' => 'Brahman Cross',
            'coat_color' => 'White',
            'gender' => 'male',
            'category' => 'steer',
            'current_weight_kg' => 440.00,
            'status' => 'active',
            'acquisition_type' => 'purchased',
            'acquisition_date' => now()->subMonths(12),
            'created_by' => $customer->id,
        ]);

        $quotedReq = LiveCattleRequest::query()->create([
            'request_no' => 'LCR-2026-0901',
            'user_id' => $customer->id,
            'cattle_id' => $marketSteer->id,
            'requested_category' => 'steer',
            'quantity' => 1,
            'status' => 'quoted',
            'quoted_price' => 6400.00,
        ]);

        $declineTarget = LiveCattleRequest::query()->create([
            'request_no' => 'LCR-2026-0902',
            'user_id' => $customer->id,
            'requested_category' => 'bull',
            'quantity' => 2,
            'status' => 'quoted',
            'quoted_price' => 14200.00,
        ]);

        Livewire::actingAs($customer)
            ->test(LiveCattlePortal::class)
            ->assertSee('SK-MKT-003')
            ->assertDontSee('SK-CALF-001')
            ->assertDontSee('SK-LIGHT-002')
            ->assertSee('Accept Quote')
            ->assertSee('Decline')
            ->call('acceptQuote', $quotedReq->id)
            ->assertSee('Quote for LCR-2026-0901 accepted')
            ->call('declineQuote', $declineTarget->id)
            ->assertSee('Quote for LCR-2026-0902 declined')
            ->set('requested_category', 'steer')
            ->set('quantity', 2)
            ->call('submitRequest')
            ->assertSet('submittedSummary', '2x Steer')
            ->assertSee('Submit Another Request');

        $this->assertSame('approved', $quotedReq->fresh()->status);
        $this->assertSame('rejected', $declineTarget->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'live_cattle_request.quote_accepted', 'auditable_id' => $quotedReq->id]);

        // Non-owner cannot accept or decline someone else's quote
        $anotherQuoted = LiveCattleRequest::query()->create([
            'request_no' => 'LCR-2026-0999',
            'user_id' => $customer->id,
            'requested_category' => 'cow',
            'quantity' => 1,
            'status' => 'quoted',
            'quoted_price' => 5200.00,
        ]);

        $this->expectException(ModelNotFoundException::class);
        Livewire::actingAs($otherUser)
            ->test(LiveCattlePortal::class)
            ->call('acceptQuote', $anotherQuoted->id);
    }

    public function test_my_orders_pay_now_and_cancel_actions_work_end_to_end(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $cat = ProductCategory::query()->create(['name' => 'Supplements', 'slug' => 'supplements', 'is_active' => true]);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'SUP-10',
            'name' => 'Mineral Brick',
            'slug' => 'mineral-brick',
            'description' => 'Salt lick',
            'unit_of_measure' => '10kg block',
            'price' => 35.00,
            'stock_quantity' => 10,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);
        $address = CustomerAddress::query()->create([
            'user_id' => $customer->id,
            'recipient_name' => 'Orders Tester',
            'phone' => '+60 12-444 5555',
            'address_line_1' => 'Lot 7',
            'city' => 'Beaufort',
            'state' => 'Sabah',
            'postal_code' => '89800',
            'is_default' => true,
        ]);

        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 2]);
        $order = app(OrderService::class)->placeStripeOrder($customer, $address)['order'];

        Livewire::actingAs($customer)
            ->test(MyOrders::class)
            ->assertSee('Pay now')
            ->assertSee('Cancel order')
            ->call('viewOrder', $order->id)
            ->assertSee('Delivery Address')
            ->call('cancelOrder', $order->id)
            ->assertSee('Put items back in cart');

        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertEquals(0.0, (float) $product->fresh()->reserved_quantity);
    }
}
