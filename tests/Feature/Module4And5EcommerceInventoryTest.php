<?php

namespace Tests\Feature;

use App\Livewire\Logistics\LiveCattleRequestManager;
use App\Livewire\Storefront\LiveCattlePortal;
use App\Livewire\Storefront\ProductCatalog;
use App\Livewire\Storefront\ShoppingCart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\LiveCattleRequest;
use App\Models\OperatingUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class Module4And5EcommerceInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_browsing_filtering_and_adding_to_cart(): void
    {
        $cat1 = ProductCategory::query()->create(['name' => 'Animal Feed', 'slug' => 'animal-feed', 'is_active' => true]);
        $cat2 = ProductCategory::query()->create(['name' => 'Processed Beef', 'slug' => 'processed-beef', 'is_active' => true]);

        $feed = Product::query()->create([
            'product_category_id' => $cat1->id,
            'sku' => 'FEED-01',
            'name' => 'Palm Kernel Pellets',
            'slug' => 'palm-kernel-pellets',
            'description' => 'Feedlot pellets',
            'unit_of_measure' => '50kg bag',
            'price' => 68.00,
            'stock_quantity' => 100,
            'low_stock_threshold' => 20,
            'is_feed_item' => true,
            'is_active' => true,
        ]);

        Product::query()->create([
            'product_category_id' => $cat2->id,
            'sku' => 'BEEF-01',
            'name' => 'Prime Tenderloin',
            'slug' => 'prime-tenderloin',
            'description' => 'Chilled beef',
            'unit_of_measure' => 'kg',
            'price' => 48.00,
            'stock_quantity' => 30,
            'low_stock_threshold' => 10,
            'is_feed_item' => false,
            'is_active' => true,
        ]);

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        Livewire::actingAs($customer)
            ->test(ProductCatalog::class)
            ->set('category', 'animal-feed')
            ->assertSee('Palm Kernel Pellets')
            ->assertDontSee('Prime Tenderloin')
            ->call('addToCart', $feed->id)
            ->assertDispatched('cart-updated');

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'product_id' => $feed->id,
            'quantity' => 1,
        ]);
    }

    public function test_coupon_validation_in_shopping_cart(): void
    {
        $cat = ProductCategory::query()->create(['name' => 'Animal Feed', 'slug' => 'animal-feed', 'is_active' => true]);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'FEED-02',
            'name' => 'Silage Bale',
            'slug' => 'silage-bale',
            'description' => 'Silage',
            'unit_of_measure' => 'bale',
            'price' => 40.00,
            'stock_quantity' => 50,
            'low_stock_threshold' => 10,
            'is_active' => true,
        ]);

        Coupon::query()->create([
            'code' => 'MIN100',
            'discount_type' => 'fixed',
            'discount_value' => 20.00,
            'min_order_amount' => 100.00,
            'is_active' => true,
        ]);

        Coupon::query()->create([
            'code' => 'EXPIRED',
            'discount_type' => 'percentage',
            'discount_value' => 15.00,
            'min_order_amount' => 0,
            'expires_at' => now()->subDay(),
            'is_active' => true,
        ]);

        Coupon::query()->create([
            'code' => 'SAVE10',
            'discount_type' => 'percentage',
            'discount_value' => 10.00,
            'min_order_amount' => 0,
            'is_active' => true,
        ]);

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 2]); // RM 80

        // Below minimum spend
        Livewire::actingAs($customer)
            ->test(ShoppingCart::class)
            ->set('couponCode', 'MIN100')
            ->call('applyCoupon')
            ->assertSet('appliedCouponId', null);

        // Expired coupon
        Livewire::actingAs($customer)
            ->test(ShoppingCart::class)
            ->set('couponCode', 'EXPIRED')
            ->call('applyCoupon')
            ->assertSet('appliedCouponId', null);

        // Valid coupon
        Livewire::actingAs($customer)
            ->test(ShoppingCart::class)
            ->set('couponCode', 'SAVE10')
            ->call('applyCoupon')
            ->assertSet('couponError', null);
    }

    public function test_atomic_feeding_vs_inventory_sync_and_low_stock_alert(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $unit = OperatingUnit::query()->create(['name' => 'SK Feedlot', 'code' => 'SKFL', 'type' => 'feedlot', 'is_active' => true]);
        $cat = ProductCategory::query()->create(['name' => 'Animal Feed', 'slug' => 'animal-feed', 'is_active' => true]);

        $napier = Product::query()->create([
            'product_category_id' => $cat->id,
            'operating_unit_id' => $unit->id,
            'sku' => 'FEED-NAP',
            'name' => 'Napier Grass',
            'slug' => 'napier-grass',
            'description' => 'Fresh Napier',
            'unit_of_measure' => 'bag',
            'price' => 28.00,
            'stock_quantity' => 60,
            'low_stock_threshold' => 50,
            'is_feed_item' => true,
            'is_active' => true,
        ]);

        $inventory = app(InventoryService::class);
        $inventory->recordFarmFeeding([
            'operating_unit_id' => $unit->id,
            'product_id' => $napier->id,
            'feeding_date' => '2026-11-26',
            'quantity_consumed' => 20,
            'cattle_headcount' => 50,
            'pasture_or_pen' => 'Pen 1',
            'remarks' => 'Morning feed',
        ], $staff);

        $napier->refresh();
        $this->assertSame(40.0, (float) $napier->stock_quantity);
        $this->assertTrue($napier->isLowStock());
        $this->assertCount(1, $inventory->lowStockProducts());

        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $napier->id,
            'movement_type' => 'farm_feed_consumption',
            'quantity_change' => -20.00,
            'balance_after' => 40.00,
        ]);

        // Block deduction exceeding available stock
        $this->expectException(InvalidArgumentException::class);
        $inventory->recordFarmFeeding([
            'operating_unit_id' => $unit->id,
            'product_id' => $napier->id,
            'feeding_date' => '2026-11-26',
            'quantity_consumed' => 100,
            'cattle_headcount' => 50,
            'pasture_or_pen' => null,
            'remarks' => null,
        ], $staff);
    }

    public function test_live_cattle_request_submission_and_staff_review(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);

        Livewire::actingAs($customer)
            ->test(LiveCattlePortal::class)
            ->set('requested_category', 'steer')
            ->set('quantity', 3)
            ->set('customer_notes', 'Need 3 healthy steers')
            ->call('submitRequest')
            ->assertHasNoErrors();

        $req = LiveCattleRequest::query()->firstOrFail();
        $this->assertSame('pending', $req->status);
        $this->assertSame(3, $req->quantity);

        Livewire::actingAs($staff)
            ->test(LiveCattleRequestManager::class)
            ->call('openReviewModal', $req->id)
            ->set('quoted_price', '13500.00')
            ->set('status', 'quoted')
            ->set('admin_notes', 'Ready for inspection at SK Feedlot')
            ->call('saveReview')
            ->assertHasNoErrors();

        $req->refresh();
        $this->assertSame('quoted', $req->status);
        $this->assertSame('13500.00', (string) $req->quoted_price);
        $this->assertSame($staff->id, $req->reviewed_by);
    }
}
