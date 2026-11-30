<?php

namespace App\Services\Warranty;

use App\Enums\WarrantyStatus;
use App\Models\Warranty;

class WarrantyLookupService
{
    /**
     * Public warranty lookup returning minimal non-PII data (SN-03, SN-11).
     *
     * @return array{
     *   found: bool,
     *   serial_number?: string,
     *   product_name?: string,
     *   warranty_type?: string,
     *   status?: string,
     *   status_label?: string,
     *   starts_at?: string,
     *   ends_at?: string,
     * }
     */
    public function lookup(string $serialNumber, string $verificationInput): array
    {
        $serial = strtoupper(trim($serialNumber));
        $verification = trim($verificationInput);

        if ($serial === '' || $verification === '') {
            return ['found' => false];
        }

        $warranty = Warranty::query()
            ->with(['product', 'order.user'])
            ->where('serial_number', $serial)
            ->first();

        if (! $warranty || ! $warranty->order) {
            return ['found' => false];
        }

        $order = $warranty->order;
        $matchesOrderNumber = strcasecmp($order->order_number, $verification) === 0;

        $digitsOnlyPhone = preg_replace('/\D+/', '', (string) $order->customerPhone()) ?? '';
        $digitsOnlyInput = preg_replace('/\D+/', '', $verification) ?? '';
        $matchesLast4Phone = strlen($digitsOnlyInput) === 4
            && strlen($digitsOnlyPhone) >= 4
            && substr($digitsOnlyPhone, -4) === $digitsOnlyInput;

        if (! $matchesOrderNumber && ! $matchesLast4Phone) {
            return ['found' => false];
        }

        $effectiveStatus = $warranty->status;
        if ($effectiveStatus === WarrantyStatus::Active && ! $warranty->isCurrentlyActive()) {
            $effectiveStatus = WarrantyStatus::Expired;
        }

        return [
            'found' => true,
            'serial_number' => $warranty->serial_number,
            'product_name' => $warranty->product?->name ?? 'Perangkat Andixi Laptop',
            'warranty_type' => $warranty->warranty_type->getLabel(),
            'status' => $effectiveStatus->value,
            'status_label' => $effectiveStatus->getLabel(),
            'starts_at' => $warranty->starts_at?->format('Y-m-d') ?? '',
            'ends_at' => $warranty->ends_at?->format('Y-m-d') ?? '',
        ];
    }
}
