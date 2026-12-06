<?php

namespace App\Services\Order;

use App\Enums\OrderStatus;
use App\Enums\WarrantySource;
use App\Enums\WarrantyStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Setting;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Warranty;
use App\Services\Inventory\StockReservationService;
use App\Services\Notification\TransactionalMailService;
use DomainException;
use Illuminate\Support\Facades\DB;

class OrderFulfillmentService
{
    public function __construct(
        private readonly StockReservationService $stockReservationService,
        private readonly TransactionalMailService $transactionalMailService,
    ) {}

    /**
     * Assign unique serial numbers to order items (SN-01).
     *
     * @param  array<int, string>  $serialsByItemId
     */
    public function assignSerialNumbers(Order $order, array $serialsByItemId): void
    {
        DB::transaction(function () use ($order, $serialsByItemId): void {
            $normalized = [];
            foreach ($serialsByItemId as $itemId => $serial) {
                $clean = strtoupper(trim((string) $serial));
                if ($clean === '') {
                    continue;
                }
                if (in_array($clean, $normalized, true)) {
                    throw new DomainException("Nomor seri {$clean} duplikat pada pesanan yang sama.");
                }
                $normalized[(int) $itemId] = $clean;
            }

            foreach ($normalized as $itemId => $serial) {
                $item = OrderItem::query()->where('order_id', $order->id)->findOrFail($itemId);

                $duplicateInOtherOrders = OrderItem::query()
                    ->where('id', '!=', $item->id)
                    ->where('serial_number', $serial)
                    ->whereHas('order', fn ($q) => $q->where('status', '!=', OrderStatus::Cancelled->value))
                    ->exists();

                if ($duplicateInOtherOrders) {
                    throw new DomainException("Nomor seri {$serial} sudah terdaftar pada pesanan lain.");
                }

                $duplicateWarranty = Warranty::query()
                    ->where('serial_number', $serial)
                    ->where('order_item_id', '!=', $item->id)
                    ->exists();

                if ($duplicateWarranty) {
                    throw new DomainException("Nomor seri {$serial} sudah terdaftar pada data garansi.");
                }

                $item->update(['serial_number' => $serial]);
            }
        });
    }

    /**
     * Transition order to Shipped after enforcing mandatory unique serial numbers (SN-01).
     */
    public function markAsShipped(
        Order $order,
        string $courier,
        string $service,
        string $trackingNumber,
        ?User $actor = null,
    ): Order {
        $shippedOrder = DB::transaction(function () use ($order, $courier, $service, $trackingNumber, $actor): Order {
            $lockedOrder = Order::query()->lockForUpdate()->with('items')->findOrFail($order->id);

            if (! in_array($lockedOrder->status, [OrderStatus::Paid, OrderStatus::Processing], true)) {
                throw new DomainException('Pesanan hanya dapat dikirim setelah berstatus Dibayar atau Diproses.');
            }

            $requireNewSerial = (bool) Setting::getValue('require_serial_on_new_laptops', true);
            $seenSerials = [];

            foreach ($lockedOrder->items as $item) {
                $mustHaveSerial = $item->product_unit_id !== null || ($item->is_laptop && $requireNewSerial);
                if (! $mustHaveSerial) {
                    continue;
                }

                $serial = trim((string) $item->serial_number);
                if ($serial === '') {
                    throw new DomainException("Nomor seri untuk {$item->product_name_snapshot} wajib diisi sebelum pesanan dikirim.");
                }

                if (in_array($serial, $seenSerials, true)) {
                    throw new DomainException("Nomor seri {$serial} tidak boleh duplikat.");
                }
                $seenSerials[] = $serial;
            }

            if ($lockedOrder->fulfillment_type === 'delivery' && trim($trackingNumber) === '') {
                throw new DomainException('Nomor resi wajib diisi untuk pengiriman kurir.');
            }

            Shipment::query()->updateOrCreate(
                ['order_id' => $lockedOrder->id],
                [
                    'courier' => $courier ?: ($lockedOrder->shipping_courier ?? 'pickup'),
                    'service' => $service ?: ($lockedOrder->shipping_service ?? 'pickup'),
                    'tracking_number' => $trackingNumber ?: null,
                    'tracking_status' => 'SHIPPED',
                    'shipped_at' => now(),
                ],
            );

            $fromStatus = $lockedOrder->status;
            $lockedOrder->update([
                'status' => OrderStatus::Shipped,
                'shipped_at' => now(),
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->id,
                'actor_id' => $actor?->id,
                'from_status' => $fromStatus,
                'to_status' => OrderStatus::Shipped,
                'notes' => $trackingNumber !== '' ? "Dikirim dengan resi {$trackingNumber}" : 'Pesanan diserahkan / dikirim',
                'created_at' => now(),
            ]);

            $trigger = (string) Setting::getValue('warranty_start_trigger', 'shipped');
            if (in_array($trigger, ['invoice', 'shipped'], true)) {
                $this->createWarrantiesForOrder($lockedOrder);
            }

            return $lockedOrder->fresh(['items', 'shipment', 'warranties']);
        });

        $this->transactionalMailService->sendOrderShipped($shippedOrder);

        return $shippedOrder;
    }

