<?php

namespace App\Services\Order;

use App\Contracts\PaymentGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\StockMode;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Inventory\StockReservationService;
use App\Services\Notification\TransactionalMailService;
use App\Services\Shipping\ShippingCalculatorService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutService
{
    public function __construct(
        private readonly StockReservationService $stockReservationService,
        private readonly ShippingCalculatorService $shippingCalculatorService,
        private readonly PaymentGateway $paymentGateway,
        private readonly TransactionalMailService $transactionalMailService,
    ) {}

    /**
     * Create an order atomically with server-side price, shipping, and stock reservation.
     *
     * @param  array{
     *   items: list<array{product_id: int, product_variant_id?: ?int, product_unit_id?: ?int, quantity: int}>,
     *   fulfillment_type: string,
     *   payment_method?: ?string,
     *   address?: array<string, mixed>,
     *   courier?: ?string,
     *   service?: ?string,
     *   use_extra_packing?: bool,
     *   voucher_code?: ?string,
     *   guest_name?: ?string,
     *   guest_email?: ?string,
     *   guest_phone?: ?string,
     *   notes?: ?string,
     *   payment_expiry_hours?: int,
     *   create_payment_session?: bool,
     * }  $input
     */
    public function createOrder(array $input, ?User $user = null): Order
    {
        $rawItems = $input['items'] ?? [];
        if ($rawItems === []) {
            throw new DomainException('Keranjang belanja kosong.');
        }

        $fulfillmentType = $input['fulfillment_type'] ?? 'delivery';
        if (! in_array($fulfillmentType, ['delivery', 'pickup'], true)) {
            throw new DomainException('Metode pengiriman tidak valid.');
        }

        if ($fulfillmentType === 'pickup' && ! (bool) Setting::getValue('pickup_enabled', true)) {
            throw new DomainException('Opsi ambil di toko sedang tidak tersedia.');
        }

        $gatewayEnabled = (bool) Setting::getValue('payment_gateway_enabled', true);
        $manualEnabled = (bool) Setting::getValue('payment_manual_enabled', true);

        if (! $gatewayEnabled && ! $manualEnabled) {
            throw new DomainException('Semua metode pembayaran sedang dinonaktifkan.');
        }

        $paymentMethod = $input['payment_method'] ?? ($gatewayEnabled ? 'gateway' : 'manual');
        if (! in_array($paymentMethod, ['gateway', 'manual'], true)) {
            throw new DomainException('Metode pembayaran tidak valid.');
        }

        if ($paymentMethod === 'gateway' && ! $gatewayEnabled) {
            throw new DomainException('Metode pembayaran otomatis sedang tidak tersedia.');
        }

        if ($paymentMethod === 'manual' && ! $manualEnabled) {
            throw new DomainException('Metode pembayaran transfer manual sedang tidak tersedia.');
        }

        $order = DB::transaction(function () use ($input, $rawItems, $fulfillmentType, $paymentMethod, $user): Order {
            $resolvedItems = [];
            $subtotalAmount = 0;
            $laptopSubtotal = 0;
            $itemsWeightGrams = 0;

            foreach ($rawItems as $rawItem) {
                $product = Product::query()->findOrFail($rawItem['product_id']);
                $quantity = max(1, (int) ($rawItem['quantity'] ?? 1));

                $variant = null;
                $unit = null;

                if ($product->stock_mode === StockMode::PerUnit) {
                    $unitId = $rawItem['product_unit_id'] ?? null;
                    if (! $unitId) {
                        throw new DomainException("Unit wajib dipilih untuk {$product->name}.");
                    }
                    $unit = ProductUnit::query()->findOrFail($unitId);
                    if ($unit->product_id !== $product->id) {
                        throw new DomainException('Unit tidak cocok dengan produk.');
                    }
                    $quantity = 1;
                    $unitPrice = $unit->selling_price;
                    $weightGrams = $unit->weight_grams;
                    $variantName = "Unit {$unit->unit_code} (Grade ".strtoupper($unit->grade->value).')';
                    $sku = $unit->unit_code;
                    $warrantyDuration = $unit->warranty_duration_months;
                    $serialNumber = $unit->serial_number;
                } else {
                    $variantId = $rawItem['product_variant_id'] ?? null;
                    if (! $variantId) {
                        throw new DomainException("Varian wajib dipilih untuk {$product->name}.");
                    }
                    $variant = ProductVariant::query()->findOrFail($variantId);
                    if ($variant->product_id !== $product->id) {
                        throw new DomainException('Varian tidak cocok dengan produk.');
                    }
                    $unitPrice = $variant->price;
                    $weightGrams = $variant->weight_grams;
                    $variantName = $variant->name;
                    $sku = $variant->sku;
                    $warrantyDuration = $product->warranty_duration_months;
                    $serialNumber = null;
                }

                $lineSubtotal = $unitPrice * $quantity;
                $subtotalAmount += $lineSubtotal;
                $itemsWeightGrams += $weightGrams * $quantity;

                if ($product->is_laptop) {
                    $laptopSubtotal += $lineSubtotal;
                }

                $resolvedItems[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'unit' => $unit,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                    'weight_grams' => $weightGrams,
                    'variant_name' => $variantName,
                    'sku' => $sku,
                    'warranty_duration' => $warrantyDuration,
                    'serial_number' => $serialNumber,
                ];
            }

            $discountAmount = 0;
            $voucherCode = isset($input['voucher_code']) ? strtoupper(trim((string) $input['voucher_code'])) : null;
            if (filled($voucherCode)) {
                $voucher = Voucher::query()->lockForUpdate()->where('code', $voucherCode)->first();
                if (! $voucher || ! $voucher->isValidForAmount($subtotalAmount)) {
                    throw new DomainException("Kode voucher {$voucherCode} tidak valid atau belum memenuhi syarat.");
                }
                $discountAmount = $voucher->calculateDiscount($subtotalAmount);
                $voucher->increment('used_count');
            } else {
                $voucherCode = null;
            }

            $subtotalAfterDiscount = max(0, $subtotalAmount - $discountAmount);
            $totalWeightGrams = $this->shippingCalculatorService->calculateTotalWeightGrams($itemsWeightGrams, $fulfillmentType);

            $shippingAmount = 0;
            $shippingSubsidy = 0;
            $shippingCourier = null;
            $shippingServiceName = null;
            $shippingEtd = null;

            if ($fulfillmentType === 'delivery') {
                $address = $input['address'] ?? [];
                $destinationId = (string) ($address['rajaongkir_destination_id'] ?? '');
                $courier = (string) ($input['courier'] ?? '');
                $serviceCode = (string) ($input['service'] ?? '');

                if ($destinationId === '' || $courier === '' || $serviceCode === '') {
                    throw new DomainException('Alamat tujuan dan layanan kurir wajib dipilih.');
                }

                $rate = $this->shippingCalculatorService->resolveSelectedRate(
                    destinationId: $destinationId,
                    totalWeightGrams: $totalWeightGrams,
                    courierCode: $courier,
                    serviceCode: $serviceCode,
                );

                $shippingAmount = $rate->cost;
                $shippingCourier = $rate->courierCode;
                $shippingServiceName = $rate->serviceCode;
                $shippingEtd = $rate->etd;
                $shippingSubsidy = $this->shippingCalculatorService->calculateShippingSubsidy(
                    $subtotalAfterDiscount,
                    $shippingAmount,
                    $fulfillmentType,
                );
            }

            $insuranceAmount = $this->shippingCalculatorService->calculateInsuranceAmount($laptopSubtotal, $fulfillmentType);
            $packingAmount = $this->shippingCalculatorService->calculateExtraPackingAmount(
                (bool) ($input['use_extra_packing'] ?? false),
                $fulfillmentType,
            );

            $paymentFeeAmount = 0;
            if ($paymentMethod === 'gateway' && Setting::getValue('gateway_fee_bearer', 'store') === 'customer') {
                $paymentFeeAmount = (int) Setting::getValue('gateway_fee_flat', 0);
            }

            $netShipping = max(0, $shippingAmount - $shippingSubsidy);
            $grandTotal = max(0, $subtotalAfterDiscount + $netShipping + $insuranceAmount + $packingAmount + $paymentFeeAmount);

            $expiryHours = (int) ($input['payment_expiry_hours'] ?? Setting::getValue('payment_expiry_hours_va', 24));
            $expiresAt = now()->addHours(max(1, $expiryHours));

            $order = Order::query()->create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user?->id,
                'guest_name' => $input['guest_name'] ?? $user?->name,
                'guest_email' => $input['guest_email'] ?? $user?->email,
                'guest_phone' => $input['guest_phone'] ?? $user?->phone,
                'status' => OrderStatus::WaitingPayment,
                'fulfillment_type' => $fulfillmentType,
                'shipping_address_snapshot' => $input['address'] ?? null,
                'shipping_courier' => $shippingCourier,
                'shipping_service' => $shippingServiceName,
                'shipping_etd' => $shippingEtd,
                'total_weight_grams' => $totalWeightGrams,
                'subtotal_amount' => $subtotalAmount,
                'discount_amount' => $discountAmount,
                'shipping_amount' => $shippingAmount,
                'shipping_subsidy_amount' => $shippingSubsidy,
                'insurance_amount' => $insuranceAmount,
                'packing_amount' => $packingAmount,
                'payment_fee_amount' => $paymentFeeAmount,
                'grand_total' => $grandTotal,
                'voucher_code' => $voucherCode,
                'notes' => $input['notes'] ?? null,
                'payment_expires_at' => $expiresAt,
            ]);

            foreach ($resolvedItems as $entry) {
                $order->items()->create([
                    'product_id' => $entry['product']->id,
                    'product_variant_id' => $entry['variant']?->id,
                    'product_unit_id' => $entry['unit']?->id,
                    'product_name_snapshot' => $entry['product']->name,
                    'variant_name_snapshot' => $entry['variant_name'],
                    'sku_snapshot' => $entry['sku'],
                    'serial_number' => $entry['serial_number'],
                    'unit_price' => $entry['unit_price'],
                    'quantity' => $entry['quantity'],
                    'subtotal' => $entry['subtotal'],
                    'weight_grams' => $entry['weight_grams'],
                    'warranty_type' => $entry['product']->warranty_type,
                    'warranty_duration_months' => $entry['warranty_duration'],
                    'is_laptop' => $entry['product']->is_laptop,
                ]);
            }

            $this->stockReservationService->reserveForOrder(
                $order,
                array_map(static fn (array $e): array => [
                    'product' => $e['product'],
                    'variant' => $e['variant'],
                    'unit' => $e['unit'],
                    'quantity' => $e['quantity'],
                ], $resolvedItems),
            );

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'actor_id' => $user?->id,
                'from_status' => null,
                'to_status' => OrderStatus::WaitingPayment,
                'notes' => 'Pesanan dibuat',
                'created_at' => now(),
            ]);

            $createSession = (bool) ($input['create_payment_session'] ?? true);
            if ($createSession) {
                if ($paymentMethod === 'manual') {
                    Payment::query()->create([
                        'order_id' => $order->id,
                        'gateway' => 'manual',
                        'gateway_order_id' => 'MANUAL-'.$order->order_number,
                        'payment_method' => 'bank_transfer_manual',
                        'amount' => $order->grand_total,
                        'status' => PaymentStatus::Pending,
                        'expires_at' => $expiresAt,
                    ]);
                } else {
                    $session = $this->paymentGateway->createTransaction($order);

                    Payment::query()->create([
                        'order_id' => $order->id,
                        'gateway' => $this->paymentGateway->name(),
                        'gateway_order_id' => $session->gatewayOrderId,
                        'snap_token' => $session->snapToken,
                        'redirect_url' => $session->redirectUrl,
                        'amount' => $order->grand_total,
                        'status' => PaymentStatus::Pending,
                        'expires_at' => $expiresAt,
                        'raw_response' => $session->rawResponse,
                    ]);
                }
            }

            return $order->load(['items', 'latestPayment']);
        });

        $this->transactionalMailService->sendOrderCreated($order);

        return $order;
    }

    private function generateOrderNumber(): string
    {
        return 'ANDX-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
    }
}
