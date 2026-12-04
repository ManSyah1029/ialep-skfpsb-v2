<?php

namespace Tests\Feature;

use App\Livewire\Customer\AddressBook;
use App\Livewire\Customer\MyOrders;
use App\Livewire\Storefront\CartBadge;
use App\Livewire\Storefront\CheckoutPage;
use App\Livewire\Storefront\LiveCattlePortal;
use App\Livewire\Storefront\ProductCatalog;
use App\Livewire\Storefront\ProductDetail;
use App\Models\CartItem;
use App\Models\Cattle;
use App\Models\Coupon;
use App\Models\CustomerAddress;
use App\Models\GeneralSetting;
use App\Models\LiveCattleRequest;
use App\Models\OperatingUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StorefrontP2PolishTest extends TestCase
{
    use RefreshDatabase;

    public function test_my_orders_displays_reconciled_discount_breakdown_and_neutral_cod_badge(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $cat = ProductCategory::query()->create(['name' => 'Animal Feed', 'slug' => 'animal-feed', 'is_active' => true]);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'DISC-50',
            'name' => 'Palm Kernel Pellet (50kg)',
            'slug' => 'palm-kernel-pellet-50kg',
            'description' => '16% crude protein finishing ration.',
            'unit_of_measure' => '50kg bag',
            'net_weight_kg' => 50,
            'price' => 100.00,
            'stock_quantity' => 30,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $coupon = Coupon::query()->create([
            'code' => 'SAWIT10',
            'discount_type' => 'percentage',
            'discount_value' => 10.00,
            'min_order_amount' => 0,
            'is_active' => true,
        ]);

        $address = CustomerAddress::query()->create([
            'user_id' => $customer->id,
            'recipient_name' => 'Math Buyer',
            'phone' => '+60 12-777 8899',
            'address_line_1' => 'Lot 8, Jalan Apas',
            'city' => 'Tawau',
            'state' => 'Sabah',
            'postal_code' => '91000',
            'is_default' => true,
        ]);

        // Order 1: COD order (unpaid -> neutral "Pay on delivery" badge)
        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);
        $codOrder = app(OrderService::class)->placeCodOrder($customer, $address);

        // Order 2: Stripe discounted order (RM 400.00 - RM 40.00 = RM 360.00)
        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 4]);
        $stripeOrder = app(OrderService::class)->placeStripeOrder($customer, $address, $coupon)['order'];

        Livewire::actingAs($customer)
            ->test(MyOrders::class)
            ->assertSee('Pay on delivery')
            ->assertSee('Payment: Unpaid')
            ->assertSee('Palm Kernel Pellet (50kg)')
            ->assertSee('RM 400.00')
            ->assertSee('RM 40.00')
            ->assertSee('RM 360.00')
            ->call('viewOrder', $stripeOrder->id)
            ->assertSee('Discount (SAWIT10)')
            ->assertSee('- RM 40.00')
            ->assertSee('Subtotal');

        $this->assertSame('unpaid', $codOrder->fresh()->payment_status);
    }

    public function test_price_per_kg_hidden_for_one_kg_items_and_shown_for_multi_kg_packs(): void
    {
        $cat = ProductCategory::query()->create(['name' => 'Processed Beef', 'slug' => 'processed-beef', 'is_active' => true]);

        $oneKg = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'RBY-1KG',
            'name' => 'Ribeye Steak Cut (1kg)',
            'slug' => 'ribeye-steak-cut-1kg',
            'description' => '0-4 C chilled ribeye cut.',
            'unit_of_measure' => 'kg',
            'net_weight_kg' => 1,
            'storage_type' => 'chilled',
            'price' => 64.00,
            'stock_quantity' => 20,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $twoKg = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'BRS-2KG',
            'name' => 'Beef Brisket Pack (2kg)',
            'slug' => 'beef-brisket-pack-2kg',
            'description' => '-18 C frozen brisket pack.',
            'unit_of_measure' => 'pack',
            'net_weight_kg' => 2,
            'storage_type' => 'frozen',
            'price' => 72.00,
            'stock_quantity' => 20,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $this->assertFalse($oneKg->show_price_per_kg);
        $this->assertTrue($twoKg->show_price_per_kg);

        Livewire::test(ProductDetail::class, ['slug' => $oneKg->slug])
            ->assertSee('RM 64.00')
            ->assertDontSee('RM 64.00/kg');

        Livewire::test(ProductDetail::class, ['slug' => $twoKg->slug])
            ->assertSee('RM 72.00')
            ->assertSee('RM 36.00/kg');
    }

    public function test_catalog_removes_unverified_halal_claim_and_highlights_live_cattle(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $unit = OperatingUnit::query()->create(['code' => 'FL-P2', 'name' => 'P2 Feedlot', 'type' => 'feedlot', 'is_active' => true]);

        Cattle::query()->create([
            'tag_number' => 'SK-P2-101',
            'operating_unit_id' => $unit->id,
            'breed' => 'Brahman',
            'coat_color' => 'Grey',
            'gender' => 'male',
            'category' => 'bull',
            'current_weight_kg' => 520.00,
            'status' => 'active',
            'created_by' => $staff->id,
        ]);

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertDontSee('halal-certified', false)
            ->assertSee('1 head market-ready')
            ->assertSee('Browse Live Cattle');
    }

    public function test_dynamic_general_settings_support_and_policy_reach_storefront_footer_and_checkout(): void
    {
        GeneralSetting::setValue('delivery_coverage', 'Tawau, Sandakan, Lahad Datu, and Kota Kinabalu.', 'storefront');
        GeneralSetting::setValue('operating_hours', 'Mon-Fri, 08:00-17:00 MYT', 'storefront');
        GeneralSetting::setValue('delivery_lead_time', '2-4 working days across Sabah.', 'storefront');
        GeneralSetting::setValue('return_policy_summary', 'Report damaged goods within 24 hours.', 'storefront');

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $cat = ProductCategory::query()->create(['name' => 'Feed', 'slug' => 'feed', 'is_active' => true]);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'POL-01',
            'name' => 'Forage Sack',
            'slug' => 'forage-sack',
            'description' => 'Estate forage.',
            'unit_of_measure' => '50kg bag',
            'price' => 30.00,
            'stock_quantity' => 10,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);
        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('2-4 working days across Sabah.')
            ->assertSee('Report damaged goods within 24 hours.')
            ->assertSee('Mon-Fri, 08:00-17:00 MYT')
            ->assertSee('Tawau, Sandakan, Lahad Datu, and Kota Kinabalu.');
    }

    public function test_cart_badge_accessible_label_and_plain_customer_404_page(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $cat = ProductCategory::query()->create(['name' => 'Feed', 'slug' => 'feed', 'is_active' => true]);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'BADGE-01',
            'name' => 'Salt Lick',
            'slug' => 'salt-lick',
            'description' => 'Salt block.',
            'unit_of_measure' => '10kg block',
            'price' => 25.00,
            'stock_quantity' => 10,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);
        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 3]);

        Livewire::actingAs($customer)
            ->test(CartBadge::class)
            ->assertSee('Shopping cart, 3 items');

        $this->get('/nonexistent-storefront-route-check')
            ->assertNotFound()
            ->assertSee('Back to Catalog')
            ->assertSee('Browse Live Cattle')
            ->assertDontSee('product slug')
            ->assertDontSee('cattle record');
    }

    public function test_live_cattle_locks_category_to_selected_animal_shows_lineage_opens_quote_modal_and_cancels_pending(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $otherUser = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $unit = OperatingUnit::query()->create(['code' => 'SK-R2', 'name' => 'Kinabatangan Estate', 'type' => 'feedlot', 'is_active' => true]);

        $sire = Cattle::query()->create([
            'tag_number' => 'SK-SIRE-01',
            'operating_unit_id' => $unit->id,
            'breed' => 'Brahman',
            'coat_color' => 'Grey',
            'gender' => 'male',
            'category' => 'bull',
            'current_weight_kg' => 560.00,
            'status' => 'active',
            'created_by' => $customer->id,
        ]);

        $steer = Cattle::query()->create([
            'tag_number' => 'SK-STEER-02',
            'operating_unit_id' => $unit->id,
            'breed' => 'Brahman Cross',
            'coat_color' => 'Brown',
            'gender' => 'male',
            'category' => 'steer',
            'sire_id' => $sire->id,
            'current_weight_kg' => 390.00,
            'status' => 'active',
            'created_by' => $customer->id,
        ]);

        // Select steer SK-STEER-02, tamper requested_category to 'cow' -> server must force 'steer'
        Livewire::actingAs($customer)
            ->test(LiveCattlePortal::class)
            ->assertSee('Foundation stock')
            ->assertSee('Sire: SK-SIRE-01')
            ->call('selectAnimal', $steer->id, 'steer')
            ->set('requested_category', 'cow')
            ->set('quantity', 1)
            ->call('submitRequest')
            ->assertHasNoErrors();

        $created = LiveCattleRequest::query()->where('cattle_id', $steer->id)->firstOrFail();
        $this->assertSame('steer', $created->requested_category);
        $this->assertSame('pending', $created->status);

        // Owner can cancel pending request; other user cannot
        try {
            Livewire::actingAs($otherUser)
                ->test(LiveCattlePortal::class)
                ->call('cancelRequest', $created->id);
            $this->fail('Expected ModelNotFoundException for non-owner cancel.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            // expected
        }

        Livewire::actingAs($customer)
            ->test(LiveCattlePortal::class)
            ->assertSee('Cancel Request')
            ->call('cancelRequest', $created->id)
            ->assertSee("Request {$created->request_no} cancelled");

        $this->assertSame('cancelled', $created->fresh()->status);

        // Quoted request uses confirmation modal instead of window.confirm()
        $quoted = LiveCattleRequest::query()->create([
            'request_no' => 'LCR-2026-0888',
            'user_id' => $customer->id,
            'cattle_id' => $sire->id,
            'requested_category' => 'bull',
            'quantity' => 1,
            'quoted_price' => 6950.00,
            'status' => 'quoted',
        ]);

        Livewire::actingAs($customer)
            ->test(LiveCattlePortal::class)
            ->call('openAcceptQuoteModal', $quoted->id)
            ->assertSet('confirmingQuoteId', $quoted->id)
            ->assertSee('Confirm & Accept Quote')
            ->assertSee('Cattle Transfer Voucher (CTV) & Sales Issue Voucher (SIV)')
            ->call('confirmAcceptQuote')
            ->assertSet('confirmingQuoteId', null);

        $this->assertSame('approved', $quoted->fresh()->status);
    }

    public function test_address_book_enforces_malaysian_phone_and_postcode_rules(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        Livewire::actingAs($customer)
            ->test(AddressBook::class)
            ->call('openCreateModal')
            ->set('recipient_name', 'Address Tester')
            ->set('phone', 'abc')
            ->set('address_line_1', 'Lot 15, Jalan Utara')
            ->set('postal_code', 'hello')
            ->set('city', 'Sandakan')
            ->set('state', 'Sabah')
            ->call('saveAddress')
            ->assertHasErrors(['phone', 'postal_code'])
            ->set('phone', '+60 13-888 9999')
            ->set('postal_code', '90000')
            ->call('saveAddress')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('customer_addresses', [
            'user_id' => $customer->id,
            'phone' => '+60 13-888 9999',
            'postal_code' => '90000',
        ]);
    }

    public function test_expired_unpaid_stripe_order_collapses_badges_maps_labels_and_blocks_receipt_pdf(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $cat = ProductCategory::query()->create(['name' => 'Feed', 'slug' => 'feed', 'is_active' => true]);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'EXP-01',
            'name' => 'Expired Test Sack',
            'slug' => 'expired-test-sack',
            'description' => 'Estate sack',
            'unit_of_measure' => '50kg bag',
            'price' => 50.00,
            'stock_quantity' => 10,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);
        $address = CustomerAddress::query()->create([
            'user_id' => $customer->id,
            'recipient_name' => 'Expired Buyer',
            'phone' => '+60 12-345 6789',
            'address_line_1' => 'Lot 9',
            'city' => 'Tawau',
            'state' => 'Sabah',
            'postal_code' => '91000',
            'is_default' => true,
        ]);

        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);
        $order = app(OrderService::class)->placeStripeOrder($customer, $address)['order'];
        $order->update(['reservation_expires_at' => now()->subMinutes(10)]);
        $this->artisan('orders:release-expired-reservations')->assertExitCode(0);

        Livewire::actingAs($customer)
            ->test(MyOrders::class)
            ->assertSee('Card / Apple Pay / GrabPay')
            ->assertSee('Expired')
            ->assertDontSee('Payment: Unpaid')
            ->assertDontSee('Pending Payment')
            ->assertDontSee('Hold: Expired')
            ->assertDontSee('Receipt PDF');

        $this->actingAs($customer)
            ->get(route('orders.receipt.pdf', $order))
            ->assertForbidden();
    }
}
