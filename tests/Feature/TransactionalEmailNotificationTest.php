<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Enums\WarrantyType;
use App\Mail\OrderNotificationMail;
use App\Mail\SupportNotificationMail;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Services\Order\CheckoutService;
use App\Services\Order\OrderFulfillmentService;
use App\Services\Payment\PaymentWebhookService;
use Database\Seeders\SettingSeeder;
use Illuminate\Mail\Transport\ResendTransport;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    $this->seed(SettingSeeder::class);
    Setting::setValue('store_email', 'admin@andixilaptop.id', 'store', 'string');
});

it('configures Laravel resend mailer using the resend-php SDK transport', function (): void {
    config()->set('services.resend.key', 're_test_dummy_key');

    $mailer = Mail::mailer('resend');
    $transport = $mailer->getSymfonyTransport();

    expect($transport)->toBeInstanceOf(ResendTransport::class);
});

it('queues customer and admin emails when a new order is created, paid, shipped, and completed', function (): void {
    Mail::fake();

    $brand = Brand::query()->create(['name' => 'Asus', 'slug' => 'asus']);
    $category = Category::query()->create(['name' => 'Laptop', 'slug' => 'laptop-asus']);
    $product = Product::query()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'Asus Zenbook 14',
        'slug' => 'asus-zenbook-14',
        'sku' => 'ASUS-ZB14',
        'stock_mode' => StockMode::Quantity,
        'condition' => ProductCondition::New,
        'status' => ProductStatus::Published,
        'is_laptop' => true,
        'warranty_type' => WarrantyType::Official,
        'warranty_duration_months' => 12,
        'base_price' => 14000000,
    ]);
    $variant = ProductVariant::query()->create([
        'product_id' => $product->id,
        'sku' => 'ZB14-16-512',
        'name' => '16GB / 512GB',
        'price' => 14000000,
        'weight_grams' => 2000,
        'stock_qty' => 5,
    ]);

    $customer = User::factory()->create(['email' => 'pembeli@example.com', 'phone' => '081234567890']);

    $checkout = app(CheckoutService::class);
    $order = $checkout->createOrder([
        'items' => [[
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]],
        'fulfillment_type' => 'pickup',
        'guest_name' => $customer->name,
        'guest_email' => $customer->email,
        'guest_phone' => '081234567890',
        'create_payment_session' => false,
    ], $customer);

    Mail::assertQueued(OrderNotificationMail::class, function (OrderNotificationMail $mail) use ($order): bool {
        return $mail->hasTo('pembeli@example.com')
            && $mail->order->id === $order->id
            && $mail->eventType === 'created';
    });

    Mail::assertQueued(OrderNotificationMail::class, function (OrderNotificationMail $mail) use ($order): bool {
        return $mail->hasTo('admin@andixilaptop.id')
            && $mail->order->id === $order->id
            && $mail->eventType === 'admin_new_order';
    });

    // Simulate payment paid transition
    app(PaymentWebhookService::class)->applyOrderTransition($order, PaymentStatus::Paid);

    Mail::assertQueued(OrderNotificationMail::class, function (OrderNotificationMail $mail) use ($order): bool {
        return $mail->hasTo('pembeli@example.com')
            && $mail->order->id === $order->id
            && $mail->eventType === 'paid';
    });

    Mail::assertQueued(OrderNotificationMail::class, function (OrderNotificationMail $mail) use ($order): bool {
        return $mail->hasTo('admin@andixilaptop.id')
            && $mail->order->id === $order->id
            && $mail->eventType === 'admin_paid_order';
    });

    // Assign serial & ship order
    $fulfillment = app(OrderFulfillmentService::class);
    $orderItem = $order->items()->firstOrFail();
    $fulfillment->assignSerialNumbers($order, [$orderItem->id => 'SN-ZB14-0001']);

    $shippedOrder = $fulfillment->markAsShipped($order, 'jne', 'REG', 'JNE123456789');

    Mail::assertQueued(OrderNotificationMail::class, function (OrderNotificationMail $mail) use ($shippedOrder): bool {
        return $mail->hasTo('pembeli@example.com')
            && $mail->order->id === $shippedOrder->id
            && $mail->eventType === 'shipped';
    });

    // Complete order
    $fulfillment->markAsCompleted($shippedOrder);

    Mail::assertQueued(OrderNotificationMail::class, function (OrderNotificationMail $mail) use ($shippedOrder): bool {
        return $mail->hasTo('pembeli@example.com')
            && $mail->order->id === $shippedOrder->id
            && $mail->eventType === 'completed';
    });

    // Verify Blade HTML rendering works cleanly
    $rendered = (new OrderNotificationMail($shippedOrder, 'shipped'))->render();
    expect($rendered)->toContain($shippedOrder->order_number)
        ->and($rendered)->toContain('JNE123456789');
});

