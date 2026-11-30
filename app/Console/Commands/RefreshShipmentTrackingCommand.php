<?php

namespace App\Console\Commands;

use App\Contracts\TrackingService;
use App\Enums\OrderStatus;
use App\Models\Shipment;
use App\Services\Order\OrderFulfillmentService;
use Illuminate\Console\Command;

class RefreshShipmentTrackingCommand extends Command
{
    protected $signature = 'shipments:refresh-tracking';

    protected $description = 'Perbarui status pelacakan resi untuk pesanan yang sedang dikirim dan selesaikan otomatis jika sudah diterima.';

    public function handle(TrackingService $trackingService, OrderFulfillmentService $fulfillmentService): int
    {
        $shipments = Shipment::query()
            ->with('order')
            ->whereNotNull('tracking_number')
            ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Shipped->value))
            ->get();

        $refreshed = 0;
        $completed = 0;

        foreach ($shipments as $shipment) {
            if ($shipment->delivered_at !== null) {
                if ($shipment->order !== null && $shipment->order->status === OrderStatus::Shipped) {
                    $fulfillmentService->markAsCompleted(
                        $shipment->order,
                        null,
                        'Pesanan otomatis selesai: resi berstatus DELIVERED',
                    );
                    $completed++;
                }

                continue;
            }

            if (! $shipment->tracking_number) {
                continue;
            }

            $result = $trackingService->track($shipment->courier, $shipment->tracking_number);
            if (! $result) {
                continue;
            }

            $shipment->update([
                'tracking_status' => $result->status,
                'tracking_payload' => $result->rawPayload,
                'delivered_at' => $result->delivered ? now() : null,
                'last_tracked_at' => now(),
            ]);

            $refreshed++;

            if ($result->delivered && $shipment->order !== null && $shipment->order->status === OrderStatus::Shipped) {
                $fulfillmentService->markAsCompleted(
                    $shipment->order,
                    null,
                    'Pesanan otomatis selesai: resi berstatus DELIVERED',
                );
                $completed++;
            }
        }

        $this->info("Refreshed {$refreshed} shipment(s), auto-completed {$completed} order(s).");

        return self::SUCCESS;
    }
}
