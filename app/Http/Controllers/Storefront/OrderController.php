<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\TrackOrderRequest;
use App\Models\Order;
use App\Models\Setting;
use App\Services\Order\InvoicePdfService;
use App\Services\Payment\ManualPaymentService;
use App\Services\Payment\PaymentWebhookService;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class OrderController extends Controller
{
    public function show(Request $request, string $orderNumber): Response
    {
        $order = Order::query()
            ->with(['items.warranty', 'items.review', 'shipment', 'latestPayment', 'statusHistories'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        $this->authorizeOrderAccess($request, $order);

        return Inertia::render('Orders/Show', [
            'order' => $this->serializeOrder($order),
            'midtrans' => [
                'client_key' => (string) config('services.midtrans.client_key'),
                'snap_js_url' => config('services.midtrans.is_production')
                    ? 'https://app.midtrans.com/snap/snap.js'
                    : 'https://app.sandbox.midtrans.com/snap/snap.js',
            ],
        ]);
    }

    public function invoice(Request $request, string $orderNumber, InvoicePdfService $pdfService): HttpResponse
    {
        $order = Order::query()
            ->with(['items.warranty', 'user', 'shipment'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        $this->authorizeOrderAccess($request, $order);

        return $pdfService->generate($order)->download("invoice-{$order->order_number}.pdf");
    }

    public function storeReview(Request $request, string $orderNumber, int $orderItemId): RedirectResponse
    {
        $order = Order::query()
            ->with('items')
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        $this->authorizeOrderAccess($request, $order);

        abort_unless($order->status === OrderStatus::Completed, 422, 'Ulasan hanya dapat diberikan setelah pesanan selesai.');

        $item = $order->items->firstWhere('id', $orderItemId);
        abort_unless($item !== null, 404);
        abort_if($item->review()->exists(), 422, 'Produk ini sudah memiliki ulasan.');

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $item->review()->create([
            'product_id' => $item->product_id,
            'user_id' => $request->user()?->id,
            'rating' => $validated['rating'],
            'title' => $validated['title'] ?? null,
            'body' => $validated['body'],
            'is_approved' => false,
            'approved_at' => null,
        ]);

        return back()->with('success', 'Ulasan berhasil dikirim dan menunggu moderasi admin.');
    }

    public function uploadPaymentProof(
        Request $request,
        string $orderNumber,
        ManualPaymentService $manualPaymentService,
    ): RedirectResponse {
        $order = Order::query()
            ->with('latestPayment')
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        $this->authorizeOrderAccess($request, $order);

        $validated = $request->validate([
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'sender_name' => ['nullable', 'string', 'max:120'],
        ], [
            'proof.required' => 'File bukti pembayaran wajib dipilih.',
            'proof.image' => 'Bukti pembayaran harus berupa file gambar.',
            'proof.mimes' => 'Format gambar yang didukung: JPG, JPEG, PNG, atau WEBP.',
            'proof.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $manualPaymentService->uploadProof(
                order: $order,
                file: $validated['proof'],
                senderName: $validated['sender_name'] ?? null,
            );

            return back()->with('success', 'Bukti pembayaran berhasil diunggah dan menunggu konfirmasi admin.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function paymentStatus(
        Request $request,
        string $orderNumber,
        PaymentWebhookService $webhookService,
    ): JsonResponse {
        $order = Order::query()
            ->with('latestPayment')
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        $this->authorizeOrderAccess($request, $order);

        $payment = $order->latestPayment;
        if (
            $order->status === OrderStatus::WaitingPayment
            && $payment !== null
            && $payment->gateway === 'qrisly'
            && $payment->status === PaymentStatus::Pending
        ) {
            try {
                $webhookService->reconcilePayment($payment);
                $order->refresh();
                $payment->refresh();
            } catch (Throwable) {
                // Keep returning current status on transient gateway errors
            }
        }

        return response()->json([
            'status' => $order->status->value,
            'payment_status' => $payment?->status->value,
        ]);
    }

    public function trackForm(Request $request): Response
    {
        $this->authorizeOrderCheck($request);

        return Inertia::render('Orders/Track', [
            'order' => null,
            'searched' => false,
        ]);
    }

    public function track(TrackOrderRequest $request): Response
    {
        $this->authorizeOrderCheck($request);

        $validated = $request->validated();
        $orderNumber = strtoupper(trim((string) $validated['order_number']));
        $contact = trim((string) $validated['contact']);

        $order = Order::query()
            ->with(['items.warranty', 'items.review', 'shipment', 'latestPayment', 'statusHistories', 'user'])
            ->where('order_number', $orderNumber)
            ->first();

        $matched = false;
        if ($order) {
            $emailMatch = strcasecmp((string) ($order->guest_email ?? $order->user?->email ?? ''), $contact) === 0;
            $cleanPhoneOrder = preg_replace('/\D+/', '', (string) $order->customerPhone()) ?? '';
            $cleanPhoneInput = preg_replace('/\D+/', '', $contact) ?? '';
            $phoneMatch = $cleanPhoneInput !== '' && $cleanPhoneOrder === $cleanPhoneInput;
            $matched = $emailMatch || $phoneMatch;
        }

        if ($order && $matched) {
            $recentOrders = (array) $request->session()->get('recent_order_numbers', []);
            $recentOrders[] = $order->order_number;
            $request->session()->put('recent_order_numbers', array_values(array_unique($recentOrders)));
        }

        return Inertia::render('Orders/Track', [
            'order' => ($order && $matched) ? $this->serializeOrder($order) : null,
            'searched' => true,
        ]);
    }

    private function authorizeOrderCheck(Request $request): void
    {
        $user = $request->user();
        if ($user && $user->roles()->exists() && ! $user->hasAnyPermission(['check_orders', 'manage_orders'])) {
            abort(403, 'Anda tidak memiliki izin untuk mengecek pesanan.');
        }
    }

    private function authorizeOrderAccess(Request $request, Order $order): void
    {
        $user = $request->user();
        if ($user && $user->can('view', $order)) {
            return;
        }

        $recentOrders = (array) $request->session()->get('recent_order_numbers', []);
        if (in_array($order->order_number, $recentOrders, true)) {
            return;
        }

        abort(403, 'Anda tidak memiliki akses ke pesanan ini. Silakan lacak dengan nomor pesanan dan email/HP Anda.');
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeOrder(Order $order): array
    {
        return [
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->getLabel(),
            'fulfillment_type' => $order->fulfillment_type,
            'shipping_courier' => $order->shipping_courier,
            'shipping_service' => $order->shipping_service,
            'shipping_etd' => $order->shipping_etd,
            'shipping_address' => $order->shipping_address_snapshot,
            'subtotal_amount' => $order->subtotal_amount,
            'discount_amount' => $order->discount_amount,
            'shipping_amount' => $order->shipping_amount,
            'shipping_subsidy_amount' => $order->shipping_subsidy_amount,
            'insurance_amount' => $order->insurance_amount,
            'packing_amount' => $order->packing_amount,
            'payment_fee_amount' => $order->payment_fee_amount,
            'grand_total' => $order->grand_total,
            'voucher_code' => $order->voucher_code,
            'payment_expires_at' => $order->payment_expires_at?->toIso8601String(),
            'paid_at' => $order->paid_at?->translatedFormat('d M Y H:i'),
            'shipped_at' => $order->shipped_at?->translatedFormat('d M Y H:i'),
            'created_at' => $order->created_at?->translatedFormat('d M Y H:i'),
            'payment' => $this->serializePayment($order),
            'shipment' => $order->shipment ? [
                'courier' => $order->shipment->courier,
                'service' => $order->shipment->service,
                'tracking_number' => $order->shipment->tracking_number,
                'tracking_status' => $order->shipment->tracking_status,
                'tracking_payload' => $order->shipment->tracking_payload,
            ] : null,
            'items' => $order->items->map(static fn ($item): array => [
                'id' => $item->id,
                'product_name' => $item->product_name_snapshot,
                'variant_name' => $item->variant_name_snapshot,
                'sku' => $item->sku_snapshot,
                'serial_number' => $item->serial_number,
                'unit_price' => $item->unit_price,
                'quantity' => $item->quantity,
                'subtotal' => $item->subtotal,
                'warranty_label' => $item->warranty_type->getLabel().' ('.$item->warranty_duration_months.' Bln)',
                'review' => $item->review ? [
                    'rating' => $item->review->rating,
                    'title' => $item->review->title,
                    'body' => $item->review->body,
                    'is_approved' => $item->review->is_approved,
                ] : null,
            ])->all(),
            'histories' => $order->statusHistories->map(static fn ($h): array => [
                'to_status_label' => $h->to_status->getLabel(),
                'notes' => $h->notes,
                'created_at' => $h->created_at?->translatedFormat('d M Y H:i'),
            ])->all(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function serializePayment(Order $order): ?array
    {
        $payment = $order->latestPayment;
        if (! $payment) {
            return null;
        }

        $raw = is_array($payment->raw_response) ? $payment->raw_response : [];
        $qrisData = is_array($raw['data'] ?? null) ? $raw['data'] : $raw;
        $qrisString = isset($qrisData['qris_string']) && is_string($qrisData['qris_string'])
            ? $qrisData['qris_string']
            : null;

        $qrisQrDataUri = null;
        if ($qrisString !== null && $qrisString !== '') {
            $options = new QROptions([
                'outputType' => QRCode::OUTPUT_MARKUP_SVG,
                'eccLevel' => QRCode::ECC_M,
            ]);
            $qrisQrDataUri = (new QRCode($options))->render($qrisString);
        }

        return [
            'gateway' => $payment->gateway,
            'status' => $payment->status->value,
            'status_label' => $payment->status->getLabel(),
            'snap_token' => $payment->snap_token,
            'redirect_url' => $payment->redirect_url,
            'payment_method' => $payment->payment_method,
            'proof_url' => $payment->proof_path ? Storage::disk('public')->url($payment->proof_path) : null,
            'proof_uploaded_at' => $payment->proof_uploaded_at?->translatedFormat('d M Y H:i'),
            'sender_name' => $payment->sender_name,
            'rejection_reason' => $payment->rejection_reason,
            'manual_bank' => $payment->gateway === 'manual' ? [
                'bank_name' => (string) Setting::getValue('manual_bank_name', ''),
                'account_number' => (string) Setting::getValue('manual_bank_account_number', ''),
                'account_holder' => (string) Setting::getValue('manual_bank_account_holder', ''),
                'instructions' => (string) Setting::getValue('manual_payment_instructions', ''),
            ] : null,
            'qris_string' => $qrisString,
            'qris_qr_data_uri' => $qrisQrDataUri,
            'qris_amount' => isset($qrisData['final_amount']) ? (int) $qrisData['final_amount'] : $payment->amount,
        ];
    }
}
