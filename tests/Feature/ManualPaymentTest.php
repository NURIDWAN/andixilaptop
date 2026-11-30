<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Services\Order\CheckoutService;
use App\Services\Payment\ManualPaymentService;
use Database\Seeders\SettingSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(SettingSeeder::class);
    Storage::fake('public');
    Http::fake();
});

function createSampleLaptopVariant(): array
{
    $brand = Brand::query()->create(['name' => 'Lenovo', 'slug' => 'lenovo-'.uniqid()]);
    $category = Category::query()->create(['name' => 'Laptop', 'slug' => 'laptop-'.uniqid()]);
    $product = Product::query()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'ThinkPad T14',
        'slug' => 'thinkpad-t14-'.uniqid(),
        'sku' => 'T14-'.uniqid(),
        'stock_mode' => StockMode::Quantity,
        'condition' => ProductCondition::New,
        'status' => ProductStatus::Published,
        'is_laptop' => true,
        'base_price' => 8000000,
    ]);
    $variant = ProductVariant::query()->create([
        'product_id' => $product->id,
        'sku' => 'T14-16-512-'.uniqid(),
        'name' => '16GB / 512GB',
        'price' => 8000000,
        'weight_grams' => 2000,
        'stock_qty' => 5,
    ]);

    return [$product, $variant];
}

it('creates an order with manual payment method without calling external gateway', function () {
    Setting::setValue('gateway_fee_bearer', 'customer', 'payment', 'string');
    Setting::setValue('gateway_fee_flat', 5000, 'payment', 'integer');
    Setting::setValue('payment_manual_enabled', true, 'payment', 'boolean');

    [$product, $variant] = createSampleLaptopVariant();

    $order = app(CheckoutService::class)->createOrder([
        'items' => [
            ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 1],
        ],
        'fulfillment_type' => 'pickup',
        'payment_method' => 'manual',
        'guest_name' => 'Siti',
        'guest_email' => 'siti@example.com',
        'guest_phone' => '081234567890',
    ]);

    expect($order->status)->toBe(OrderStatus::WaitingPayment)
        ->and($order->payment_fee_amount)->toBe(0)
        ->and($order->latestPayment)->not->toBeNull()
        ->and($order->latestPayment->gateway)->toBe('manual')
        ->and($order->latestPayment->status)->toBe(PaymentStatus::Pending);

    Http::assertNothingSent();
});

it('rejects disabled payment methods during checkout', function () {
    [$product, $variant] = createSampleLaptopVariant();

    Setting::setValue('payment_manual_enabled', false, 'payment', 'boolean');
    Setting::setValue('payment_gateway_enabled', true, 'payment', 'boolean');

    expect(fn () => app(CheckoutService::class)->createOrder([
        'items' => [
            ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 1],
        ],
        'fulfillment_type' => 'pickup',
        'payment_method' => 'manual',
        'guest_name' => 'Siti',
        'guest_email' => 'siti@example.com',
        'guest_phone' => '081234567890',
    ]))->toThrow(DomainException::class);

    Setting::setValue('payment_manual_enabled', true, 'payment', 'boolean');
    Setting::setValue('payment_gateway_enabled', false, 'payment', 'boolean');

    expect(fn () => app(CheckoutService::class)->createOrder([
        'items' => [
            ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 1],
        ],
        'fulfillment_type' => 'pickup',
        'payment_method' => 'gateway',
        'guest_name' => 'Siti',
        'guest_email' => 'siti@example.com',
        'guest_phone' => '081234567890',
    ]))->toThrow(DomainException::class);
});

it('allows authorized customer to upload payment proof and blocks unauthorized users', function () {
    [$product, $variant] = createSampleLaptopVariant();
    $customer = User::factory()->create();
    $otherUser = User::factory()->create();

    $order = app(CheckoutService::class)->createOrder([
        'items' => [
            ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 1],
        ],
        'fulfillment_type' => 'pickup',
        'payment_method' => 'manual',
    ], $customer);

    $this->actingAs($otherUser)
        ->post(route('orders.payment-proof.store', $order->order_number), [
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])
        ->assertForbidden();

    $this->actingAs($customer)
        ->post(route('orders.payment-proof.store', $order->order_number), [
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
            'sender_name' => 'Budi Transfer',
        ])
        ->assertRedirect();

    $payment = $order->latestPayment->fresh();
    expect($payment->proof_path)->not->toBeNull()
        ->and($payment->sender_name)->toBe('Budi Transfer')
        ->and($payment->proof_uploaded_at)->not->toBeNull();

    Storage::disk('public')->assertExists($payment->proof_path);
});

it('allows admin to reject and confirm manual payment', function () {
    [$product, $variant] = createSampleLaptopVariant();
    $customer = User::factory()->create();
    $admin = User::factory()->create();

    $order = app(CheckoutService::class)->createOrder([
        'items' => [
            ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 1],
        ],
        'fulfillment_type' => 'pickup',
        'payment_method' => 'manual',
    ], $customer);

    $manualService = app(ManualPaymentService::class);
    $manualService->uploadProof($order, UploadedFile::fake()->image('bukti1.png'), 'Budi');

    $manualService->rejectProof($order, 'Nominal kurang Rp 10.000', $admin);

    $payment = $order->latestPayment->fresh();
    expect($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->rejection_reason)->toBe('Nominal kurang Rp 10.000')
        ->and($payment->verified_by)->toBe($admin->id);

    $manualService->uploadProof($order, UploadedFile::fake()->image('bukti2.png'), 'Budi');
    expect($order->latestPayment->fresh()->rejection_reason)->toBeNull();

    $manualService->confirmPayment($order, $admin);

    $order->refresh();
    $payment->refresh();

    expect($order->status)->toBe(OrderStatus::Paid)
        ->and($order->paid_at)->not->toBeNull()
        ->and($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->verified_by)->toBe($admin->id)
        ->and($payment->verified_at)->not->toBeNull();
});

it('allows uploading manual payment proof directly during checkout', function () {
    [$product, $variant] = createSampleLaptopVariant();
    $customer = User::factory()->create();

    $this->actingAs($customer)
        ->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])
        ->assertRedirect();

    $this->actingAs($customer)
        ->post('/checkout', [
            'fulfillment_type' => 'pickup',
            'payment_method' => 'manual',
            'guest_name' => 'Andi',
            'guest_email' => 'andi@example.com',
            'guest_phone' => '081234567890',
            'address' => [
                'recipient_name' => '',
                'phone' => '',
                'province_name' => '',
                'city_name' => '',
                'district_name' => '',
                'postal_code' => '',
                'rajaongkir_destination_id' => '',
                'address_line' => '',
            ],
            'courier' => '',
            'service' => '',
            'sender_name' => 'Andi Wijaya',
            'payment_proof' => UploadedFile::fake()->image('bukti-checkout.jpg'),
        ])
        ->assertRedirect();

    $payment = Payment::query()->latest('id')->first();
    expect($payment)->not->toBeNull()
        ->and($payment->gateway)->toBe('manual')
        ->and($payment->sender_name)->toBe('Andi Wijaya')
        ->and($payment->proof_path)->not->toBeNull();

    Storage::disk('public')->assertExists($payment->proof_path);
});
