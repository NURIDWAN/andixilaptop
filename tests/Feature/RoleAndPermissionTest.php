<?php

use App\Enums\OrderStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Enums\UserRole;
use App\Enums\WarrantyStatus;
use App\Enums\WarrantyType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Service;
use App\Models\User;
use App\Models\Warranty;
use Database\Seeders\PublicContentSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SettingSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([
        RoleAndPermissionSeeder::class,
        SettingSeeder::class,
        PublicContentSeeder::class,
    ]);
});

it('assigns member role with only check_orders, claim_warranties, and create_service_bookings permissions on public registration', function () {
    $response = $this->post('/daftar', [
        'name' => 'Budi Member',
        'email' => 'budi.member@example.com',
        'phone' => '081234567890',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect(route('account.dashboard'));

    $member = User::query()->where('email', 'budi.member@example.com')->firstOrFail();

    expect($member->hasRole(UserRole::Member->value))->toBeTrue()
        ->and($member->isStaff())->toBeFalse()
        ->and($member->hasPermissionTo('check_orders'))->toBeTrue()
        ->and($member->hasPermissionTo('claim_warranties'))->toBeTrue()
        ->and($member->hasPermissionTo('create_service_bookings'))->toBeTrue()
        ->and($member->hasPermissionTo('manage_orders'))->toBeFalse()
        ->and($member->hasPermissionTo('manage_users'))->toBeFalse();
});

it('blocks member from accessing Filament admin panel', function () {
    $member = User::factory()->create();
    $member->assignRole(UserRole::Member->value);

    $this->actingAs($member)
        ->get('/admin')
        ->assertForbidden();
});

it('allows admin and owner to access Filament admin panel', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk();
});

it('allows owner to access Filament admin panel', function () {
    $owner = User::query()->where('email', 'admin@andixilaptop.test')->firstOrFail();

    $this->actingAs($owner)
        ->get('/admin')
        ->assertOk();
});

it('allows member to check orders, submit warranty claims, and submit service bookings on their account', function () {
    $member = User::factory()->create(['phone' => '081299001122']);
    $member->assignRole(UserRole::Member->value);

    $brand = Brand::query()->create(['name' => 'Lenovo', 'slug' => 'lenovo-role-test']);
    $category = Category::query()->create(['name' => 'Laptop', 'slug' => 'laptop-role-test']);
    $product = Product::query()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'ThinkPad T14',
        'slug' => 'thinkpad-t14-role-test',
        'sku' => 'TP-T14-RT',
        'stock_mode' => StockMode::Quantity,
        'condition' => ProductCondition::New,
        'status' => ProductStatus::Published,
        'is_laptop' => true,
        'warranty_type' => WarrantyType::Store,
        'warranty_duration_months' => 12,
        'base_price' => 12000000,
    ]);
    $variant = ProductVariant::query()->create([
        'product_id' => $product->id,
        'sku' => 'TP-T14-16-512',
        'name' => '16GB / 512GB',
        'price' => 12000000,
        'weight_grams' => 1800,
        'stock_qty' => 3,
    ]);

    $order = Order::query()->create([
        'order_number' => 'ANDX-MBR-001',
        'user_id' => $member->id,
        'guest_name' => $member->name,
        'guest_email' => $member->email,
        'guest_phone' => $member->phone,
        'status' => OrderStatus::Completed,
        'fulfillment_type' => 'delivery',
        'subtotal_amount' => 12000000,
        'grand_total' => 12000000,
        'paid_at' => now()->subDays(5),
    ]);

    $orderItem = $order->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name_snapshot' => $product->name,
        'variant_name_snapshot' => $variant->name,
        'sku_snapshot' => $variant->sku,
        'unit_price' => 12000000,
        'quantity' => 1,
        'subtotal' => 12000000,
        'weight_grams' => 1800,
        'warranty_type' => WarrantyType::Store,
        'warranty_duration_months' => 12,
        'is_laptop' => true,
    ]);

    $warranty = Warranty::query()->create([
        'serial_number' => 'SN-MBR-001',
        'order_id' => $order->id,
        'order_item_id' => $orderItem->id,
        'product_id' => $product->id,
        'user_id' => $member->id,
        'warranty_type' => WarrantyType::Store,
        'duration_months' => 12,
        'starts_at' => now()->subDays(5),
        'ends_at' => now()->addMonths(11),
        'status' => WarrantyStatus::Active,
    ]);

    $service = Service::query()->firstOrFail();

    $this->actingAs($member)
        ->get('/akun')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Account/Dashboard', false)
            ->where('capabilities.can_check_orders', true)
            ->where('capabilities.can_claim_warranties', true)
            ->where('capabilities.can_book_service', true)
            ->where('capabilities.is_staff', false)
            ->has('orders', 1)
            ->has('warranties', 1));

    $this->actingAs($member)
        ->get('/lacak-pesanan')
        ->assertOk();

    $this->actingAs($member)
        ->post('/lacak-pesanan', [
            'order_number' => $order->order_number,
            'contact' => $member->email,
        ])
        ->assertOk();

    $this->actingAs($member)
        ->post(route('account.warranties.claim', $warranty), [
            'issue_description' => 'Keyboard beberapa tombol tidak merespons dengan baik.',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('warranty_claims', [
        'warranty_id' => $warranty->id,
        'user_id' => $member->id,
    ]);

    $this->actingAs($member)
        ->post('/layanan/booking', [
            'service_id' => $service->id,
            'customer_name' => $member->name,
            'customer_phone' => '081299001122',
            'customer_email' => $member->email,
            'device_brand_model' => 'Lenovo ThinkPad T14',
            'service_method' => 'workshop',
            'issue_description' => 'Laptop perlu pembersihan kipas dan ganti thermal paste.',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('service_bookings', [
        'user_id' => $member->id,
        'device_brand_model' => 'Lenovo ThinkPad T14',
    ]);
});

it('denies order check, warranty claim, and service booking for authenticated roles without those permissions', function () {
    $contentStaff = User::factory()->create();
    $contentStaff->assignRole(UserRole::ContentStaff->value);

    $brand = Brand::query()->create(['name' => 'Asus', 'slug' => 'asus-role-test']);
    $category = Category::query()->create(['name' => 'Laptop', 'slug' => 'laptop-asus-role-test']);
    $product = Product::query()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'Asus Zenbook',
        'slug' => 'asus-zenbook-role-test',
        'sku' => 'AS-ZB-RT',
        'stock_mode' => StockMode::Quantity,
        'condition' => ProductCondition::New,
        'status' => ProductStatus::Published,
        'is_laptop' => true,
        'warranty_type' => WarrantyType::Store,
        'warranty_duration_months' => 12,
        'base_price' => 15000000,
    ]);
    $variant = ProductVariant::query()->create([
        'product_id' => $product->id,
        'sku' => 'AS-ZB-16-512',
        'name' => '16GB / 512GB',
        'price' => 15000000,
        'weight_grams' => 1500,
        'stock_qty' => 2,
    ]);
    $order = Order::query()->create([
        'order_number' => 'ANDX-STF-001',
        'user_id' => $contentStaff->id,
        'subtotal_amount' => 15000000,
        'grand_total' => 15000000,
    ]);
    $orderItem = $order->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name_snapshot' => $product->name,
        'variant_name_snapshot' => $variant->name,
        'sku_snapshot' => $variant->sku,
        'unit_price' => 15000000,
        'quantity' => 1,
        'subtotal' => 15000000,
        'weight_grams' => 1500,
        'warranty_type' => WarrantyType::Store,
        'warranty_duration_months' => 12,
        'is_laptop' => true,
    ]);
    $warranty = Warranty::query()->create([
        'serial_number' => 'SN-STF-001',
        'order_id' => $order->id,
        'order_item_id' => $orderItem->id,
        'product_id' => $product->id,
        'user_id' => $contentStaff->id,
        'warranty_type' => WarrantyType::Store,
        'duration_months' => 12,
        'starts_at' => now()->subDays(5),
        'ends_at' => now()->addMonths(11),
        'status' => WarrantyStatus::Active,
    ]);

    $this->actingAs($contentStaff)
        ->get('/lacak-pesanan')
        ->assertForbidden();

    $this->actingAs($contentStaff)
        ->post(route('account.warranties.claim', $warranty), [
            'issue_description' => 'Layar bergaris dan tidak mau menyala normal.',
        ])
        ->assertForbidden();

    $this->actingAs($contentStaff)
        ->post('/layanan/booking', [
            'customer_name' => $contentStaff->name,
            'customer_phone' => '081234567899',
            'device_brand_model' => 'Asus Zenbook',
            'service_method' => 'workshop',
            'issue_description' => 'Perlu pengecekan engsel layar.',
        ])
        ->assertForbidden();
});

