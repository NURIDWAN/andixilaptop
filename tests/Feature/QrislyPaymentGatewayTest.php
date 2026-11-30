<?php

use App\Contracts\PaymentGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Services\Payment\QrislyPaymentGateway;
use Database\Seeders\SettingSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed(SettingSeeder::class);
    config()->set('services.payment_driver', 'qrisly');
    config()->set('services.qrisly.api_key', 'qrisly-test-api-key');
    config()->set('services.qrisly.callback_key', 'qrisly-test-callback-key');
    config()->set('services.qrisly.qris_id', '12345');
    config()->set('services.qrisly.base_url', 'https://api-sandbox.collaborator.komerce.id/user');
});

it('resolves QrislyPaymentGateway when payment_driver is qrisly', function (): void {
    expect(app(PaymentGateway::class))->toBeInstanceOf(QrislyPaymentGateway::class);
});

it('creates a dynamic QRIS transaction via QRISLY API using X-API-Key authentication', function (): void {
    Http::fake([
        'https://api-sandbox.collaborator.komerce.id/user/api/v1/qrisly/generate-qris' => Http::response([
            'meta' => ['code' => 200, 'status' => 'success', 'message' => 'QRIS successfully generated'],
            'data' => [
                'history_id' => 1778,
                'qris_string' => '000201021126360011com.test.qris523014133123123',
                'original_amount' => 15000000,
                'final_amount' => 15000123,
                'payment_status' => 'unpaid',
            ],
        ], 200),
    ]);

    $order = Order::query()->create([
        'order_number' => 'ANDX-QRIS-001',
        'guest_name' => 'Raka',
        'guest_email' => 'raka@example.com',
        'guest_phone' => '081234567890',
        'status' => OrderStatus::WaitingPayment,
        'fulfillment_type' => 'pickup',
        'subtotal_amount' => 15000000,
        'grand_total' => 15000000,
    ]);

    $session = app(PaymentGateway::class)->createTransaction($order);

    expect($session->gatewayOrderId)->toBe('1778')
        ->and($session->snapToken)->toBeNull()
        ->and($session->rawResponse['data']['qris_string'])->toBe('000201021126360011com.test.qris523014133123123');

    Http::assertSent(function ($request): bool {
        return $request->url() === 'https://api-sandbox.collaborator.komerce.id/user/api/v1/qrisly/generate-qris'
            && $request->header('X-API-Key')[0] === 'qrisly-test-api-key'
            && $request['qris_id'] === 12345
            && $request['amount'] === 15000000
            && $request['output_type'] === 'string';
    });
});

it('rejects QRISLY webhook with invalid X-Callback-Api-Key HMAC signature', function (): void {
    $payload = json_encode([
        'history_id' => '1778',
        'payment_status' => 'paid',
    ], JSON_THROW_ON_ERROR);

    $this->call(
        method: 'POST',
        uri: route('webhooks.qrisly'),
        server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CALLBACK_API_KEY' => 'invalid-signature',
        ],
        content: $payload,
    )->assertStatus(401);
});

it('processes valid QRISLY webhook, verifies payment status via API, and is idempotent', function (): void {
    Http::fake([
        'https://api-sandbox.collaborator.komerce.id/user/api/v1/qrisly/payment-status/1778' => Http::response([
            'meta' => ['code' => 200, 'status' => 'success'],
            'data' => [
                'history_id' => 1778,
                'amount' => 12500111,
                'payment_status' => 'paid',
            ],
        ], 200),
    ]);

    $order = Order::query()->create([
        'order_number' => 'ANDX-QRIS-002',
        'guest_name' => 'Dina',
        'guest_email' => 'dina@example.com',
        'guest_phone' => '081299990000',
        'status' => OrderStatus::WaitingPayment,
        'fulfillment_type' => 'pickup',
        'subtotal_amount' => 12500000,
        'grand_total' => 12500000,
    ]);

    $payment = Payment::query()->create([
        'order_id' => $order->id,
        'gateway' => 'qrisly',
        'gateway_order_id' => '1778',
        'amount' => 12500000,
        'status' => PaymentStatus::Pending,
        'raw_response' => [
            'data' => [
                'history_id' => 1778,
                'qris_string' => '000201021126360011com.test.qris',
                'final_amount' => 12500111,
            ],
        ],
    ]);

    $rawBody = json_encode([
        'history_id' => '1778',
        'transaction_id' => 'TRX-1778',
        'payment_status' => 'paid',
    ], JSON_THROW_ON_ERROR);
    $signature = hash_hmac('sha256', $rawBody, 'qrisly-test-callback-key');

    $this->call(
        method: 'POST',
        uri: route('webhooks.qrisly'),
        server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CALLBACK_API_KEY' => $signature,
        ],
        content: $rawBody,
    )->assertOk();

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Paid);

    // Duplicate webhook should remain idempotent
    $this->call(
        method: 'POST',
        uri: route('webhooks.qrisly'),
        server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CALLBACK_API_KEY' => $signature,
        ],
        content: $rawBody,
    )->assertOk();

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);
});

