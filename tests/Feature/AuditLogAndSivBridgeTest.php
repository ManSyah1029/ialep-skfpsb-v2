<?php

namespace Tests\Feature;

use App\Livewire\Admin\AuditLogViewer;
use App\Livewire\Logistics\LiveCattleRequestManager;
use App\Livewire\Logistics\VoucherDetail;
use App\Livewire\Logistics\VoucherHub;
use App\Models\AuditLog;
use App\Models\Cattle;
use App\Models\CattleVoucher;
use App\Models\LiveCattleRequest;
use App\Models\OperatingUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuditLogAndSivBridgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_and_filter_audit_logs_while_staff_and_customer_are_forbidden(): void
    {
        $admin = User::factory()->create(['name' => 'Audit Admin', 'role' => User::ROLE_ADMIN, 'is_active' => true]);
        $staff = User::factory()->create(['name' => 'Field Staff', 'role' => User::ROLE_STAFF, 'is_active' => true]);
        $customer = User::factory()->create(['name' => 'Buyer Customer', 'role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $this->get('/admin/audit-logs')->assertRedirect('/login');
        $this->actingAs($staff)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($customer)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($admin)->get('/admin/audit-logs')->assertOk();

        $unit = OperatingUnit::query()->create([
            'name' => 'SK Feedlot',
            'code' => 'SKFL',
            'type' => 'feedlot',
            'is_active' => true,
        ]);

        $log1 = AuditLog::record('user.updated', $staff, ['role' => 'customer'], ['role' => 'staff'], $admin->id, '10.0.0.15');
        $log2 = AuditLog::record('operating_unit.created', $unit, null, ['code' => 'SKFL'], $staff->id, '10.0.0.22');

        Livewire::actingAs($admin)
            ->test(AuditLogViewer::class)
            ->assertSee('10.0.0.15')
            ->assertSee('10.0.0.22')
            ->set('search', '10.0.0.15')
            ->assertSee('10.0.0.15')
            ->assertDontSee('10.0.0.22')
            ->call('clearFilters')
            ->set('actionFilter', 'operating_unit.created')
            ->assertSee('10.0.0.22')
            ->assertDontSee('10.0.0.15')
            ->call('clearFilters')
            ->set('modelFilter', User::class)
            ->assertSee('10.0.0.15')
            ->assertDontSee('10.0.0.22')
            ->call('clearFilters')
            ->set('from', now('Asia/Kuala_Lumpur')->format('Y-m-d'))
            ->set('to', now('Asia/Kuala_Lumpur')->subDays(2)->format('Y-m-d'))
            ->assertSee('Invalid date range')
            ->call('resetDateRange')
            ->call('toggleExpand', $log1->id)
            ->assertSee('Before (Old Values)')
            ->assertSee('After (New Values)')
            ->assertSee('customer')
            ->assertSee('staff');

        $this->assertDatabaseHas('audit_logs', ['id' => $log2->id, 'ip_address' => '10.0.0.22']);
    }

    public function test_convert_approved_live_cattle_request_to_siv_and_atomic_completion_on_approval(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $customer = User::factory()->create([
            'name' => 'Borneo Beef Buyer',
            'email' => 'buyer@borneo.test',
            'phone' => '+60 13-555 0199',
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        $feedlot = OperatingUnit::query()->create([
            'name' => 'SK Feedlot',
            'code' => 'SKFL',
            'type' => 'feedlot',
            'is_active' => true,
        ]);

        $steer = Cattle::query()->create([
            'tag_number' => 'SK-SKFL-0901',
            'category' => 'steer',
            'gender' => 'male',
            'breed' => 'KK x Brahman',
            'coat_color' => 'Brown',
            'current_weight_kg' => 412.50,
            'operating_unit_id' => $feedlot->id,
            'status' => 'active',
            'created_by' => $staff->id,
        ]);

        $request = LiveCattleRequest::query()->create([
            'request_no' => 'LCR-2026-0099',
            'user_id' => $customer->id,
            'cattle_id' => $steer->id,
            'requested_category' => 'steer',
            'quantity' => 1,
            'quoted_price' => 5900.00,
            'status' => 'approved',
            'reviewed_by' => $admin->id,
        ]);

        Livewire::actingAs($staff)
            ->test(LiveCattleRequestManager::class)
            ->assertSee('Convert to SIV')
            ->assertSee(route('logistics.vouchers', ['from_request' => $request->id]));

        Livewire::actingAs($staff)
            ->withQueryParams(['from_request' => $request->id])
            ->test(VoucherHub::class)
            ->assertSet('showModal', true)
            ->assertSet('voucher_type', CattleVoucher::TYPE_SIV)
            ->assertSet('lockVoucherType', true)
            ->assertSet('live_cattle_request_id', $request->id)
            ->assertSet('external_party_name', 'Borneo Beef Buyer')
            ->assertSet('external_party_contact', '+60 13-555 0199 / buyer@borneo.test')
            ->assertSet('source_unit_id', $feedlot->id)
            ->assertSet('selectedCattleIds', [$steer->id])
            ->set('vehicle_plate', 'SAB 9901 K')
            ->set('driver_name', 'Hafizuddin')
            ->call('createVoucher')
            ->assertHasNoErrors();

        $voucher = CattleVoucher::query()->where('live_cattle_request_id', $request->id)->firstOrFail();
        $this->assertSame(CattleVoucher::TYPE_SIV, $voucher->voucher_type);
        $this->assertSame(CattleVoucher::STATUS_ISSUED, $voucher->workflow_status);

        // LiveCattleRequestManager now shows the clickable SIV link instead of Convert to SIV
        Livewire::actingAs($staff)
            ->test(LiveCattleRequestManager::class)
            ->assertSee($voucher->voucher_no)
            ->assertDontSee('Convert to SIV');

        // Endorse through Verify -> Witness -> Approve
        Livewire::actingAs($staff)->test(VoucherDetail::class, ['cattleVoucher' => $voucher])->call('verify');
        Livewire::actingAs($staff)->test(VoucherDetail::class, ['cattleVoucher' => $voucher])->call('witness');
        Livewire::actingAs($admin)
            ->test(VoucherDetail::class, ['cattleVoucher' => $voucher])
            ->call('approve')
            ->assertHasNoErrors();

        $this->assertSame('sold', $steer->fresh()->status);
        $this->assertTrue($voucher->fresh()->is_locked);
        $this->assertSame('completed', $request->fresh()->status);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'live_cattle_request.completed',
            'auditable_type' => LiveCattleRequest::class,
            'auditable_id' => $request->id,
        ]);
    }

    public function test_unapproved_live_cattle_request_cannot_be_converted_to_siv(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $pending = LiveCattleRequest::query()->create([
            'request_no' => 'LCR-2026-0100',
            'user_id' => $customer->id,
            'requested_category' => 'bull',
            'quantity' => 1,
            'status' => 'pending',
        ]);

        Livewire::actingAs($staff)
            ->test(LiveCattleRequestManager::class)
            ->assertSee('LCR-2026-0100')
            ->assertDontSee('Convert to SIV');

        Livewire::actingAs($staff)
            ->withQueryParams(['from_request' => $pending->id])
            ->test(VoucherHub::class)
            ->assertSet('showModal', false)
            ->assertSet('live_cattle_request_id', null);
    }
}
