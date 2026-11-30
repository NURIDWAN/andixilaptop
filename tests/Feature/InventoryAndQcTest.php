<?php

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Enums\UnitGrade;
use App\Enums\UnitStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Inventory\StockReservationService;
use App\Services\Inventory\UnitQcService;

it('prevents used unit from becoming available before passing QC (UN-07)', function () {
    $brand = Brand::query()->create(['name' => 'Lenovo', 'slug' => 'lenovo']);
    $category = Category::query()->create(['name' => 'Bekas', 'slug' => 'bekas']);
    $product = Product::query()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'ThinkPad T14',
        'slug' => 'thinkpad-t14',
        'sku' => 'T14-BASE',
        'stock_mode' => StockMode::PerUnit,
        'condition' => ProductCondition::Used,
        'status' => ProductStatus::Published,
        'base_price' => 6500000,
    ]);

    $unit = ProductUnit::query()->create([
        'product_id' => $product->id,
        'unit_code' => 'UNIT-01',
        'serial_number' => 'SN-QC-001',
        'slug' => 'unit-01',
        'grade' => UnitGrade::A,
        'selling_price' => 6500000,
        'weight_grams' => 2200,
        'status' => UnitStatus::Qc,
    ]);

    $qcService = app(UnitQcService::class);
    $staff = User::factory()->create();

    expect(fn () => $qcService->transitionStatus($unit, UnitStatus::Available, $staff))
        ->toThrow(DomainException::class);

    $qcService->recordQc($unit, $staff, ['screen' => true, 'keyboard' => true], true, 'Lolos QC');

    expect($unit->fresh()->status)->toBe(UnitStatus::Available);
    expect($unit->fresh()->hasPassedQc())->toBeTrue();
});

it('reserves variant stock and per-unit items atomically and prevents double reservation (UN-05)', function () {
    $brand = Brand::query()->create(['name' => 'ASUS', 'slug' => 'asus']);
    $category = Category::query()->create(['name' => 'Laptop', 'slug' => 'laptop']);

    $newProduct = Product::query()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'Vivobook 14',
        'slug' => 'vivobook-14',
        'sku' => 'V14-NEW',
        'stock_mode' => StockMode::Quantity,
        'condition' => ProductCondition::New,
        'status' => ProductStatus::Published,
        'base_price' => 8000000,
    ]);

    $variant = ProductVariant::query()->create([
        'product_id' => $newProduct->id,
        'sku' => 'V14-16-512',
        'name' => '16GB / 512GB',
        'price' => 8000000,
        'weight_grams' => 2100,
        'stock_qty' => 2,
    ]);

    $usedProduct = Product::query()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'Zenbook Bekas',
        'slug' => 'zenbook-bekas',
        'sku' => 'ZB-USED',
        'stock_mode' => StockMode::PerUnit,
        'condition' => ProductCondition::Used,
        'status' => ProductStatus::Published,
        'base_price' => 7000000,
    ]);

    $unit = ProductUnit::query()->create([
        'product_id' => $usedProduct->id,
        'unit_code' => 'UNIT-ZB-01',
        'serial_number' => 'SN-ZB-001',
        'slug' => 'unit-zb-01',
        'grade' => UnitGrade::A,
        'selling_price' => 7000000,
        'weight_grams' => 2000,
        'status' => UnitStatus::Qc,
    ]);

    $checker = User::factory()->create();
    app(UnitQcService::class)->recordQc($unit, $checker, ['screen' => true], true);
    $unit->refresh();

    $order1 = Order::query()->create([
        'order_number' => 'ANDX-TEST-001',
        'subtotal_amount' => 15000000,
        'grand_total' => 15000000,
        'payment_expires_at' => now()->addHours(24),
    ]);

    $reservationService = app(StockReservationService::class);
    $reservationService->reserveForOrder($order1, [
        ['product' => $newProduct, 'variant' => $variant, 'unit' => null, 'quantity' => 2],
        ['product' => $usedProduct, 'variant' => null, 'unit' => $unit, 'quantity' => 1],
    ]);

    expect($variant->fresh()->stock_qty)->toBe(0);
    expect($newProduct->fresh()->status)->toBe(ProductStatus::OutOfStock);
    expect($unit->fresh()->status)->toBe(UnitStatus::Reserved);

    // Second reservation must fail without making stock negative or selling unit twice.
    $order2 = Order::query()->create([
        'order_number' => 'ANDX-TEST-002',
        'subtotal_amount' => 7000000,
        'grand_total' => 7000000,
    ]);

    expect(fn () => $reservationService->reserveForOrder($order2, [
        ['product' => $usedProduct, 'variant' => null, 'unit' => $unit->fresh(), 'quantity' => 1],
    ]))->toThrow(DomainException::class);

    expect(fn () => $reservationService->reserveForOrder($order2, [
        ['product' => $newProduct, 'variant' => $variant->fresh(), 'unit' => null, 'quantity' => 1],
    ]))->toThrow(DomainException::class);

    expect($variant->fresh()->stock_qty)->toBe(0);
});
