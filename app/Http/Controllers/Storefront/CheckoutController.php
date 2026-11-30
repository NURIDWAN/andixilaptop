<?php

namespace App\Http\Controllers\Storefront;

use App\Contracts\ShippingService;
use App\Data\Shipping\ShippingRateRequest;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\PlaceOrderRequest;
use App\Models\Setting;
use App\Services\Cart\CartService;
use App\Services\Order\CheckoutService;
use App\Services\Payment\ManualPaymentService;
use App\Services\Shipping\ShippingCalculatorService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly CheckoutService $checkoutService,
        private readonly ShippingService $shippingService,
        private readonly ShippingCalculatorService $shippingCalculatorService,
        private readonly ManualPaymentService $manualPaymentService,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        $cart = $this->cartService->resolveCart($request);
        $summary = $this->cartService->summarize($cart);

        if ($summary['items'] === []) {
            return redirect()->route('cart.index')->with('error', 'Keranjang belanja Anda masih kosong.');
        }

        $addresses = $request->user()
            ? $request->user()->addresses()->orderByDesc('is_default')->get()
            : collect();

        $totalWeightDelivery = $this->shippingCalculatorService->calculateTotalWeightGrams(
            $summary['total_weight_grams'],
            'delivery',
        );
        $insuranceEstimate = $this->shippingCalculatorService->calculateInsuranceAmount(
            $summary['laptop_subtotal'],
            'delivery',
        );

        return Inertia::render('Checkout/Index', [
            'cart' => $summary,
            'addresses' => $addresses,
            'shippingConfig' => [
                'pickup_enabled' => (bool) Setting::getValue('pickup_enabled', true),
                'extra_packing_fee' => (int) Setting::getValue('extra_packing_fee', 25000),
                'insurance_estimate' => $insuranceEstimate,
                'total_weight_grams' => $totalWeightDelivery,
                'active_couriers' => (array) Setting::getValue('active_couriers', ['jne', 'jnt', 'pos']),
                'gateway_fee_bearer' => (string) Setting::getValue('gateway_fee_bearer', 'store'),
                'gateway_fee_flat' => (int) Setting::getValue('gateway_fee_flat', 0),
            ],
            'paymentConfig' => [
                'gateway_enabled' => (bool) Setting::getValue('payment_gateway_enabled', true),
                'manual_enabled' => (bool) Setting::getValue('payment_manual_enabled', true),
                'gateway_driver' => (string) config('services.payment_driver', 'midtrans'),
                'manual_bank_name' => (string) Setting::getValue('manual_bank_name', ''),
                'manual_bank_account_number' => (string) Setting::getValue('manual_bank_account_number', ''),
                'manual_bank_account_holder' => (string) Setting::getValue('manual_bank_account_holder', ''),
            ],
        ]);
    }

    public function store(PlaceOrderRequest $request): RedirectResponse
    {
        $cart = $this->cartService->resolveCart($request);
        $summary = $this->cartService->summarize($cart);

        if (! $cart || $summary['items'] === []) {
            return redirect()->route('cart.index')->with('error', 'Keranjang belanja kosong.');
        }

        $validated = $request->validated();

        try {
            $order = $this->checkoutService->createOrder([
                'items' => array_map(static fn (array $item): array => [
                    'product_id' => $item['product_id'],
                    'product_variant_id' => $item['variant_id'],
                    'product_unit_id' => $item['unit_id'],
                    'quantity' => $item['quantity'],
                ], $summary['items']),
                'fulfillment_type' => $validated['fulfillment_type'],
                'payment_method' => $validated['payment_method'],
                'address' => $validated['address'] ?? [],
                'courier' => $validated['courier'] ?? null,
                'service' => $validated['service'] ?? null,
                'use_extra_packing' => (bool) ($validated['use_extra_packing'] ?? false),
                'voucher_code' => $summary['voucher']['code'] ?? null,
                'guest_name' => $validated['guest_name'],
                'guest_email' => $validated['guest_email'],
                'guest_phone' => $validated['guest_phone'],
                'notes' => $validated['notes'] ?? null,
            ], $request->user());

            $cart->items()->delete();
            $cart->update(['voucher_id' => null]);

            if ($validated['payment_method'] === 'manual' && $request->hasFile('payment_proof')) {
                $this->manualPaymentService->uploadProof(
                    order: $order,
                    file: $request->file('payment_proof'),
                    senderName: $validated['sender_name'] ?? null,
                );
            }

            $recentOrders = (array) $request->session()->get('recent_order_numbers', []);
            $recentOrders[] = $order->order_number;
            $request->session()->put('recent_order_numbers', array_values(array_unique($recentOrders)));

            return redirect()->route('orders.show', $order->order_number);
        } catch (DomainException|Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function searchDestinations(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        $result = $this->shippingService->searchDestinations($query);

        return response()->json([
            'destinations' => array_map(static fn ($d): array => [
                'id' => $d->id,
                'label' => $d->label,
                'province' => $d->province,
                'city' => $d->city,
                'district' => $d->district,
                'subdistrict' => $d->subdistrict,
                'postal_code' => $d->postalCode,
            ], $result['destinations']),
            'failed' => $result['failed'],
        ]);
    }

    public function calculateRates(Request $request): JsonResponse
    {
        $destinationId = trim((string) $request->input('destination_id', ''));
        if ($destinationId === '') {
            return response()->json(['rates' => [], 'failed' => false]);
        }

        $cart = $this->cartService->resolveCart($request);
        $summary = $this->cartService->summarize($cart);

        $totalWeight = $this->shippingCalculatorService->calculateTotalWeightGrams(
            $summary['total_weight_grams'],
            'delivery',
        );

        $originId = (string) Setting::getValue('origin_destination_id', '17473');
        $activeCouriers = (array) Setting::getValue('active_couriers', ['jne', 'jnt', 'pos']);

        $result = $this->shippingService->calculateRates(new ShippingRateRequest(
            originDestinationId: $originId,
            destinationId: $destinationId,
            weightGrams: $totalWeight,
            couriers: $activeCouriers,
        ));

        return response()->json([
            'rates' => array_map(static fn ($r): array => [
                'courier_code' => $r->courierCode,
                'courier_name' => $r->courierName,
                'service_code' => $r->serviceCode,
                'service_name' => $r->serviceName,
                'cost' => $r->cost,
                'etd' => $r->etd,
                'description' => $r->description,
            ], $result['rates']),
            'failed' => $result['failed'],
        ]);
    }
}
