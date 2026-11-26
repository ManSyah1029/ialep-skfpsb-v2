<?php

namespace Tests\Feature;

use App\Livewire\Logistics\VoucherDetail;
use App\Livewire\Logistics\VoucherHub;
use App\Models\Cattle;
use App\Models\CattleVoucher;
use App\Models\OperatingUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class Module3TransferLogisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_is_blocked_from_module_3_routes(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $this->actingAs($customer)->get('/logistics/vouchers')->assertForbidden();
    }

    public function test_voucher_creation_and_sequential_endorsement_with_ctv_atomic_update(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);

        $balung = OperatingUnit::query()->create(['name' => 'Ladang Sungai Balung', 'code' => 'LSB', 'type' => 'estate', 'is_active' => true]);
        $feedlot = OperatingUnit::query()->create(['name' => 'SK Feedlot', 'code' => 'SKFL', 'type' => 'feedlot', 'is_active' => true]);

        $cattle = Cattle::query()->create([
            'tag_number' => 'SK-LSB-0200',
            'category' => 'steer',
            'gender' => 'male',
            'breed' => 'Brahman Cross',
            'coat_color' => 'Brown',
            'operating_unit_id' => $balung->id,
            'status' => 'active',
            'created_by' => $staff->id,
        ]);

        // Create CTV via Livewire
        Livewire::actingAs($staff)
            ->test(VoucherHub::class)
            ->call('openCreateModal')
            ->set('voucher_type', CattleVoucher::TYPE_CTV)
            ->set('source_unit_id', $balung->id)
            ->set('destination_unit_id', $feedlot->id)
            ->set('vehicle_plate', 'sab 1234 k')
            ->set('driver_name', 'Mohd Faizal')
            ->set('selectedCattleIds', [$cattle->id])
            ->call('createVoucher')
            ->assertHasNoErrors();

        $voucher = CattleVoucher::query()->firstOrFail();
        $this->assertStringStartsWith('CTV-', $voucher->voucher_no);
        $this->assertSame(CattleVoucher::STATUS_ISSUED, $voucher->workflow_status);
        $this->assertFalse($voucher->is_locked);

        // Staff verifies and witnesses
        Livewire::actingAs($staff)->test(VoucherDetail::class, ['cattleVoucher' => $voucher])->call('verify');
        $this->assertSame(CattleVoucher::STATUS_VERIFIED, $voucher->fresh()->workflow_status);

        Livewire::actingAs($staff)->test(VoucherDetail::class, ['cattleVoucher' => $voucher])->call('witness');
        $this->assertSame(CattleVoucher::STATUS_WITNESSED, $voucher->fresh()->workflow_status);

        // Staff is blocked (403) from final Admin approval
        Livewire::actingAs($staff)
            ->test(VoucherDetail::class, ['cattleVoucher' => $voucher])
            ->call('approve')
            ->assertForbidden();

        // Admin approves & locks -> cattle operating_unit_id updates atomically
        Livewire::actingAs($admin)
            ->test(VoucherDetail::class, ['cattleVoucher' => $voucher])
            ->call('approve')
            ->assertHasNoErrors();

        $voucher->refresh();
        $this->assertSame(CattleVoucher::STATUS_APPROVED, $voucher->workflow_status);
        $this->assertTrue($voucher->is_locked);
        $this->assertSame($feedlot->id, $cattle->fresh()->operating_unit_id);

        // PDF download returns application/pdf
        $this->actingAs($staff)
            ->get(route('logistics.vouchers.pdf', $voucher))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Locked voucher cannot be deleted or re-endorsed
        $this->expectException(LogicException::class);
        $voucher->delete();
    }

    public function test_siv_approval_marks_cattle_sold_and_receival_pdf_works(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);

        $feedlot = OperatingUnit::query()->create(['name' => 'SK Feedlot', 'code' => 'SKFL', 'type' => 'feedlot', 'is_active' => true]);

        $steer = Cattle::query()->create([
            'tag_number' => 'SK-FL-0301',
            'category' => 'steer',
            'gender' => 'male',
            'breed' => 'KK',
            'coat_color' => 'Black',
            'operating_unit_id' => $feedlot->id,
            'status' => 'active',
            'created_by' => $staff->id,
        ]);

        $siv = CattleVoucher::createWithItems([
            'voucher_type' => CattleVoucher::TYPE_SIV,
            'source_unit_id' => $feedlot->id,
            'external_party_name' => 'Sabah Meat Corp',
            'vehicle_plate' => 'ST 8899 A',
            'driver_name' => 'Razak',
        ], [
            ['cattle_id' => $steer->id, 'weight_at_transfer_kg' => 380.00],
        ], $staff->id);

        $siv->verifyBy($staff);
        $siv->witnessBy($staff);
        $siv->approveBy($admin);

        $this->assertSame('sold', $steer->fresh()->status);
        $this->assertTrue($siv->fresh()->is_locked);

        $this->actingAs($staff)
            ->get(route('logistics.vouchers.pdf', $siv))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Also test RECEIVAL PDF
        $crf = CattleVoucher::createWithItems([
            'voucher_type' => CattleVoucher::TYPE_RECEIVAL,
            'destination_unit_id' => $feedlot->id,
            'external_party_name' => 'External Breeder',
            'vehicle_plate' => 'SA 1122 B',
            'driver_name' => 'Junaidi',
        ], [
            ['cattle_id' => $steer->id],
        ], $staff->id);

        $this->actingAs($staff)
            ->get(route('logistics.vouchers.pdf', $crf))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
