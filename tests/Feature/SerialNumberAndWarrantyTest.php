<?php

use App\Enums\OrderStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Enums\WarrantyStatus;
use App\Enums\WarrantyType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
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
    expect($shippedOrder->warranties->first()->status)->toBe(WarrantyStatus::Active);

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