    public function markAsCompleted(Order $order, ?User $actor = null, ?string $notes = null): Order
    {
        $completedOrder = DB::transaction(function () use ($order, $actor, $notes): Order {
            $lockedOrder = Order::query()->lockForUpdate()->with('items')->findOrFail($order->id);

            if ($lockedOrder->status !== OrderStatus::Shipped) {
                throw new DomainException('Pesanan hanya dapat diselesaikan dari status Dikirim.');
            }

            $fromStatus = $lockedOrder->status;
            $lockedOrder->update([
                'status' => OrderStatus::Completed,
                'completed_at' => now(),
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->id,
                'actor_id' => $actor?->id,
                'from_status' => $fromStatus,
                'to_status' => OrderStatus::Completed,
                'notes' => $notes ?? 'Pesanan selesai diterima pelanggan',
                'created_at' => now(),
            ]);

            $this->createWarrantiesForOrder($lockedOrder);

            return $lockedOrder->fresh(['warranties']);
        });

        $this->transactionalMailService->sendOrderCompleted($completedOrder);

        return $completedOrder;
    }

    public function cancelOrder(Order $order, string $reason, ?User $actor = null): Order
    {
        $cancelledOrder = DB::transaction(function () use ($order, $reason, $actor): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (in_array($lockedOrder->status, [OrderStatus::Shipped, OrderStatus::Completed, OrderStatus::Cancelled], true)) {
                throw new DomainException('Pesanan dengan status saat ini tidak dapat dibatalkan.');
            }

            $fromStatus = $lockedOrder->status;
            $lockedOrder->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->id,
                'actor_id' => $actor?->id,
                'from_status' => $fromStatus,
                'to_status' => OrderStatus::Cancelled,
                'notes' => $reason,
                'created_at' => now(),
            ]);

            $this->stockReservationService->releaseOrderReservations($lockedOrder, 'cancelled', $actor);

            return $lockedOrder;
        });

        $this->transactionalMailService->sendOrderCancelled($cancelledOrder, $reason);

        return $cancelledOrder;
    }

    public function createWarrantiesForOrder(Order $order): void
    {
        $order->loadMissing('items');

        $trigger = (string) Setting::getValue('warranty_start_trigger', 'shipped');
        $startsAt = match ($trigger) {
            'invoice' => ($order->paid_at ?? $order->created_at)->toDateString(),
            'delivered' => ($order->completed_at ?? now())->toDateString(),
            default => ($order->shipped_at ?? now())->toDateString(),
        };

        foreach ($order->items as $item) {
            if (blank($item->serial_number) || $item->warranty_duration_months <= 0) {
                continue;
            }

            Warranty::query()->firstOrCreate(
                ['serial_number' => $item->serial_number],
                [
                    'warranty_code' => Warranty::generateWarrantyCode(),
                    'generated_at' => now(),
                    'source_type' => WarrantySource::Product,
                    'order_id' => $order->id,
                    'order_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'user_id' => $order->user_id,
                    'warranty_type' => $item->warranty_type,
                    'duration_months' => $item->warranty_duration_months,
                    'starts_at' => $startsAt,
                    'ends_at' => now()->parse($startsAt)->addMonths($item->warranty_duration_months)->toDateString(),
                    'coverage_summary' => 'Garansi perangkat keras sesuai ketentuan resmi/toko.',
                    'exclusions' => 'Kerusakan akibat cairan, benturan fisik, kelistrikan tidak stabil, atau segel rusak.',
                    'status' => WarrantyStatus::Active,
                ],
            );
        }
    }
}
