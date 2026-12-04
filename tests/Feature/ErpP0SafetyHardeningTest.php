<?php

namespace Tests\Feature;

use App\Livewire\Admin\UserManagement;
use App\Livewire\Inventory\FeedingInventorySync;
use App\Livewire\Livestock\CattleRegistry;
use App\Livewire\Livestock\MortalityRecords;
use App\Livewire\Orders\OrderManagement;
use App\Livewire\Orders\UnpaidPayments;
use App\Models\CartItem;
use App\Models\Cattle;
use App\Models\Coupon;
use App\Models\CustomerAddress;
use App\Models\OperatingUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ErpP0SafetyHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cannot_demote_or_deactivate_own_account_in_user_management(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
        $staff = User::factory()->create([
            'role' => User::ROLE_STAFF,
            'is_active' => true,
        ]);

        // Admin cannot demote self to staff or customer
        Livewire::actingAs($admin)
            ->test(UserManagement::class)
            ->call('openEditModal', $admin->id)
            ->set('role', User::ROLE_STAFF)
            ->call('saveUser')
            ->assertHasErrors(['role']);

        $this->assertSame(User::ROLE_ADMIN, $admin->fresh()->role);

        // Admin cannot deactivate own account via edit modal
        Livewire::actingAs($admin)
            ->test(UserManagement::class)
            ->call('openEditModal', $admin->id)
            ->set('role', User::ROLE_ADMIN)
            ->set('is_active', false)
            ->call('saveUser')
            ->assertHasErrors(['is_active']);

        $this->assertTrue($admin->fresh()->is_active);

        // Admin CAN still edit another user's role cleanly
        Livewire::actingAs($admin)
            ->test(UserManagement::class)
            ->call('openEditModal', $staff->id)
            ->set('role', User::ROLE_CUSTOMER)
            ->call('saveUser')
            ->assertHasNoErrors();

        $this->assertSame(User::ROLE_CUSTOMER, $staff->fresh()->role);
    }

    public function test_cattle_registry_blocks_manual_statutory_exit_statuses(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $unit = OperatingUnit::query()->create(['name' => 'LSB', 'code' => 'LSB', 'type' => 'estate', 'is_active' => true]);

        $cow = Cattle::query()->create([
            'tag_number' => 'SK-LSB-0200',
            'category' => 'cow',
            'gender' => 'female',
            'breed' => 'Kedah-Kelantan (KK)',
            'coat_color' => 'Brown',
            'operating_unit_id' => $unit->id,
            'status' => 'active',
            'created_by' => $staff->id,
        ]);

        foreach (['deceased', 'sold', 'transferred'] as $blockedStatus) {
            Livewire::actingAs($staff)
                ->test(CattleRegistry::class)
                ->call('openEditModal', $cow->id)
                ->set('status', $blockedStatus)
                ->call('saveCattle')
                ->assertHasErrors(['status']);

            $this->assertSame('active', $cow->fresh()->status);
        }

        // Non-status updates still succeed cleanly
        Livewire::actingAs($staff)
            ->test(CattleRegistry::class)
            ->call('openEditModal', $cow->id)
            ->set('current_weight_kg', '345.50')
            ->set('remarks', 'Weighed at crush')
            ->call('saveCattle')
            ->assertHasNoErrors();

        $this->assertSame('345.50', $cow->fresh()->current_weight_kg);
        $this->assertSame('active', $cow->fresh()->status);
    }

    public function test_order_management_renders_detail_drawer_guards_fulfillment_and_unpaid_rows_have_actions(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $cat = ProductCategory::query()->create(['name' => 'Feed', 'slug' => 'feed', 'is_active' => true]);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'ORD-SKU-01',
            'name' => 'Silage Forage Bale',
            'slug' => 'silage-forage-bale',
            'description' => 'Estate forage bale',
            'unit_of_measure' => '40kg bale',
            'price' => 60.00,
            'stock_quantity' => 30,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $address = CustomerAddress::query()->create([
            'user_id' => $customer->id,
            'recipient_name' => 'Encik Musa',
            'phone' => '+60 13-555 0101',
            'address_line_1' => 'Lot 7, Jalan Sandakan',
            'city' => 'Sandakan',
            'state' => 'Sabah',
            'postal_code' => '90000',
            'is_default' => true,
        ]);

        $coupon = Coupon::query()->create([
            'code' => 'SABAH10',
            'discount_type' => 'fixed',
            'discount_value' => 10.00,
            'min_order_amount' => 50.00,
            'is_active' => true,
        ]);

        $service = app(OrderService::class);

        // COD order with coupon
        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 2]);
        $codOrder = $service->placeCodOrder($customer, $address, $coupon, 'Drop at gate B');

        // Open Detail Drawer directly and via ?order= query string
        Livewire::actingAs($admin)
            ->test(OrderManagement::class)
            ->call('openDetailDrawer', $codOrder->id)
            ->assertSee('Order Detail Ledger')
            ->assertSee('Encik Musa')
            ->assertSee('Lot 7, Jalan Sandakan')
            ->assertSee('Silage Forage Bale')
            ->assertSee('ORD-SKU-01')
            ->assertSee('SABAH10')
            ->assertSee('Drop at gate B')
            ->assertSee('Start Processing');

        $this->actingAs($admin)
            ->get(route('orders.index', ['order' => $codOrder->id]))
            ->assertOk()
            ->assertSee('Order Detail Ledger')
            ->assertSee($codOrder->order_no)
            ->assertSee('Encik Musa');

        // Confirmed COD advances cleanly via promptFulfillmentStep + confirmFulfillmentStep
        Livewire::actingAs($admin)
            ->test(OrderManagement::class)
            ->call('promptFulfillmentStep', $codOrder->id, 'processing')
            ->assertSet('confirmFulfillmentOrderId', $codOrder->id)
            ->assertSet('confirmFulfillmentStatus', 'processing')
            ->call('confirmFulfillmentStep')
            ->assertHasNoErrors();

        $this->assertSame('processing', $codOrder->fresh()->order_status);

        // Unpaid Stripe order cannot be pushed into processing
        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);
        $unpaidStripe = $service->placeStripeOrder($customer, $address)['order'];

        Livewire::actingAs($admin)
            ->test(OrderManagement::class)
            ->call('updateFulfillment', $unpaidStripe->id, 'processing')
            ->assertHasErrors(['fulfillment'])
            ->assertSet('fulfillmentErrorOrderId', $unpaidStripe->id);

        $this->assertSame('pending_payment', $unpaidStripe->fresh()->order_status);

        // Expired Stripe order setup for UnpaidPayments per-row actions
        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);
        $expiredStripe = $service->placeStripeOrder($customer, $address)['order'];
        $expiredStripe->update(['reservation_expires_at' => now()->subMinutes(10)]);

        $unpaidComponent = Livewire::actingAs($admin)
            ->test(UnpaidPayments::class)
            ->assertSee(route('orders.index', ['order' => $codOrder->id]))
            ->assertSee('Mark COD Paid')
            ->assertSee('Release Hold');

        // Refuses to release unexpired Stripe hold
        $unpaidComponent->call('releaseHold', $unpaidStripe->id);
        $this->assertSame('unpaid', $unpaidStripe->fresh()->payment_status);

        // Releases expired Stripe hold cleanly
        $unpaidComponent->call('releaseHold', $expiredStripe->id);
        $this->assertSame('expired', $expiredStripe->fresh()->payment_status);

        // Marks COD order paid directly from UnpaidPayments
        $unpaidComponent->call('markCodPaid', $codOrder->id);
        $this->assertSame('paid', $codOrder->fresh()->payment_status);
    }

    public function test_feeding_inventory_sync_refreshes_preview_map_after_consecutive_submissions(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $unit = OperatingUnit::query()->create(['name' => 'SKFL', 'code' => 'SKFL', 'type' => 'feedlot', 'is_active' => true]);
        $cat = ProductCategory::query()->create(['name' => 'Animal Feed', 'slug' => 'animal-feed', 'is_active' => true]);

        $feed = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'FEED-SYNC-01',
            'name' => 'Napier Silage Pack',
            'slug' => 'napier-silage-pack',
            'description' => 'Feedlot roughage',
            'unit_of_measure' => '50kg pack',
            'price' => 35.00,
            'stock_quantity' => 25,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
            'is_feed_item' => true,
            'is_active' => true,
        ]);

        $component = Livewire::actingAs($staff)
            ->test(FeedingInventorySync::class)
            ->set('operating_unit_id', $unit->id)
            ->set('product_id', $feed->id);

        $this->assertSame(25.0, (float) $component->get("feedPreviewMap.{$feed->id}.avail"));

        // First pen feeding (10 units) -> remaining must update immediately to 15.0
        $component->set('quantity_consumed', '10')
            ->set('cattle_headcount', '20')
            ->set('pasture_or_pen', 'Pen A1')
            ->call('recordFeeding')
            ->assertHasNoErrors();

        $this->assertSame(15.0, (float) $component->get("feedPreviewMap.{$feed->id}.avail"));

        // Second pen feeding (5 units) -> remaining must update immediately to 10.0
        $component->set('quantity_consumed', '5')
            ->set('cattle_headcount', '12')
            ->set('pasture_or_pen', 'Pen A2')
            ->call('recordFeeding')
            ->assertHasNoErrors();

        $this->assertSame(10.0, (float) $component->get("feedPreviewMap.{$feed->id}.avail"));
        $this->assertSame('10.00', $feed->fresh()->stock_quantity);
    }

    public function test_mortality_records_defaults_organs_empty_filters_by_unit_and_shows_tag_on_confirmation(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $unitA = OperatingUnit::query()->create(['name' => 'Unit Alpha', 'code' => 'UA', 'type' => 'estate', 'is_active' => true]);
        $unitB = OperatingUnit::query()->create(['name' => 'Unit Beta', 'code' => 'UB', 'type' => 'feedlot', 'is_active' => true]);

        $animalA = Cattle::query()->create([
            'tag_number' => 'SK-UA-001', 'category' => 'steer', 'gender' => 'male',
            'breed' => 'KK', 'coat_color' => 'Brown', 'operating_unit_id' => $unitA->id,
            'status' => 'active', 'created_by' => $staff->id,
        ]);
        $animalB = Cattle::query()->create([
            'tag_number' => 'SK-UB-002', 'category' => 'cow', 'gender' => 'female',
            'breed' => 'KK', 'coat_color' => 'Black', 'operating_unit_id' => $unitB->id,
            'status' => 'active', 'created_by' => $staff->id,
        ]);

        $component = Livewire::actingAs($staff)
            ->test(MortalityRecords::class)
            ->call('openCreateModal')
            ->set('operating_unit_id', $unitA->id);

        // All 7 organs initialize empty rather than pre-filled 'Normal'
        $logs = $component->get('organ_inspection_logs');
        foreach (array_keys(\App\Models\MortalityRecord::ORGANS) as $key) {
            $this->assertSame('', $logs[$key]);
        }

        // Unit filtering shows animalA and omits animalB
        $component->assertSee('SK-UA-001')
            ->assertDontSee('SK-UB-002');

        // Trying to confirm without filling organs fails validation
        $component->set('cattle_id', $animalA->id)
            ->set('date_of_death', '2026-12-01')
            ->set('cause_of_death', 'Snake bite')
            ->set('post_mortem_findings', 'Localized swelling.')
            ->call('prepareConfirmation')
            ->assertHasErrors(['organ_inspection_logs.lungs']);

        // Opt-in helper fills only remaining blank organs while keeping custom entries intact
        $component->set('organ_inspection_logs.lungs', 'Mild edema')
            ->call('fillRemainingOrgansAsNormal')
            ->call('prepareConfirmation')
            ->assertHasNoErrors()
            ->assertSet('confirmMortality', true)
            ->assertSee('SK-UA-001')
            ->assertSee('Unit Alpha');

        $updatedLogs = $component->get('organ_inspection_logs');
        $this->assertSame('Mild edema', $updatedLogs['lungs']);
        $this->assertSame('Normal', $updatedLogs['liver']);
    }
}
