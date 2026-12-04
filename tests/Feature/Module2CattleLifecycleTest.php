<?php

namespace Tests\Feature;

use App\Livewire\Livestock\CalvingRecords;
use App\Livewire\Livestock\CattleRegistry;
use App\Livewire\Livestock\MortalityRecords;
use App\Models\CalvingRecord;
use App\Models\Cattle;
use App\Models\MortalityRecord;
use App\Models\OperatingUnit;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class Module2CattleLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_is_blocked_from_module_2_routes(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $this->actingAs($customer)->get('/livestock/cattle')->assertForbidden();
        $this->actingAs($customer)->get('/livestock/calving')->assertForbidden();
        $this->actingAs($customer)->get('/livestock/health')->assertForbidden();
        $this->actingAs($customer)->get('/livestock/mortality')->assertForbidden();
        $this->actingAs($customer)->get('/livestock/daily-logs')->assertForbidden();
    }

    public function test_staff_and_admin_can_access_module_2_routes(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);

        $this->actingAs($staff)->get('/livestock/cattle')->assertOk();
        $this->actingAs($staff)->get('/livestock/calving')->assertOk();
        $this->actingAs($staff)->get('/livestock/health')->assertOk();
        $this->actingAs($staff)->get('/livestock/mortality')->assertOk();
        $this->actingAs($staff)->get('/livestock/daily-logs')->assertOk();
    }

    public function test_cattle_crud_and_lineage_validation(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $unit = OperatingUnit::query()->create(['name' => 'LSB', 'code' => 'LSB', 'type' => 'estate', 'is_active' => true]);

        $cow = Cattle::query()->create([
            'tag_number' => 'SK-LSB-0001',
            'category' => 'cow',
            'gender' => 'female',
            'breed' => 'KK',
            'coat_color' => 'Brown',
            'operating_unit_id' => $unit->id,
            'status' => 'active',
            'created_by' => $staff->id,
        ]);

        // Prevent self-dam and female-as-sire
        Livewire::actingAs($staff)
            ->test(CattleRegistry::class)
            ->call('openEditModal', $cow->id)
            ->set('dam_id', $cow->id)
            ->set('sire_id', $cow->id)
            ->call('saveCattle')
            ->assertHasErrors(['dam_id', 'sire_id']);

        // Valid cattle registration
        Livewire::actingAs($staff)
            ->test(CattleRegistry::class)
            ->call('openCreateModal')
            ->set('tag_number', 'sk-lsb-0002')
            ->set('category', 'bull')
            ->set('gender', 'male')
            ->set('breed', 'Brahman')
            ->set('coat_color', 'Grey')
            ->set('operating_unit_id', $unit->id)
            ->call('saveCattle')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('cattle', ['tag_number' => 'SK-LSB-0002', 'category' => 'bull']);
    }

    public function test_atomic_calving_registers_newborn_calf_and_enforces_admin_approval(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $unit = OperatingUnit::query()->create(['name' => 'LSB', 'code' => 'LSB', 'type' => 'estate', 'is_active' => true]);

        $sire = Cattle::query()->create([
            'tag_number' => 'SK-SIRE-01', 'category' => 'bull', 'gender' => 'male',
            'breed' => 'Brahman', 'coat_color' => 'Grey', 'operating_unit_id' => $unit->id,
            'status' => 'active', 'created_by' => $staff->id,
        ]);
        $dam = Cattle::query()->create([
            'tag_number' => 'SK-DAM-01', 'category' => 'cow', 'gender' => 'female',
            'breed' => 'KK', 'coat_color' => 'Brown', 'operating_unit_id' => $unit->id,
            'status' => 'active', 'created_by' => $staff->id,
        ]);

        Livewire::actingAs($staff)
            ->test(CalvingRecords::class)
            ->call('openCreateModal')
            ->set('dam_id', $dam->id)
            ->set('sire_id', $sire->id)
            ->set('operating_unit_id', $unit->id)
            ->set('calving_date', '2026-11-25')
            ->set('birth_weight_kg', '26.50')
            ->set('calving_ease', 'normal')
            ->set('calf_tag_number', 'SK-CALF-01')
            ->set('calf_gender', 'female')
            ->set('calf_breed', 'KK x Brahman')
            ->set('calf_coat_color', 'Brown')
            ->call('saveCalving')
            ->assertHasNoErrors();

        $calf = Cattle::query()->where('tag_number', 'SK-CALF-01')->firstOrFail();
        $this->assertSame('calf', $calf->category);
        $this->assertSame($dam->id, $calf->dam_id);
        $this->assertSame($sire->id, $calf->sire_id);

        $lcc = CalvingRecord::query()->where('calf_id', $calf->id)->firstOrFail();
        $this->assertSame('pending', $lcc->status);
        $this->assertStringStartsWith('LCC-2026-', $lcc->certificate_no);

        // Staff blocked from approving
        Livewire::actingAs($staff)
            ->test(CalvingRecords::class)
            ->call('approveRecord', $lcc->id)
            ->assertForbidden();

        // Admin approves
        Livewire::actingAs($admin)
            ->test(CalvingRecords::class)
            ->call('approveRecord', $lcc->id)
            ->assertHasNoErrors();

        $this->assertSame('approved', $lcc->fresh()->status);
        $this->assertSame($admin->id, $lcc->fresh()->approved_by);

        // PDF download returns application/pdf
        $this->actingAs($staff)
            ->get(route('livestock.lcc.pdf', $lcc))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_atomic_mortality_marks_cattle_deceased_and_generates_lmc_pdf(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $unit = OperatingUnit::query()->create(['name' => 'SKFL', 'code' => 'SKFL', 'type' => 'feedlot', 'is_active' => true]);

        $steer = Cattle::query()->create([
            'tag_number' => 'SK-FL-099', 'category' => 'steer', 'gender' => 'male',
            'breed' => 'KK', 'coat_color' => 'Black', 'operating_unit_id' => $unit->id,
            'status' => 'active', 'created_by' => $staff->id,
        ]);

        Livewire::actingAs($staff)
            ->test(MortalityRecords::class)
            ->call('openCreateModal')
            ->set('cattle_id', $steer->id)
            ->set('operating_unit_id', $unit->id)
            ->set('date_of_death', '2026-11-24')
            ->set('cause_of_death', 'Acute Bloat')
            ->set('post_mortem_findings', 'Distended rumen.')
            ->set('carcass_disposal_method', 'buried')
            ->call('fillRemainingOrgansAsNormal')
            ->call('saveMortality')
            ->assertHasNoErrors();

        $this->assertSame('deceased', $steer->fresh()->status);

        $lmc = MortalityRecord::query()->where('cattle_id', $steer->id)->firstOrFail();
        $this->assertSame('pending', $lmc->status);
        $this->assertStringStartsWith('LMC-2026-', $lmc->certificate_no);

        $this->expectException(AuthorizationException::class);
        $lmc->approveBy($staff);
    }

    public function test_lmc_admin_approval_and_pdf_download(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $unit = OperatingUnit::query()->create(['name' => 'SKFL', 'code' => 'SKFL', 'type' => 'feedlot', 'is_active' => true]);

        $steer = Cattle::query()->create([
            'tag_number' => 'SK-FL-100', 'category' => 'steer', 'gender' => 'male',
            'breed' => 'KK', 'coat_color' => 'Brown', 'operating_unit_id' => $unit->id,
            'status' => 'active', 'created_by' => $staff->id,
        ]);

        $lmc = MortalityRecord::registerMortality([
            'cattle_id' => $steer->id,
            'operating_unit_id' => $unit->id,
            'date_of_death' => '2026-11-24',
            'cause_of_death' => 'Heat Stress',
            'post_mortem_findings' => 'Pulmonary congestion.',
            'organ_inspection_logs' => [
                'lungs' => 'Congested', 'liver' => 'Normal', 'heart' => 'Normal',
                'rumen' => 'Normal', 'intestines' => 'Normal', 'spleen' => 'Normal', 'kidneys' => 'Normal',
            ],
            'carcass_disposal_method' => 'incinerated',
        ], $staff->id);

        Livewire::actingAs($admin)
            ->test(MortalityRecords::class)
            ->call('approveRecord', $lmc->id)
            ->assertHasNoErrors();

        $this->assertSame('approved', $lmc->fresh()->status);

        $this->actingAs($staff)
            ->get(route('livestock.lmc.pdf', $lmc))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
