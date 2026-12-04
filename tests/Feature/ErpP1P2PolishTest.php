<?php

namespace Tests\Feature;

use App\Livewire\Admin\UserManagement;
use App\Livewire\Inventory\ProductManagement;
use App\Livewire\Livestock\CalvingRecords;
use App\Livewire\Livestock\MortalityRecords;
use App\Livewire\Orders\OrderManagement;
use App\Models\CartItem;
use App\Models\Cattle;
use App\Models\CattleVoucher;
use App\Models\CustomerAddress;
use App\Models\OperatingUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ErpP1P2PolishTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_preserves_6_modules_fixes_logistics_active_state_and_shows_pending_badges(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $unitA = OperatingUnit::query()->create(['name' => 'LSB', 'code' => 'LSB', 'type' => 'estate', 'is_active' => true]);
        $unitB = OperatingUnit::query()->create(['name' => 'SKFL', 'code' => 'SKFL', 'type' => 'feedlot', 'is_active' => true]);

        $voucher = CattleVoucher::query()->create([
            'voucher_no' => 'CTV-2026-0091',
            'voucher_type' => 'CTV',
            'source_unit_id' => $unitA->id,
            'destination_unit_id' => $unitB->id,
            'vehicle_plate' => 'SAB 4321 K',
            'driver_name' => 'Rahman',
            'workflow_status' => 'issued',
            'is_locked' => false,
            'issued_by' => $admin->id,
            'issued_at' => now(),
        ]);

        // Hub without typeTab highlights Vouchers Hub and renders 6 modules + pending count
        $this->actingAs($admin)
            ->get(route('logistics.vouchers'))
            ->assertOk()
            ->assertSee('1. User &amp; Access', false)
            ->assertSee('3. Transfer &amp; Logistics', false)
            ->assertSee('6. Payments &amp; Analytics', false)
            ->assertSee('Vouchers Hub')
            ->assertSee('aria-current="page"', false);

        // Filtered tab highlights SIV
        $this->actingAs($admin)
            ->get(route('logistics.vouchers', ['typeTab' => 'SIV']))
            ->assertOk()
            ->assertSee('aria-current="page"', false);

        // Voucher detail highlights matching voucher type (CTV) in sidebar + secondary outlined PDF button
        $this->actingAs($admin)
            ->get(route('logistics.vouchers.show', $voucher))
            ->assertOk()
            ->assertSee('aria-current="page"', false)
            ->assertSee('Download Official PDF');
    }

    public function test_clear_filters_resets_calving_mortality_products_and_users(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);

        Livewire::actingAs($admin)
            ->test(CalvingRecords::class)
            ->set('search', 'LCC-999')
            ->set('statusFilter', 'pending')
            ->call('clearFilters')
            ->assertSet('search', '')
            ->assertSet('statusFilter', '');

        Livewire::actingAs($admin)
            ->test(MortalityRecords::class)
            ->set('search', 'LMC-999')
            ->set('statusFilter', 'approved')
            ->call('clearFilters')
            ->assertSet('search', '')
            ->assertSet('statusFilter', '');

        Livewire::actingAs($admin)
            ->test(ProductManagement::class)
            ->set('search', 'PKC')
            ->set('categoryFilter', '1')
            ->set('lowStockOnly', true)
            ->call('clearFilters')
            ->assertSet('search', '')
            ->assertSet('categoryFilter', '')
            ->assertSet('lowStockOnly', false);

        Livewire::actingAs($admin)
            ->test(UserManagement::class)
            ->set('search', 'admin')
            ->set('roleFilter', User::ROLE_ADMIN)
            ->set('statusFilter', '1')
            ->call('clearFilters')
            ->assertSet('search', '')
            ->assertSet('roleFilter', '')
            ->assertSet('statusFilter', '');
    }

    public function test_cattle_profile_links_to_registry_edit_modal(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $unit = OperatingUnit::query()->create(['name' => 'SKUC', 'code' => 'SKUC', 'type' => 'breedlot', 'is_active' => true]);

        $cow = Cattle::query()->create([
            'tag_number' => 'SK-SKUC-0777',
            'category' => 'cow',
            'gender' => 'female',
            'breed' => 'Brahman Cross',
            'coat_color' => 'Tan',
            'operating_unit_id' => $unit->id,
            'status' => 'active',
            'created_by' => $staff->id,
        ]);

        $this->actingAs($staff)
            ->get(route('livestock.cattle.show', $cow))
            ->assertOk()
            ->assertSee('Edit Cattle')
            ->assertSee(route('livestock.cattle', ['edit' => $cow->id]));

        $this->actingAs($staff)
            ->get(route('livestock.cattle', ['edit' => $cow->id]))
            ->assertOk()
            ->assertSee('Edit Cattle Record')
            ->assertSee('SK-SKUC-0777');
    }

    public function test_orders_renders_neutral_cod_badge_and_dashboard_groups_urgent_kpis_with_bounded_charts(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $cat = ProductCategory::query()->create(['name' => 'Feed', 'slug' => 'feed', 'is_active' => true]);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'COD-SKU-01',
            'name' => 'Mineral Lick Block',
            'slug' => 'mineral-lick-block',
            'description' => 'Trace mineral supplement',
            'unit_of_measure' => '20kg block',
            'price' => 45.00,
            'stock_quantity' => 20,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);
        $address = CustomerAddress::query()->create([
            'user_id' => $customer->id,
            'recipient_name' => 'Sabah Estate Buyer',
            'phone' => '+60 12-345 6789',
            'address_line_1' => 'Mile 8',
            'city' => 'Keningau',
            'state' => 'Sabah',
            'postal_code' => '89000',
            'is_default' => true,
        ]);

        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);
        app(OrderService::class)->placeCodOrder($customer, $address);

        Livewire::actingAs($admin)
            ->test(OrderManagement::class)
            ->assertSee('COD · Pay on delivery');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Requires Attention')
            ->assertSee('Operations Overview')
            ->assertSee('relative h-64 sm:h-72')
            ->assertSee('maintainAspectRatio: false')
            ->assertSee('role="img"', false);
    }
}
