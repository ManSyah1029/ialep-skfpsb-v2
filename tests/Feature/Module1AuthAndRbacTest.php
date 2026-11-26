<?php

namespace Tests\Feature;

use App\Livewire\Admin\GeneralSettings;
use App\Livewire\Admin\OperatingUnitManagement;
use App\Livewire\Admin\UserManagement;
use App\Livewire\Profile\ManageProfile;
use App\Models\GeneralSetting;
use App\Models\OperatingUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class Module1AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_redirect_based_on_role_after_login(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->post('/logout');

        $this->post('/login', ['email' => $staff->email, 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->post('/logout');

        $this->post('/login', ['email' => $customer->email, 'password' => 'password'])
            ->assertRedirect('/');
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $inactive = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => false]);

        $this->post('/login', ['email' => $inactive->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_customer_can_register_and_is_assigned_customer_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Sabah Agro Buyer',
            'email' => 'buyer@example.com',
            'phone' => '+60 12-555 8899',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'buyer@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_CUSTOMER, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('Password123!', $user->password));
    }

    public function test_role_middleware_enforces_rbac_across_routes(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        // Customer blocked from internal dashboard and admin routes
        $this->actingAs($customer)->get('/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/admin/users')->assertForbidden();
        $this->actingAs($customer)->get('/admin/operating-units')->assertForbidden();
        $this->actingAs($customer)->get('/admin/settings')->assertForbidden();
        $this->actingAs($customer)->get('/profile')->assertOk();

        // Staff allowed on dashboard & profile, blocked from admin-only routes
        $this->actingAs($staff)->get('/dashboard')->assertOk();
        $this->actingAs($staff)->get('/profile')->assertOk();
        $this->actingAs($staff)->get('/admin/users')->assertForbidden();
        $this->actingAs($staff)->get('/admin/operating-units')->assertForbidden();
        $this->actingAs($staff)->get('/admin/settings')->assertForbidden();

        // Admin allowed everywhere
        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/profile')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/operating-units')->assertOk();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
    }

    public function test_admin_can_crud_operating_units(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);

        Livewire::actingAs($admin)
            ->test(OperatingUnitManagement::class)
            ->call('openCreateModal')
            ->set('name', 'Tawau Quarantine Yard')
            ->set('code', 'tqy-01')
            ->set('type', 'feedlot')
            ->set('location', 'Tawau, Sabah')
            ->set('is_active', true)
            ->call('saveUnit')
            ->assertHasNoErrors();

        $unit = OperatingUnit::query()->where('code', 'TQY-01')->firstOrFail();
        $this->assertSame('Tawau Quarantine Yard', $unit->name);
        $this->assertTrue($unit->is_active);

        Livewire::actingAs($admin)
            ->test(OperatingUnitManagement::class)
            ->call('openEditModal', $unit->id)
            ->set('name', 'Tawau Quarantine Feedlot')
            ->call('saveUnit')
            ->assertHasNoErrors()
            ->call('toggleStatus', $unit->id);

        $unit->refresh();
        $this->assertSame('Tawau Quarantine Feedlot', $unit->name);
        $this->assertFalse($unit->is_active);
    }

    public function test_admin_can_create_and_toggle_users(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $unit = OperatingUnit::query()->create([
            'name' => 'Ladang Sungai Balung',
            'code' => 'LSB',
            'type' => 'estate',
            'location' => 'Tawau, Sabah',
            'is_active' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(UserManagement::class)
            ->call('openCreateModal')
            ->set('name', 'Balung Supervisor')
            ->set('email', 'supervisor@ialep.test')
            ->set('role', User::ROLE_STAFF)
            ->set('operating_unit_id', $unit->id)
            ->set('password', 'SecretPass123!')
            ->call('saveUser')
            ->assertHasNoErrors();

        $created = User::query()->where('email', 'supervisor@ialep.test')->firstOrFail();
        $this->assertSame(User::ROLE_STAFF, $created->role);
        $this->assertSame($unit->id, $created->operating_unit_id);

        Livewire::actingAs($admin)
            ->test(UserManagement::class)
            ->call('toggleStatus', $created->id);

        $this->assertFalse($created->fresh()->is_active);
    }

    public function test_admin_can_update_general_settings(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);

        Livewire::actingAs($admin)
            ->test(GeneralSettings::class)
            ->set('company_name', 'Sawit Kinabalu Farm Products Sdn. Bhd.')
            ->set('company_address', 'Kota Kinabalu, Sabah')
            ->set('company_phone', '+60 88-123 456')
            ->set('default_low_stock_threshold', 75)
            ->set('stock_reservation_minutes', 5)
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertSame('75', GeneralSetting::getValue('default_low_stock_threshold'));
        $this->assertSame('5', GeneralSetting::getValue('stock_reservation_minutes'));
    }

    public function test_authenticated_user_can_update_profile_and_password(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
            'password' => 'password',
        ]);

        Livewire::actingAs($user)
            ->test(ManageProfile::class)
            ->set('name', 'Updated Name')
            ->set('phone', '+60 11-222 3344')
            ->call('updateProfile')
            ->assertHasNoErrors()
            ->set('current_password', 'password')
            ->set('password', 'NewPassword123!')
            ->set('password_confirmation', 'NewPassword123!')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertSame('Updated Name', $user->name);
        $this->assertTrue(Hash::check('NewPassword123!', $user->password));
    }
}
