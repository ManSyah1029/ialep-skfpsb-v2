<?php

namespace Tests\Feature;

use App\Livewire\Inventory\ProductManagement;
use App\Livewire\Reports\ReportGenerator;
use App\Models\CartItem;
use App\Models\CustomerAddress;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class Phase3HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_image_upload_replace_remove_and_negative_initial_stock_validation(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $cat = ProductCategory::query()->create([
            'name' => 'Animal Feed',
            'slug' => 'animal-feed',
            'is_active' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(ProductManagement::class)
            ->call('openCreateProduct')
            ->set('product_category_id', $cat->id)
            ->set('sku', 'NEG-001')
            ->set('name', 'Negative Stock Test')
            ->set('description', 'Should fail negative stock validation')
            ->set('unit_of_measure', 'bag')
            ->set('price', '55.00')
            ->set('stock_quantity', '-5')
            ->set('low_stock_threshold', '10')
            ->call('saveProduct')
            ->assertHasErrors(['stock_quantity']);

        $this->assertDatabaseMissing('products', ['sku' => 'NEG-001']);

        $initialFile = UploadedFile::fake()->image('pellets.jpg', 400, 400);

        Livewire::actingAs($admin)
            ->test(ProductManagement::class)
            ->call('openCreateProduct')
            ->set('product_category_id', $cat->id)
            ->set('sku', 'IMG-001')
            ->set('name', 'Uploaded Pellets')
            ->set('description', 'Product with image upload')
            ->set('unit_of_measure', 'bag')
            ->set('price', '72.00')
            ->set('stock_quantity', '15')
            ->set('low_stock_threshold', '5')
            ->set('image', $initialFile)
            ->call('saveProduct')
            ->assertHasNoErrors();

        $product = Product::query()->where('sku', 'IMG-001')->firstOrFail();
        $firstPath = $product->image_path;

        $this->assertNotNull($firstPath);
        $this->assertSame(15.0, (float) $product->stock_quantity);
        Storage::disk('public')->assertExists($firstPath);

        $replacementFile = UploadedFile::fake()->image('pellets-v2.jpg', 400, 400);

        Livewire::actingAs($admin)
            ->test(ProductManagement::class)
            ->call('openEditProduct', $product->id)
            ->set('image', $replacementFile)
            ->call('saveProduct')
            ->assertHasNoErrors();

        $product->refresh();
        $secondPath = $product->image_path;

        $this->assertNotNull($secondPath);
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        Livewire::actingAs($admin)
            ->test(ProductManagement::class)
            ->call('openEditProduct', $product->id)
            ->call('removeUploadedImage')
            ->call('saveProduct')
            ->assertHasNoErrors();

        $product->refresh();
        $this->assertNull($product->image_path);
        Storage::disk('public')->assertMissing($secondPath);
    }

    public function test_order_receipt_pdf_enforces_ownership_and_staff_authorization(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $customerA = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $customerB = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $cat = ProductCategory::query()->create(['name' => 'Processed Beef', 'slug' => 'processed-beef', 'is_active' => true]);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'sku' => 'BEEF-RCPT-01',
            'name' => 'Ribeye Steak',
            'slug' => 'ribeye-steak',
            'description' => 'Chilled steak cut',
            'unit_of_measure' => 'kg',
            'price' => 65.00,
            'stock_quantity' => 25,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $address = CustomerAddress::query()->create([
            'user_id' => $customerA->id,
            'recipient_name' => 'Customer A',
            'phone' => '+60 12-000 1122',
            'address_line_1' => 'Lot 8, Lorong Kinabalu',
            'address_line_2' => 'Level 2',
            'city' => 'Kota Kinabalu',
            'state' => 'Sabah',
            'postal_code' => '88000',
            'is_default' => true,
        ]);

        CartItem::query()->create([
            'user_id' => $customerA->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $order = app(OrderService::class)->placeCodOrder($customerA, $address);
        $url = route('orders.receipt.pdf', $order);

        $this->get($url)->assertRedirect(route('login'));

        $this->actingAs($customerB)->get($url)->assertForbidden();

        $this->actingAs($customerA)
            ->get($url)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($staff)
            ->get($url)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get($url)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_report_export_and_livewire_preview_reject_inverted_date_ranges(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);

        $query = '?type=sales&from=2026-11-20&to=2026-11-10';

        $this->actingAs($staff)->get('/reports/pdf' . $query)->assertSessionHasErrors('to');
        $this->actingAs($staff)->get('/reports/excel' . $query)->assertSessionHasErrors('to');
        $this->actingAs($staff)->get('/reports/csv' . $query)->assertSessionHasErrors('to');

        Livewire::actingAs($staff)
            ->test(ReportGenerator::class)
            ->set('fromDate', '2026-11-20')
            ->set('toDate', '2026-11-10')
            ->assertSee('To Date must be on or after From Date.');
    }

    public function test_login_rate_limiter_locks_out_after_five_failed_attempts_and_clears_on_success(): void
    {
        $user = User::factory()->create([
            'email' => 'throttle.user@ialep.test',
            'password' => 'secret-pass-123',
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        $key = Str::transliterate(Str::lower($user->email) . '|127.0.0.1');
        RateLimiter::clear($key);

        for ($i = 0; $i < 5; $i++) {
            $response = $this->from(route('login'))->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);

            $response->assertRedirect(route('login'));
            $response->assertSessionHasErrors('email');
            $this->assertStringNotContainsString(
                'Too many login attempts',
                session('errors')->first('email')
            );
        }

        // 6th attempt must be blocked even with the valid password
        $lockedResponse = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'secret-pass-123',
        ]);

        $lockedResponse->assertRedirect(route('login'));
        $lockedResponse->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Too many login attempts',
            session('errors')->first('email')
        );
        $this->assertGuest();

        // After decay/reset, valid login succeeds
        RateLimiter::clear($key);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'secret-pass-123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }
}
