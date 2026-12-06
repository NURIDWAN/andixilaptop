<?php

use App\Enums\OrderStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Enums\WarrantyClaimStatus;
use App\Enums\WarrantySource;
use App\Enums\WarrantyStatus;
use App\Enums\WarrantyType;
use App\Filament\Resources\Warranties\Schemas\WarrantyForm;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\User;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use App\Services\Order\InvoicePdfService;
use App\Services\Order\OrderFulfillmentService;
use App\Services\Warranty\WarrantyLookupService;
use Database\Seeders\SettingSeeder;

beforeEach(function () {
    $this->seed(SettingSeeder::class);
});

it('blocks shipping before unique serial numbers are assigned and creates warranties on ship (SN-01, SN-02)', function () {
    $brand = Brand::query()->create(['name' => 'Dell', 'slug' => 'dell']);
    $category = Category::query()->create(['name' => 'Laptop', 'slug' => 'laptop-dell']);
    $product = Product::query()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'Dell XPS 13',
        'slug' => 'dell-xps-13',
        'sku' => 'DELL-XPS13',
        'stock_mode' => StockMode::Quantity,
        'condition' => ProductCondition::New,
        'status' => ProductStatus::Published,
        'is_laptop' => true,
        'warranty_type' => WarrantyType::Official,
        'warranty_duration_months' => 12,
        'base_price' => 18000000,
    ]);
    $variant = ProductVariant::query()->create([
        'product_id' => $product->id,
        'sku' => 'XPS13-16-512',
        'name' => '16GB / 512GB',
        'price' => 18000000,
        'weight_grams' => 2000,
        'stock_qty' => 2,
    ]);

    $customer = User::factory()->create(['phone' => '081299887766']);
    $order = Order::query()->create([
        'order_number' => 'ANDX-SN-001',
        'user_id' => $customer->id,
        'guest_name' => $customer->name,
        'guest_email' => $customer->email,
        'guest_phone' => '081299887766',
        'status' => OrderStatus::Paid,
        'fulfillment_type' => 'delivery',
        'subtotal_amount' => 18000000,
        'grand_total' => 18000000,
        'paid_at' => now(),
    ]);

    $item = $order->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name_snapshot' => $product->name,
        'variant_name_snapshot' => $variant->name,
        'sku_snapshot' => $variant->sku,
        'unit_price' => 18000000,
        'quantity' => 1,
        'subtotal' => 18000000,
        'weight_grams' => 2000,
        'warranty_type' => WarrantyType::Official,
        'warranty_duration_months' => 12,
        'is_laptop' => true,
    ]);

    $fulfillment = app(OrderFulfillmentService::class);

    // Must fail without serial number
    expect(fn () => $fulfillment->markAsShipped($order, 'jne', 'REG', 'JNE123456'))
        ->toThrow(DomainException::class);

    // Assign serial and ship
    $fulfillment->assignSerialNumbers($order, [$item->id => 'SN-XPS-998877']);
    $shippedOrder = $fulfillment->markAsShipped($order->fresh(), 'jne', 'REG', 'JNE123456');

    expect($shippedOrder->status)->toBe(OrderStatus::Shipped);
    expect($shippedOrder->warranties)->toHaveCount(1);
    $warranty = $shippedOrder->warranties->first();
    expect($warranty->status)->toBe(WarrantyStatus::Active);
    expect($warranty->warranty_code)->toStartWith('WRN-');
    expect($warranty->generated_at)->not->toBeNull();
    expect($warranty->source_type)->toBe(WarrantySource::Product);

    // Public warranty lookup returns minimal non-PII info using order number or last 4 phone digits (SN-03, SN-11)
    $lookup = app(WarrantyLookupService::class);
    $byOrder = $lookup->lookup('SN-XPS-998877', 'ANDX-SN-001');
    expect($byOrder['found'])->toBeTrue();
    expect($byOrder)->not->toHaveKeys(['guest_email', 'guest_phone', 'user_id', 'address']);

    $byPhone = $lookup->lookup('SN-XPS-998877', '7766');
    expect($byPhone['found'])->toBeTrue();

    $wrongVerification = $lookup->lookup('SN-XPS-998877', '0000');
    expect($wrongVerification['found'])->toBeFalse();

    // Invoice PDF renders cleanly with serial number & QR code (SN-05)
    $pdf = app(InvoicePdfService::class)->generate($shippedOrder);
    expect($pdf->output())->toStartWith('%PDF');
});