it('queues cancellation email when an order is cancelled', function (): void {
    Mail::fake();

    $order = Order::query()->create([
        'order_number' => 'ANDX-CANCEL-MAIL-1',
        'guest_name' => 'Budi',
        'guest_email' => 'budi@example.com',
        'guest_phone' => '081200000001',
        'status' => OrderStatus::WaitingPayment,
        'fulfillment_type' => 'pickup',
        'subtotal_amount' => 5000000,
        'grand_total' => 5000000,
    ]);

    app(OrderFulfillmentService::class)->cancelOrder($order, 'Dibatalkan oleh pelanggan');

    Mail::assertQueued(OrderNotificationMail::class, function (OrderNotificationMail $mail) use ($order): bool {
        return $mail->hasTo('budi@example.com')
            && $mail->order->id === $order->id
            && $mail->eventType === 'cancelled'
            && $mail->reason === 'Dibatalkan oleh pelanggan';
    });
});

it('queues emails for service booking and contact form submissions', function (): void {
    Mail::fake();

    $this->post(route('services.booking'), [
        'customer_name' => 'Siti Aminah',
        'customer_phone' => '081234567899',
        'customer_email' => 'siti@example.com',
        'device_brand_model' => 'ThinkPad T480',
        'service_method' => 'workshop',
        'issue_description' => 'Keyboard beberapa tombol tidak berfungsi.',
    ])->assertRedirect()->assertSessionHasNoErrors();

    Mail::assertQueued(SupportNotificationMail::class, fn (SupportNotificationMail $mail): bool => $mail->hasTo('siti@example.com'));
    Mail::assertQueued(SupportNotificationMail::class, fn (SupportNotificationMail $mail): bool => $mail->hasTo('admin@andixilaptop.id'));

    $this->post(route('contact.submit'), [
        'name' => 'Andi Wijaya',
        'phone' => '081299998888',
        'email' => 'andi@example.com',
        'subject' => 'Tanya stok laptop',
        'message' => 'Apakah unit ThinkPad X1 Carbon masih tersedia?',
    ])->assertRedirect();

    Mail::assertQueued(SupportNotificationMail::class, function (SupportNotificationMail $mail): bool {
        return $mail->hasTo('admin@andixilaptop.id')
            && str_contains($mail->subjectLine, 'Tanya stok laptop');
    });
});

it('forwards order received notifications to configured store forwarding emails and respects toggles', function (): void {
    Mail::fake();

    Setting::setValue('order_notification_emails', ['owner@andixilaptop.id', 'gudang@andixilaptop.id'], 'notification', 'json');
    Setting::setValue('notify_store_on_order_received', true, 'notification', 'boolean');
    Setting::setValue('notify_customer_on_order_received', false, 'notification', 'boolean');

    $order = Order::query()->create([
        'order_number' => 'ANDX-FWD-MAIL-1',
        'guest_name' => 'Rudi',
        'guest_email' => 'rudi@example.com',
        'guest_phone' => '081200000002',
        'status' => OrderStatus::WaitingPayment,
        'fulfillment_type' => 'pickup',
        'subtotal_amount' => 7000000,
        'grand_total' => 7000000,
    ]);

    app(PaymentWebhookService::class)->applyOrderTransition($order, PaymentStatus::Paid);

    Mail::assertQueued(OrderNotificationMail::class, fn (OrderNotificationMail $mail): bool => $mail->hasTo('owner@andixilaptop.id') && $mail->eventType === 'admin_paid_order');
    Mail::assertQueued(OrderNotificationMail::class, fn (OrderNotificationMail $mail): bool => $mail->hasTo('gudang@andixilaptop.id') && $mail->eventType === 'admin_paid_order');
    Mail::assertNotQueued(OrderNotificationMail::class, fn (OrderNotificationMail $mail): bool => $mail->hasTo('rudi@example.com'));

    Mail::fake();
    Setting::setValue('notify_store_on_order_received', false, 'notification', 'boolean');
    Setting::setValue('notify_customer_on_order_received', true, 'notification', 'boolean');

    $order2 = Order::query()->create([
        'order_number' => 'ANDX-FWD-MAIL-2',
        'guest_name' => 'Rina',
        'guest_email' => 'rina@example.com',
        'guest_phone' => '081200000003',
        'status' => OrderStatus::WaitingPayment,
        'fulfillment_type' => 'pickup',
        'subtotal_amount' => 8000000,
        'grand_total' => 8000000,
    ]);

    app(PaymentWebhookService::class)->applyOrderTransition($order2, PaymentStatus::Paid);

    Mail::assertQueued(OrderNotificationMail::class, fn (OrderNotificationMail $mail): bool => $mail->hasTo('rina@example.com') && $mail->eventType === 'paid');
    Mail::assertNotQueued(OrderNotificationMail::class, fn (OrderNotificationMail $mail): bool => $mail->hasTo('owner@andixilaptop.id'));
});
