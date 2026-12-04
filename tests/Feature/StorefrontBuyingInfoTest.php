<?php

namespace Tests\Feature;

use App\Livewire\Admin\GeneralSettings;
use App\Livewire\Inventory\ProductManagement;
use App\Livewire\Storefront\CheckoutPage;
use App\Livewire\Storefront\LiveCattlePortal;
use App\Livewire\Storefront\ProductCatalog;
use App\Livewire\Storefront\ProductDetail;
use App\Livewire\Storefront\ShoppingCart;
use App\Models\CartItem;
use App\Models\Cattle;
use App\Models\GeneralSetting;
use App\Models\OperatingUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class StorefrontBuyingInfoTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(array $overrides = []): Product
    {
        $category = ProductCategory::query()->firstOrCreate(
            ['slug' => 'animal-feed'],
            ['name' => 'Animal Feed', 'is_active' => true]
        );
        $sku = $overrides['sku'] ?? 'FEED-' . Str::upper(Str::random(6));

        return Product::query()->create(array_merge([
            'product_category_id' => $category->id,
            'sku' => $sku,
            'name' => "Product {$sku}",
            'slug' => Str::slug($sku),
            'description' => 'Estate product',
            'unit_of_measure' => '50kg bag',
            'net_weight_kg' => 50,
            'price' => 28.00,
            'stock_quantity' => 100,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 10,
            'is_active' => true,
        ], $overrides));
    }

    public function test_price_per_kg_pack_and_stock_labels(): void
    {
        $bag = $this->makeProduct();
        $this->assertSame(0.56, $bag->price_per_kg);
        $this->assertSame('50kg bag', $bag->pack_label);
        $this->assertSame('100 in stock', $bag->stock_label);

        $pack = $this->makeProduct(['unit_of_measure' => 'pack', 'net_weight_kg' => 2.5, 'price' => 72, 'stock_quantity' => 8]);
        $this->assertSame('2.5 kg pack', $pack->pack_label);
        $this->assertSame('Low stock: 8 left', $pack->stock_label);

        $loose = $this->makeProduct(['unit_of_measure' => 'kg', 'net_weight_kg' => 1, 'price' => 48, 'stock_quantity' => 92.9]);
        $this->assertSame('kg', $loose->pack_label);
        $this->assertSame('92 kg in stock', $loose->stock_label);

        $unknown = $this->makeProduct(['unit_of_measure' => 'pack', 'net_weight_kg' => null, 'stock_quantity' => 0]);
        $this->assertNull($unknown->price_per_kg);
        $this->assertSame('pack', $unknown->pack_label);
        $this->assertSame('Out of stock', $unknown->stock_label);

        $this->assertSame('1,250 kg', Product::formatWeight(1250));
        $this->assertSame('0.125 kg', Product::formatWeight(0.125));
        $this->assertSame('100 kg', Product::formatWeight(100));
    }

    public function test_catalog_sorts_by_price_per_kg_with_unknown_weights_last(): void
    {
        $this->makeProduct(['sku' => 'DEAR-PER-KG', 'price' => 32, 'net_weight_kg' => 10]);
        $this->makeProduct(['sku' => 'NO-WEIGHT', 'price' => 1, 'net_weight_kg' => null, 'unit_of_measure' => 'pack']);
        $this->makeProduct(['sku' => 'CHEAP-PER-KG', 'price' => 68, 'net_weight_kg' => 100]);

        $this->get(route('catalog.index', ['sort' => 'per_kg_asc']))
            ->assertOk()
            ->assertSeeInOrder(['CHEAP-PER-KG', 'RM 0.68/kg', 'DEAR-PER-KG', 'RM 3.20/kg', 'NO-WEIGHT']);
    }

    public function test_product_image_url_resolves_static_and_uploaded_assets_and_renders_clean_frames(): void
    {
        $plain = $this->makeProduct(['sku' => 'PLAIN-1', 'image_path' => null]);
        $this->assertNull($plain->image_url);

        $missing = $this->makeProduct(['sku' => 'MISS-1', 'image_path' => 'products/does-not-exist.webp']);
        $this->assertNull($missing->image_url);

        $staticFeed = $this->makeProduct([
            'sku' => 'SEED-NAP',
            'name' => 'Napier Grass Chopped (50kg)',
            'image_path' => 'images/products/napier-grass.webp',
        ]);
        $chilledCut = $this->makeProduct([
            'sku' => 'SEED-BEEF',
            'name' => 'Sabah Ribeye Steak Cut (1kg)',
            'storage_type' => 'chilled',
            'unit_of_measure' => 'kg',
            'net_weight_kg' => 1,
            'image_path' => 'images/products/beef-ribeye.webp',
        ]);

        $this->assertSame(asset('images/products/napier-grass.webp'), $staticFeed->image_url);

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('skfpsb-logo.png.png')
            ->assertSee('images/products/napier-grass.webp')
            ->assertSee('0-4 °C Chilled')
            ->assertSee('50kg Bag')
            ->assertSee('View details')
            ->assertDontSee('products/does-not-exist.webp');

        $this->get(route('catalog.show', $chilledCut->slug))
            ->assertOk()
            ->assertSee('images/products/beef-ribeye.webp')
            ->assertSee('aspect-[4/3]');

        Storage::fake('public');
        $uploadedFile = UploadedFile::fake()->image('uploaded-test.jpg', 400, 300);
        $storedPath = $uploadedFile->store('products', 'public');
        $uploaded = $this->makeProduct(['sku' => 'UP-01', 'image_path' => $storedPath]);
        $this->assertSame(asset('storage/' . $storedPath), $uploaded->image_url);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        Livewire::actingAs($admin)
            ->test(ProductManagement::class)
            ->call('openEditProduct', $staticFeed->id)
            ->call('removeUploadedImage')
            ->call('saveProduct')
            ->assertHasNoErrors();

        $staticFeed->refresh();
        $this->assertNull($staticFeed->image_path);
        $this->assertFileExists(public_path('images/products/napier-grass.webp'));
    }

    public function test_catalog_and_product_page_confirm_with_one_toast_and_explain_stock_limits(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $product = $this->makeProduct(['stock_quantity' => 10, 'low_stock_threshold' => 1]);

        Livewire::actingAs($customer)->test(ProductCatalog::class)
            ->call('addToCart', $product->id, 6)
            ->assertDispatched('catalog-toast', type: 'success')
            ->call('addToCart', $product->id, 6)
            ->assertDispatched('catalog-toast', type: 'error', message: $product->stockLimitMessage(6));

        $this->assertFalse(session()->has('status'));
        $this->assertStringContainsString('You can add up to 4 more', $product->stockLimitMessage(6));

        Livewire::actingAs($customer)->test(ProductDetail::class, ['slug' => $product->slug])
            ->set('quantity', 4)
            ->call('addToCart')
            ->assertHasNoErrors()
            ->assertDispatched('catalog-toast', type: 'success')
            ->assertSet('quantity', 1)
            ->call('addToCart')
            ->assertHasErrors('quantity')
            ->assertSee('Your cart already has all 10 in stock');

        $this->assertSame(10, (int) CartItem::query()->where('user_id', $customer->id)->sum('quantity'));
    }

    public function test_product_page_states_storage_weight_and_delivery_without_inventing_them(): void
    {
        $frozen = $this->makeProduct(['storage_type' => 'frozen']);
        $bare = $this->makeProduct(['net_weight_kg' => null, 'unit_of_measure' => 'pack']);

        $this->get(route('catalog.show', $frozen->slug))
            ->assertOk()
            ->assertSee('Keep frozen')
            ->assertSee('RM 0.56/kg')
            ->assertSee('No delivery fee is added at checkout.');

        $this->get(route('catalog.show', $bare->slug))
            ->assertOk()
            ->assertSee('Not listed')
            ->assertDontSee('cold-chain')
            ->assertDontSee('Keep frozen');
    }

    public function test_admin_delivery_terms_and_contacts_reach_the_storefront(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $product = $this->makeProduct();
        $noWeight = $this->makeProduct(['net_weight_kg' => null, 'unit_of_measure' => 'pack']);
        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 3]);

        $this->get(route('login'))->assertDontSee('tel:', false)->assertDontSee('Trouble logging in?');

        Livewire::actingAs($admin)->test(GeneralSettings::class)
            ->assertSet('company_phone', '')
            ->call('saveSettings')
            ->assertHasNoErrors()
            ->set('company_phone', '+60 89-123 456')
            ->set('company_email', 'not-an-email')
            ->call('saveSettings')
            ->assertHasErrors('company_email')
            ->set('company_email', 'orders@ialep.test')
            ->set('delivery_note', 'Free within Tawau. Other areas are quoted by phone.')
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertSame('Free within Tawau. Other areas are quoted by phone.', GeneralSetting::deliveryNote());

        Livewire::actingAs($customer)->test(ShoppingCart::class)
            ->assertSee('Free within Tawau.')
            ->assertSee('150 kg')
            ->assertSee('tel:+6089123456', false)
            ->assertDontSee('SAWIT10');

        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $noWeight->id, 'quantity' => 1]);

        Livewire::actingAs($customer)->test(CheckoutPage::class)
            ->assertSee('Free within Tawau.')
            ->assertSee('150 kg, plus 1 product with no listed weight');

        auth()->logout();
        $this->get(route('login'))
            ->assertSee('Trouble logging in?')
            ->assertSee('mailto:orders@ialep.test', false);
    }

    public function test_staff_can_save_weight_and_storage_and_leave_them_blank(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $product = $this->makeProduct();

        Livewire::actingAs($staff)->test(ProductManagement::class)
            ->call('openEditProduct', $product->id)
            ->assertSet('net_weight_kg', '50')
            ->set('net_weight_kg', '25.5')
            ->set('storage_type', 'ambient')
            ->call('saveProduct')
            ->assertHasNoErrors();

        $product->refresh();
        $this->assertSame('25.500', $product->net_weight_kg);
        $this->assertSame('ambient', $product->storage_type);

        Livewire::actingAs($staff)->test(ProductManagement::class)
            ->call('openEditProduct', $product->id)
            ->set('net_weight_kg', '0')
            ->set('storage_type', 'lukewarm')
            ->call('saveProduct')
            ->assertHasErrors(['net_weight_kg', 'storage_type'])
            ->set('net_weight_kg', '')
            ->set('storage_type', '')
            ->call('saveProduct')
            ->assertHasNoErrors();

        $product->refresh();
        $this->assertNull($product->net_weight_kg);
        $this->assertNull($product->storage_type);
    }

    public function test_migrations_backfill_only_stated_facts_and_clear_the_placeholder_phone(): void
    {
        $stated = $this->makeProduct(['sku' => 'BEEF-A', 'name' => 'Brisket Pack (2kg)', 'description' => 'Frozen brisket.', 'unit_of_measure' => 'pack']);
        $loose = $this->makeProduct(['sku' => 'BEEF-B', 'name' => 'Loose Beef', 'description' => 'Chilled cut.', 'unit_of_measure' => 'kg']);
        $silent = $this->makeProduct(['sku' => 'PALM-PKE-1T', 'name' => 'Oil Cake (Pack)', 'description' => 'For industrial buyers.', 'unit_of_measure' => 'pack']);

        $migration = require database_path('migrations/2026_12_04_000001_add_weight_and_storage_to_products_table.php');
        $migration->down();
        $migration->up();

        $this->assertEquals([2, 'frozen'], [(float) $stated->fresh()->net_weight_kg, $stated->fresh()->storage_type]);
        $this->assertEquals([1, 'chilled'], [(float) $loose->fresh()->net_weight_kg, $loose->fresh()->storage_type]);
        $this->assertNull($silent->fresh()->net_weight_kg);
        $this->assertNull($silent->fresh()->storage_type);

        $phoneMigration = require database_path('migrations/2026_12_04_000002_clear_placeholder_company_phone.php');

        GeneralSetting::setValue('company_phone', '+60 88-000 000', 'company');
        $phoneMigration->up();
        $this->assertSame('', GeneralSetting::supportPhone());

        GeneralSetting::setValue('company_phone', '+60 89-123 456', 'company');
        $phoneMigration->up();
        $this->assertSame('+60 89-123 456', GeneralSetting::supportPhone());
    }

    public function test_guest_cart_follows_the_customer_through_login_and_register(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true, 'password' => 'password']);
        $shared = $this->makeProduct(['stock_quantity' => 10]);
        $guestOnly = $this->makeProduct();
        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $shared->id, 'quantity' => 7]);

        $guestSession = Str::random(40);
        $otherGuest = Str::random(40);
        CartItem::query()->create(['session_id' => $guestSession, 'product_id' => $shared->id, 'quantity' => 6]);
        CartItem::query()->create(['session_id' => $guestSession, 'product_id' => $guestOnly->id, 'quantity' => 2]);
        CartItem::query()->create(['session_id' => $otherGuest, 'product_id' => $guestOnly->id, 'quantity' => 9]);

        $this->withCookie(config('session.cookie'), $guestSession)
            ->post(route('login.store'), ['email' => $customer->email, 'password' => 'password'])
            ->assertRedirect();

        $this->assertAuthenticatedAs($customer);
        $cart = CartItem::query()->where('user_id', $customer->id)->pluck('quantity', 'product_id')->all();
        $this->assertEquals([$shared->id => 10, $guestOnly->id => 2], $cart);
        $this->assertSame(0, CartItem::query()->where('session_id', $guestSession)->count());
        $this->assertSame(1, CartItem::query()->where('session_id', $otherGuest)->count());

        auth()->logout();

        $this->withCookie(config('session.cookie'), $otherGuest)
            ->post(route('register.store'), [
                'name' => 'New Buyer',
                'email' => 'new.buyer@ialep.test',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertRedirect();

        $newBuyer = User::query()->where('email', 'new.buyer@ialep.test')->firstOrFail();
        $this->assertSame(9, (int) CartItem::query()->where('user_id', $newBuyer->id)->sum('quantity'));
    }

    public function test_login_only_says_the_cart_is_saved_when_it_has_items(): void
    {
        $this->get(route('login', ['intended' => 'checkout']))
            ->assertSee('Log in to continue to checkout.')
            ->assertDontSee('items are saved');

        $guestSession = Str::random(40);
        CartItem::query()->create(['session_id' => $guestSession, 'product_id' => $this->makeProduct()->id, 'quantity' => 1]);

        $this->withCookie(config('session.cookie'), $guestSession)
            ->get(route('login', ['intended' => 'checkout']))
            ->assertSee('Your shopping cart items are saved.');
    }

    public function test_live_cattle_shows_sex_and_age(): void
    {
        $this->travelTo('2026-12-04');
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $unit = OperatingUnit::query()->create(['name' => 'Test Feedlot', 'code' => 'TFL', 'type' => 'feedlot', 'is_active' => true]);
        $base = ['operating_unit_id' => $unit->id, 'breed' => 'Brahman', 'coat_color' => 'Grey', 'status' => 'active', 'created_by' => $staff->id];

        Cattle::query()->create([...$base, 'tag_number' => 'SK-AGE-1', 'category' => 'steer', 'gender' => 'male', 'date_of_birth' => '2024-08-01']);
        Cattle::query()->create([...$base, 'tag_number' => 'SK-AGE-2', 'category' => 'cow', 'gender' => 'female', 'date_of_birth' => null]);

        $this->assertSame('2 yr 4 mo', Cattle::query()->where('tag_number', 'SK-AGE-1')->first()->age_label);

        Livewire::test(LiveCattlePortal::class)
            ->assertSee('Male, 2 yr 4 mo')
            ->assertSee('Female, age not recorded');

        $this->get(route('home'))->assertSee(route('live-cattle.request', ['unitFilter' => $unit->id]), false);
    }
}
