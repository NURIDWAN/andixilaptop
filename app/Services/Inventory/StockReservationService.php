<?php

namespace App\Services\Inventory;

use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Enums\UnitStatus;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Models\UnitStatusHistory;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class StockReservationService
{
    /**
     * Reserve variant stock or individual units atomically within a DB transaction.
     *
     * @param  list<array{product: Product, variant: ?ProductVariant, unit: ?ProductUnit, quantity: int}>  $items
     */
    public function reserveForOrder(Order $order, array $items): void
    {
        DB::transaction(function () use ($order, $items): void {
            // Sort by variant/unit ID to avoid lock-order deadlocks under concurrency.
            usort($items, static function (array $a, array $b): int {
                $aKey = ($a['variant']?->id ?? 0) * 1_000_000 + ($a['unit']?->id ?? 0);
                $bKey = ($b['variant']?->id ?? 0) * 1_000_000 + ($b['unit']?->id ?? 0);

                return $aKey <=> $bKey;
            });

            foreach ($items as $entry) {
                $product = $entry['product'];
                $quantity = $entry['quantity'];

                if ($product->stock_mode === StockMode::PerUnit) {
                    $unitModel = $entry['unit'];
                    if (! $unitModel || $quantity !== 1) {
                        throw new DomainException("Produk per unit ({$product->name}) harus dibeli tepat 1 unit per item.");
                    }

                    $unit = ProductUnit::query()->lockForUpdate()->findOrFail($unitModel->id);

                    if ($unit->status !== UnitStatus::Available) {
                        throw new DomainException("Unit {$unit->unit_code} tidak lagi tersedia.");
                    }

                    if (! $unit->hasPassedQc()) {
                        throw new DomainException("Unit {$unit->unit_code} belum lulus QC dan tidak dapat dijual.");
                    }

                    $fromStatus = $unit->status;
                    $unit->update([
                        'status' => UnitStatus::Reserved,
                        'reserved_until' => $order->payment_expires_at,
                        'reserved_token' => $order->order_number,
                    ]);

                    UnitStatusHistory::query()->create([
                        'product_unit_id' => $unit->id,
                        'actor_id' => $order->user_id,
                        'from_status' => $fromStatus,
                        'to_status' => UnitStatus::Reserved,
                        'notes' => "Direservasi untuk pesanan {$order->order_number}",
                        'created_at' => now(),
                    ]);

                    continue;
                }

                $variantModel = $entry['variant'];
                if (! $variantModel || $quantity < 1) {
                    throw new DomainException("Varian produk {$product->name} tidak valid.");
                }

                $variant = ProductVariant::query()->lockForUpdate()->findOrFail($variantModel->id);

                if (! $variant->is_active || $variant->stock_qty < $quantity) {
                    throw new DomainException("Stok untuk {$product->name} ({$variant->name}) tidak mencukupi.");
                }

                $variant->decrement('stock_qty', $quantity);
                $variant->refresh();

                InventoryMovement::query()->create([
                    'product_variant_id' => $variant->id,
                    'actor_id' => $order->user_id,
                    'order_id' => $order->id,
                    'quantity_delta' => -$quantity,
                    'stock_after' => $variant->stock_qty,
                    'reason' => 'order_reserved',
                    'notes' => "Pesanan {$order->order_number}",
                    'created_at' => now(),
                ]);

                $this->syncProductStockStatus($product);
            }
        });
    }

    /**
     * Release reserved stock/units when an order is cancelled or payment expires.
     */
    public function releaseOrderReservations(Order $order, string $reason, ?User $actor = null): void
    {
        DB::transaction(function () use ($order, $reason, $actor): void {
            $items = $order->items()->with(['product', 'variant', 'unit'])->get();

            foreach ($items as $item) {
                /** @var OrderItem $item */
                if ($item->product_unit_id) {
                    $unit = ProductUnit::query()->lockForUpdate()->find($item->product_unit_id);
                    if ($unit && $unit->status === UnitStatus::Reserved) {
                        $unit->update([
                            'status' => UnitStatus::Available,
                            'reserved_until' => null,
                            'reserved_token' => null,
                        ]);

                        UnitStatusHistory::query()->create([
                            'product_unit_id' => $unit->id,
                            'actor_id' => $actor?->id,
                            'from_status' => UnitStatus::Reserved,
                            'to_status' => UnitStatus::Available,
                            'notes' => "Reservasi dilepas ({$reason}) dari pesanan {$order->order_number}",
                            'created_at' => now(),
                        ]);
                    }

                    continue;
                }

                if ($item->product_variant_id) {
                    $alreadyReleased = InventoryMovement::query()
                        ->where('order_id', $order->id)
                        ->where('product_variant_id', $item->product_variant_id)
                        ->where('reason', 'like', 'order_released_%')
                        ->exists();

                    if ($alreadyReleased) {
                        continue;
                    }

                    $variant = ProductVariant::query()->lockForUpdate()->find($item->product_variant_id);
                    if ($variant) {
                        $variant->increment('stock_qty', $item->quantity);
                        $variant->refresh();

                        InventoryMovement::query()->create([
                            'product_variant_id' => $variant->id,
                            'actor_id' => $actor?->id,
                            'order_id' => $order->id,
                            'quantity_delta' => $item->quantity,
                            'stock_after' => $variant->stock_qty,
                            'reason' => "order_released_{$reason}",
                            'notes' => "Pengembalian stok pesanan {$order->order_number}",
                            'created_at' => now(),
                        ]);

                        if ($item->product) {
                            $this->syncProductStockStatus($item->product);
                        }
                    }
                }
            }
        });
    }

    /**
     * Mark reserved per-unit items as sold after payment is confirmed.
     */
    public function markUnitsAsSold(Order $order, ?User $actor = null): void
    {
        DB::transaction(function () use ($order, $actor): void {
            $unitIds = $order->items()
                ->whereNotNull('product_unit_id')
                ->pluck('product_unit_id')
                ->all();

            if ($unitIds === []) {
                return;
            }

            $units = ProductUnit::query()->lockForUpdate()->whereIn('id', $unitIds)->get();
            foreach ($units as $unit) {
                if ($unit->status === UnitStatus::Sold) {
                    continue;
                }

                $fromStatus = $unit->status;
                $unit->update([
                    'status' => UnitStatus::Sold,
                    'reserved_until' => null,
                ]);

                UnitStatusHistory::query()->create([
                    'product_unit_id' => $unit->id,
                    'actor_id' => $actor?->id,
                    'from_status' => $fromStatus,
                    'to_status' => UnitStatus::Sold,
                    'notes' => "Terjual pada pesanan {$order->order_number}",
                    'created_at' => now(),
                ]);
            }
        });
    }

    private function syncProductStockStatus(Product $product): void
    {
        if ($product->stock_mode !== StockMode::Quantity || $product->status === ProductStatus::Discontinued || $product->status === ProductStatus::Draft) {
            return;
        }

        $totalStock = (int) $product->variants()->where('is_active', true)->sum('stock_qty');
        if ($totalStock <= 0 && $product->status === ProductStatus::Published) {
            $product->update(['status' => ProductStatus::OutOfStock]);
        } elseif ($totalStock > 0 && $product->status === ProductStatus::OutOfStock) {
            $product->update(['status' => ProductStatus::Published]);
        }
    }
}
