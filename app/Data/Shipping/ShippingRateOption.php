<?php

namespace App\Data\Shipping;

readonly class ShippingRateOption
{
    public function __construct(
        public string $courierCode,
        public string $courierName,
        public string $serviceCode,
        public string $serviceName,
        public int $cost,
        public string $etd,
        public ?string $description = null,
    ) {}
}
