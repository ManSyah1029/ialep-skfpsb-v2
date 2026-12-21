<?php

namespace Tests\Feature;

use App\Livewire\Admin\AuditLogViewer;
use App\Livewire\Dashboard\AnalyticsDashboard;
use App\Livewire\Logistics\VoucherHub;
use App\Livewire\Orders\OrderManagement;
use App\Models\AuditLog;
use App\Models\CartItem;
use App\Models\Cattle;
use App\Models\CustomerAddress;
use App\Models\OperatingUnit;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ErpFinalPolishTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_spreads_orders_across_six_months_even_with_stripe_secret_configured(): void
    {
        config(['services.stripe.secret' => 'sk_test_dummy_should_not_call_api']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame('sk_test_dummy_should_not_call_api', config('services.stripe.secret'));
        $this->assertSame(12, Order::query()->count());

        $admin = User::query()->where('email', 'admin@ialep.test')->firstOrFail();

        $component = Livewire::actingAs($admin)->test(AnalyticsDashboard::class);
        $series = $component->viewData('monthlySeries');

        $this->assertCount(6, $series);
        $this->assertSame(12, collect($series)->sum('orders'));

        foreach ($series as $bucket) {
            $this->assertGreaterThanOrEqual(1, $bucket['orders']);
            $this->assertGreaterThan(0.0, $bucket['revenue']);
        }
    }

    public function test_sidebar_uses_w60_z20_order_drawer_uses_z50_and_redundant_details_button_removed(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $cat = ProductCategory::query()->create(['name' => 'Feed', 'slug' => 'feed', 'is_active' => true]);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'FIN-SKU-01',
            'name' => 'Palm Kernel Cake',
            'slug' => 'palm-kernel-cake',
            'description' => 'Feedlot concentrate',
            'unit_of_measure' => '50kg bag',
            'price' => 68.00,
            'stock_quantity' => 50,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 10,
            'is_active' => true,
        ]);
        $address = CustomerAddress::query()->create([
            'user_id' => $customer->id,
            'recipient_name' => 'Estate Buyer',
            'phone' => '+60 12-000 0099',
            'address_line_1' => 'Lot 2, Mile 5',
            'city' => 'Tawau',
            'state' => 'Sabah',
            'postal_code' => '91000',
            'is_default' => true,
        ]);

        CartItem::query()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 2]);
        $order = app(OrderService::class)->placeCodOrder($customer, $address);

        $response = $this->actingAs($admin)->get(route('orders.index'));
        $response->assertOk()
            ->assertSee('lg:w-60', false)
            ->assertSee('z-50 lg:z-20', false)
            ->assertSee('lg:sticky lg:top-0 lg:self-start h-dvh overflow-hidden', false)
            ->assertSee('flex-1 min-h-0 overflow-y-auto', false)
            ->assertSee('shrink-0 p-3 border-t border-hairline bg-canvas', false)
            ->assertSee(':title="sidebarCollapsed ? \'Public Storefront\' : \'\'"', false);

        $this->assertSame(0, preg_match('/<button[^>]*>\s*Details\s*<\/button>/', (string) $response->getContent()));

        Livewire::actingAs($admin)
            ->test(OrderManagement::class)
            ->call('openDetailDrawer', $order->id)
            ->assertSee('Order Detail Ledger')
            ->assertSee('fixed inset-0 z-50 flex justify-end', false)
            ->call('promptFulfillmentStep', $order->id, 'processing')
            ->assertSee('fixed inset-0 z-[60]', false);
    }

    public function test_dashboard_uses_responsive_kpi_scale_and_audit_log_opens_diff_modal(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);

        $log = AuditLog::record('user.updated', $staff, ['role' => 'customer'], ['role' => 'staff'], $admin->id, '10.0.0.15');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('text-lg sm:text-2xl', false)
            ->assertSee('Chart.getChart', false)
            ->assertSee('hoverBackgroundColor', false)
            ->assertSee('borderColor', false)
            ->assertSee("update('none')", false)
            ->assertDontSee('revChart:', false)
            ->assertDontSee('herdChart:', false);

        Livewire::actingAs($admin)
            ->test(AuditLogViewer::class)
            ->call('toggleExpand', $log->id)
            ->assertSee('id="audit-diff-modal"', false)
            ->assertSee('Before (Old Values)')
            ->assertSee('After (New Values)')
            ->call('closeDetailModal')
            ->assertSet('expandedLogId', null)
            ->assertDontSee('id="audit-diff-modal"', false);
    }

    public function test_feeding_low_stock_guard_and_voucher_hub_aria_plus_step1_error_autoswitch(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $u1 = OperatingUnit::query()->create(['name' => 'LSB', 'code' => 'LSB', 'type' => 'estate', 'is_active' => true]);
        $u2 = OperatingUnit::query()->create(['name' => 'SKFL', 'code' => 'SKFL', 'type' => 'feedlot', 'is_active' => true]);

        $cattle = Cattle::query()->create([
            'tag_number' => 'SK-LSB-0888',
            'category' => 'steer',
            'gender' => 'male',
            'breed' => 'KK',
            'coat_color' => 'Brown',
            'operating_unit_id' => $u1->id,
            'status' => 'active',
            'created_by' => $staff->id,
        ]);

        $this->actingAs($staff)
            ->get(route('inventory.feeding'))
            ->assertOk()
            ->assertSee('isAlreadyLowStock', false)
            ->assertSee('this.qty > 0', false);

        $this->actingAs($staff)
            ->get(route('logistics.vouchers'))
            ->assertOk()
            ->assertSee('id="voucher-tab-all"', false)
            ->assertSee('aria-controls="vouchers-tabpanel"', false)
            ->assertSee('role="tabpanel"', false);

        Livewire::actingAs($staff)
            ->test(VoucherHub::class)
            ->call('openCreateModal')
            ->set('source_unit_id', $u1->id)
            ->set('destination_unit_id', $u2->id)
            ->set('step', 2)
            ->set('selectedCattleIds', [$cattle->id])
            ->set('vehicle_plate', '')
            ->call('createVoucher')
            ->assertHasErrors(['vehicle_plate'])
            ->assertSet('step', 1);
    }
}
