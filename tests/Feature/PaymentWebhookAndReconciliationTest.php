<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Inventory\StockReservationService;
use Database\Seeders\SettingSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed(SettingSeeder::class);
    config()->set('services.midtrans.server_key', 'SB-Mid-server-secret');
});

function createPendingLaptopOrder(int $total = 8000000): array
{
    $brand = Brand::query()->create(['name' => 'Acer', 'slug' => 'acer-'.uniqid()]);
    $category = Category::query()->create(['name' => 'Laptop', 'slug' => 'laptop-'.uniqid()]);
    $product = Product::query()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'Acer Aspire 5',
        'slug' => 'acer-aspire-'.uniqid(),
        'sku' => 'ACER-'.uniqid(),
        'stock_mode' => StockMode::Quantity,
        'condition' => ProductCondition::New,
        'status' => ProductStatus::Published,
        'base_price' => $total,
    ]);
    $variant = ProductVariant::query()->create([
        'product_id' => $product->id,
        'sku' => 'ACER-VAR-'.uniqid(),
        'name' => 'Standard',
        'price' => $total,
        'weight_grams' => 2000,
        'stock_qty' => 3,
    ]);

    $order = Order::query()->create([
        'order_number' => 'ANDX-PAY-'.uniqid(),
        'status' => OrderStatus::WaitingPayment,
        'fulfillment_type' => 'pickup',
        'subtotal_amount' => $total,
        'grand_total' => $total,
        'payment_expires_at' => now()->addHours(24),
    ]);

    $order->items()->create([
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name_snapshot' => $product->name,
        'variant_name_snapshot' => $variant->name,
        'sku_snapshot' => $variant->sku,
        'unit_price' => $total,
        'quantity' => 1,
        'subtotal' => $total,
        'weight_grams' => 2000,
    ]);

    app(StockReservationService::class)->reserveForOrder($order, [
        ['product' => $product, 'variant' => $variant, 'unit' => null, 'quantity' => 1],
    ]);

    $payment = Payment::query()->create([
        'order_id' => $order->id,
        'gateway' => 'midtrans',
        'gateway_order_id' => $order->order_number,
        'amount' => $total,
        'status' => PaymentStatus::Pending,
    ]);

    return [$order, $payment, $variant];
}

function midtransSignature(string $orderId, string $statusCode, string $grossAmount): string
{
    return hash('sha512', $orderId.$statusCode.$grossAmount.'SB-Mid-server-secret');
}

it('verifies Midtrans webhook signature, processes idempotently, and checks gateway API (PY-04, PY-11)', function () {
    [$order, $payment, $variant] = createPendingLaptopOrder(8000000);

    // 1. Invalid signature returns 403 and does not mutate order.
    $this->postJson('/webhooks/midtrans', [
        'order_id' => $order->order_number,
        'status_code' => '200',
        'gross_amount' => '8000000.00',
        'signature_key' => 'invalid-signature',
        'transaction_status' => 'settlement',
    ])->assertStatus(403);

    expect($order->fresh()->status)->toBe(OrderStatus::WaitingPayment);

    // 2. Valid webhook + gateway API status re-check transitions order to Paid.
    Http::fake([
        "https://api.sandbox.midtrans.com/v2/{$order->order_number}/status" => Http::response([
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'gross_amount' => '8000000.00',
            'payment_type' => 'bank_transfer',
        ], 200),
    ]);

    $payload = [
        'order_id' => $order->order_number,
        'status_code' => '200',
        'gross_amount' => '8000000.00',
        'signature_key' => midtransSignature($order->order_number, '200', '8000000.00'),
        'transaction_status' => 'settlement',
        'transaction_id' => 'trx-001',
    ];

    $this->postJson('/webhooks/midtrans', $payload)->assertOk();

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);
    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid);

    // 3. Duplicate webhook does not duplicate status history or fail.
    $this->postJson('/webhooks/midtrans', $payload)->assertOk();
    expect($order->statusHistories()->where('to_status', OrderStatus::Paid->value)->count())->toBe(1);
});

it('rejects webhook when gross amount mismatches order grand total (PY-05)', function () {
    [$order] = createPendingLaptopOrder(8000000);

    Http::fake([
        "https://api.sandbox.midtrans.com/v2/{$order->order_number}/status" => Http::response([
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'payment_type' => 'qris',
        ], 200),
    ]);

    $this->postJson('/webhooks/midtrans', [
        'order_id' => $order->order_number,
        'status_code' => '200',
        'gross_amount' => '10000.00',
        'signature_key' => midtransSignature($order->order_number, '200', '10000.00'),
        'transaction_status' => 'settlement',
        'transaction_id' => 'trx-mismatch',
    ])->assertOk();

    expect($order->fresh()->status)->toBe(OrderStatus::WaitingPayment);
});

it('expires unpaid orders automatically and restores variant stock (PY-06)', function () {
    [$order, $payment, $variant] = createPendingLaptopOrder(8000000);
    expect($variant->fresh()->stock_qty)->toBe(2);

    $order->update(['payment_expires_at' => now()->subMinute()]);

    $this->artisan('orders:expire-unpaid')->assertExitCode(0);

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled);
    expect($payment->fresh()->status)->toBe(PaymentStatus::Expired);
    expect($variant->fresh()->stock_qty)->toBe(3);
});

it('reconciles missed webhook pending payments via scheduled command (PY-07)', function () {
    [$order, $payment] = createPendingLaptopOrder(8000000);

    Http::fake([
        "https://api.sandbox.midtrans.com/v2/{$order->order_number}/status" => Http::response([
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'gross_amount' => '8000000.00',
            'payment_type' => 'qris',
        ], 200),
    ]);

    $this->artisan('payments:reconcile')->assertExitCode(0);

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);
    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid);
});
