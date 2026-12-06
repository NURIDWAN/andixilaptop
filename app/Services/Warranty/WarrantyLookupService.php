<?php

namespace App\Services\Warranty;

use App\Enums\WarrantySource;
use App\Enums\WarrantyStatus;
use App\Models\Warranty;
use App\Models\WarrantyClaim;

class WarrantyLookupService
{
    /**
     * Public warranty lookup returning minimal non-PII data (SN-03, SN-06, SN-11).
     *
     * @return array{
     *   found: bool,
     *   warranty_code?: string,
     *   serial_number?: string,
     *   source_type?: string,
     *   source_label?: string,
     *   product_name?: string,
     *   warranty_type?: string,
     *   status?: string,
     *   status_label?: string,
     *   generated_at?: string,
     *   starts_at?: string,
     *   ends_at?: string,
     *   claims_count?: int,
     *   last_used_at?: string|null,
     *   claims?: array<int, array{
     *     claim_number: string,
     *     status: string,
     *     status_label: string,
     *     used_at: string,
     *     resolved_at: string|null,
     *   }>,
     * }
     */
    public function lookup(string $serialNumber, string $verificationInput): array
    {
        $identifier = strtoupper(trim($serialNumber));
        $verification = trim($verificationInput);

        if ($identifier === '' || $verification === '') {
            return ['found' => false];
        }

        $warranty = Warranty::query()
            ->with([
                'product',
                'service',
                'serviceBooking',
                'order.user',
                'user',
                'claims' => static fn ($query) => $query->latest('id'),
            ])
            ->where(function ($query) use ($identifier): void {
                $query->where('serial_number', $identifier)
                    ->orWhere('warranty_code', $identifier);
            })
            ->first();

        if (! $warranty || ! $this->matchesVerification($warranty, $verification)) {
            return ['found' => false];
        }

        $effectiveStatus = $warranty->status;
        if ($effectiveStatus === WarrantyStatus::Active && ! $warranty->isCurrentlyActive()) {
            $effectiveStatus = WarrantyStatus::Expired;
        }

        $source = $warranty->source_type ?? WarrantySource::Product;
        $claims = $warranty->claims->map(static fn (WarrantyClaim $claim): array => [
            'claim_number' => $claim->claim_number,
            'status' => $claim->status->value,
            'status_label' => $claim->status->getLabel(),
            'used_at' => $claim->created_at?->translatedFormat('d M Y H:i') ?? '',
            'resolved_at' => $claim->resolved_at?->translatedFormat('d M Y H:i'),
        ])->values()->all();

        return [
            'found' => true,
            'warranty_code' => $warranty->warranty_code,
            'serial_number' => $warranty->serial_number,
            'source_type' => $source->value,
            'source_label' => $source->getLabel(),
            'product_name' => $warranty->itemLabel(),
            'warranty_type' => $warranty->warranty_type->getLabel(),
            'status' => $effectiveStatus->value,
            'status_label' => $effectiveStatus->getLabel(),
            'generated_at' => ($warranty->generated_at ?? $warranty->created_at)?->translatedFormat('d M Y H:i') ?? '',
            'starts_at' => $warranty->starts_at?->translatedFormat('d M Y') ?? '',
            'ends_at' => $warranty->ends_at?->translatedFormat('d M Y') ?? '',
            'claims_count' => count($claims),
            'last_used_at' => $claims[0]['used_at'] ?? null,
            'claims' => $claims,
        ];
    }

    private function matchesVerification(Warranty $warranty, string $verification): bool
    {
        if ($warranty->order && strcasecmp($warranty->order->order_number, $verification) === 0) {
            return true;
        }

        if ($warranty->serviceBooking && strcasecmp($warranty->serviceBooking->booking_code, $verification) === 0) {
            return true;
        }

        $digitsOnlyInput = preg_replace('/\D+/', '', $verification) ?? '';
        if (strlen($digitsOnlyInput) !== 4) {
            return false;
        }

        $candidatePhones = array_filter([
            $warranty->order?->customerPhone(),
            $warranty->serviceBooking?->customer_phone,
            $warranty->user?->phone,
        ]);

        foreach ($candidatePhones as $phone) {
            $digitsOnlyPhone = preg_replace('/\D+/', '', (string) $phone) ?? '';
            if (strlen($digitsOnlyPhone) >= 4 && substr($digitsOnlyPhone, -4) === $digitsOnlyInput) {
                return true;
            }
        }

        return false;
    }
}
