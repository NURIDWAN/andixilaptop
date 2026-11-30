<?php

use App\Contracts\ShippingService;
use App\Data\Shipping\ShippingRateRequest;
use App\Enums\DiscountType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\Voucher;
use App\Services\Order\CheckoutService;
use Database\Seeders\SettingSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed(SettingSeeder::class);
    config()->set('services.midtrans.server_key', 'SB-Mid-server-test');
    config()->set('services.rajaongkir.api_key', 'test-rajaongkir-key');
});

it('recalculates prices, shipping, insurance, and voucher server-side during checkout (PY-05, SH-06)', function () {
    Http::fake([
        'https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
            'data' => [
                ['code' => 'jne', 'name' => 'JNE', 'service' => 'REG', 'cost' => 45000, 'etd' => '2-3 hari'],
            ],
        ], 200),
        'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
            'token' => 'snap-token-123',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-123',
        ], 201),
    ]);

    $brand = Brand::query()->create(['name' => 'ASUS', 'slug' => 'asus']);
    $category = Category::query()->create(['name' => 'Laptop', 'slug' => 'laptop']);
    $product = Product::query()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'ASUS Zenbook 14',
        'slug' => 'asus-zenbook-14',
        'sku' => 'ZB-14',
        'stock_mode' => StockMode::Quantity,
        'condition' => ProductCondition::New,
        'status' => ProductStatus::Published,
        'is_laptop' => true,
        'base_price' => 10000000,
    ]);
    $variant = ProductVariant::query()->create([
        'product_id' => $product->id,
        'sku' => 'ZB-14-16-512',
        'name' => '16GB / 512GB',
        'price' => 10000000,
        'weight_grams' => 2000,
        'stock_qty' => 3,
    ]);

    Voucher::query()->create([
        'code' => 'HEMAT500',
        'name' => 'Potongan 500rb',
        'discount_type' => DiscountType::Fixed,
        'discount_value' => 500000,
        'min_order_amount' => 5000000,
        'is_active' => true,
    ]);

    $order = app(CheckoutService::class)->createOrder([
        'items' => [
            ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 1],
        ],
        'fulfillment_type' => 'delivery',
        'address' => [
            'recipient_name' => 'Budi',
            'phone' => '081234567890',
            'rajaongkir_destination_id' => '99999',
            'address_line' => 'Jl. Merdeka No. 1',
            'district_name' => 'Gambir',
            'city_name' => 'Jakarta Pusat',
        ],
        'courier' => 'jne',
        'service' => 'REG',
        'use_extra_packing' => true,
        'voucher_code' => 'HEMAT500',
        'guest_name' => 'Budi',
        'guest_email' => 'budi@example.com',
        'guest_phone' => '081234567890',
    ]);

    // Subtotal 10.000.000 - Voucher 500.000 + Ongkir 45.000 + Asuransi (0.5% * 10jt = 50.000) + Packing 25.000 = 9.620.000
    expect($order->status)->toBe(OrderStatus::WaitingPayment);
    expect($order->subtotal_amount)->toBe(10000000);
    expect($order->discount_amount)->toBe(500000);
    expect($order->shipping_amount)->toBe(45000);
    expect($order->insurance_amount)->toBe(50000);
    expect($order->packing_amount)->toBe(25000);
    expect($order->total_weight_grams)->toBe(2500);
    expect($order->grand_total)->toBe(9620000);
    expect($variant->fresh()->stock_qty)->toBe(2);
    expect($order->latestPayment->status)->toBe(PaymentStatus::Pending);
    expect($order->latestPayment->snap_token)->toBe('snap-token-123');
});

it('supports zero-shipping store pickup and graceful RajaOngkir API fallback (SH-05, SH-08, EC-21)', function () {
    Http::fake([
        'https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response(['message' => 'Error'], 500),
        'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-pickup'], 201),
    ]);

    $shippingResult = app(ShippingService::class)->calculateRates(new ShippingRateRequest(
        originDestinationId: '17473',
        destinationId: '88888',
        weightGrams: 2000,
        couriers: ['jne'],
    ));

    expect($shippingResult['failed'])->toBeTrue();
    expect($shippingResult['rates'])->toBe([]);

    Setting::setValue('pickup_enabled', true, 'shipping', 'boolean');

    $brand = Brand::query()->create(['name' => 'HP', 'slug' => 'hp']);
    $category = Category::query()->create(['name' => 'Laptop', 'slug' => 'laptop-hp']);
    $product = Product::query()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'HP Pavilion',
        'slug' => 'hp-pavilion',
        'sku' => 'HP-PAV',
        'stock_mode' => StockMode::Quantity,
        'condition' => ProductCondition::New,
        'status' => ProductStatus::Published,
        'is_laptop' => true,
        'base_price' => 9000000,
    ]);
    $variant = ProductVariant::query()->create([
        'product_id' => $product->id,
        'sku' => 'HP-PAV-1',
        'name' => 'Standard',
        'price' => 9000000,
        'weight_grams' => 2000,
        'stock_qty' => 2,
    ]);

    $order = app(CheckoutService::class)->createOrder([
        'items' => [
            ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 1],
        ],
        'fulfillment_type' => 'pickup',
        'guest_name' => 'Siti',
        'guest_email' => 'siti@example.com',
        'guest_phone' => '08123450000',
    ]);

    expect($order->shipping_amount)->toBe(0);
    expect($order->insurance_amount)->toBe(0);
    expect($order->grand_total)->toBe(9000000);
});