it('allows member to save personal profile and default address and shares them for booking and checkout prefill', function () {
    $member = User::factory()->create([
        'name' => 'Member Awal',
        'phone' => null,
    ]);
    $member->assignRole(UserRole::Member->value);

    $this->actingAs($member)
        ->patch(route('account.profile.update'), [
            'name' => 'Member Lengkap',
            'phone' => '081211223344',
        ])
        ->assertRedirect();

    expect($member->fresh()->name)->toBe('Member Lengkap')
        ->and($member->fresh()->phone)->toBe('081211223344');

    $this->actingAs($member)
        ->post(route('account.addresses.store'), [
            'label' => 'Rumah',
            'recipient_name' => 'Member Lengkap',
            'phone' => '081211223344',
            'province_name' => 'Jawa Barat',
            'city_name' => 'Kota Depok',
            'district_name' => 'Beji',
            'postal_code' => '16424',
            'rajaongkir_destination_id' => '17473',
            'address_line' => 'Jl. Margonda Raya No. 10',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('addresses', [
        'user_id' => $member->id,
        'label' => 'Rumah',
        'is_default' => true,
    ]);

    $this->actingAs($member)
        ->get('/layanan')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.name', 'Member Lengkap')
            ->where('auth.user.phone', '081211223344')
            ->where('auth.user.default_address.city_name', 'Kota Depok')
            ->where('auth.user.default_address.address_line', 'Jl. Margonda Raya No. 10'));
});