it('supports warranties from services with auto-generated warranty code and generated_at timestamp', function () {
    expect(WarrantyForm::parseWarrantyDurationMonths('90 Hari'))->toBe(3)
        ->and(WarrantyForm::parseWarrantyDurationMonths('6 Bulan'))->toBe(6)
        ->and(WarrantyForm::parseWarrantyDurationMonths('1 Tahun'))->toBe(12);

    $service = Service::query()->create([
        'title' => 'Ganti Thermal Paste & Cleaning',
        'slug' => 'ganti-thermal-paste-cleaning',
        'category' => 'perawatan',
        'price_from' => 150_000,
        'is_active' => true,
    ]);

    $bookingMember = User::factory()->create();

    $booking = ServiceBooking::query()->create([
        'booking_code' => 'SRV-20261201-ABCD',
        'user_id' => $bookingMember->id,
        'service_id' => $service->id,
        'customer_name' => 'Rudi Hartono',
        'customer_phone' => '081299884321',
        'device_brand_model' => 'Lenovo ThinkPad X1 Carbon',
        'service_method' => 'workshop',
        'issue_description' => 'Overheat saat rendering',
        'status' => 'completed',
    ]);

    $normalized = WarrantyForm::normalizeSourceData([
        'source_type' => WarrantySource::Service->value,
        'product_id' => 999,
        'order_id' => 999,
        'order_item_id' => 999,
        'service_id' => $service->id,
        'service_booking_id' => $booking->id,
        'warranty_type' => WarrantyType::Store->value,
        'duration_months' => 3,
        'starts_at' => now()->toDateString(),
        'ends_at' => now()->addMonths(3)->toDateString(),
        'status' => WarrantyStatus::Active->value,
    ]);

    expect($normalized['product_id'])->toBeNull()
        ->and($normalized['order_id'])->toBeNull()
        ->and($normalized['order_item_id'])->toBeNull()
        ->and($normalized['warranty_code'])->toStartWith('WRN-')
        ->and($normalized['generated_at'])->not->toBeNull();

    $warranty = Warranty::query()->create($normalized);

    expect($warranty->warranty_code)->toStartWith('WRN-')
        ->and($warranty->serial_number)->toBeNull()
        ->and($warranty->generated_at)->not->toBeNull()
        ->and($warranty->source_type)->toBe(WarrantySource::Service)
        ->and($warranty->service_id)->toBe($service->id)
        ->and($warranty->order_id)->toBeNull()
        ->and($warranty->product_id)->toBeNull()
        ->and($warranty->itemLabel())->toBe('Ganti Thermal Paste & Cleaning');

    $lookup = app(WarrantyLookupService::class);

    $byCodeAndBooking = $lookup->lookup($warranty->warranty_code, 'SRV-20261201-ABCD');
    expect($byCodeAndBooking['found'])->toBeTrue()
        ->and($byCodeAndBooking['warranty_code'])->toBe($warranty->warranty_code)
        ->and($byCodeAndBooking['source_type'])->toBe('service')
        ->and($byCodeAndBooking['product_name'])->toBe('Ganti Thermal Paste & Cleaning')
        ->and($byCodeAndBooking['generated_at'])->not->toBeEmpty();

    $byCodeAndPhone = $lookup->lookup($warranty->warranty_code, '4321');
    expect($byCodeAndPhone['found'])->toBeTrue();

    $wrongVerification = $lookup->lookup($warranty->warranty_code, '9999');
    expect($wrongVerification['found'])->toBeFalse();

    $claim = WarrantyClaim::query()->create([
        'warranty_id' => $warranty->id,
        'issue_description' => 'Suhu kembali tinggi setelah pemakaian',
        'status' => WarrantyClaimStatus::Submitted,
    ]);

    expect($claim->claim_number)->toStartWith('CLM-')
        ->and($claim->serial_number)->toBeNull();

    // Active warranty linked via service booking owner is also visible on member dashboard
    $this->actingAs($bookingMember)
        ->get('/akun')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Account/Dashboard', false)
            ->has('warranties', 1)
            ->where('warranties.0.warranty_code', $warranty->warranty_code)
            ->where('warranties.0.is_active', true));
});

