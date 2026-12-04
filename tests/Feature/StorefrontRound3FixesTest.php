<?php

namespace Tests\Feature;

use App\Livewire\Customer\AddressBook;
use App\Livewire\Storefront\CheckoutPage;
use App\Livewire\Storefront\LiveCattlePortal;
use App\Livewire\Storefront\ProductCatalog;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StorefrontRound3FixesTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(array $overrides = []): Product
    {
        $category = ProductCategory::query()->firstOrCreate(
            ['slug' => 'animal-feed'],
            ['name' => 'Animal Feed', 'is_active' => true]
        );

        return Product::query()->create(array_merge([
            'product_category_id' => $category->id,
            'sku' => 'R3-' . uniqid(),
            'name' => 'Round 3 Test Feed',
            'slug' => 'round-3-test-' . uniqid(),
            'description' => 'Sabah estate feed',
            'unit_of_measure' => '50kg bag',
            'net_weight_kg' => 50,
            'storage_type' => 'ambient',
            'price' => 50.00,
            'stock_quantity' => 10,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ], $overrides));
    }

    public function test_authenticated_customer_visiting_login_or_register_redirects_to_orders_and_not_dashboard(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);

        $this->actingAs($customer)->get('/login')->assertRedirect(route('customer.orders'));
        $this->actingAs($customer)->get('/register')->assertRedirect(route('customer.orders'));
        $this->actingAs($customer)->followingRedirects()->get('/login')->assertOk();

        $this->actingAs($staff)->get('/login')->assertRedirect(route('dashboard'));
    }

    public function test_catalog_add_to_cart_returns_bool_handles_inactive_product_and_tracks_remaining_addable(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $product = $this->makeProduct(['stock_quantity' => 5]);
        $inactive = $this->makeProduct(['sku' => 'R3-INACTIVE', 'is_active' => false]);

        $component = Livewire::actingAs($customer)->test(ProductCatalog::class);

        $component->call('addToCart', $product->id, 3)
            ->assertReturned(true)
            ->assertDispatched('catalog-toast', type: 'success');

        $component->call('addToCart', $product->id, 4)
            ->assertReturned(false)
            ->assertDispatched('catalog-toast', type: 'error');

        $component->call('addToCart', $inactive->id, 1)
            ->assertReturned(false)
            ->assertDispatched('catalog-toast', type: 'error', message: 'This product is no longer available in the catalog.');

        $component->call('addToCart', $product->id, 2)
            ->assertReturned(true);

        $this->actingAs($customer)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('data-remaining="0"', false)
            ->assertSee('Max in cart');
    }

    public function test_checkout_supports_inline_coupon_malaysian_state_validation_and_keeps_inline_form_on_stock_failure(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $product = $this->makeProduct(['price' => 100.00, 'stock_quantity' => 5]);

        Coupon::query()->create([
            'code' => 'SAWIT10',
            'discount_type' => 'percentage',
            'discount_value' => 10.00,
            'min_order_amount' => 0,
            'is_active' => true,
        ]);

        CartItem::query()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        // Inline coupon + friendly validation copy + invalid non-Malaysian state rejection
        $checkout = Livewire::actingAs($customer)
            ->test(CheckoutPage::class)
            ->assertSee('Have a coupon?')
            ->set('couponCode', 'sawit10')
            ->call('applyCoupon')
            ->assertHasNoErrors()
            ->assertSee('Coupon SAWIT10 applied.')
            ->assertSee('- RM 20.00')
            ->assertSee('RM 180.00')
            ->set('recipient_name', 'Inline User')
            ->set('phone', '+60 12-345 6789')
            ->set('address_line_1', '')
            ->set('city', 'Tawau')
            ->set('state', 'Narnia')
            ->set('postal_code', '91000')
            ->call('placeOrder')
            ->assertHasErrors(['address_line_1', 'state'])
            ->assertSee('Enter your street, estate, or lot address.')
            ->assertSee('Select a valid Malaysian state from the list.')
            ->assertDontSee('The address line 1 field is required.');

        // Simulate stock dropping below cart quantity before downstream placeOrder completes
        $product->update(['stock_quantity' => 1]);

        $checkout
            ->set('address_line_1', 'Lot 99, Jalan Kuhara')
            ->set('state', 'Sabah')
            ->set('payment_method', 'cod')
            ->call('placeOrder')
            ->assertSet('showInlineAddressForm', true)
            ->assertSet('address_line_1', 'Lot 99, Jalan Kuhara');

        $this->assertDatabaseMissing('customer_addresses', [
            'user_id' => $customer->id,
            'address_line_1' => 'Lot 99, Jalan Kuhara',
        ]);
    }

    public function test_address_book_live_cattle_account_tabs_expired_order_note_error_nav_and_logo(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        // AddressBook state validation
        Livewire::actingAs($customer)
            ->test(AddressBook::class)
            ->call('openCreateModal')
            ->set('recipient_name', 'Sabah Buyer')
            ->set('phone', '+60 13-555 6666')
            ->set('address_line_1', 'Mile 4, Jalan Apas')
            ->set('postal_code', '91000')
            ->set('city', 'Tawau')
            ->set('state', 'InvalidState')
            ->call('saveAddress')
            ->assertHasErrors(['state']);

        // LiveCattlePortal >= 2 days rule & updated helper hint
        Livewire::actingAs($customer)
            ->test(LiveCattlePortal::class)
            ->assertSee('Target pickup/delivery date (allow at least 2 working days for quote review)')
            ->set('requested_category', 'steer')
            ->set('quantity', 2)
            ->set('preferred_delivery_date', now()->format('Y-m-d'))
            ->call('submitRequest')
            ->assertHasErrors(['preferred_delivery_date']);

        // Account tabs on Profile, Address Book & My Orders + expired hold note
        $address = CustomerAddress::query()->create([
            'user_id' => $customer->id,
            'recipient_name' => 'Sabah Buyer',
            'phone' => '+60 13-555 6666',
            'address_line_1' => 'Mile 4, Jalan Apas',
            'city' => 'Tawau',
            'state' => 'Sabah',
            'postal_code' => '91000',
            'is_default' => true,
        ]);

        Order::query()->create([
            'order_no' => 'ORD-R3-EXP',
            'user_id' => $customer->id,
            'shipping_address_snapshot' => $address->toArray(),
            'subtotal' => 50.00,
            'discount_amount' => 0,
            'total_amount' => 50.00,
            'payment_method' => 'stripe',
            'payment_status' => 'unpaid',
            'order_status' => 'expired',
            'reservation_expires_at' => now()->subMinutes(10),
        ]);

        $this->actingAs($customer)->get(route('customer.orders'))
            ->assertOk()
            ->assertSee('5-minute payment hold elapsed; stock released')
            ->assertSee('Address Book')
            ->assertSee('Profile')
            ->assertDontSee('dark:bg-white/95');

        $this->actingAs($customer)->get(route('addresses.index'))
            ->assertOk()
            ->assertSee('My Orders')
            ->assertSee('Profile');

        $this->actingAs($customer)->get(route('profile'))
            ->assertOk()
            ->assertSee('My Orders')
            ->assertSee('Address Book');

        // Error 404 navigation links & transparent Dark Mode logo
        $this->get('/non-existent-round3-page')
            ->assertNotFound()
            ->assertSee('Catalog')
            ->assertSee('Live Cattle Request')
            ->assertDontSee('dark:bg-white/95');
    }

    public function test_product_detail_respects_existing_cart_quantity_for_remaining_addable_stock_and_tenderloin_asset_exists(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $product = $this->makeProduct(['stock_quantity' => 5]);

        CartItem::query()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        // 5 in stock - 3 in cart = 2 remaining addable; +5 shortcut hidden, +10 hidden, In cart badge visible
        $this->actingAs($customer)
            ->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('In cart: 3')
            ->assertSee('2 more available to add')
            ->assertSee('data-remaining="2"', false)
            ->assertSee('wire:key="detail-btn-add"', false)
            ->assertDontSee('Add 5 to quantity');

        // Fill remaining 2 units -> 5 of 5 in cart -> disabled Max in cart
        CartItem::query()
            ->where('user_id', $customer->id)
            ->where('product_id', $product->id)
            ->update(['quantity' => 5]);

        $this->actingAs($customer)
            ->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('In cart: 5')
            ->assertSee('data-remaining="0"', false)
            ->assertSee('wire:key="detail-btn-max"', false)
            ->assertSee('Max in cart');

        // Catalog card uses distinct wire:key branches so disabled survives morphing
        $this->actingAs($customer)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertSee("wire:key=\"btn-max-{$product->id}\"", false);

        // Tenderloin filename corrected cleanly
        $this->assertFileExists(public_path('images/products/beef-tenderloin.webp'));
        $this->assertFileDoesNotExist(public_path('images/products/beed-tenderloin.webp'));
    }
}