it('renders QRIS QR data URI on order show page when QRISLY payment is waiting', function (): void {
    config()->set('inertia.testing.ensure_pages_exist', false);
    $user = User::factory()->create();
    $order = Order::query()->create([
        'order_number' => 'ANDX-QRIS-003',
        'user_id' => $user->id,
        'guest_name' => 'Sari',
        'guest_email' => 'sari@example.com',
        'guest_phone' => '081211112222',
        'status' => OrderStatus::WaitingPayment,
        'fulfillment_type' => 'pickup',
        'subtotal_amount' => 10000000,
        'grand_total' => 10000000,
    ]);

    Payment::query()->create([
        'order_id' => $order->id,
        'gateway' => 'qrisly',
        'gateway_order_id' => '1889',
        'amount' => 10000000,
        'status' => PaymentStatus::Pending,
        'raw_response' => [
            'data' => [
                'history_id' => 1889,
                'qris_string' => '000201021126360011com.test.qris.show',
                'final_amount' => 10000250,
            ],
        ],
    ]);

    $response = $this->actingAs($user)->get(route('orders.show', $order->order_number));
    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Orders/Show')
            ->where('order.payment.gateway', 'qrisly')
            ->where('order.payment.qris_amount', 10000250)
            ->where('order.payment.qris_qr_data_uri', fn ($uri): bool => is_string($uri) && str_starts_with($uri, 'data:image/svg+xml'))
        );
});

it('uploads static QRIS to QRISLY and uses saved qris_id from Setting', function (): void {
    Storage::fake('public');

    Http::fake([
        'https://api-sandbox.collaborator.komerce.id/user/api/v1/qrisly/upload-qris' => Http::response([
            'qris_id' => 98765,
            'name' => 'Andixi Laptop',
            'merchant_name' => 'ANDIXI STORE',
        ], 200),
        'https://api-sandbox.collaborator.komerce.id/user/api/v1/qrisly/generate-qris' => Http::response([
            'meta' => ['code' => 200, 'status' => 'success'],
            'data' => [
                'history_id' => 2001,
                'qris_string' => '000201021126360011com.test.uploaded',
                'original_amount' => 5000000,
                'final_amount' => 5000012,
                'payment_status' => 'unpaid',
            ],
        ], 200),
    ]);

    $fakeQris = UploadedFile::fake()->image('static-qris.png', 500, 500);
    $path = Storage::disk('public')->putFile('qris', $fakeQris);

    $gateway = app(QrislyPaymentGateway::class);
    $uploaded = $gateway->uploadStaticQris(Storage::disk('public')->path($path), 'Andixi Laptop');

    expect($uploaded['qris_id'])->toBe('98765')
        ->and($uploaded['merchant_name'])->toBe('ANDIXI STORE');

    Http::assertSent(fn ($request): bool => $request->url() === 'https://api-sandbox.collaborator.komerce.id/user/api/v1/qrisly/upload-qris'
        && str_contains($request->body(), 'name="qris_image"'));

    config()->set('services.qrisly.qris_id', '');
    Setting::setValue('qrisly_qris_id', $uploaded['qris_id'], 'payment', 'string');

    $order = Order::query()->create([
        'order_number' => 'ANDX-QRIS-004',
        'guest_name' => 'Tono',
        'guest_email' => 'tono@example.com',
        'guest_phone' => '081233334444',
        'status' => OrderStatus::WaitingPayment,
        'fulfillment_type' => 'pickup',
        'subtotal_amount' => 5000000,
        'grand_total' => 5000000,
    ]);

    $session = $gateway->createTransaction($order);

    expect($session->gatewayOrderId)->toBe('2001');
    Http::assertSent(fn ($request): bool => $request->url() === 'https://api-sandbox.collaborator.komerce.id/user/api/v1/qrisly/generate-qris'
        && $request['qris_id'] === 98765);
});

it('polls payment status endpoint and transitions waiting QRISLY order to paid', function (): void {
    Http::fake([
        'https://api-sandbox.collaborator.komerce.id/user/api/v1/qrisly/payment-status/3001' => Http::response([
            'meta' => ['code' => 200, 'status' => 'success'],
            'data' => [
                'history_id' => 3001,
                'amount' => 9000123,
                'payment_status' => 'paid',
            ],
        ], 200),
    ]);

    $user = User::factory()->create();
    $order = Order::query()->create([
        'order_number' => 'ANDX-QRIS-POLL-1',
        'user_id' => $user->id,
        'guest_name' => $user->name,
        'guest_email' => $user->email,
        'guest_phone' => '081255556666',
        'status' => OrderStatus::WaitingPayment,
        'fulfillment_type' => 'pickup',
        'subtotal_amount' => 9000000,
        'grand_total' => 9000000,
    ]);

    Payment::query()->create([
        'order_id' => $order->id,
        'gateway' => 'qrisly',
        'gateway_order_id' => '3001',
        'amount' => 9000000,
        'status' => PaymentStatus::Pending,
        'raw_response' => [
            'data' => [
                'history_id' => 3001,
                'final_amount' => 9000123,
            ],
        ],
    ]);

    $this->actingAs($user)
        ->getJson(route('orders.payment-status', $order->order_number))
        ->assertOk()
        ->assertJson([
            'status' => 'paid',
            'payment_status' => 'paid',
        ]);

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);
});
