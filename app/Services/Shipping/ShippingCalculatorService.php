<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingService;
use App\Data\Shipping\ShippingRateOption;
use App\Data\Shipping\ShippingRateRequest;
use App\Models\Setting;
use DomainException;

class ShippingCalculatorService
{
    public function __construct(
        private readonly ShippingService $shippingService,
    ) {}

    public function calculateTotalWeightGrams(int $itemsWeightGrams, string $fulfillmentType): int
    {
        if ($fulfillmentType === 'pickup') {
            return $itemsWeightGrams;
        }

        $packagingWeight = (int) Setting::getValue('packaging_weight_grams', 500);

        return max(100, $itemsWeightGrams + $packagingWeight);
    }

    public function calculateInsuranceAmount(int $laptopSubtotal, string $fulfillmentType): int
    {
        if ($fulfillmentType === 'pickup' || $laptopSubtotal <= 0) {
            return 0;
        }

        $ratePercent = (float) Setting::getValue('insurance_rate_percent', 0.5);
        $minFee = (int) Setting::getValue('insurance_min_fee', 10000);

        $computed = (int) ceil($laptopSubtotal * ($ratePercent / 100));

        return max($minFee, $computed);
    }

    public function calculateExtraPackingAmount(bool $useExtraPacking, string $fulfillmentType): int
    {
        if (! $useExtraPacking || $fulfillmentType === 'pickup') {
            return 0;
        }

        return (int) Setting::getValue('extra_packing_fee', 25000);
    }

    public function calculateShippingSubsidy(int $subtotalAfterDiscount, int $shippingAmount, string $fulfillmentType): int
    {
        if ($fulfillmentType === 'pickup' || $shippingAmount <= 0) {
            return 0;
        }

        $minSubtotal = (int) Setting::getValue('free_shipping_min_subtotal', 0);
        $maxSubsidy = (int) Setting::getValue('free_shipping_max_subsidy', 0);

        if ($minSubtotal <= 0 || $maxSubsidy <= 0 || $subtotalAfterDiscount < $minSubtotal) {
            return 0;
        }

        return min($shippingAmount, $maxSubsidy);
    }

    public function resolveSelectedRate(
        string $destinationId,
        int $totalWeightGrams,
        string $courierCode,
        string $serviceCode,
    ): ShippingRateOption {
        $originId = (string) Setting::getValue('origin_destination_id', '');
        $activeCouriers = (array) Setting::getValue('active_couriers', ['jne', 'jnt', 'pos']);

        $normalizedCourier = strtolower($courierCode);
        if (! in_array($normalizedCourier, array_map('strtolower', $activeCouriers), true)) {
            throw new DomainException("Kurir {$courierCode} tidak aktif.");
        }

        $result = $this->shippingService->calculateRates(new ShippingRateRequest(
            originDestinationId: $originId,
            destinationId: $destinationId,
            weightGrams: $totalWeightGrams,
            couriers: [$normalizedCourier],
        ));

        if ($result['failed']) {
            throw new DomainException('Layanan ongkos kirim sedang tidak tersedia. Silakan coba lagi atau hubungi kami via WhatsApp.');
        }

        foreach ($result['rates'] as $rate) {
            if (strtolower($rate->courierCode) === $normalizedCourier && strcasecmp($rate->serviceCode, $serviceCode) === 0) {
                return $rate;
            }
        }

        throw new DomainException("Layanan pengiriman {$courierCode} {$serviceCode} tidak ditemukan.");
    }
}