it('displays warranty creation and usage timestamps on public lookup and member dashboard (SN-03, SN-04, SN-06)', function () {
    $member = User::factory()->create([
        'phone' => '081234567890',
    ]);

    $brand = Brand::query()->create(['name' => 'Lenovo', 'slug' => 'lenovo']);
    $category = Category::query()->create(['name' => 'Laptop Kerja', 'slug' => 'laptop-kerja']);
    $product = Product::query()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'ThinkPad T14 Gen 3',
        'slug' => 'thinkpad-t14-gen-3',
        'sku' => 'LENOVO-T14-G3',
        'condition' => ProductCondition::New,
        'stock_mode' => StockMode::Quantity,
        'status' => ProductStatus::Published,
        'base_price' => 15_000_000,
    ]);

    $createdAt = now()->subDays(10)->setTime(10, 30);
    $usedAt = now()->subDays(2)->setTime(14, 15);
    $resolvedAt = now()->subDay()->setTime(16, 45);

    $warranty = Warranty::query()->create([
        'serial_number' => 'SN-T14-001122',
        'source_type' => WarrantySource::Product,
        'product_id' => $product->id,
        'user_id' => $member->id,
        'warranty_type' => WarrantyType::Store,
        'duration_months' => 12,
        'generated_at' => $createdAt,
        'starts_at' => $createdAt->toDateString(),
        'ends_at' => $createdAt->copy()->addMonths(12)->toDateString(),
        'status' => WarrantyStatus::Active,
    ]);

    $claim = WarrantyClaim::query()->create([
        'claim_number' => 'CLM-20261201-ABCDE',
        'warranty_id' => $warranty->id,
        'user_id' => $member->id,
        'serial_number' => $warranty->serial_number,
        'issue_description' => 'Keyboard tidak merespons di beberapa tombol',
        'status' => WarrantyClaimStatus::Completed,
        'resolution_notes' => 'Unit keyboard diganti baru',
        'resolved_at' => $resolvedAt,
    ]);
    $claim->forceFill(['created_at' => $usedAt])->save();

    $lookup = app(WarrantyLookupService::class);
    $publicResult = $lookup->lookup('SN-T14-001122', '7890');

    expect($publicResult['found'])->toBeTrue()
        ->and($publicResult['generated_at'])->toBe($createdAt->translatedFormat('d M Y H:i'))
        ->and($publicResult['claims_count'])->toBe(1)
        ->and($publicResult['last_used_at'])->toBe($usedAt->translatedFormat('d M Y H:i'))
        ->and($publicResult['claims'])->toHaveCount(1)
        ->and($publicResult['claims'][0])->toMatchArray([
            'claim_number' => 'CLM-20261201-ABCDE',
            'status' => WarrantyClaimStatus::Completed->value,
            'status_label' => WarrantyClaimStatus::Completed->getLabel(),
            'used_at' => $usedAt->translatedFormat('d M Y H:i'),
            'resolved_at' => $resolvedAt->translatedFormat('d M Y H:i'),
        ])
        ->and($publicResult['claims'][0])->not->toHaveKeys(['user_id', 'issue_description', 'resolution_notes']);

    config()->set('inertia.testing.ensure_pages_exist', false);

    $response = $this->actingAs($member)->get('/akun');
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Account/Dashboard', false)
        ->has('warranties', 1)
        ->where('warranties.0.serial_number', 'SN-T14-001122')
        ->where('warranties.0.generated_at', $createdAt->translatedFormat('d M Y H:i'))
        ->where('warranties.0.claims_count', 1)
        ->where('warranties.0.last_used_at', $usedAt->translatedFormat('d M Y H:i'))
        ->where('warranties.0.claims.0.claim_number', 'CLM-20261201-ABCDE')
        ->where('warranties.0.claims.0.created_at', $usedAt->translatedFormat('d M Y H:i'))
        ->where('warranties.0.claims.0.resolved_at', $resolvedAt->translatedFormat('d M Y H:i'))
        ->where('warranties.0.claims.0.resolution_notes', 'Unit keyboard diganti baru')
    );
});
