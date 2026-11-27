<?php

namespace Tests\Feature;

use App\Livewire\Storefront\CheckoutPage;
use App\Livewire\Storefront\LiveCattlePortal;
use App\Livewire\Storefront\ProductCatalog;
use App\Livewire\Storefront\ShoppingCart;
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
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StorefrontCritiqueFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_saves_and_uses_inline_address_even_when_returning_customer_has_saved_address(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $cat = ProductCategory::query()->create(['name' => 'Animal Feed', 'slug' => 'animal-feed', 'is_active' => true]);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'FEED-CHK-01',
            'name' => 'Commercial Feed Bag',
            'slug' => 'commercial-feed-bag',
            'description' => 'Bulk feed bag',
            'unit_of_measure' => '50kg bag',
            'price' => 50.00,
            'stock_quantity' => 30,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $oldAddress = CustomerAddress::query()->create([
            'user_id' => $customer->id,
            'recipient_name' => 'Old Recipient',
            'phone' => '+60 11-111 1111',
            'address_line_1' => 'Old Estate Lot 1',
            'city' => 'Tawau',
            'state' => 'Sabah',
            'postal_code' => '91000',
            'is_default' => true,
        ]);

        CartItem::query()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        Livewire::actingAs($customer)
            ->test(CheckoutPage::class)
            ->assertSet('selectedAddressId', $oldAddress->id)
            ->set('showInlineAddressForm', true)
            ->set('recipient_name', 'New Estate Receiver')
            ->set('phone', '+60 12-999 8888')
            ->set('address_line_1', 'Block B, Ladang Baharu')
            ->set('city', 'Sandakan')
            ->set('state', 'Sabah')
            ->set('postal_code', '90000')
            ->set('payment_method', 'cod')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::query()->where('user_id', $customer->id)->firstOrFail();

        $this->assertSame('New Estate Receiver', $order->shipping_address_snapshot['recipient_name']);
        $this->assertSame('Block B, Ladang Baharu', $order->shipping_address_snapshot['address_line_1']);
        $this->assertSame('Sandakan', $order->shipping_address_snapshot['city']);
        $this->assertDatabaseHas('customer_addresses', [
            'user_id' => $customer->id,
            'recipient_name' => 'New Estate Receiver',
            'address_line_1' => 'Block B, Ladang Baharu',
        ]);
    }

    public function test_intended_auth_flows_preserve_destination_and_render_context_banners(): void
    {
        $creator = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $unit = OperatingUnit::query()->create([
            'name' => 'SK Feedlot',
            'code' => 'SKFL',
            'type' => 'feedlot',
            'is_active' => true,
        ]);

        $cattle = Cattle::query()->create([
            'tag_number' => 'SK-INTENT-01',
            'operating_unit_id' => $unit->id,
            'category' => 'bull',
            'breed' => 'Nelore',
            'coat_color' => 'White',
            'gender' => 'male',
            'status' => 'active',
            'created_by' => $creator->id,
        ]);

        $this->withSession(['intended_cattle_id' => $cattle->id])
            ->get(route('login', ['intended' => 'live-cattle']))
            ->assertOk()
            ->assertSee('Log in to submit your Live Cattle Purchase Request for SK-INTENT-01.');

        $this->get(route('register', ['intended' => 'checkout']))
            ->assertOk()
            ->assertSee('Create an account to complete checkout. Your shopping cart items are saved.');

        $response = $this->post(route('register.store'), [
            'name' => 'Sabah Buyer',
            'email' => 'sabah.buyer@ialep.test',
            'phone' => '+60 13-123 4567',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect(route('checkout.index'));
    }

    public function test_live_cattle_portal_locks_quantity_when_specific_animal_selected_and_paginates_search(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $unit = OperatingUnit::query()->create([
            'name' => 'SKUC Breedlot',
            'code' => 'SKUC',
            'type' => 'breedlot',
            'is_active' => true,
        ]);

        $cattleList = [];
        for ($i = 1; $i <= 12; $i++) {
            $cattleList[] = Cattle::query()->create([
                'tag_number' => sprintf('SK-PAG-%04d', $i),
                'operating_unit_id' => $unit->id,
                'category' => 'steer',
                'breed' => $i === 12 ? 'Brahman Special' : 'Kedah-Kelantan',
                'coat_color' => 'Brown',
                'gender' => 'male',
                'status' => 'active',
                'created_by' => $customer->id,
            ]);
        }

        $targetAnimal = $cattleList[0];

        Livewire::actingAs($customer)
            ->test(LiveCattlePortal::class)
            ->assertSee('SK-PAG-0001')
            ->assertDontSee('SK-PAG-0012')
            ->set('search', 'Brahman Special')
            ->assertSee('SK-PAG-0012')
            ->set('search', '')
            ->call('selectAnimal', $targetAnimal->id, $targetAnimal->category)
            ->assertSet('quantity', 1)
            ->set('quantity', 5)
            ->call('submitRequest')
            ->assertHasErrors(['quantity'])
            ->call('clearAnimalSelection')
            ->set('quantity', 4)
            ->call('submitRequest')
            ->assertHasNoErrors();

        $req = LiveCattleRequest::query()->firstOrFail();
        $this->assertNull($req->cattle_id);
        $this->assertSame(4, $req->quantity);
    }

    public function test_catalog_bulk_add_cart_zero_guard_coupon_notice_and_checkout_success_recap(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $cat = ProductCategory::query()->create(['name' => 'Commercial Fertilizers', 'slug' => 'commercial-fertilizers', 'is_active' => true]);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'FERT-50-TEST',
            'name' => 'Bio-Palm Compost',
            'slug' => 'bio-palm-compost',
            'description' => 'Organic estate fertilizer',
            'unit_of_measure' => '50kg bag',
            'price' => 45.00,
            'stock_quantity' => 50,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 10,
            'is_active' => true,
        ]);

        Coupon::query()->create([
            'code' => 'BULK150',
            'discount_type' => 'fixed',
            'discount_value' => 15.00,
            'min_order_amount' => 150.00,
            'is_active' => true,
        ]);

        Livewire::actingAs($customer)
            ->test(ProductCatalog::class)
            ->call('addToCart', $product->id, 4)
            ->assertDispatched('catalog-toast')
            ->assertSee('In cart: 4');

        $cartItem = CartItem::query()->where('user_id', $customer->id)->firstOrFail();
        $this->assertSame(4, $cartItem->quantity);

        Livewire::actingAs($customer)
            ->test(ShoppingCart::class)
            ->set('couponCode', 'BULK150')
            ->call('applyCoupon')
            ->assertSet('couponError', null)
            ->call('updateQuantity', $cartItem->id, 0)
            ->assertSee('Minimum quantity is 1')
            ->call('updateQuantity', $cartItem->id, 2)
            ->assertSee('Coupon BULK150 was removed');

        $address = CustomerAddress::query()->create([
            'user_id' => $customer->id,
            'recipient_name' => 'Recap Buyer',
            'phone' => '+60 14-555 0000',
            'address_line_1' => 'Lot 99, Jalan Kuhara',
            'city' => 'Tawau',
            'state' => 'Sabah',
            'postal_code' => '91000',
            'is_default' => true,
        ]);

        $order = app(OrderService::class)->placeCodOrder($customer, $address);

        $this->actingAs($customer)
            ->get(route('checkout.success', ['order' => $order->order_no]))
            ->assertOk()
            ->assertSee($order->order_no)
            ->assertSee('Bio-Palm Compost')
            ->assertSee('RM 90.00')
            ->assertSee('Download Receipt PDF');
    }
}
