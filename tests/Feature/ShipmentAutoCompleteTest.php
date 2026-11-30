<?php

use App\Enums\OrderStatus;
use App\Mail\OrderNotificationMail;
use App\Models\Order;
use App\Models\Shipment;
use Database\Seeders\SettingSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    $this->seed(SettingSeeder::class);
    config()->set('services.rajaongkir.api_key', 'test-rajaongkir-key');
    config()->set('services.rajaongkir.base_url', 'https://rajaongkir.komerce.id/api/v1');
});

it('automatically marks shipped orders as completed when courier tracking reports DELIVERED', function (): void {
    Mail::fake();

    Http::fake([
        'https://rajaongkir.komerce.id/api/v1/track/waybill' => Http::response([
            'meta' => ['code' => 200, 'status' => 'success'],
            'data' => [
                'delivered' => true,
                'summary' => ['status' => 'DELIVERED'],
                'manifest' => [
                    [
                        'manifest_description' => 'Paket telah diterima',
                        'manifest_date' => '2026-11-30',
                        'manifest_time' => '12:00:00',
                        'city_name' => 'CIPUTAT',
                    ],
                ],
            ],
        ], 200),
    ]);

    $order = Order::query()->create([
        'order_number' => 'ANDX-AUTO-DONE-1',
        'guest_name' => 'Raka',
        'guest_email' => 'raka@example.com',
        'guest_phone' => '081234567890',
        'status' => OrderStatus::Shipped,
        'fulfillment_type' => 'delivery',
        'subtotal_amount' => 10000000,
        'grand_total' => 10000000,
        'shipped_at' => now()->subDay(),
    ]);

    $shipment = Shipment::query()->create([
        'order_id' => $order->id,
        'courier' => 'jnt',
        'service' => 'EZ',
        'tracking_number' => 'JY2209462356',
    ]);

    $this->artisan('shipments:refresh-tracking')->assertExitCode(0);

    $order->refresh();
    $shipment->refresh();

    expect($order->status)->toBe(OrderStatus::Completed)
        ->and($order->completed_at)->not->toBeNull()
        ->and($shipment->tracking_status)->toBe('DELIVERED')
        ->and($shipment->delivered_at)->not->toBeNull();

    Mail::assertQueued(OrderNotificationMail::class, fn (OrderNotificationMail $mail): bool => $mail->hasTo('raka@example.com')
        && $mail->order->id === $order->id
        && $mail->eventType === 'completed');
});
