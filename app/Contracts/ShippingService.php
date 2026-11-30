<?php

namespace App\Contracts;

use App\Data\Shipping\DestinationOption;
use App\Data\Shipping\ShippingRateOption;
use App\Data\Shipping\ShippingRateRequest;

interface ShippingService
{
    /**
     * @return array{destinations: list<DestinationOption>, failed: bool}
     */
    public function searchDestinations(string $query): array;

    /**
     * @return array{rates: list<ShippingRateOption>, failed: bool}
     */
    public function calculateRates(ShippingRateRequest $request): array;
}
